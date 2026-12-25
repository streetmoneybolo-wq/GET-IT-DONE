<?php
/**
 * Plugin Name: SML Search Provider Health
 * Description: Shows the existing Google and Bing report connections in Site Health.
 * Version: 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Reuse existing provider integrations and cache; store only health metadata, never queries or credentials. */
function sml_provider_health_probe() {
	$results = array();
	foreach ( array( 'google', 'bing' ) as $engine ) {
		$report = array();
		if ( function_exists( 'sml_coach_radar_query_report' ) ) {
			try { $report = sml_coach_radar_query_report( $engine ); }
			catch ( Throwable $e ) { $report = array(); }
		}
		$status = is_array( $report ) && in_array( $report['status'] ?? '', array( 'ready', 'disconnected', 'unavailable' ), true ) ? $report['status'] : 'unavailable';
		$results[ $engine ] = array( 'status' => $status );
		if ( 'ready' === $status ) {
			foreach ( array( 'start', 'end' ) as $key ) {
				if ( isset( $report[ $key ] ) && is_string( $report[ $key ] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $report[ $key ] ) ) { $results[ $engine ][ $key ] = $report[ $key ]; }
			}
			$results[ $engine ]['rows'] = isset( $report['rows'] ) && is_array( $report['rows'] ) ? count( $report['rows'] ) : 0;
		}
	}
	update_option( 'sml_provider_health_last', array( 'checked_at' => gmdate( 'c' ), 'results' => $results ), false );
}
add_action( 'sml_ir_daily_health_check', 'sml_provider_health_probe', 30 );

function sml_provider_health_register( $tests ) {
	if ( current_user_can( 'manage_options' ) ) { $tests['direct']['sml_provider_health'] = array( 'label' => 'Search reporting connections', 'test' => 'sml_provider_health_status' ); }
	return $tests;
}
add_filter( 'site_status_tests', 'sml_provider_health_register' );

function sml_provider_health_status() {
	$result = array( 'label' => 'Search reporting connection status unavailable', 'status' => 'recommended', 'badge' => array( 'label' => 'Search', 'color' => 'blue' ), 'description' => '<p>No usable daily provider report is available.</p>', 'actions' => '', 'test' => 'sml_provider_health' );
	if ( ! current_user_can( 'manage_options' ) ) { return $result; }
	$data = get_option( 'sml_provider_health_last', array() );
	if ( ! is_array( $data ) || ! isset( $data['checked_at'] ) || ! is_string( $data['checked_at'] ) || ! isset( $data['results'] ) || ! is_array( $data['results'] ) ) { return $result; }
	$checked = strtotime( $data['checked_at'] );
	if ( ! $checked ) { return $result; }
	$problem = $checked < time() - 2 * DAY_IN_SECONDS;
	$items = '';
	foreach ( array( 'google' => 'Google Search Console', 'bing' => 'Bing Webmaster Tools' ) as $engine => $label ) {
		$row = isset( $data['results'][ $engine ] ) && is_array( $data['results'][ $engine ] ) ? $data['results'][ $engine ] : array();
		$status = isset( $row['status'] ) && in_array( $row['status'], array( 'ready', 'disconnected', 'unavailable' ), true ) ? $row['status'] : 'unavailable';
		if ( 'ready' !== $status ) { $problem = true; }
		$items .= '<li>' . esc_html( $label ) . ': ' . esc_html( $status );
		if ( 'ready' === $status ) {
			$start = isset( $row['start'] ) && is_string( $row['start'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $row['start'] ) ? $row['start'] : 'unknown';
			$end = isset( $row['end'] ) && is_string( $row['end'] ) && preg_match( '/^\d{4}-\d{2}-\d{2}$/D', $row['end'] ) ? $row['end'] : 'unknown';
			$items .= '; report period ' . esc_html( $start ) . ' to ' . esc_html( $end ) . '; ' . max( 0, (int) ( $row['rows'] ?? 0 ) ) . ' query rows returned';
		}
		$items .= '</li>';
	}
	$result['label'] = $problem ? 'Search reporting connections need review' : 'Search reporting connections returned reports';
	$result['status'] = $problem ? 'recommended' : 'good';
	$result['description'] = '<p>Last daily connection check: ' . esc_html( gmdate( 'Y-m-d H:i:s', $checked ) ) . ' UTC.</p><ul>' . $items . '</ul><p>Reports reuse the existing integrations and may be cached. Row counts are not total queries, traffic, indexed URLs, crawler visits, or AI citations. Reports can be delayed or incomplete. Other engines and Apple indexing are not measured here.</p>';
	if ( $checked < time() - 2 * DAY_IN_SECONDS ) { $result['description'] .= '<p>The result is over 48 hours old.</p>'; }
	return $result;
}
