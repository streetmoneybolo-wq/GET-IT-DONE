<?php
define('ABSPATH', __DIR__);
function add_filter(...$a) {} function add_action(...$a) {}
function wp_parse_url($u) { return parse_url($u); } function home_url() { return 'https://example.com'; }
function sml_lls_letter_url($row) { return home_url().'/n/author/'.$row['slug'].'/'; }
function sml_lls_letter_by_id($id) { return $GLOBALS['row']; }
function sml_lls_letter_by_slug($slug) { return $GLOBALS['resolved'] ?? $GLOBALS['row']; }
function sml_lls_get($id) { return array(); } function sml_lls_discovery_eligible($r,$d) { return empty($GLOBALS['noindex']); }
function sml_lls_forget($id) { $GLOBALS['forgot']++; } function sml_lls_flush_xml() { $GLOBALS['flush']++; }
function is_wp_error($v) { return $v instanceof FakeError; } class FakeError {}
class WP_REST_Response { function get_status() { return 400; } function get_data() { return null; } }
function wp_next_scheduled($name,$args) { return isset($GLOBALS['events'][$name][serialize($args)]); }
function wp_schedule_single_event($when,$name,$args,$errors=false) { if (!empty($GLOBALS['schedule_fail'])) { if (!empty($GLOBALS['schedule_race'])) { $GLOBALS['events'][$name][serialize($args)]=$args; } return new FakeError(); } $GLOBALS['events'][$name][serialize($args)]=$args; return true; }
function update_option($name,$value,$autoload=false) { $GLOBALS['options'][$name]=$value; }
function sml_lls_indexnow_letter($id,$n) { $GLOBALS['updates'][]=$id; }
function sml_lls_indexnow($urls) { $GLOBALS['sent'][]=$urls; }
class Request { function __construct(public $route, public $method='POST') {} function get_method(){return $this->method;} function get_route(){return $this->route;} }
require __DIR__.'/../mu-plugins/sml-letter-discovery-lifecycle.php';
function check($ok,$msg) { if (!$ok) { fwrite(STDERR,"FAIL $msg\n"); exit(1); } }
$GLOBALS['row']=['id'=>42,'slug'=>'story','status'=>'published','visibility'=>'public'];
$GLOBALS['events']=[]; $GLOBALS['flush']=0; $GLOBALS['forgot']=0; $GLOBALS['sent']=[]; $GLOBALS['updates']=[];
$req=new Request('/sml-letters/v1/letters/42');
check(sml_ldl_route_id($req)===42,'editor route');
check(sml_ldl_route_id(new Request('/sml-letters/v1/letters/42/publish'))===0,'publication excluded');
check(sml_ldl_route_id(new Request('/sml-letter-studio/v1/letter/42/unpublish'))===42,'unpublish route');
check(sml_ldl_route_id(new Request('/sml-letter-studio/v1/letter/42/upload'))===42,'cover or media upload route');
check(sml_ldl_route_id(new Request('/sml-letter-studio/v1/letter/42/card'))===42,'share card regeneration route');
check(sml_ldl_route_id(new Request('/sml-letter-studio/v1/letter/42/react'))===0,'public reactions excluded');
check(sml_ldl_route_id(new Request('/sml-letters-seo/v1/letter/42'))===42,'custom letter SEO update route');
check(sml_ldl_route_id(new Request('/sml-letters-seo/v1/letter/42','GET'))===0,'custom letter SEO read excluded');
check(sml_ldl_route_id(new Request('/sml-seo/v1/meta/42'))===42,'legacy SEO route');
check(sml_ldl_route_id(new Request('/sml-letters/v1/letters/42','GET'))===0,'read excluded');
check(sml_ldl_route_id(new Request('/sml-letters/v1/letters/0'))===0,'zero ID excluded');
$GLOBALS['resolved']=['id'=>43]; check(sml_ldl_previous_public_url($GLOBALS['row'])==='', 'duplicate slug resolving to a different letter is excluded'); unset($GLOBALS['resolved']);
sml_ldl_before(null,null,$req); sml_ldl_after(['ok'=>true],null,$req);
check($GLOBALS['flush']===1 && count($GLOBALS['events']['sml_ldl_update_notice'])===1,'public update flushes and queues');
sml_ldl_before(null,null,$req); sml_ldl_after(['ok'=>true],null,$req);
check(count($GLOBALS['events']['sml_ldl_update_notice'])===1,'debounced update');
$reqseo=new Request('/sml-letters-seo/v1/letter/42');
sml_ldl_before(null,null,$reqseo); $GLOBALS['noindex']=true; sml_ldl_after(['ok'=>true],null,$reqseo);
check(count($GLOBALS['events']['sml_ldl_removal_notice'])===1,'custom SEO noindex transition queues former public URL');
$GLOBALS['noindex']=false; $GLOBALS['events']['sml_ldl_removal_notice']=[];
sml_ldl_before(null,null,$req); $GLOBALS['noindex']=true; sml_ldl_after(['ok'=>true],null,$req);
check(count($GLOBALS['events']['sml_ldl_removal_notice'])===1,'new noindex sends formerly indexable URL');
$GLOBALS['noindex']=false; $GLOBALS['events']['sml_ldl_removal_notice']=[];
sml_ldl_before(null,null,$req); $GLOBALS['row']['visibility']='members'; sml_ldl_after(['ok'=>true],null,$req);
check(count($GLOBALS['events']['sml_ldl_removal_notice'])===1,'formerly public removal queued');
sml_ldl_update_notice(42); check(count($GLOBALS['updates'])===0,'private before worker excluded');
$GLOBALS['row']['visibility']='public'; $GLOBALS['resolved']=['id'=>43]; sml_ldl_update_notice(42);
check(count($GLOBALS['updates'])===0,'stale update rejected when slug resolves to another letter');
unset($GLOBALS['resolved']); $GLOBALS['row']['visibility']='members';
$f=$GLOBALS['flush']; $previous_forget=$GLOBALS['forgot'];
sml_ldl_before(null,null,$req); $GLOBALS['row']['status']='draft'; sml_ldl_after(['ok'=>true],null,$req);
check(count($GLOBALS['events']['sml_ldl_removal_notice'])===1,'private-only URL not submitted');
check($GLOBALS['flush']===$f && $GLOBALS['forgot']===$previous_forget+1,'private/draft edit skips XML flush but clears per-request cache');
$GLOBALS['row']['status']='published'; $GLOBALS['row']['visibility']='public'; $GLOBALS['noindex']=true;
$f=$GLOBALS['flush']; sml_ldl_before(null,null,$req); sml_ldl_after(['ok'=>true],null,$req);
check($GLOBALS['flush']===$f,'noindex-only edit skips XML flush');
$f=$GLOBALS['flush']; sml_ldl_before(null,null,$req); $GLOBALS['noindex']=false; sml_ldl_after(['ok'=>true],null,$req);
check($GLOBALS['flush']===$f+1,'newly eligible URL flushes XML');
$GLOBALS['row']['status']='draft'; $GLOBALS['row']['visibility']='members';
$req2=new Request('/sml-letters/v1/letters/42/delete'); sml_ldl_before(null,null,$req2); $f=$GLOBALS['flush']; sml_ldl_after(new FakeError(),null,$req2);
check($GLOBALS['flush']===$f,'failed request ignored');
$req3=new Request('/sml-letters/v1/letters/42'); sml_ldl_before(null,null,$req3); sml_ldl_after(['ok'=>false],null,$req3);
check($GLOBALS['flush']===$f,'explicit unsuccessful response ignored');
sml_ldl_removal_notice('https://evil.com/n/author/story/'); check(!$GLOBALS['sent'],'foreign URL rejected');
sml_ldl_removal_notice('https://example.com/n/author/story/'); check(count($GLOBALS['sent'])===1,'formerly public URL submitted');
$GLOBALS['schedule_fail']=true; check(!sml_ldl_schedule('sml_ldl_update_notice',[999],120),'cron failure reported');
check(isset($GLOBALS['options']['sml_ldl_schedule_failure']['at']) && $GLOBALS['options']['sml_ldl_schedule_failure']['hook']==='sml_ldl_update_notice' && count($GLOBALS['options']['sml_ldl_schedule_failure'])===2,'cron failure stores no URL or identifier');
$GLOBALS['schedule_race']=true; check(sml_ldl_schedule('sml_ldl_update_notice',[1000],120),'concurrently scheduled event counts as success');
echo "Letter discovery lifecycle tests passed.\n";
