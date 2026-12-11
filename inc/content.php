<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
function jts_news_card( $id, $home = false ) {
	$title = get_the_title( $id );
	$url   = get_permalink( $id );
	$img   = get_the_post_thumbnail( $id, 'large', array( 'loading' => 'lazy' ) );
	if ( ! $img ) {
		$img = '<img src="' . esc_url( jts_asset( 'stage-close.jpg' ) ) . '" alt="" loading="lazy">';
	}
	if ( $home ) {
		return '<a class="news-home-card" href="' .
			esc_url( $url ) .
			'">' .
			$img .
			'<span class="news-title-button micro">' .
			esc_html( $title ) .
			' ' .
			jts_arrow() .
			'</span></a>';
	}
	return '<article class="news-card"><a class="news-card-image" href="' .
		esc_url( $url ) .
		'">' .
		$img .
		'<span class="news-title-button micro">READ ARTICLE ' .
		jts_arrow() .
		'</span></a><p class="micro news-date">' .
		esc_html( get_the_date( 'd F Y', $id ) ) .
		'</p><h2 class="news-card-title"><a href="' .
		esc_url( $url ) .
		'">' .
		esc_html( $title ) .
		'</a></h2><p class="news-excerpt">' .
		esc_html( wp_trim_words( get_the_excerpt( $id ), 35 ) ) .
		'</p></article>';
}
function jts_news_shortcode( $atts = array() ) {
	$atts  = shortcode_atts( array( 'limit' => 3 ), $atts );
	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'posts_per_page' => max( 1, min( 12, (int) $atts['limit'] ) ),
			'post_status'    => 'publish',
		)
	);
	return implode( '', array_map( fn( $p ) => jts_news_card( $p->ID, true ), $posts ) );
}
add_shortcode( 'jts_news', 'jts_news_shortcode' );
function jts_blog_markup() {
	$page = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
	$q    = new WP_Query(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 9,
			'paged'          => $page,
		)
	);
	$s    = '<div class="news-grid">';
	foreach ( $q->posts as $p ) {
		$s .= jts_news_card( $p->ID );
	}
	$s .= '</div>';
	$s .=
		'<nav class="jts-pagination" aria-label="News pages">' .
		paginate_links(
			array(
				'total'   => $q->max_num_pages,
				'current' => $page,
			)
		) .
		'</nav>';
	return $s;
}
add_shortcode(
	'jts_blog',
	function () {
		return '<section class="news-index"><p class="micro">NOTES, PERFORMANCES & CONVERSATIONS</p><h1 class="news-display">LATEST<br>NEWS.</h1>' .
		jts_blog_markup() .
		'</section>';
	}
);
function jts_pattern_content( $key ) {
	foreach ( jts_data( 'pages' ) as $page ) {
		if ( $page['key'] === $key ) {
			return $page['content'];
		}
	}
	return '';
}

/** Update existing imported homepages without rewriting their saved content. */
function jts_home_media_markup( $content ) {
	if ( ! is_front_page() ) {
		return $content;
	}
	$content = preg_replace_callback(
		'~<header\b[^>]*class="[^"]*\bhero\b[^"]*"[^>]*>.*?</header>~is',
		function ( $m ) {
			$hero = preg_replace( '~<video\b[^>]*>.*?</video>~is', '', $m[0] );
			// The existing poster remains the hero photograph, including custom Media replacements.
			$hero = preg_replace(
				'~class="hero-video(?:\s[^"]*)?"~',
				'class="hero-video hero-still"',
				$hero,
				1,
			);
			$hero = preg_replace_callback(
				'~<img\b[^>]*class="hero-poster"[^>]*>~i',
				function ( $image ) {
					$tag = preg_replace( '~\s+(?:loading|decoding)="[^"]*"~i', '', $image[0] );
					return substr( $tag, 0, -1 ) . ' loading="eager" decoding="async">';
				},
				$hero,
				1,
			);
			$link =
				'<a class="hero-shop micro" href="' .
				esc_url( jts_url( 'shop' ) ) .
				'">EXPLORE SHOP</a>';
			$hero = preg_replace(
				'~<(a|button)\b[^>]*class="[^"]*\b(?:round-link|hero-sound|hero-shop)\b[^"]*"[^>]*>.*?</\1>~is',
				$link,
				$hero,
				1,
			);
			return $hero;
		},
		$content,
		1,
	);
	return preg_replace_callback(
		'~<video\b[^>]*class="[^"]*\bshow-image\b[^"]*"[^>]*>~i',
		function ( $m ) {
			$tag = preg_replace( '~\s+preload="[^"]*"~i', '', $m[0] );
			return substr( $tag, 0, -1 ) . ' preload="auto">';
		},
		$content,
	);
}
add_filter( 'the_content', 'jts_home_media_markup', 21 );
add_action(
	'wp_head',
	function () {
		if ( is_front_page() ) {
			echo '<link rel="preconnect" href="https://jahsonthescientist.com">';
		}
	},
	2,
);
