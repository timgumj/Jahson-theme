<?php if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
get_header();
?><main id="main-content">
<?php
while ( have_posts() ) {
	the_post();
	?>
	<article class="news-article"><div class="news-article-head"><a class="news-back micro" href="
	<?php
	echo esc_url(
		jts_url( 'blog' ),
	);
	?>
">
	<?php
	echo jts_arrow(
		'arrow-left',
	);
	?>
	ALL NEWS</a><h1 class="news-article-title"><?php the_title(); ?></h1><div class="news-article-meta micro"><time datetime="
	<?php
	echo esc_attr(
		get_the_date( 'c' ),
	);
	?>
">
	<?php
	echo esc_html(
		get_the_date( 'd F Y' ),
	);
	?>
</time><span><?php the_author(); ?></span></div></div>
	<?php
	if ( has_post_thumbnail() ) {
		the_post_thumbnail( 'full', array( 'class' => 'news-featured' ) );
	}
	?>
<div class="article-copy"><?php the_content(); ?></div></article><section class="news-related"><a class="text-link" href="
	<?php
	echo esc_url(
		jts_url( 'blog' ),
	);
	?>
							">VIEW ALL NEWS <?php echo jts_arrow(); ?></a></section>
	<?php
}
?>
</main>
<?php
get_footer();
