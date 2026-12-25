<?php
define('ABSPATH',__DIR__); define('ARRAY_A','ARRAY_A');
function add_filter(...$args) {} function sanitize_key($v) { return strtolower(preg_replace('/[^a-z0-9_\-]/i','',$v)); }
function sml_letters_table($name) { return 'letters'; }
function sml_letters_blocks($row) { return $row['blocks']; }
function sml_letters_sanitize_blocks($blocks) { return array_values(array_filter($blocks,'is_array')); }
function sml_letters_has_block($blocks,$type) { foreach ($blocks as $b) { if (($b['type'] ?? '') === $type) { return true; } } return false; }
function get_current_user_id() { return $GLOBALS['actor']; } function user_can($id,$cap) { return $id===99 && $cap==='manage_options'; }
function is_wp_error($v) { return $v instanceof WP_Error; }
class WP_Error { function __construct(public $code,public $message,public $data) {} }
class Db { function prepare($q,$id) { return $q; } function get_row($q,$format) { return $GLOBALS['row']; } }
class Req { function __construct(public $route, public $method,public $params=[]) {} function get_route(){return $this->route;} function get_method(){return $this->method;} function get_param($k){return $this->params[$k]??null;} }
$wpdb=new Db(); $actor=5; $plain=[['type'=>'paragraph']]; $marked=[['type'=>'paragraph'],['type'=>'paywall_marker']];
$row=['id'=>1,'author_id'=>5,'status'=>'published','visibility'=>'public','blocks'=>$plain];
require __DIR__.'/../mu-plugins/sml-letter-paywall-safety.php';
function check($ok,$message){if(!$ok){fwrite(STDERR,"FAIL: $message\n");exit(1);}}
check(count(sml_paywall_guard_preflight([], $row, $marked))===1,'public marked publish blocked');
check(sml_paywall_guard_preflight([], $row, $plain)===[],'normal public publish allowed');
$row['visibility']='members'; check(sml_paywall_guard_preflight([], $row, $marked)===[],'restricted visibility preserved');
$row['visibility']='public'; $r=new Req('/sml-letters/v1/letters/1','POST',['blocks'=>$marked]);
check(is_wp_error(sml_paywall_guard_live_save(null,$r,'',[])),'adding marker to public live letter blocked');
$row['status']='draft'; check(sml_paywall_guard_live_save(null,$r,'',[])===null,'draft edit allowed');
$row['status']='published'; $row['visibility']='members'; $row['blocks']=$marked;
$r=new Req('/sml-letters/v1/letters/1','POST',['visibility'=>'public']);
check(is_wp_error(sml_paywall_guard_live_save(null,$r,'',[])),'making marked live letter public blocked');
$r=new Req('/sml-letters/v1/letters/1','POST',['visibility'=>'paid']);
check(sml_paywall_guard_live_save(null,$r,'',[])===null,'paid alias maps to subscribers');
$row['visibility']='public'; $row['blocks']=$marked; $r=new Req('/sml-letters/v1/letters/1','POST',['blocks'=>$plain]);
check(sml_paywall_guard_live_save(null,$r,'',[])===null,'removing marker allowed');
$actor=7; $r=new Req('/sml-letters/v1/letters/1','POST',['blocks'=>$marked]);
check(sml_paywall_guard_live_save(null,$r,'',[])===null,'unrelated user cannot learn row state');
$actor=99; check(is_wp_error(sml_paywall_guard_live_save(null,$r,'',[])),'admin also protected');
$prior=new WP_Error('prior','prior',['status'=>403]); check(sml_paywall_guard_live_save($prior,$r,'',[])===$prior,'prior errors preserved');
$r=new Req('/sml-letters/v1/letters/1','GET',['blocks'=>$marked]); check(sml_paywall_guard_live_save(null,$r,'',[])===null,'other methods ignored');
echo "Paywall publishing safeguard tests passed.\n";
