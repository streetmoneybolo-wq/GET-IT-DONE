<?php
/**
 * Targeted XHG SEO correction for the article template.
 */

function sml_xhg_is_article() {
	return is_singular( 'post' ) && 22513 === (int) get_queried_object_id();
}

function sml_xhg_document_title( $title ) {
	if ( ! sml_xhg_is_article() || ! is_string( $title ) ) {
		return $title;
	}
	// Preserve the existing SEO title and remove only the known branding suffix.
	$suffix = ' - Stock Market Loop';
	if ( substr( $title, -strlen( $suffix ) ) === $suffix ) {
		return substr( $title, 0, -strlen( $suffix ) );
	}
	return $title;
}
add_filter( 'pre_get_document_title', 'sml_xhg_document_title', PHP_INT_MAX );

function sml_xhg_suppress_hidden_template_title( $content, $parsed_block, $block ) {
	static $removed = false;
	if ( $removed || ! sml_xhg_is_article() || ! is_string( $content ) || ! is_object( $block ) ) {
		return $content;
	}
	if ( ! isset( $block->context['postId'] ) || 22513 !== (int) $block->context['postId'] ) {
		return $content;
	}
	// Match the currently hidden Twenty Twenty-Two template heading exactly enough
	// to fail closed if the layout changes. The visible article H1 is HTML content.
	if ( false === strpos( $content, 'margin-bottom:var(--wp--custom--spacing--medium, 6rem)' ) ||
		 ! preg_match( '/^\s*<h1\b[^>]*class="[^"]*\balignwide\b[^"]*\bwp-block-post-title\b[^"]*"[^>]*>/i', $content ) ) {
		return $content;
	}
	$rendered_title = html_entity_decode( trim( wp_strip_all_tags( $content ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$actual_title   = html_entity_decode( trim( wp_strip_all_tags( get_the_title( 22513 ) ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	if ( '' === $actual_title || $rendered_title !== $actual_title ) {
		return $content;
	}
	$removed = true;
	return '';
}
add_filter( 'render_block_core/post-title', 'sml_xhg_suppress_hidden_template_title', 99, 3 );
