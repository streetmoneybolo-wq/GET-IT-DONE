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
	if ( ! function_exists('sml_vd_eligible') || ! sml_vd_eligible($payload) || $payload['id'] !== $ctx['id'] ) {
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
        return preg_replace_callback('~<head\b[^>]*>.*?</head>~is', static function ($match) use ($payload) {
            return sml_vd_head($match[0], $payload);
        }, $html, 1);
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
