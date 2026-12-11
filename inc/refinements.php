<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
function jts_newsletter_embed( $name = false ) {
	if ( function_exists( 'jts_theme_newsletter_form' ) ) {
		return jts_theme_newsletter_form( $name );
	}
	return '<p class="micro jts-newsletter-unavailable">Newsletter signup will be available shortly.</p>';
}
function jts_page_is( $key ) {
	return is_page( $key ) || ( jts_page_id( $key ) && is_page( jts_page_id( $key ) ) );
}
function jts_content_refinements( $content ) {
	if ( jts_page_is( 'science' ) ) {
		$content = preg_replace_callback(
			'~<section\b[^>]*class="science-hero"[^>]*>.*?</section>~is',
			function ( $m ) {
				$hero = preg_replace( '~SCIENCE\s*OF~i', 'SCIENCE OF', $m[0] );
				return preg_replace(
					'~<a\b[^>]*>\s*JOIN THE MOVEMENT.*?</a>~is',
					'<a class="text-link science-scroll" href="#science-and-thoughts">SCIENCE AND THOUGHTS ' .
						jts_arrow( 'arrow-down' ) .
						'</a>',
					$hero,
					1,
				);
			},
			$content,
			1,
		);
		$content = preg_replace(
			'~(<section\b[^>]*class="science-about")~i',
			'$1 id="science-and-thoughts"',
			$content,
			1,
		);
		$content = str_replace(
			'</span><span class="cut-line">OF SELF.',
			'</span> <span class="cut-line">OF SELF.',
			$content,
		);
	}
	if ( jts_page_is( 'music' ) ) {
		$content = preg_replace(
			'~(<h1\b[^>]*class="music-ghost"[^>]*>).*?(</h1>)~is',
			'$1MUSIC$2',
			$content,
			1,
		);
	}
	$name    = jts_page_is( 'contact' );
	$content = preg_replace_callback(
		'~<a\b([^>]*)>(.*?)</a>~is',
		function ( $m ) use ( $name ) {
			$label = trim(
				preg_replace(
					'/\s+/',
					' ',
					wp_strip_all_tags( preg_replace( '~<[^>]*>~', ' ', $m[2] ) ),
				),
			);
			if ( preg_match( '~^JOIN (?:THE )?MAILING LIST~i', $label ) ) {
				return jts_newsletter_embed( $name );
			}
			if ( preg_match( '~^JOIN THE MOVEMENT~i', $label ) ) {
				return '<div class="movement-signup"><h3 class="movement-title">JOIN THE MOVEMENT</h3>' .
					jts_newsletter_embed( $name ) .
					'</div>';
			}
			return $m[0];
		},
		$content,
	);
	if ( $name ) {
		$content = preg_replace(
			'~(<section\b[^>]*class="contact-newsletter")~i',
			'$1 id="newsletter"',
			$content,
			1,
		);
		if (
			! str_contains( $content, 'jts-newsletter-block' ) &&
			! str_contains( $content, 'jts-newsletter-unavailable' )
		) {
			$content .=
				'<section class="contact-newsletter" id="newsletter"><h2>STAY IN THE LOOP.</h2>' .
				jts_newsletter_embed( true ) .
				'</section>';
		}
	}
	return $content;
}
add_filter( 'the_content', 'jts_content_refinements', 22 );
