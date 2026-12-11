# Jahson the Scientist

**Custom WordPress development for an independent artist — music, live events, editorial content and commerce.**

[View the live website ↗](https://jahsonthescientist.com/) · [Implementation case study](docs/case-study.md) · [Architecture](docs/architecture.md) · [Code walkthrough](#inside-the-implementation)

![Jahson the Scientist — project identity](screenshot.png)

## The brief

Create a distinctive artist website with large editorial typography, expressive motion and a straightforward WordPress editing workflow. Bring music, artwork, performances, news and shopping into one coherent experience while preserving the existing site's content and plugin integrations.

**My role:** design adaptation, responsive frontend implementation, custom WordPress theme development, Gutenberg editing, plugin integration and migration tooling. Built by **Julius Timgum / ZORA Web Design**, with AI-assisted development and review. The visual direction was adapted from a client-supplied reference; [asset and design attribution](ASSETS.md) is documented separately.

**Stack:** PHP · WordPress · Gutenberg · theme.json · SCSS · vanilla JavaScript · WooCommerce · The Events Calendar · MC4WP · esbuild · GitHub Actions

## An interactive artist experience

Oversized headings, textured typography and a one-letter hero loop establish the visual identity. A scroll-driven releases gallery reveals music and artwork, then settles into a browsable collection. Desktop hover previews make music and event lists more visual; touch layouts use direct navigation instead.

The shared navigation handles keyboard focus, Escape and focus restoration. Reduced-motion mode exposes the releases as a settled gallery with usable keyboard links. Hype Mode changes the treatment of images and video while retaining the surrounding interface.

[Explore the interaction code →](src/scripts/) · [Responsive styles →](src/styles/)

## A store built around WooCommerce

The product presentation is custom; purchasing remains native. WooCommerce owns product records, variations, stock, basket state, checkout, orders and downloads. The catalog uses its prepared archive query rather than running a competing product query.

A product-layout regression became a specific engineering case study: inherited paragraph styles split descriptions into apparent columns. The fix scopes card styles, restores normal text flow and adds browser assertions for full-width prose and price alignment. Basket feedback is also checked against the fixed header.

[WooCommerce integration →](inc/commerce.php) · [Product template →](woocommerce/content-single-product.php) · [Regression tests →](tests/browser/theme.spec.mjs)

## Editing without a page builder

![Jahson registered as a custom theme in WordPress](docs/media/jahson-theme.webp)

_The custom theme inside WordPress. Page content, products, events and newsletter forms remain managed through their respective WordPress screens._

The **Jahson Designed Section** block preserves the bespoke layout while providing visual previews, direct text editing and labelled media controls. Section images, backgrounds and video posters can be replaced through the Media Library without editing HTML. Existing blocks retain their identifiers and saved content format.

A separate **Jahson Event List** block is server-rendered, so it displays current event records instead of saving dates into the page. Typography controls expose desktop, tablet and mobile text sizes. Newsletter placements render existing MC4WP forms and retain their connection and confirmation handling.

[Gutenberg blocks →](blocks/) · [Section editor →](src/scripts/section-editor.js) · [Editing guide →](docs/newsletter-and-editing.md)

## Migrating an existing website

Theme activation does not import content. The setup screen assigns designs to WordPress pages, preserves page IDs and unrelated metadata, and makes replacement an explicit choice. Replacement saves a restorable backup; duplicate page assignments are rejected. Product examples are optional drafts and never include paid download files or payment credentials.

This keeps a theme update separate from a content migration and lets the work be reviewed on staging first.

[Importer and restore handling →](inc/setup.php)

## Inside the implementation

| Review area                                       | Starting point                                                         |
| ------------------------------------------------- | ---------------------------------------------------------------------- |
| Theme lifecycle, URL resolution and asset loading | [`functions.php`](functions.php), [`inc/core.php`](inc/core.php)       |
| Gutenberg metadata and server-rendered blocks     | [`blocks/`](blocks/), [`inc/editor.php`](inc/editor.php)               |
| Keyboard navigation and modal behavior            | [`src/scripts/lib/navigation.js`](src/scripts/lib/navigation.js)       |
| Scroll animation as testable, reusable logic      | [`src/scripts/lib/release-scene.js`](src/scripts/lib/release-scene.js) |
| Saved image and background replacement            | [`src/scripts/lib/section-media.js`](src/scripts/lib/section-media.js) |
| Responsive component styling                      | [`src/styles/`](src/styles/)                                           |
| Existing newsletter integration                   | [`inc/newsletter.php`](inc/newsletter.php)                             |
| Integration and browser verification              | [`tests/`](tests/), [verification report](TEST-RESULTS.md)             |

## Quality and development workflow

Readable SCSS and JavaScript source compile into committed runtime assets. Lockfiles make dependency installation repeatable. CI checks the build, JavaScript and stylesheet linting, formatting, WordPress PHP conventions, generated-file consistency, and WordPress/browser regressions.

Verification covers importer safeguards, native plugin output, keyboard interaction, reduced motion, product-description flow and media replacement. The [test report](TEST-RESULTS.md) states the environments, actual results and remaining review boundaries; it does not claim whole-site accessibility certification or untested browser coverage.

Bundled JPEG files were reduced by approximately **38%** through resizing and optimized progressive encoding. This is a measured asset-size reduction, not a claimed page-speed score.

[Build and local verification →](docs/development.md) · [Architecture and data boundaries →](docs/architecture.md)

## About this repository

This repository documents a real client implementation and provides code for technical review. The live client installation may use a different release and separately licensed assets. Code is GPL-2.0-or-later; client photography, artwork and branding retain their owners' rights. See [ASSETS.md](ASSETS.md).

**[Julius Timgum — ZORA Web Design, Vienna ↗](https://www.zorawebdesign.com/)**
