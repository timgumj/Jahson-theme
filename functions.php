<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
define( 'JTS_VERSION', '1.3.1' );
foreach (
	array(
		'core',
		'content',
		'commerce',
		'events',
		'editor',
		'setup',
		'typography',
		'newsletter',
		'refinements',
	)
	as $module
) {
	require_once get_template_directory() . '/inc/' . $module . '.php';
}
