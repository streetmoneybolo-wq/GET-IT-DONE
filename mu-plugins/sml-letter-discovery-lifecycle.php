<?php
/**
 * Plugin Name: SML Letter Discovery Lifecycle
 * Description: Flush letter discovery caches and queue bounded IndexNow updates after successful editor mutations.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Only handle known editor routes. Publication already has its own handler. */
function sml_ldl_route_id( $request ) {
	if ( 'POST' !== strtoupper( $request->get_method() ) ) { return 0; }
	$route = $request->get_route();
	if ( preg_match( '#^/(?:sml-letters/v1/letters/(\d+)(?:/delete)?|sml-letter-studio/v1/letter/(\d+)(?:/unpublish|/upload|/card)?)$#', $route, $match ) ) { return (int) ( ! empty( $match[1] ) ? $match[1] : ( $match[2] ?? 0 ) ); }
	return preg_match( '#^/(?:sml-seo/v1/meta|sml-letters-seo/v1/letter)/(\d+)$#', $route, $match ) ? (int) $match[1] : 0;
}

/** A removal notice may refer only to a previously public, published URL. */
function sml_ldl_previous_public_url( $row ) {
	if ( ! is_array( $row ) || empty( $row['id'] ) || empty( $row['slug'] ) || 'published' !== ( $row['status'] ?? '' ) || 'public' !== ( $row['visibility'] ?? '' ) || ! empty( $row['has_paywall'] ) || ! function_exists( 'sml_lls_letter_url' ) || ! function_exists( 'sml_lls_letter_by_slug' ) ) { return ''; }
	if ( isset( $row['published_at'] ) && ( ! strtotime( $row['published_at'] . ' UTC' ) || strtotime( $row['published_at'] . ' UTC' ) > time() ) ) { return ''; }
	$resolved = sml_lls_letter_by_slug( $row['slug'] );
	if ( ! is_array( $resolved ) || (int) ( $resolved['id'] ?? 0 ) !== (int) $row['id'] ) { return ''; }
	$url = sml_lls_letter_url( $row );
	$parsed = wp_parse_url( $url ); $home = wp_parse_url( home_url() );
	return is_array( $parsed ) && is_array( $home ) && ( $parsed['scheme'] ?? '' ) === ( $home['scheme'] ?? '' ) && ( $parsed['host'] ?? '' ) === ( $home['host'] ?? '' ) && preg_match( '#^/n/[^/]+/[^/]+/$#', $parsed['path'] ?? '' ) && ! isset( $parsed['query'] ) && ! isset( $parsed['fragment'] ) ? $url : '';
}

/** Keep cron failures visible without logging a letter URL or private content. */
function sml_ldl_schedule( $hook, $args, $delay ) {
	if ( wp_next_scheduled( $hook, $args ) ) { return true; }
	$result = wp_schedule_single_event( time() + $delay, $hook, $args, true );
	if ( ! is_wp_error( $result ) && $result ) { return true; }
	// A concurrent request may have scheduled the same event after our first check.
	if ( wp_next_scheduled( $hook, $args ) ) { return true; }
	update_option( 'sml_ldl_schedule_failure', array( 'at' => gmdate( 'c' ), 'hook' => $hook ), false );
	return false;
}

function sml_ldl_before( $response, $handler, $request ) {
	$id = sml_ldl_route_id( $request );
	if ( $id && function_exists( 'sml_lls_letter_by_id' ) ) {
		$row = sml_lls_letter_by_id( $id ); $url = sml_ldl_previous_public_url( $row );
		$eligible = $url && function_exists( 'sml_lls_get' ) && function_exists( 'sml_lls_discovery_eligible' ) && sml_lls_discovery_eligible( $row, sml_lls_get( $id ) );
		$GLOBALS['sml_ldl_before'][ spl_object_id( $request ) ] = $eligible ? $url : '';
	}
	return $response;
}
add_filter( 'rest_request_before_callbacks', 'sml_ldl_before', 10, 3 );

function sml_ldl_after( $response, $handler, $request ) {
	$id = sml_ldl_route_id( $request ); $key = spl_object_id( $request );
	if ( ! $id || ! array_key_exists( $key, $GLOBALS['sml_ldl_before'] ?? array() ) ) { return $response; }
	$old = $GLOBALS['sml_ldl_before'][ $key ]; unset( $GLOBALS['sml_ldl_before'][ $key ] );
	if ( is_wp_error( $response ) ) { return $response; }
	if ( $response instanceof WP_REST_Response && ( $response->get_status() >= 400 || is_wp_error( $response->get_data() ) ) ) { return $response; }
	$data = $response instanceof WP_REST_Response ? $response->get_data() : $response;
	if ( is_array( $data ) && isset( $data['ok'] ) && false === $data['ok'] ) { return $response; }
	if ( function_exists( 'sml_lls_forget' ) ) { sml_lls_forget( $id ); }
	$row = function_exists( 'sml_lls_letter_by_id' ) ? sml_lls_letter_by_id( $id ) : null;
	$now = sml_ldl_previous_public_url( $row );
	$eligible = $now && function_exists( 'sml_lls_get' ) && function_exists( 'sml_lls_discovery_eligible' ) && sml_lls_discovery_eligible( $row, sml_lls_get( $id ) );
	if ( ( $old || $eligible ) && function_exists( 'sml_lls_flush_xml' ) ) { sml_lls_flush_xml(); }
	if ( $old && ( $old !== $now || ! $eligible ) ) {
		sml_ldl_schedule( 'sml_ldl_removal_notice', array( $old, 0 ), 15 );
	}
	if ( $eligible ) {
		sml_ldl_schedule( 'sml_ldl_update_notice', array( $id ), 120 );
	}
	return $response;
}
add_filter( 'rest_request_after_callbacks', 'sml_ldl_after', 10, 3 );

/** Recheck eligibility at dispatch; existing worker does the same on retries. */
function sml_ldl_update_notice( $id ) {
	$row = function_exists( 'sml_lls_letter_by_id' ) ? sml_lls_letter_by_id( (int) $id ) : null;
	if ( sml_ldl_previous_public_url( $row ) && function_exists( 'sml_lls_indexnow_letter' ) ) { sml_lls_indexnow_letter( (int) $id, 0 ); }
}
add_action( 'sml_ldl_update_notice', 'sml_ldl_update_notice' );

/** Notify a previously public URL; never submit a private-only URL. */
function sml_ldl_removal_notice( $url, $attempt = 0 ) {
	$parsed = wp_parse_url( $url ); $home = wp_parse_url( home_url() );
	if ( ! is_array( $parsed ) || ! is_array( $home ) || ( $parsed['scheme'] ?? '' ) !== ( $home['scheme'] ?? '' ) || ( $parsed['host'] ?? '' ) !== ( $home['host'] ?? '' ) || ! preg_match( '#^/n/[^/]+/[^/]+/$#', $parsed['path'] ?? '' ) || isset( $parsed['query'] ) || isset( $parsed['fragment'] ) || ! function_exists( 'sml_lls_indexnow' ) ) { return; }
	$code = null;
	if ( sml_lls_indexnow( array( $url ), $code ) ) { return; }
	$delays = array( 60, 300, 1800 ); $attempt = max( 0, (int) $attempt );
	if ( isset( $delays[$attempt] ) && ( 0 === $code || 429 === $code || $code >= 500 ) ) {
		sml_ldl_schedule( 'sml_ldl_removal_notice', array( $url, $attempt + 1 ), $delays[$attempt] );
	}
}
add_action( 'sml_ldl_removal_notice', 'sml_ldl_removal_notice', 10, 2 );
