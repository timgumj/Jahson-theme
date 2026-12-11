<?php if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
get_header();
?><main id="main-content">
<?php
while ( have_posts() ) {
	the_post();
	if (
		! get_post_meta( get_the_ID(), '_jts_design', true ) ||
		( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) )
	) {
		echo '<section class="jts-standard"><h1>' . esc_html( get_the_title() ) . '</h1>';
		the_content();
		echo '</section>';
	} else {
		the_content();
	}
}
?>
</main>
<?php
get_footer();
