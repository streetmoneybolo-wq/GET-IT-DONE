<?php
define('ABSPATH', __DIR__); $id=11828; $in=true; $main=true; $admin=false; $preview=false; $feed=false; $meta='';
$posts=[11828=>(object)['post_status'=>'publish','post_password'=>'','post_type'=>'post'],19516=>(object)['post_status'=>'publish','post_password'=>'','post_type'=>'page']];
function add_filter(...$args){} function is_admin(){global $admin;return $admin;} function is_feed(){global $feed;return $feed;} function is_preview(){global $preview;return $preview;} function is_singular($t){return true;} function is_main_query(){global $main;return $main;} function in_the_loop(){global $in;return $in;} function get_queried_object_id(){global $id;return $id;} function get_post($id){global $posts;return $posts[$id]??null;} function get_permalink($p){return 'https://stockmarketloop.com/research/tesla-stock-forecast-2030/';} function home_url($p){return 'https://stockmarketloop.com'.$p;} function get_post_meta(...$args){global $meta;return $meta;} function esc_url($u){return htmlspecialchars($u,ENT_QUOTES);}
require __DIR__.'/../mu-plugins/sml-tsla-related-research.php';
function chk($ok,$name){if(!$ok){fwrite(STDERR,"FAIL $name\n");exit(1);}}
$original='<article>Historical target</article>'; $result=sml_tsla_related_research($original); chk(str_contains($result,'Tesla 2030 bear, base and bull scenarios'),'link appears'); chk(str_starts_with($result,$original),'article unchanged'); chk(sml_tsla_related_research($result)===$result,'no duplicate');
$id=1;chk(sml_tsla_related_research($original)===$original,'other posts untouched');$id=11828;
foreach(['draft','private'] as $status){$posts[19516]->post_status=$status;chk(sml_tsla_related_research($original)===$original,'nonpublic target');} $posts[19516]->post_status='publish';
$posts[19516]->post_password='x';chk(sml_tsla_related_research($original)===$original,'password target');$posts[19516]->post_password='';
$meta=['noindex'];chk(sml_tsla_related_research($original)===$original,'noindex target');$meta='';
$feed=true;chk(sml_tsla_related_research($original)===$original,'feed');$feed=false;$in=false;chk(sml_tsla_related_research($original)===$original,'out of loop');
echo "PASS: public target, source preservation, duplicate, exclusion and context guards\n";
