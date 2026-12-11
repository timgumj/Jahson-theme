<?php if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
get_header();
?><main id="main-content">
<?php
while ( have_posts() ) {

	the_post();
	$id = get_the_ID();
	?>
	<article class="event-single"><header class="event-heading"><a class="news-back micro" href="
	<?php
	echo esc_url(
		jts_url( 'events' ),
	);
	?>
																									">
																									<?php
																									echo jts_arrow(
																										'arrow-left',
																									);
																									?>
																									ALL EVENTS</a><p class="micro event-status">
	<?php
	echo jts_event_past( $id )
	? 'PAST EVENT'
	: 'UPCOMING';
	?>
	/ 
	<?php
	echo esc_html(
		tribe_get_start_date( $id, false, 'd F Y' ),
	);
	?>
</p><h1><?php the_title(); ?></h1></header><div class="event-layout"><div>
	<?php
	if ( has_post_thumbnail() ) {
		the_post_thumbnail( 'full', array( 'class' => 'event-poster' ) );
	}
	?>
</div><div class="event-details"><dl><div><dt class="micro">WHEN</dt><dd>
	<?php
	echo esc_html(
		tribe_get_start_date( $id, false, 'd F Y' ),
	);
	?>
																			</dd></div><div><dt class="micro">TIME</dt><dd>
	<?php
	echo esc_html(
		tribe_event_is_all_day( $id )
		? 'All day'
		: tribe_get_start_date( $id, false, 'H:i' ) . ' – ' . tribe_get_end_date( $id, false, 'H:i' ),
	);
	?>
</dd></div><div><dt class="micro">WHERE</dt><dd>
	<?php
	echo esc_html(
		jts_event_location( $id ),
	);
	?>
</dd></div>
	<?php
	$address = tribe_get_address( $id );
	if ( $address ) {
		?>
	<div><dt class="micro">ADDRESS</dt><dd><?php echo esc_html( $address ); ?></dd></div>
			<?php
	}
	$cost = tribe_get_cost( $id, true );
	if ( $cost ) {
		?>
	<div><dt class="micro">ADMISSION</dt><dd><?php echo esc_html( $cost ); ?></dd></div>
		<?php
	}
	?>
</dl><div class="event-copy">
	<?php
	do_action( 'tribe_events_single_event_before_the_content' );
	the_content();
	do_action( 'tribe_events_single_event_after_the_content' );
	?>
</div>
	<?php
	$website = tribe_get_event_website_url( $id );
	if ( $website ) {
		?>
	<a class="event-external micro" href="
		<?php
		echo esc_url(
			$website,
		);
		?>
" target="_blank" rel="noopener">EVENT WEBSITE <?php echo jts_arrow(); ?></a>
		<?php
	}
	if ( function_exists( 'tribe_get_single_ical_link' ) ) {
		?>
	<a class="event-external micro" href="
		<?php
		echo esc_url(
			tribe_get_single_ical_link(),
		);
		?>
">ADD TO CALENDAR <?php echo jts_arrow(); ?></a>
		<?php
	}
	do_action( 'tribe_events_single_event_after_the_meta' );
	?>
</div></div><a class="event-return micro" href="
	<?php
	echo esc_url(
		jts_url( 'events' ),
	);
	?>
													">VIEW ALL EVENTS <?php echo jts_arrow(); ?></a></article>
	<?php
}
?>
</main>
<?php
get_footer();
