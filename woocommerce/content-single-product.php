<?php
/** Full-bleed product presentation; purchase logic stays in WooCommerce hooks. */
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
global $product;
do_action( 'woocommerce_before_single_product' );
if ( post_password_required() ) {
	echo get_the_password_form();
	return;
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'jts-product-stage', $product ); ?>>
<div class="jts-product-hero">
	<div class="jts-product-visual">
	<?php
	do_action(
		'woocommerce_before_single_product_summary',
	);
	?>
</div>
	<div class="summary entry-summary jts-product-panel">
	<?php
	do_action(
		'woocommerce_single_product_summary',
	);
	?>
</div>
</div>
<div class="jts-product-below"><?php do_action( 'woocommerce_after_single_product_summary' ); ?></div>
</div>
<?php do_action( 'woocommerce_after_single_product' ); ?>
