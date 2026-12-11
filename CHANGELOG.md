# Changelog

## 1.3.2

- Add visible, labelled image and background controls above each section preview.
- Support CSS-only section backgrounds and video posters through the Media Library.
- Refresh previews after replacements and external block changes, including undo/redo.
- Preserve section structure, responsive styling and existing page assignments.
- Add browser regression tests for media replacement and safe HTML persistence.

## 1.3.1

- Keep WooCommerce notices below the fixed header and in the content stacking layer.
- Restore original display-font selection on the frontend and in editor previews.
- Update the repository image with the supplied WordPress theme screenshot.

## 1.3.0

- Add editable SCSS and modular JavaScript source with reproducible builds and locked dependencies.
- Remove exact duplicated global rules from the homepage stylesheet; organize refinements by component.
- Register existing section blocks through block metadata; add a dynamic event-list block.
- Add shared keyboard-accessible navigation and guard page-specific interactions.
- Keep release links keyboard-accessible when reduced motion is enabled.
- Harden importer permission checks, make existing-content replacement opt-in and retain failed-restore backups.
- Preserve the one-column product description fix and add a real-browser regression fixture.
- Add source checks, WordPress integration assertions, responsive browser tests, CI and release packaging.
- Document architecture, migration, newsletter configuration and implementation decisions.

## 1.2.3

Previous client theme baseline, including product description layout fixes and the existing WooCommerce, events, typography and MC4WP integrations.
