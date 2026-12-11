# Architecture

This is a classic PHP theme enhanced with Gutenberg and `theme.json`, rather than a full-site-editing theme. WordPress owns routing, posts, metadata and user permissions. Plugins own commerce, events and subscription processing.

## Request lifecycle

`functions.php` loads focused modules from `inc/`. `after_setup_theme` declares theme support and menu locations. `init` registers metadata-based blocks and complete-page patterns. `wp_enqueue_scripts` loads compiled styles and scripts. PHP templates call the normal WordPress header, loop and footer functions.

The front page and imported content use `jts/designed-section` blocks: saved HTML preserves the bespoke SVG, typography and animation structure. Its editor provides a sandboxed visual preview, text/image editing, responsive previews and an HTML escape hatch. This is intentionally a section-level editing model; it does not pretend every layout is an independent core block. Existing block names and attributes remain compatible.

The `jts/event-list` block is dynamic: its `block.json` defines an event count and `render.php` delegates to the same escaped event-list renderer as the homepage shortcode. The editor uses server-side rendering so saved content does not freeze dates or event availability.

## Data boundaries

- **Pages:** native WordPress pages, assigned through `jts_page_map`. Bundled JSON supplies starter designs, not a second CMS.
- **Shop:** the native WooCommerce archive query supplies results, pagination, sorting and filtering. Single products retain native add-to-cart and purchase hooks. Orders, downloads, stock, taxes and checkout remain WooCommerce responsibilities.
- **Events:** The Events Calendar's `tribe_events` records and APIs. It is not Event Organiser: the implementation uses The Events Calendar integration.
- **News:** ordinary posts; no duplicate article datastore.
- **Newsletter:** existing MC4WP forms through its shortcode and filters. No custom API key storage, subscriber database or delivery mechanism. A Contact-specific Name field can be added without modifying other form instances.

## Frontend source

SCSS entries compile to `assets/*.css`. Component refinements are split into content, events, catalog, navigation, home and newsletter partials. The order is deliberate because this preserves the existing design's cascade. JavaScript entry points bundle with esbuild; reusable animation math and navigation logic live in `src/scripts/lib/`. Menu/header behavior is shared. Music interactions load on Music; release/hero interactions load on the front page.

`theme.json` exposes editor colors, font families and layout widths. The typography settings screen supplies responsive CSS variables for the existing design. It does not modify content or overwrite plugin settings.

## Security and migration

Settings use WordPress Settings API sanitizers. Import/restore actions require capabilities and nonces. Existing-page edits also require permission for that page. Replacements save content and design metadata before applying the design; failed restores retain their backup. Product example imports are optional drafts and never include payment credentials or paid download files.

Rich HTML is retained where WordPress/blocks/plugins intentionally render markup; scalar URLs, attributes and labels are escaped at their output boundaries. The visual-editor iframe validates its message source and instance token. Do not grant editor access to untrusted users or treat bundled HTML as a general-purpose untrusted input format.
