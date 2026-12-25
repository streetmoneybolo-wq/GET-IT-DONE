<?php
/** Isolated regression checks; run with php tools/test-indexing-priority-eligibility.php. */
define('ABSPATH', __DIR__);
define('ARRAY_A', 'ARRAY_A');
function add_filter(...$args) {} function add_action(...$args) {}
function apply_filters($name, $value) { return $value; }
function wp_unslash($value) { return $value; } function wp_parse_url($value, $part) { return parse_url($value, $part); }
function is_admin() { return false; } function esc_url($value) { return $value; }
function home_url($path) { return 'https://example.test' . $path; }
function sanitize_title($v) { return strtolower($v); }
function sml_letters_table($name) { return 'letters'; }
function sml_letters_url($row) { return home_url('/n/' . $row['handle'] . '/' . $row['slug'] . '/'); }
function sml_lls_letter_by_slug($slug) { return $GLOBALS['wpdb']->row; }
function sml_lls_letter_url($row) { return sml_letters_url($row); }
function sml_lls_get($id) { return ['seo' => ['noindex' => $GLOBALS['letter_noindex'] ?? false]]; }
function sml_lls_is_indexable($row, $data) { return empty($data['seo']['noindex']); }
function sml_spotlight_query_args() { return []; }
class WP_Query { function __construct($args) {} function have_posts() { return $GLOBALS['archive_has_posts']; } }
function url_to_postid($url) { return str_contains($url, '/post/') ? 12 : 0; }
function get_post($id) { return $GLOBALS['post']; }
function is_post_publicly_viewable($post) { return $GLOBALS['post_viewable']; }
function get_post_meta($id, $key, $single) { return $GLOBALS['meta'][$key] ?? ''; }
class TestDb { public $row; function prepare($query, $value) { return $query; } function get_row($query, $format) { return $this->row; } }
$wpdb = new TestDb();
$paywall_candidate = false; // Test the deployed source; the alternate candidate is intentionally excluded.
require __DIR__ . '/../mu-plugins/sml-indexing-recovery.php';
function check($condition, $message) { if (!$condition) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
$post = (object) ['post_status' => 'publish', 'post_password' => '']; $post_viewable = true; $meta = [];
check(sml_ir_priority_eligible('/post/'), 'public post');
$post->post_status = 'private'; check(!sml_ir_priority_eligible('/post/'), 'private post'); $post->post_status = 'publish';
$post->post_password = 'secret'; check(!sml_ir_priority_eligible('/post/'), 'password-protected post'); $post->post_password = '';
$post_viewable = false; check(!sml_ir_priority_eligible('/post/'), 'nonpublic type'); $post_viewable = true;
$meta['rank_math_robots'] = ['noindex']; check(!sml_ir_priority_eligible('/post/'), 'Rank Math noindex'); $meta = [];
$meta['_yoast_wpseo_meta-robots-noindex'] = '1'; check(!sml_ir_priority_eligible('/post/'), 'Yoast noindex'); $meta = [];
check(!sml_ir_priority_eligible('/missing/'), 'missing post');
$wpdb->row = ['id' => 1, 'status' => 'published', 'visibility' => 'public', 'has_paywall' => 0, 'slug' => 'story', 'handle' => 'author'];
check(sml_ir_priority_eligible('/n/author/story/'), 'published public canonical letter');
if ($paywall_candidate) { $wpdb->row['has_paywall'] = 1; check(!sml_ir_priority_eligible('/n/author/story/'), 'public letter with paywall'); $wpdb->row['has_paywall'] = 0; }
$letter_noindex = true; check(!sml_ir_priority_eligible('/n/author/story/'), 'letter noindex'); $letter_noindex = false;
$wpdb->row['status'] = 'draft'; check(!sml_ir_priority_eligible('/n/author/story/'), 'draft letter'); $wpdb->row['status'] = 'published';
$wpdb->row['visibility'] = 'members'; check(!sml_ir_priority_eligible('/n/author/story/'), 'gated letter'); $wpdb->row['visibility'] = 'public';
check(!sml_ir_priority_eligible('/n/other/story/'), 'noncanonical letter');
$wpdb->row = null; check(!sml_ir_priority_eligible('/n/author/story/'), 'deleted letter');
$archive_has_posts = true; check(sml_ir_priority_eligible('/news/retail-trader-spotlight/'), 'nonempty Spotlight archive');
$archive_has_posts = false; check(!sml_ir_priority_eligible('/news/retail-trader-spotlight/'), 'empty Spotlight archive');
$wpdb->row = ['id' => 1, 'status' => 'published', 'visibility' => 'public', 'has_paywall' => 0, 'slug' => 'worx-short-interest-december-2026', 'handle' => 'grandmasterobi'];
$_SERVER['REQUEST_URI'] = '/n/grandmasterobi/worx-short-interest-december-2026/';
$head = '<html><head><meta name="robots" content="noindex,nofollow"><meta name="googlebot" content="noindex"></head><body></body></html>';
$rewritten = sml_ir_rewrite_head($head);
check(str_contains($rewritten, 'content="noindex,nofollow"'), 'preserves generic noindex');
check(str_contains($rewritten, 'name="googlebot" content="noindex"'), 'preserves crawler-specific noindex');
$wpdb->row['status'] = 'draft'; check(sml_ir_rewrite_head($head) === $head, 'draft head untouched');
echo "Priority eligibility tests passed.\n";
