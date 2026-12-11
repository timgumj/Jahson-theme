<?php if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
get_header();
?><main id="main-content">
<?php
if ( have_posts() && get_option( 'show_on_front' ) === 'page' ) {
	while ( have_posts() ) {
		the_post();
		the_content();
	}
} else {
	echo '<section class="jts-standard"><h1>JAHSON<br>THE SCIENTIST.</h1><p>Set up the website under Appearance → Jahson Setup.</p></section>';
}
?>
</main>
<?php
get_footer();
