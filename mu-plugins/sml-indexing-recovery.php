<?php
/**
 * Plugin Name: SML Indexing Recovery
 * Description: Keeps the priority public articles discoverable and indexable with a small, verified sitemap, self-canonical output, archive cross-links, and a daily crawl-health snapshot. This does not weaken account, API, or link-tracker protection.
 * Version: 1.0.0
 * Author: StockMarketLoop
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/*
 * These are deliberately only public URLs verified to return HTTP 200 on
 * 2026-12-17. Keep this list small: a sitemap is a promise that every URL is
 * canonical, public, and worth crawling.
 */
if ( ! function_exists( 'sml_ir_priority_paths' ) ) {

	function sml_ir_priority_paths() {
		$paths = array(
			'/auid-december-3-2026-alert-price-recap/' => 'AUID alert price recap | StockMarketLoop',
			'/n/grandmasterobi/worx-short-interest-december-2026/' => 'WORX short-interest market letter | StockMarketLoop',
			'/trnr-stock-vaughn-alert-030-reported-141-peak/' => 'TRNR Stock-Vaughn alert recap | StockMarketLoop',
			'/n/grandmasterobi/sndk-chart-update-support-resistance-december-2026/' => 'SNDK chart update market letter | StockMarketLoop',
			'/news/retail-trader-spotlight/' => 'Retail Trader Spotlight | StockMarketLoop',
			'/news/' => 'StockMarketLoop News',
			'/n/' => 'Loop Letters | StockMarketLoop',
		);
		return (array) apply_filters( 'sml_ir_priority_paths', $paths );
	}

	function sml_ir_request_path() {
		$uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$path = (string) wp_parse_url( $uri, PHP_URL_PATH );
		return '/' . trim( $path, '/' ) . '/';
	}

	/** Fail closed for deleted, gated, password-protected or intentionally noindexed stories. */
	function sml_ir_priority_eligible( $path ) {
		if ( '/news/retail-trader-spotlight/' === $path ) {
			if ( ! function_exists( 'sml_spotlight_query_args' ) || ! class_exists( 'WP_Query' ) ) { return false; }
			$query = new WP_Query( sml_spotlight_query_args() + array( 'posts_per_page' => 1, 'fields' => 'ids' ) );
			return $query->have_posts();
		}
		if ( preg_match( '#^/n/([^/]+)/([^/]+)/$#', $path, $match ) ) {
			if ( ! function_exists( 'sml_lls_letter_by_slug' ) || ! function_exists( 'sml_lls_letter_url' ) || ! function_exists( 'sml_lls_get' ) || ! function_exists( 'sml_lls_is_indexable' ) ) { return false; }
			// Use the active reader's resolver, so duplicate slugs behave exactly like the public route.
			$row = sml_lls_letter_by_slug( $match[2] );
			return is_array( $row ) && 'published' === $row['status'] && 'public' === $row['visibility']
				&& home_url( $path ) === sml_lls_letter_url( $row ) && sml_lls_is_indexable( $row, sml_lls_get( $row['id'] ) );
		}
		$post_id = (int) url_to_postid( home_url( $path ) );
		if ( ! $post_id ) { return false; }
		$post = get_post( $post_id );
		if ( ! $post || 'publish' !== $post->post_status || '' !== (string) $post->post_password || ! is_post_publicly_viewable( $post ) ) { return false; }
		$robots = get_post_meta( $post_id, 'rank_math_robots', true );
		if ( ( is_array( $robots ) && in_array( 'noindex', $robots, true ) ) || ( is_string( $robots ) && false !== stripos( $robots, 'noindex' ) ) ) { return false; }
		return '1' !== (string) get_post_meta( $post_id, '_yoast_wpseo_meta-robots-noindex', true );
	}

	function sml_ir_context() {
		$path  = sml_ir_request_path();
		$paths = sml_ir_priority_paths();
		if ( ! isset( $paths[ $path ] ) || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! sml_ir_priority_eligible( $path ) ) {
			return null;
		}
		return array(
			'path'      => $path,
			'url'       => home_url( $path ),
			'title'     => (string) $paths[ $path ],
			'indexable' => true,
		);
	}

	/** Search-facing metadata for the public Retail Trader Spotlight archive. */
	function sml_ir_is_spotlight_archive() {
		return '/news/retail-trader-spotlight/' === sml_ir_request_path() && ! is_admin();
	}

	function sml_ir_spotlight_title() {
		return 'Retail Trader Spotlight: Verified Stock Alerts | StockMarketLoop';
	}

	function sml_ir_spotlight_description() {
		return 'Track verified stock alerts, price targets, charts and follow-up recaps from Stock-Vaughn and other retail traders on StockMarketLoop.';
	}

	add_filter( 'rank_math/frontend/title', function ( $title ) {
		return sml_ir_is_spotlight_archive() ? sml_ir_spotlight_title() : $title;
	}, 30 );
	add_filter( 'rank_math/frontend/description', function ( $description ) {
		return sml_ir_is_spotlight_archive() ? sml_ir_spotlight_description() : $description;
	}, 30 );
	add_filter( 'rank_math/opengraph/title', function ( $title ) {
		return sml_ir_is_spotlight_archive() ? sml_ir_spotlight_title() : $title;
	}, 30 );
	add_filter( 'rank_math/opengraph/description', function ( $description ) {
		return sml_ir_is_spotlight_archive() ? sml_ir_spotlight_description() : $description;
	}, 30 );
	add_filter( 'rank_math/opengraph/facebook/og_title', function ( $title ) {
		return sml_ir_is_spotlight_archive() ? sml_ir_spotlight_title() : $title;
	}, 30 );
	add_filter( 'rank_math/opengraph/facebook/og_description', function ( $description ) {
		return sml_ir_is_spotlight_archive() ? sml_ir_spotlight_description() : $description;
	}, 30 );
	add_filter( 'rank_math/opengraph/twitter/twitter_title', function ( $title ) {
		return sml_ir_is_spotlight_archive() ? sml_ir_spotlight_title() : $title;
	}, 30 );
	add_filter( 'rank_math/opengraph/twitter/twitter_description', function ( $description ) {
		return sml_ir_is_spotlight_archive() ? sml_ir_spotlight_description() : $description;
	}, 30 );

	/** Give search engines a truthful collection entity and a short item list. */
	function sml_ir_spotlight_schema_markup() {
		if ( ! sml_ir_is_spotlight_archive() ) { return ''; }
		$base  = home_url( '/news/retail-trader-spotlight/' );
		$items = array(
			array( 'url' => home_url( '/auid-december-3-2026-alert-price-recap/' ), 'name' => 'AUID alert price recap' ),
			array( 'url' => home_url( '/trnr-stock-vaughn-alert-030-reported-141-peak/' ), 'name' => 'TRNR Stock-Vaughn alert recap' ),
			array( 'url' => home_url( '/n/grandmasterobi/worx-short-interest-december-2026/' ), 'name' => 'WORX short-interest market letter' ),
			array( 'url' => home_url( '/n/grandmasterobi/sndk-chart-update-support-resistance-december-2026/' ), 'name' => 'SNDK chart update market letter' ),
		);
		$list = array();
		foreach ( $items as $index => $item ) {
			$list[] = array( '@type' => 'ListItem', 'position' => $index + 1, 'name' => $item['name'], 'url' => $item['url'] );
		}
		$schema = array(
			'@context'    => 'https://schema.org',
			'@type'       => 'CollectionPage',
			'@id'         => $base . '#webpage',
			'url'         => $base,
			'name'        => sml_ir_spotlight_title(),
			'description' => sml_ir_spotlight_description(),
			'isPartOf'    => array( '@id' => home_url( '/#website' ) ),
			'about'       => array( '@type' => 'Thing', 'name' => 'Stock market alerts and verified price-action recaps' ),
			'mainEntity'  => array( '@type' => 'ItemList', 'itemListElement' => $list ),
		);
		return '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>\n';
	}
	function sml_ir_spotlight_schema() { echo sml_ir_spotlight_schema_markup(); }
	add_action( 'wp_head', 'sml_ir_spotlight_schema', 99 );

	/** Return an honest modified/published timestamp when the URL is a custom Loop Letter. */
	function sml_ir_lastmod_for_path( $path ) {
		$post_id = function_exists( 'url_to_postid' ) ? (int) url_to_postid( home_url( $path ) ) : 0;
		if ( $post_id && 'publish' === get_post_status( $post_id ) ) {
			$modified = get_post_modified_time( 'c', true, $post_id );
			if ( $modified ) { return $modified; }
		}
		if ( function_exists( 'sml_letters_table' ) && preg_match( '#^/n/([^/]+)/([^/]+)/$#', $path, $match ) ) {
			global $wpdb;
			$handle = rawurldecode( $match[1] );
			$slug   = sanitize_title( rawurldecode( $match[2] ) );
			$author = (int) $wpdb->get_var( $wpdb->prepare( "SELECT user_id FROM {$wpdb->usermeta} WHERE meta_key = 'smll_handle' AND meta_value = %s LIMIT 1", $handle ) );
			$table  = sml_letters_table( 'posts' );
			if ( $author && $table && $slug ) {
				$published = $wpdb->get_var( $wpdb->prepare( "SELECT published_at FROM {$table} WHERE author_id = %d AND slug = %s AND status = 'published' ORDER BY published_at DESC LIMIT 1", $author, $slug ) );
				$timestamp = $published ? strtotime( (string) $published . ' UTC' ) : 0;
				if ( $timestamp ) { return gmdate( 'c', $timestamp ); }
			}
		}
		return '';
	}

	/** Serve a dedicated, valid XML sitemap without an X-Robots noindex header. */
	function sml_ir_serve_sitemap() {
		if ( '/sml-priority-sitemap.xml/' !== sml_ir_request_path() || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		$xml  = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		$xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
		foreach ( sml_ir_priority_paths() as $path => $unused_title ) {
			if ( ! sml_ir_priority_eligible( $path ) ) { continue; }
			$url = home_url( $path );
			$xml .= '<url><loc>' . esc_url( $url ) . '</loc>';
			$lastmod = sml_ir_lastmod_for_path( $path );
			if ( $lastmod ) { $xml .= '<lastmod>' . esc_html( $lastmod ) . '</lastmod>'; }
			$xml .= '<changefreq>daily</changefreq><priority>0.8</priority></url>' . "\n";
		}
		$xml .= '</urlset>';

		status_header( 200 );
		header( 'Content-Type: application/xml; charset=UTF-8' );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Cache-Control: public, max-age=300' );
		echo $xml; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped — XML is built from escaped values.
		exit;
	}
	add_action( 'template_redirect', 'sml_ir_serve_sitemap', 0 );

	/** Add the sitemap to supported sitemap indexes when Rank Math/Yoast exposes one. */
	function sml_ir_append_sitemap_index( $xml ) {
		if ( ! is_string( $xml ) || false !== strpos( $xml, 'sml-priority-sitemap.xml' ) ) { return $xml; }
		$entry = "\n<sitemap><loc>" . esc_url( home_url( '/sml-priority-sitemap.xml' ) ) . "</loc></sitemap>\n";
		if ( false !== stripos( $xml, '</sitemapindex>' ) ) {
			return preg_replace( '#</sitemapindex>#i', $entry . '</sitemapindex>', $xml, 1 );
		}
		return $xml . $entry;
	}
	add_filter( 'rank_math/sitemap/index', 'sml_ir_append_sitemap_index', 99 );
	add_filter( 'wpseo_sitemap_index', 'sml_ir_append_sitemap_index', 99 );

	/** Advertise the dedicated sitemap after the site's own robots builder runs. */
	function sml_ir_robots_txt( $output, $public ) {
		if ( ! $public || ! is_string( $output ) || false !== strpos( $output, 'sml-priority-sitemap.xml' ) ) { return $output; }
		return rtrim( $output ) . "\nSitemap: " . home_url( '/sml-priority-sitemap.xml' ) . "\n";
	}
	/* Register immediately: some WordPress.com robots handlers render before wp_loaded. */
	add_filter( 'robots_txt', 'sml_ir_robots_txt', PHP_INT_MAX, 2 );

	/**
	 * Priority pages are all public. Strip accidental page-level noindex/canonical
	 * duplicates from the final HTML while leaving every other route untouched.
	 */
	function sml_ir_rewrite_head( $html ) {
		$ctx = sml_ir_context();
		if ( ! $ctx || ! is_string( $html ) || false === stripos( $html, '</head>' ) ) { return $html; }
		$canonical = '<link rel="canonical" href="' . esc_url( $ctx['url'] ) . '" />';
		$html      = preg_replace( "#<link\\b[^>]*\\brel=[\"']canonical[\"'][^>]*>#i", '', $html );
		// Respect all existing crawler directives, including plugin- or route-specific noindex.
		$inject = $canonical;
		if ( sml_ir_is_spotlight_archive() ) {
			$title = esc_html( sml_ir_spotlight_title() );
			$desc  = esc_attr( sml_ir_spotlight_description() );
			$html  = preg_replace( '#<title\\b[^>]*>.*?</title>#is', '', $html, 1 );
			foreach ( array( 'description', 'og:title', 'og:description', 'twitter:title', 'twitter:description' ) as $name ) {
				$attr = ( false !== strpos( $name, ':' ) ) ? 'property' : 'name';
				$html = preg_replace( "#<meta\\b[^>]*" . $attr . "=[\\\"']" . preg_quote( $name, '#' ) . "[\\\"'][^>]*>#i", '', $html );
			}
			$inject .= '<title>' . $title . '</title>'
				. '<meta name="description" content="' . $desc . '">'
				. '<meta property="og:title" content="' . esc_attr( sml_ir_spotlight_title() ) . '">'
				. '<meta property="og:description" content="' . $desc . '">'
				. '<meta name="twitter:title" content="' . $title . '">'
				. '<meta name="twitter:description" content="' . $desc . '">'
				. '<meta name="twitter:card" content="summary_large_image">';
			if ( false === strpos( $html, '"@type":"CollectionPage"' ) ) { $inject .= sml_ir_spotlight_schema_markup(); }
		}
		return preg_replace( '#</head>#i', $inject . '</head>', $html, 1 );
	}
	add_action( 'template_redirect', function () {
		if ( sml_ir_context() ) {
			if ( ! headers_sent() ) { header( 'X-SML-Indexing-Guard: public-indexable' ); }
			ob_start( 'sml_ir_rewrite_head' );
		}
	}, -9999 );

	/** Give the public archives a small, crawlable path to the priority stories. */
	function sml_ir_priority_nav_html() {
		$links = array(
			'/auid-december-3-2026-alert-price-recap/' => 'AUID alert recap',
			'/trnr-stock-vaughn-alert-030-reported-141-peak/' => 'TRNR alert recap',
			'/n/grandmasterobi/worx-short-interest-december-2026/' => 'WORX short-interest letter',
			'/n/grandmasterobi/sndk-chart-update-support-resistance-december-2026/' => 'SNDK chart update letter',
		);
		$out = '<nav class="sml-indexing-recovery-links" aria-label="Priority market reports"><strong>Priority market reports</strong><ul>';
		foreach ( $links as $url => $label ) {
			$out .= '<li><a href="' . esc_url( home_url( $url ) ) . '">' . esc_html( $label ) . '</a></li>';
		}
		return $out . '</ul></nav>';
	}

	function sml_ir_archive_links() {
		$path = sml_ir_request_path();
		if ( ! in_array( $path, array( '/news/', '/news/retail-trader-spotlight/', '/n/' ), true ) || is_admin() ) { return; }
		echo sml_ir_priority_nav_html();
	}
	add_action( 'wp_footer', 'sml_ir_archive_links', 20 );

	/* Some SML archive renders are app shells without wp_footer. Add the same
	   links at the final HTML boundary so crawlers still see them server-side. */
	function sml_ir_archive_buffer( $html ) {
		$path = sml_ir_request_path();
		if ( ! in_array( $path, array( '/news/', '/news/retail-trader-spotlight/', '/n/' ), true ) || ! is_string( $html ) || false === stripos( $html, '</body>' ) || false !== strpos( $html, 'sml-indexing-recovery-links' ) ) {
			return $html;
		}
		return preg_replace( '#</body>#i', sml_ir_priority_nav_html() . '</body>', $html, 1 );
	}
	add_action( 'template_redirect', function () {
		$path = sml_ir_request_path();
		if ( in_array( $path, array( '/news/', '/news/retail-trader-spotlight/', '/n/' ), true ) && ! is_admin() ) {
			ob_start( 'sml_ir_archive_buffer' );
		}
	}, -9998 );

	/** Normalize multi-value HTTP headers without producing array conversion warnings. */
	function sml_ir_header_text( $response, $header ) {
		$value = wp_remote_retrieve_header( $response, $header );
		if ( is_array( $value ) ) {
			$values = array();
			foreach ( $value as $item ) { if ( is_scalar( $item ) ) { $values[] = (string) $item; } }
			return implode( ', ', $values );
		}
		return is_scalar( $value ) ? (string) $value : '';
	}

	/** A low-cost daily smoke test; stored for diagnostics, never shown to crawlers. */
	function sml_ir_health_check() {
		$results = array();
		foreach ( sml_ir_priority_paths() as $path => $unused_title ) {
			$response = wp_safe_remote_get( home_url( $path ), array(
				'timeout'    => 12,
				'redirection'=> 3,
				'user-agent' => 'StockMarketLoop-IndexHealth/1.0 (+https://stockmarketloop.com)',
			) );
			$results[ $path ] = is_wp_error( $response ) ? array( 'status' => 0, 'error' => $response->get_error_code() ) : array(
				'status'    => (int) wp_remote_retrieve_response_code( $response ),
				'canonical' => sml_ir_header_text( $response, 'link' ),
				'robots'    => sml_ir_header_text( $response, 'x-robots-tag' ),
			);
		}
		update_option( 'sml_ir_health_last', array( 'checked_at' => gmdate( 'c' ), 'results' => $results ), false );
	}
	add_action( 'sml_ir_daily_health_check', 'sml_ir_health_check' );
	add_action( 'init', function () {
		if ( ! wp_next_scheduled( 'sml_ir_daily_health_check' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'sml_ir_daily_health_check' );
		}
	} );
}

