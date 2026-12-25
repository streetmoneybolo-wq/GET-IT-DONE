<?php
/**
 * Plugin Name: SML Video Fixes - search-engine ping when a video becomes public
 * Description: Queued IndexNow delivery with visibility checks and bounded retries for public Loop Channels pages.
 * Version: 1.0.0
 * Author: StockMarketLoop
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'sml_vf_indexnow_key' ) ) {
	/**
	 * The site's existing IndexNow key. Rank Math Instant Indexing owns one and serves its key file at the
	 * site root, so no second key is created here; the playlists key is the fallback if Rank Math is ever off.
	 */
	function sml_vf_indexnow_key(): string {
		$rank_math = get_option( 'rank-math-options-instant-indexing' );
		$key       = is_array( $rank_math ) ? (string) ( $rank_math['indexnow_api_key'] ?? '' ) : '';
		if ( ! preg_match( '/^[A-Za-z0-9-]{8,128}$/D', $key ) ) {
			$key = (string) get_option( 'sml_indexnow_key', '' );
		}
		return preg_match( '/^[A-Za-z0-9-]{8,128}$/D', $key ) ? $key : '';
	}
}

if ( ! function_exists( 'sml_vf_indexnow_body' ) ) {
	/** The IndexNow request body for one URL, or null when the site has no key. */
	function sml_vf_indexnow_body( string $url ): ?array {
		$key = sml_vf_indexnow_key();
		if ( '' === $key ) {
			return null;
		}
		return array(
			'host'        => (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST ),
			'key'         => $key,
			'keyLocation' => home_url( '/' . $key . '.txt' ),
			'urlList'     => array( $url ),
		);
	}
}

// Keep search requests off the creator's publish path. Reload visibility in cron.
function sml_vf_queue($uid,$id,$attempt=0) {
    if (!$id || !sml_vf_indexnow_key()) return;
    $args = [(int)$uid,(string)$id,(int)$attempt];
    if (!wp_next_scheduled('sml_vf_submit',$args)) {
        wp_schedule_single_event(time()+[5,90,600,3600][$attempt],'sml_vf_submit',$args);
    }
}
function sml_vf_video_public($video,$reason='') {
    if (class_exists('SML_Google_Sitemaps')) SML_Google_Sitemaps::invalidate();
    if (($video['visibility'] ?? '') === 'public') sml_vf_queue(0,$video['id'] ?? '');
}
add_action('sml_vus_video_public','sml_vf_video_public',10,2);

function sml_vf_changes($uid,$before,$after) {
    foreach ((array)$after as $id=>$row) {
        if (!is_array($row) || ($row['visibility'] ?? '') !== 'public') continue;
        $keys = array_flip(['title','seo_title','description','thumbnail_url','ticker','status','scheduled_at','schedule_at','visibility','recording_url','recording_status','watch_url','video_url']);
        if (array_intersect_key($row,$keys) === array_intersect_key((array)($before[$id] ?? []),$keys)) continue;
        sml_vf_queue($uid,$id);
    }
}
add_action('update_option_sml_video_upload_studio_library',static function($old,$new){
    sml_vf_changes(0,$old,$new);
},10,2);
add_filter('update_user_metadata',static function($check,$uid,$key,$value) {
    if ($check === null && function_exists('sml_scheduled_live_library_key') && $key === sml_scheduled_live_library_key()) {
        sml_vf_changes($uid,get_user_meta($uid,$key,true),$value);
    }
    return $check;
},10,4);

function sml_vf_send($uid,$id,$attempt) {
    if ($uid) {
        if (!function_exists('sml_scheduled_live_public_payload') || !function_exists('sml_vd_eligible')) return;
        $p = sml_scheduled_live_public_payload($uid,false,$id);
        if (!sml_vd_eligible($p) || $p['id'] !== $id) return;
    } else {
        $p = get_option('sml_video_upload_studio_library',[])[$id] ?? [];
        if (($p['visibility'] ?? '') !== 'public' || strtotime($p['schedule_at'] ?? '') > time() ||
            strpos($p['watch_url'] ?? '',home_url('/watch/')) !== 0) return;
    }
    $url = esc_url_raw($p['watch_url']);
    $body = sml_vf_indexnow_body($url);
    if (!$body) return;
    $lock = 'sml_vf_inow_'.md5($url);
    $version = md5(wp_json_encode(array_intersect_key($p,array_flip(['status','title','seo_title','description','ticker','thumbnail_url','recording_status','recording_url','video_url','scheduled_at','schedule_at']))));
    if (get_transient($lock) === $version) return;
    $result = wp_remote_post('https://api.indexnow.org/indexnow', [
        'timeout'=>8,'headers'=>['Content-Type'=>'application/json; charset=utf-8'],'body'=>wp_json_encode($body)]);
    $code = is_wp_error($result) ? 0 : (int)wp_remote_retrieve_response_code($result);
    if (in_array($code,[200,202],true)) set_transient($lock,$version,DAY_IN_SECONDS);
    elseif ($attempt < 3 && (!$code || $code === 429 || $code === 408 || $code >= 500)) sml_vf_queue($uid,$id,$attempt+1);
    update_option('sml_vf_last_indexnow',['at'=>gmdate('c'),'url'=>$url,'reason'=>$uid?$p['status']:'video','http'=>$code,'attempt'=>$attempt+1],false);
}
add_action('sml_vf_submit','sml_vf_send',10,3);
