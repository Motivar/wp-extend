# Admin Tailwind build (1.21.0, phases 2 + 3 of "Tailwind in Extend WP admin")

Hard rule of this release: **nothing changes visually** (admin and front end, EWP alone or with Filox and its
add-ons). The options-page restyle to the WordPress look (40px fields, 8px cards) is a separate, later MR.

## Build

`npm run build` = `wp-scripts build && npm run build:admin-css`. `tools/build-admin-css.js` (`tools/admin-css/`)
writes one file per asset handle into `build/css/` (committed):

| Output | Source | Handle(s) |
| --- | --- | --- |
| `ewp-admin-tailwind.css` | `assets/css/admin/tailwind/{tokens,components,ewp-admin-tailwind}.css` through Tailwind 3.4 (`tailwind.admin.config.js`) | `ewp-admin-tailwind` (new, same screens as `awm-admin-style`) |
| `awm-admin-style.css` | `assets/css/admin/legacy/awm-admin-style.css` (the 1.20.0 file, frozen: the SCSS had drifted from it) | `awm-admin-style` |
| `ewp-admin-ui.css`, `ewp-tabbed-layout.css`, `ewp-list-table.css`, `ewp-import-export.css` | the SCSS next to them | `ewp-admin-ui`, `ewp-tabbed-layout-style`, `ewp-list-table`, `extend-wp-import-export-style` |
| `awm-modal-field.css`, `awm-media-field.css`, `awm-object-id-filter.css`, `ewp-options-portability.css` | the CSS of the same name | `awm-modal-field-style`, `awm-media-field-style`, `awm-object-id-filter-style`, `ewp-options-portability-css` |
| `ewp-log-viewer.css` | `assets/css/admin/legacy/ewp-log-viewer.css` (frozen 1.20.0 file) | `ewp-log-viewer-style` |

All handles, dependencies, screens and head rules are unchanged (`EWP\Assets\Core_Assets` and the existing
declarations only got new `src` paths). The build fails when an output is empty.

## Scope: `.ewp-admin`

`EWP\Assets\Admin_Scope` adds the class `ewp-admin` to every admin `<body>` (it carries no styles). Everything in
`build/css/` sits under it:

* Tailwind: `prefix: 'ewp-'`, `important: '.ewp-admin'`, Preflight off, no `@tailwind base`.
* Legacy rules: `tools/admin-css/scope-selectors.js` rewrites each selector with a **zero-specificity** scope, so the
  cascade is exactly today's: `.x` -> `:where(.ewp-admin) .x`, `body.y .x` / `.wp-admin .x` -> `body.y:where(.ewp-admin) .x`, `:root` -> `.ewp-admin`.
* Markup class names are untouched (`.awm-meta-field`, `.awm_tab*`, `.awm-repeater-row`, `hasDatepicker`, ...).

Utilities are generated only from `templates/admin-ui/**/*.php` (opt in by putting markup there). Scanning the whole
plugin would turn existing class names such as `ewp-block` into utilities; a Jest test fails if a utility reuses a
class the legacy stylesheets style.

## Tokens and components

`tokens.css` defines the single source of `--ewp-*` custom properties on `.ewp-admin` (accent, ink, text, muted, line,
field-line, surface, page, soft, track, error, ok, warning, font, radius, card-radius, field-height, ...). Each reads the
older `--ewp-ui-*` variable first, so the overrides keep working (Filox_Admin_UI sets them from Filox > Settings > Design);
the accent defaults to `var(--wp-admin-theme-color)` (user's profile colour scheme). Values are today's (52px fields, 10 / 20px radius, `#1f2340` ink).

`components.css` ships `ewp-ui-btn` (`--primary|--secondary|--tertiary|--danger|--sm`), `ewp-ui-field`, `ewp-ui-label`,
`ewp-ui-help`, `ewp-ui-card`, `ewp-ui-tag` (`--success|--warning|--danger|--info|--neutral`), `ewp-ui-notice`, `ewp-ui-toggle`,
`ewp-ui-repeater`, `ewp-ui-table`, `ewp-ui-filter-bar`, `ewp-ui-modal`. They are opt-in and used by no existing markup yet.

`tailwind.admin.preset.js` maps Tailwind names to the `--ewp-*` variables so a plugin can use
`presets: [require('.../wp-extend/tailwind.admin.preset.js')]` with `prefix: 'ewp-'` and `important: '.ewp-admin'`.
No npm package is published yet.

## Verification

* `node tools/admin-css/compare-with-ref.js <ref>`: every declaration of every built file, in order, equals the file
  `<ref>` shipped (selector scope stripped). Prints IDENTICAL / DIFFERENT per file.
* `node tools/admin-css/measure.js <ref>`: raw and gzip bytes per screen type.
* Jest `assets/js/test/admin-css-build.test.js`: build guard (outputs non-empty, components present), scope guard (every
  rule under `.ewp-admin`, no unprefixed utility, no clash with legacy classes), scope plugin unit tests.
* PHPUnit `tests/test-admin-scope-test.php`: body class, handles/dependencies, `build/css` sources.
* Screenshots: see [visual-check-phase3/report.md](visual-check-phase3/report.md).

## Not in this release

DataViews list CSS (`build/modules/ewp-dataviews-list.css`) and the Slim Select chunk CSS stay webpack output (third-party CSS, not scoped);
the SCSS sources are kept (they still produce `ewp-admin-ui`, tabs, list table, import/export), the full re-expression into utilities
and deletion of those files comes with the options-pages restyle; front-end CSS (`awm-global-*`) is untouched.
