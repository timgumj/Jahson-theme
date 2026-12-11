<?php
/** Built-in MC4WP form placement. No separate newsletter adapter required. */
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
function jts_theme_mc4wp_options() {
	return (array) get_option( 'jts_theme_mc4wp_settings', get_option( 'jts_mc4wp_settings', array() ) );
}
function jts_theme_mc4wp_forms() {
	if ( ! function_exists( 'mc4wp_get_forms' ) ) {
		return array();
	}
	try {
		return mc4wp_get_forms( array( 'posts_per_page' => -1 ) );
	} catch ( Throwable $e ) {
		return array();
	}
}
function jts_theme_mc4wp_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	$valid = array_map( fn( $form ) => (int) $form->ID, jts_theme_mc4wp_forms() );
	$out   = array();
	foreach ( array( 'general', 'contact' ) as $key ) {
		$id          = absint( $input[ $key ] ?? 0 );
		$out[ $key ] = in_array( $id, $valid, true ) ? $id : 0;
	}
	$out['name_tag'] = preg_replace(
		'/[^A-Z0-9_]/',
		'',
		strtoupper( (string) ( $input['name_tag'] ?? 'FNAME' ) ),
	);
	return $out;
}
add_action(
	'admin_init',
	function () {
		register_setting(
			'jts_theme_mc4wp',
			'jts_theme_mc4wp_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'jts_theme_mc4wp_sanitize',
				'default'           => array(),
			)
		);
		// Remove only this adapter's obsolete connector settings. Never touch MC4WP's options.
		// MC4WP and former adapter options are left intact.
	}
);
add_action(
	'admin_menu',
	function () {
		add_theme_page(
			'Jahson Newsletter',
			'Newsletter',
			'manage_options',
			'jahson-theme-newsletter',
			'jts_theme_mc4wp_admin',
		);
	}
);
function jts_theme_mc4wp_admin() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$options = jts_theme_mc4wp_options();
	$forms   = jts_theme_mc4wp_forms();
	?><div class="wrap"><h1>Jahson Newsletter — MC4WP Forms</h1><p>This theme uses your existing MC4WP connection, audience, confirmation settings and submission handling. There is no API key to enter here.</p><?php settings_errors(); ?>
	<?php if ( ! shortcode_exists( 'mc4wp_form' ) ) { ?>
		<div class="notice notice-warning"><p>Activate MC4WP: Mailchimp for WordPress first.</p></div><?php } ?>
	<?php if ( shortcode_exists( 'mc4wp_form' ) && ! $forms ) { ?>
		<div class="notice notice-warning"><p>No MC4WP form was found. Create one under MC4WP → Forms, then select it here.</p></div><?php } ?>
<p>In <a href="
	<?php
	echo esc_url(
		admin_url( 'admin.php?page=mailchimp-for-wp-forms' ),
	);
	?>
				">MC4WP → Forms</a>, keep the general form to Email address + Subscribe. Name can be added automatically on Contact. Existing form content, hidden fields, required permissions and MC4WP notices are preserved.</p>
<form action="options.php" method="post">
	<?php
	settings_fields(
		'jts_theme_mc4wp',
	);
	?>
											<table class="form-table">
	<?php
	foreach (
	array(
		'general' => 'General newsletter form',
		'contact' => 'Contact page form',
	)
	as $key => $label
	) {
		?>
		<tr><th><label for="jts-mc4wp-<?php echo esc_attr( $key ); ?>">
		<?php
		echo esc_html(
			$label,
		);
		?>
										</label></th><td><select id="jts-mc4wp-
		<?php
		echo esc_attr(
			$key,
		);
		?>
" name="jts_theme_mc4wp_settings[
		<?php
		echo esc_attr(
			$key,
		);
		?>
]"><option value="0">
		<?php
		echo 'general' === $key
		? 'MC4WP default form'
		: 'Use general newsletter form';
		?>
	</option>
											<?php foreach ( $forms as $form ) { ?>
		<option value="<?php echo (int) $form->ID; ?>" 
												<?php
												selected(
													$options[ $key ] ?? 0,
													$form->ID,
												);
												?>
						>
												<?php
												echo esc_html(
													$form->name . ' (#' . $form->ID . ')',
												);
												?>
</option><?php } ?></select></td></tr><?php } ?>
<tr><th><label for="jts-mc4wp-name">Contact Name field tag</label></th><td><input id="jts-mc4wp-name" name="jts_theme_mc4wp_settings[name_tag]" value="
	<?php
	echo esc_attr(
		$options['name_tag'] ?? 'FNAME',
	);
	?>
																																						"><p>FNAME normally. Use your audience's Name merge tag if different. An optional Name input is added only to Contact variants when missing from the selected form. Leave blank to disable the added field. No Mailchimp field is created.</p></td></tr></table>
	<?php submit_button( 'Save form selection' ); ?></form>
<h2>Place a form anywhere</h2><p><code>[jahson_newsletter]</code> uses your general form. <code>[jahson_newsletter name="yes"]</code> uses the Contact variant. Placements are automatic in this theme; no separate Jahson newsletter plugin is needed.</p><p>MC4WP Free works with one existing form: choose the same/default form for both rows. Premium users can select a separate Contact form if desired. To have email-only forms outside Contact, remove any Name input from your general form in MC4WP itself. The adapter deliberately preserves other existing form fields and consent elements.</p></div>
	<?php
}
/** Only change the explicitly marked form instance, never other MC4WP forms. */
function jts_theme_mc4wp_contact_name( $html, $form, $element = null ) {
	$id = (string) ( $element->ID ?? '' );
	if ( ! str_starts_with( $id, 'jahson-theme-mc4wp-name-' ) ) {
		return $html;
	}
	$options = jts_theme_mc4wp_options();
	$tag     = $options['name_tag'] ?? 'FNAME';
	if (
		'' === $tag ||
		preg_match( '~\bname\s*=\s*(["\x27])' . preg_quote( $tag, '~' ) . '\1~i', $html )
	) {
		return $html;
	}
	$field =
		'<p class="jts-mc4wp-name"><label for="' .
		esc_attr( $id . '-name' ) .
		'">Name</label><input id="' .
		esc_attr( $id . '-name' ) .
		'" type="text" name="' .
		esc_attr( $tag ) .
		'" maxlength="100" autocomplete="name" placeholder="Your name"></p>';
	return $field . $html;
}
add_filter( 'mc4wp_form_content', 'jts_theme_mc4wp_contact_name', 20, 3 );
/** Compatibility entry point called by the existing Jahson theme. */
function jts_theme_newsletter_form( $with_name = false ) {
	if ( ! shortcode_exists( 'mc4wp_form' ) ) {
		return '<p class="micro jts-newsletter-unavailable">Newsletter signup will be available shortly.</p>';
	}
	$options = jts_theme_mc4wp_options();
	$id      = (int) ( $options[ $with_name ? 'contact' : 'general' ] ?? 0 );
	if ( $with_name && ! $id ) {
		$id = (int) ( $options['general'] ?? 0 );
	}
	$element_id = wp_unique_id(
		$with_name ? 'jahson-theme-mc4wp-name-' : 'jahson-theme-mc4wp-email-',
	);
	$shortcode  =
		'[mc4wp_form' .
		( $id ? ' id="' . $id . '"' : '' ) .
		' element_id="' .
		esc_attr( $element_id ) .
		'"]';
	try {
		$html = do_shortcode( $shortcode );
	} catch ( Throwable $e ) {
		return '<p class="micro jts-newsletter-unavailable">Newsletter signup will be available shortly.</p>';
	}
	return '<div class="jts-newsletter-block jts-theme-mc4wp-embed">' . $html . '</div>';
}
add_shortcode(
	'jahson_newsletter',
	function ( $atts ) {
		$atts = shortcode_atts( array( 'name' => 'no' ), $atts );
		return jts_theme_newsletter_form( 'yes' === $atts['name'] );
	}
);
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style(
			'jts-theme-newsletter',
			jts_asset( 'newsletter.css' ),
			array( 'jts-refinements' ),
			JTS_VERSION,
		);
	}
);
