<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
add_action(
	'admin_menu',
	function () {
		add_theme_page(
			'Jahson Setup',
			'Jahson Setup',
			'manage_options',
			'jts-setup',
			'jts_setup_screen',
		);
	}
);
add_action(
	'after_switch_theme',
	function () {
		set_transient( 'jts_setup_notice', 1, DAY_IN_SECONDS );
	}
);
add_action(
	'admin_notices',
	function () {
		if ( current_user_can( 'manage_options' ) && get_transient( 'jts_setup_notice' ) ) {
			echo '<div class="notice notice-info"><p>Jahson theme activated. Existing content is unchanged. Open <a href="' .
			esc_url( admin_url( 'themes.php?page=jts-setup' ) ) .
			'">Appearance → Jahson Setup</a> to assign pages and import designs.</p></div>';
		}
	}
);
function jts_detect_page( $page ) {
	$id = jts_page_id( $page['key'] );
	if ( $id && get_post( $id ) ) {
		return $id;
	}
	if ( 'home' === $page['key'] && get_option( 'page_on_front' ) ) {
		return (int) get_option( 'page_on_front' );
	}
	$woo = array(
		'shop'       => 'woocommerce_shop_page_id',
		'basket'     => 'woocommerce_cart_page_id',
		'checkout'   => 'woocommerce_checkout_page_id',
		'my-account' => 'woocommerce_myaccount_page_id',
	);
	if ( isset( $woo[ $page['key'] ] ) && get_option( $woo[ $page['key'] ] ) ) {
		return (int) get_option( $woo[ $page['key'] ] );
	}
	$post = get_page_by_path( $page['slug'] );
	return $post ? $post->ID : 0;
}
function jts_backup_page( $id ) {
	$p         = get_post( $id );
	$history   = get_post_meta( $id, '_jts_backups', true );
	$history   = is_array( $history ) ? $history : array();
	$history[] = array(
		'time'     => current_time( 'mysql' ),
		'content'  => $p->post_content,
		'template' => get_post_meta( $id, '_wp_page_template', true ),
		'design'   => get_post_meta( $id, '_jts_design', true ),
		'class'    => get_post_meta( $id, '_jts_body_class', true ),
		'divi'     => get_post_meta( $id, '_et_pb_use_builder', true ),
	);
	update_post_meta( $id, '_jts_backups', array_slice( $history, -10 ) );
}
function jts_make_blocks( $markup ) {
	$sections = preg_split( '~(?=<(?:section|header)\b)~', $markup, -1, PREG_SPLIT_NO_EMPTY );
	$blocks   = array();
	// Preserve complex SVG/motion layouts as visually editable designed-section blocks.
	foreach ( $sections as $section ) {
		if ( ! trim( $section ) ) {
			continue;
		}
		$name = 'Designed section';
		if ( preg_match( '~<(h[12])[^>]*>(.*?)</\1>~s', $section, $m ) ) {
			$name = wp_strip_all_tags( $m[2] );
		}
		$attrs    = array(
			'markup' => $section,
			'label'  => $name,
		);
		$blocks[] = array(
			'blockName'    => 'jts/designed-section',
			'attrs'        => $attrs,
			'innerBlocks'  => array(),
			'innerHTML'    => $section,
			'innerContent' => array( $section ),
		);
	}
	return serialize_blocks( $blocks );
}
function jts_import_pages( $request ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return array( 'Import requires administrator permissions.' );
	}
	$map      = get_option( 'jts_page_map', array() );
	$selected = array_map( 'strval', (array) ( $request['selected'] ?? array() ) );
	$messages = array();
	$pending  = array();
	$used     = array();
	foreach ( jts_data( 'pages' ) as $candidate ) {
		if ( ! in_array( $candidate['key'], $selected, true ) ) {
			continue;
		}
		$assigned = absint( $request['pages'][ $candidate['key'] ] ?? jts_detect_page( $candidate ) );
		if ( $assigned && isset( $used[ $assigned ] ) ) {
			return array(
				'Nothing imported: the same existing page was assigned to more than one design. Choose a different page for each design.',
			);
		}
		if ( $assigned ) {
			$used[ $assigned ] = true;
		}
	}
	foreach ( jts_data( 'pages' ) as $page ) {
		$key = $page['key'];
		if ( ! in_array( $key, $selected, true ) ) {
			continue;
		}
		$id = absint( $request['pages'][ $key ] ?? jts_detect_page( $page ) );
		if ( $id && ( get_post_type( $id ) !== 'page' || ! current_user_can( 'edit_post', $id ) ) ) {
			$messages[] = 'Skipped invalid page assignment: ' . $page['title'];
			continue;
		}
		if ( ! $id ) {
			$id = wp_insert_post(
				array(
					'post_type'    => 'page',
					'post_title'   => $page['title'],
					'post_name'    => $page['slug'],
					'post_status'  => 'publish',
					'post_content' => '',
				),
				true,
			);
			if ( is_wp_error( $id ) ) {
				$messages[] = $id->get_error_message();
				continue;
			}
			$created = true;
		} else {
			$created = false;
		}
		$map[ $key ] = $id;
		$pending[]   = array( $page, $id, $created );
	}
	update_option( 'jts_page_map', $map );
	foreach ( $pending as [$page, $id, $created] ) {
		if ( ! $created && empty( $request['replace'] ) ) {
			$messages[] = 'Assigned without replacing content: ' . $page['title'];
			continue;
		}
		if ( ! $created ) {
			jts_backup_page( $id );
		}
		$markup  = jts_prepare_markup( $page['content'] );
		$markup  = str_replace( 'id="top"', 'id="hero"', $markup );
		$content = str_starts_with( $markup, '[' )
			? '<!-- wp:shortcode -->' . $markup . '<!-- /wp:shortcode -->'
			: jts_make_blocks( $markup );
		$result  = wp_update_post(
			wp_slash(
				array(
					'ID'           => $id,
					'post_content' => $content,
				)
			),
			true,
		);
		if ( is_wp_error( $result ) ) {
			$messages[] = $result->get_error_message();
			continue;
		}
		update_post_meta( $id, '_jts_design', 1 );
		update_post_meta( $id, '_jts_body_class', $page['class'] );
		update_post_meta( $id, '_wp_page_template', 'default' );
		update_post_meta( $id, '_et_pb_use_builder', 'off' );
		$messages[] = ( $created ? 'Created: ' : 'Applied design (backup saved): ' ) . $page['title'];
	}
	if ( ! empty( $request['assign'] ) ) {
		if ( ! empty( $map['home'] ) ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', (int) $map['home'] );
		}
		// Keep News as a normal editable page containing the dynamic news block.
		if ( (int) get_option( 'page_for_posts' ) === (int) ( $map['blog'] ?? -1 ) ) {
			update_option( 'page_for_posts', 0 );
		}
		foreach (
			array(
				'shop'       => 'shop',
				'basket'     => 'cart',
				'checkout'   => 'checkout',
				'my-account' => 'myaccount',
			)
			as $key => $option
		) {
			if ( ! empty( $map[ $key ] ) && class_exists( 'WooCommerce' ) ) {
				update_option( 'woocommerce_' . $option . '_page_id', (int) $map[ $key ] );
			}
		}
	}
	if ( ! empty( $request['news'] ) ) {
		$messages = array_merge( $messages, jts_import_news() );
	}
	if ( ! empty( $request['events'] ) ) {
		$messages = array_merge( $messages, jts_import_event_seeds() );
	}
	if ( ! empty( $request['products'] ) ) {
		$messages = array_merge( $messages, jts_import_product_seeds() );
	}
	if ( ! empty( $request['menu'] ) ) {
		jts_import_menu();
		$messages[] = 'Main menu assigned.';
	}
	delete_transient( 'jts_setup_notice' );
	flush_rewrite_rules( false );
	return $messages;
}
function jts_import_attachment( $relative, $parent_id = 0 ) {
	$filename = basename( (string) $relative );
	$existing = get_posts(
		array(
			'post_type'   => 'attachment',
			'post_status' => 'inherit',
			'meta_key'    => '_jts_bundled_asset',
			'meta_value'  => $filename,
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $existing ) {
		return $existing[0];
	}
	$file = get_template_directory() . '/assets/' . $filename;
	if ( ! is_file( $file ) ) {
		return 0;
	}
	$upload = wp_upload_bits( $filename, null, file_get_contents( $file ) );
	if ( ! empty( $upload['error'] ) ) {
		return 0;
	}
	$type = wp_check_filetype( $filename );
	$id   = wp_insert_attachment(
		array(
			'post_mime_type' => $type['type'],
			'post_title'     => pathinfo( $filename, PATHINFO_FILENAME ),
			'post_status'    => 'inherit',
		),
		$upload['file'],
		$parent_id,
		true,
	);
	if ( is_wp_error( $id ) ) {
		return 0;
	}
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $upload['file'] ) );
	update_post_meta( $id, '_jts_bundled_asset', $filename );
	return $id;
}
function jts_import_news() {
	$out = array();
	foreach ( jts_data( 'news' ) as $p ) {
		$old = get_page_by_path( $p['slug'], OBJECT, 'post' );
		if ( $old ) {
			$out[] = 'Reused existing news: ' . $p['title'];
			continue;
		}
		$id = wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'post',
					'post_status'  => 'publish',
					'post_name'    => $p['slug'],
					'post_title'   => $p['title'],
					'post_date'    => $p['date'],
					'post_content' => jts_make_blocks( jts_prepare_markup( $p['content'] ) ),
				)
			),
			true,
		);
		if ( is_wp_error( $id ) ) {
			$out[] = $id->get_error_message();
			continue;
		}
		$image = jts_import_attachment( $p['image'], $id );
		if ( $image ) {
			set_post_thumbnail( $id, $image );
		}
		$out[] = 'Imported news: ' . $p['title'];
	}
	return $out;
}
function jts_import_product_seeds() {
	if ( ! class_exists( 'WC_Product_Simple' ) ) {
		return array( 'Skipped catalogue: WooCommerce is not active.' );
	}
	$out = array();
	foreach ( jts_data( 'products' ) as $p ) {
		$old = get_page_by_path( $p['slug'], OBJECT, 'product' );
		if ( $old ) {
			$out[] = 'Reused existing product: ' . html_entity_decode( $p['name'] );
			continue;
		}
		$product = new WC_Product_Simple();
		$product->set_name( html_entity_decode( $p['name'] ) );
		$product->set_slug( $p['slug'] );
		$product->set_status( 'draft' );
		$product->set_description( jts_localize( $p['clean_description'] ) );
		$product->set_short_description( jts_localize( $p['clean_short'] ) );
		$product->set_regular_price(
			(string) ( (int) $p['prices']['regular_price'] /
				pow( 10, (int) $p['prices']['currency_minor_unit'] ) ),
		);
		$product->set_stock_status( $p['is_in_stock'] ? 'instock' : 'outofstock' );
		$categories = array();
		foreach ( $p['categories'] ?? array() as $cat ) {
			$term = term_exists( $cat['slug'], 'product_cat' );
			if ( ! $term ) {
				$term = wp_insert_term( $cat['name'], 'product_cat', array( 'slug' => $cat['slug'] ) );
			}
			if ( ! is_wp_error( $term ) ) {
				$categories[] = (int) ( is_array( $term ) ? $term['term_id'] : $term );
			}
		}
		$product->set_category_ids( $categories );
		$id    = $product->save();
		$image = jts_import_attachment( $p['local_image'], $id );
		if ( $image ) {
			$product->set_image_id( $image );
			$product->save();
		}
		update_post_meta( $id, '_jts_source_id', (int) $p['id'] );
		update_post_meta(
			$id,
			'_jts_import_review',
			'Draft only. Review product type, sizes, stock, tax, shipping and licensed downloadable files before publishing.',
		);
		$out[] = 'Created catalogue draft (review required): ' . html_entity_decode( $p['name'] );
	}
	return $out;
}
function jts_import_event_seeds() {
	if ( ! function_exists( 'tribe_create_event' ) ) {
		return array( 'Skipped events: The Events Calendar is not active.' );
	}
	$out       = array();
	$images    = array( 'event-0.jpg', 'event-1.jpg', 'event-2.jpg', 'event-3.jpg' );
	$locations = array(
		'Weyer · Venue to be announced',
		'Stadtsaal · Vienna',
		'Jo&Joe rooftop · Vienna',
		'syrnau · Zwettl',
	);
	foreach ( jts_data( 'events' ) as $i => $e ) {
		$old = get_page_by_path( $e['slug'], OBJECT, 'tribe_events' );
		if ( $old ) {
			$out[] = 'Reused existing event: ' . html_entity_decode( $e['title'] );
			continue;
		}
		$args = array(
			'post_title'     => html_entity_decode( $e['title'] ),
			'post_name'      => $e['slug'],
			'post_content'   => $e['description'],
			'post_status'    => 'publish',
			'EventStartDate' => substr( $e['start_date'], 0, 10 ),
			'EventEndDate'   => substr( $e['end_date'], 0, 10 ),
			'EventStartTime' => substr( $e['start_date'], 11 ),
			'EventEndTime'   => substr( $e['end_date'], 11 ),
			'EventTimezone'  => $e['timezone'],
			'EventAllDay'    => ! empty( $e['all_day'] ),
			'EventCost'      => $e['cost'],
			'EventURL'       => $e['website'],
		);
		if ( ! empty( $e['venue']['venue'] ) ) {
			$v             = $e['venue'];
			$args['Venue'] = array(
				'Venue'   => $v['venue'],
				'Address' => $v['address'] ?? '',
				'City'    => $v['city'] ?? '',
				'Country' => $v['country'] ?? '',
				'Zip'     => $v['zip'] ?? '',
				'Phone'   => $v['phone'] ?? '',
				'URL'     => $v['website'] ?? '',
			);
		}
		$id = tribe_create_event( $args );
		if ( ! $id || is_wp_error( $id ) ) {
			$out[] = 'Could not import event: ' . html_entity_decode( $e['title'] );
			continue;
		}
		update_post_meta( $id, '_jts_location', $locations[ $i ] );
		$img = jts_import_attachment( $images[ $i ], $id );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
		$out[] = 'Imported event: ' . html_entity_decode( $e['title'] );
	}
	return $out;
}
function jts_import_menu() {
	$name = 'Jahson Main';
	$menu = wp_get_nav_menu_object( $name );
	$id   = $menu ? $menu->term_id : wp_create_nav_menu( $name );
	if ( is_wp_error( $id ) ) {
		return;
	}
	foreach ( wp_get_nav_menu_items( $id ) ?: array() as $item ) {
		wp_delete_post( $item->ID, true );
	}
	foreach (
		array(
			'home'    => 'HOME',
			'music'   => 'MUSIC',
			'events'  => 'LIVE',
			'science' => 'SCIENCE',
			'shop'    => 'SHOP',
			'blog'    => 'NEWS',
			'contact' => 'CONTACT',
		)
		as $key => $label
	) {
		wp_update_nav_menu_item(
			$id,
			0,
			array(
				'menu-item-title'  => $label,
				'menu-item-url'    => jts_url( $key ),
				'menu-item-type'   => 'custom',
				'menu-item-status' => 'publish',
			)
		);
	}
	$locations            = get_theme_mod( 'nav_menu_locations', array() );
	$locations['primary'] = $id;
	set_theme_mod( 'nav_menu_locations', $locations );
}
add_action(
	'admin_post_jts_import',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'jts_import' );
		$input    = wp_unslash( $_POST );
		$messages = jts_import_pages( $input );
		set_transient( 'jts_import_result_' . get_current_user_id(), $messages, MINUTE_IN_SECONDS * 10 );
		wp_safe_redirect( admin_url( 'themes.php?page=jts-setup&done=1' ) );
		exit();
	}
);
add_action(
	'admin_post_jts_restore',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		$id = absint( $_POST['page_id'] ?? 0 );
		check_admin_referer( 'jts_restore_' . $id );
		if ( ! current_user_can( 'edit_post', $id ) ) {
			wp_die( 'Not allowed.' );
		}
		$history = get_post_meta( $id, '_jts_backups', true );
		if ( is_array( $history ) && $history ) {
			$backup = end( $history );
			$result = wp_update_post(
				wp_slash(
					array(
						'ID'           => $id,
						'post_content' => $backup['content'],
					)
				),
				true,
			);
			if ( is_wp_error( $result ) || ! $result ) {
				wp_die( 'Could not restore the page. The backup has been retained.' );
			}
			array_pop( $history );
			update_post_meta( $id, '_wp_page_template', $backup['template'] );
			update_post_meta( $id, '_jts_design', $backup['design'] );
			update_post_meta( $id, '_jts_body_class', $backup['class'] );
			update_post_meta( $id, '_jts_backups', $history );
			update_post_meta( $id, '_et_pb_use_builder', $backup['divi'] ?? '' );
		}
		wp_safe_redirect( admin_url( 'themes.php?page=jts-setup&restored=1' ) );
		exit();
	}
);
function jts_setup_screen() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$all = get_pages( array( 'post_status' => array( 'publish', 'draft', 'private' ) ) );
	?>
	<div class="wrap"><h1>Jahson Setup</h1><p>Assign each design to a WordPress page, then apply the selected designs. Existing IDs, slugs, dates and SEO metadata are preserved. Replacing content saves a backup (last 10 per page). Activation alone never imports or replaces content.</p>
	<p><strong>Plugins:</strong> WooCommerce: 
	<?php
	echo class_exists( 'WooCommerce' )
	? 'active'
	: 'not active';
	?>
	· The Events Calendar: 
	<?php
	echo function_exists( 'tribe_get_events' )
	? 'active'
	: 'not active';
	?>
	. Install and activate these plugins separately. Use a staging copy of the current site to retain products, downloads, events and store settings.</p>
	<?php
	$messages = get_transient( 'jts_import_result_' . get_current_user_id() );
	if ( $messages ) {
		echo '<div class="notice notice-success"><ul>';
		foreach ( $messages as $message ) {
			echo '<li>' . esc_html( $message ) . '</li>';
		}
		echo '</ul></div>';
		delete_transient( 'jts_import_result_' . get_current_user_id() );
	}
	if ( isset( $_GET['restored'] ) ) {
		echo '<div class="notice notice-success"><p>Previous page content restored.</p></div>';
	}
	?>
	<form method="post" action="
	<?php
	echo esc_url(
		admin_url( 'admin-post.php' ),
	);
	?>
"><input type="hidden" name="action" value="jts_import"><?php wp_nonce_field( 'jts_import' ); ?>
	<table class="widefat striped"><thead><tr><th>Apply</th><th>Design</th><th>Assigned page</th></tr></thead><tbody>
	<?php
	foreach ( jts_data( 'pages' ) as $page ) {
		$assigned = jts_detect_page( $page );
		?>
		<tr><td><input type="checkbox" checked name="selected[]" value="
		<?php
		echo esc_attr(
			$page['key'],
		);
		?>
	" aria-label="
		<?php
		echo esc_attr(
			'Import ' . $page['title'],
		);
		?>
	"></td><td><?php echo esc_html( $page['title'] ); ?><br><code>
		<?php
		echo esc_html(
			$page['key'],
		);
		?>
</code></td><td><select name="pages[
		<?php
		echo esc_attr(
			$page['key'],
		);
		?>
]"><option value="0">Create new page</option>
		<?php foreach ( $all as $existing ) { ?>
		<option value="<?php echo (int) $existing->ID; ?>" 
			<?php
			selected(
				$assigned,
				$existing->ID,
			);
			?>
						>
			<?php
			echo esc_html(
				$existing->post_title . ' — /' . $existing->post_name . '/ (#' . $existing->ID . ')',
			);
			?>
</option><?php } ?></select></td></tr>
		<?php
	}
	?>
</tbody></table>
	<p><label><input type="checkbox" name="replace" value="1"> Apply designs to assigned existing pages; save their current content as backups first.</label></p>
	<p><label><input type="checkbox" name="assign" value="1" checked> Set Home as the front page and assign the Shop, Basket, Checkout and My Account pages to WooCommerce.</label></p>
	<p><label><input type="checkbox" name="menu" value="1" checked> Create/refresh the theme’s “Jahson Main” menu and assign it. Other menus are not deleted.</label></p>
	<p><label><input type="checkbox" name="news" value="1" checked> Import the three news articles if they do not exist (existing posts remain untouched).</label></p>
	<p><label><input type="checkbox" name="events" value="1"> Import the four event examples if missing. Leave off on a staging copy with existing events.</label></p>
	<p><label><input type="checkbox" name="products" value="1"> Import the 11 product examples as <strong>drafts</strong> if missing. Existing products are never replaced. Paid download files, orders and payment credentials are not included.</label></p>
	<?php submit_button( 'Apply selected designs & assignments' ); ?></form>
	<h2>Restore previous page content</h2><p>Use these after an import if you need to undo a page replacement. Custom fields and SEO data were not changed.</p>
	<?php
	foreach ( array_unique( array_values( get_option( 'jts_page_map', array() ) ) ) as $id ) {

		$backups = get_post_meta( $id, '_jts_backups', true );
		if ( ! $backups ) {
			continue;
		}
		?>
		<form style="display:inline-block;margin:0 12px 12px 0" method="post" action="
		<?php
		echo esc_url(
			admin_url( 'admin-post.php' ),
		);
		?>
	"><input type="hidden" name="action" value="jts_restore"><input type="hidden" name="page_id" value="<?php echo (int) $id; ?>">
		<?php
		wp_nonce_field(
			'jts_restore_' . $id,
		);
		?>
	<button class="button">Restore 
		<?php
		echo esc_html(
			get_the_title( $id ),
		);
		?>
</button></form>
		<?php
	}
	?>
	<h2>Editing</h2><p>Pages → Edit opens Gutenberg. “Jahson Designed Section” blocks provide a visual preview: click text to edit it and click an image to replace it. Use the block toolbar for desktop/tablet/mobile preview or HTML editing. Live event/news/product lists are generated from their plugins and are edited in Events, Posts and Products.</p>
	</div>
	<?php
}
