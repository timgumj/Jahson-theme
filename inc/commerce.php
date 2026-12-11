<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
function jts_product_card( $product, $release = false, $index = 0 ) {
	$url   = $product->get_permalink();
	$title = $product->get_name();
	$image = $product->get_image( 'woocommerce_single', array( 'loading' => 'lazy' ) );
	if ( $release ) {
		return '<a class="release-card" href="' .
			esc_url( $url ) .
			'" tabindex="-1"><div class="release-art">' .
			$image .
			'</div><span class="release-name micro">' .
			esc_html( $title ) .
			' ' .
			jts_arrow() .
			'</span></a>';
	}
	$category = has_term( 'art', 'product_cat', $product->get_id() )
		? 'art'
		: ( has_term( array( 'merch', 'merchandise' ), 'product_cat', $product->get_id() )
			? 'merch'
			: 'music' );
	return '<article class="shop-item" data-category="' .
		esc_attr( $category ) .
		'" style="--row:' .
		(int) ( floor( $index / 3 ) + 1 ) .
		';--col:' .
		(int) ( ( $index % 3 ) + 1 ) .
		'"><a class="shop-product" href="' .
		esc_url( $url ) .
		'"><div class="product-photo">' .
		$image .
		'<span class="product-open micro">VIEW PRODUCT ' .
		jts_arrow() .
		'</span></div><div class="product-meta micro"><h3>' .
		esc_html( $title ) .
		'</h3><span>' .
		$product->get_price_html() .
		'</span></div></a></article>';
}
function jts_release_products() {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return '<p class="micro">The shop will be available soon.</p>';
	}
	$products = wc_get_products(
		array(
			'status'  => 'publish',
			'limit'   => 12,
			'orderby' => 'date',
			'order'   => 'DESC',
		)
	);
	$s        = '';
	foreach ( $products as $i => $p ) {
		$s .= jts_product_card( $p, true, $i );
	}
	return $s;
}
add_shortcode( 'jts_release_products', 'jts_release_products' );
/** Use WooCommerce's prepared archive query; do not run a second catalog query. */
function jts_shop_results() {
	global $wp_query;
	$products = array();
	foreach ( (array) $wp_query->posts as $post ) {
		$id      = is_object( $post ) ? $post->ID : (int) $post;
		$product = wc_get_product( $id );
		if ( $product && $product->get_status() === 'publish' ) {
			$products[] = $product;
		}
	}
	return (object) array(
		'products'      => $products,
		'total'         => (int) $wp_query->found_posts,
		'max_num_pages' => (int) $wp_query->max_num_pages,
	);
}
// Include the theme's category links in the native catalog query before it runs.
add_action(
	'woocommerce_product_query',
	function ( $query ) {
		if ( empty( $_GET['jts_category'] ) || is_admin() ) {
			return;
		}
		$category = sanitize_title( wp_unslash( $_GET['jts_category'] ) );
		if ( ! $category ) {
			return;
		}
		$tax_query   = (array) $query->get( 'tax_query' );
		$tax_query[] = array(
			'taxonomy' => 'product_cat',
			'field'    => 'slug',
			'terms'    => array( $category ),
		);
		$query->set( 'tax_query', $tax_query );
	}
);
function jts_shop_markup() {
	$page   = max( 1, (int) get_query_var( 'paged' ) );
	$result = jts_shop_results();
	ob_start();
	?>
	<header class="jts-shop-intro"><h1 class="shop-headline"><span class="shop-title-row"><span class="shop-hero-words">JTS®</span><img src="
	<?php
	echo esc_url(
		jts_asset( 'stage-close.jpg' ),
	);
	?>
																																				" alt=""><span class="shop-hero-words">MUSIC</span></span><span class="shop-title-row"><span class="shop-hero-words">MERCH</span><img src="
																																				<?php
																																				echo esc_url(
																																					jts_asset( 'stage-band.jpg' ),
																																				);
																																				?>
	" alt=""><span class="shop-hero-words">&</span></span><span class="shop-title-row"><img src="
	<?php
	echo esc_url(
		jts_asset( 'live.jpg' ),
	);
	?>
	" alt=""><span class="shop-hero-words">MORE.</span></span></h1></header>
	<section class="jts-shop-list"><div class="jts-shop-filters micro"><nav aria-label="Product categories"><a href="
	<?php
	echo esc_url(
		wc_get_page_permalink( 'shop' ),
	);
	?>
																														">ALL</a>
	<?php
	foreach (
	get_terms(
		array(
			'taxonomy'   => 'product_cat',
			'hide_empty' => true,
		)
	)
																													as $cat
	) {
		?>
		<a href="
		<?php
		echo esc_url(
			add_query_arg( 'jts_category', $cat->slug, wc_get_page_permalink( 'shop' ) ),
		);
		?>
					">
					<?php
					echo esc_html(
						$cat->name,
					);
					?>
	</a><?php } ?></nav><span><?php echo (int) $result->total; ?> PRODUCTS</span></div><?php woocommerce_output_all_notices(); ?><div class="shop-grid-layout is-filtered">
	<?php
	foreach ( $result->products as $i => $p ) {
		echo jts_product_card( $p, false, $i );
	}
	if ( ! $result->products ) {
		echo '<p>No products match this view. <a href="' .
		esc_url( wc_get_page_permalink( 'shop' ) ) .
		'">View all products</a>.</p>';
	}
	?>
	</div><nav class="jts-pagination">
	<?php
	echo paginate_links(
		array(
			'total'   => $result->max_num_pages,
			'current' => $page,
		)
	);
	?>
										</nav></section>
	<?php
	return ob_get_clean();
}
add_filter(
	'woocommerce_add_to_cart_fragments',
	function ( $fragments ) {
		$count                     = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
		$fragments['.header-cart'] =
		'<a href="' .
		esc_url( wc_get_cart_url() ) .
		'" class="header-cart" aria-label="' .
		/* translators: %d: Number of items in the basket. */
		esc_attr( sprintf( __( 'Basket, %d items', 'jahson-scientist' ), $count ) ) .
		'">[ <span data-cart-count>' .
		(int) $count .
		'</span> ]</a>';
		return $fragments;
	}
);
add_action(
	'woocommerce_before_single_product',
	function () {
		echo '<a class="news-back micro" href="' .
			esc_url( wc_get_page_permalink( 'shop' ) ) .
			'">' .
			jts_arrow( 'arrow-left' ) .
			' ALL PRODUCTS</a>';
	},
	5,
);
// WooCommerce renders product forms, stock checks, variations, downloads and payment gateways.
// No core cart/checkout templates are copied: plugin updates retain their current markup and hooks.
function jts_product_legacy_description( $content ) {
	if ( ! str_contains( $content, '[et_pb_' ) && ! str_contains( $content, '[/et_pb_' ) ) {
		return $content;
	}
	if ( get_post_type() !== 'product' ) {
		return $content;
	}
	$slug = get_post_field( 'post_name', get_the_ID() );
	foreach ( jts_data( 'products' ) as $p ) {
		if ( $p['slug'] === $slug ) {
			return jts_localize( $p['clean_description'] );
		}
	}
	return preg_replace( '~\[/?et_pb_[^\]]*\]~', '', $content );
}
add_filter( 'the_content', 'jts_product_legacy_description', 8 );
add_filter(
	'woocommerce_structured_data_product',
	function ( $data, $product ) {
		if ( ! empty( $data['description'] ) && str_contains( $data['description'], '[et_pb_' ) ) {
			$content = $data['description'];
			foreach ( jts_data( 'products' ) as $p ) {
				if ( $p['slug'] === $product->get_slug() ) {
					$content = $p['clean_description'];
					break;
				}
			}
			$data['description'] = wp_strip_all_tags(
				preg_replace( '~\[/?et_pb_[^\]]*\]~', '', $content ),
			);
		}
		return $data;
	},
	10,
	2,
);

/** Keep native purchase forms and tabs; relocate only the description. */
function jts_single_product_description() {
	global $product;
	if ( ! $product ) {
		return;
	}
	$content = (string) get_post_field( 'post_content', $product->get_id() );
	if ( trim( $content ) !== '' ) {
		$content = apply_filters( 'the_content', $content );
	} else {
		$content = apply_filters(
			'woocommerce_short_description',
			$product->get_short_description(),
		);
	}
	$has_content =
		trim( wp_strip_all_tags( $content ) ) !== '' ||
		str_contains( $content, '<img' ) ||
		str_contains( $content, '<iframe' );
	if ( ! $has_content ) {
		$content = apply_filters(
			'woocommerce_short_description',
			$product->get_short_description(),
		);
	}
	if (
		trim( wp_strip_all_tags( $content ) ) !== '' ||
		str_contains( $content, '<img' ) ||
		str_contains( $content, '<iframe' )
	) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Preserve native filtered product HTML, including supported embeds.
		echo '<div class="jts-product-description">' . $content . '</div>';
	}
}
add_action(
	'after_setup_theme',
	function () {
		remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20 );
		add_action( 'woocommerce_single_product_summary', 'jts_single_product_description', 7 );
	}
);
add_filter(
	'woocommerce_product_tabs',
	function ( $tabs ) {
		unset( $tabs['description'] );
		return $tabs;
	},
	98,
);

// Keep the standard product-summary extension points in the compact purchase panel.
add_action(
	'after_setup_theme',
	function () {
		remove_action( 'woocommerce_single_product_summary', 'jts_single_product_description', 7 );
		add_action( 'woocommerce_single_product_summary', 'jts_single_product_description', 15 );
	}
);
add_action(
	'woocommerce_single_product_summary',
	function () {
		echo '<details class="jts-payment-details"><summary>' .
			esc_html__( 'Payment & delivery', 'jahson-scientist' ) .
			'</summary><p>' .
			esc_html__(
				'Available payment and delivery options are shown at checkout.',
				'jahson-scientist',
			) .
			'</p></details>';
	},
	25,
);

/** Related items can come from any catalog category, including uncategorized items. */
function jts_catalog_related_products( $ids, $product_id, $args = array() ) {
	$limit             = max( 1, min( 24, (int) ( $args['limit'] ?? 4 ) ) );
	$exclude           = array_unique(
		array_merge(
			array( (int) $product_id ),
			array_map( 'intval', (array) ( $args['excluded_ids'] ?? array() ) ),
		),
	);
	$hide_out_of_stock = get_option( 'woocommerce_hide_out_of_stock_items' ) === 'yes';
	$query             = array(
		'status'  => 'publish',
		'limit'   => max( 24, $limit * 3 ),
		'exclude' => $exclude,
		'orderby' => 'rand',
		'return'  => 'objects',
	);
	$related           = array();
	foreach ( wc_get_products( $query ) as $candidate ) {
		$id = $candidate->get_id();
		if (
			in_array( $id, $exclude, true ) ||
			! $candidate->is_visible() ||
			( $hide_out_of_stock && ! $candidate->is_in_stock() )
		) {
			continue;
		}
		$related[] = $id;
		if ( count( $related ) >= $limit ) {
			break;
		}
	}
	return array_values( array_unique( $related ) );
}
add_filter( 'woocommerce_product_related_posts_force_display', '__return_true' );
add_filter( 'woocommerce_related_products', 'jts_catalog_related_products', 20, 3 );
