<?php
/**
 * Plugin Name: SML Loop Kick Deleted Account Push Cleanup
 * Description: Reliably queues removal of browser-push subscriptions when a site account is deleted.
 * Version: 1.0.0
 */
if (!defined('ABSPATH')) { exit; }

function sml_lk_delete_push_key($id) { return 'sml_lk_deleted_push_' . (int) $id; }
function sml_lk_delete_push_schedule($id, $delay = 10) {
    $id = absint($id);
    if ($id && !wp_next_scheduled('sml_lk_delete_push_retry', array($id))) {
        return wp_schedule_single_event(time() + max(1, (int) $delay), 'sml_lk_delete_push_retry', array($id));
    }
    return true;
}
function sml_lk_delete_push_queue($id) {
    $id = absint($id);
    if (!$id) { return; }
    $key = sml_lk_delete_push_key($id);
    if (false === get_option($key, false)) { add_option($key, array('attempts' => 0), '', 'no'); }
    sml_lk_delete_push_schedule($id);
}
add_action('deleted_user', 'sml_lk_delete_push_queue', 10, 1);

function sml_lk_delete_push_run($id) {
    $id = absint($id);
    if (!$id) { return; }
    $key = sml_lk_delete_push_key($id);
    $pending = get_option($key, false);
    if (!is_array($pending)) { return; }
    // Never revoke a new account if an ID is restored while cleanup is pending.
    if (get_userdata($id)) { delete_option($key); return; }
    // The option lock is atomic even without a persistent object cache.
    $lock = $key . '_lock';
    if (!add_option($lock, time(), '', 'no')) {
        $held = (int) get_option($lock, 0);
        if ($held && time() - $held > 120) { delete_option($lock); }
        sml_lk_delete_push_schedule($id, 130);
        return;
    }
    $ok = false;
    try {
        try {
        $secret = function_exists('sml_lkd_push_secret') ? sml_lkd_push_secret() : '';
        if (strlen($secret) >= 32 && defined('SML_LKD_APP_URL')) {
            $path = '/api/push/revoke';
            $body = wp_json_encode(array('user_id' => 'wp-' . $id));
            $ts = (string) time();
            $sig = 'sha256=' . hash_hmac('sha256', $ts . '.' . $path . '.' . hash('sha256', $body), $secret);
            $response = wp_remote_post(SML_LKD_APP_URL . $path, array(
                'timeout' => 10, 'blocking' => true,
                'headers' => array('Content-Type' => 'application/json', 'x-sml-push-timestamp' => $ts, 'x-sml-push-signature' => $sig),
                'body' => $body,
            ));
            if (!is_wp_error($response) && 200 === (int) wp_remote_retrieve_response_code($response)) {
                $data = json_decode(wp_remote_retrieve_body($response), true);
                $ok = is_array($data) && true === ($data['ok'] ?? false);
            }
        }
        } catch (Throwable $error) { $ok = false; }
        if ($ok) {
            delete_option($key);
        } else {
            $pending['attempts'] = min(20, 1 + (int) ($pending['attempts'] ?? 0));
            update_option($key, $pending, false);
            $delay = min(21600, 30 * (2 ** min(10, $pending['attempts'] - 1)));
            sml_lk_delete_push_schedule($id, $delay);
        }
    } finally { delete_option($lock); }
}
add_action('sml_lk_delete_push_retry', 'sml_lk_delete_push_run', 10, 1);

// Recover a queued item if cron scheduling failed. Bounded and infrequent.
function sml_lk_delete_push_reconcile() {
    global $wpdb;
    $pattern = $wpdb->esc_like('sml_lk_deleted_push_') . '%';
    $names = $wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id LIMIT 100", $pattern));
    foreach ((array) $names as $name) {
        if (preg_match('/^sml_lk_deleted_push_([1-9][0-9]*)$/', $name, $m)) { sml_lk_delete_push_schedule((int) $m[1]); }
    }
}
add_action('sml_lk_delete_push_reconcile', 'sml_lk_delete_push_reconcile');
add_action('init', static function () {
    if (!wp_next_scheduled('sml_lk_delete_push_reconcile')) {
        wp_schedule_event(time() + 300, 'hourly', 'sml_lk_delete_push_reconcile');
    }
});

