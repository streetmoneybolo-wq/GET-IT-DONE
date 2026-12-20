<?php
define('ABSPATH', __DIR__); define('SML_LKD_APP_URL','https://example.invalid');
$options=[]; $scheduled=[]; $hooks=[]; $mode='success'; $calls=[];
function add_action($name,$cb,$pri=10,$args=1){global $hooks;$hooks[$name]=$cb;}
function get_userdata($id){return $id === 789 ? (object)['ID'=>789] : false;} function absint($n){return abs((int)$n);} function get_option($k,$d=false){global $options;return $options[$k]??$d;}
function add_option($k,$v,$x='',$autoload='yes'){global $options;if(array_key_exists($k,$options))return false;$options[$k]=$v;return true;}
function update_option($k,$v,$autoload=null){global $options;$options[$k]=$v;return true;}
function delete_option($k){global $options;unset($options[$k]);return true;}
function wp_next_scheduled($h,$a=[]){global $scheduled;return $scheduled[$h.':'.implode(',',$a)]??false;}
function wp_schedule_single_event($t,$h,$a=[]){global $scheduled;$scheduled[$h.':'.implode(',',$a)]=$t;return true;}
function wp_schedule_event($t,$r,$h){return true;} function wp_json_encode($v){return json_encode($v);}
function sml_lkd_push_secret(){return str_repeat('s',32);} function is_wp_error($r){return $r===false;}
function wp_remote_post($url,$args){global $mode,$calls;$calls[]=[$url,json_decode($args['body'],true)];return $mode==='success'?['code'=>200,'body'=>'{"ok":true}']:false;}
function wp_remote_retrieve_response_code($r){return $r['code'];} function wp_remote_retrieve_body($r){return $r['body'];}
function check($v,$m){if(!$v){fwrite(STDERR,"FAIL $m\n");exit(1);}}
require dirname(__DIR__).'/mu-plugins/sml-loop-kick-delete-push.php';
check(isset($hooks['deleted_user'])&&!isset($hooks['delete_user']),'queue only after deletion');
sml_lk_delete_push_queue(123);check(isset($options['sml_lk_deleted_push_123']),'queue created');check(isset($scheduled['sml_lk_delete_push_retry:123']),'retry scheduled');
unset($scheduled['sml_lk_delete_push_retry:123']);$mode='failure';sml_lk_delete_push_run(123);check($options['sml_lk_deleted_push_123']['attempts']===1,'failure remains queued');check(isset($scheduled['sml_lk_delete_push_retry:123']),'failure retries');check(!isset($options['sml_lk_deleted_push_123_lock']),'lock released');
unset($scheduled['sml_lk_delete_push_retry:123']);$mode='success';sml_lk_delete_push_run(123);check(!isset($options['sml_lk_deleted_push_123']),'success clears queue');check($calls[1][1]===['user_id'=>'wp-123'],'only target passed');
sml_lk_delete_push_run(999);check(count($calls)===2,'unlisted account untouched');
sml_lk_delete_push_queue(456);$options['sml_lk_deleted_push_456_lock']=time();unset($scheduled['sml_lk_delete_push_retry:456']);sml_lk_delete_push_run(456);check(isset($scheduled['sml_lk_delete_push_retry:456']),'locked retry');check(count($calls)===2,'lock prevents duplicate');
sml_lk_delete_push_queue(789);sml_lk_delete_push_run(789);check(!isset($options['sml_lk_deleted_push_789']) && count($calls)===2,'restored ID protected');
echo "Push deletion queue tests passed\n";

