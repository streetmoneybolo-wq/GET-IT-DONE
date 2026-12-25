<?php
// Offline only. Never install in WordPress.
if (PHP_SAPI !== 'cli') exit;
define('ABSPATH',dirname(__DIR__,2).'/');
define('DAY_IN_SECONDS',86400);
define('MINUTE_IN_SECONDS',60);
function add_filter(...$a){}
function add_action(...$a){}
function register_activation_hook(...$a){}
function register_deactivation_hook(...$a){}
function is_user_logged_in(){return true;}
function current_time(...$a){return gmdate('c');}
function do_action(...$a){}
function update_option(...$a){}
function get_option($key,$default=null){return $GLOBALS['options'][$key] ?? $default;}
function get_transient($k){return $GLOBALS['cache'][$k] ?? [];}
function set_transient($k,$v,$t){$GLOBALS['cache'][$k]=$v;}
function home_url($path){return "https://example.org".$path;}
function wp_strip_all_tags($s){return strip_tags($s);}
function strip_shortcodes($s){return $s;}
function wp_html_excerpt($s,$n,$e){return strlen($s)>$n?substr($s,0,$n).$e:$s;}
function esc_url_raw($s){return $s;}
function esc_url($s){return htmlspecialchars($s);}
function esc_attr($s){return htmlspecialchars($s);}
function esc_html($s){return htmlspecialchars($s);}
function sanitize_key($s){return strtolower($s);}
function wp_parse_url(...$args){return parse_url(...$args);}
function wp_json_encode(...$args){return json_encode(...$args);}
function wp_http_validate_url($s){return filter_var($s,FILTER_VALIDATE_URL);}
class WP_Error{}
function is_wp_error($e){return $e instanceof WP_Error;}
function wp_next_scheduled(...$a){return false;}
function wp_schedule_single_event($t,$hook,$args){$GLOBALS['scheduled'][]=$args;}
function wp_remote_post($url,$args){$GLOBALS['calls']++;return $GLOBALS['code'];}
function wp_remote_retrieve_response_code($r){return $r;}
function sml_scheduled_live_library_key(){return 'lib';}
function sml_scheduled_live_meta_key(){return 'cur';}
function sml_scheduled_live_library($uid){return $GLOBALS['lib'][$uid] ?? [];}
function sml_scheduled_live_row($uid){return $GLOBALS['cur'][$uid] ?? null;}
function sml_scheduled_live_public_payload($uid,$private,$id){return $GLOBALS['lib'][$uid][$id] ?? null;}
function sml_scheduled_live_new_id(){return 'new-live';}
function sml_scheduled_live_store($uid,$p,$current){$GLOBALS['lib'][$uid][$p['id']]=$p;if($current)$GLOBALS['cur'][$uid]=$p;}
$wpdb=new class {
    public $usermeta='user_meta';
    function prepare($q,$a,$b,$cursor){return $cursor;}
    function get_col($cursor){return $cursor>=201?[]:range($cursor+1,min(201,$cursor+100));}
};
foreach(['sml-video-discovery','sml-live-seo-lifecycle','sml-video-fixes','999-sml-live-watch-reliability'] as $f)require ABSPATH."mu-plugins/$f.php";
require ABSPATH.'plugins/sml-google-sitemaps/sml-google-sitemaps.php';
function check($ok,$label){if(!$ok)throw new Exception($label);echo "PASS $label\n";}
function sample($id,$status){
    return ['id'=>$id,'watch_url'=>home_url("/live/host/topic-$id/"),'status'=>$status,'visibility'=>'public',
        'title'=>'SPY & QQQ at the close, levels to watch','description'=>str_repeat('How the market changed this week. ',6),
        'thumbnail_url'=>'https://example.org/card.jpg','scheduled_at'=>gmdate('c',time()+300),
        'created_at'=>gmdate('c',time()-300),'ticker'=>'SPY'];
}
$req=new class {
    public $p,$route;
    function get_method(){return 'POST';}
    function get_route(){return $this->route;}
    function get_param($k){return $this->p[$k]??null;}
    function has_param($k){return isset($this->p[$k]);}
};
foreach(['/sml-group-live/v1/start','/sml-scheduled-live/v1/creator','/sml-video-upload-studio/v1/publish'] as $route){
    $req->route=$route;
    $req->p=sample('id','scheduled');
    check(sml_vd_check(null,null,$req)===null,"valid $route");
    $req->p['description']=str_repeat(' ',500);
    check(is_wp_error(sml_vd_check(null,null,$req)),"empty $route");
    $req->p['visibility']='unlisted';
    check(sml_vd_check(null,null,$req)===null,"unlisted $route");
}
$row=sml_lsl_mark_live(9,'My first broadcast',['ticker'=>'QQQ','description'=>'Demo','thumbnail_url'=>'https://example.org/t.jpg']);
check($cur[9]===$row && $row['ticker']==='QQQ','first broadcast stored');
check(sml_lsl_mark_live(9)===$row,'reconnect');
unset($lib[9]);
$lib[201]=['one'=>sample('one','scheduled'),'two'=>sample('two','live'),'three'=>sample('three','ended')+['recording_status'=>'ready','recording_url'=>'https://example.org/play.mp4'],'four'=>sample('four','ended'),'five'=>sample('five','cancelled'),'six'=>sample('six','scheduled'),'seven'=>sample('seven','live')];
$lib[201]['six']['scheduled_at']=gmdate('c',time()-1);
$lib[201]['seven']['visibility']='private';
$lib[201]['two']['scheduled_at']=gmdate('c',time()-90);
$options['sml_video_upload_studio_library']=['vod'=>array_merge(sample('vod','public'),['watch_url'=>home_url('/watch/vod/'),'video_url'=>'https://example.org/one.mp4','video_mime'=>'video/mp4'])];
ob_start();
(new ReflectionMethod('SML_Google_Sitemaps','render_video'))->invoke(null);
$xml=ob_get_clean();
check(substr_count($xml,'<url>')===4 && substr_count($xml,'<video:video>')===2 && strpos($xml,'play.mp4')!==false && strpos($xml,'topic-seven')===false,'paginated sitemap, two streams, one replay and one upload');
if(function_exists('simplexml_load_string')) check(simplexml_load_string($xml)!==false,'XML parses');
foreach(['one','two','three'] as $id){
    $p=$lib[201][$id];
    $head=sml_vd_head('<head><title>Hub</title><link rel="canonical" href="/live/"><meta property="og:title" content="Hub"></head>',$p);
    $head=sml_vd_head($head,$p);
    check(substr_count($head,'rel="canonical"')===1 && substr_count($head,'VideoObject')===1 && substr_count($head,'og:title')===1 && str_contains($head,'twitter:image:alt') && str_contains($head,'BroadcastEvent')===($id!=='three'),"unique head $id");
}
$options['sml_indexnow_key']='test12345678';
$calls=0;$code=429;
sml_vf_send(201,'two',0);
check($scheduled[0]===[201,'two',1],'retry 429');
$code=202;
sml_vf_send(...$scheduled[0]);
sml_vf_send(201,'two',0);
sml_vf_send(201,'seven',0);
check($calls===2,'successful deduplication and private exclusion');
$lib[201]['two']['title'].=' updated';
sml_vf_send(201,'two',0);
check($calls===3,'edited title resubmitted');

check(sml_vd_title(['ticker'=>'nvda','title'=>'Earnings outlook'])==='$NVDA — Earnings outlook','ticker added');
check(sml_vd_title(['ticker'=>'NVDA','title'=>'NVDA earnings outlook'])==='NVDA earnings outlook','ticker deduplicated');
check(sml_vd_title(['ticker'=>'NVDA','title'=>'Title','seo_title'=>'Custom'])==='Custom','custom title preserved');
check(!sml_vd_eligible(array_merge($lib[201]['three'],['recording_url'=>'https://example.org/private.mp4?token=demo'])),'signed media excluded');
$req->p=sample('id','scheduled');
$req->p['thumbnail_url']='';
check(is_wp_error(sml_vd_check(null,null,$req)),'missing cover blocked');
$req->p=sample('id','scheduled');
$req->p['title']='Short title';
check(is_wp_error(sml_vd_check(null,null,$req)),'insufficient title blocked');
