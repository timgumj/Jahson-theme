<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
function jts_get_events( $limit = 4, $view = 'all' ) {
	if ( ! function_exists( 'tribe_get_events' ) ) {
		return array();
	}
	$limit  = max( 1, min( 100, (int) $limit ) );
	$now    = current_time( 'Y-m-d H:i:s' );
	$future = array();
	$past   = array();
	if ( 'past' !== $view ) {
		$future = tribe_get_events(
			array(
				'eventDisplay'   => 'custom',
				'posts_per_page' => $limit,
				'start_date'     => $now,
				'orderby'        => 'event_date',
				'order'          => 'ASC',
				'post_status'    => 'publish',
			)
		);
	}
	if ( 'upcoming' !== $view && count( $future ) < $limit ) {
		$past = tribe_get_events(
			array(
				'eventDisplay'   => 'custom',
				'posts_per_page' => $limit - count( $future ),
				'end_date'       => $now,
				'orderby'        => 'event_date',
				'order'          => 'DESC',
				'post_status'    => 'publish',
			)
		);
	}
	return array_slice( array_merge( $future, $past ), 0, $limit );
}
function jts_event_location( $id ) {
	$venue = function_exists( 'tribe_get_venue' ) ? tribe_get_venue( $id ) : '';
	$city  = function_exists( 'tribe_get_city' ) ? tribe_get_city( $id ) : '';
	if ( $venue || $city ) {
		return implode( ' · ', array_filter( array( $venue, $city ) ) );
	}
	return get_post_meta( $id, '_jts_location', true ) ?:
		__( 'Location details to follow', 'jahson-scientist' );
}
function jts_event_past( $id ) {
	return (string) get_post_meta( $id, '_EventEndDate', true ) < current_time( 'Y-m-d H:i:s' );
}
function jts_live_events_shortcode( $atts = array() ) {
	$atts = shortcode_atts( array( 'limit' => 3 ), $atts );
	$s    = '';
	foreach ( jts_get_events( (int) $atts['limit'] ) as $event ) {
		$id      = $event->ID;
		$preview = get_the_post_thumbnail(
			$id,
			'medium_large',
			array(
				'loading' => 'lazy',
				'sizes'   => '280px',
			)
		);
		$s      .=
			'<a class="show-row" href="' .
			esc_url( get_permalink( $id ) ) .
			'"><span class="micro event-date">' .
			esc_html( tribe_get_start_date( $id, false, 'd.m.y' ) ) .
			'</span><span class="venue">' .
			esc_html( get_the_title( $id ) ) .
			'</span><span class="micro event-location">' .
			esc_html( jts_event_location( $id ) ) .
			'<br>' .
			( jts_event_past( $id ) ? 'PAST EVENT' : 'UPCOMING' ) .
			'</span>' .
			jts_arrow();
		if ( $preview ) {
			$s .= '<span class="jts-event-preview" aria-hidden="true">' . $preview . '</span>';
		}
		$s .= '</a>';
	}
	return $s ?: '<p class="micro">New dates coming soon.</p>';
}
add_shortcode( 'jts_live_events', 'jts_live_events_shortcode' );
function jts_events_shortcode( $atts = array() ) {
	$atts = shortcode_atts( array( 'limit' => 4 ), $atts );
	$view = isset( $_GET['jts_event_view'] )
		? sanitize_key( wp_unslash( $_GET['jts_event_view'] ) )
		: 'all';
	if ( ! in_array( $view, array( 'all', 'upcoming', 'past' ), true ) ) {
		$view = 'all';
	}
	$events = jts_get_events( (int) $atts['limit'], $view );
	$s      =
		'<section class="event-index"><p class="micro">ON STAGE / IN THE WORLD</p><h1 class="news-display"><span class="cut-line">LIVE.</span></h1><div class="event-intro"><p>Sound, words and connection.<br>Upcoming shows & recent performances.</p><nav class="jts-event-filters micro">';
	foreach (
		array(
			'all'      => 'ALL EVENTS',
			'upcoming' => 'UPCOMING',
			'past'     => 'PAST EVENTS',
		)
		as $key => $label
	) {
		$s .=
			'<a ' .
			( $view === $key ? 'aria-current="page" ' : '' ) .
			'href="' .
			esc_url( add_query_arg( 'jts_event_view', $key, jts_url( 'events' ) ) ) .
			'">' .
			$label .
			'</a>';
	}
	$s .= '</nav></div><div class="event-grid">';
	foreach ( $events as $event ) {
		$id    = $event->ID;
		$image = get_the_post_thumbnail( $id, 'large', array( 'loading' => 'lazy' ) );
		if ( ! $image ) {
			$image =
				'<img src="' . esc_url( jts_asset( 'stage-close.jpg' ) ) . '" alt="" loading="lazy">';
		}
		$s .=
			'<a class="event-card" href="' .
			esc_url( get_permalink( $id ) ) .
			'"><div class="event-art">' .
			$image .
			'<span class="event-state micro">' .
			( jts_event_past( $id ) ? 'PAST EVENT' : 'UPCOMING' ) .
			'</span></div><div class="event-card-info"><p class="micro">' .
			esc_html( tribe_get_start_date( $id, false, 'd F Y' ) ) .
			'</p><h2>' .
			esc_html( get_the_title( $id ) ) .
			'</h2><p class="micro">' .
			esc_html( jts_event_location( $id ) ) .
			'</p>' .
			jts_arrow() .
			'</div></a>';
	}
	if ( ! $events ) {
		$s .= '<p>No events found in this category.</p>';
	}
	$s .= '</div></section>';
	return $s;
}
add_shortcode( 'jts_events', 'jts_events_shortcode' );
add_filter(
	'template_include',
	function ( $template ) {
		if ( is_singular( 'tribe_events' ) ) {
			return get_template_directory() . '/templates/single-event.php';
		}
		if (
			is_post_type_archive( 'tribe_events' ) ||
			( function_exists( 'tribe_is_event_query' ) && tribe_is_event_query() && ! is_singular() )
		) {
			return get_template_directory() . '/templates/events.php';
		}
		return $template;
	},
	999,
);
