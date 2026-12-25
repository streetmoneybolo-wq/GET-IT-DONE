<?php
/**
 * Plugin Name: SML AI Referral Sessions
 * Description: Owner-only, aggregate GA4 session-source reporting.
 * Version: 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

function sml_ai_referral_sources() {
	return array( 'chatgpt.com' => 'ChatGPT', 'chat.openai.com' => 'ChatGPT', 'perplexity.ai' => 'Perplexity', 'claude.ai' => 'Claude', 'gemini.google.com' => 'Gemini', 'copilot.microsoft.com' => 'Copilot' );
}

/** Reuse Site Kit's selected Analytics property and owner's authorized client. */
if ( ! function_exists( 'sml_ai_referral_ga4_client' ) ) {
	function sml_ai_referral_ga4_client() {
		$settings = get_option( 'googlesitekit_analytics-4_settings', array() );
		$property = (string) ( $settings['propertyID'] ?? '' ); $owner = (int) ( $settings['ownerID'] ?? 0 );
		if ( ! preg_match( '/^[0-9]+$/D', $property ) || ! $owner || ! class_exists( '\Google\Site_Kit\Plugin' ) || ! class_exists( '\Google\Site_Kit_Dependencies\Google\Service\AnalyticsData' ) ) { return null; }
		$context = \Google\Site_Kit\Plugin::instance()->context();
		$options = new \Google\Site_Kit\Core\Storage\User_Options( $context, $owner );
		$auth = new \Google\Site_Kit\Core\Authentication\Authentication( $context, null, $options );
		$oauth = $auth->get_oauth_client(); if ( ! $oauth->get_access_token() ) { return null; }
		return array( 'property' => $property, 'service' => new \Google\Site_Kit_Dependencies\Google\Service\AnalyticsData( $oauth->get_client() ) );
	}
}
if ( ! function_exists( 'sml_ai_referral_ga4_report' ) ) {
	function sml_ai_referral_ga4_report( $client, $body ) {
		$request = new \Google\Site_Kit_Dependencies\Google\Service\AnalyticsData\RunReportRequest( $body );
		$report = $client['service']->properties->runReport( 'properties/' . $client['property'], $request );
		return json_decode( wp_json_encode( $report ), true );
	}
}

/** Only run with the existing daily cron. Store fixed categories, never raw visitor data. */
function sml_ai_referral_probe() {
	$result = array( 'checked_at' => gmdate( 'c' ), 'status' => 'unavailable' );
	try {
		$client = sml_ai_referral_ga4_client();
		if ( ! $client ) { update_option( 'sml_ai_referral_last', $result, false ); return; }
		$base = array( 'dateRanges' => array( array( 'startDate' => '28daysAgo', 'endDate' => 'yesterday' ) ), 'metrics' => array( array( 'name' => 'sessions' ) ) );
		$filtered = $base + array(
			'dimensions' => array( array( 'name' => 'sessionSource' ) ),
			'dimensionFilter' => array( 'filter' => array( 'fieldName' => 'sessionSource', 'inListFilter' => array( 'values' => array_keys( sml_ai_referral_sources() ), 'caseSensitive' => false ) ) ),
			'limit' => '20',
		);
		$all = sml_ai_referral_ga4_report( $client, $base );
		if ( is_wp_error( $all ) || ! is_array( $all ) ) { update_option( 'sml_ai_referral_last', $result, false ); return; }
		$thresholded = ! empty( $all['metadata']['subjectToThresholding'] ) || ! empty( $all['metadata']['dataLossFromOtherRow'] );
		$site_sessions = $all['rows'][0]['metricValues'][0]['value'] ?? '0';
		if ( ! is_scalar( $site_sessions ) || ! ctype_digit( (string) $site_sessions ) ) { update_option( 'sml_ai_referral_last', $result, false ); return; }
		$result['status'] = $thresholded ? 'limited' : ( (int) $site_sessions > 0 ? 'ready' : 'no_site_sessions' );
		if ( (int) $site_sessions > 0 ) {
			$ai = sml_ai_referral_ga4_report( $client, $filtered );
			if ( is_wp_error( $ai ) || ! is_array( $ai ) ) { update_option( 'sml_ai_referral_last', array( 'checked_at' => $result['checked_at'], 'status' => 'unavailable' ), false ); return; }
			if ( ! empty( $ai['metadata']['subjectToThresholding'] ) || ! empty( $ai['metadata']['dataLossFromOtherRow'] ) ) { $result['status'] = 'limited'; }
			$counts = array( 'ChatGPT' => 0, 'Perplexity' => 0, 'Claude' => 0, 'Gemini' => 0, 'Copilot' => 0 );
			foreach ( (array) ( $ai['rows'] ?? array() ) as $row ) {
				$source = strtolower( (string) ( $row['dimensionValues'][0]['value'] ?? '' ) );
				$value = $row['metricValues'][0]['value'] ?? '';
				if ( isset( sml_ai_referral_sources()[ $source ] ) && is_scalar( $value ) && ctype_digit( (string) $value ) ) { $counts[ sml_ai_referral_sources()[ $source ] ] += (int) $value; }
			}
			$result['sessions'] = $counts;
		}
	} catch ( Throwable $e ) { $result = array( 'checked_at' => gmdate( 'c' ), 'status' => 'unavailable' ); }
	update_option( 'sml_ai_referral_last', $result, false );
}
add_action( 'sml_ir_daily_health_check', 'sml_ai_referral_probe', 50 );

function sml_ai_referral_owner() { return function_exists( 'sml_applebot_policy_is_owner' ) && sml_applebot_policy_is_owner(); }
function sml_ai_referral_register( $tests ) {
	if ( sml_ai_referral_owner() ) { $tests['direct']['sml_ai_referral'] = array( 'label' => 'AI referral sessions', 'test' => 'sml_ai_referral_status' ); }
	return $tests;
}
add_filter( 'site_status_tests', 'sml_ai_referral_register' );

function sml_ai_referral_status() {
	$result = array( 'label' => 'AI referral data unavailable', 'status' => 'recommended', 'badge' => array( 'label' => 'Search', 'color' => 'blue' ), 'description' => '<p>The GA4 report is unavailable. Check the existing analytics connection and property access.</p>', 'actions' => '', 'test' => 'sml_ai_referral' );
	if ( ! sml_ai_referral_owner() ) { return $result; }
	$data = get_option( 'sml_ai_referral_last', array() );
	$status = is_array( $data ) ? ( $data['status'] ?? 'unavailable' ) : 'unavailable';
	$checked = is_array( $data ) && is_string( $data['checked_at'] ?? null ) ? strtotime( $data['checked_at'] ) : false;
	$desc = '<p>GA4 session sources in the 28 days through yesterday. This is refreshed by the daily site-health job.</p>';
	if ( $checked ) { $desc .= '<p>Last checked: ' . esc_html( gmdate( 'Y-m-d H:i', $checked ) ) . ' UTC.' . ( $checked < time() - 2 * DAY_IN_SECONDS ? ' This result is over 48 hours old.' : '' ) . '</p>'; }
	if ( 'no_site_sessions' === $status ) { $result['label'] = 'GA4 session collection needs verification'; $desc .= '<p>The selected GA4 property returned no sessions in this period. Verify that this property is receiving site data before interpreting AI referral counts.</p>'; }
	elseif ( in_array( $status, array( 'ready', 'limited' ), true ) && is_array( $data['sessions'] ?? null ) ) {
		$result['label'] = 'GA4 AI referral sessions';
		if ( 'ready' === $status && $checked && $checked >= time() - 2 * DAY_IN_SECONDS ) { $result['status'] = 'good'; }
		if ( 'limited' === $status ) { $desc .= '<p>GA4 reported thresholding or data loss; counts may be incomplete.</p>'; }
		$desc .= '<ul>'; foreach ( array( 'ChatGPT', 'Perplexity', 'Claude', 'Gemini', 'Copilot' ) as $name ) { $desc .= '<li>' . esc_html( $name ) . ': ' . max( 0, (int) ( $data['sessions'][ $name ] ?? 0 ) ) . '</li>'; } $desc .= '</ul>';
	} else { $desc .= '<p>The GA4 report is unavailable. Check the existing analytics connection and property access.</p>'; }
	$result['description'] = $desc . '<p>This report is property-wide and may include other sites using the property. Only a fixed list of known source domains is included. GA4 attribution can be incomplete or use campaign labels; these numbers are not citations, indexing, verified bot visits, unique people, or every AI referral.</p>';
	return $result;
}
