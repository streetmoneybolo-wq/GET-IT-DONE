<?php
if (PHP_SAPI!=='cli') exit;
define('ABSPATH',dirname(__DIR__,2).'/');
function add_action(...$args){}
function esc_html($s){return htmlspecialchars($s,ENT_QUOTES);}
function esc_url($s){return esc_html($s);}
function esc_attr($s){return esc_html($s);}
function wp_json_encode(...$a){return json_encode(...$a);}
require ABSPATH.'mu-plugins/sml-public-discovery-head.php';
function demand($ok,$why){if(!$ok)throw new Exception($why);}
function test_head($url,$page,$f=[]) {
    $path=trim(parse_url($url,PHP_URL_PATH),'/');
    $out=sml_pdh_render($page,$path,$url,$f);
    demand(substr($page,stripos($page,'</head>'))===substr($out,stripos($out,'</head>')),'body changed');
    $doc=new DOMDocument();
    @$doc->loadHTML(substr($out,0,stripos($out,'</head>')).'</head></html>');
    $x=new DOMXPath($doc);
    foreach(['title','link[@rel="canonical"]','meta[@name="description"]','meta[@name="twitter:card"]','meta[@name="twitter:title"]','meta[@name="twitter:description"]','meta[@name="twitter:image"]','meta[@name="twitter:image:alt"]','meta[@property="og:url"]','meta[@property="og:title"]','meta[@property="og:description"]','meta[@property="og:image"]','meta[@property="og:image:alt"]'] as $field) {
        $nodes=$x->query('//head/'.$field);
        demand($nodes->length===1,"$path $field count ".$nodes->length);
        $node=$nodes->item(0);
        demand(trim($node->textContent ?: $node->getAttribute('content') ?: $node->getAttribute('href'))!=='',"$path $field blank");
    }
    demand($x->query('//head/link[@rel="canonical"]')->item(0)->getAttribute('href')===$url,"canonical $path");
    demand($x->query('//head/meta[@property="og:url"]')->item(0)->getAttribute('content')===$url,"og:url $path");
    return $out;
}
$home='https://stockmarketloop.com/';
$s='<html><head><meta charset="utf-8"><title>Example</title><title>Twice</title><meta name="description" content="Description"><script>const tpl=\'<meta name="description" content="fake">\';</script></head><body>Same</body></html>';
$news=test_head($home.'news/',$s);
demand(str_contains($news,'content="fake"'),'script changed');
foreach(['<meta name="robots" content="noindex">','<meta name="bingbot" content="none">','<link rel="canonical" href="https://example.com/other">'] as $guard) {
    $page=str_replace('</head>',$guard.'</head>',$s);
    demand(sml_pdh_render($page,'news',$home.'news/')===$page,'guard bypass');
}
$story=test_head($home.'story/',$s,['url'=>$home.'story/','article'=>true,'title'=>'Example']);
demand(str_contains($story,'"@type":"Article"'),'article');
echo "Guard tests passed\n";
if (empty($argv[1]))exit;
$dir=$argv[1].'/';
$urls=json_decode(file_get_contents($dir.'urls.json'),true);
foreach ($urls as $k=>$url) {
    $html=file_get_contents($dir.$k.'.html');
    if ($k==='watch') continue;
    if ($k==='company') {
        demand(sml_pdh_render($html,trim(parse_url($url,PHP_URL_PATH),'/'),$url)===$html,'review hold');
        continue;
    }
    $out=test_head($url,$html);
    if ($k==='news_0') demand(!str_contains(explode('</head>',$out)[0],'content="MU stock news featured image'),'wrong alt');
    if ($k==='letters-full_0') demand(str_contains($out,'<title>Market Makers Are Busy in $RGP: The Prints Point to $2.64'),'cut title');
    if ($k==='letters-full_1') demand(str_contains($out,'Who Blinks First? | Making Easy Money'),'cut question');
    preg_match_all('~<script\b[^>]*application/ld\+json[^>]*>(.*?)</script>~is',explode('</head>',$out)[0],$blocks);
    foreach ($blocks[1] as $block) json_decode($block,true,512,JSON_THROW_ON_ERROR);
    file_put_contents($dir.'fixed-'.$k.'.html',$out);
    echo "PASS $k\n";
}
