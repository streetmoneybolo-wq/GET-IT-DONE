<?php
/**
 * Plugin Name: SML Search Index Sample
 * Description: Shows existing Google and Bing inspection evidence for one rotating public page.
 * Version: 1.0.0
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Use only the successful, bounded public page selected by the existing sitemap probe. */
function sml_search_index_sample_probe() {
	$sample = get_option( 'sml_sample_health_last', array() );
	$result = array( 'checked_at' => gmdate( 'c' ), 'status' => 'unavailable' );
	$at = is_array( $sample ) && is_string( $sample['checked_at'] ?? null ) ? strtotime( $sample['checked_at'] ) : 0;
	$url = is_array( $sample ) && is_string( $sample['page'] ?? null ) ? $sample['page'] : '';
	if ( ! $at || $at < time() - 2 * DAY_IN_SECONDS || ( $sample['stage'] ?? '' ) !== 'page' || ( $sample['check'] ?? '' ) !== 'ok' || ! function_exists( 'sml_sample_safe_url' ) || ! sml_sample_safe_url( $url ) ) {
		update_option( 'sml_search_index_sample_last', $result, false );
		return;
	}
	$result['url'] = $url;
	$states = array( 'Indexed', 'Not indexed', 'Index status unknown', 'Index status unconfirmed', 'Seen in Bing search', 'Unavailable' );
	foreach ( array( 'google' => 'sml_ai_indexing_google', 'bing' => 'sml_ai_indexing_bing' ) as $engine => $func ) {
		$record = array();
		if ( function_exists( $func ) ) { try { $record = $func( $url ); } catch ( Throwable $e ) { $record = array(); } }
		$state = is_array( $record ) && in_array( $record['state'] ?? '', $states, true ) ? $record['state'] : 'Unavailable';
		$reason = is_array( $record ) && is_string( $record['reason'] ?? null ) ? sanitize_text_field( $record['reason'] ) : '';
		$result[ $engine ] = array( 'state' => $state, 'reason' => substr( $reason, 0, 300 ), 'crawlAt' => is_array( $record ) ? max( 0, (int) ( $record['crawlAt'] ?? 0 ) ) : 0 );
	}
	$result['status'] = 'checked';
	update_option( 'sml_search_index_sample_last', $result, false );
}
add_action( 'sml_ir_daily_health_check', 'sml_search_index_sample_probe', 50 );

function sml_search_index_sample_register( $tests ) {
	if ( current_user_can( 'manage_options' ) ) { $tests['direct']['sml_search_index_sample'] = array( 'label' => 'Search index sample', 'test' => 'sml_search_index_sample_status' ); }
	return $tests;
}
add_filter( 'site_status_tests', 'sml_search_index_sample_register' );

/** Report provider evidence faithfully; a Bing crawl alone is not an index confirmation. */
function sml_search_index_sample_status() {
	$result = array( 'label' => 'Search index sample is unavailable', 'status' => 'recommended', 'badge' => array( 'label' => 'Search', 'color' => 'blue' ), 'description' => '<p>No usable provider inspection is available.</p>', 'actions' => '', 'test' => 'sml_search_index_sample' );
	if ( ! current_user_can( 'manage_options' ) ) { return $result; }
	$data = get_option( 'sml_search_index_sample_last', array() );
	$checked = is_array( $data ) && is_string( $data['checked_at'] ?? null ) ? strtotime( $data['checked_at'] ) : 0;
	$url = is_array( $data ) && is_string( $data['url'] ?? null ) ? $data['url'] : '';
	if ( ! $checked || ( $data['status'] ?? '' ) !== 'checked' || ! function_exists( 'sml_sample_safe_url' ) || ! sml_sample_safe_url( $url ) ) { return $result; }
	$google = is_array( $data['google'] ?? null ) ? $data['google'] : array();
	$bing = is_array( $data['bing'] ?? null ) ? $data['bing'] : array();
	$gstate = is_string( $google['state'] ?? null ) ? $google['state'] : 'Unavailable';
	$bstate = is_string( $bing['state'] ?? null ) ? $bing['state'] : 'Unavailable';
	$stale = $checked < time() - 2 * DAY_IN_SECONDS;
	$problem = $stale || 'Indexed' !== $gstate || 'Unavailable' === $bstate;
	$result['status'] = $problem ? 'recommended' : 'good';
	$result['label'] = $problem ? 'Search index sample needs review' : 'Google indexed the sampled page';
	$result['description'] = '<p>Provider reports checked ' . esc_html( gmdate( 'Y-m-d H:i:s', $checked ) ) . ' UTC for <a href="' . esc_url( $url ) . '">' . esc_html( $url ) . '</a>.</p>';
	foreach ( array( 'Google Search Console' => $google, 'Bing Webmaster Tools' => $bing ) as $name => $record ) {
		$state = is_string( $record['state'] ?? null ) ? $record['state'] : 'Unavailable';
		$reason = is_string( $record['reason'] ?? null ) ? $record['reason'] : '';
		$result['description'] .= '<p>' . esc_html( $name ) . ': <strong>' . esc_html( $state ) . '</strong>' . ( $reason ? ' — ' . esc_html( $reason ) : '' ) . '</p>';
	}
	$result['description'] .= '<p>Google reports its last indexed inspection, not a live fetch. Bing may report a crawl or search visibility without confirming current index membership. This is one sampled URL, not site-wide coverage or evidence for Apple or AI services.</p>';
	if ( $stale ) { $result['description'] .= '<p>This result is over 48 hours old.</p>'; }
	return $result;
}
