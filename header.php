<?php if ( ! defined( 'ABSPATH' ) ) {
	exit();
} ?><!doctype html>
<html <?php language_attributes(); ?>><head><meta charset="
<?php
bloginfo(
	'charset',
);
?>
"><meta name="viewport" content="width=device-width,initial-scale=1"><?php wp_head(); ?></head><body <?php body_class(); ?> id="top"><?php wp_body_open(); ?>
<a class="screen-reader-text skip-link" href="#main-content">
<?php
esc_html_e(
	'Skip to content',
	'jahson-scientist',
);
?>
</a>
<?php
jts_part( 'defs' );
$header = jts_localize( file_get_contents( get_template_directory() . '/template-parts/header.html' ) );
$count  = function_exists( 'WC' ) && WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
$header = str_replace(
	'<span data-cart-count>0</span>',
	'<span data-cart-count>' . (int) $count . '</span>',
	$header,
);
$header = str_replace(
	'aria-label="Basket, 0 items"',
	/* translators: %d: Number of items in the basket. */
	'aria-label="' . esc_attr( sprintf( __( 'Basket, %d items', 'jahson-scientist' ), $count ) ) . '"',
	$header,
);
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Bundled header markup; dynamic URLs, labels and counts escaped above.
echo $header;

