<?php if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
get_header();
?><main id="main-content">
<?php
if ( is_shop() || is_product_taxonomy() ) {
	echo jts_shop_markup();
} else {
	echo '<section class="jts-woo-content">';
	woocommerce_content();
	echo '</section>';
}
?>
</main>
<?php
get_footer();
