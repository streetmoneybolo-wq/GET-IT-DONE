<?php
define('ABSPATH', __DIR__); define('DAY_IN_SECONDS', 86400);
$GLOBALS['options'] = array(); $GLOBALS['admin'] = true; $GLOBALS['calls'] = array();
function add_action(...$args) {} function add_filter(...$args) {}
function current_user_can($cap) { return $GLOBALS['admin']; }
function get_option($key,$default=array()) { return $GLOBALS['options'][$key] ?? $default; }
function update_option($key,$value,$autoload=false) { $GLOBALS['options'][$key] = $value; }
function sml_sample_safe_url($url) { return $url === 'https://example.test/article/'; }
function sanitize_text_field($text) { return strip_tags($text); }
function esc_html($text) { return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8'); }
function esc_url($url) { return esc_html($url); }
function sml_ai_indexing_google($url) { $GLOBALS['calls'][] = 'google'; return $GLOBALS['google']; }
function sml_ai_indexing_bing($url) { $GLOBALS['calls'][] = 'bing'; return $GLOBALS['bing']; }
require __DIR__ . '/../mu-plugins/sml-search-index-sample.php';
function check($condition,$message) { if (!$condition) { fwrite(STDERR,"FAIL: $message\n"); exit(1); } }
$sample = array('checked_at'=>gmdate('c'),'stage'=>'page','check'=>'ok','page'=>'https://example.test/article/');
$GLOBALS['options']['sml_sample_health_last'] = $sample;
$GLOBALS['google'] = array('state'=>'Indexed','reason'=>'Submitted and indexed','crawlAt'=>123);
$GLOBALS['bing'] = array('state'=>'Index status unconfirmed','reason'=>'Bing recorded a crawl.');
sml_search_index_sample_probe();
$data=$GLOBALS['options']['sml_search_index_sample_last'];
check($GLOBALS['calls']===array('google','bing'),'one call per provider');
check($data['google']['state']==='Indexed' && $data['bing']['state']==='Index status unconfirmed','preserve distinct provider evidence');
check(sml_search_index_sample_status()['status']==='good','indexed sample reported');
check(strpos(sml_search_index_sample_status()['description'],'without confirming current index membership')!==false,'Bing crawl not represented as indexed');
$GLOBALS['admin']=false; check(sml_search_index_sample_register(array())===array(),'non-admin cannot register'); check(strpos(sml_search_index_sample_status()['description'],'article')===false,'non-admin sees no details'); $GLOBALS['admin']=true;
$GLOBALS['google']['state']='Not indexed'; sml_search_index_sample_probe(); check(sml_search_index_sample_status()['status']==='recommended','not indexed reported for review');
$GLOBALS['google']['state']='invented'; sml_search_index_sample_probe(); check($GLOBALS['options']['sml_search_index_sample_last']['google']['state']==='Unavailable','unknown state not accepted');
$GLOBALS['calls']=array(); $GLOBALS['options']['sml_sample_health_last']['page']='https://evil.test/private/'; sml_search_index_sample_probe(); check(!$GLOBALS['calls'] && $GLOBALS['options']['sml_search_index_sample_last']['status']==='unavailable','unsafe URL never inspected');
$GLOBALS['options']['sml_sample_health_last']=$sample; $GLOBALS['options']['sml_sample_health_last']['checked_at']=gmdate('c',time()-3*DAY_IN_SECONDS); sml_search_index_sample_probe(); check(!$GLOBALS['calls'],'stale sample not inspected');
echo "Search index sample tests passed.\n";
