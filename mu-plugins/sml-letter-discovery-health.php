<?php
/**
 * Plugin Name: SML Letter Discovery Health
 * Description: Surfaces retained scheduling failures in the existing administrator Site Health screen.
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function sml_ldl_health_register( $tests ) {
	if ( current_user_can( 'manage_options' ) ) {
		$tests['direct']['sml_letter_discovery_schedule'] = array(
			'label' => 'Loop Letter discovery scheduling',
			'test'  => 'sml_ldl_health_status',
		);
	}
	return $tests;
}
add_filter( 'site_status_tests', 'sml_ldl_health_register' );

/** This is a historical, privacy-preserving record, not a live delivery test. */
function sml_ldl_health_status() {
	$result = array(
		'label' => 'Loop Letter scheduling status is unavailable',
		'status' => 'recommended',
		'badge' => array( 'label' => 'Search', 'color' => 'blue' ),
		'description' => '<p>Scheduling status is not available.</p>',
		'actions' => '',
		'test' => 'sml_letter_discovery_schedule',
	);
	if ( ! current_user_can( 'manage_options' ) ) { return $result; }
	if ( ! function_exists( 'sml_ldl_schedule' ) ) {
		$result['description'] = '<p>The Loop Letter discovery scheduling integration is unavailable. No delivery conclusion can be drawn.</p>';
		return $result;
	}
	$record = get_option( 'sml_ldl_schedule_failure', null );
	if ( null === $record || false === $record ) {
		$result['label'] = 'No retained Loop Letter scheduling failure';
		$result['status'] = 'good';
		$result['description'] = '<p>No scheduling failure has been retained by this integration. This does not prove notifications were delivered or indexed.</p>';
		return $result;
	}
	if ( ! is_array( $record ) || ! isset( $record['at'], $record['hook'] ) || ! is_string( $record['at'] ) || ! is_string( $record['hook'] ) ) { return $result; }
	$when = strtotime( $record['at'] );
	$kind = array( 'sml_ldl_update_notice' => 'update', 'sml_ldl_removal_notice' => 'removal' );
	if ( ! $when || ! isset( $kind[ $record['hook'] ] ) || $when > time() + 300 ) { return $result; }
	$age = time() - $when;
	$result['label'] = $age > 7 * DAY_IN_SECONDS ? 'Earlier Loop Letter scheduling failure recorded' : 'Loop Letter scheduling failure recorded';
	$result['description'] = '<p>A scheduling failure for a ' . esc_html( $kind[ $record['hook'] ] ) . ' notification was recorded on ' . esc_html( gmdate( 'Y-m-d H:i:s', $when ) ) . ' UTC. This historical record does not establish whether scheduling is currently failing.</p>'
		. '<p>Failed scheduling is not automatically replayed. Review WordPress cron and the discovery integration; submitting a URL or receiving an IndexNow response would not prove indexing.</p>';
	return $result;
}
