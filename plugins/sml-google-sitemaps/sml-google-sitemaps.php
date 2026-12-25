<?php
/**
 * Plugin Name:       SML Google News & Video Sitemaps
 * Description:       Google News and Video sitemaps covering article videos, /watch/ VODs and live streams, plus live-page canonical/schema and an Indexing API pinger for livestreams.
 * Version:           1.1.1
 * Requires PHP:      7.4
 * Author:            StockMarketLoop
 */

declare( strict_types = 1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SML_Google_Sitemaps {
	private const VERSION = '1.1.1';
	private const VIDEO_CACHE = 'sml_google_video_sitemap_items_v1';

	/* 1.1.0 — the watch platform and live streams. */
	private const LIBRARY_OPTION = 'sml_video_upload_studio_library';
	private const SA_OPTION      = 'sml_gsm_sa_json';       // Google service-account JSON for the Indexing API
	private const PING_LOG       = 'sml_gsm_ping_log';      // bounded log of Indexing API calls
	private const PINGED_OPTION  = 'sml_gsm_pinged';        // stream-id:status pairs already announced
	private const TOKEN_CACHE    = 'sml_gsm_indexing_token';
	private const CRON_HOOK      = 'sml_gsm_live_ping';

	public static function boot(): void {
		add_action( 'init', array( __CLASS__, 'rewrites' ) );
		add_filter( 'query_vars', array( __CLASS__, 'query_vars' ) );
		add_action( 'template_redirect', array( __CLASS__, 'render' ), -100 );

		// Jetpack defaults to pages + posts for News and raw video attachments for Video.
		// Keep its cached/legacy routes clean even though the SML routes are canonical.
		add_filter( 'jetpack_sitemap_news_sitemap_post_types', array( __CLASS__, 'news_post_types' ), 999 );
		add_filter( 'jetpack_sitemap_news_skip_post', array( __CLASS__, 'jetpack_news_skip' ), 999, 2 );
		add_filter( 'jetpack_sitemap_video_skip_post', array( __CLASS__, 'jetpack_video_skip' ), 999, 2 );
		add_filter( 'jetpack_sitemap_include_in_robotstxt', '__return_false', 999 );
		add_filter( 'jetpack_news_sitemap_include_in_robotstxt', '__return_false', 999 );

		// Run after Rank Math, Jetpack and the existing SML Search Visibility snippet.
		add_filter( 'robots_txt', array( __CLASS__, 'robots_txt' ), PHP_INT_MAX, 2 );
		add_action( 'save_post_post', array( __CLASS__, 'invalidate' ) );
		add_action( 'deleted_post', array( __CLASS__, 'invalidate' ) );

		/* Live watch page: self-canonical + unique title + BroadcastEvent while a
		   public stream is scheduled/live; canonical to the recording once ended. */
		add_filter( 'rank_math/frontend/canonical', array( __CLASS__, 'live_canonical' ), 20 );
		add_filter( 'pre_get_document_title', array( __CLASS__, 'live_title' ), 20 );
		add_filter( 'rank_math/frontend/title', array( __CLASS__, 'live_title' ), 20 );
		add_filter( 'rank_math/frontend/description', array( __CLASS__, 'live_description' ), 20 );
		add_action( 'wp_head', array( __CLASS__, 'live_schema' ), 4 );

		/* Livestream Indexing API pings (the one content type Google's Indexing
		   API officially supports besides job postings). Dormant until a
		   service-account key is saved on Settings -> Video SEO. */
		add_filter( 'cron_schedules', array( __CLASS__, 'cron_schedules' ) );
		add_action( 'init', array( __CLASS__, 'maybe_schedule_ping' ) );
		add_action( self::CRON_HOOK, array( __CLASS__, 'run_live_ping' ) );
		add_action( 'admin_menu', array( __CLASS__, 'settings_menu' ) );
		add_action( 'admin_post_sml_gsm_save_sa', array( __CLASS__, 'settings_save' ) );
		add_action( 'admin_post_sml_gsm_ping_now', array( __CLASS__, 'settings_ping_now' ) );
	}

	public static function activate(): void {
		self::rewrites();
		self::invalidate();
		flush_rewrite_rules( false );
	}

	public static function deactivate(): void {
		wp_clear_scheduled_hook( self::CRON_HOOK );
		flush_rewrite_rules( false );
	}

	public static function rewrites(): void {
		add_rewrite_rule( '^sml-video-sitemap\.xml$', 'index.php?sml_google_sitemap=video', 'top' );
	}

	public static function query_vars( array $vars ): array {
		$vars[] = 'sml_google_sitemap';
		return $vars;
	}

	public static function news_post_types(): array {
		return array( 'post' );
	}

	public static function jetpack_news_skip( bool $skip, $post ): bool {
		return $skip || ! isset( $post->ID ) || self::post_is_excluded( (int) $post->ID, 'news' );
	}

	public static function jetpack_video_skip( bool $skip, $attachment ): bool {
		if ( $skip || ! $attachment instanceof WP_Post || 'attachment' !== $attachment->post_type ) {
			return true;
		}
		$parent = $attachment->post_parent ? get_post( $attachment->post_parent ) : null;
		return ! $parent || 'post' !== $parent->post_type || 'publish' !== $parent->post_status || self::post_is_excluded( $parent->ID, 'video' );
	}

	private static function request_path(): string {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/';
		return '/' . ltrim( (string) wp_parse_url( $uri, PHP_URL_PATH ), '/' );
	}

	public static function render(): void {
		$path = self::request_path();
		$type = (string) get_query_var( 'sml_google_sitemap' );
		if ( ! $type ) {
			$routes = array(
				'/sml-sitemap.xml'       => 'index',
				'/sml-news-sitemap.xml'  => 'news',
				'/news-sitemap.xml'      => 'news',
				'/sml-video-sitemap.xml' => 'video',
				'/video-sitemap.xml'     => 'video',
				'/video-sitemap-1.xml'   => 'video',
			);
			$type = $routes[ $path ] ?? '';
		}
		if ( ! in_array( $type, array( 'index', 'news', 'video' ), true ) ) {
			return;
		}

		self::xml_headers();
		if ( 'index' === $type ) {
			self::render_index();
		} elseif ( 'news' === $type ) {
			self::render_news();
		} else {
			self::render_video();
		}
		exit;
	}

	private static function xml_headers(): void {
		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex, follow', true );
		header( 'Cache-Control: public, max-age=300, stale-while-revalidate=600' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	}

	private static function xml( string $value ): string {
		return htmlspecialchars( $value, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	private static function language(): string {
		$language = strtolower( str_replace( '_', '-', get_bloginfo( 'language' ) ) );
		return in_array( $language, array( 'zh-cn', 'zh-tw' ), true ) ? $language : ( explode( '-', $language )[0] ?: 'en' );
	}

	private static function publisher(): string {
		if ( class_exists( 'SML_SEO_Context' ) && is_callable( array( 'SML_SEO_Context', 'publisher_name' ) ) ) {
			return (string) SML_SEO_Context::publisher_name();
		}
		return (string) get_bloginfo( 'name' );
	}

	private static function post_is_excluded( int $post_id, string $context ): bool {
		/* The site's own noindex deciders (a report held for review, one whose source chain is incomplete, a thin page) send the page
		   out with noindex, but this sitemap only looked at the SEO plugins' stored fields, so those posts were still listed here: the
		   Sitemap URLs are indexable check failed on them. Each decider is asked directly when it is installed. */
		$wp_post = get_post( $post_id );
		if ( $wp_post instanceof WP_Post ) {
			if ( function_exists( 'sml_ar_post_has_missing_source' ) && sml_ar_post_has_missing_source( $wp_post ) ) { return true; }
			if ( function_exists( 'sml_lar_is_held' ) && sml_lar_is_held( $post_id ) ) { return true; }
			if ( function_exists( 'sml_adsense_path_is_thin' ) && sml_adsense_path_is_thin( (string) wp_parse_url( (string) get_permalink( $wp_post ), PHP_URL_PATH ) ) ) { return true; }
		}
		$post = get_post( $post_id );
		if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_password ) {
			return true;
		}
		if ( 'news' === $context && get_post_meta( $post_id, '_sml_exclude_news_sitemap', true ) ) {
			return true;
		}
		if ( 'video' === $context && get_post_meta( $post_id, '_sml_exclude_video_sitemap', true ) ) {
			return true;
		}
		if ( get_post_meta( $post_id, 'jetpack_seo_noindex', true ) ) {
			return true;
		}
		$robots = get_post_meta( $post_id, 'rank_math_robots', true );
		if ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) {
			return true;
		}
		return is_string( $robots ) && false !== stripos( $robots, 'noindex' );
	}

	private static function news_posts(): array {
		return get_posts(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => 1000,
				'orderby'                => 'date',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'suppress_filters'       => false,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
				'date_query'             => array(
					array(
						'column'    => 'post_date_gmt',
						'after'     => gmdate( 'Y-m-d H:i:s', time() - ( 2 * DAY_IN_SECONDS ) ),
						'inclusive' => true,
					),
				),
			)
		);
	}

	private static function render_index(): void {
		$latest_news = self::news_posts();
		$videos      = self::video_items();
		$video_last  = $videos ? (string) $videos[0]['lastmod'] : '';
		foreach ( array_merge(self::watch_items(), self::live_items()) as $watch ) {
			if ( strcmp( (string) $watch['lastmod'], $video_last ) > 0 ) {
				$video_last = (string) $watch['lastmod'];
			}
		}
		$maps = array(
			array( home_url( '/sml-news-sitemap.xml' ), $latest_news ? get_post_modified_time( DATE_W3C, true, $latest_news[0] ) : gmdate( DATE_W3C ) ),
			array( home_url( '/sml-video-sitemap.xml' ), $video_last ?: gmdate( DATE_W3C ) ),
			array( home_url( '/sml-stocks-sitemap.xml' ), get_lastpostmodified( DATE_W3C ) ?: gmdate( DATE_W3C ) ),
		);
		/* other SML sitemaps (playlists, …) join the index here — [url, lastmod] pairs. */
		$maps = (array) apply_filters( 'sml_gsm_index_maps', $maps );
		echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( $maps as $map ) {
			echo '<sitemap><loc>' . self::xml( $map[0] ) . '</loc><lastmod>' . self::xml( $map[1] ) . '</lastmod></sitemap>' . "\n";
		}
		echo '</sitemapindex>';
	}

	private static function render_news(): void {
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
		foreach ( self::news_posts() as $post ) {
			if ( self::post_is_excluded( $post->ID, 'news' ) ) {
				continue;
			}
			echo '<url><loc>' . self::xml( get_permalink( $post ) ) . '</loc><lastmod>' . self::xml( get_post_modified_time( DATE_W3C, true, $post ) ) . '</lastmod><news:news><news:publication><news:name>' . self::xml( self::publisher() ) . '</news:name><news:language>' . self::xml( self::language() ) . '</news:language></news:publication><news:publication_date>' . self::xml( get_post_time( DATE_W3C, true, $post ) ) . '</news:publication_date><news:title>' . self::xml( wp_strip_all_tags( get_the_title( $post ) ) ) . '</news:title></news:news></url>' . "\n";
		}
		echo '</urlset>';
	}

	private static function visible_content( string $content ): string {
		$content = preg_replace( '#<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>[\s\S]*?</script>#i', '', $content );
		return is_string( $content ) ? $content : '';
	}

	private static function youtube_id( string $url ): string {
		$patterns = array(
			'#youtube(?:-nocookie)?\.com/embed/([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])#i',
			'#youtu\.be/([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])#i',
			'#youtube\.com/(?:watch\?[^\s"\']*v=|shorts/|live/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])#i',
		);
		foreach ( $patterns as $pattern ) {
			if ( preg_match( $pattern, $url, $matches ) ) {
				return $matches[1];
			}
		}
		return '';
	}

	private static function find_video_schema( string $content, string $video_key ): array {
		if ( ! preg_match_all( '#<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>([\s\S]*?)</script>#i', $content, $scripts ) ) {
			return array();
		}
		foreach ( $scripts[1] as $json ) {
			$data = json_decode( html_entity_decode( trim( $json ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), true );
			if ( ! is_array( $data ) ) {
				continue;
			}
			$nodes = array();
			self::collect_video_nodes( $data, $nodes );
			foreach ( $nodes as $node ) {
				$haystack = wp_json_encode( array( $node['embedUrl'] ?? '', $node['contentUrl'] ?? '', $node['url'] ?? '' ) );
				if ( '' === $video_key || false !== stripos( (string) $haystack, $video_key ) ) {
					return $node;
				}
			}
		}
		return array();
	}

	private static function collect_video_nodes( array $value, array &$nodes ): void {
		$type = isset( $value['@type'] ) ? (array) $value['@type'] : array();
		if ( in_array( 'VideoObject', $type, true ) ) {
			$nodes[] = $value;
		}
		foreach ( $value as $child ) {
			if ( is_array( $child ) ) {
				self::collect_video_nodes( $child, $nodes );
			}
		}
	}

	private static function clean_text( string $text, int $max ): string {
		$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $text ), true ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$text = trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
		return wp_html_excerpt( $text, $max, '' );
	}

	private static function thumbnail_from_schema( array $schema ): string {
		$thumbnail = $schema['thumbnailUrl'] ?? '';
		if ( is_array( $thumbnail ) ) {
			$thumbnail = reset( $thumbnail );
		}
		if ( is_array( $thumbnail ) ) {
			$thumbnail = $thumbnail['url'] ?? $thumbnail['contentUrl'] ?? '';
		}
		return esc_url_raw( (string) $thumbnail );
	}

	private static function extract_video( WP_Post $post ): array {
		$content = (string) $post->post_content;
		$visible = self::visible_content( $content );
		$kind    = '';
		$key     = '';
		$player  = '';
		$direct  = '';
		$iframe_title = '';

		// Walk every iframe until a supported video player is found.
		if ( preg_match_all( '#<iframe\b([^>]*)src=["\']([^"\']+)["\']([^>]*)>#i', $visible, $iframes, PREG_SET_ORDER ) ) {
				foreach ( $iframes as $candidate ) {
					$src = html_entity_decode( $candidate[2], ENT_QUOTES | ENT_HTML5, 'UTF-8' );
					$youtube = self::youtube_id( $src );
					if ( $youtube ) {
						$kind = 'youtube';
						$key = $youtube;
						$player = 'https://www.youtube.com/embed/' . rawurlencode( $youtube );
					} elseif ( preg_match( '#player\.vimeo\.com/video/(\d+)#i', $src, $vimeo ) ) {
						$kind = 'vimeo';
						$key = $vimeo[1];
						$player = 'https://player.vimeo.com/video/' . rawurlencode( $key );
					}
					if ( $kind ) {
						$attrs = $candidate[1] . ' ' . $candidate[3];
						if ( preg_match( '#title=["\']([^"\']+)["\']#i', $attrs, $title_match ) ) {
							$iframe_title = $title_match[1];
						}
						break;
					}
				}
		}

		if ( ! $kind && preg_match( '#https?://(?:www\.)?youtu\.be/([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])#i', $visible, $youtube ) ) {
			$kind = 'youtube';
			$key = $youtube[1];
			$player = 'https://www.youtube.com/embed/' . rawurlencode( $key );
		}
		if ( ! $kind && preg_match( '#https?://(?:www\.)?youtube\.com/(?:watch\?[^\s"\']*v=|shorts/|live/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])#i', $visible, $youtube ) ) {
			$kind = 'youtube';
			$key = $youtube[1];
			$player = 'https://www.youtube.com/embed/' . rawurlencode( $key );
		}
		if ( ! $kind && preg_match( '#https?://(?:www\.)?vimeo\.com/(\d+)#i', $visible, $vimeo ) ) {
			$kind = 'vimeo';
			$key = $vimeo[1];
			$player = 'https://player.vimeo.com/video/' . rawurlencode( $key );
		}
		if ( ! $kind && preg_match( '#<(?:video|source)\b[^>]*src=["\']([^"\']+\.(?:mp4|m4v|webm|mov)(?:\?[^"\']*)?)["\']#i', $visible, $file ) ) {
			$kind = 'file';
			$direct = esc_url_raw( html_entity_decode( $file[1], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
			$key = wp_basename( (string) wp_parse_url( $direct, PHP_URL_PATH ) );
		}
		if ( ! $kind || ( 'file' === $kind && ! $direct ) ) {
			return array();
		}

		$schema = self::find_video_schema( $content, $key );
		$title_source = ! empty( $schema['name'] ) ? (string) $schema['name'] : ( $iframe_title ?: $post->post_title );
		$title  = self::clean_text( $title_source, 100 );
		$description = self::clean_text( (string) ( $schema['description'] ?? '' ), 600 );
		if ( strlen( $description ) < 50 ) {
			$description = self::clean_text( (string) $post->post_excerpt, 600 );
		}
		if ( strlen( $description ) < 50 ) {
			$description = self::clean_text( (string) get_post_meta( $post->ID, 'rank_math_description', true ), 600 );
		}
		if ( strlen( $description ) < 50 ) {
			$description = 'Watch the market video accompanying "' . self::clean_text( $post->post_title, 180 ) . '" on StockMarketLoop.';
		}

		$thumbnail = self::thumbnail_from_schema( $schema );
		if ( ! $thumbnail && has_post_thumbnail( $post ) ) {
			$thumbnail = (string) get_the_post_thumbnail_url( $post, 'full' );
		}
		if ( ! $thumbnail && 'youtube' === $kind ) {
			$thumbnail = 'https://i.ytimg.com/vi/' . rawurlencode( $key ) . '/maxresdefault.jpg';
		}
		if ( ! $thumbnail ) {
			return array();
		}

		return array(
			'loc'         => get_permalink( $post ),
			'lastmod'     => get_post_modified_time( DATE_W3C, true, $post ),
			'title'       => $title ?: self::clean_text( $post->post_title, 100 ),
			'description' => $description,
			'thumbnail'   => $thumbnail,
			'player'      => $player,
			'content'     => $direct,
			'published'   => ! empty( $schema['uploadDate'] ) ? (string) $schema['uploadDate'] : get_post_time( DATE_W3C, true, $post ),
		);
	}

	private static function video_items(): array {
		$cached = get_transient( self::VIDEO_CACHE );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$posts = get_posts(
			array(
				'post_type'              => 'post',
				'post_status'            => 'publish',
				'has_password'           => false,
				'posts_per_page'         => 1000,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'suppress_filters'       => false,
				'update_post_meta_cache' => true,
				'update_post_term_cache' => false,
			)
		);
		$items = array();
		foreach ( $posts as $post ) {
			if ( self::post_is_excluded( $post->ID, 'video' ) ) {
				continue;
			}
			$item = self::extract_video( $post );
			if ( $item ) {
				$items[] = $item;
			}
		}
		set_transient( self::VIDEO_CACHE, $items, 6 * HOUR_IN_SECONDS );
		return $items;
	}

	private static function render_video(): void {
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
		foreach ( self::video_items() as $item ) {
			echo '<url><loc>' . self::xml( $item['loc'] ) . '</loc><lastmod>' . self::xml( $item['lastmod'] ) . '</lastmod><video:video>';
			echo '<video:thumbnail_loc>' . self::xml( $item['thumbnail'] ) . '</video:thumbnail_loc>';
			echo '<video:title>' . self::xml( $item['title'] ) . '</video:title>';
			echo '<video:description>' . self::xml( $item['description'] ) . '</video:description>';
			if ( $item['player'] ) {
				echo '<video:player_loc allow_embed="yes">' . self::xml( $item['player'] ) . '</video:player_loc>';
			} else {
				echo '<video:content_loc>' . self::xml( $item['content'] ) . '</video:content_loc>';
			}
			echo '<video:publication_date>' . self::xml( $item['published'] ) . '</video:publication_date>';
			echo '</video:video></url>' . "\n";
		}

		/* /watch/{id}/ VOD pages from the Video Upload Studio library. These pages
		   already carry a complete VideoObject; the sitemap is what makes them
		   discoverable — before 1.1.0 they appeared in no sitemap at all. */
		foreach ( array_merge(self::watch_items(), self::live_items()) as $item ) {
            if (empty($item['content']) || empty($item['published']) || empty($item['thumbnail'])) {
                echo '<url><loc>'.self::xml($item['loc']).'</loc>';
                if (!empty($item['lastmod'])) echo '<lastmod>'.self::xml($item['lastmod']).'</lastmod>';
                echo "</url>\n";
                continue;
            }
			echo '<url><loc>' . self::xml( $item['loc'] ) . '</loc><lastmod>' . self::xml( $item['lastmod'] ) . '</lastmod><video:video>';
			echo '<video:thumbnail_loc>' . self::xml( $item['thumbnail'] ) . '</video:thumbnail_loc>';
			echo '<video:title>' . self::xml( $item['title'] ) . '</video:title>';
			echo '<video:description>' . self::xml( $item['description'] ) . '</video:description>';
			if ( $item['content'] ) {
				echo '<video:content_loc>' . self::xml( $item['content'] ) . '</video:content_loc>';
			}
			/* No <video:player_loc>: "?embed=1" returns the whole watch page, not a bare player, so it was a
			   false claim; content_loc carries the file. Duration is listed when the library knows it (the
			   spec allows 1 to 28800 seconds). */
			if ( ! empty( $item['duration'] ) ) {
				echo '<video:duration>' . (int) $item['duration'] . '</video:duration>';
			}
			echo '<video:publication_date>' . self::xml( $item['published'] ) . '</video:publication_date>';
			if ( ! empty( $item['live'] ) ) {
				echo '<video:live>yes</video:live>';
			}
			echo '</video:video></url>' . "\n";
		}

		echo '</urlset>';
	}

	/**
	 * Public VODs from the Video Upload Studio library option.
	 *
	 * Only entries with visibility=public and no still-pending schedule_at are
	 * eligible: members/private/unlisted pages must never be advertised to a
	 * crawler, and a scheduled-for-later video has no public page yet.
	 */
	private static function watch_items(): array {
		$library = get_option( self::LIBRARY_OPTION, array() );
		if ( ! is_array( $library ) || ! $library ) {
			return array();
		}
		$items = array();
		$now   = time();
		foreach ( $library as $video_id => $video ) {
			if ( ! is_array( $video ) || ! is_string( $video_id ) || '' === $video_id ) {
				continue;
			}
			if ( ( $video['visibility'] ?? '' ) !== 'public' ) {
				continue;
			}
			/* A scheduled upload is a PREMIERE: its watch page already exists with a countdown, live chat and
			   BroadcastEvent(startDate) markup, exactly like a scheduled live stream, so it belongs in the sitemap
			   ahead of time (2026-09-15). The file itself stays out of the sitemap until the premiere starts,
			   the same way the watch page withholds it, and the entry is flagged live while it is upcoming/running. */
			$premiere_at  = strtotime( (string) ( $video['schedule_at'] ?? '' ) );
			$premiere_end = $premiere_at ? $premiere_at + max( 30, (int) ( $video['duration'] ?? 0 ) ) : 0;
			$premiere_on  = $premiere_at && $now < $premiere_end;
			/* A video scheduled for later stays out until its start time: it has no file to list yet, and the
			   upload studio stores an upcoming premiere as visibility "scheduled", which the public-only rule
			   above already skips. This also covers older rows saved as public with a future time. Draft,
			   private, unlisted, members and premium rows never pass that rule. */
			if ( $premiere_at && $now < $premiere_at ) {
				continue;
			}
			$title = self::clean_text( (string) ( ( $video['seo_title'] ?? '' ) ?: ( $video['title'] ?? '' ) ), 100 );
			$thumbnail = esc_url_raw( (string) ( $video['thumbnail_url'] ?? '' ) );
			if ( '' === $thumbnail && function_exists( 'sml_video_upload_studio_default_thumb' ) ) {
				// The watch page already advertises this poster in its VideoObject/og:image, so the
				// sitemap must not drop the video for lacking a custom thumbnail (2026-09-15).
				$thumbnail = esc_url_raw( (string) sml_video_upload_studio_default_thumb() );
			}
			if ( '' === $title || '' === $thumbnail ) {
				continue; // Both are required by the video sitemap spec.
			}
			$description = self::clean_text( (string) ( $video['description'] ?? '' ), 600 );
			if ( strlen( $description ) < 20 ) {
				$description = 'Watch "' . $title . '" on StockMarketLoop.';
			}
			$loc = (string) ( $video['watch_url'] ?? '' );
			if ( '' === $loc ) {
				$loc = home_url( '/watch/' . rawurlencode( $video_id ) . '/' );
			}
			$when = $premiere_at ?: strtotime($video['created_at'] ?? '');
            $published = $when && $when <= time() ? gmdate('c',$when) : '';
            if (strpos($loc,home_url('/watch/')) !== 0) continue;
			$mime      = (string) ( $video['video_mime'] ?? '' );
			$items[]   = array(
				'loc'         => $loc,
				'lastmod'     => (string) ( ( $video['updated_at'] ?? '' ) ?: $published ),
				'title'       => $title,
				'description' => $description,
				'thumbnail'   => $thumbnail,
				'content'     => ( 0 === strpos( $mime, 'video/' ) && ! ( $premiere_at && $now < $premiere_at ) ) ? esc_url_raw( (string) ( $video['video_url'] ?? '' ) ) : '',
				'duration'    => min( 28800, max( 0, (int) ( $video['duration'] ?? 0 ) ) ),
				'published'   => $published,
				'live'        => $premiere_on,
			);
		}
		usort(
			$items,
			static function ( array $a, array $b ): int {
				return strcmp( $b['published'], $a['published'] );
			}
		);
		return array_slice( $items, 0, 2000 );
	}

	/**
	 * Read all public Watch pages, including older playable recordings. */
    private static function live_items($includeEnds = false): array {
        if (!function_exists('sml_vd_eligible') || !function_exists('sml_scheduled_live_public_payload') ||
            !function_exists('sml_scheduled_live_library') || !function_exists('sml_scheduled_live_library_key') ||
            !function_exists('sml_scheduled_live_meta_key')) return [];
        global $wpdb;
        $cursor = 0;
        $items = [];
        do {
            $ids = (array)$wpdb->get_col($wpdb->prepare(
                "SELECT DISTINCT user_id FROM {$wpdb->usermeta} WHERE meta_key IN (%s,%s) AND user_id > %d ORDER BY user_id LIMIT 100",
                sml_scheduled_live_meta_key(), sml_scheduled_live_library_key(), $cursor));
            foreach ($ids as $uid) {
                $cursor = (int)$uid;
                foreach (sml_scheduled_live_library($cursor) as $row) {
                    if (empty($row['id']) || ($row['visibility'] ?? '') !== 'public' ||
                        !in_array($row['status'] ?? '', ['scheduled','live','ended'],true) ||
                        (!$includeEnds && $row['status']==='ended' && ($row['recording_status'] ?? '')!=='ready')) continue;
                    $p = sml_scheduled_live_public_payload($cursor,false,$row['id']);
                    if (!$p || $p['id'] !== $row['id']) continue;
                    if ($includeEnds && $p['status'] === 'ended' && ($p['visibility'] ?? '') === 'public' &&
                        strpos($p['watch_url'] ?? '',home_url('/live/')) === 0 && strpos($p['watch_url'],$p['id']) !== false) {
                        $items[$p['watch_url']] = ['loc'=>$p['watch_url'],'id'=>$p['id'],'status'=>'ended','lastmod'=>$p['ended_at'] ?? ''];
                        continue;
                    }
                    if (!sml_vd_eligible($p)) continue;
                    $schema = sml_vd_schema($p);
                    $date = strtotime(($p['updated_at'] ?? '') ?: ($p['created_at'] ?? ''));
                    $items[$p['watch_url']] = [
                        'loc'=>$p['watch_url'], 'lastmod'=>$date && $date <= time() ? gmdate('c',$date) : '',
                        'thumbnail'=>$schema['thumbnailUrl'][0] ?? '', 'title'=>self::clean_text(sml_vd_title($p),100),
                        'description'=>sml_vd_summary($p,600), 'content'=>$schema['contentUrl'] ?? '',
                        'published'=>$schema['uploadDate'] ?? '', 'id'=>$p['id'], 'status'=>$p['status'],
                        'broadcast'=>!empty($schema['publication'])
                    ];
                }
            }
        } while (count($ids) === 100);
        return array_values($items);
    }

	/* =====================================================================
	 * Live watch page SEO
	 *
	 * /live/?room={handle}&stream={id} URLs previously canonicalised to bare
	 * /live/ with a static title and no video markup, so no stream URL could
	 * ever be indexed. Lifecycle now:
	 *
	 *   scheduled/live       -> self-canonical, unique title, VideoObject +
	 *                           BroadcastEvent (the LIVE-badge machinery)
	 *   ended with recording -> canonical to the /watch/ recording, passing
	 *                           the URL's equity to the durable VOD page
	 *   anything else        -> untouched, so junk or dead parameters keep
	 *                           folding into /live/ exactly as before
	 * ================================================================== */

	private static function live_payload(): ?array {
		static $resolved = false;
		static $payload  = null;
		if ( $resolved ) {
			return $payload;
		}
		$resolved = true;

		if ( is_admin() || 0 !== strpos( self::request_path(), '/live' ) ) {
			return null;
		}
		if ( ! function_exists( 'sml_scheduled_live_public_payload' ) || ! function_exists( 'sml_scheduled_live_user_for_handle' ) ) {
			return null;
		}
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- read-only GET context.
		$room   = isset( $_GET['room'] ) ? sanitize_key( wp_unslash( $_GET['room'] ) ) : '';
		$stream = isset( $_GET['stream'] ) ? preg_replace( '/[^A-Za-z0-9]/', '', (string) wp_unslash( $_GET['stream'] ) ) : '';
		// phpcs:enable
		if ( '' === $room ) {
			return null;
		}
		$user = sml_scheduled_live_user_for_handle( $room );
		// Returns a WP_User, not an ID — absint( $user ) would be 0.
		$user_id = $user instanceof WP_User ? (int) $user->ID : 0;
		if ( ! $user_id ) {
			return null;
		}
		/* The bare room URL (/live/?room=handle — the one channel pages, Boost links and the go-live autopost
		   share) resolves to the creator's CURRENT scheduled/live record, so it canonicalises to that stream's
		   URL and carries the same title/BroadcastEvent instead of folding into the generic /live/ page.
		   A room with no current public record stays untouched. (2026-09-15) */
		$candidate = sml_scheduled_live_public_payload( $user_id, false, $stream );
		if ( ! is_array( $candidate ) || (function_exists('sml_vd_eligible') && !sml_vd_eligible($candidate)) ) {
			return null;
		}
		if ( '' !== $stream && (string) ( $candidate['id'] ?? '' ) !== $stream ) {
			return null;
		}
		$payload = $candidate;
		return $payload;
	}

	public static function live_canonical( $canonical ) {
		$payload = self::live_payload();
		if ( ! $payload ) {
			return $canonical;
		}
		$status = (string) ( $payload['status'] ?? '' );
		if ( in_array( $status, array( 'scheduled', 'live' ), true ) ) {
			return esc_url_raw( (string) $payload['watch_url'] );
		}
		if ( 'ended' === $status && ! empty( $payload['recording_url'] ) ) {
			return esc_url_raw( (string) $payload['watch_url'] );
		}
		return $canonical;
	}

	public static function live_title( $title ) {
		$payload = self::live_payload();
		if ( ! $payload || ! in_array( (string) ( $payload['status'] ?? '' ), array( 'scheduled', 'live' ), true ) ) {
			return $title;
		}
		$name    = self::clean_text( (string) ( $payload['title'] ?? '' ), 80 );
		$creator = self::clean_text( (string) ( $payload['creator_name'] ?? '' ), 40 );
		if ( '' === $name ) {
			return $title;
		}
		if ( 'live' === (string) $payload['status'] ) {
			return 'LIVE: ' . $name . ( $creator ? ' — ' . $creator : '' );
		}
		$when = strtotime( (string) ( $payload['scheduled_at'] ?? '' ) );
		$day  = $when ? gmdate( 'M j', $when ) : '';
		return $name . ' — ' . trim( ( $creator ? $creator . ' ' : '' ) . 'Live Stream' . ( $day ? ' ' . $day : '' ) );
	}

	public static function live_description( $description ) {
		$payload = self::live_payload();
		if ( ! $payload || ! in_array( (string) ( $payload['status'] ?? '' ), array( 'scheduled', 'live' ), true ) ) {
			return $description;
		}
		$text = self::clean_text( (string) ( $payload['description'] ?? '' ), 158 );
		return '' !== $text ? $text : $description;
	}

	public static function live_schema(): void {
		$payload = self::live_payload();
        if (function_exists('sml_vd_schema') && ($schema = sml_vd_schema($payload))) {
            echo '<script type="application/ld+json">'.wp_json_encode($schema,JSON_HEX_TAG).'</script>';
        }
	}

	public static function robots_txt( string $output, bool $public ): string {
		if ( ! $public ) {
			return $output;
		}
		// One primary Rank Math index plus one SML extension index. This also
		// removes the stale yourdomain.com placeholder stored in Rank Math.
		$output = (string) preg_replace( '/^\s*Sitemap:\s*\S+\s*$/mi', '', $output );
		$output = trim( (string) preg_replace( "/\n{3,}/", "\n\n", $output ) );
		$output .= "\n\n# Canonical sitemap discovery\n";
		$output .= 'Sitemap: ' . home_url( '/sitemap_index.xml' ) . "\n";
		$output .= 'Sitemap: ' . home_url( '/sml-sitemap.xml' ) . "\n";
		return $output;
	}

	public static function invalidate(): void {
		delete_transient( self::VIDEO_CACHE );
		delete_transient( 'jetpack_news_sitemap_xml' );
	}

	/* =====================================================================
	 * Livestream Indexing API pinger
	 *
	 * Livestream pages carrying BroadcastEvent are one of the two content
	 * types Google's Indexing API officially supports, and the only way
	 * Google reliably discovers a stream while it is still on air. ONLY live
	 * URLs are ever submitted — pushing the /watch/ VODs through this API
	 * would be off-label and policy-risky; they are covered by the sitemap.
	 *
	 * Dormant until a service-account JSON key is saved under Settings ->
	 * Video SEO and that account is added as an Owner in Search Console.
	 * ================================================================== */

	private static function service_account(): ?array {
		$raw = get_option( self::SA_OPTION, '' );
		if ( ! is_string( $raw ) || '' === trim( $raw ) ) {
			return null;
		}
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) || empty( $data['client_email'] ) || empty( $data['private_key'] ) || empty( $data['token_uri'] ) ) {
			return null;
		}
		return $data;
	}

	public static function cron_schedules( array $schedules ): array {
		if ( ! isset( $schedules['sml_gsm_10min'] ) ) {
			$schedules['sml_gsm_10min'] = array(
				'interval' => 600,
				'display'  => 'Every 10 minutes (SML video SEO)',
			);
		}
		return $schedules;
	}

	public static function maybe_schedule_ping(): void {
		$configured = null !== self::service_account();
		$scheduled  = wp_next_scheduled( self::CRON_HOOK );
		if ( $configured && ! $scheduled ) {
			wp_schedule_event( time() + 60, 'sml_gsm_10min', self::CRON_HOOK );
		} elseif ( ! $configured && $scheduled ) {
			wp_clear_scheduled_hook( self::CRON_HOOK );
		}
	}

	private static function b64url( string $data ): string {
		return rtrim( strtr( base64_encode( $data ), '+/', '-_' ), '=' ); // phpcs:ignore -- RFC 7515 JOSE encoding for the Google OAuth JWT, not obfuscation.
	}

	private static function access_token(): string {
		$cached = get_transient( self::TOKEN_CACHE );
		if ( is_string( $cached ) && '' !== $cached ) {
			return $cached;
		}
		$sa = self::service_account();
		if ( ! $sa ) {
			return '';
		}
		$now    = time();
		$claims = array(
			'iss'   => $sa['client_email'],
			'scope' => 'https://www.googleapis.com/auth/indexing',
			'aud'   => $sa['token_uri'],
			'iat'   => $now,
			'exp'   => $now + 3600,
		);
		$signing_input = self::b64url( (string) wp_json_encode( array( 'alg' => 'RS256', 'typ' => 'JWT' ) ) )
			. '.' . self::b64url( (string) wp_json_encode( $claims ) );
		$signature = '';
		$key       = openssl_pkey_get_private( (string) $sa['private_key'] );
		if ( ! $key || ! openssl_sign( $signing_input, $signature, $key, OPENSSL_ALGO_SHA256 ) ) {
			self::log_ping( 'token', 'error', 'private key rejected by openssl' );
			return '';
		}
		$response = wp_remote_post(
			(string) $sa['token_uri'],
			array(
				'timeout' => 15,
				'body'    => array(
					'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
					'assertion'  => $signing_input . '.' . self::b64url( $signature ),
				),
			)
		);
		if ( is_wp_error( $response ) ) {
			self::log_ping( 'token', 'error', $response->get_error_message() );
			return '';
		}
		$body  = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$token = is_array( $body ) ? (string) ( $body['access_token'] ?? '' ) : '';
		if ( '' === $token ) {
			self::log_ping( 'token', 'error', 'HTTP ' . wp_remote_retrieve_response_code( $response ) . ' from token endpoint' );
			return '';
		}
		set_transient( self::TOKEN_CACHE, $token, 3300 );
		return $token;
	}

	/** Public entry for other plugins (playlists, …): notify Google's Indexing API when a service account is configured. */
	public static function notify_url( string $url ): bool {
		if ( null === self::service_account() ) { return false; }
		return self::publish_url( $url );
	}

	private static function publish_url( string $url ): bool {
		$token = self::access_token();
		if ( '' === $token ) {
			return false;
		}
		$response = wp_remote_post(
			'https://indexing.googleapis.com/v3/urlNotifications:publish',
			array(
				'timeout' => 15,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
				),
				'body'    => (string) wp_json_encode(
					array(
						'url'  => $url,
						'type' => 'URL_UPDATED',
					)
				),
			)
		);
		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$ok   = 200 === $code;
		self::log_ping( $url, $ok ? 'ok' : 'error', is_wp_error( $response ) ? $response->get_error_message() : 'HTTP ' . $code );
		return $ok;
	}

	private static function log_ping( string $url, string $result, string $detail ): void {
		$log   = get_option( self::PING_LOG, array() );
		$log   = is_array( $log ) ? $log : array();
		$log[] = array(
			'at'     => gmdate( 'c' ),
			'url'    => $url,
			'result' => $result,
			'detail' => $detail,
		);
		update_option( self::PING_LOG, array_slice( $log, -20 ), false );
	}

	/**
	 * Announce every public stream whose (id, status) pair has not been
	 * announced yet: once when scheduled, once when it goes live, once when it
	 * ends (so Google recrawls and sees the canonical hand-off to the VOD).
	 */
	public static function run_live_ping(): void {
		if ( ! self::service_account() || ! function_exists( 'sml_scheduled_live_public_payload' ) || ! function_exists( 'sml_scheduled_live_meta_key' ) ) {
			return;
		}
        $pinged = (array)get_option(self::PINGED_OPTION, []);
        $changed = false;
        $active = [];
        $attempts = 0;
        $known = [];
        foreach ($pinged as $previous=>$when) $known[explode(':',$previous,2)[0]] = $previous;
        foreach (self::live_items(true) as $item) {
            $previous = $known[$item['id']] ?? '';
            if (empty($item['broadcast']) && ($item['status'] !== 'ended' || !$previous)) continue;
            $key = $item['id'].':'.$item['status'].':'.md5($item['loc'].$item['lastmod']);
            $active[] = $key;
			if ( isset( $pinged[ $key ] ) ) {
				continue;
			}
			if (++$attempts > 10) { if ($previous) $active[] = $previous; continue; }
            if ( self::publish_url( $item['loc'] ) ) {
				$pinged[ $key ] = time();
				$changed        = true;
			} elseif ($previous) { $active[] = $previous; }
		}
		if ( $changed ) {
			asort( $pinged );
			update_option( self::PINGED_OPTION, array_intersect_key($pinged, array_flip($active)), false );
		}
	}

	/* ---------------- Settings -> Video SEO ---------------- */

	public static function settings_menu(): void {
		add_options_page( 'Video SEO', 'Video SEO', 'manage_options', 'sml-video-seo', array( __CLASS__, 'settings_page' ) );
	}

	public static function settings_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$sa  = self::service_account();
		$log = get_option( self::PING_LOG, array() );
		echo '<div class="wrap"><h1>Video SEO</h1>';
		echo '<p>Sitemap: <a href="' . esc_url( home_url( '/sml-video-sitemap.xml' ) ) . '" target="_blank" rel="noopener">sml-video-sitemap.xml</a> — article videos, /watch/ VODs, and public scheduled/live streams. Submit <code>' . esc_html( home_url( '/sml-sitemap.xml' ) ) . '</code> in Search Console once.</p>';
		echo '<h2>Livestream Indexing API</h2>';
		if ( $sa ) {
			echo '<p><span style="color:#1a7f37">&#10003;</span> Service account <code>' . esc_html( (string) $sa['client_email'] ) . '</code> configured; the 10-minute pinger is active. That address must be added as an <strong>Owner</strong> of the Search Console property or every ping returns 403.</p>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-bottom:12px">';
			wp_nonce_field( 'sml_gsm_ping_now' );
			echo '<input type="hidden" name="action" value="sml_gsm_ping_now">';
			submit_button( 'Run ping cycle now', 'secondary', 'submit', false );
			echo '</form>';
		} else {
			echo '<p><strong>Not configured.</strong> Livestreams still reach Google through the sitemap, but only the Indexing API gets a stream discovered while it is on air. Create a Google Cloud service account with the Indexing API enabled, add its email as an Owner in Search Console, then paste its JSON key here.</p>';
		}
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		wp_nonce_field( 'sml_gsm_save_sa' );
		echo '<input type="hidden" name="action" value="sml_gsm_save_sa">';
		echo '<textarea name="sa_json" rows="6" style="width:100%;max-width:720px" placeholder=\'{"type":"service_account","client_email":"...","private_key":"..."}\'>';
		echo '</textarea><p><em>Leave empty and save to remove the stored key.</em></p>';
		submit_button( 'Save key' );
		echo '</form>';
		if ( is_array( $log ) && $log ) {
			echo '<h2>Recent pings</h2><table class="widefat striped"><thead><tr><th>When (UTC)</th><th>URL</th><th>Result</th><th>Detail</th></tr></thead><tbody>';
			foreach ( array_reverse( $log ) as $row ) {
				echo '<tr><td>' . esc_html( (string) ( $row['at'] ?? '' ) ) . '</td><td>' . esc_html( (string) ( $row['url'] ?? '' ) ) . '</td><td>' . esc_html( (string) ( $row['result'] ?? '' ) ) . '</td><td>' . esc_html( (string) ( $row['detail'] ?? '' ) ) . '</td></tr>';
			}
			echo '</tbody></table>';
		}
		echo '</div>';
	}

	public static function settings_save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'sml_gsm_save_sa' );
		$raw = isset( $_POST['sa_json'] ) ? trim( (string) wp_unslash( $_POST['sa_json'] ) ) : '';
		if ( '' === $raw ) {
			delete_option( self::SA_OPTION );
		} else {
			$data = json_decode( $raw, true );
			if ( ! is_array( $data ) || empty( $data['client_email'] ) || empty( $data['private_key'] ) ) {
				wp_die( 'That is not a service-account JSON key (client_email and private_key are required). Go back and paste the full file.' );
			}
			update_option( self::SA_OPTION, $raw, false );
		}
		delete_transient( self::TOKEN_CACHE );
		self::maybe_schedule_ping();
		wp_safe_redirect( admin_url( 'options-general.php?page=sml-video-seo' ) );
		exit;
	}

	public static function settings_ping_now(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'sml_gsm_ping_now' );
		self::run_live_ping();
		wp_safe_redirect( admin_url( 'options-general.php?page=sml-video-seo' ) );
		exit;
	}
}

SML_Google_Sitemaps::boot();
register_activation_hook( __FILE__, array( 'SML_Google_Sitemaps', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'SML_Google_Sitemaps', 'deactivate' ) );
