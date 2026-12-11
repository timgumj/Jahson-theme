# Verification report — 1.3.2

The section-media DOM regression suite passes four Firefox tests: replacing a background image while retaining text/links, saving a CSS-only background, replacing a video poster without changing its source, and rejecting stale selections/invalid URLs. SCSS/JavaScript build, ESLint, Stylelint, formatting and the two animation unit tests also pass. These are isolated browser DOM checks, not a new end-to-end WordPress admin test; the live site was not modified.

## Previous verification — 1.3.1

The 1.3.1 regression checks exercise a real add-to-basket action and verify the resulting notice sits below the fixed header on desktop, tablet and mobile. Font loading is checked in each viewport, and the PHP integration runner verifies original-font selection before the public fallback. The supplied theme screenshot is used in the repository README.

## Previous verification — 1.3.0

Checked 11 December 2026 in a disposable local installation. The live client site was not modified.

| Check                                                     | Result                                                       |
| --------------------------------------------------------- | ------------------------------------------------------------ |
| SCSS/esbuild production asset build                       | Pass                                                         |
| ESLint and Stylelint                                      | Pass                                                         |
| WordPress PHP coding standards and output-escaping checks | Pass, 22 runtime PHP files                                   |
| Node animation tests                                      | 2 passed                                                     |
| Real WordPress integration assertions                     | 13 passed                                                    |
| Firefox responsive browser regressions                    | 12 passed across desktop, tablet and mobile                  |
| Scoped open-menu axe check                                | No serious/critical violations in the three tested viewports |
| npm dependency audit (including development tools)        | No vulnerabilities; runtime npm dependencies are not shipped |

## Integration assertions

The tests bootstrap WordPress and exercise the real theme: permission rejection; page creation; assignment without replacement; saved backups; preserved SEO metadata; Gutenberg section serialization; duplicate assignment rejection; registration of both blocks; missing-data fallback; native event creation; dynamic event rendering; native MC4WP form output; and the Contact-only Name field.

Environment: WordPress 7.2, PHP 8.4.28, WooCommerce 11.3.2, The Events Calendar 6.18.6, MC4WP 4.15.0. The local database used WordPress's SQLite integration for disposable testing. CI is configured separately with PHP 8.3 and MySQL 8.0; its result is available in GitHub Actions after publication.

## Browser assertions

Firefox/Playwright tested 1280×720, 820×1180 and 390×844. Each viewport checks focus wrapping and restoration in the menu, a long single-column product description and its price, keyboard-accessible release links under reduced motion, and the scoped menu axe scan. External media requests are blocked to keep the fixtures deterministic. Tests wait for DOM readiness rather than streaming media completion and run serially against the local PHP development server.

## Asset reduction

Bundled JPEG files decreased from 15,956,607 bytes to 9,936,464 bytes (approximately 38%) by limiting dimensions to 1600px and using optimized progressive JPEG encoding. This is a file-size comparison, not a measured page-speed score. Original client media remains on the existing website.

## Review boundaries

These checks do not certify every page for accessibility, visual parity, every browser or every plugin configuration. Chrome/Safari review, payment-provider sandbox checkout, downloadable/variable product workflows, Mailchimp delivery/double opt-in, real event timezone settings and production caching still need staging validation. No real payment or newsletter submission was sent. The GitHub CI run is a separate result and should be checked in Actions.
