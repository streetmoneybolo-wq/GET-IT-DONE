<?php
/**
 * Plugin Name: SML AI Crawler Policy
 * Description: Owner-controlled model-training crawler opt-outs without changing search crawler rules.
 * Version: 1.1.0
 */
defined( 'ABSPATH' ) || exit;

/** Preserve an existing externally managed Applebot-Extended group verbatim. */
function sml_applebot_has_external_extended_group( $robots ) {
	return sml_training_has_group( $robots, 'Applebot-Extended' );
}

/** Match complete user-agent names only, including case and trailing comments. */
function sml_training_has_group( $robots, $agent ) {
	return 1 === preg_match( '/^[ \t]*user-agent[ \t]*:[ \t]*' . preg_quote( $agent, '/' ) . '[ \t]*(?:\#.*)?\r?$/im', (string) $robots );
}

/** Append only expressly selected rules; respect externally managed groups. */
function sml_training_apply_policies( $robots, $public, $modes ) {
	if ( ! $public || ! is_string( $robots ) || ! is_array( $modes ) ) { return $robots; }
	foreach ( array( 'apple' => 'Applebot-Extended', 'gptbot' => 'GPTBot', 'claudebot' => 'ClaudeBot' ) as $key => $agent ) {
		if ( 'block' !== ( $modes[ $key ] ?? 'inherit' ) || sml_training_has_group( $robots, $agent ) ) { continue; }
		$robots .= "\n\n# Owner-selected model-training crawler policy.\nUser-agent: " . $agent . "\nDisallow: /\n";
	}
	return $robots;
}

/** Inherit by default; never add an Applebot search group or an allow-all rule. */
function sml_applebot_apply_policy( $robots, $public, $mode ) {
	return sml_training_apply_policies( $robots, $public, array( 'apple' => $mode ) );
}

// The site has other very-late robots filters. Register at wp_loaded's final
// priority to run after those filters, without replacing their output.
add_action( 'wp_loaded', function () {
	add_filter( 'robots_txt', function ( $robots, $public ) {
		return sml_training_apply_policies( $robots, $public, array(
			'apple' => get_option( 'sml_applebot_extended_mode', 'inherit' ),
			'gptbot' => get_option( 'sml_gptbot_training_mode', 'inherit' ),
			'claudebot' => get_option( 'sml_claudebot_training_mode', 'inherit' ),
		) );
	}, PHP_INT_MAX, 2 );
}, PHP_INT_MAX );

/** Permit the designated SML owner or WordPress.com's authoritative connection owner. */
function sml_applebot_policy_is_owner() {
	if ( ! current_user_can( 'manage_options' ) || ! get_current_user_id() ) { return false; }
	if ( function_exists( 'sml_lit_is_site_owner_viewer' ) && sml_lit_is_site_owner_viewer() ) { return true; }
	if ( ! class_exists( 'Atomic_Persistent_Data' ) || ! function_exists( 'wpcomsh_get_atomic_persistent_data' ) || ! function_exists( 'get_user_by' ) || ! function_exists( 'is_email' ) ) { return false; }
	try {
		$data = wpcomsh_get_atomic_persistent_data();
		$email = is_object( $data ) ? ( $data->JETPACK_CONNECTION_OWNER_EMAIL ?? '' ) : '';
		if ( ! is_string( $email ) || ! is_email( $email ) ) { return false; }
		$owner = get_user_by( 'email', $email );
		return $owner instanceof WP_User && (int) $owner->ID === (int) get_current_user_id();
	} catch ( Throwable $e ) { return false; }
}

add_action( 'admin_menu', function () {
	if ( sml_applebot_policy_is_owner() ) {
		add_options_page( 'AI crawler policy', 'AI crawler policy', 'manage_options', 'sml-applebot-policy', 'sml_applebot_policy_page' );
	}
} );

add_action( 'admin_post_sml_applebot_policy_save', function () {
	if ( ! sml_applebot_policy_is_owner() ) { wp_die( 'Not authorized.', '', array( 'response' => 403 ) ); }
	check_admin_referer( 'sml_applebot_policy_save' );
	$fields = array( 'mode' => 'sml_applebot_extended_mode', 'gptbot_mode' => 'sml_gptbot_training_mode', 'claudebot_mode' => 'sml_claudebot_training_mode' );
	$updates = sml_training_policy_values( $_POST, $fields );
	if ( false === $updates ) { wp_die( 'Invalid policy.', '', array( 'response' => 400 ) ); }
	$updates = sml_training_legacy_updates( $updates );
	if ( false === $updates ) { wp_die( 'Manage new crawler settings in Jetpack SEO.', '', array( 'response' => 409 ) ); }
	foreach ( $updates as $option => $mode ) { if ( get_option( $option, 'inherit' ) !== $mode ) { update_option( $option, $mode, false ); } }
	wp_safe_redirect( admin_url( 'options-general.php?page=sml-applebot-policy&saved=1' ) );
	exit;
} );

/** Validate the complete submission before writing any option. */
function sml_training_policy_values( $input, $fields ) {
	if ( ! isset( $input['mode'] ) ) { return false; }
	$updates = array();
	foreach ( $fields as $field => $option ) {
		if ( ! isset( $input[ $field ] ) ) { continue; } // Older Apple-only forms must not change the new choices.
		if ( ! is_string( $input[ $field ] ) ) { return false; }
		$mode = sanitize_key( wp_unslash( $input[ $field ] ) );
		if ( ! in_array( $mode, array( 'inherit', 'block' ), true ) ) { return false; }
		$updates[ $option ] = $mode;
	}
	return $updates;
}

/** Existing custom blocks may be retained or cleared, but no new blocks may be created here. */
function sml_training_legacy_updates( $updates ) {
	if ( ! is_array( $updates ) ) { return false; }
	foreach ( $updates as $option => $mode ) {
		if ( 'block' === $mode && 'block' !== get_option( $option, 'inherit' ) ) { return false; }
	}
	return $updates;
}

function sml_applebot_policy_page() {
	if ( ! sml_applebot_policy_is_owner() ) { wp_die( 'Not authorized.', '', array( 'response' => 403 ) ); }
	$mode = get_option( 'sml_applebot_extended_mode', 'inherit' );
	$gptbot_mode = get_option( 'sml_gptbot_training_mode', 'inherit' );
	$claudebot_mode = get_option( 'sml_claudebot_training_mode', 'inherit' );
	$has_legacy = 'block' === $mode || 'block' === $gptbot_mode || 'block' === $claudebot_mode;
	?>
	<div class="wrap"><h1>AI crawler policy</h1>
	<p>Manage search and AI training crawler settings in <a href="<?php echo esc_url( admin_url( 'admin.php?page=jetpack-seo&p=%2Fgeo' ) ); ?>">Jetpack &rarr; SEO &rarr; GEO</a>. Existing rules and changes may take time to appear in robots.txt. Robots rules are not access controls.</p>
	<?php if ( ! $has_legacy ) { echo '</div>'; return; } ?>
	<p><strong>Legacy restrictions are active.</strong> Jetpack's controls do not include the older restrictions below. You may clear them here; check both Jetpack and the live robots.txt to confirm the combined policy.</p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
	<?php wp_nonce_field( 'sml_applebot_policy_save' ); ?>
	<input type="hidden" name="action" value="sml_applebot_policy_save">
	<?php if ( 'block' === $mode ) : ?><fieldset><legend>Applebot-Extended (Apple)</legend>
	<label><input type="radio" name="mode" value="inherit" <?php checked( $mode, 'inherit' ); ?>> Inherit existing rules (no additional directive)</label><br>
	<label><input type="radio" name="mode" value="block" <?php checked( $mode, 'block' ); ?>> Keep legacy restriction</label></fieldset><?php else : ?><input type="hidden" name="mode" value="inherit"><?php endif; ?>
	<?php if ( 'block' === $gptbot_mode ) : ?><fieldset><legend>GPTBot (OpenAI)</legend>
	<label><input type="radio" name="gptbot_mode" value="inherit" <?php checked( $gptbot_mode, 'inherit' ); ?>> Inherit existing rules (no additional directive)</label><br>
	<label><input type="radio" name="gptbot_mode" value="block" <?php checked( $gptbot_mode, 'block' ); ?>> Keep legacy restriction</label></fieldset><?php endif; ?>
	<?php if ( 'block' === $claudebot_mode ) : ?><fieldset><legend>ClaudeBot (Anthropic)</legend>
	<label><input type="radio" name="claudebot_mode" value="inherit" <?php checked( $claudebot_mode, 'inherit' ); ?>> Inherit existing rules (no additional directive)</label><br>
	<label><input type="radio" name="claudebot_mode" value="block" <?php checked( $claudebot_mode, 'block' ); ?>> Keep legacy restriction</label></fieldset><?php endif; ?>
	<?php submit_button( 'Save legacy restrictions' ); ?>
	</form><p><a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>">View live robots.txt</a> · <a href="https://support.apple.com/en-us/119829">Apple</a> · <a href="https://developers.openai.com/api/docs/bots">OpenAI</a> · <a href="https://support.claude.com/en/articles/8896518-does-anthropic-crawl-data-from-the-web-and-how-can-site-owners-block-the-crawler">Anthropic</a></p></div>
	<?php
}
