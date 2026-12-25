<?php
define('ABSPATH', __DIR__);
function add_filter(...$x) {} function home_url($path) { return 'https://stockmarketloop.com'.$path; }
function wp_json_encode($v,$options=0) { return json_encode($v,$options); }
require __DIR__.'/../mu-plugins/sml-identity-schema-reconcile.php';
function check($ok,$message) { if (!$ok) { fwrite(STDERR,"FAIL: $message\n"); exit(1); } }
class Snippet { private $id; function __construct($id) { $this->id=$id; } function get_id() { return $this->id; } }
$org='https://stockmarketloop.com/#organization'; $site='https://stockmarketloop.com/#website';
$data=array('org'=>array('@id'=>$org,'@type'=>array('NewsMediaOrganization','Organization')),'site'=>array('@id'=>$site,'@type'=>'WebSite'));
$source='<script type="application/ld+json" id="sml-global-identity-schema">'.json_encode(array('@context'=>'https://schema.org','@graph'=>array(array('@id'=>$org,'@type'=>'Organization'),array('@id'=>$site,'@type'=>'WebSite')))).'</script>';
$same=sml_identity_reconcile_wpcode($source,new Snippet(5741)); check($same===$source,'fallback before rankmath');
check(sml_identity_capture_rankmath($data)===$data,'rankmath unchanged');
check(sml_identity_reconcile_wpcode($source,new Snippet(5741))==='', 'both duplicates removed');
check(sml_identity_reconcile_wpcode($source,new Snippet(55))===$source, 'unrelated snippet retained');
sml_identity_capture_rankmath(array('org'=>$data['org']));
$partial=sml_identity_reconcile_wpcode($source,new Snippet(5741));
check(strpos($partial,$org)===false && strpos($partial,$site)!==false,'partial graph retained');
check(strpos($partial,'sml-global-identity-schema')!==false,'script attributes retained');
$invalid='<script id="sml-global-identity-schema">{invalid</script>'; check(sml_identity_reconcile_wpcode($invalid,new Snippet(5741))===$invalid,'invalid fallback retained');
sml_identity_capture_rankmath(array('org'=>array('@id'=>$org,'@type'=>'Person')));
check(sml_identity_reconcile_wpcode($source,new Snippet(5741))===$source,'wrong type not treated as equivalent');
echo "Schema reconciliation tests passed.\n";
