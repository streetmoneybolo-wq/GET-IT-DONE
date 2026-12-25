<?php
/**
 * Plugin Name: SML TSLA Related Research
 * Description: Links a historical TSLA analyst report to the independent scenario model.
 */
defined('ABSPATH') || exit;
function sml_tsla_related_research($html) {
    if (!is_string($html) || is_admin() || is_feed() || is_preview() || (defined('REST_REQUEST') && REST_REQUEST) || !is_singular('post') || !is_main_query() || !in_the_loop() || get_queried_object_id() !== 11828 || str_contains($html, 'data-sml-tsla-related')) return $html;
    $source = get_post(11828);
    $target = get_post(19516);
    if (!$source || $source->post_status !== 'publish' || $source->post_password || !$target || $target->post_type !== 'page' || $target->post_status !== 'publish' || $target->post_password) return $html;
    $url = get_permalink($target);
    if ($url !== home_url('/research/tesla-stock-forecast-2030/')) return $html;
    $robots = get_post_meta(19516, 'rank_math_robots', true);
    if (is_string($robots) && str_contains(strtolower($robots), 'noindex')) return $html;
    if (is_array($robots) && in_array('noindex', array_map('strtolower', array_filter($robots, 'is_string')), true)) return $html;
    if (str_contains($html, $url)) return $html;
    return $html . '<nav data-sml-tsla-related aria-label="Related TSLA research"><p>Related research: <a href="' . esc_url($url) . '">Tesla 2030 bear, base and bull scenarios</a>. This long-term model is separate from the historical analyst target above.</p></nav>';
}
add_filter('the_content', 'sml_tsla_related_research', 102);
