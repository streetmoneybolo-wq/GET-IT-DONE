<?php
define('ABSPATH', __DIR__); define('DAY_IN_SECONDS', 86400);
$GLOBALS['saved']=array(); $GLOBALS['owner']=true; $GLOBALS['reports']=array(); $GLOBALS['calls']=array();
function add_action(...$a) {} function add_filter(...$a) {}
function sml_applebot_policy_is_owner() { return $GLOBALS['owner']; }
function update_option($k,$v,$a=false) { $GLOBALS['saved'][$k]=$v; }
function get_option($k,$d=array()) { return $GLOBALS['saved'][$k]??$d; }
function is_wp_error($v) { return $v instanceof Exception; }
function sml_ai_referral_ga4_client() { return array('mock'=>true); }
function sml_ai_referral_ga4_report($client,$request) { $GLOBALS['calls'][]=$request; return array_shift($GLOBALS['reports']); }
function esc_html($v) { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
require __DIR__.'/../mu-plugins/sml-ai-referral-report.php';
function check($v,$m) { if(!$v){fwrite(STDERR,"FAIL: $m\n");exit(1);} }
$metric=fn($n)=>array('metricValues'=>array(array('value'=>(string)$n)));
$GLOBALS['reports']=array(array('rows'=>array())); sml_ai_referral_probe();
check($GLOBALS['saved']['sml_ai_referral_last']['status']==='no_site_sessions','no site sessions not reported as zero referrals');
check(count($GLOBALS['calls'])===1,'zero session property makes only one call');
check(strpos(sml_ai_referral_status()['description'],'Verify that this property')!==false,'unverified property warning');
$GLOBALS['calls']=array(); $GLOBALS['reports']=array(array('rows'=>array($metric(20))),array('rows'=>array(array('dimensionValues'=>array(array('value'=>'chatgpt.com')),'metricValues'=>array(array('value'=>'3')))))); sml_ai_referral_probe();
check($GLOBALS['saved']['sml_ai_referral_last']['sessions']['ChatGPT']===3,'aggregate counts');
check(count($GLOBALS['calls'])===2,'bounded two requests');
check(!str_contains(json_encode($GLOBALS['saved']),'chatgpt.com'),'no raw source stored');
$GLOBALS['reports']=array(array('rows'=>array($metric(20))),array('metadata'=>array('subjectToThresholding'=>true),'rows'=>array())); sml_ai_referral_probe();
check($GLOBALS['saved']['sml_ai_referral_last']['status']==='limited','threshold warning');
$GLOBALS['reports']=array(new Exception('failure')); sml_ai_referral_probe();
check($GLOBALS['saved']['sml_ai_referral_last']['status']==='unavailable','API failure not zero');
$GLOBALS['owner']=false; check(empty(sml_ai_referral_register(array())),'non-owner not registered');
check(strpos(sml_ai_referral_status()['description'],'ChatGPT:')===false,'non-owner cannot read counts');
echo "AI referral report tests passed.\n";
