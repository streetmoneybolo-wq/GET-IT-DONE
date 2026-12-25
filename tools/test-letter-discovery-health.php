<?php
define( 'ABSPATH', __DIR__ ); define( 'DAY_IN_SECONDS', 86400 );
function add_filter(...$args) {} function current_user_can($cap) { return $GLOBALS['allowed']; }
function get_option($name,$fallback=null) { return $GLOBALS['record'] ?? $fallback; }
function esc_html($v) { return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8'); }
function sml_ldl_schedule(...$args) {}
require __DIR__.'/../mu-plugins/sml-letter-discovery-health.php';
function check($ok,$msg) { if (!$ok) { fwrite(STDERR,"FAIL: $msg\n"); exit(1); } }
$GLOBALS['allowed']=false; $GLOBALS['record']=['at'=>gmdate('c'),'hook'=>'sml_ldl_update_notice','url'=>'sensitive-url'];
check(!isset(sml_ldl_health_register([])['direct']),'non-admin cannot register');
check(!str_contains(sml_ldl_health_status()['description'],'sensitive-url'),'non-admin cannot see record');
$GLOBALS['allowed']=true;
check(isset(sml_ldl_health_register([])['direct']['sml_letter_discovery_schedule']),'admin registers check');
$r=sml_ldl_health_status(); check($r['status']==='recommended' && str_contains($r['description'],'not automatically replayed'),'recent failure and replay warning');
check(!str_contains($r['description'],'sensitive-url') && !str_contains($r['description'],'sml_ldl_update_notice'),'private data and internal hook not exposed');
$GLOBALS['record']=['at'=>gmdate('c',time()-8*86400),'hook'=>'sml_ldl_removal_notice']; $r=sml_ldl_health_status();
check(str_contains($r['label'],'Earlier') && str_contains($r['description'],'historical') && str_contains($r['description'],'removal'),'old failures are historical');
$GLOBALS['record']=['at'=>'not-a-date','hook'=>'sml_ldl_update_notice']; $r=sml_ldl_health_status(); check($r['status']==='recommended' && str_contains($r['label'],'unavailable'),'invalid record is unavailable');
$GLOBALS['record']=['at'=>gmdate('c'),'hook'=>'<script>bad</script>']; $r=sml_ldl_health_status(); check(!str_contains($r['description'],'<script>'),'unknown hook rejected');
$GLOBALS['record']=null; $r=sml_ldl_health_status(); check($r['status']==='good' && str_contains($r['description'],'does not prove'),'no record is not a delivery claim');
echo "Letter discovery health tests passed.\n";
