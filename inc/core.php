<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
function jts_setup() {
	load_theme_textdomain( 'jahson-scientist', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
	add_theme_support( 'editor-styles' );
	add_editor_style( 'assets/editor.css' );
	register_nav_menus( array( 'primary' => __( 'Main menu', 'jahson-scientist' ) ) );
}
add_action( 'after_setup_theme', 'jts_setup' );
function jts_data( $name ) {
	static $cache = array();
	$name         = sanitize_key( $name );
	if ( ! array_key_exists( $name, $cache ) ) {
		$file           = get_template_directory() . '/data/' . $name . '.json';
		$decoded        = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
		$cache[ $name ] = is_array( $decoded ) ? $decoded : array();
	}
	return $cache[ $name ];
}
/** Resolve the original client display font before the public fallback. */
function jts_display_font_url() {
	foreach ( array( 'local/gt-cb.ttf', 'gt-cb.ttf', 'condensed.ttf' ) as $file ) {
		if ( is_readable( get_template_directory() . '/assets/' . $file ) ) {
			return jts_asset( $file ); }
	}
	return '';
}
/** Use one face definition so the fallback cannot shadow the client font. */
function jts_display_font_css() {
	$url = jts_display_font_url();
	return $url ? "@font-face{font-family:'GT CB';src:url('" . esc_url( $url ) . "') format('truetype');font-style:normal;font-weight:100 900;font-display:swap;}" : '';
}
function jts_asset( $path ) {
	return get_template_directory_uri() . '/assets/' . ltrim( $path, '/' );
}
function jts_arrow( $direction = '' ) {
	return '<svg class="arrow ' .
		esc_attr( $direction ) .
		'" aria-hidden="true"><use href="#arrow-mark"/></svg>';
}
function jts_page_id( $key ) {
	$map = get_option( 'jts_page_map', array() );
	return isset( $map[ $key ] ) ? (int) $map[ $key ] : 0;
}
function jts_url( $key ) {
	if ( 'home' === $key ) {
		return home_url( '/' );
	}
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		$woo = array(
			'shop'       => 'shop',
			'basket'     => 'cart',
			'checkout'   => 'checkout',
			'my-account' => 'myaccount',
		);
		if ( isset( $woo[ $key ] ) ) {
			$url = wc_get_page_permalink( $woo[ $key ] );
			if ( $url && home_url( '/' ) !== $url ) {
				return $url;
			}
		}
	}
	$id = jts_page_id( $key );
	if ( $id && get_post_status( $id ) !== 'trash' ) {
		return get_permalink( $id );
	}
	if ( 'events' === $key && function_exists( 'tribe_get_events_link' ) ) {
		return tribe_get_events_link();
	}
	$page = get_page_by_path( trim( $key, '/' ) );
	if ( $page ) {
		return get_permalink( $page );
	}
	return home_url( '/' . trim( $key, '/' ) . '/' );
}
function jts_prepare_markup( $markup ) {
	$markup = preg_replace_callback(
		'~(?<=["\x27(])/?assets/([^"\x27)\s<>]+)~',
		function ( $m ) {
			return esc_url( jts_asset( $m[1] ) );
		},
		$markup,
	);
	return $markup;
}
function jts_localize( $markup ) {
	$markup = jts_prepare_markup( $markup );
	return preg_replace_callback(
		'~(href|action)=(["\x27])(/(?!/)[^"\x27]*|https://jahsonthescientist\.com/[^"\x27]*)\2~',
		function ( $m ) {
			$path     = wp_parse_url( html_entity_decode( $m[3] ), PHP_URL_PATH );
			$fragment = wp_parse_url( html_entity_decode( $m[3] ), PHP_URL_FRAGMENT );
			$key      = trim( $path ?: '/', '/' );
			if ( str_starts_with( $key, 'wp-content/' ) || str_starts_with( $key, 'wp-json/' ) ) {
				return $m[0];
			}
			if ( 'contact' === $key && 'et_pb_signup_email' === $fragment ) {
				return $m[0];
			}
			if ( ! $key ) {
				$url = home_url( '/' );
			} elseif (
				str_starts_with( $key, 'shop/' ) &&
				function_exists( 'wc_get_product_id_by_sku' )
			) {
				$slug    = basename( $key );
				$product = get_page_by_path( $slug, OBJECT, 'product' );
				$url     = $product ? get_permalink( $product ) : jts_url( 'shop' );
			} elseif ( str_starts_with( $key, 'blog/' ) ) {
				$post = get_page_by_path( basename( $key ), OBJECT, 'post' );
				$url  = $post ? get_permalink( $post ) : jts_url( 'blog' );
			} elseif ( str_starts_with( $key, 'events/' ) || str_starts_with( $key, 'event/' ) ) {
				$post = get_page_by_path( basename( $key ), OBJECT, 'tribe_events' );
				$url  = $post ? get_permalink( $post ) : jts_url( 'events' );
			} else {
				$url = jts_url( $key );
			}
			if ( $fragment ) {
				$url .= '#' . $fragment;
			}
			return $m[1] . '=' . $m[2] . esc_url( $url ) . $m[2];
		},
		$markup,
	);
}
add_filter( 'the_content', 'jts_localize', 9 );
function jts_part( $name ) {
	$file = get_template_directory() . '/template-parts/' . sanitize_file_name( $name ) . '.html';
	if ( file_exists( $file ) ) {
		echo jts_localize( file_get_contents( $file ) );
	}
}
function jts_assets() {
	$styles   = array(
		'site',
		'music',
		'news',
		'events',
		'contact',
		'science-page',
		'shop-layout',
		'commerce',
		'link-colors',
		'menu',
		'header-modes',
		'wordpress',
	);
	$previous = array();
	foreach ( $styles as $name ) {
		wp_enqueue_style( 'jts-' . $name, jts_asset( $name . '.css' ), $previous, JTS_VERSION );
		$previous = array( 'jts-' . $name );
	}
	wp_add_inline_style( 'jts-site', jts_display_font_css() );
	if ( is_front_page() ) {
		wp_enqueue_style( 'jts-home', jts_asset( 'home.css' ), array( 'jts-site' ), JTS_VERSION );
	}
	$refinement_dependencies = array( 'jts-wordpress' );
	if ( is_front_page() ) {
		$refinement_dependencies[] = 'jts-home';
	}
	wp_enqueue_style(
		'jts-refinements',
		jts_asset( 'refinements.css' ),
		$refinement_dependencies,
		JTS_VERSION,
	);
	wp_enqueue_script( 'jts-navigation', jts_asset( 'navigation.js' ), array(), JTS_VERSION, true );
	if ( jts_page_is( 'music' ) ) {
		wp_enqueue_script( 'jts-music', jts_asset( 'music.js' ), array(), JTS_VERSION, true );
	}
	if ( is_front_page() ) {
		wp_enqueue_script( 'jts-releases', jts_asset( 'releases.js' ), array(), JTS_VERSION, true );
		wp_enqueue_script( 'jts-hero', jts_asset( 'hero.js' ), array(), JTS_VERSION, true );
	}
	wp_enqueue_script( 'jts-modes', jts_asset( 'header-modes.js' ), array(), JTS_VERSION, true );
	wp_enqueue_script( 'jts-wp', jts_asset( 'wordpress.js' ), array( 'jquery' ), JTS_VERSION, true );
	if ( class_exists( 'WooCommerce' ) ) {
		wp_enqueue_script( 'wc-cart-fragments' );
	}
}
add_action( 'wp_enqueue_scripts', 'jts_assets' );
add_filter(
	'body_class',
	function ( $classes ) {
		$id   = get_queried_object_id();
		$type = get_post_meta( $id, '_jts_body_class', true );
		foreach ( preg_split( '/\s+/', (string) $type ) as $c ) {
			if ( $c ) {
				$classes[] = sanitize_html_class( $c );
			}
		}
		if ( is_front_page() ) {
			$classes[] = 'jts-home';
		}
		if ( is_singular( 'post' ) ) {
			$classes[] = 'blog-article-page';
		}
		return array_unique( $classes );
	}
);
add_action(
	'wp_head',
	function () {
		echo '<script>try{if(localStorage.getItem("jahson-media-mode")==="hype")document.documentElement.dataset.mediaMode="hype"}catch(e){}</script>';
	},
	1,
);
function jts_render_menu() {
	$file   = get_template_directory() . '/template-parts/menu.html';
	$markup = jts_localize( file_get_contents( $file ) );
	if ( has_nav_menu( 'primary' ) ) {
		$items = wp_get_nav_menu_items( get_nav_menu_locations()['primary'] );
		$links = '';
		$n     = 0;
		foreach ( $items ?: array() as $item ) {
			$links .=
				'<a href="' .
				esc_url( $item->url ) .
				'">[' .
				++$n .
				'] ' .
				esc_html( $item->title ) .
				'</a>';
		}
		$markup = preg_replace( '~<nav>.*?</nav>~s', '<nav>' . $links . '</nav>', $markup, 1 );
	}
	// Resolve active links for both the assigned WP menu and the bundled fallback.
	$markup = preg_replace_callback(
		'~<nav>(.*?)</nav>~s',
		function ( $nav ) {
			return '<nav>' .
				preg_replace_callback(
					'~<a href="([^"]+)"[^>]*>(.*?)</a>~s',
					function ( $link ) {
						$path      = untrailingslashit(
							(string) wp_parse_url( html_entity_decode( $link[1] ), PHP_URL_PATH ),
						);
						$current   = untrailingslashit(
							(string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH ),
						);
						$active    =
							$current === $path ||
							( '' !== $path && str_starts_with( $current, $path . '/' ) );
						$link_host = wp_parse_url( html_entity_decode( $link[1] ), PHP_URL_HOST );
						$same_host = ! $link_host || wp_parse_url( home_url( '/' ), PHP_URL_HOST ) === $link_host;
						if ( function_exists( 'is_product' ) && ( is_product() || is_product_taxonomy() ) ) {
							$shop_path = untrailingslashit( (string) wp_parse_url( wc_get_page_permalink( 'shop' ), PHP_URL_PATH ) );
							$active    = $active || $shop_path === $path;
						}
						$active = $same_host && $active;
						$label  = preg_replace( '~^\s*\[\d+\]\s*~', '', $link[2] );
						return '<a href="' .
							$link[1] .
							'"' .
							( $active ? ' class="is-current" aria-current="page"' : '' ) .
							'>' .
							$label .
							'</a>';
					},
					$nav[1],
				) .
				'</nav>';
		},
		$markup,
		1,
	);
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Bundled menu markup; links and labels escaped when assembled.
	echo $markup;
}
function jts_legacy_redirects() {
	if ( ! is_404() ) {
		return;
	}
	$path   = trim( (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ), '/' );
	$prefix = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( $prefix && str_starts_with( $path, $prefix . '/' ) ) {
		$path = substr( $path, strlen( $prefix ) + 1 );
	}
	if ( preg_match( '~^(music|blog|events)/([^/]+)$~', $path, $m ) ) {
		$type = 'blog' === $m[1] ? 'post' : ( 'events' === $m[1] ? 'tribe_events' : 'page' );
		$p    = get_page_by_path( $m[2], OBJECT, $type );
		if ( $p ) {
			wp_safe_redirect( get_permalink( $p ), 301 );
			exit();
		}
	}
}
add_action( 'template_redirect', 'jts_legacy_redirects' );

add_filter(
	'the_content',
	function ( $content ) {
		if ( is_page() && get_post_meta( get_the_ID(), '_jts_design', true ) ) {
			$content = preg_replace( '~<footer\b[^>]*>.*?</footer>~is', '', $content );
		}
		return $content;
	},
	20,
);
