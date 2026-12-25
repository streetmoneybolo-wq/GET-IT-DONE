<?php
/**
 * Plugin Name: SML Rotating Sitemap Sample
 * Description: Checks one sitemap and one listed page per daily health run.
 * Version: 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Only public same-origin HTTPS paths; never use sitemap content to contact another origin. */
function sml_sample_safe_url( $url ) {
	if ( ! is_string( $url ) || strlen( $url ) > 2048 || preg_match( '/[\x00-\x20\x7f]/', $url ) ) { return false; }
	$u = wp_parse_url( $url ); $home = wp_parse_url( home_url( '/' ) );
	if ( ! is_array( $u ) || ! is_array( $home ) || ( $u['scheme'] ?? '' ) !== 'https' || strtolower( $u['host'] ?? '' ) !== strtolower( $home['host'] ?? '' ) || isset( $u['user'] ) || isset( $u['pass'] ) || isset( $u['fragment'] ) || isset( $u['query'] ) || ( isset( $u['port'] ) && 443 !== (int) $u['port'] ) ) { return false; }
	$path = $u['path'] ?? '/'; $decoded = rawurldecode( $path );
	if ( '' === $path || '/' !== $path[0] || preg_match( '/[\x00-\x20\x7f]/', $decoded ) || preg_match( '/%(?:2f|5c|25|2e)/i', $path ) || strpos( $decoded, '\\' ) !== false || strpos( $decoded, '//' ) !== false || preg_match( '#(?:^|/)\.{1,2}(?:/|$)#', $decoded ) || preg_match( '#^/(?:wp-admin|wp-login\.php|wp-json|go|account|accounts|my-account|dashboard|private|messages|billing|checkout|cart)(?:/|$)#i', $decoded ) ) { return false; }
	return true;
}

/** Read fixed-origin URLs without following redirects and with bounded time and body size. */
function sml_sample_fetch( $url ) {
	if ( ! sml_sample_safe_url( $url ) ) { return array( 'status' => 0, 'check' => 'unsafe_url' ); }
	$r = wp_safe_remote_get( $url, array( 'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 2097152, 'user-agent' => 'StockMarketLoop-IndexHealth/1.0 (+https://stockmarketloop.com)' ) );
	if ( is_wp_error( $r ) ) { return array( 'status' => 0, 'check' => 'request_failed' ); }
	$status = (int) wp_remote_retrieve_response_code( $r );
	if ( 200 !== $status ) { return array( 'status' => $status, 'check' => 'http_error' ); }
	$body = (string) wp_remote_retrieve_body( $r );
	if ( strlen( $body ) >= 2097152 ) { return array( 'status' => $status, 'check' => 'size_limit' ); }
	$header = wp_remote_retrieve_header( $r, 'x-robots-tag' );
	return array( 'status' => $status, 'check' => 'ok', 'body' => $body, 'xrobots' => is_array( $header ) ? implode( ', ', $header ) : (string) $header );
}

/** Reject DTDs and parse only standard sitemap namespace elements. */
function sml_sample_xml_urls( $body, $root ) {
	if ( ! is_string( $body ) || ! in_array( $root, array( 'sitemapindex', 'urlset' ), true ) || preg_match( '/<!DOCTYPE|<!ENTITY/i', $body ) || ! function_exists( 'simplexml_load_string' ) ) { return false; }
	$prior = libxml_use_internal_errors( true ); $xml = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prior );
	if ( false === $xml || $xml->getName() !== $root ) { return false; }
	$namespaces = $xml->getDocNamespaces( true );
	if ( ( $namespaces[''] ?? '' ) !== 'http://www.sitemaps.org/schemas/sitemap/0.9' ) { return false; }
	$xml->registerXPathNamespace( 'sm', 'http://www.sitemaps.org/schemas/sitemap/0.9' );
	$nodes = $xml->xpath( $root === 'sitemapindex' ? '/sm:sitemapindex/sm:sitemap/sm:loc' : '/sm:urlset/sm:url/sm:loc' );
	if ( ! is_array( $nodes ) || count( $nodes ) > 20000 ) { return false; }
	$urls = array(); foreach ( $nodes as $node ) { $v = trim( (string) $node ); if ( sml_sample_safe_url( $v ) ) { $urls[] = $v; } }
	$urls = array_values( array_unique( $urls ) ); sort( $urls, SORT_STRING ); return $urls;
}

/** Test just this response's canonical and robots hints; never infer index status. */
function sml_sample_page_check( $body, $expected, $xrobots ) {
	if ( ! class_exists( 'DOMDocument' ) || ! class_exists( 'DOMXPath' ) ) { return 'parser_unavailable'; }
	$doc = new DOMDocument(); $prior = libxml_use_internal_errors( true ); $ok = $doc->loadHTML( $body, LIBXML_NONET ); libxml_clear_errors(); libxml_use_internal_errors( $prior );
	if ( ! $ok ) { return 'invalid_html'; }
	$xpath = new DOMXPath( $doc ); $canonical = array();
	foreach ( $xpath->query( '//head//link[@rel]' ) as $node ) { if ( in_array( 'canonical', preg_split( '/\s+/', strtolower( trim( $node->getAttribute( 'rel' ) ) ), -1, PREG_SPLIT_NO_EMPTY ), true ) ) { $canonical[] = $node->getAttribute( 'href' ); } }
	$robots = (string) $xrobots;
	foreach ( $xpath->query( '//head//meta[@name]' ) as $node ) { if ( in_array( strtolower( $node->getAttribute( 'name' ) ), array( 'robots', 'googlebot', 'bingbot', 'applebot' ), true ) ) { $robots .= ',' . $node->getAttribute( 'content' ); } }
	if ( preg_match( '/(?:^|[\s,:;])(?:noindex|none)(?:$|[\s,;])/i', $robots ) ) { return 'noindex'; }
	if ( 0 === count( $canonical ) ) { return 'missing_canonical'; }
	if ( 1 !== count( $canonical ) ) { return 'multiple_canonicals'; }
	return $expected === html_entity_decode( $canonical[0], ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ? 'ok' : 'canonical_mismatch';
}

function sml_sample_health_probe() {
	$day = (int) floor( time() / DAY_IN_SECONDS ); $data = array( 'checked_at' => gmdate( 'c' ), 'stage' => 'index', 'check' => 'unavailable' );
	$index = sml_sample_fetch( home_url( '/sitemap_index.xml' ) ); $data['status'] = $index['status'];
	if ( 'ok' !== $index['check'] ) { $data['check'] = $index['check']; update_option( 'sml_sample_health_last', $data, false ); return; }
	$children = sml_sample_xml_urls( $index['body'], 'sitemapindex' );
	if ( ! is_array( $children ) || ! $children ) { $data['check'] = 'invalid_or_empty_index'; update_option( 'sml_sample_health_last', $data, false ); return; }
	$child = $children[ $day % count( $children ) ]; $data['stage'] = 'child'; $data['child'] = $child;
	$child_response = sml_sample_fetch( $child ); $data['status'] = $child_response['status'];
	if ( 'ok' !== $child_response['check'] ) { $data['check'] = $child_response['check']; update_option( 'sml_sample_health_last', $data, false ); return; }
	$pages = sml_sample_xml_urls( $child_response['body'], 'urlset' );
	if ( ! is_array( $pages ) || ! $pages ) { $data['check'] = 'invalid_or_empty_sitemap'; update_option( 'sml_sample_health_last', $data, false ); return; }
	$page = $pages[ (int) floor( $day / count( $children ) ) % count( $pages ) ]; $data['stage'] = 'page'; $data['page'] = $page;
	$response = sml_sample_fetch( $page ); $data['status'] = $response['status'];
	$data['check'] = 'ok' === $response['check'] ? sml_sample_page_check( $response['body'], $page, $response['xrobots'] ) : $response['check'];
	update_option( 'sml_sample_health_last', $data, false );
}
add_action( 'sml_ir_daily_health_check', 'sml_sample_health_probe', 40 );

function sml_sample_health_register( $tests ) {
	if ( current_user_can( 'manage_options' ) ) { $tests['direct']['sml_sitemap_sample'] = array( 'label' => 'Rotating sitemap sample', 'test' => 'sml_sample_health_status' ); } return $tests;
}
add_filter( 'site_status_tests', 'sml_sample_health_register' );

function sml_sample_health_status() {
	$result = array( 'label' => 'Sitemap sample unavailable', 'status' => 'recommended', 'badge' => array( 'label' => 'Search', 'color' => 'blue' ), 'description' => '<p>No daily sample is available.</p>', 'actions' => '', 'test' => 'sml_sitemap_sample' );
	if ( ! current_user_can( 'manage_options' ) ) { return $result; }
	$data = get_option( 'sml_sample_health_last', array() );
	if ( ! is_array( $data ) || ! is_string( $data['checked_at'] ?? null ) || ! ( $checked = strtotime( $data['checked_at'] ) ) ) { return $result; }
	$stale = $checked < time() - 2 * DAY_IN_SECONDS; $check = is_string( $data['check'] ?? null ) ? $data['check'] : 'unavailable';
	$result['status'] = 'ok' === $check && ! $stale ? 'good' : 'recommended';
	$result['label'] = 'good' === $result['status'] ? 'One sitemap and one page passed the sample' : 'Sitemap sample needs review';
	$result['description'] = '<p>Checked ' . esc_html( gmdate( 'Y-m-d H:i:s', $checked ) ) . ' UTC; stage ' . esc_html( $data['stage'] ?? 'unknown' ) . '; result ' . esc_html( $check ) . '; HTTP ' . (int) ( $data['status'] ?? 0 ) . '.</p>';
	foreach ( array( 'child', 'page' ) as $key ) { if ( isset( $data[$key] ) && sml_sample_safe_url( $data[$key] ) ) { $result['description'] .= '<p>' . esc_html( ucfirst( $key ) ) . ': <a href="' . esc_url( $data[$key] ) . '">' . esc_html( $data[$key] ) . '</a></p>'; } }
	$result['description'] .= '<p>One rotating sitemap and one listed page are sampled daily without following redirects. This is not a complete sitemap audit, actual crawler verification or proof of indexing.</p>';
	if ( $stale ) { $result['description'] .= '<p>The result is over 48 hours old.</p>'; } return $result;
}
