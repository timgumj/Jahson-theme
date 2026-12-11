# Development and verification

## Local WordPress

Use Local, wp-env, Docker or an equivalent disposable WordPress setup with PHP 8.1+, MySQL/MariaDB and WordPress 6.6+. Clone this repository as `wp-content/themes/jahson-scientist`. Install and activate WooCommerce, The Events Calendar and MC4WP, then activate the theme.

```sh
npm ci
composer install
npm run check
composer lint
```

For an isolated demo database ONLY, seed starter pages and a long-description product fixture:

```sh
JTS_ALLOW_DEMO_IMPORT=1 wp eval-file tools/seed-demo.php
```

This command is explicitly opt-in because it creates page assignments, sets the front page, creates a menu and seeds articles. Never run it against the client site. The fixture product is a test product, not a real sale item.

## Tests

```sh
# Real WordPress bootstrap; creates and removes its own page fixture.
JTS_WP_PATH=/absolute/path/to/wordpress composer test

# Run WordPress locally, seed the disposable demo above, then:
npx playwright install firefox
JTS_BASE_URL=http://127.0.0.1:8088 npm run test:browser
```

Browser projects cover desktop (1280×720), tablet (820×1180) and mobile (390×844) in Firefox. Assertions cover modal navigation, product description layout, keyboard access with reduced motion and a scoped serious/critical axe scan of the open menu. This is not a claim of whole-site WCAG conformance or Safari/Chrome coverage.

`npm run format` formats source JS/SCSS/JSON/docs. PHP follows WordPress coding standards via `composer format`; formatting may return a nonzero status when it fixed files. `composer lint` is the authoritative PHP style check.

## Build and package

Edit `src/styles/` and `src/scripts/`, then run `npm run build`. Commit the source and regenerated assets together. Do not edit compiled assets directly.

`npm run package` creates an installable ZIP with runtime PHP, compiled assets, block metadata, bundled designs and notices. It excludes dependencies, tests, local configuration and development source. The root theme folder is always `jahson-scientist` so updates retain the existing installation identity.

For the licensed client installation only, place the original font at `assets/local/gt-cb.ttf`, then run `python3 tools/package-theme.py --with-local-font`. That path is ignored by Git and excluded from public packages by default.

## Release checklist

Run source checks, PHP integration assertions and browser tests. Review a staging copy with real products, variable/downloadable products, checkout sandbox, event timezones, MC4WP confirmation and form success/error states. Clear caches after installing the update. Keep a database/files backup; never reimport designs merely to update CSS or JavaScript.
