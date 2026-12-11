# Jahson the Scientist — custom WordPress theme

A bespoke artist website combining editorial typography, scroll-driven music discovery, a WooCommerce store, live events and newsletter signup. Built with PHP templates, Gutenberg, SCSS and vanilla JavaScript; no page builder.

[Live client website](https://jahsonthescientist.com/) · [Architecture](docs/architecture.md) · [Local setup](docs/development.md) · [Implementation case study](docs/case-study.md) · [Test evidence](TEST-RESULTS.md)

![Jahson WordPress theme](docs/media/jahson-theme.webp)

## Start reviewing here

| Concern                                             | Implementation                                                                                                         |
| --------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------- |
| WordPress lifecycle and assets                      | [`functions.php`](functions.php), [`inc/core.php`](inc/core.php)                                                       |
| Editable designs and live data blocks               | [`blocks/`](blocks/), [`inc/editor.php`](inc/editor.php)                                                               |
| Native product queries, purchase hooks and basket   | [`inc/commerce.php`](inc/commerce.php), [`woocommerce/`](woocommerce/)                                                 |
| Nonce-protected import, page assignment and backups | [`inc/setup.php`](inc/setup.php)                                                                                       |
| Accessible menu and reduced-motion gallery          | [`src/scripts/lib/navigation.js`](src/scripts/lib/navigation.js), [`src/scripts/releases.js`](src/scripts/releases.js) |
| Responsive component styles                         | [`src/styles/`](src/styles/)                                                                                           |
| Newsletter adapter and typography controls          | [`inc/newsletter.php`](inc/newsletter.php), [`inc/typography.php`](inc/typography.php)                                 |

## Install

Use a staging copy first. PHP 8.1+ and WordPress 6.6+ are required. Install WooCommerce, The Events Calendar and MC4WP separately for their respective features.

1. Download the **installable-theme** artifact from a successful [Theme quality workflow run](https://github.com/timgumj/Jahson-theme/actions), extract its inner theme ZIP, or build it using the commands below. GitHub's automatic source ZIP includes development files and is not the recommended upload package.
2. In WordPress, choose **Appearance → Themes → Add New → Upload Theme** and upload the theme ZIP. Activate it. Activation does not import content.
3. Open **Appearance → Jahson Setup**. Assign designs to pages and review the optional import choices. Replacing existing content requires selecting the replacement checkbox; backups retain the last ten replacements.
4. Open **Appearance → Newsletter** and choose the existing MC4WP form. The connection, audience, confirmation and delivery remain managed by MC4WP/Mailchimp.
5. Set the primary menu and review **Appearance → Jahson Typography** for responsive text sizes. Keep existing WooCommerce payment and download settings.

The repository includes an open-source display-font fallback. See [asset rights and local font configuration](ASSETS.md). The live client site may use its licensed original font and may be running a different release.

## Develop

```sh
npm ci
composer install
npm run check
composer lint
npm run package
```

The installable archive is `dist/jahson-scientist-1.3.1.zip`. Node 22+, Composer 2 and Python 3 are needed for development/packaging; none is required on the production server. Compiled assets are committed so WordPress can load the theme without running a build.

Use `npm run build` after editing `src/`. Integration and browser test instructions are in [development.md](docs/development.md). GitHub Actions runs source checks and a disposable WordPress integration/browser suite.

## Project context

Created for Jahson the Scientist, translating a supplied editorial website reference into a custom artist experience and iterating with client feedback. The project includes design adaptation, responsive layouts, animation, content migration and WordPress/plugin integration. It was developed with AI assistance; the case study explains the implementation decisions and validation rather than presenting a fabricated development history.

Code is GPL-2.0-or-later. Client photography, artwork and branding retain their owners' rights; see [ASSETS.md](ASSETS.md).
