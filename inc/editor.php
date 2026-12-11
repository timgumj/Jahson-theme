<?php
/**
 * Gutenberg metadata registration and section editor assets.
 *
 * @package JahsonScientist
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
function jts_register_blocks() {
	wp_register_script(
		'jts-section-editor',
		jts_asset( 'section-editor.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
		JTS_VERSION,
		true,
	);
	wp_register_script(
		'jts-event-list-editor',
		jts_asset( 'events-block.js' ),
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render' ),
		JTS_VERSION,
		true,
	);
	register_block_type( get_template_directory() . '/blocks/designed-section' );
	register_block_type( get_template_directory() . '/blocks/event-list' );
	register_block_pattern_category(
		'jahson',
		array(
			'label' => __( 'Jahson — complete pages', 'jahson-scientist' ),
		)
	);
	foreach ( jts_data( 'pages' ) as $page ) {
		if ( empty( $page['content'] ) ) {
			continue;
		}
		register_block_pattern(
			'jahson/' . sanitize_title( $page['key'] ),
			array(
				'title'      => 'Jahson — ' . $page['title'],
				'categories' => array( 'jahson' ),
				'content'    => jts_make_blocks( jts_prepare_markup( $page['content'] ) ),
			)
		);
	}
}
add_action( 'init', 'jts_register_blocks' );
function jts_editor_assets() {
	wp_enqueue_media();
	wp_enqueue_script( 'jts-section-editor' );
	wp_enqueue_script( 'jts-event-list-editor' );
	wp_localize_script(
		'jts-section-editor',
		'JTS_EDITOR',
		array(
			'assets'     => get_template_directory_uri() . '/assets/',
			'typography' => jts_display_font_css() . jts_typography_css(),
			'home'       => home_url( '/' ),
			'block'      => jts_block_metadata( 'designed-section' ),
			'css'        => array(
				'site.css',
				'home.css',
				'music.css',
				'news.css',
				'events.css',
				'contact.css',
				'science-page.css',
				'commerce.css',
				'wordpress.css',
				'refinements.css',
			),
		)
	);
	wp_localize_script(
		'jts-event-list-editor',
		'JTS_EVENTS_BLOCK',
		jts_block_metadata( 'event-list' ),
	);
	wp_enqueue_style( 'jts-editor', jts_asset( 'editor.css' ), array(), JTS_VERSION );
	wp_add_inline_style( 'jts-editor', jts_display_font_css() );
}
add_action( 'enqueue_block_editor_assets', 'jts_editor_assets' );
function jts_block_metadata( $name ) {
	$file = get_template_directory() . '/blocks/' . sanitize_key( $name ) . '/block.json';
	$data = is_readable( $file ) ? json_decode( file_get_contents( $file ), true ) : array();
	return is_array( $data ) ? $data : array();
}
