<?php
/** Integration assertions against a disposable WordPress installation. */
$wordpress = getenv('JTS_WP_PATH');
if (!$wordpress || !is_readable($wordpress . '/wp-load.php')) {
	fwrite(
		STDERR,
		"Set JTS_WP_PATH to a disposable WordPress installation. See docs/development.md.\n",
	);
	exit(1);
}
require $wordpress . '/wp-load.php';
if (!function_exists('jts_import_pages')) {
	throw new RuntimeException('Activate the Jahson theme first.');
}
function jts_assert_test($condition, $message)
{
	if (!$condition) {
		throw new RuntimeException($message);
	}
	echo "PASS: $message\n";
}
$old_user = get_current_user_id();
$old_map = get_option('jts_page_map', []);
$admins = get_users(['role' => 'administrator', 'number' => 1]);
$id = 0;
$event_id = 0;
$form_id = 0;
$old_newsletter = get_option('jts_theme_mc4wp_settings', null);
try {
	wp_set_current_user(0);
	jts_assert_test(
		str_contains(jts_import_pages([])[0], 'permissions'),
		'Importer rejects an unauthenticated caller',
	);
	wp_set_current_user($admins[0]->ID);
	$id = wp_insert_post(
		[
			'post_type' => 'page',
			'post_status' => 'draft',
			'post_title' => 'JTS integration fixture',
			'post_content' => 'Original content',
		],
		true,
	);
	jts_assert_test(!is_wp_error($id), 'Fixture page is created');
	update_post_meta($id, '_yoast_wpseo_title', 'Retained SEO title');
	$request = ['selected' => ['home'], 'pages' => ['home' => $id]];
	jts_import_pages($request);
	jts_assert_test(
		'Original content' === get_post($id)->post_content,
		'Assignment alone does not replace existing content',
	);
	$request['replace'] = 1;
	jts_import_pages($request);
	$history = get_post_meta($id, '_jts_backups', true);
	jts_assert_test(
		'Original content' === end($history)['content'],
		'Replacement keeps a restorable content backup',
	);
	jts_assert_test(
		'Retained SEO title' === get_post_meta($id, '_yoast_wpseo_title', true),
		'Import preserves unrelated SEO metadata',
	);
	jts_assert_test(
		str_contains(get_post($id)->post_content, 'wp:jts/designed-section'),
		'Imported designs retain Gutenberg section blocks',
	);
	$result = jts_import_pages([
		'selected' => ['home', 'music'],
		'pages' => ['home' => $id, 'music' => $id],
		'replace' => 1,
	]);
	jts_assert_test(
		str_contains($result[0], 'same existing page'),
		'Duplicate page assignment is rejected',
	);
	$registry = WP_Block_Type_Registry::get_instance();
	jts_assert_test(
		$registry->is_registered('jts/designed-section') &&
			$registry->is_registered('jts/event-list'),
		'Both metadata-based blocks are registered',
	);
	jts_assert_test(
		is_array(jts_data('missing-fixture')),
		'Missing bundled data returns a safe array',
	);
$font_file = is_readable(get_template_directory().'/assets/local/gt-cb.ttf') ? 'local/gt-cb.ttf' : (is_readable(get_template_directory().'/assets/gt-cb.ttf') ? 'gt-cb.ttf' : 'condensed.ttf');
 jts_assert_test(str_ends_with(jts_display_font_url(), '/assets/'.$font_file), 'Display font selects the original client file before the public fallback');
 	if (function_exists('tribe_create_event')) {
		$event = tribe_events()
			->set_args([
				'title' => 'JTS event integration fixture',
				'status' => 'publish',
				'start_date' => gmdate('Y-m-d', time() + 86400 * 30) . ' 18:00:00',
				'end_date' => gmdate('Y-m-d', time() + 86400 * 30) . ' 19:00:00',
				'timezone' => 'Europe/Vienna',
			])
			->create();
		$event_id = $event instanceof WP_Post ? $event->ID : 0;
		jts_assert_test(
			is_int($event_id) && $event_id > 0,
			'Native event API creates an event fixture',
		);
		$output = render_block([
			'blockName' => 'jts/event-list',
			'attrs' => ['limit' => 12],
			'innerBlocks' => [],
		]);
		jts_assert_test(
			str_contains($output, 'JTS event integration fixture'),
			'Dynamic event block renders live event content',
		);
	}
	if (shortcode_exists('mc4wp_form')) {
		$form_id = wp_insert_post([
			'post_type' => 'mc4wp-form',
			'post_status' => 'publish',
			'post_title' => 'JTS test newsletter',
			'post_content' =>
				'<label>Email <input type="email" name="EMAIL" required></label><input type="submit" value="Subscribe">',
		]);
		update_option('jts_theme_mc4wp_settings', [
			'general' => $form_id,
			'contact' => $form_id,
			'name_tag' => 'FNAME',
		]);
		jts_assert_test(
			str_contains(jts_theme_newsletter_form(), 'name="EMAIL"'),
			'Newsletter placement renders the selected native MC4WP form',
		);
		jts_assert_test(
			str_contains(jts_theme_newsletter_form(true), 'name="FNAME"'),
			'Contact newsletter adds its optional Name field',
		);
	}
} finally {
	if ($event_id && is_int($event_id)) {
		wp_delete_post($event_id, true);
	}
	if ($form_id) {
		wp_delete_post($form_id, true);
	}
	if (null === $old_newsletter) {
		delete_option('jts_theme_mc4wp_settings');
	} else {
		update_option('jts_theme_mc4wp_settings', $old_newsletter);
	}
	if ($id && !is_wp_error($id)) {
		wp_delete_post($id, true);
	}
	update_option('jts_page_map', $old_map);
	wp_set_current_user($old_user);
}
