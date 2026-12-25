<?php
define('ABSPATH', __DIR__); define('DAY_IN_SECONDS', 86400);
function plugin_dir_url($x) { return ''; }
function register_activation_hook(...$a) {} function add_action(...$a) {} function add_filter(...$a) {} function add_shortcode(...$a) {}
function get_post(){return (object)['ID'=>1];} function get_the_modified_date($format,$post){return 'November 25, 2026';}
function wp_date($format,$timestamp=null){ return gmdate($format,$timestamp??strtotime('2026-12-25')); }
function esc_html($x){return htmlspecialchars((string)$x,ENT_QUOTES,'UTF-8');} function esc_url($x){return esc_html($x);} function wp_kses_post($x){return $x;}
function number_format_i18n($n,$p=0){return number_format($n,$p,'.',',');} function home_url($p){return 'https://stockmarketloop.com'.$p;}
function wp_json_encode($v){return json_encode($v);} function get_transient($k){return false;} function set_transient(...$a){} function is_wp_error($x){return false;}
class WP_REST_Request { public $route; function __construct($m,$r){$this->route=$r;} function set_param($k,$v){} }
class TestResponse { private $data;function __construct($data){$this->data=$data;} function get_status(){return 200;} function get_data(){return $this->data;} }
function rest_do_request($r){global $ratio, $quote_price; if($r->route==='/sml-massive/v1/market-data/fundamentals')return new TestResponse(['datasets'=>['ratios'=>[$ratio]]]); if($r->route==='/sml/v1/quote')return new TestResponse(['current'=>$quote_price ?? 393.52,'timestamp'=>1798156800000]);return new TestResponse([]);}
require __DIR__ . '/../plugins/sml-bing-research-hubs/sml-bing-research-hubs.php';
function check($ok,$message){if(!$ok){fwrite(STDERR,"FAIL: $message\n");exit(1);}}
check(sml_brh_ratios_snapshot_date(['date'=>'2026-12-24'])==='2026-12-24','valid snapshot');
foreach ([[],['date'=>'2026-02-29'],['date'=>'2026-13-01'],['date'=>'2026-12-24<script>'],['date'=>null]] as $x) check(sml_brh_ratios_snapshot_date($x)==='','invalid or missing date');
$cfg=sml_brh_forecasts()['tsla-2030'];
$ratio=['date'=>'2026-12-24','earnings_per_share'=>0.81,'price_to_earnings'=>483.37];
$html=sml_brh_render_forecast('tsla-2030',$cfg);
foreach(['Editorial page last revised November 25, 2026','Massive ratios snapshot date','2026-12-24','Massive-derived trailing EPS','$29.54','$161.43','$530.84','not the financial reporting-period end','Massive ratios calculation methodology'] as $s)check(str_contains($html,$s),$s);
check(!str_contains($html,'Using trailing EPS of'),'old misleading label');
foreach (sml_brh_forecasts() as $key => $config) {
  $ratio=['date'=>'2026-12-24','earnings_per_share'=>0.81,'price_to_earnings'=>483.37];
  $html=sml_brh_render_forecast($key,$config);
  check(str_contains($html,'2030 valuation scenarios</h2>'), $key.' valid scenarios');
  check(count(sml_brh_schema_faqs($key))===3, $key.' valid schema FAQs');
  foreach ([null,'2026-02-29','2026-13-01','2026-12-26','2030-01-01','1900-01-01'] as $bad) {
    if ($bad===null) unset($ratio['date']); else $ratio['date']=$bad;
    $html=sml_brh_render_forecast($key,$config);
    check(str_contains($html,'scenario is temporarily unavailable'), $key.' missing notice '.($bad??'null'));
    check(!str_contains($html,'2030 valuation scenarios</h2>'), $key.' no scenario table');
    check(str_contains($html,'<sup>n</sup>'), $key.' symbolic exponent');
    check(!str_contains($html,'<sup></sup>'), $key.' no empty exponent');
    check(!str_contains($html,'illustrative range'), $key.' no numeric FAQ');
    check(count(sml_brh_schema_faqs($key))===2, $key.' safe schema FAQs');
    foreach (sml_brh_schema_faqs($key) as $answer) check(!str_contains($answer,'illustrative range'),$key.' no numeric FAQ schema');
  }
  $ratio=['date'=>'2026-12-24','earnings_per_share'=>0,'price_to_earnings'=>483.37];
  check(str_contains(sml_brh_render_forecast($key,$config),'scenario is temporarily unavailable'),$key.' missing EPS');
  check(count(sml_brh_schema_faqs($key))===2,$key.' missing EPS schema');
  $ratio['earnings_per_share']=0.81; $quote_price=0;
  check(str_contains(sml_brh_render_forecast($key,$config),'scenario is temporarily unavailable'),$key.' missing price');
  check(count(sml_brh_schema_faqs($key))===2,$key.' missing price schema');
  $quote_price=393.52;
}
print "PASS: seven forecast pages, valid/missing/invalid/future dates, missing EPS, identical FAQ schema state and unchanged TSLA amounts\n";
