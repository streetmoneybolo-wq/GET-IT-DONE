<?php
/**
 * Plugin Name: SML Apple Search Site Health
 * Description: Displays the existing indexing smoke test in WordPress Site Health without claiming crawler or indexing results.
 * Version: 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Register only in the existing privileged Site Health screen. */
function sml_apple_search_site_health_register( $tests ) {
	if ( current_user_can( 'manage_options' ) ) {
		$tests['direct']['sml_apple_search_local_probe'] = array(
			'label' => 'Search accessibility local probe',
			'test'  => 'sml_apple_search_local_probe',
		);
		$tests['direct']['sml_search_discovery_files'] = array(
			'label' => 'Robots and sitemap local probe',
			'test'  => 'sml_search_discovery_files_status',
		);
	}
	return $tests;
}

/** Run only with the existing daily check; bounded to two fixed same-site URLs. */
function sml_search_discovery_files_probe() {
	$results = array();
	foreach ( array( 'robots' => '/robots.txt', 'sitemap' => '/sitemap_index.xml' ) as $kind => $path ) {
		$response = wp_safe_remote_get( home_url( $path ), array(
			'timeout' => 8, 'redirection' => 0, 'limit_response_size' => 1048576,
			'user-agent' => 'StockMarketLoop-IndexHealth/1.0 (+https://stockmarketloop.com)',
		) );
		$status = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		$body = is_wp_error( $response ) ? '' : (string) wp_remote_retrieve_body( $response );
		$check = 'request_failed';
		if ( 200 === $status ) {
			if ( strlen( $body ) >= 1048576 ) { $check = 'size_limit'; }
			elseif ( '' === trim( $body ) ) { $check = 'empty'; }
			elseif ( 'robots' === $kind ) { $check = 'nonempty'; }
			else { $check = sml_search_discovery_xml_check( $body ); }
		} elseif ( $status ) { $check = 'http_error'; }
		$results[ $kind ] = array( 'status' => $status, 'check' => $check );
	}
	update_option( 'sml_search_discovery_probe_last', array( 'checked_at' => gmdate( 'c' ), 'results' => $results ), false );
}
add_action( 'sml_ir_daily_health_check', 'sml_search_discovery_files_probe', 20 );

/** Parse XML without fetching external entities or expanding DTDs. */
function sml_search_discovery_xml_check( $body ) {
	if ( ! function_exists( 'simplexml_load_string' ) ) { return 'parser_unavailable'; }
	if ( preg_match( '/<!DOCTYPE|<!ENTITY/i', $body ) ) { return 'unsupported_doctype'; }
	$previous = libxml_use_internal_errors( true );
	$xml = simplexml_load_string( $body, 'SimpleXMLElement', LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $previous );
	if ( false === $xml ) { return 'invalid_xml'; }
	return in_array( $xml->getName(), array( 'sitemapindex', 'urlset' ), true ) ? 'xml_parsed' : 'unexpected_root';
}

/** Local file checks are not crawler verification or an index-coverage report. */
function sml_search_discovery_files_status() {
	$result = array(
		'label' => 'Robots and sitemap probe is unavailable', 'status' => 'recommended',
		'badge' => array( 'label' => 'Search', 'color' => 'blue' ),
		'description' => '<p>The daily local file probe has not produced a usable result.</p>',
		'actions' => '', 'test' => 'sml_search_discovery_files',
	);
	if ( ! current_user_can( 'manage_options' ) ) { return $result; }
	$data = get_option( 'sml_search_discovery_probe_last', array() );
	if ( ! is_array( $data ) || empty( $data['checked_at'] ) || ! is_string( $data['checked_at'] ) || empty( $data['results'] ) || ! is_array( $data['results'] ) ) { return $result; }
	$checked = strtotime( $data['checked_at'] );
	if ( ! $checked ) { return $result; }
	$problem = $checked < time() - 2 * DAY_IN_SECONDS;
	$items = '';
	foreach ( array( 'robots' => 'nonempty', 'sitemap' => 'xml_parsed' ) as $kind => $expected ) {
		$entry = isset( $data['results'][ $kind ] ) && is_array( $data['results'][ $kind ] ) ? $data['results'][ $kind ] : array();
		$status = isset( $entry['status'] ) ? (int) $entry['status'] : 0;
		$check = isset( $entry['check'] ) && is_string( $entry['check'] ) ? $entry['check'] : 'missing';
		if ( 200 !== $status || $expected !== $check ) { $problem = true; }
		$items .= '<li>' . esc_html( $kind ) . ': ' . ( $status ? 'HTTP ' . $status : 'request failed' ) . ', ' . esc_html( $check ) . '</li>';
	}
	$result['label'] = $problem ? 'Robots or sitemap local probe needs review' : 'Robots and sitemap passed the basic local probe';
	$result['status'] = $problem ? 'recommended' : 'good';
	$result['description'] = '<p>Last local probe: ' . esc_html( gmdate( 'Y-m-d H:i:s', $checked ) ) . ' UTC. Only the robots file and sitemap index are sampled; responses are limited to 1 MiB and redirects are not followed.</p><ul>' . $items . '</ul>'
		. '<p>Nonempty robots content and parseable XML do not prove correct rules or sitemap URLs. This is not verified crawler activity or proof of indexing. Indexing status is unavailable from Apple.</p>';
	if ( $checked < time() - 2 * DAY_IN_SECONDS ) { $result['description'] .= '<p>The result is over 48 hours old.</p>'; }
	return $result;
}
add_filter( 'site_status_tests', 'sml_apple_search_site_health_register' );

/** Report the existing bounded daily probe; never perform a new request here. */
function sml_apple_search_local_probe() {
	$result = array(
		'label'       => 'Search accessibility probe is unavailable',
		'status'      => 'recommended',
		'badge'       => array( 'label' => 'Search', 'color' => 'blue' ),
		'description' => '<p>The existing daily local probe has not produced a usable result.</p>',
		'actions'     => '',
		'test'        => 'sml_apple_search_local_probe',
	);
	if ( ! current_user_can( 'manage_options' ) ) { return $result; }

	$data = get_option( 'sml_ir_health_last', array() );
	if ( ! is_array( $data ) || empty( $data['checked_at'] ) || ! is_string( $data['checked_at'] ) || empty( $data['results'] ) || ! is_array( $data['results'] ) ) { return $result; }
	$checked = strtotime( $data['checked_at'] );
	if ( ! $checked ) { return $result; }
	$problem = $checked < time() - 2 * DAY_IN_SECONDS;
	$items = '';
	$valid_entries = 0;
	foreach ( $data['results'] as $path => $entry ) {
		if ( ! is_string( $path ) || ! preg_match( '#^/(?!/)[^\s<>]*$#', $path ) || ! is_array( $entry ) ) { $problem = true; continue; }
		++$valid_entries;
		$status = isset( $entry['status'] ) ? (int) $entry['status'] : 0;
		if ( 200 !== $status ) { $problem = true; }
		$items .= '<li><a href="' . esc_url( home_url( $path ) ) . '">' . esc_html( $path ) . '</a>: ' . ( $status > 0 ? 'HTTP ' . $status : 'request failed' ) . '</li>';
	}
	if ( ! $valid_entries ) { return $result; }
	$result['label'] = $problem ? 'Search accessibility probe needs review' : 'Sampled pages returned HTTP 200 in the local probe';
	$result['status'] = $problem ? 'recommended' : 'good';
	$result['description'] = '<p>Last local probe: ' . esc_html( gmdate( 'Y-m-d H:i:s', $checked ) ) . ' UTC. The daily check samples a small set of priority pages and follows up to three redirects. A 429 can indicate rate limiting of this probe.</p>'
		. '<ul>' . $items . '</ul>'
		. '<p>This is a site-generated HTTP probe, not verified Applebot, search-engine, or AI-crawler activity. It does not establish crawl access, content quality, canonical correctness, or indexing. Indexing status is unavailable from Apple. Google and Bing reports remain separate.</p>';
	if ( $checked < time() - 2 * DAY_IN_SECONDS ) { $result['description'] .= '<p>The result is over 48 hours old.</p>'; }
	return $result;
}
