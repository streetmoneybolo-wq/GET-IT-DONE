<?php
define('ABSPATH', __DIR__); define('DAY_IN_SECONDS', 86400);
$GLOBALS['owner']=true; $GLOBALS['reports']=array(); $GLOBALS['options']=array();
function add_action(...$x) {} function add_filter(...$x) {}
function current_user_can($cap) { return $GLOBALS['owner']; }
function sml_coach_radar_query_report($engine) { if (($GLOBALS['reports'][$engine]??null)==='throw') { throw new Exception('not stored'); } return $GLOBALS['reports'][$engine]??array(); }
function update_option($key,$value,$autoload=false) { $GLOBALS['options'][$key]=$value; }
function get_option($key,$fallback=array()) { return $GLOBALS['options'][$key]??$fallback; }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES, 'UTF-8'); }
require __DIR__.'/../mu-plugins/sml-search-provider-health.php';
function check($ok,$message) { if (!$ok) { fwrite(STDERR,"FAIL: $message\n"); exit(1); } }
$GLOBALS['reports']=array('google'=>array('status'=>'ready','start'=>'2026-01-01','end'=>'2026-01-28','rows'=>array(array('query'=>'sensitive-example'))),'bing'=>array('status'=>'ready','start'=>'2026-01-02','end'=>'2026-01-29','rows'=>array()));
sml_provider_health_probe();
$stored=$GLOBALS['options']['sml_provider_health_last'];
check($stored['results']['google']['rows']===1 && $stored['results']['bing']['rows']===0, 'count sampled rows');
check(strpos(json_encode($stored),'sensitive-example')===false, 'do not store query');
check(sml_provider_health_status()['status']==='good', 'both ready');
check(strpos(sml_provider_health_status()['description'],'not total queries')!==false, 'no invented total');
$GLOBALS['owner']=false;
check(empty(sml_provider_health_register(array())), 'non-admin cannot register');
check(strpos(sml_provider_health_status()['description'],'Google')===false, 'non-admin sees no report');
$GLOBALS['owner']=true; $GLOBALS['reports']['bing']='throw'; sml_provider_health_probe();
check(sml_provider_health_status()['status']==='recommended', 'exception becomes unavailable');
$GLOBALS['options']['sml_provider_health_last']['checked_at']=gmdate('c',time()-3*DAY_IN_SECONDS);
check(strpos(sml_provider_health_status()['description'],'over 48 hours')!==false, 'stale labeled');
echo "Provider health tests passed.\n";
