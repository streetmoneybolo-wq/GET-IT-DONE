<?php
/**
 * Plugin Name: SML Letter Paywall Safety
 * Description: Temporarily prevents public letters from being published with a paywall marker before verified paid entitlement exists.
 */
defined('ABSPATH') || exit;

/** Fail closed at the normal publish and scheduled-publish preflight. */
function sml_paywall_guard_preflight($issues, $row, $blocks) {
    if (!is_array($issues)) { $issues = array(); }
    if (($row['visibility'] ?? 'public') === 'public' && function_exists('sml_letters_has_block') && sml_letters_has_block($blocks, 'paywall_marker')) {
        $issues[] = 'A public letter cannot use a paywall marker until paid access is verified. Remove the marker or choose a restricted visibility; restricted access does not establish a paid subscription.';
    }
    return $issues;
}
add_filter('sml_letters_preflight_issues', 'sml_paywall_guard_preflight', 10, 3);

/** Check the authorized writer save route before a live record is mutated. */
function sml_paywall_guard_live_save($response, $request, $route, $handler) {
    if ($response !== null || !is_object($request) || $request->get_method() !== 'POST' || !preg_match('#^/sml-letters/v1/letters/(\d+)$#', $request->get_route(), $match)) { return $response; }
    if (!function_exists('sml_letters_table') || !function_exists('sml_letters_blocks') || !function_exists('sml_letters_sanitize_blocks') || !function_exists('sml_letters_has_block')) { return $response; }
    global $wpdb;
    $row = $wpdb->get_row($wpdb->prepare('SELECT * FROM ' . sml_letters_table('posts') . ' WHERE id = %d', (int) $match[1]), ARRAY_A);
    $user = get_current_user_id();
    if (!is_array($row) || !$user || ((int) $row['author_id'] !== $user && !user_can($user, 'manage_options'))) { return $response; }
    if (($row['status'] ?? '') !== 'published') { return $response; }
    $incoming_visibility = $request->get_param('visibility');
    $incoming_blocks = $request->get_param('blocks');
    if ($incoming_visibility === null && $incoming_blocks === null) { return $response; }
    $visibility = $row['visibility'] ?? 'public';
    if ($incoming_visibility !== null) {
        $v = sanitize_key((string) $incoming_visibility);
        $v = $v === 'paid' ? 'subscribers' : $v;
        $visibility = in_array($v, array('public', 'members', 'subscribers', 'tiered', 'group'), true) ? $v : 'public';
    }
    $blocks = $incoming_blocks === null ? sml_letters_blocks($row) : sml_letters_sanitize_blocks((array) $incoming_blocks);
    if ($visibility === 'public' && sml_letters_has_block($blocks, 'paywall_marker')) {
        return new WP_Error('sml_paywall_guard', 'A public letter cannot use a paywall marker until paid access is verified. Remove the marker or choose a restricted visibility; restricted access does not establish a paid subscription.', array('status' => 409));
    }
    return $response;
}
// WordPress applies this filter only after the route permission callback succeeds.
add_filter('rest_dispatch_request', 'sml_paywall_guard_live_save', PHP_INT_MAX, 4);
