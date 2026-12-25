<?php
/**
 * Plugin Name: SML Public Discovery Head
 * Description: Reconcile public search and sharing fields after custom templates and SEO plugins.
 */
defined('ABSPATH') || exit;

function sml_pdh_hubs() {
    return [
        '' => ['Stock Market News, Live Charts & Trader Community | StockMarketLoop',
            'Follow stocks, compare live charts and discuss market moves with traders. Explore company news, options activity, Loop Letters and live trading channels.'],
        'news' => ['Stock Market News, Company Updates & Options Flow | StockMarketLoop',
            'Read company news, earnings coverage and unusual options activity. Follow the tickers, trading levels and events behind the latest market moves.'],
        'loop-letters' => ['Loop Letters | Stock Market Newsletters & Trader Analysis',
            'Discover stock market newsletters and ticker analysis on StockMarketLoop. Follow writers or publish your own Loop Letters with charts and prices tied to each story.','WebPage'],
        'n' => ['Loop Letters | Stock Research and Market Commentary',
            'Browse Loop Letters by market writers. Explore individual stocks, earnings reactions and trading ideas, then follow the authors covering your watchlist.'],
        'live' => ['Live Trading Streams & Stock Market Videos | Loop Channels',
            'Watch traders break down stock charts, options activity and market news on Loop Channels. Find live broadcasts and join the conversation on StockMarketLoop.'],
        'q' => ['Stock Market Q&A | Ask Traders on StockMarketLoop',
            'Ask questions about stocks, options, charts and market events. Read community answers and follow a question to hear when a trader replies.'],
        'options' => ['Options Data, Max Pain & Gamma Exposure | StockMarketLoop',
            'Explore options positioning by ticker, including max pain, gamma exposure, implied volatility skew and unusual activity. See how the numbers are calculated.'],
        'news-archive' => ['Stock Market News Archive by Month | StockMarketLoop',
            'Find past company updates, trading alerts and market reports by publication month. Revisit the news and price levels traders were watching at the time.'],
        'markets/futures' => ['Index & Commodity Futures | StockMarketLoop',
            'Follow index futures and commodities ahead of the market open. Compare futures prices and premarket indicators with the latest analysis on StockMarketLoop.'],
        'news/options' => ['Options News, Unusual Activity & Block Trades | StockMarketLoop',
            'Read options flow reports by ticker. Compare large trades, strikes and expiration dates, and explore the trading activity behind each headline.'],
        'stocks' => ['Stock Quotes, Charts, Earnings & Discussion | StockMarketLoop',
            'Find stocks by ticker. Explore price charts, earnings, analyst ratings and market news alongside the latest discussion from traders.'],
        'heat-map' => ['Stock Market Heat Map | StockMarketLoop',
            'Compare sector performance, market breadth, gainers, losers and volume leaders on the stock market heat map. Quotes are delayed.'],
    ];
}

function sml_pdh_text($s) {
    return trim(preg_replace('/\s+/u',' ',html_entity_decode((string)$s, ENT_QUOTES|ENT_HTML5,'UTF-8')) ?? '');
}
function sml_pdh_attr($tag,$name) {
    if (!preg_match('~\s'.preg_quote($name,'~').'\s*=\s*(["\'])(.*?)\1~is',$tag,$m)) return '';
    return sml_pdh_text($m[2]);
}
function sml_pdh_blocked($value) {
    return preg_match('/\b(?:noindex|none|nosnippet|noimageindex)\b/i',$value);
}
function sml_pdh_public_url($s) {
    return preg_match('~^https://[^\s]+$~iD',$s) && !parse_url($s,PHP_URL_USER);
}

// Work only on head markup. Skip comments, styles, scripts (including JSON-LD) and templates.
function sml_pdh_head($head,$path,$pageUrl,$fallback=[]) {
    $hubs=sml_pdh_hubs();
    $hub=$hubs[$path] ?? null;
    $meta=[]; $parts=[]; $canonical=''; $title=''; $deny=false;
    $pattern='~<!--.*?-->|<(script|style|template|noscript)\b[^>]*>.*?</\1\s*>|<title\b[^>]*>.*?</title\s*>|<(?:meta|link)\b(?:[^>"\']|"[^"]*"|\'[^\']*\')*>~is';
    if (!preg_match_all($pattern,$head,$tags,PREG_OFFSET_CAPTURE)) return $head;
    foreach ($tags[0] as [$tag,$pos]) {
        if (stripos($tag,'<title')===0) {
            $title=$title ?: sml_pdh_text(strip_tags($tag));
            $key='title';
        } elseif (stripos($tag,'<link')===0 && strtolower(sml_pdh_attr($tag,'rel'))==='canonical') {
            $href=sml_pdh_attr($tag,'href');
            if ($href && $canonical && $canonical!==$href) return $head;
            $canonical=$canonical ?: $href;
            $key='canonical';
        } elseif (stripos($tag,'<meta')===0) {
            $key=strtolower(sml_pdh_attr($tag,'name') ?: sml_pdh_attr($tag,'property'));
            $value=sml_pdh_attr($tag,'content');
            if (in_array($key,['robots','googlebot','bingbot'],true) && sml_pdh_blocked($value)) $deny=true;
            if ($value!=='' && empty($meta[$key])) $meta[$key]=$value;
        } else continue;
        $parts[]=[$pos,strlen($tag),$key];
    }
    if ($deny || !$pageUrl || !sml_pdh_public_url($pageUrl)) return $head;
    if ($canonical && rtrim($canonical,'/')!==rtrim($pageUrl,'/')) return $head;
    if (!$canonical && !$hub && empty($fallback['url'])) return $head;
    $url=$canonical ?: $pageUrl;
    $og=$meta['og:title'] ?? '';
    $letter=preg_match('~^n/[^/]+/[^/]+$~',$path);
    if ($letter && $og && preg_match('~^(.+?)\s+\|\s+(.+)$~u',$title,$match)) {
        // Restore the full story title when a title formatter cut it mid-headline.
        $first=stripos($og,$match[1])===0 ? $match[1] : trim(preg_replace('/^\$[\w.]+\s+[^:]+:\s*/u','',$match[1]));
        if (strlen($first)>10 && strlen($og)>strlen($first) && stripos($og,$first)===0)
            $title=$og.' | '.$match[2];
    }
    $title=$hub[0] ?? ($title ?: ($og ?: ($fallback['title'] ?? '')));
    $desc=$hub[1] ?? ($meta['description'] ?? $meta['og:description'] ?? $meta['twitter:description'] ?? $fallback['description'] ?? '');
    if (preg_match('~^channel/[^/]+$~',$path) && strlen($desc)<70 && $title) {
        $name=$meta['author'] ?? preg_replace('/\s*·\s*Loop Channel.*$/u','',$title);
        $desc='Follow '.$name.' on Loop Channels for public videos and live stream updates on StockMarketLoop.'.($desc ? ' '.$desc : '');
    }
    if (!$desc && $title && !empty($fallback['article'])) {
        $desc='Read “'.$title.'” on StockMarketLoop.';
    }
    if (!$title || !$desc) return $head;
    $image=$meta['og:image'] ?? '';
    if (!sml_pdh_public_url($image)) $image=$meta['twitter:image'] ?? '';
    $brand='https://stockmarketloop.com/wp-content/uploads/2026/06/stock-market-loop-brand-board.png';
    if (!sml_pdh_public_url($image)) $image=$brand;
    $alt=$meta['og:image:alt'] ?? '';
    $badAlt=preg_match('/^([A-Z]{1,6}) stock news featured image\b/',$alt,$a) && preg_match('/\$([A-Z]{1,6})\b/',$title,$b) && $a[1]!==$b[1];
    if ($image===$brand || strpos($image,'Stock-MArket-Loop-2.png')!==false) $alt='StockMarketLoop';
    elseif (!$alt || $badAlt) $alt=($og ?: $title).' — StockMarketLoop share card';
    $twitterImage=$meta['twitter:image'] ?? '';
    if (!sml_pdh_public_url($twitterImage)) $twitterImage=$image;
    $twitterAlt=($twitterImage===$image || $badAlt) ? $alt : ($meta['twitter:image:alt'] ?? $title);
    $article=$letter || !empty($meta['article:published_time']) || !empty($fallback['article']);
    $type=$hub || !empty($fallback['archive']) || preg_match('~^(?:q|stocks|options)/~',$path) ? 'website' : ($meta['og:type'] ?? ($article?'article':'website'));
    $data=[
        'title'=>$title,'description'=>$desc,'canonical'=>$url,
        'og:title'=>$hub ? $title : ($og ?: $title),'og:description'=>$desc,'og:url'=>$url,
        'og:site_name'=>$meta['og:site_name'] ?? 'StockMarketLoop','og:type'=>$type,
        'og:image'=>$image,'og:image:alt'=>$alt,
        'twitter:card'=>$meta['twitter:card'] ?? 'summary_large_image',
        'twitter:title'=>$hub ? $title : ($meta['twitter:title'] ?? ($og ?: $title)),
        'twitter:description'=>$desc,'twitter:image'=>$twitterImage,'twitter:image:alt'=>$twitterAlt,
    ];
    if ($article && !$hub) {
        // Use the published byline, never a login name or a guessed author.
        foreach ($tags[0] as [$tag]) {
            if (stripos($tag,'<script')!==0 || stripos($tag,'application/ld+json')===false) continue;
            $json=json_decode(substr($tag,strpos($tag,'>')+1,-9),true);
            if (!is_array($json)) continue;
            foreach (($json['@graph'] ?? [$json]) as $node) {
                if (!is_array($node) || !array_intersect(['NewsArticle','Article','AnalysisNewsArticle','BlogPosting'],(array)($node['@type'] ?? ''))) continue;
                if (!empty($node['author']['name']) && is_string($node['author']['name'])) $fallback['author']=sml_pdh_text($node['author']['name']);
                foreach (['datePublished'=>'article:published_time','dateModified'=>'article:modified_time'] as $field=>$label) {
                    if (isset($node[$field]) && is_string($node[$field]) && preg_match('/^\d{4}-\d\d-\d\dT/', $node[$field])) $fallback[$label]=$node[$field];
                }
            }
        }
        foreach (['author','article:published_time','article:modified_time'] as $key) {
            $v=$meta[$key] ?? $fallback[$key] ?? '';
            if ($v) $data[$key]=$v;
        }
    }
    $out='';$offset=0;
    foreach ($parts as [$pos,$len,$key]) {
        if (!isset($data[$key])) continue;
        $out.=substr($head,$offset,$pos-$offset);
        $offset=$pos+$len;
    }
    $out.=substr($head,$offset);
    $markup='';
    foreach ($data as $key=>$v) {
        $value=esc_attr($v);
        if ($key==='title') $markup.='<title>'.esc_html($v).'</title>';
        elseif ($key==='canonical') $markup.='<link rel="canonical" href="'.esc_url($v).'">';
        else $markup.='<meta '.(preg_match('/^(og|article):/',$key)?'property':'name').'="'.$key.'" content="'.$value.'">';
    }
    if (!preg_match('~"@type"\s*:\s*(?:\[\s*)?"(?:WebPage|CollectionPage|ProfilePage|QAPage|[^"]*Article|VideoObject)"~i',$head)) {
        $kind=$hub ? ($hub[2] ?? 'CollectionPage') : (!empty($fallback['archive']) ? 'CollectionPage' : 'WebPage');
        $schema=['@context'=>'https://schema.org','@type'=>$kind,'@id'=>$url.'#public-page','url'=>$url,'name'=>$title,'description'=>$desc];
        if ($article && !$hub && !empty($fallback['article'])) {
            $schema['@type']='Article';
            $schema['headline']=$fallback['title'] ?: $title;
            $schema['mainEntityOfPage']=$url;
            if ($image!==$brand) $schema['image']=$image;
            if (!empty($data['author'])) $schema['author']=['@type'=>'Person','name'=>$data['author']];
            if (!empty($data['article:published_time'])) $schema['datePublished']=$data['article:published_time'];
            if (!empty($data['article:modified_time'])) $schema['dateModified']=$data['article:modified_time'];
        }
        $markup.='<script type="application/ld+json">'.wp_json_encode($schema,JSON_HEX_TAG).'</script>';
    }
    // Keep charset first and image attributes grouped before any dimensions.
    $at=stripos($out,'<meta');
    if ($at===false) $at=strpos($out,'>')+1;
    elseif (preg_match('~^<meta\b[^>]*charset[^>]*>~i',substr($out,$at,300),$m)) $at+=strlen($m[0]);
    return substr_replace($out,$markup,$at,0);
}

function sml_pdh_render($html,$path,$url,$fallback=[]) {
    $end=stripos($html,'</head>');
    if ($end===false || $end>1500000 || !preg_match('~<head(?:\s[^>]*)?>~i',substr($html,0,8192),$m,PREG_OFFSET_CAPTURE)) return $html;
    $start=$m[0][1];
    if ($start>=$end) return $html;
    $head=substr($html,$start,$end-$start);
    $new=sml_pdh_head($head,$path,$url,$fallback);
    return $new===$head ? $html : substr_replace($html,$new,$start,$end-$start);
}

add_action('muplugins_loaded',static function(){
    if (PHP_SAPI==='cli' || is_admin() || ($_SERVER['REQUEST_METHOD'] ?? '')!=='GET' || wp_doing_ajax() || wp_doing_cron()) return;
    $path=trim((string)parse_url($_SERVER['REQUEST_URI'] ?? '',PHP_URL_PATH),'/');
    if (array_diff(array_keys($_GET),['utm_source','utm_medium','utm_campaign','utm_term','utm_content','fbclid','gclid','msclkid'])) return;
    if (preg_match('~^(?:wp-|admin|login|sign-|account|dashboard|creator-studio|go/|api/|feed/)|\.(?:php|xml|json|png|jpg|js|css|mp4|m3u8)$~i',$path)) return;
    $custom=isset(sml_pdh_hubs()[$path]) || preg_match('~^(?:n/[^/]+(?:/[^/]+)?|q/[^/]+|news/retail-trader-spotlight|channel/[^/]+|stocks/[^/]+|options/[^/]+|watch/[^/]+(?:/[^/]+)?|live/[^/]+/[^/]+)$~',$path);
    if (!$custom && !preg_match('~^(?:[a-z0-9._%-]+/){0,3}[a-z0-9._%-]+$~iD',$path)) return;
    $fallback=[];
    // Capture WordPress data while the query is available. Never inspect gated body text.
    add_action('wp',static function() use (&$fallback,$custom) {
        if ($custom || is_preview() || is_feed() || is_paged()) return;
        if (is_category() || is_tag()) {
            $term=get_queried_object();
            if (!($term instanceof WP_Term) || !$term->count) return;
            $link=get_term_link($term);
            if (is_wp_error($link)) return;
            $fallback=['url'=>$link,'title'=>$term->name.' | StockMarketLoop',
                'description'=>sml_pdh_text(wp_strip_all_tags($term->description)) ?: 'Browse StockMarketLoop articles filed under '.$term->name.'.',
                'archive'=>true];
            return;
        }
        if (!is_singular(['post','page'])) return;
        $post=get_queried_object();
        if (!($post instanceof WP_Post) || $post->post_status!=='publish' || $post->post_password!=='' || get_post_meta($post->ID,'_sml_legacy_review_hold',true)) return;
        $fallback=['url'=>get_permalink($post),'title'=>sml_pdh_text(wp_strip_all_tags($post->post_title)),
            'description'=>sml_pdh_text(wp_strip_all_tags(strip_shortcodes($post->post_excerpt))),
            'article'=>$post->post_type==='post'];
        if ($fallback['article']) {
            $fallback['article:published_time']=get_post_time('c',true,$post);
            $fallback['article:modified_time']=get_post_modified_time('c',true,$post);
        }
    },1);
    $url=home_url('/'.($path!==''?$path.'/':''));
    $start=static function() use ($path,$url,$custom,&$fallback) {
        if (!$custom && empty($fallback['url'])) return;
        ob_start(static function($html) use ($path,$url,$custom,&$fallback){
            if (http_response_code()!==200 || (defined('REST_REQUEST') && REST_REQUEST)) return $html;
            foreach (headers_list() as $h) {
                if (stripos($h,'X-Robots-Tag:')===0 && sml_pdh_blocked($h)) return $html;
                if (stripos($h,'Content-Type:')===0 && stripos($h,'text/html')===false) return $html;
            }
            try {
                return sml_pdh_render($html,$path,$custom?$url:$fallback['url'],$fallback);
            } catch (Throwable $error) {
                error_log('SML public metadata bypassed: '.get_class($error));
                return $html;
            }
        });
    };
    if ($custom) $start();
    else add_action('wp',$start,2);
},-9999);
