# Implementation case study

## Brief and process

Build a distinctive artist website from a supplied visual reference, using Jahson's music, artwork, events and editorial content. The design evolved through client feedback: oversized condensed headings, grain, a one-letter hero loop, a scroll-driven releases gallery, responsive navigation and a media-only Hype Mode.

The initial visual implementation was translated into WordPress templates and editable section blocks. Subsequent work connected native WooCommerce products and purchase flows, live event records, ordinary news posts and existing MC4WP forms. Migration needed to preserve page IDs and unrelated metadata on an established site.

## Decisions worth reviewing

**Commerce belongs to WooCommerce.** The theme styles and presents products; native hooks retain add-to-cart, notices and checkout behavior. The catalog uses the prepared main query instead of a competing query that could diverge from WooCommerce filtering and pagination.

**Keep elaborate layouts editable without flattening them.** Designed-section blocks preserve the original markup and SVG structure, while a dedicated dynamic event block demonstrates smaller structured editing. Block metadata is registered through `block.json`, with the existing section identifier preserved for previously imported pages.

**Treat motion as progressive enhancement.** Gallery positioning is isolated as pure math and tested across viewport sizes. Reduced-motion mode exposes the settled gallery and restores links to the tab order. The menu traps focus while open, makes background regions inert, closes on Escape and returns focus to its trigger.

**Protect migration work.** Activation does not import anything. Administrators select assignments and replacement behavior; replacements save backups. The integration tests check permission rejection, assignment without replacement, backup contents, duplicate assignment rejection and retained SEO metadata.

## A concrete CSS regression

A broad product paragraph selector and inherited layout rules made ordinary description prose appear as separate columns. The fix scopes product-card layout rules to the catalog, restores block paragraphs and inline emphasis/links, and resets multi-column properties in description containers.

Using `column-count: 1` alone was insufficient: a constrained height could still cause horizontal multi-column overflow. Resetting both count and width to `auto` allows normal vertical text flow. The browser regression test checks computed layout, paragraph width and horizontal overflow against a deliberately long product fixture.

## Maintainability pass

Readable source replaces compressed editable files. SCSS builds and component partials replace duplicated global/home CSS. esbuild bundles reusable JavaScript modules. Lockfiles, lint commands, an installable ZIP packager and CI provide a repeatable workflow. Proprietary font files remain outside the public source; licensed open-source alternatives keep the review build reproducible.

The current Git history documents this repository preparation honestly; it does not reconstruct or invent the earlier client-development timeline. See `TEST-RESULTS.md` for measured checks and remaining review boundaries.
