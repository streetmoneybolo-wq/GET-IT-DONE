<?php
/** Plugin Name: Loop Channels public discovery */
defined('ABSPATH') || exit;

function sml_vd_text($value) {
    return trim(preg_replace('/[\s\p{Z}\x{200B}\x{FEFF}]+/u', ' ', wp_strip_all_tags((string)$value)) ?? '');
}
function sml_vd_check($response, $handler, $req) {
    if (is_wp_error($response) || $req->get_method() !== 'POST' || !is_user_logged_in()) return $response;
    $route = strtolower(rtrim($req->get_route(), '/'));
    $uploads = $route === '/sml-video-upload-studio/v1/publish';
    $now = in_array($route, ['/sml-group-live/v1/start','/sml/v1/group/live-room/start'], true);
    if (!$uploads && !$now && $route !== '/sml-scheduled-live/v1/creator') return $response;
    // Ordinary group calls are separate from the creator's public Watch Page.
    if ($now && !$req->has_param('visibility') && $req->get_param('group_id')) return $response;
    $vis = sanitize_key((string)$req->get_param('visibility'));
    if (in_array($vis, $uploads ? ['unlisted','private','members','premium'] : ['unlisted','followers','subscribers','premium','group'], true)) return $response;
    $title = sml_vd_text($req->get_param('title'));
    $desc = sml_vd_text($req->get_param('description'));
    $cover = (string)$req->get_param('thumbnail_url');
    if (preg_match_all('/./u',$title) < 30 || preg_match_all('/./u',$desc) < 150 || !strcasecmp($title,$desc))
        return new WP_Error('loop_public_details','Public videos need a title of at least 30 characters and a distinct description of at least 150 characters. Explain the topic and what viewers will learn.', ['status'=>400]);
    if (!filter_var($cover, FILTER_VALIDATE_URL) || wp_parse_url($cover, PHP_URL_USER) || strtolower(wp_parse_url($cover, PHP_URL_SCHEME)) !== 'https')
        return new WP_Error('loop_public_cover','Upload a public HTTPS cover image.', ['status'=>400]);
    return $response;
}
add_filter('rest_request_before_callbacks','sml_vd_check',10,3);

function sml_vd_title($p) {
    $title = sml_vd_text($p['title'] ?? '');
    $custom = sml_vd_text($p['seo_title'] ?? '');
    if ($custom !== '' && $custom !== $title) return $custom;
    $ticker = strtoupper(ltrim((string)($p['ticker'] ?? ''),'$'));
    if (preg_match('/^[A-Z][A-Z0-9.-]{0,9}$/D',$ticker) && !preg_match('/\b'.preg_quote($ticker,'/').'\b/i',$title)
        && preg_match_all('/./u',$title) + strlen($ticker) + 4 <= 100) return '$'.$ticker.' — '.$title;
    return $title;
}
function sml_vd_summary($p, $limit = 160) {
    $text = sml_vd_text($p['description'] ?? '');
    if (!$text) {
        $who = sml_vd_text($p['creator']['name'] ?? $p['display_name'] ?? '');
        $text = sml_vd_text($p['title'] ?? '') . ($who ? ' with '.$who : '') . ' on StockMarketLoop.';
    }
    return wp_html_excerpt($text, $limit, '…');
}
function sml_vd_enrich($schema,$p,$url) {
    $schema['url'] = $schema['mainEntityOfPage'] = $url;
    $schema['@id'] = $url.'#video';
    if (empty($schema['description']) || empty($p['description'])) $schema['description'] = sml_vd_summary($p,600);
    $topics = [];
    foreach (array_merge([$p['ticker'] ?? ''],(array)($p['tickers'] ?? []),(array)($p['tags'] ?? [])) as $tag) {
        if (!is_string($tag)) continue;
        $tag = sml_vd_text($tag);
        if ($tag !== '') $topics[strtolower($tag)] = $tag;
    }
    if ($topics && empty($schema['keywords'])) $schema['keywords'] = array_slice(array_values($topics),0,10);
    foreach (['contentUrl','embedUrl'] as $field) {
        if (empty($schema[$field]) || $schema[$field] === $url) unset($schema[$field]);
    }
    return $schema;
}
function sml_vd_eligible($p) {
    if (!is_array($p) || ($p['visibility'] ?? '') !== 'public' || empty($p['id']) || empty($p['title']) ||
        strpos($p['watch_url'] ?? '',home_url('/live/')) !== 0 || strpos($p['watch_url'],(string)$p['id']) === false) return false;
    switch ($p['status'] ?? '') {
        case 'scheduled': return strtotime($p['scheduled_at'] ?? '') >= time();
        case 'live': return true;
        case 'ended': return ($p['recording_status'] ?? '') === 'ready' && preg_match('~^https://[^?#\s]+$~iD',$p['recording_url'] ?? '') && !wp_parse_url($p['recording_url'],PHP_URL_USER);
    }
    return false;
}
function sml_vd_schema($p) {
    if (!sml_vd_eligible($p) || empty($p['thumbnail_url']) || !($created = strtotime($p['created_at'] ?? '')) || $created > time()) return [];
    $s = ['@context'=>'https://schema.org','@type'=>'VideoObject','name'=>sml_vd_title($p),
          'thumbnailUrl'=>[esc_url_raw($p['thumbnail_url'])],'uploadDate'=>gmdate('c',$created)];
    if (!empty($p['creator']['name'])) $s['author'] = array_filter(['@type'=>'Person','name'=>sml_vd_text($p['creator']['name']),'url'=>esc_url_raw($p['creator']['url'] ?? '')]);
    if ($p['status'] === 'ended') {
        if (preg_match('~\.(mp4|mov|webm|m3u8)$~iD',$p['recording_url'])) $s['contentUrl'] = esc_url_raw($p['recording_url']);
    } elseif ($start = strtotime($p['started_at'] ?? $p['scheduled_at'] ?? '')) {
        $s['publication'] = ['@type'=>'BroadcastEvent','isLiveBroadcast'=>true,'startDate'=>gmdate('c',$start)];
    }
    return sml_vd_enrich($s,$p,$p['watch_url']);
}

function sml_vd_head($head, $p) {
    $url = $p['watch_url'];
    $title = sml_vd_title($p);
    $desc = sml_vd_summary($p);
    $thumb = esc_url_raw($p['thumbnail_url'] ?? '');
    $meta = ['description'=>$desc,'og:url'=>$url,'og:type'=>'video.other','og:title'=>$title,
             'og:description'=>$desc,'twitter:card'=>$thumb ? 'summary_large_image':'summary',
             'twitter:title'=>$title,'twitter:description'=>$desc];
    if ($thumb) $meta += ['og:image'=>$thumb,'og:image:alt'=>$title,'twitter:image'=>$thumb,'twitter:image:alt'=>$title];
    $head = preg_replace('~<link\b(?=[^>]*\brel=["\']canonical["\'])[^>]*>|<title\b[^>]*>.*?</title>~is','',$head);
    $tags = '<title>'.esc_html($title.' | StockMarketLoop').'</title><link rel="canonical" href="'.esc_url($url).'">';
    foreach ($meta as $key=>$value) {
        $head = preg_replace('~<meta\b(?=[^>]*\b(?:name|property)=["\']'.preg_quote($key,'~').'["\'])[^>]*>~i','',$head);
        $tags .= '<meta '.(strpos($key,'og:')===0 ? 'property':'name').'="'.$key.'" content="'.esc_attr($value).'">';
    }
    $schema = sml_vd_schema($p);
    if ($schema && !preg_match('~"@type"\s*:\s*"VideoObject"~i',$head))
        $tags .= '<script type="application/ld+json">'.wp_json_encode($schema,JSON_HEX_TAG).'</script>';
    return substr($head,0,-7).$tags.'</head>';
}
