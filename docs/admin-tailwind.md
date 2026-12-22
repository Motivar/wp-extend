# Admin Tailwind build (1.21.0, phases 2 + 3 of "Tailwind in Extend WP admin")

Hard rule of this release: **nothing changes visually** (admin and front end, EWP alone or with Filox and its
add-ons). The options-page restyle to the WordPress look (40px fields, 8px cards) is a separate, later MR.

## Build

`npm run build` = `wp-scripts build && npm run build:admin-css`. `tools/build-admin-css.js` (`tools/admin-css/`)
writes one file per asset handle into `build/css/` (committed):

| Output | Source | Handle(s) |
| --- | --- | --- |
| `ewp-admin-tailwind.css` | `assets/css/admin/tailwind/{tokens,components,ewp-admin-tailwind}.css` through Tailwind 3.4 (`tailwind.admin.config.js`) | `ewp-admin-tailwind` (new; **registered, not enqueued**: nothing uses it yet, so it costs no bytes until a screen depends on it) |
| `awm-admin-style.css`, `ewp-tabbed-layout.css`, `ewp-list-table.css`, `extend-wp-import-export-style` -> `ewp-import-export.css`, `awm-modal-field.css`, `ewp-log-viewer.css` | `assets/css/admin/src/<name>.css` (readable CSS; the frozen 1.20.0 copies and the SCSS they replace are deleted) | `awm-admin-style`, `ewp-tabbed-layout-style`, `ewp-list-table`, `extend-wp-import-export-style`, `awm-modal-field-style`, `ewp-log-viewer-style` |
| `ewp-admin-ui.css` | `assets/css/admin/ewp-admin-ui.scss` (untouched, rewritten in the options-pages MR) | `ewp-admin-ui` |
| `awm-media-field.css`, `awm-object-id-filter.css`, `ewp-options-portability.css` | the CSS of the same name | `awm-media-field-style`, `awm-object-id-filter-style`, `ewp-options-portability-css` |

All handles, dependencies, screens and head rules are unchanged (`EWP\Assets\Core_Assets` and the existing
declarations only got new `src` paths). The build fails when an output is empty.

## Scope: `.ewp-admin`

`EWP\Assets\Admin_Scope` adds the body class `ewp-admin` only on the screens the EWP admin assets load on
(`Core_Assets::admin_screens()`, filter `ewp_admin_asset_screens`), not on every admin body.

* **Only the new Tailwind output is scoped**: `prefix: 'ewp-'`, `important: '.ewp-admin'`, Preflight off, tokens on `.ewp-admin`,
  components behind a zero-specificity `:where(.ewp-admin)` (`tools/admin-css/scope-selectors.js`).
* **Legacy rules are not rewritten any more** (they always worked unscoped; the rewrite cost ~16% raw / 1.5 KB gzip). `:root` custom properties
  of the log viewer / import-export stay on `:root`.
* Markup class names are untouched (`.awm-meta-field`, `.awm_tab*`, `.awm-repeater-row`, `hasDatepicker`, ...).

Utilities are generated only from `templates/admin-ui/**/*.php` (opt in by putting markup there). Scanning the whole
plugin would turn existing class names such as `ewp-block` into utilities; a Jest test fails if a utility reuses a
class the legacy stylesheets style.

## What the conversion removed (same rendering)

`tools/admin-css/optimize.js` produced `assets/css/admin/src/*.css` from the 1.20.0 output; it only removes things that cannot change the cascade result:

* **dead rules**: selectors whose own-prefix class/id (`awm`, `ewp`, `flx`, `filox`) appears in no EWP, Filox `feat/booking-ewp` or add-on source
  (`tools/admin-css/audit-dead.js <corpus> <css>` lists candidates; string-built names such as `ewp-pill--<tone>`, `ewp-level-<level>` were checked by hand and kept). The list is `optimize-lib.js`
  (`.ewp-log-filters*`, `#awm_maplocation_search_box`, `#awm-php-wrapper`, `.awm-modal-loading`);
* duplicate declarations, an earlier identical rule, `display:-webkit-box` fallbacks, `-webkit-/-moz-/-ms-` twins of a standard property, `*zoom` / `_prop` / `filter:progid` hacks.

Values were **not** replaced by `var(--ewp-*)`: the tokens read the Filox Design overrides, so a literal that always rendered `#1f2340` would start following the Design colours (a visible change). Tokens and `ewp-ui-*` components are what new markup uses; converting literals to them belongs with the restyle.

## Tokens and components

`tokens.css` defines the single source of `--ewp-*` custom properties on `.ewp-admin` (accent, ink, text, muted, line,
field-line, surface, page, soft, track, error, ok, warning, font, radius, card-radius, field-height, ...). Each reads the
older `--ewp-ui-*` variable first, so the overrides keep working (Filox_Admin_UI sets them from Filox > Settings > Design);
the accent defaults to `var(--wp-admin-theme-color)` (user's profile colour scheme). Values are today's (52px fields, 10 / 20px radius, `#1f2340` ink).

`components.css` ships `ewp-ui-field`, `ewp-ui-label`,
`ewp-ui-help`, `ewp-ui-card`, `ewp-ui-tag` (`--success|--warning|--danger|--info|--neutral`), `ewp-ui-notice`, `ewp-ui-toggle`,
`ewp-ui-repeater`, `ewp-ui-table`, `ewp-ui-filter-bar`, `ewp-ui-modal`. They are opt-in and used by no existing markup yet, which is why the handle is not enqueued.

`tailwind.admin.preset.js` maps Tailwind names to the `--ewp-*` variables so a plugin can use
`presets: [require('.../wp-extend/tailwind.admin.preset.js')]` with `prefix: 'ewp-'` and `important: '.ewp-admin'`.
No npm package is published yet.

## Verification

* `node tools/admin-css/compare-with-ref.js <ref>`: for every (at-rule chain, selector) of the file `<ref>` shipped, the effective declarations of the built file are equal (prefixed twins / IE hacks ignored); only selectors in `optimize-lib.js` may be missing (reported as "dead removed").
* `node tools/admin-css/measure.js <ref>`: raw and gzip bytes per screen type (table in the changelog / MR).
* Jest `assets/js/test/admin-css-build.test.js`: build guard, Tailwind scope guard, legacy files unscoped / free of dead selectors and vendor twins, scope plugin unit tests.
* PHPUnit `tests/test-admin-scope-test.php`: body class only on EWP screens, handles/dependencies, `build/css` sources.
* Screenshots: see [visual-check-phase3/report.md](visual-check-phase3/report.md).

## Not in this release

DataViews list CSS (`build/modules/ewp-dataviews-list.css`) and the Slim Select chunk CSS stay webpack output (third-party CSS, not scoped);
the SCSS sources are kept (they still produce `ewp-admin-ui`, tabs, list table, import/export), the full re-expression into utilities
and deletion of those files comes with the options-pages restyle; front-end CSS (`awm-global-*`) is untouched.

## 1.22.0: the WordPress look

`ewp-admin-ui` is now `assets/css/admin/src/ewp-admin-ui.css` (readable CSS with native nesting; the SCSS is gone) and uses the tokens only.
`tokens.css` holds the WordPress 7.0 values (40px controls, 2px radius, 8px cards, `#1e1e1e` ink, `#949494` field border, `#f0f0f1` page);
`ewp-admin-tailwind` is a dependency of `ewp-admin-ui`. Filox Design (`--ewp-ui-*`) still wins on its screens. Screenshots: [visual-check-wp-look/report.md](visual-check-wp-look/report.md).

### Buttons are WordPress core (1.22.0, owner rule)

EWP renders every admin button with core classes only: `.button`, `.button-primary`, `.button-secondary`, `.button-link`, `.button-link-delete`, `.button-small`.
No stylesheet of ours styles `.button` (colour, padding, height, radius, hover): the `ewp-ui-btn*` components, the `.button` rules of `ewp-admin-ui.css`, the
`.ewp-button*` rules of the tabbed layout, `.ewp-log-btn-danger`, the map toolbar overrides and the `.awm_action` rules are gone. Icon-only buttons (repeater clone / remove,
modal close) are `.button` + a dashicon with the label in `.screen-reader-text`. The accent (`--ewp-accent`) follows the profile colour scheme; `--ewp-ui-*` is only
honoured when a plugin prints it (Filox does so only on an opt-in hook, changed in Filox).
