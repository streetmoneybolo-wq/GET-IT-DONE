<?php
/**
 * Plugin Name: SML Live Watch Reliability
 * Description: Final-response SEO and sitemap-cache guard for public scheduled/live Watch pages.
 * Version: 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/** Resolve only a specific, public stream named by the clean Watch URL. */
function sml_lwr_payload() {
	if ( ! function_exists( 'sml_cu_ctx' ) || ! function_exists( 'sml_scheduled_live_user_for_handle' ) || ! function_exists( 'sml_scheduled_live_public_payload' ) ) {
		return null;
	}
	$ctx = sml_cu_ctx();
	if ( 'live' !== ( $ctx['kind'] ?? '' ) || empty( $ctx['handle'] ) || empty( $ctx['id'] ) ) {
		return null;
	}
	$user = sml_scheduled_live_user_for_handle( (string) $ctx['handle'] );
	if ( ! $user || empty( $user->ID ) ) {
		return null;
	}
	$payload = sml_scheduled_live_public_payload( absint( $user->ID ), false, (string) $ctx['id'] );
	if ( ! is_array( $payload ) || ! in_array( (string) ( $payload['status'] ?? '' ), array( 'scheduled', 'live' ), true ) ) {
		return null;
	}
	return $payload;
}

/**
 * Some head/canonical emitters register their last filter at PHP_INT_MAX after
 * the clean-URL repair has run. Re-apply the authoritative per-stream URL at
 * the final output boundary, without changing the generic /live/ hub.
 */
add_action( 'wp', function () {
	$payload = sml_lwr_payload();
	if ( ! $payload ) {
		return;
	}
	$url = esc_url_raw( (string) ( $payload['watch_url'] ?? '' ) );
	if ( '' === $url ) {
		return;
	}
	add_filter( 'rank_math/frontend/canonical', static function ( $canonical ) use ( $url ) {
		return $url;
	}, PHP_INT_MAX );
}, PHP_INT_MAX );

/** Add stream-aware SEO to the final HTML even when a competing template/head hook omitted it. */
add_action( 'init', function () {
	$ctx = function_exists( 'sml_cu_ctx' ) ? sml_cu_ctx() : array();
	if ( 'live' !== ( $ctx['kind'] ?? '' ) || empty( $ctx['id'] ) || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	ob_start( static function ( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<head' ) ) {
			return $html;
		}
		$payload = sml_lwr_payload();
		if ( ! $payload ) {
			return $html;
		}
		$url = esc_url_raw( (string) ( $payload['watch_url'] ?? '' ) );
		if ( '' !== $url ) {
			$canonical = '<link rel="canonical" href="' . esc_url( $url ) . '">';
			if ( preg_match( '/<link\b(?=[^>]*\brel=["\']canonical["\'])[^>]*>/i', $html ) ) {
				$html = preg_replace( '/<link\b(?=[^>]*\brel=["\']canonical["\'])[^>]*>/i', $canonical, $html, 1 );
			} else {
				$html = preg_replace_callback( '/<head(\s[^>]*)?>/i', static function ( $match ) use ( $canonical ) {
					return $match[0] . "\n" . $canonical;
				}, $html, 1 );
			}
		}

		/* The normal schema plugin owns this markup when it runs. Add a fallback
		 * only when the final document proves that it did not emit VideoObject. */
		if ( ! preg_match( '/["\']@type["\']\s*:\s*["\']VideoObject["\']/i', $html ) ) {
			$thumbnail = esc_url_raw( (string) ( $payload['thumbnail_url'] ?? '' ) );
			$title     = sanitize_text_field( (string) ( $payload['title'] ?? '' ) );
			$start     = sanitize_text_field( (string) ( $payload['scheduled_at'] ?? '' ) );
			if ( '' !== $thumbnail && '' !== $title && '' !== $start && '' !== $url ) {
				$description = trim( wp_strip_all_tags( (string) ( $payload['description'] ?? '' ) ) );
				$schema      = array(
					'@context'     => 'https://schema.org',
					'@type'        => 'VideoObject',
					'@id'          => $url . '#video',
					'name'         => $title,
					'description'  => '' !== $description ? $description : $title . ' — live on StockMarketLoop.',
					'thumbnailUrl' => array( $thumbnail ),
					'uploadDate'   => $start,
					'url'          => $url,
					'publication'  => array(
						'@type'           => 'BroadcastEvent',
						'isLiveBroadcast' => true,
						'startDate'       => $start,
					),
				);
				if ( ! empty( $payload['creator']['name'] ) ) {
					$schema['author'] = array(
					'@type' => 'Person',
					'name'  => sanitize_text_field( (string) $payload['creator']['name'] ),
				);
					if ( ! empty( $payload['creator']['url'] ) ) {
						$schema['author']['url'] = esc_url_raw( (string) $payload['creator']['url'] );
					}
				}
				$tag = '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
				if ( false !== stripos( $html, '</head>' ) ) {
					$html = preg_replace( '/<\/head>/i', $tag . "\n</head>", $html, 1 );
				}
			}
		}
		return $html;
	} );
}, -9998 );

/** Invalidate the cached video sitemap whenever scheduled/live public metadata changes. */
function sml_lwr_invalidate_live_sitemap( $meta_id, $user_id, $meta_key ) {
	$keys = array();
	if ( function_exists( 'sml_scheduled_live_meta_key' ) ) {
		$keys[] = sml_scheduled_live_meta_key();
	}
	if ( function_exists( 'sml_scheduled_live_library_key' ) ) {
		$keys[] = sml_scheduled_live_library_key();
	}
	if ( ! in_array( (string) $meta_key, $keys, true ) ) {
		return;
	}
	if ( class_exists( 'SML_Google_Sitemaps' ) && is_callable( array( 'SML_Google_Sitemaps', 'invalidate' ) ) ) {
		SML_Google_Sitemaps::invalidate();
	}
}
add_action( 'added_user_meta', 'sml_lwr_invalidate_live_sitemap', 10, 3 );
add_action( 'updated_user_meta', 'sml_lwr_invalidate_live_sitemap', 10, 3 );
add_action( 'deleted_user_meta', 'sml_lwr_invalidate_live_sitemap', 10, 3 );
