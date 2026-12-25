<?php
define('ABSPATH', __DIR__);
$actions = array(); $updates = array(); $nonce_ok = false; $stored = array();
$can_manage = true; $current_id = 1; $host_data = null; $mapped_owner = false;
class Atomic_Persistent_Data {}
class WP_User { public function __construct(public $ID) {} }
function current_user_can($cap) { return $cap === 'manage_options' && $GLOBALS['can_manage']; }
function get_current_user_id() { return $GLOBALS['current_id']; }
function wpcomsh_get_atomic_persistent_data() { if ($GLOBALS['host_data'] === 'throw') { throw new RuntimeException('unavailable'); } return $GLOBALS['host_data']; }
function is_email($email) { return is_string($email) && filter_var($email, FILTER_VALIDATE_EMAIL) !== false; }
function get_user_by($field, $email) { return $field === 'email' ? $GLOBALS['mapped_owner'] : false; }
function add_action($name, $callback, ...$args) { $GLOBALS['actions'][$name] = $callback; }
function add_filter(...$args) {}
function sml_lit_is_site_owner_viewer() { return $GLOBALS['owner']; }
function wp_die($message, $title = '', $options = array()) { throw new RuntimeException($message); }
function check_admin_referer($action) { if (!$GLOBALS['nonce_ok']) { throw new RuntimeException('bad nonce'); } }
function sanitize_key($value) { return strtolower(preg_replace('/[^a-z0-9_\-]/', '', strtolower($value))); }
function wp_unslash($value) { return $value; }
function update_option($name, $value, $autoload = null) { $GLOBALS['updates'][$name] = $value; }
function get_option($name, $fallback = false) { return $GLOBALS['stored'][$name] ?? $fallback; }
function admin_url($path) { return 'https://example.test/wp-admin/' . $path; }
function home_url($path) { return 'https://example.test' . $path; }
function esc_url($url) { return htmlspecialchars($url, ENT_QUOTES); }
function wp_nonce_field($action) { echo '<input name="nonce">'; }
function checked($a, $b) { if ($a === $b) echo 'checked'; }
function submit_button($label) { echo '<button>' . $label . '</button>'; }
require __DIR__ . '/../mu-plugins/sml-applebot-policy.php';
function check($ok, $message) { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
$base = "User-agent: *\nAllow: /\nDisallow: /wp-admin/\nDisallow: /wp-login.php\nDisallow: /wp-json/\nDisallow: /go/\n\nSitemap: https://example.test/sitemap.xml\n";
check(sml_applebot_apply_policy($base, true, 'inherit') === $base, 'default is unchanged');
check(sml_applebot_apply_policy($base, false, 'block') === $base, 'nonpublic site unchanged');
$blocked = sml_applebot_apply_policy($base, true, 'block');
check(str_starts_with($blocked, $base), 'all existing wildcard and sitemap rules preserved byte-for-byte');
check(substr_count($blocked, 'User-agent: Applebot-Extended') === 1, 'single exact extended group');
check(str_contains($blocked, "User-agent: Applebot-Extended\nDisallow: /\n"), 'training opt out');
check(!preg_match('/^User-agent:\s*Applebot\s*$/im', $blocked), 'no search Applebot group is created');
check(sml_applebot_apply_policy($blocked, true, 'block') === $blocked, 'idempotent');
$external = $base . "\nUser-agent: APPLEBOT-EXTENDED # owner-defined\nAllow: /specific/\nDisallow: /private/\n";
check(sml_applebot_apply_policy($external, true, 'block') === $external, 'existing extended group unchanged');
$other = $base . "\nUser-agent: Applebot-Extended-Other\nDisallow: /other/\n";
check(str_contains(sml_applebot_apply_policy($other, true, 'block'), "User-agent: Applebot-Extended\nDisallow: /"), 'similar agent is not mistaken for exact group');
$owner = false; check(!sml_applebot_policy_is_owner(), 'other user denied');
$owner = true; check(sml_applebot_policy_is_owner(), 'owner accepted');
$can_manage = false; check(!sml_applebot_policy_is_owner(), 'designated owner without required capability denied'); $can_manage = true;
$owner = false; $current_id = 25; $host_data = (object) ['JETPACK_CONNECTION_OWNER_EMAIL'=>'owner@example.test']; $mapped_owner = new WP_User(25);
check(sml_applebot_policy_is_owner(), 'platform connection owner accepted');
$current_id = 26; check(!sml_applebot_policy_is_owner(), 'unrelated administrator denied');
$current_id = 25; $can_manage = false; check(!sml_applebot_policy_is_owner(), 'platform owner without required capability denied'); $can_manage = true;
$host_data = (object) []; check(!sml_applebot_policy_is_owner(), 'missing platform owner denied');
$host_data = (object) ['JETPACK_CONNECTION_OWNER_EMAIL'=>'not-an-email']; check(!sml_applebot_policy_is_owner(), 'invalid platform email denied');
$host_data = (object) ['JETPACK_CONNECTION_OWNER_EMAIL'=>'owner@example.test']; $mapped_owner = false; check(!sml_applebot_policy_is_owner(), 'unresolved platform owner denied');
$host_data = 'throw'; check(!sml_applebot_policy_is_owner(), 'platform data failure denied');
$host_data = null; $current_id = 1;
$modes = array('apple'=>'inherit','gptbot'=>'inherit','claudebot'=>'inherit');
check(sml_training_apply_policies($base, true, $modes) === $base, 'all defaults inherit unchanged');
foreach (array('gptbot'=>'GPTBot','claudebot'=>'ClaudeBot') as $key => $agent) {
    $only = $modes; $only[$key] = 'block';
    $output = sml_training_apply_policies($base, true, $only);
    check(str_starts_with($output, $base) && str_contains($output, "User-agent: $agent\nDisallow: /"), "$agent independent opt-out");
    check(sml_training_apply_policies($output, true, $only) === $output, "$agent idempotent");
    check(sml_training_apply_policies($base, false, $only) === $base, "$agent private site unchanged");
    $external = $base . "\nUser-agent: " . strtoupper($agent) . " # existing\nAllow: /foo/\nDisallow: /private/\n";
    check(sml_training_apply_policies($external, true, $only) === $external, "$agent existing exact group preserved");
    $similar = $base . "\nUser-agent: $agent-other\nDisallow: /else/\n";
    check(str_contains(sml_training_apply_policies($similar, true, $only), "User-agent: $agent\nDisallow: /"), "$agent similar group does not conflict");
}
$all = sml_training_apply_policies($base, true, array('apple'=>'block','gptbot'=>'block','claudebot'=>'block'));
foreach (array('Applebot-Extended','GPTBot','ClaudeBot') as $agent) { check(substr_count($all, "User-agent: $agent\n") === 1, "$agent appears exactly once"); }
foreach (array('Applebot','OAI-SearchBot','Claude-SearchBot') as $agent) { check(!preg_match('/^User-agent:[ \t]*' . preg_quote($agent,'/') . '[ \t]*$/im', $all), "$agent search policy not created"); }
$fields = array('mode'=>'sml_applebot_extended_mode','gptbot_mode'=>'sml_gptbot_training_mode','claudebot_mode'=>'sml_claudebot_training_mode');
check(sml_training_policy_values(array('mode'=>'block'), $fields) === array('sml_applebot_extended_mode'=>'block'), 'old Apple form leaves other options alone');
check(false === sml_training_policy_values(array('mode'=>'block','gptbot_mode'=>'block','claudebot_mode'=>'invalid'), $fields), 'invalid values prevent all updates');
check(false === sml_training_policy_values(array('mode'=>'block','gptbot_mode'=>array('block')), $fields), 'array input rejected');
check(false === sml_training_legacy_updates(array('sml_gptbot_training_mode'=>'block')), 'stale form cannot create new custom block');
$stored['sml_gptbot_training_mode'] = 'block';
check(sml_training_legacy_updates(array('sml_gptbot_training_mode'=>'block')) === array('sml_gptbot_training_mode'=>'block'), 'existing custom block preserved');
check(sml_training_legacy_updates(array('sml_gptbot_training_mode'=>'inherit')) === array('sml_gptbot_training_mode'=>'inherit'), 'existing custom block can be cleared');
check(false === sml_training_legacy_updates(array('sml_gptbot_training_mode'=>'inherit','sml_claudebot_training_mode'=>'block')), 'clearing cannot create a separate new block');
$owner = true; ob_start(); sml_applebot_policy_page(); $legacy_page = ob_get_clean();
check(str_contains($legacy_page,'Legacy restrictions are active') && str_contains($legacy_page,'name="gptbot_mode"') && !str_contains($legacy_page,'name="claudebot_mode"'), 'legacy page only offers active block removal');
$stored = array(); ob_start(); sml_applebot_policy_page(); $native_page = ob_get_clean();
check(str_contains($native_page,'page=jetpack-seo') && !str_contains($native_page,'<form'), 'inherited policy points to native controls without duplicate form');
$_POST = array('mode'=>'block', 'gptbot_mode'=>'block', 'claudebot_mode'=>'block');
$owner = false;
try { $actions['admin_post_sml_applebot_policy_save'](); check(false, 'non-owner rejected'); } catch (RuntimeException $e) { check($e->getMessage() === 'Not authorized.', 'non-owner denied before nonce'); }
check($updates === array(), 'non-owner caused no writes');
$owner = true; $nonce_ok = false;
try { $actions['admin_post_sml_applebot_policy_save'](); check(false, 'bad nonce rejected'); } catch (RuntimeException $e) { check($e->getMessage() === 'bad nonce', 'nonce checked'); }
check($updates === array(), 'bad nonce caused no writes');
echo "AI crawler policy tests passed.\n";
