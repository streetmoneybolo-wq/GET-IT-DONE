<?php
define('ABSPATH',__DIR__); define('DAY_IN_SECONDS',86400);
$GLOBALS['requests']=array(); $GLOBALS['responses']=array(); $GLOBALS['options']=array(); $GLOBALS['admin']=true;
function add_action(...$x) {} function add_filter(...$x) {}
function home_url($p='/') { return 'https://stockmarketloop.com'.$p; }
function wp_parse_url($v) { return parse_url($v); }
function wp_safe_remote_get($u,$args) { $GLOBALS['requests'][]=array($u,$args); return $GLOBALS['responses'][$u]??array('status'=>503); }
function is_wp_error($v) { return false; }
function wp_remote_retrieve_response_code($v) { return $v['status']??0; }
function wp_remote_retrieve_body($v) { return $v['body']??''; }
function wp_remote_retrieve_header($v,$key) { return $v['headers'][$key]??''; }
function update_option($k,$v,$autoload=false) { $GLOBALS['options'][$k]=$v; }
function get_option($k,$fallback=array()) { return $GLOBALS['options'][$k]??$fallback; }
function current_user_can($v) { return $GLOBALS['admin']; }
function esc_html($v) { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function esc_url($v) { return esc_html($v); }
require __DIR__.'/../mu-plugins/sml-sitemap-sample-health.php';
function check($ok,$message) { if (!$ok) { fwrite(STDERR,"FAIL: $message\n"); exit(1); } }
$base='https://stockmarketloop.com/'; $ns='http://www.sitemaps.org/schemas/sitemap/0.9';
check(sml_sample_safe_url($base.'article/'),'public same-site URL');
foreach (array('http://stockmarketloop.com/a','https://evil.example/a','https://stockmarketloop.com.evil.example/a','https://stockmarketloop.com:444/a','https://stockmarketloop.com/wp-admin/','https://stockmarketloop.com/%77p-admin/','https://stockmarketloop.com/%252e%252e/a','https://stockmarketloop.com/a/../wp-admin/','https://stockmarketloop.com/a?q=x') as $bad) { check(!sml_sample_safe_url($bad),'unsafe URL '.$bad); }
foreach (array('account','accounts','my-account','dashboard','private','messages','billing','checkout','cart') as $path) { check(!sml_sample_safe_url($base.$path.'/'), 'restricted route '.$path); }
$idx='<sitemapindex xmlns="'.$ns.'"><sitemap><loc>'.$base.'child.xml</loc></sitemap></sitemapindex>';
$child='<urlset xmlns="'.$ns.'"><url><loc>'.$base.'article/</loc></url><url><loc>https://evil.example/a</loc></url></urlset>';
check(sml_sample_xml_urls($idx,'sitemapindex')===array($base.'child.xml'),'index parsed');
check(sml_sample_xml_urls($child,'urlset')===array($base.'article/'),'offsite omitted');
check(sml_sample_xml_urls('<!DOCTYPE a [<!ENTITY x SYSTEM "file:///etc/passwd">]><urlset xmlns="'.$ns.'"/>','urlset')===false,'reject DTD');
check(sml_sample_xml_urls('<urlset/>','urlset')===false,'wrong namespace');
$html='<html><head><link rel="canonical" href="'.$base.'article/"><meta name="robots" content="index,follow"></head><body>Example</body></html>';
check(sml_sample_page_check($html,$base.'article/','')==='ok','canonical accepted');
check(sml_sample_page_check($html,$base.'article/','googlebot: noindex')==='noindex','header noindex');
check(sml_sample_page_check(str_replace('index,follow','noindex,follow',$html),$base.'article/','')==='noindex','meta noindex');
check(sml_sample_page_check(str_replace('index,follow','none',$html),$base.'article/','')==='noindex','none means noindex');
check(sml_sample_page_check(str_replace('</head>','<link rel="canonical" href="'.$base.'article/"></head>',$html),$base.'article/','')==='multiple_canonicals','multiple canonical');
check(sml_sample_page_check($html,$base.'different/','')==='canonical_mismatch','canonical mismatch');
$GLOBALS['responses']=array($base.'sitemap_index.xml'=>array('status'=>200,'body'=>$idx),$base.'child.xml'=>array('status'=>200,'body'=>$child),$base.'article/'=>array('status'=>200,'body'=>$html));
sml_sample_health_probe(); check($GLOBALS['options']['sml_sample_health_last']['check']==='ok','successful sample');
check(count($GLOBALS['requests'])===3,'only index, child and page requested');
foreach ($GLOBALS['requests'] as $request) { check($request[1]['redirection']===0 && $request[1]['timeout']===8 && $request[1]['limit_response_size']===2097152,'bounded request'); }
check(sml_sample_health_status()['status']==='good','admin status good');
$GLOBALS['admin']=false; check(empty(sml_sample_health_register(array())),'nonadmin no registration'); check(strpos(sml_sample_health_status()['description'],'article')===false,'nonadmin no details'); $GLOBALS['admin']=true;
$GLOBALS['requests']=array(); $GLOBALS['responses'][$base.'child.xml']=array('status'=>429); sml_sample_health_probe();
check(count($GLOBALS['requests'])===2 && $GLOBALS['options']['sml_sample_health_last']['status']===429,'429 reported, no page requested');
$GLOBALS['responses'][$base.'child.xml']=array('status'=>301); sml_sample_health_probe(); check($GLOBALS['options']['sml_sample_health_last']['status']===301,'redirect reported');
$GLOBALS['responses'][$base.'child.xml']=array('status'=>200,'body'=>str_repeat('x',2097152)); sml_sample_health_probe(); check($GLOBALS['options']['sml_sample_health_last']['check']==='size_limit','oversize rejected');
echo "Rotating sitemap sample tests passed.\n";
