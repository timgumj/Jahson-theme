<?php
/**
 * Server-rendered event list, sharing its data path with the homepage shortcode.
 *
 * @package JahsonScientist
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit();
}
$limit = max( 1, min( 12, (int) ( $attributes['limit'] ?? 3 ) ) );
// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- The renderer escapes each event field and URL.
echo jts_live_events_shortcode( array( 'limit' => $limit ) );
