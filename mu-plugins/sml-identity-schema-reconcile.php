<?php
/**
 * Plugin Name: SML Identity Schema Reconcile
 * Description: Avoid duplicate identity entities only when Rank Math emits the same entities.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Capture Rank Math's validated entities for this response; never change its schema. */
function sml_identity_capture_rankmath( $data ) {
	$seen = array();
	$expected = array( home_url( '/#organization' ) => 'Organization', home_url( '/#website' ) => 'WebSite' );
	foreach ( is_array( $data ) ? $data : array() as $entity ) {
		if ( ! is_array( $entity ) || ! isset( $entity['@id'] ) || ! is_string( $entity['@id'] ) || ! isset( $expected[ $entity['@id'] ] ) ) { continue; }
		$types = isset( $entity['@type'] ) ? (array) $entity['@type'] : array();
		if ( in_array( $expected[ $entity['@id'] ], $types, true ) ) { $seen[ $entity['@id'] ] = true; }
	}
	$GLOBALS['sml_rankmath_identity_seen'] = $seen;
	return $data;
}
add_filter( 'rank_math/schema/validated_data', 'sml_identity_capture_rankmath', PHP_INT_MAX );

/** Remove only identity nodes already emitted by Rank Math; retain the snippet as fallback. */
function sml_identity_reconcile_wpcode( $output, $snippet ) {
	$seen = $GLOBALS['sml_rankmath_identity_seen'] ?? array();
	if ( ! is_string( $output ) || ! $seen || ! is_object( $snippet ) || ! method_exists( $snippet, 'get_id' ) || 5741 !== (int) $snippet->get_id() ) { return $output; }
	return preg_replace_callback( '#<script\b(?=[^>]*\bid=["\']sml-global-identity-schema["\'])[^>]*>(.*?)</script\s*>#is', function ( $match ) use ( $seen ) {
		$graph = json_decode( $match[1], true );
		if ( ! is_array( $graph ) || ! isset( $graph['@graph'] ) || ! is_array( $graph['@graph'] ) ) { return $match[0]; }
		$expected = array( home_url( '/#organization' ) => 'Organization', home_url( '/#website' ) => 'WebSite' );
		$kept = array(); $removed = false;
		foreach ( $graph['@graph'] as $entity ) {
			$id = is_array( $entity ) && isset( $entity['@id'] ) && is_string( $entity['@id'] ) ? $entity['@id'] : '';
			$types = is_array( $entity ) && isset( $entity['@type'] ) ? (array) $entity['@type'] : array();
			if ( isset( $seen[ $id ], $expected[ $id ] ) && in_array( $expected[ $id ], $types, true ) ) { $removed = true; continue; }
			$kept[] = $entity;
		}
		if ( ! $removed ) { return $match[0]; }
		if ( ! $kept ) { return ''; }
		$graph['@graph'] = $kept;
		$json = wp_json_encode( $graph, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP );
		if ( ! is_string( $json ) ) { return $match[0]; }
		return preg_replace( '#(?<=>).*?(?=</script\s*>)#is', $json, $match[0], 1 );
	}, $output );
}
add_filter( 'wpcode_snippet_output', 'sml_identity_reconcile_wpcode', 99, 2 );
