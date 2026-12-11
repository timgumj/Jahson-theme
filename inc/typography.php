<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
/** Shared typography controls; blank display sizes preserve the fluid design. */
function jts_type_groups() {
	return array(
		'copy'         => array(
			'Body paragraphs / blog / events / products',
			':where(main p:not(.micro):not(.micro p):not(.price):not(.single-price):not(.album-source-note)), .article-copy, .event-copy, .jts-product-description, .product-description, .product-short, .jts-standard, .woocommerce .woocommerce-tabs .panel, .woocommerce-product-details__short-description',
			array( 14, 12, 12 ),
		),
		'album'        => array(
			'Album credits / science body / homepage science copy',
			'.album-copy > p:not(.micro), .science-copy, .science-copy > p:not(.science-lead):not(.micro), .science .copy, .science .copy p',
			array( 14, 12, 12 ),
		),
		'lead'         => array(
			'Large lowercase introductions / quotations',
			'.music-notes blockquote, .science-hero-bottom > p, .science-copy .science-lead, .science-practice-copy > p:not(.micro), .newsletter-copy > p, .event-intro > p',
			array( 20, 18, 16 ),
		),
		'labels'       => array(
			'Small labels / metadata',
			'.micro, .album-meta, .event-status, .news-article-meta, .product_meta, .artwork-name, .release-name',
			array( '', '', '' ),
		),
		'buttons'      => array(
			'Buttons / action links',
			'main button, .text-link, .commerce-button, .woocommerce .button, .news-back, .album-back, .menu-social',
			array( 11, 10, 10 ),
		),
		'header'       => array(
			'Header navigation / brand / basket',
			'.unified-header, .unified-header .header-brand, .unified-header .menu-toggle, .unified-header .header-shop, .unified-header .header-cart',
			array( 13, 9, 11 ),
		),
		'mode'         => array( 'Normal / Hype mode label', '.unified-header .mode-switch', array( 9, 8, 10 ) ),
		'menu'         => array( 'Large dropdown menu links', '.menu#menu nav a', array( '', '', '' ) ),
		'footer'       => array( 'Footer links / copyright', 'footer, footer a, footer span', array( 10, 9, 9 ) ),
		'hero'         => array( 'Homepage hero title', '.hero .wordmark', array( '', '', '' ) ),
		'release'      => array( 'Curved Latest Releases display', '.release-curve text', array( '', '', '' ) ),
		'letter'       => array( 'Homepage animated letter', '.hero .symbol', array( '', '', '' ) ),
		'display'      => array(
			'Large section / page display headings',
			'main h1:not(.product_title):not(.album-title):not(.news-article-title):not(.wordmark):not(.event-heading h1), main h2:not(.news-card-title):not(.event-card-info h2):not(.related h2):not(.upsells h2):not(.article-copy h2):not(.event-copy h2), .album-section-title',
			array( '', '', '' ),
		),
		'albumtitle'   => array( 'Individual album title', '.album-title', array( '', '', '' ) ),
		'articletitle' => array(
			'Individual blog / event title',
			'.news-article-title, .event-heading h1',
			array( '', '', '' ),
		),
		'cards'        => array(
			'Blog / event / product card titles',
			'.news-card .news-card-title, .event-card-info h2, .woocommerce ul.products li.product .woocommerce-loop-product__title, .shop-item .product-meta h3',
			array( '', '', '' ),
		),
		'producttitle' => array(
			'Single product title',
			'.woocommerce div.product.jts-product-stage .product_title',
			array( 14, 14, 12 ),
		),
		'price'        => array(
			'Product prices',
			'.woocommerce div.product.jts-product-stage p.price, .woocommerce div.product.jts-product-stage span.price, .shop-product .product-meta > span',
			array( '', '', '' ),
		),
		'lists'        => array(
			'Music / event list titles',
			'.show-row .venue, .music-index-row > span:first-child, .track',
			array( '', '', '' ),
		),
		'subhead'      => array(
			'Article subheadings / related headings',
			'.article-copy h2, .article-copy h3, .event-copy h2, .event-copy h3, .woocommerce .related > h2, .woocommerce .upsells > h2',
			array( '', '', '' ),
		),
		'contact'      => array( 'Contact email', '.contact-email', array( 20, 18, 16 ) ),
	);
}
function jts_type_sanitize( $input ) {
	$input = is_array( $input ) ? $input : array();
	if ( ! empty( $input['reset'] ) ) {
		return array();
	}
	$out = array();
	foreach ( jts_type_groups() as $key => $group ) {
		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
			$value = $input[ $key ][ $device ] ?? '';
			if ( '' !== $value && is_numeric( $value ) ) {
				$out[ $key ][ $device ] = max( 6, min( 800, (float) $value ) );
			}
		}
	}
	foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
		$v = $input['leading'][ $device ] ?? '';
		if ( is_numeric( $v ) ) {
			$out['leading'][ $device ] = max( 1.1, min( 2.5, (float) $v ) );
		}
	}
	foreach ( array( 'body', 'display', 'accent' ) as $family ) {
		$v = $input['families'][ $family ] ?? '';
		if ( in_array( $v, array( 'mono', 'display', 'system', 'marker' ), true ) ) {
			$out['families'][ $family ] = $v;
		}
	}
	return $out;
}
add_action(
	'admin_init',
	function () {
		register_setting(
			'jts_typography',
			'jts_typography',
			array(
				'type'              => 'array',
				'sanitize_callback' => 'jts_type_sanitize',
				'default'           => array(),
			)
		);
	}
);
add_action(
	'admin_menu',
	function () {
		add_theme_page(
			'Jahson Typography',
			'Typography',
			'edit_theme_options',
			'jts-typography',
			'jts_typography_admin',
		);
	}
);
// The Settings API uses this same capability when saving options.php.
add_filter(
	'option_page_capability_jts_typography',
	function () {
		return 'edit_theme_options';
	}
);
function jts_typography_admin() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		return;
	}
	$saved = get_option( 'jts_typography', array() );
	?><div class="wrap"><h1>Jahson Typography</h1><p>Global font controls for the whole website. Desktop: 1025px and above. Tablet: 701–1024px. Mobile: 700px and below. Sizes are in pixels.</p><p>Leave a display-size field blank to keep its original responsive/fluid sizing. Smaller text fields show the new defaults. Settings do not rewrite your pages or products.</p><?php settings_errors(); ?><form method="post" action="options.php">
	<?php
	settings_fields(
		'jts_typography',
	);
	?>
<h2>Font families</h2><p>GT CB is the display font; Roboto Mono is the text font; Permanent Marker is the hero letter font.</p>
	<?php
	foreach (
	array(
		'body'    => 'Body, labels and buttons',
		'display' => 'Display headings and menu',
		'accent'  => 'Animated hero letter',
	)
	as $key => $label
	) {
		?>
		<label style="display:inline-block;margin:0 24px 16px 0">
		<?php
		echo esc_html(
			$label,
		);
		?>
	<select name="jts_typography[families][
		<?php
		echo esc_attr(
			$key,
		);
		?>
]"><option value="">Theme default</option>
		<?php
		foreach (
		array(
			'mono'    => 'Roboto Mono',
			'display' => 'GT CB',
			'system'  => 'System sans-serif',
			'marker'  => 'Permanent Marker',
		)
		as $v => $name
		) {
			?>
	<option value="<?php echo esc_attr( $v ); ?>" 
			<?php
			selected(
				$saved['families'][ $key ] ?? '',
				$v,
			);
			?>
					><?php echo esc_html( $name ); ?></option><?php } ?></select></label><?php } ?>
<h2>Responsive sizes</h2><table class="widefat striped" style="max-width:1000px"><thead><tr><th>Text role</th><th>Desktop px</th><th>Tablet px</th><th>Mobile px</th></tr></thead><tbody>
	<?php foreach ( jts_type_groups() as $key => $group ) { ?>
		<tr><th scope="row"><?php echo esc_html( $group[0] ); ?></th>
		<?php
		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $i => $device ) {
			$value = $saved[ $key ][ $device ] ?? $group[2][ $i ];
			?>
	<td><input aria-label="
			<?php
			echo esc_attr(
				$group[0] . ' ' . $device,
			);
			?>
" type="number" min="6" max="800" step="0.5" style="width:90px" placeholder="Fluid" name="jts_typography[
			<?php
			echo esc_attr(
				$key,
			);
			?>
	][<?php echo esc_attr( $device ); ?>]" value="<?php echo esc_attr( $value ); ?>"></td>
			<?php
		}
		?>
	</tr><?php } ?>
<tr><th scope="row">Paragraph line height (multiplier)</th>
	<?php foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) { ?>
	<td><input aria-label="
		<?php
		echo esc_attr(
			'Paragraph line height ' . $device,
		);
		?>
" type="number" min="1.1" max="2.5" step="0.05" style="width:90px" name="jts_typography[leading][
		<?php
		echo esc_attr(
			$device,
		);
		?>
	]" value="<?php echo esc_attr( $saved['leading'][ $device ] ?? 1.6 ); ?>"></td><?php } ?></tr>
</tbody></table>
	<?php
	submit_button(
		'Save typography',
	);
	?>
				<p><button class="button" type="submit" name="jts_typography[reset]" value="1">Reset all typography to theme defaults</button></p></form><p>After saving, clear any page/CDN cache and refresh the frontend. The reset button restores this theme version’s defaults; it does not change page content. Display sizes override the original fluid sizes only when you enter a number.</p></div>
	<?php
}
function jts_typography_css() {
	$saved = get_option( 'jts_typography', array() );
	$css   = '';
	foreach ( array( 'desktop', 'tablet', 'mobile' ) as $i => $device ) {
		$rules = ':root{';
		foreach ( jts_type_groups() as $key => $group ) {
			$v = $saved[ $key ][ $device ] ?? $group[2][ $i ];
			if ( '' !== $v ) {
				$rules .= '--jts-type-' . $key . ':' . (float) $v . 'px;';
			}
		}
		$rules .= '--jts-type-leading:' . (float) ( $saved['leading'][ $device ] ?? 1.6 ) . ';}';
		foreach ( jts_type_groups() as $key => $group ) {
			$v = $saved[ $key ][ $device ] ?? $group[2][ $i ];
			if ( '' !== $v ) {
				$rules .= $group[1] . '{font-size:var(--jts-type-' . $key . ')!important;}';
			}
		}
		$rules .=
			':where(main p:not(.micro):not(.micro p):not(.price):not(.single-price):not(.album-source-note)), .album-copy p:not(.micro), .article-copy, .event-copy, .science-copy, .jts-product-description, .woocommerce .woocommerce-tabs .panel{line-height:var(--jts-type-leading)!important;}';
		$rules .=
			'.jts-product-description :is(p,li), .article-copy :is(p,li), .event-copy :is(p,li){font-size:var(--jts-type-copy)!important;line-height:var(--jts-type-leading)!important;}';
		$css   .=
			( 'desktop' === $device
				? '@media(min-width:1025px){'
				: ( 'tablet' === $device
					? '@media(min-width:701px) and (max-width:1024px){'
					: '@media(max-width:700px){' ) ) .
			$rules .
			'}';
	}
	$families = array(
		'mono'    => '"Roboto Mono",monospace',
		'display' => '"GT CB",Impact,sans-serif',
		'system'  => 'Arial,Helvetica,sans-serif',
		'marker'  => '"Permanent Marker",cursive',
	);
	foreach (
		array(
			'body'    =>
				'body, main p, .micro, button, input, select, textarea, .text-link, .unified-header, footer',
			'display' =>
				'h1,h2,h3,h4,.menu#menu nav a,.show-row .venue,.music-index-row > span:first-child,.track',
			'accent'  => '.hero .symbol',
		)
		as $key => $selectors
	) {
		$v = $saved['families'][ $key ] ?? '';
		if ( isset( $families[ $v ] ) ) {
			$css .= $selectors . '{font-family:' . $families[ $v ] . '!important;}';
		}
	}
	return $css;
}
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_add_inline_style( 'jts-refinements', jts_typography_css() );
	},
	30,
);
