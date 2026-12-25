<?php
$post_id = 22513;
$is_post = true;
$post_title = 'First $AUID, $CODX, $MOBX and SPY 0DTE. Then $XHG Hit $9.75 After the Halts';
$hooks = array();
function add_filter( $name, $callback, $priority, $args = 1 ) { global $hooks; $hooks[$name] = array($callback, $priority, $args); }
function is_singular( $type ) { global $is_post; return $type === 'post' && $is_post; }
function get_queried_object_id() { global $post_id; return $post_id; }
function get_the_title( $id ) { global $post_title; return $post_title; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function same( $actual, $expected, $message ) { if ( $actual !== $expected ) { fwrite(STDERR, "FAIL $message\n"); exit(1); } }
require __DIR__ . '/../mu-plugins/sml-xhg-seo-fix.php';
same( $hooks['pre_get_document_title'][1], PHP_INT_MAX, 'priority after Rank Math' );
same( $hooks['render_block_core/post-title'][2], 3, 'block context argument' );
$title = 'XHG Stock Alert: $9.75 High, Nasdaq Halts And $8.10 Stop - Stock Market Loop';
same( sml_xhg_document_title($title), 'XHG Stock Alert: $9.75 High, Nasdaq Halts And $8.10 Stop', 'shorten only suffix' );
$post_id = 2;
same( sml_xhg_document_title($title), $title, 'other post unchanged' );
$post_id = 22513;
same( sml_xhg_document_title('No matching suffix'), 'No matching suffix', 'unrecognized title unchanged' );
$heading = '<h1 style="margin-bottom:var(--wp--custom--spacing--medium, 6rem)" class="alignwide wp-block-post-title">' . $post_title . '</h1>';
$different = '<h1 class="wp-block-post-title">Other title</h1>';
$block = (object) array('context' => array('postId' => 22513));
$wrong = (object) array('context' => array('postId' => 2));
same( sml_xhg_suppress_hidden_template_title($heading, array(), $wrong), $heading, 'other post context' );
same( sml_xhg_suppress_hidden_template_title($different, array(), $block), $different, 'unrecognized markup' );
$post_id = 2;
same( sml_xhg_suppress_hidden_template_title($heading, array(), $block), $heading, 'other queried post' );
$post_id = 22513;
same( sml_xhg_suppress_hidden_template_title($heading, array(), $block), '', 'remove hidden duplicate' );
same( sml_xhg_suppress_hidden_template_title($heading, array(), $block), $heading, 'only first match' );
echo "XHG SEO candidate tests passed\n";
