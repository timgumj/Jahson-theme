<?php
/** Run ONLY in a disposable local installation: JTS_ALLOW_DEMO_IMPORT=1 wp eval-file tools/seed-demo.php */
if ('cli' !== PHP_SAPI || '1' !== getenv('JTS_ALLOW_DEMO_IMPORT') || !defined('ABSPATH')) {
	throw new RuntimeException('Demo import is opt-in and CLI-only.');
}
$admins = get_users(['role' => 'administrator', 'number' => 1]);
wp_set_current_user($admins[0]->ID);
$selected = array_column(jts_data('pages'), 'key');
$messages = jts_import_pages([
	'selected' => $selected,
	'replace' => 1,
	'assign' => 1,
	'menu' => 1,
	'news' => 1,
]);
foreach ($messages as $message) {
	echo $message . "\n";
}
if (class_exists('WC_Product_Simple')) {
	$existing = get_page_by_path('description-regression-fixture', OBJECT, 'product');
	$product = $existing ? wc_get_product($existing->ID) : new WC_Product_Simple();
	$product->set_name('Four Chamber Walls — layout fixture');
	$product->set_slug('description-regression-fixture');
	$product->set_status('publish');
	$product->set_regular_price('35');
	$copy =
		'<p>Printed artwork by <strong>Jahson</strong> with <a href="/music/">music and science</a> in one continuous paragraph. All words should occupy a single full-width text flow.</p>';
	$product->set_description(str_repeat($copy, 14));
	$product->set_short_description($copy);
	$product->save();
	update_option('woocommerce_currency', 'EUR');
	update_option('woocommerce_coming_soon', 'no');
}
echo "Disposable demo seeded.\n";
