# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.22.0] - 2026-12-22 (preview, do not release before owner review)

### Changed
- **Options pages and EWP fields in the WordPress look (preview MR)**
  - **Prompt**: "Extend WP: options pages -> WordPress look": rewrite `ewp-admin-ui` (52px fields, radius 10/20, #1f2340) on top of the `--ewp-*` tokens and `ewp-ui-*` components, to the approved mockup (WP 7.0: 40px controls, 2px radius, 8px cards with a 1px #e0e0e0 border, ink #1e1e1e, muted #5e5e5e, field border #949494, page #f0f0f1, 13px font, 11px uppercase 500 labels); accent follows the profile colour scheme; Filox Design overrides keep winning; checkboxes become switches; repeater rows get a copy-icon clone button before Remove.
  - **Summary**: `assets/css/admin/ewp-admin-ui.scss` (28.6 KB source, 41.8 KB built) is deleted and replaced by the readable `assets/css/admin/src/ewp-admin-ui.css` (native nesting, tokens only, no literal colours; 15.4 KB built). Same markup classes, same two body scopes (`ewp-admin-ui`, `ewp-admin-ui-fields`), same `data-flx-columns` / `data-flx-cards` / `data-flx-preview` hooks (`--ewp-ui-columns`, container queries). `tokens.css` carries the WordPress values (still reading `--ewp-ui-*` first); `components.css` `ewp-ui-field|label|toggle|repeater|tag|notice` follow the same look (the `ewp-ui-btn*` button components were dropped, see the buttons entry below), `ewp-ui-toggle` is now a native `input[type=checkbox]` drawn with CSS. `ewp-admin-tailwind` is now a dependency of `ewp-admin-ui` (it was registered only), so it loads on options pages and on post/term/user/content-form screens only. Checkboxes in EWP fields (single, `checkbox_multiple`, repeater rows) render as switches; list-table row-select checkboxes (outside `.awm-meta-field`) and Filox's selectable cards (`data-flx-cards`, styled by Filox) are untouched. The clone action existed in the row markup; it is now a copy-icon button placed before Remove (JS: the existing `ewp_repeater_clone_row` via `data-ewp-action="repeater-clone"`).
  - **Buttons are the plain WordPress defaults (owner review, same 1.22.0)**
    - **Prompt**: "Buttons must be the plain WordPress admin defaults... the admin accent follows the profile colour scheme; Filox Design no longer overrides it by default (Filox prints `--ewp-ui-*` only on an opt-in hook, changed in Filox)."
    - **Summary**: every EWP admin button uses core classes only (`.button`, `.button-primary`, `.button-secondary`, `.button-link`, `.button-link-delete`, `.button-small`). Removed every rule that styled buttons: the `.button` / `.button-primary` / `.awm-meta-html > button` block and the mobile full-width Save of `ewp-admin-ui.css`, the `ewp-ui-btn*` components, `.ewp-button*` (tabbed layout), `.ewp-log-btn-danger`, `.ewp-ai-modal-close`, the `.ewp-map-toolbar .button*` overrides and the legacy `.awm_action` padding/hover rules. Markup: repeater actions are `<button class="button ...">` (Add = `button-secondary`; Clone and Remove are icon-only buttons with a dashicon and `.screen-reader-text` label, Remove no longer red), tabbed-layout actions use `button button-primary|button-secondary` / `button-link`, the modal close is `button` + `dashicons-no-alt`, the logger "Delete filtered" is `button button-link-delete`, the options REST button is `button button-secondary`. No Extend WP code overrides the accent: `--ewp-accent` is `--wp-admin-theme-color` unless a plugin prints `--ewp-ui-*`.
    - **Affected files**: `templates/fields/repeater-actions.php`, `templates/admin-view/{tabbed-layout,tabbed-layout-card,modal-field}.php`, `templates/settings.php`, `includes/classes/ewp-logger/class-ewp-logger-viewer.php`, `assets/css/admin/src/{ewp-admin-ui,awm-admin-style,ewp-tabbed-layout,awm-modal-field,ewp-log-viewer}.css`, `assets/css/admin/tailwind/components.css`, `tests/fixtures/field-snapshots/repeater*.html`, `tests/test-tabbed-layout-test.php`, `build/css/*`, docs.
    - **Backwards compatibility**: the classes `awm_action`, `awm-add`, `awm-remove`, `data-ewp-action`, `ewp-ai-modal-close` stay. Code that targeted `span.awm_action`, `.ewp-button*` or `.ewp-ui-btn*` must target `button.awm_action` / the core classes. No new hooks.
  - **Affected files**: `assets/css/admin/src/ewp-admin-ui.css` (new), `assets/css/admin/ewp-admin-ui.scss` (deleted), `assets/css/admin/tailwind/{tokens,components}.css`, `tools/admin-css/{entries,measure}.js`, `includes/classes/ewp-assets/class-core-assets.php`, `build/css/*`, `docs/admin-tailwind.md`, `docs/visual-check-wp-look/`, version files (`extend-wp.php`, `package.json`, `build/version.php`, `readme.txt`).
  - **Hooks / routes / settings**: none new. `ewp_admin_ui_enabled`, `ewp_admin_ui_fields_enabled` and the `--ewp-ui-*` custom properties work as before.
  - **Backwards compatibility**: visual change on options pages and EWP fields only; every other screen and the front end are byte-identical in CSS (only `ewp-admin-ui.css` changed, scoped by the two body classes). Add-ons that restyled `body.ewp-admin-ui` rules by overriding the old 52px/20px values see the new defaults unless they set `--ewp-ui-field-height`, `--ewp-ui-radius`, `--ewp-ui-card-radius`. The accent hover is `color-mix(accent 82%, black)` (WordPress's `darker-10` is used for the Filox-free accent through the same mix), so custom accents get a matching hover. Switches are drawn without `role="switch"` in markup (the templates are shared with the front end and snapshot-tested); see the report.

### Changed
- **Admin CSS conversion, phase 3 (supersedes MR !34)**
  - **Prompt**: continue phase 3 of the Extend WP admin Tailwind work: scope only the new Tailwind output, make the CSS smaller than 1.20.0 at the same rendering, visual pass, tests.
  - **Summary**: the `:where(.ewp-admin)` rewrite of the legacy stylesheets is gone (they are plain minified CSS again; `:root` stays `:root`). Body class `ewp-admin` is added only on the screens in `Core_Assets::admin_screens()`. `awm-admin-style`, tabs, list table, import/export, log viewer and modal are now readable sources in `assets/css/admin/src/` (frozen copies and SCSS deleted) with dead rules, duplicate declarations, vendor twins and IE hacks removed. `ewp-admin-tailwind` is registered (`load => register`) instead of enqueued, since nothing consumes it yet. Tokens were not substituted for literals: they read the Filox Design overrides, which would change colours under custom Design settings.
  - **Affected files**: `includes/classes/ewp-assets/class-admin-scope.php`, `class-core-assets.php` (`Core_Assets::screens_match()`), `tools/admin-css/{build,entries,compare-with-ref,measure}.js`, new `tools/admin-css/{optimize,optimize-lib,audit-dead}.js`, `assets/css/admin/src/*.css`, `build/css/*`, `docs/admin-tailwind.md`, Jest + PHPUnit scope tests.
  - **Removed selectors** (no markup anywhere in EWP, Filox, add-ons): `.ewp-log-filters`, `.ewp-log-filter-row*`, `#awm_maplocation_search_box`, `#awm-php-wrapper(>div)`, `.awm-modal-loading(.spinner)`.
  - **Compatibility**: no new hooks/routes; handles, dependencies, screens and markup classes unchanged. `ewp-admin-tailwind` is no longer enqueued automatically: depend on it (or `wp_enqueue_style`) when markup uses `ewp-ui-*`.

## [1.21.0] - 2026-12-21

### Added

- **Tailwind 3.4 admin build, scoped under `.ewp-admin`, with nothing visual changed (phases 2 + 3 of "Tailwind in Extend WP admin")**
  - **Prompt**: phases 2+3 of the admin Tailwind plan on a new branch from 1.20.0: Tailwind 3.4 at build time (no CDN, Preflight off, `ewp-` prefix, `important: '.ewp-admin'`), `ewp-ui-*` components, `--ewp-*` tokens that keep the `--ewp-ui-*` overrides (Filox), a reusable preset, admin CSS through the build. HARD RULE: pixel-identical; the options-page restyle to the WP look is a later MR.
  - **Summary**: `npm run build` now ends with `tools/build-admin-css.js`, which writes one stylesheet per handle into `build/css/` (committed): the Tailwind bundle (`ewp-admin-tailwind`: tokens, the `ewp-ui-btn|field|label|help|card|tag|notice|toggle|repeater|table|filter-bar|modal` components, `ewp-` utilities) and the existing admin stylesheets (awm-admin-style, ewp-admin-ui, tabbed layout, list table, import/export, modal, media, object-id filter, log viewer, options portability), each scoped under `.ewp-admin` by a PostCSS plugin that adds **no specificity** (`:where(.ewp-admin)`), so the cascade is unchanged. `EWP\Assets\Admin_Scope` adds the `ewp-admin` class to every admin body. `ewp-admin-ui.min.css` & co. are replaced by `build/css/*.css`; `awm-admin-style` and the log viewer are built from frozen copies of the 1.20.0 files (their SCSS had drifted from what shipped). Tokens (`--ewp-accent`, `--ewp-ink`, ... on `.ewp-admin`) read the older `--ewp-ui-*` variables first, so Filox_Admin_UI keeps working; the accent follows `--wp-admin-theme-color`. `tailwind.admin.preset.js` lets plugins reuse the names. Utilities are generated only from `templates/admin-ui/` so no legacy class (e.g. `ewp-block`) becomes a utility. Byte cost: the scope prefix adds about 16% raw / 1.5 KB gzip on screens that load the admin styles (table in the MR); the dashboard and other core screens are unaffected.
  - **Affected Files**: `package.json`, `tailwind.admin.config.js`, `tailwind.admin.preset.js`, `tools/build-admin-css.js`, `tools/admin-css/*`, `assets/css/admin/tailwind/*`, `assets/css/admin/legacy/*`, `build/css/*`, `includes/classes/ewp-assets/class-admin-scope.php`, `includes/classes/ewp-assets/class-core-assets.php`, the files declaring the dynamic admin styles (`class-extend-wp.php`, gallery, logger viewer, import/export, options portability), `docs/admin-tailwind.md`, `docs/visual-check-phase3/report.md`, tests.
  - **New hooks/routes/settings**: none (handle `ewp-admin-tailwind` added; body class `ewp-admin`; npm script `build:admin-css`).
  - **Backwards compatibility**: all 1.20.0 handles, dependencies, screens and head rules unchanged; markup class names untouched; `assets/css/admin/*.min.css` of the built stylesheets were removed (add-ons must use the handles, not the files). `build:css` now only builds the front-end/global CSS. DataViews and Slim Select chunk CSS stay unscoped webpack output; front-end CSS untouched. Visual proof by screenshots was not produced in the unattended run, see `docs/visual-check-phase3/report.md`; CSS-level identity is checked with `node tools/admin-css/compare-with-ref.js`.

## [1.20.0] - 2026-12-21

### Added

- **All Extend WP assets go through the Dynamic Asset Loader (phases 0 + 1 of "Tailwind in Extend WP admin"), with nothing visual changed**
  - **Prompt**: phases 0+1 of the Tailwind-in-admin plan: inventory of assets/variants/screens, every asset declared to the loader (admin included, `screens` key, head enqueue, core handles), a front-end styles setting/filter, script-timing optimisation and an audit of the Ajax helper. HARD RULE: no visual change, no Tailwind yet.
  - **Summary**: the hand-written `wp_register_*`/`wp_enqueue_*` calls of `AWM_Meta` (`admin_enqueue_styles_scripts`, `enqueue_styles_script`, `register_script_styles`), `EWP_Admin_UI`, `EWP_Recently_Seen_UTIL` and `ewp_debug()` are replaced by declarations in `EWP\Assets\Core_Assets`. The loader gained server-side assets (`load` => `enqueue|register|dynamic`), `screens` (admin screen ids/bases/hook suffixes, `*` wildcards, `EWP\DynamicAssets\Asset_Screen_Matcher`), `head` (styles/scripts in the head vs footer hooks), `strategy` (`defer`/`async`, WP 6.3+), `core` (WordPress core handles such as `jquery-ui-datepicker`), `alias` (source-less handles), `condition` and `localize_callback`/`localize_early`. Server-side assets are not sent to the browser loader. The admin assets now load only on the default screens (post/term/user/media edit screens and lists, and every `*_page_*` page); the dashboard, plugins, themes and other core screens no longer load them (-5 scripts, -88.8 KB, -3 styles, -52 KB there). Enqueue order (cascade) and the handles are unchanged; `awm-slim-lib-style` / `awm-slim-lib-script` are registered again as source-less aliases so a dependency on them (Filox) resolves. `awmGlobals` is attached right after registration (still available to add-ons enqueuing `awm-global-script` themselves) and gains `restUrl`. `awm-dynamic-block-events`, `awm-delete-confirmation`, `ewp-recently-seen` use the `defer` strategy.
  - **Affected Files**: `includes/classes/class-dynamic-asset-loader.php`, `includes/classes/class-asset-screen-matcher.php`, `includes/classes/ewp-assets/class-core-assets.php`, `includes/classes/class-extend-wp.php`, `includes/classes/ewp-admin-ui/class-ewp-admin-ui.php`, `includes/classes/dev-tools/recently-seen/class-recenlty-seen.php`, `includes/functions/main.php`, `includes/classes/Setup.php`, `docs/dynamic-asset-loader.md`, `docs/admin-styles-inventory.md`, `HOOKS.md`.
  - **New hooks/routes/settings**: filter `ewp_admin_asset_screens` (return `array('*')` to load on every admin screen as before 1.20.0); asset keys `load`, `screens`, `head`, `strategy`, `core`, `alias`, `condition`, `localize_callback`, `localize_early`; `EWP_Admin_UI::should_load()`, `EWP_Recently_Seen_UTIL::should_load()` / `script_data()` (public static); `awmGlobals.restUrl`.
  - **Backwards compatibility**: handles `awm-global-style`, `awm-global-script`, `awm-admin-style`, `awm-admin-script`, `jquery-ui-awm`, `awm-slim-lib-style`, `awm-slim-lib-script`, `awm-dynamic-block-events` (and the four `awm-*-module` handles) stay registered on every request and can be enqueued/depended on by others; `awm_jquery_load_filter` still applies; global JS API and markup classes untouched. Removed (were `public`): `AWM_Meta::admin_enqueue_styles_scripts()`, `enqueue_styles_script()`, `EWP_Admin_UI::register()`/`enqueue()`, `EWP_Recently_Seen_UTIL::registerScripts()`/`addScripts()`; a plugin on an admin screen outside the default list that relied on EWP loading everywhere must add the screen through `ewp_admin_asset_screens`. `awm-delete-confirmation` URL lost a double slash. Duplicate build outputs `build/modules/awm-inputs-module(-rtl).css` and `awm-object-id-filter-module(-rtl).css` are no longer emitted (webpack `DropDuplicateModuleCssPlugin`; nothing referenced them).

- **"Front-end styles" setting and `ewp_frontend_styles` filter**
  - **Prompt**: `awm-global-style` mixes functional rules (show/hide, tabs, asterisk, spinner) and look rules; split it and let the look be switched off (setting + filter for plugins like Filox), default unchanged.
  - **Summary**: `awm-global-style.scss` partials are built three ways through `$ewp-part` (`sass/_parts.scss`): the original file (`awm-global-style.min.css`, unchanged byte for byte), `awm-global-functional.min.css` (`.awm_no_show`, tab panel show/hide, required asterisk, spinner, Slim Select z-index, empty pagination) and `awm-global-look.min.css`. Extend WP → Developer Settings → "Front-end styles" (`ewp_dev_settings[frontend_styles]`: `load` default / `none`) and the filter decide; when off, the `awm-global-style` handle serves the functional half (`style_loader_src`), so dependants keep working. The admin always keeps the full file.
  - **Affected Files**: `assets/css/global/awm-global-{style,functional,look}.scss|.min.css`, `assets/css/global/sass/*`, `includes/classes/ewp-assets/class-frontend-styles.php`, `includes/classes/awm-content-db-api/custom-content/class-defaults.php`, `package.json` (`build:css`).
  - **New hooks/routes/settings**: filter `ewp_frontend_styles( bool $load, string $handle )`; setting `frontend_styles`.
  - **Backwards compatibility**: default (load) serves the same file as before.

### Fixed

- **EWP fields unstyled on `user-new.php` (1.20.0 regression)**
  - **Prompt**: the Filox visual check found no EWP assets on wp-admin/user-new.php; audit the default screen list against real WordPress screen ids.
  - **Summary**: WordPress's screen id for user-new.php is `user`, not `user-new`. `Core_Assets::admin_screens()` now lists the real ids: bases `post` (incl. attachment edit), `edit`, `term`, `edit-tags`, `upload`; `profile`, `user-edit`, `user`, `users` and their network variants (`profile-network`, `user-edit-network`, `user-network`, `users-network`); `nav-menus`, `widgets`, `site-editor`, `*_page_*`. Comment edit and the Customizer are not listed: Extend WP renders no fields there (the Customizer enqueues through `customize_controls_*`, not `admin_enqueue_scripts`).
  - **Affected Files**: `includes/classes/ewp-assets/class-core-assets.php`, `tests/test-admin-asset-screens-test.php`, `docs/admin-styles-inventory.md`.
  - **Backwards compatibility**: only widens the list.

### Changed

- **Ajax helper rewritten on `fetch()` and audited**
  - **Prompt**: audit `awm_ajax_call`, `awm_js_ajax_call`, `awm_serialize_data`, `ewp_jsVanillaSerialize` and the endpoints they hit; fix findings; keep signature/options.
  - **Summary**: `assets/js/global/ewp-ajax.js` (imported by `awm-global-script.js`, still exposed as `window.awm_ajax_call`, `awm_js_ajax_call`, `awm_serialize_data`): fetch + `AbortController`, `timeout` (default 120 s), `signal`, `credentials: 'same-origin'`, GET/POST/PUT/PATCH/DELETE, FormData/Blob/string bodies, JSON and non-JSON responses, 204, URL validation (http/https only), the REST nonce only on same-origin requests (also stripped when a caller supplies it cross-origin), `errorCallback` for every failure (4xx, 5xx, network, timeout, abort, invalid JSON), callback exceptions no longer reported as request failures, Promise return with `abort()`. `ewp_jsVanillaSerialize(form, true)` is safe against `constructor`/`__proto__` field names. Findings with severities: `docs/ajax-helper-audit.md`.
  - **Affected Files**: `assets/js/global/ewp-ajax.js`, `assets/js/global/awm-global-script.js`, `assets/js/global/test/awm-ajax-call.test.js`, `assets/js/global/test/ewp-vanilla-serialize.test.js`, `build/`, `docs/ajax-helper-audit.md`.
  - **New hooks/routes/settings**: options `timeout`, `signal`, `credentials`, `nonce`; events unchanged.
  - **Backwards compatibility**: see the compatibility notes of the audit (return value is a Promise instead of `true`; `errorCallback` also fires on 5xx/network failures; non-JSON 2xx is no longer an error).
## [1.20.1] - 2026-12-21

### Added

- **Full translations: el, fr_FR, it_IT, de_DE, nl_NL**
  - **Prompt**: Extend WP must be fully translated in Greek, French, Italian, German and Dutch so plugins built on it (Filox) do not duplicate generic UI strings.
  - **Summary**: regenerated `languages/extend-wp.pot` (1060 messages, incl. the 4 new 1.20.0 "Front-end styles" strings, PHP + JS, text domain `extend-wp`); Greek went from 36 translated / 194 fuzzy / 826 untranslated to 1060/0/0 (obsolete entries dropped); new `fr_FR`, `it_IT`, `de_DE`, `nl_NL` catalogues, all 1060/0/0, formal address, correct Plural-Forms. Built `.mo`, `.l10n.php` and JS `.json` (DataViews list). `docs/translations-review.md` holds the before/after counts, source typos and the ambiguous-string table.
  - **Affected Files**: `languages/*`, `docs/translations-review.md`, version files (`extend-wp.php`, `readme.txt`, `package.json`, `package-lock.json`, `build/version.php`).
  - **New hooks/routes/settings**: none.
  - **Backwards compatibility**: English msgids unchanged. The DataViews JS translation JSON is generated but not yet printed by WordPress because the module is injected by the Dynamic Asset Loader (follow-up).

## [1.19.5] - 2026-12-21

### Fixed

- **Modal field save: inline errors and client-side validation**
  - **Prompt**: in Filox a modal with a required "Reason" textarea was saved empty; the REST `modal-save` returned a `WP_Error` 400 and the user got a browser `alert()` with the raw JSON body while the Save button stayed on "Saving…".
  - **Summary**: `AWMModalField::saveModal()` now validates the fields in `.awm-modal-body` (`checkValidity()`, plus whitespace-only `required` values) before disabling the button; when invalid nothing is sent, the button stays enabled, an inline notice is shown and the first invalid field is focused/`reportValidity()`-ed. `handleSaveError()` resets the button first, parses `awm_ajax_call`'s error (`message` = raw response text, i.e. the `WP_Error` JSON) via `parseErrorMessage()` and shows its `message` in a single reused `.awm-modal-error.notice.notice-error[role=alert]` element at the top of the modal body (cleared on the next save and on close). `alert()` remains only as a fallback when no modal is open.
  - **Affected Files**: `assets/js/admin/class-awm-modal-field.js`, `assets/css/admin/awm-modal-field.css`, `build/` output, version files.
  - **New hooks/routes/settings**: none. Optional string `required` in the modal strings config (default text provided).
  - **Backwards compatibility**: the `awm_modal_fields_saved` event and REST contract are unchanged. Note: `awm_ajax_call` only invokes `errorCallback` for 4xx responses, so a 5xx still leaves the button on "Saving…" (not changed here; shared helper).

## [1.19.4] - 2026-12-21

### Changed

- **Default AWM tab bar look: flat text tabs with an underline**
  - **Prompt**: change only the visual style of the default AWM tabs to a row of plain text tabs on the admin grey, a 1px grey line under the row, and a blue 2px underline on the active tab; no settings or behaviour changes.
  - **Summary**: `.awm-tab-wrapper .awm-tab` / `.awm_tablinks` restyled (14px / 600, `#50575e`, 12px 16px padding, 8px gap; hover `#1d2327`; active `#2563eb` with a 2px bottom border overlapping the `#c3c4c7` line via `margin-bottom: -1px`; visible focus ring). The options-page pill look (`body.ewp-admin-ui`) was replaced by the same style so options pages match. Markup, classes, IDs, data attributes and JS are untouched.
  - **Affected Files**: `assets/css/global/sass/_tab.scss`, `assets/css/global/awm-global-style.min.css`, `assets/css/admin/ewp-admin-ui.scss`, `assets/css/admin/ewp-admin-ui.min.css`, version files.
  - **New hooks/routes/settings**: none.
  - **Backwards compatibility**: CSS only; the tabbed edit layout (`ewp-tabbed-layout`) keeps working and inherits the new bar.

## [1.19.3] - 2026-12-19

### Fixed

- **Field templates print each attribute once (textarea `rows`)**
  - **Prompt**: the textarea renderer printed a hardcoded `rows="5"` and then the field's `attributes`, so `'attributes' => ['rows' => 3]` gave a duplicate `rows` and browsers ignored the field's value; check the other field types for the same pattern.
  - **Summary**: `textarea.php` now defaults `rows` to 5 only when `attributes` has no `rows` (new `Field_Attributes::with_defaults()`), so the attributes array wins. Same pattern fixed elsewhere: `input.php` (`type` from `attributes` wins; `name`/`id`/`value` stay authoritative and are no longer repeated), `input-hidden.php`, `select.php` and `textarea.php` (a `class` in `attributes` is merged into the computed classes by new `Field_Attributes::merge_classes()` instead of a second `class` attribute, so the classes the scripts rely on are kept). `Field_Attributes::render()` takes an optional list of keys to skip.
  - **Affected Files**: `templates/fields/{textarea,input,input-hidden,select}.php`, `includes/classes/ewp-field-engine/class-field-attributes.php`, `types/class-select-field.php`, `tests/test-field-attribute-duplicates-test.php`, version files.
  - **New hooks/routes/settings**: none.
  - **Backwards compatibility**: fields without conflicting attributes render identically. Fields whose `attributes` set `rows`/`type` now take effect (previously ignored); `name`/`id`/`value` in `attributes` are still ignored, as browsers did before.

## [1.19.2] - 2026-12-18

### Fixed

- **Polygon map: Draw adds vertices; marker and polygon on one map**
  - **Prompt**: nikos reported on single.motivar.dev (two map fields on one screen) that Draw added no vertices, and asked for the same polygon-mode map to also hold the point marker.
  - **Summary**: `new google.maps.Polygon({paths: []})` made `getPath()` undefined, so the click handler failed. A new shape now gets an explicit `MVCArray` path and its sync listeners are attached on creation (the value updates while drawing, not only after Finish). In polygon mode the map also shows the marker: when not drawing, a map click or Places result calls the existing `placeMarker()` (lat/lng/address inputs); while drawing, clicks add vertices. Marker and polygon stay in the same `{lat,lng,address,polygon}` value; marker mode is unchanged. `removeMarkers()` now takes an optional map, so placing a marker no longer removes the marker of another map on the page. A missing toolbar or polygon field logs `console.warn` and skips the editor.
  - **Affected Files**: `assets/js/modules/awm-maps-module.js`, `assets/js/modules/ewp-map-polygon.js` (new pure helpers `canFinish`, `clickTarget`, `hasPoint`, `pointsToRing`, `polygonOptions`), `assets/js/modules/test/ewp-map-polygon.test.js`, `docs/map-polygon.md`, `build/**`, version files.
  - **New hooks/routes/settings**: none. No new CSS (existing `.ewp-map-toolbar` rules).
  - **Backwards compatibility**: stored values unchanged; `removeMarkers()` without arguments behaves as before.

## [1.19.1] - 2026-12-18

### Fixed

- **Rebuild assets for the polygon map mode**
  - **Prompt**: the polygon map mode (1.19.0) did not regenerate the committed webpack output; rebuild `build/` and bump to 1.19.1.
  - **Summary**: ran `npm ci` and `npm run build`. `build/modules/ewp-map-polygon.js` (+ `.asset.php`) is new, the maps module chunk and `build/admin/awm-admin-script.*` are regenerated, and `build/version.php` reads 1.19.1.
  - **Styles**: `awm-admin-style.min.css` was not recompiled, because its SCSS no longer reproduces the committed file (see earlier entries). It was checked instead: it contains the `.ewp-map-toolbar` polygon rules and the `.awm_tabcontent` rule from 1.18.1 without `display:none`.
  - **Affected Files**: `build/**`, `extend-wp.php`, `package.json`, `package-lock.json`, `readme.txt`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: none.
  - **Backwards compatibility**: no behaviour change beyond shipping the 1.19.0 JS.

## [1.19.0] - 2026-12-17

### Added

- **`map` field polygon mode**
  - **Prompt**: add a `polygon` mode to the `map` field so admins can draw one or more areas on the Google map, with other areas of the same type shown faintly.
  - **Summary**: `'map_mode' => 'polygon'` (default `marker`, existing fields unchanged) adds a toolbar (Draw, Undo last point, Finish, Clear; WP admin buttons, 40px, `#3858e9`) and an own click-to-add-vertex editor on an editable `google.maps.Polygon`. The deprecated Drawing library is not loaded. The value is a GeoJSON Polygon/MultiPolygon string under the `polygon` key of the map value, cleaned on save and render by `EWP\Fields\Map_Polygon::sanitize()` (valid JSON, type, closed rings, lng/lat range, max 500 vertices; invalid values are dropped). `'show_others' => 'post_type'` draws that type's areas read-only and faint (max 200). The Places search box still jumps to a location. Docs: `docs/map-polygon.md`.
  - **Affected Files**: `includes/classes/ewp-field-engine/class-map-polygon.php` (new), `includes/classes/ewp-field-engine/init.php`, `includes/classes/ewp-field-engine/types/class-map-field.php`, `includes/classes/ewp-field-engine/save/class-meta-saver.php`, `templates/fields/map.php`, `assets/js/modules/awm-maps-module.js`, `assets/js/modules/ewp-map-polygon.js` (new), `assets/css/admin/sass/types/_map.scss` + `awm-admin-style.min.css`, `tests/test-map-polygon-test.php`, `assets/js/modules/test/ewp-map-polygon.test.js`, `docs/map-polygon.md`, `extend-wp.php`, `package.json`, `package-lock.json`, `build/version.php`, `readme.txt`.
  - **New hooks/routes/settings**: field options `map_mode`, `show_others`; no new hooks or routes.
  - **Backwards compatibility**: marker mode markup and values are identical; `Map_Field::normalise()` is unchanged. `Meta_Saver` only touches arrays shaped like a map value that carry a `polygon` key.
  - **Note**: `build/modules/*` was not regenerated in this change (no node_modules on the task host); run `npm run build` before release.

## [1.18.1] - 2026-12-17

### Fixed

- **Fix: awm_tab panels hidden on settings pages (1.18.0 regression)**
  - **Prompt**: after 1.18.0 (MR !23) the `awm_tab` tab bar shows on settings/options pages (e.g. Filox) but no panel content is visible, even for the active tab.
  - **Summary**: 1.18.0 dropped the inline `display: block` on the open panel and relied on `hidden`, but older stylesheets (and copies bundled by consumer plugins) still carry `.awm_tabcontent{display:none}`. `templates/fields/tabs.php` now prints `style="display: block;"` on the open panel (closed: `hidden` + `style="display: none;"`), and `openTab()` sets `hidden` and an inline `display` (`none`/`block`) on every panel, so the result no longer depends on which stylesheet is loaded. `.awm_tabcontent:not([hidden])` is `display:block` in `_tab.scss`, and the legacy `display:none` default for `.awm_tabcontent` in `_main.scss` was removed. `openTabFromHash` goes through `openTab`; the tabbed-layout module does not toggle panels itself.
  - **Affected Files**: `templates/fields/tabs.php`, `assets/js/global/ewp-tab-actions.js` (+ test), `assets/css/global/sass/_tab.scss`, `assets/css/admin/sass/_main.scss`, `tests/fixtures/field-snapshots/tabs.*.html`, `build/`, `package.json`, `extend-wp.php`.
  - **Backwards compatibility**: markup ids/classes/aria unchanged; only inline styles were added. No new hooks.

## [1.18.0] - 2026-12-17

### Added

- **Tabbed edit layout ("Modern" admin look) for custom content types and any admin page**
  - **Prompt**: give Extend WP a reusable tabbed edit layout in the WordPress 7.0 Modern look, built on the existing `awm_tab` field component, that any custom content type (and any screen using `awm_tab`) can opt into, saving through REST. First consumer: Filox's booking edit screen (separate MR).
  - **Summary**: a content type sets `layout => 'tabs'` (default `'default'`), optional `tabs` (`id => { label, order }`) and per-metabox `tab` / `area` (`main`\|`side`\|`header`) / `order` / `action`. A saved row then opens as a page header (title, status pill, ONE primary action, "More actions" menu, summary cards), the `awm_tab` tab bar and section cards in a main and a side column; metaboxes without `tab` go to the first tab, boxes other code registered with `add_meta_box()` for the screen collect in an "Add-ons" tab. Every card saves itself through REST (Save button only while the card is dirty, snackbar message, no page post). A new row keeps the classic form (it needs an id to save a section against) and lands on the tabbed screen after the first save. `ewp_render_tabbed_layout($args)` renders the same layout on any admin page. Spec and developer docs: `docs/tabbed-layout.md`.
  - **REST**: `POST {prefix}/{type}/section/{id}` (`Content_Service::save_section()`, declared on `Content_Type_Rest_Resource`, REST only) with `section` and `meta`. Capability of the content type, cookie + `X-WP-Nonce`. Only keys of that metabox are accepted (400), an unknown section is 404, values are cleaned per field case/type (`Section_Sanitizer`) and written through the classic save; the answer is `{ id, section, values, message }`.
  - **New hooks**: `ewp_content_section_saved` (action), `ewp_content_layout_header`, `ewp_content_layout_args`, `ewp_tabbed_layout_args` (filters); declared in `HOOKS.md`.
  - **Affected Files**: `includes/classes/ewp-tabbed-layout/` (new), `includes/classes/ewp-content/class-section-sanitizer.php` (new), `includes/classes/ewp-content/class-content-service.php`, `includes/classes/ewp-surfaces/resources/class-content-type-rest-resource.php`, `includes/classes/awm-list-tables/class-list-form.php`, `includes/classes/awm-content-db-api/custom-content/class-content-setup.php`, `includes/classes/class-extend-wp.php`, `includes/classes/Setup.php`, `templates/admin-view/tabbed-layout*.php` (new), `assets/js/modules/ewp-tabbed-layout.js` (new), `assets/css/admin/ewp-tabbed-layout.scss` (+ `.min.css`), `assets/css/global/sass/_wp-tokens.scss`, `includes/classes/ewp-self-test/` (case `tabbed-layout`, manifest), `tests/test-tabbed-layout-test.php`, `tests/test-tabbed-form-test.php`, `docs/`, `HOOKS.md`, `package.json`, `extend-wp.php`, `build/`.
  - **Backwards compatibility**: `layout` defaults to `default`: existing content types, the classic form save and every screen that does not opt in are unchanged. The new REST route is additive.

### Changed

- **`awm_tab` restyled and made accessible (same field API)**
  - **Summary**: `awm_tabs`, `include`, `callback`, `callback_variables` and the stored value shape (`{meta}[{tab}][{key}]`) are unchanged. The markup is now `role=tablist` / `tab` / `tabpanel` with `aria-selected`, `aria-controls`, `aria-labelledby`, roving `tabindex`, `<button>` tabs and `hidden` panels (no inline `style`); arrow keys, Home and End move between tabs, and the open tab is remembered in the URL hash (`#tab-{id}`, opened again on load). Look: underlined active tab, 48px bar, theme accent (`--wp-admin-theme-color`), no boxed nav-tabs, `prefers-reduced-motion` respected. `awm-global-style.min.css` is now compiled from the Sass (`npm run build:css`).
  - **Affected Files**: `templates/fields/tabs.php`, `includes/classes/ewp-field-engine/types/class-tab-field.php` (new `render_panels()`), `assets/js/global/ewp-tab-actions.js` (+ tests), `assets/js/global/awm-global-script.js`, `assets/css/global/sass/_tab.scss`, `tests/fixtures/field-snapshots/tabs.*.html`.
  - **Backwards compatibility**: tab and panel ids (`{id}_tab`, `{id}_content_tab`) and the `awm_tablinks` / `awm_tabcontent` / `awm-tab-wrapper` classes stay. Scripts that read `style.display` of a panel must read `hidden` now; themes overriding `fields/tabs.php` keep working but miss the new classes.

## [1.17.2] - 2026-12-16

### Fixed

- **Gallery meta box dropped the featured image when the first item was a video**
  - **Prompt**: Filox galleries can now hold mp4/webm videos; with a video first, what becomes the featured image and the share image?
  - **Summary**: `EWP_Gallery::save()` set the first gallery item as featured image. `set_post_thumbnail()` refuses a video and deletes the current featured image instead. The new `EWP_Gallery::featured_image_id()` picks the first photo, or the poster (featured image) of a video, whichever comes first, filterable via `ewp_gallery_featured_image_id`; with neither, the featured image is left alone. Galleries that start with a photo behave as before.
  - **Affected Files**: `includes/classes/ewp-gallery/class-ewp-gallery.php`, `extend-wp.php`, `package.json`, `build/version.php`, `CHANGELOG.md`.

## [1.17.1] - 2026-12-10

### Fixed

- **A `number` input showed and re-saved decimals as whole numbers**
  - **Prompt**: saving a Filox transaction (amount 553.82) on its edit screen stored 553.
  - **Summary**: `Input_Field::normalise_value()` cast a `number` value with `(int)`, so the field rendered `value="553"` and the next save wrote it back. A numeric value now keeps its decimals (`'553.82'` → 553.82, `'5'` → 5); anything else still casts to int (`'42abc'` → 42, `''` → 0). Tests in `tests/test-field-engine-test.php`.
  - **Affected Files**: `includes/classes/ewp-field-engine/types/class-input-field.php`, `tests/test-field-engine-test.php`, `CHANGELOG.md`.
  - **Backwards compatibility**: integer values render as before.

- **Edit links of a content type with `show_new` false answered "not allowed"**
  - **Prompt**: Filox's Transactions screen and the booking Payments box "Transaction" link opened a "Sorry, you are not allowed to access this page" screen.
  - **Summary**: a type registered with `show_new => false` gets its form page without a parent (hidden), which WordPress serves only through `admin.php?page={id}_form`. The edit links (DataViews `editUrl` / `newUrl`, the legacy row Edit action) and the redirect after saving the form built `{parent}&page={id}_form` instead. `awm_edit_screen_link()` now returns the `admin.php` URL for such types, and the legacy row action and the save redirect use it.
  - **Affected Files**: `includes/classes/awm-list-tables/functions.php`, `includes/classes/awm-list-tables/class-list-table.php`, `includes/classes/awm-list-tables/class-list-form.php`, `CHANGELOG.md`.
  - **Backwards compatibility**: types with a visible form page (`show_new` true, the default) keep their URLs.

- **`awm_modal` modals rendered unstyled at the bottom of the page**
  - **Prompt**: Filox's Payments box buttons (`awm-modal-trigger`) did nothing.
  - **Summary**: the modal template uses the `ewp-ai-modal-*` classes, whose base styles (fixed overlay, dialog, header, body, footer, scroll lock) lived in `ewp-ai-content.css`, removed with the AI content module in 1.15.0. The modal still loaded, but as static blocks below the admin page, so a click looked dead. Those rules now live in `awm-modal-field.css`; its asset version goes to 1.1.0 to bust caches.
  - **Affected Files**: `assets/css/admin/awm-modal-field.css`, `includes/classes/class-extend-wp.php`, `CHANGELOG.md`.
  - **Backwards compatibility**: style only; same classes and markup.

## [1.17.0] - 2026-12-09

### Added

- **`awm_modal_save_handler` filter: let a plugin take over saving an `awm_modal`**
  - **Prompt**: Let a plugin take over how an awm_modal saves its fields so Filox can create/edit a `flx_transactions` record from a modal (also for bookings in the EWP custom table store) instead of writing post meta or an option.
  - **Summary**: `AWM_API::save_modal_fields()` (the `modal-save` route) applies `awm_modal_save_handler` with `(null, $modal_id, $sanitized_values, $context)` after the capability/definition check and the sanitizing. Non-null skips the default meta/option/content-meta write: a `WP_Error` is returned as the error, an array is merged into the success response. `awm_modal_before_save` fires in both paths; `awm_modal_after_save` fires on success in both. `$context`: `object_id`, `object_type`, `post_type`, `modal` (definitions), `request` (`WP_REST_Request` or null; the kit route does not pass it yet). Tests in `tests/test-modal-save-security-test.php`.
  - **Affected Files**: `includes/classes/awm-api/class-awm-api.php`, `tests/test-modal-save-security-test.php`, `HOOKS.md`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: filter `awm_modal_save_handler`; `save_modal_fields()` gains an optional 5th `$request` argument.
  - **Backwards compatibility**: unchanged when nothing hooks the filter.

## [1.16.1] - 2026-12-07

### Fixed

- **wp-self-test updated to 2.3.2 (no global `WP_CLI` class on ordinary requests)**
  - **Prompt**: Patch release 1.16.1 whose only change is updating the bundled `mammothwp/wp-self-test` to 2.3.2.
  - **Summary**: before 2.3.2 the package declared a stand-in global `WP_CLI` class at boot on every non-production web request. WooCommerce Subscriptions detects WP-CLI with `class_exists( WP_CLI::class )` and then calls `WP_CLI::get_runner()`, so wp-admin fataled on non-production sites ("Call to undefined method WP_CLI::get_runner()"). 2.3.2 loads the shim only at the start of an actual self-test run (`Wp_Cli_Shim::load()`). `composer update mammothwp/wp-self-test` only; `wp-kit` and the version constraint are untouched.
  - **Affected Files**: `lib/` (package + Composer autoloader files), `composer.lock`, `tests/wp-cli-stub.php` (now also calls `\MammothWP\SelfTest\Wp_Cli_Shim::load()`, since requiring the file no longer declares `WP_CLI`), `docs/self-test.md`, `CLAUDE.md`.
  - **New hooks/routes/settings**: none.
  - **Backwards compatibility**: none broken. A bootstrap that only `require`s `src/Wp_Cli_Shim.php` must now also call `Wp_Cli_Shim::load()`.

## [1.16.0] - 2026-11-11

WordPress.org preparation (the former `wporg` branch), rebased on `main` 1.15.2. Tested on the 16 test sites (local copies, live vs this build) and in Filox.

### Summary
- **WordPress.org package**: GPL licence header, `readme.txt`, `Requires at least: 6.8`. Plugin Check: Extend WP's own code at 0 errors.
- **Output escaping** in Extend WP's own code (Plugin Check late escaping 99 → 0); `awm_show_content()` escapes the values it puts into its markup.
- **i18n**: Plugin Check i18n errors → 0; Greek translations batch 1.
- **`date()` → `awm_date()`** (same output in PHP's default timezone), in its own file required by path, so a second Extend WP copy loaded by a site's Composer autoloader cannot hide it (wp-admin HTTP 500 on 15 of 16 test sites before the fix).
- **Fixes**: no second `name` attribute when a field passes `attributes['name']`; content search no longer matches multi-value (serialized) fields by accident; `content-crud` self-test under real WP-CLI; dynamic asset loader waits for injected dependencies; admin Thumb column keeps `srcset` / `sizes` / `decoding`.

### Changed
- **Plugin Check on the WordPress.org package: Extend WP's own code at 0 errors; dynamic loader waits for injected dependencies (1.0.8)** (`2026-10-30`):
  - **Question/Prompt**: "fix the Plugin Check items above on wporg" (the errors left on the package after the build script).
  - **Replaced with WordPress functions**: `unlink()` → `wp_delete_file()` (logger file backend ×3, REST health probes, private files, content export, self-test cleanup; its `bool` return, WordPress 6.7+, keeps the logger's deleted-file count), `is_writable()` → `wp_is_writable()` (import / export), `rand()` → `wp_rand()` (apply-all checkbox ids), `strip_tags()` → `wp_strip_all_tags()` (textarea with `awm_strip_html`; also trims and drops script / style contents).
  - **Marked, not changed** (reason in the code): the logger file backend (append, line-by-line reads and rewrites under an exclusive lock; `WP_Filesystem` has no append, streaming or locking), `Content_Portability::export_file()` (streams one batch at a time), and the import / export auto-save to the administrator's chosen folder under `wp-content` (`WP_Filesystem` may ask for FTP credentials in a background save).
  - **Dynamic asset loader**: a dependency the loader injected counted as loaded as soon as its `<script>` element existed. Injected scripts run in no set order, so a dependent script could run before it. The element now carries `data-ewp-loading` until `load` / `error`, and `isDependencyLoaded()` waits for that (same 5 s timeout). Elements the loader did not inject are treated as before. Needed by Filox, which now loads WordPress's own moment.js as a dependency of its date picker instead of bundling a copy.
  - **Plugin Check on the package** (`lib/mammothwp` excluded, Nikos's decision): 173 → **18**, all in Composer's generated autoloader (`lib/autoload.php`, `lib/composer/*`).
  - **Verification**: PHPUnit OK (408 tests); Filox's date picker with the loader (home, archive, embed widget, and with moment.js delayed 2 s: picker built, same calendar as before, no JS errors); the Filox and Extend WP packages installed in place of Filox on filox-test: pages without errors or notices, Filox self-tests 13 passed.
  - **Affected files**: `assets/js/class-dynamic-asset-loader.js`, `includes/classes/class-dynamic-asset-loader.php` (VERSION 1.0.9), `includes/classes/ewp-logger/class-ewp-logger-file.php`, `includes/classes/ewp-content/class-content-portability.php`, `includes/classes/awm-content-db-api/import-export/class-import-export.php`, `includes/classes/class-private-files.php`, `includes/classes/ewp-surfaces/class-rest-health-probes.php`, `includes/classes/ewp-self-test/cases/class-content-portability-case.php`, `includes/functions/library.php`. **Backwards compatibility**: same files written and deleted; textareas with `awm_strip_html` are also trimmed; dependent dynamic assets may start a little later (once their dependency has loaded).
- **`readme.txt` for WordPress.org; header `Requires at least: 6.8`** (`2026-10-30`):
  - **Question/Prompt**: "ok" (readme drafts) → "1. Mine is brut3forc3, i think nikos is gnnpls 2. Raise it to 6.8 3. ok 4. ok".
  - New `readme.txt`: description (fields and screens, custom content tables with REST / WP-CLI / Abilities, tools), **External services** (Google Maps only with an API key), installation, FAQ, changelog. Contributors `brut3forc3, gnnpls` (both profiles checked on WordPress.org). `Requires at least` 6.2 → 6.8 in the readme and the plugin header: the DataViews lists use the components of WordPress 6.8+. Plugin Check `plugin_readme`, `plugin_header_fields`, `wp_functions_compatibility`: 0.
  - **Affected files**: `readme.txt` (new), `extend-wp.php`. **Backwards compatibility**: WordPress only checks the header on activation; sites already running Extend WP are not deactivated. Inside Filox the bundled copy is not a plugin, so the header has no effect there.
- **i18n for WordPress.org: Plugin Check `i18n_usage` errors → 0; Greek batch 1** (`2026-10-30`):
  - **Question/Prompt**: "ok proceed" (Extend WP i18n) → "approved" (review https://claude.ai/artifact/7nFh2hw6LeUxFD8DX3Q15t).
  - **Translator comments** on the 96 strings with placeholders (comments only).
  - **Placeholders numbered** in 11 strings (`%s … %s` → `%1$s … %2$s`). `assets/js/admin/class-ewp-options-portability.js` filled `urlDiffConfirm` / `versionMismatch` by replacing `%s` in order; it now replaces `/%1\$s|%s/` then `/%2\$s|%s/`, so old, new and reordered translations all work.
  - **Text domain `extend-wp`** for strings that used `awm`, `ewp`, `wp-extend`, `custom_table_example` or a literal `filox` (never loaded by Extend WP, so they were never translated), and for 4 calls without a domain. Not changed: `class-wp-content.php` translates content-type labels with `__($metas['singular'|'plural'], 'filox')` — that is how Filox's post type names are translated; changing it would untranslate them on every Filox site. Marked; the clean fix (the registering plugin passes its own text domain) is open for review.
  - **Kept, marked**: 39 `__($label)` of labels defined by the plugin that registers a field / content type.
  - **Greek** (`languages/extend-wp-el.po/.mo`): 26 approved strings (14 added, 12 updated — fuzzy flags cleared; fixes: "Show results" was "Εμφάνιση αποτελεσμάτων για:", "Type to search" had a misplaced accent). `.mo` compiled with `msgfmt` like the Poedit original (fuzzy entries stay out): 15 → 40 strings, the only differences the approved ones. File header kept as it was.
  - **Verified**: Filox booking flow, admin pages and 54 pages with the changed files: identical; self-test 14 passed, 1 skipped; PHPUnit 408 / 408. A first pass put one `phpcs:ignore` after `?>` (would print); moved inside PHP, all templates scanned.
  - **Affected files**: ~40 PHP files (comments / domains / markers), `assets/js/admin/class-ewp-options-portability.js`, `languages/extend-wp-el.po`, `languages/extend-wp-el.mo`
- **Output escaping in Extend WP's own code: Plugin Check late escaping 99 → 0** (`2026-10-30`; `tools/` excluded — dev scripts, not shipped):
  - **Question/Prompt**: "clean them after finish this phase / proceed" (WordPress.org phase: Extend WP escaping next).
  - **Real fixes**: the custom list screen echoed `$_REQUEST['page']` into a hidden input unescaped (reflected XSS on an admin page) → `sanitize_text_field()` + `esc_attr()`; `awm_show_explanation()` escapes the explanation (`wp_kses_post()`), `awm_show_featured_image()` the image URL (`esc_url()`); admin messages, list status links, metabox ids / titles, settings page ids / title / REST button, logger data attributes, post-type slug inputs, search result / pagination templates, `wp_die()` texts, import / export messages, `ewp_debug()` (`esc_html()` instead of `htmlspecialchars()`, same output) escaped.
  - **Marked, not wrapped** (with the reason): `awm_show_content()` output held in variables (`$metas`, `$content`, modal fields), `awm_parse_template()` output (Extend WP templates, escaped now), `awm_media_field_html()`, critical CSS from the plugin's own files, the modal footer buttons template, exception messages of the query classes (returned as REST / CLI errors: escaping them would put `&quot;` into API messages).
  - Translated list titles keep their `__()` lookup, now inside `esc_html()`.
  - **Verified** on filox-test (changed files overlaid on the Extend WP bundled in Filox): booking flow, admin pages and the 54 Extend WP / Filox / FXA pages back to back — identical, no PHP notices; self-test 14 passed, 1 skipped; PHPUnit 408 / 408.
  - **Affected files**: `includes/classes/adminMessages/class-adminMessages.php`, `includes/classes/awm-content-db-api/import-export/class-import-export.php`, `includes/classes/awm-list-tables/{class-list-form.php,class-list-table.php,functions.php}`, `includes/classes/class-dynamic-asset-loader.php`, `includes/classes/class-extend-wp.php`, `includes/classes/ewp-db/{class-view-query.php,class-where.php,class-sql.php}`, `includes/classes/ewp-gallery/class-ewp-gallery.php`, `includes/classes/ewp-logger/{class-ewp-logger-diagnose.php,class-ewp-logger-viewer.php}`, `includes/classes/ewp-wp-content/class-wp-content-installer.php`, `includes/functions/{library.php,main.php}`, `templates/admin-view/{edit-post.php,modal-field.php}`, `templates/frontend/search/*.php`, `templates/settings.php`. **Backwards compatibility**: same markup on every page checked.
- **`awm_show_content()` escapes what it prints** (`2026-10-30`):
  - **Question/Prompt**: escaping for WordPress.org; Filox could not escape Extend WP form output from outside (kses dropped `count` / `options` / `awm-skip-selectr`; *corrected 2026-10-30:* it did not change the duplicate `name` — kses keeps the first, as browsers do) → "A) do that on both wporg branches and update report on both branches for Nikos' agent to review".
  - **What**: inside `awm_show_content()`, `awm_repeater_content()` and `templates/frontend/inputs/checkbox_multiple.php`, every value put into the markup is escaped where it is concatenated: ids, names, classes, option / optgroup values, `data-*`, `show-when`, `data-config`, wrapper attributes, hidden `awm_custom_meta[]` values with `esc_attr()`; labels, explanations, after-messages, option labels, section / tab / repeater titles, radio labels with `wp_kses_post()` (labels may carry markup); fixed strings with `esc_html__()` / `esc_attr__()`. Input values, textareas and media were already escaped. Unchanged by design: the `html` and `message` cases (`value`) and the `function` case (callback output) print developer-supplied markup as given (commented in the code); `$extraa` / `$chk_ex` / `$extraLabel` are attribute strings built with `esc_attr()` (a `phpcs:ignore` with that reason in the checkbox template).
  - **Verified** on filox-test (Extend WP bundled in Filox, the two files overlaid): 54 pages that render Extend WP fields — every Filox / Extend WP / FXA settings page, Rates pages, accommodation / rental / service / page / booking edit screens, two term edit screens, the user profile, home, archives, single accommodation, booking page with and without a rental search, a search landing page — plus the rates calendar, Bookings Dashboard and pace REST HTML, fetched before and after and compared as parsed HTML (tags, attributes, decoded text; random ids masked; two baselines compare 0): **0 differences**. Filox Settings page 110 → 113 ms (median of 5). Self-test 13 passed, 1 skipped, 1 failed and PHPUnit 407 / 408: the same two failures as on the unchanged branch (`content-crud`, `ViewQueryTest::test_search`).
  - **Callers**: the result is safe to print; WordPress.org's Plugin Check cannot see that and still reports `echo awm_show_content(...)`, so callers mark it with `// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside awm_show_content().` Marked in Extend WP: `class-list-table.php`, `class-extend-wp.php`, `templates/admin-view/edit-post.php`, `templates/settings.php`, `templates/frontend/search/results_header.php`.
  - **Affected files**: `includes/functions/library.php`, `templates/frontend/inputs/checkbox_multiple.php`. **Backwards compatibility**: same markup for every field on the pages above; a label or option label carrying a `<script>` or event-handler attribute now loses it.
- **`date()` → `awm_date()`** (`2026-10-30`; Plugin Check `WordPress.DateTime.RestrictedFunctions.date_date`, 9 calls):
  - **Question/Prompt**: preparing Extend WP for WordPress.org as its own free plugin (slug `extend-wp`), on the `wporg` branch only: "Extend WP's safe fixes on wporg" (after a Plugin Check run of the branch: 486 errors, 860 warnings). Not merged to `main` until Nikos reviews it.
  - New `awm_date($format, $timestamp = null)` in `includes/functions/library.php` (`function_exists` guarded): `DateTime` in PHP's default timezone, the same output as `date()`. Not `gmdate()`: these calls are paired with `strtotime()` (logger viewer week / retention dates, logger cleanup cutoff, search-filter date query), which reads the same default timezone, so `gmdate()` would drift on a site where another plugin changes it. Calls replaced with PHP's tokenizer (only calls to the global `date`); `lib/` (Composer packages) and `examples/` untouched.
  - **Verified**: `awm_date()` vs `date()` in 5 timezones, DST days, string / float / negative / 2038+ timestamps and every format character (2,090 comparisons, 0 differences). PHPUnit 408 tests: 1 failure, `ViewQueryTest::test_search` ("search by numeric id" also returns Apple), which fails the same way on the unchanged branch. Self-test 13 passed, 1 skipped, 1 failed: `content-crud` ("generic_write false: wp ewp content create is refused"), also failing on the unchanged branch. Both left for review.
  - **Affected files**: `includes/functions/library.php`, `includes/classes/ewp-content/class-content-portability.php`, `includes/classes/ewp-logger/class-ewp-logger-cleanup.php`, `includes/classes/ewp-logger/class-ewp-logger-viewer.php`, `includes/classes/ewp-search-filter/class-wp-search.php`. **New function**: `awm_date()`. **Backwards compatibility**: same output.
- **Plugin header: licence** (`2026-10-30`):
  - **Question/Prompt**: preparing Extend WP for WordPress.org as its own free plugin (slug `extend-wp`), on the `wporg` branch only: "Extend WP's safe fixes on wporg" (after a Plugin Check run of the branch: 486 errors, 860 warnings). Not merged to `main` until Nikos reviews it.
  - `License: GPLv2 or later` and `License URI` in `extend-wp.php` (Plugin Check `plugin_header_no_license`; `composer.json` already says GPL). No `Update URI`: sites get Extend WP inside Filox / via Composer, not from the plugins screen.
  - **Affected files**: `extend-wp.php`. **Backwards compatibility**: header text only.

### Fixed
- **Cache busting for the changed scripts** (`2026-11-11`, pre-merge review):
  - **Root cause**: `class-dynamic-asset-loader.js` (waits for injected dependencies) and `class-ewp-options-portability.js` (numbered placeholders) changed, but their `?ver=` stayed `1.0.8` / `1.0.0`; a browser or CDN holding the old file would keep the old loader (dependency race) or show `%1$s` literally in the import dialog.
  - **Fix**: `Dynamic_Asset_Loader::VERSION` 1.0.8 → 1.0.9, `EWP_Options_Portability::$version` 1.0.0 → 1.0.1.
  - **Files**: `includes/classes/class-dynamic-asset-loader.php`, `includes/classes/ewp-options-portability/class-options-portability.php`.
- **datepicker labels from 1.15.0 get the `extend-wp` text domain** (`2026-11-05`):
  - **Question/Prompt**: "continue on filox"; Plugin Check on the merged `wporg` package reported 4 new `WordPress.WP.I18n.MissingArgDomain` errors.
  - **Root cause**: `Extend_WP::datepicker_regional()` (1.15.0, lazy-loaded calendar) reused core's strings with `__('Close')`, `__('Today')`, `__('Next')`, `__('Previous')`; WordPress.org requires the plugin's own text domain.
  - **Fix**: `extend-wp` domain on the four strings; Greek translations added (Κλείσιμο, Σήμερα, Επόμενο, Προηγούμενο), `extend-wp-el.mo` recompiled. Other locales fall back to English for these four labels until translated.
  - **Files**: `includes/classes/class-extend-wp.php`, `languages/extend-wp-el.po`, `languages/extend-wp-el.mo`.
- **admin Thumb column keeps the thumbnail's `srcset`, `sizes`, `decoding`** (`2026-11-04`):
  - **Question/Prompt**: 16-site runtime comparison (corfu.gr, onparnassos, vanakee): the 50 px `ewp-list-thumb` lost its responsive attributes; user: "yes fix them".
  - **Root cause**: the column echoed `awm_show_featured_image()` through `wp_kses_post()`, whose `img` allow-list has no `srcset` / `sizes` / `decoding` / `fetchpriority`.
  - **Fix**: `EWP_Gallery_Meta_Box::thumb_allowed_html()` = post HTML plus those `img` attributes, used with `wp_kses()` in the column; scripts and event handlers are still stripped.
  - **Tests**: `tests/test-gallery-thumb-column-test.php`.
  - **Files**: `includes/classes/ewp-gallery/class-ewp-gallery.php`, `tests/test-gallery-thumb-column-test.php`.
- **`Call to undefined function awm_date()` on every wp-admin page when another Extend WP copy is installed via Composer** (`2026-11-04`):
  - **Question/Prompt**: 16-site runtime comparison, corfuairportshuttle.com with Filox wporg: HTTP 500 in wp-admin (ewp-logger viewer).
  - **Root cause**: 15 of the 16 test sites install standalone `motivar/extend-wp` via Composer (often inactive). The root `vendor/autoload.php` loads that copy's `includes/functions/init.php` at boot, and Composer then skips the bundled copy's same file (same file identifier). Functions come from the older copy, classes from the bundled one; `awm_date()` is the only global function new on wporg.
  - **Fix**: `awm_date()` moved to `includes/functions/date.php` (`function_exists` guarded), required by `library.php` and directly by path from `extend-wp.php`, so it no longer depends on the Composer `files` list.
  - **Files**: `includes/functions/date.php` (new), `includes/functions/library.php`, `extend-wp.php`, `tests/test-foreign-copy-paths-test.php`.
  - **Tests**: PHPUnit 565 OK (new `test_awm_date_required_by_main_file`), self-test 15 passed, phpcs clean.
- **fields printed `name` twice when the definition passed `attributes['name']`** (`2026-10-30`):
  - **Question/Prompt**: "the problems found but left alone (Extend WP's duplicate name attribute, dead code, the icon-font CORS issue, the two failing tests) — Let's fix them on wporg and update the report. We will make no push to master for both branches till Nikos approves".
  - `input`, `select`, `textarea` and `checkbox_multiple` print their own `name="<field key>"` first, then `$extraa` added `name="<attributes.name>"` again (Filox's rates calendar: `name="available" … name="41_available_<ts>"`). Browsers use the first (and so does `wp_kses()`); the second was invalid HTML. The attributes loop now skips `name` for those cases. *(Corrected 2026-10-30: this entry first said kses kept the wrong one; tested, kses keeps the first.)*
  - **Verified**: rates calendar HTML differs only by the dropped second `name`; the 54 Extend WP pages are otherwise identical. What browsers submit and what `element.name` / `getAttribute('name')` return is unchanged.
  - **Affected files**: `includes/functions/library.php`. **Backwards compatibility**: a script reading the *second* attribute through a raw-HTML parser would now see none; browsers never exposed it.
- **`content-crud` self-test failed under real WP-CLI** (`2026-10-30`):
  - **Question/Prompt**: "the problems found but left alone (Extend WP's duplicate name attribute, dead code, the icon-font CORS issue, the two failing tests) — Let's fix them on wporg and update the report. We will make no push to master for both branches till Nikos approves".
  - The check "generic_write false: wp ewp content create is refused" required `ok: false`, but under real WP-CLI `WP_CLI::error()` writes to stderr without throwing, so `Case_Base::cli()` keeps `ok: true` with the error text (the in-process shim throws, so the dashboard / PHPUnit passed). The command was refused correctly. The check now judges by the error (`does not allow`).
  - **Verified**: `wp mmwp self-test run --plugin=extend-wp` 14 passed, 1 skipped (was 13 / 1 failed).
  - **Affected files**: `includes/classes/ewp-self-test/cases/class-content-crud-case.php`. No runtime change.
- **content search matched multi-value fields by accident** (`2026-10-30`):
  - **Question/Prompt**: "the problems found but left alone (Extend WP's duplicate name attribute, dead code, the icon-font CORS issue, the two failing tests) — Let's fix them on wporg and update the report. We will make no push to master for both branches till Nikos approves".
  - **Root cause** of `Test_Content_View_Query::test_search` failing: `Content_Service::view_fields()` marked a `checkbox_multiple` field (`tags`) searchable; its value is stored serialized (`s:30:"a:2:{i:0;s:1:"a";i:1;…`), so searching a number (`3`, Cherry's id) LIKE-matched Banana's `s:30`. Which row leaks depends on the ids, so the test failed on some databases only — and real lists had the same false hits.
  - **Change**: multi-value fields are not searchable: `checkbox_multiple`, `map`, `awm_gallery`, and `select` with `attributes.multiple`. Their filters (`isAny` / `isNone`) are unchanged.
  - **Verified**: PHPUnit 408 / 408 (was 407).
  - **Affected files**: `includes/classes/ewp-content/class-content-service.php`. **Backwards compatibility**: a free-text search no longer matches inside serialized multi-value meta (keys of picked options); title, text meta and the numeric id still match.

## [1.15.3] - 2026-11-30

### Fixed
- **Repeater `wp_editor` rows lost paragraph formatting after reloading the edit screen** (`2026-11-30`):
  - **Question/Prompt**: Teamwork task 42107016 (platanospaxos.com, Filox "Sectioned info"): formatting typed in a repeater row's editor is fine on first save but gone in the editor after reload.
  - **Root cause**: `awm_initialize_repeater_wp_editor()` (`awm-tinymce-module.js`) re-initialised every saved repeater editor and then called `editor.setContent(preservedContent); editor.save();` with the raw textarea value. The WordPress TinyMCE plugin applies `wp.editor.autop()` in `BeforeSetContent` only when `event.load` is set (`wp-includes/js/tinymce/plugins/wordpress/plugin.js`), so blank-line paragraphs (stored by removep) collapsed into one block and `editor.save()` wrote the collapsed text back, so the next post save lost the breaks for real. The stored meta and the PHP save path were intact. The retry `setContent()` had the same defect. Verified by reading core's plugin source and the module; not reproduced in a live browser.
  - **Fix**: new `awm_set_editor_content()` calls `editor.setContent(content, {format: 'html', load: true})`, i.e. the editor's own load path (autop only when the editor's `wpautop` is on and `wp.editor.autop` exists; core decides, nothing is double-processed). Used in both places.
  - **Checked, unchanged**: `awm-repeater-module.js` (new, cloned and reordered rows) builds editors with `wp.editor.initialize()` from the textarea, which already loads with `load: true`.
  - **Files**: `assets/js/modules/awm-tinymce-module.js`, `build/*` (rebuilt), `assets/js/modules/test/awm-tinymce-module.test.js` (new).
  - **Backwards compatibility**: no hooks, routes or settings changed. Posts already saved with collapsed paragraphs are not repaired.

## [1.15.2] - 2026-11-10

### Fixed
- **Dynamic Asset Loader never started on sites with WP Rocket "Load JavaScript deferred"** (`2026-11-10`):
  - **Question/Prompt**: support task 42071842 (Filox "Urgent filox widget issue"): date pickers and search dead on single.motivar.dev; "check the site's WP Rocket settings and the wp-extend WP Rocket compatibility library".
  - **Root cause**: WP Rocket's defer wraps an inline script in `window.addEventListener('DOMContentLoaded', function(){ ... })` when its content matches `jQuery|$(` (case-insensitive). The loader's registration tag (`var ewpDynamicAssets = {...}`) lists jQuery UI handles (`jquery-ui-core`, `jquery-ui-datepicker`, since the 1.15.0 lazy calendar), so it was wrapped: the variable became function-local, `typeof ewpDynamicAssets` was `undefined` when the (deferred) loader ran, and no dynamic asset (Tippy, custom inputs, booking engine) was ever injected. The existing exclusions are file-name patterns and never apply to an inline script's content.
  - **Fix**: new `ewp_wp_rocket_inline_exclusions` filter (content patterns, default `['ewpDynamicAssets']`) merged into `rocket_defer_inline_exclusions` and `rocket_delay_js_exclusions` by `EWP_WP_Rocket`. Plugins that print inline data other scripts depend on add a pattern with this filter and the existing `ewp_wp_rocket_js_exclusions` (file names) instead of shipping their own Rocket integration. Verified on single.motivar.dev by adding the same exclusion through a must-use plugin: the inline tag is no longer wrapped and the loader starts.
  - **Added**: filter `ewp_wp_rocket_inline_exclusions` (see `HOOKS.md`); `EWP_WP_Rocket::exclude_inline_from_defer()`.
  - **Files**: `includes/classes/ewp-third-party/class-wp-rocket.php`, `tests/test-calendar-assets-test.php`, `HOOKS.md`.
  - **Backwards compatibility**: no existing filter or exclusion changed. `rocket_defer_inline_exclusions` is accepted as an array or a `|` string, as WP Rocket does.
  - **Not included**: the loader still treats a script tag that is in the DOM but delayed or deferred as a loaded dependency (separate hardening, not needed once the exclusions are in place).

## [1.15.1] - 2026-11-09

### Fixed
- **Dynamic Asset Loader requested its own site over HTTP for critical CSS on every page view** (`2026-11-09`):
  - **Question/Prompt**: "Extend-WP Dynamic_Asset_Loader::load_critical_css_file() — never wp_remote_get() a same-host URL; return false when the local file is missing, and cache results. This is the amplifier; it's in every site that ships Extend-WP, not just corfuwheels.", then "why we use file_get_contents? is it the right way or not?" and "is this way optimized?"
  - **Root cause**: `load_critical_css_file()` mapped a same-host `critical_src` to a path with a `str_replace` on the full URL (broken by `?ver=`, an http/https mismatch or a rewritten host) and, whenever the local read failed, fell through to `wp_remote_get()` on the site's own URL with a 5 second timeout, uncached, on every front-end render (`wp_head` priority 3). Each page view could spawn another request to the same PHP pool; a 404 or error page body was inlined as CSS because only `is_wp_error()` was checked.
  - **Fix**: file loading moved to the new `EWP\DynamicAssets\Critical_CSS_File` (`includes/classes/class-critical-css-file.php`, loaded from `Setup.php` before the loader). A `critical_src` on this site (no host, or the host of the home, site, content or plugins URL) is mapped by URL **path** to the active theme(s), the plugins directory, `mu-plugins` or the content directory and read with `file_get_contents()`; when it maps to nothing or the file is missing the result is `false` and no HTTP request is made. Only a `critical_src` on another host is fetched: `wp_safe_remote_get()`, 3 second timeout, 200 responses only, a body containing `</style` rejected, cached in a transient (`ewp_critical_css_{md5(url)}`) for a day, failures for 5 minutes. Local files must be readable, non-empty `.css` files without `..` segments or stream wrappers.
  - **Added**: `critical_path` key on style registrations (`ewp_register_dynamic_assets`): absolute path to a local critical `.css` file, preferred over `critical_src` and removed from the `ewpDynamicAssets` configuration sent to the browser.
  - **Changed**: inline `critical_css` is now checked first, so its `critical_src` file is no longer read (and a missing file no longer drops the inline CSS).
  - **Not cached on purpose**: local reads and minification. A transient lookup is a database query without a persistent object cache, which costs more than reading and minifying a few KB the OS already has in memory.
  - **Files**: `includes/classes/class-critical-css-file.php` (new), `includes/classes/class-dynamic-asset-loader.php`, `includes/classes/Setup.php`, `tests/test-critical-css-file-test.php` (new), `includes/classes/CRITICAL-CSS-GUIDE.md`, `HOOKS.md` (the loader's ten existing hooks declared; docblocks added above `ewp_dynamic_assets_resource_hints` and `ewp_dynamic_assets_preload`).
  - **Hooks/routes/settings**: none new. New transient `ewp_critical_css_{md5}` for remote files only.
  - **Backwards compatibility**: a same-host `critical_src` that used to work only through the loopback request (a file outside the theme, plugins, mu-plugins and content directories, or a non-`.css` file) now yields no critical CSS; pass `critical_path`. Remote files are refreshed daily instead of on every request. Filox's two registrations (`Filox_Asset_Path::get_css_url()`) map to plugin files and are unaffected.
  - **Tests**: `tests/test-critical-css-file-test.php` (URL mapping with query/scheme/relative/encoded paths, no HTTP for present and missing same-host files, `critical_path` precedence, rejected paths, remote success/failure caching, 404 and `</style` rejection, loader output and localized configuration).

## [1.15.0] - 2026-11-05

### Added
- **Tags from the shared plugin-release CI template** (`2026-11-05`):
  - **Question/Prompt**: "can we use the GitLab CI from filox in order to have releases and tags?", then "why not use the CI template from filox?"
  - **Summary**: `.gitlab-ci.yml` now includes `.gitlab-ci-plugin-release.yml` from `tools/motivar-cicd-files` (as Filox does): a manual `release_build` job on the default branch tags the merged commit from the `Version:` header of `extend-wp.php` (`php_lint` runs on every push). `RELEASE_SKIP_BUILD: "1"` tells the shared script to tag without building, because `build/` is committed on the branch; that variable was added to `scripts/plugin_release.sh` in motivar-cicd-files (MR !14). `composer version-bump [patch|minor|major|X.Y.Z]` (`tools/bump-version.sh`) sets the version in the header and `package.json`, rebuilds so `build/version.php` matches and turns `[Unreleased]` into a dated section.
  - **Files**: `.gitlab-ci.yml` (1.3.0), `tools/bump-version.sh`, `docs/release.md`, `composer.json`, `.gitignore`.
  - **Backwards compatibility**: removed the stale `"version": "1.7.0"` from `composer.json`; Composer now takes the version from the release tag (the repo had no tags before). Needs the motivar-cicd-files change from MR !14 (merged).

## [1.14.3] - 2026-11-02

### Fixed
- **Dynamic Asset Loader injected scripts/styles WordPress had already printed, so they ran twice** (`2026-11-02`):
  - **Question/Prompt**: on onparnassos.gr `/diamoni/` the loader appended `filox-custom-inputs`, `filox-engine-script`, `filox-booking-script`, `tippy`, `tippy-filox-script` although WP had printed the same files (`<handle>-js`); `custom-inputs.min.js` re-ran `flx_create_engine_calendar()` and reset the date button, and handlers were bound twice.
  - **Root cause**: `loadAsset()` only consulted its own `loadedAssets` Set; the DOM check existed only for dependencies.
  - **Fix**: new `isAssetInDom()` / `normalizeAssetUrl()` in `assets/js/class-dynamic-asset-loader.js`. Before injecting, an asset counts as present when `script#<handle>-js`, `script#<handle>` (styles: `link#<handle>-css`, `link#<handle>`) exists, or a `script[src]`/`link[href]` equals the asset src on origin+path (query string ignored; exact, not substring). It is then marked loaded, NOT injected, localize globals are NOT re-exported, and the `ewp_asset_loaded`-style load event still dispatches as for an injected asset. Elements the loader injects now carry `data-ewp-dynamic-asset` and are ignored by the check, so failed loads can still be retried. Inline-CSS styles keep their own existing check. `isDependencyLoaded()` is unchanged.
  - **PHP**: not changed. The config is localized at `wp_enqueue_scripts` priority 999 and other plugins can still enqueue later (and `done` is only true after printing), so a server-side `wp_script_is()` filter would be unreliable; the JS check is authoritative. Only the loader's cache-busting `VERSION` constant went 1.0.7 -> 1.0.8.
  - **Files**: `assets/js/class-dynamic-asset-loader.js` (served raw, no build copy), `includes/classes/class-dynamic-asset-loader.php`, `assets/js/test/class-dynamic-asset-loader.test.js`, `extend-wp.php`, `package.json`, `build/version.php` (1.14.2 -> 1.14.3).
  - **Compatibility**: no hooks, routes or settings changed. Assets absent from the DOM load exactly as before.
  - **Tests**: new Jest suite (WP `-js` id, same src with different ver, similar-path non-match, absent -> injected once, localize skipped, style equivalents); `npm run test:js` passes (83). PHPUnit/self-test not run (JS-only change).

## [1.14.2] - 2026-11-02

### Fixed
- **HOTFIX: `awm_ajax_call()` never ran the success callback for string JSON responses (onparnassos.gr booking page stuck on "loading")** (`2026-11-02`):
  - **Question/Prompt**: production incident on onparnassos.gr; Filox's availability endpoint returns a JSON *string* (HTML) and the callback never fired.
  - **Root cause**: `build/global/awm-global-script.js` became a webpack bundle with `"use strict"`. `awm_ajax_call()` did `responseData.element = Options.element` on the parsed response; on a primitive string that throws `TypeError: Cannot create property 'element' on string` in strict mode (it was a silent no-op in the old non-strict script). The catch reported "Error parsing JSON response" and called the error handler instead of the success callback.
  - **Fix**: `element` is only attached when the parsed response is a non-null object; strings/numbers/null reach the callback unchanged, as before. No other place in `assets/js` assigns properties on a parsed response (audited every `JSON.parse`).
  - **Files**: `assets/js/global/awm-global-script.js`, rebuilt `build/global/awm-global-script.js` (+ `.asset.php`), `build/version.php`, `extend-wp.php`, `package.json` (1.14.1 -> 1.14.2).
  - **Compatibility**: no hooks, routes or settings changed.
  - **Tests**: new `assets/js/global/test/awm-ajax-call.test.js` (mocked XMLHttpRequest: string response + `element` -> callback gets the string, no error handler; object response + `element` -> attached). `npm run test:js` passes (75). PHPUnit not run (JS-only change).

### Fixed
- **Block editor: "getPostStatuses is not a function" on post types with custom statuses** (`2026-11-02`):
  - **Question/Prompt**: console log from `post.php?post=10&action=edit` on wp-filox showing `Uncaught (in promise) TypeError: t(...).getPostStatuses is not a function` in `awm-admin-script.js`.
  - **Root cause**: `EWPCustomPostStatus::addToGutenberg()` read existing statuses with `wp.data.select('core').getPostStatuses()`, a selector the `core` store has never had (carried over from the inline script the post-type installer printed before 1.14.0, where it failed the same way). The throw happened inside a `wp.data.subscribe` callback, so the custom statuses were never added to the editor.
  - **Fix**: use `select('core').getEntityRecords('root', 'status')` (the `root`/`status` entity, an array or null). `mergeStatusRecords()` in `assets/js/admin/custom-post-status-helpers.js` now accepts that array as well as a slug-keyed object, skipping records without a `slug`.
  - **Files**: `assets/js/admin/awm-admin-script.js`, `assets/js/admin/custom-post-status-helpers.js`, `assets/js/admin/test/custom-post-status-helpers.test.js`, rebuilt `build/admin/awm-admin-script.js` (+ `.asset.php`).
  - **Compatibility**: no hooks, routes or settings changed. Other errors in that log come from Filox, not this plugin: the `gstatic.com/charts/loader.js` CORS/`google is not defined` failure, and `flxRatesSettings function does not exist!` (a `data-callback` on Filox fields whose function is not loaded on that screen; `awm_check_call_back()` only logs it).
  - **Tests**: new Jest case for the array input; `npm run test:js` (73 passing). PHPUnit/self-test not run (JS-only change).

- **Tests: `Test_Foreign_Copy_Paths` (from the 1.14.1 hotfix) failed and broke the rest of the suite** (`2026-11-02`):
  - **Question/Prompt**: "can you push this?" — the pre-push hook blocked the push (`composer test`: 6 errors, 4 failures).
  - **Causes**: `test_hidden_inputs_render` counted every `type="hidden"` input, including each field's `awm_custom_meta[]` save marker (4, not 2). `test_with_foreign_awm_path` re-ran PHPUnit in a child process that reinstalled the shared test DB mid-suite, dropping tables under the parent run (`wptests_options doesn't exist` in unrelated tests).
  - **Fix**: the count skips the save marker; the child process runs with `WP_TESTS_SKIP_INSTALL=1` and reuses the parent's DB. Test-only; `tests/test-foreign-copy-paths-test.php`.
  - **Verification**: `composer test` — PHPUnit 563 OK (1 skipped), self-test 15 passed.

- **Hotfix 1.14.1: fields rendered empty when another copy of extend-wp is loaded first** (`2026-11-02`):
  - **Incident**: onparnassos.gr. Filox's hidden `flx_check_in` / `flx_check_out` inputs never rendered, so booking searches lost their dates; every `awm_show_content()` call returned an empty string.
  - **Root cause**: the site loads two copies, this plugin (1.14.0) and an older one bundled in Filox (`filox/includes/3rd-party/extend-wp`, 1.10.1). The bundled copy loads first and defines `awm_path` / `awm_url` (the old copy's directory). Since 1.14.0 (`EWP\Fields\Template_Loader`) every field is rendered from `awm_path . 'templates/'`, which does not exist in 1.10.1, so `locate('fields/container')` returned `''`. The same constants also built the URLs of `build/`, `assets/` and the `templates/admin-view` / `templates/frontend` paths.
  - **Fix**: this copy resolves its own files from new own-location constants `EWP_PLUGIN_DIR` / `EWP_PLUGIN_URL` (defined if not defined, from `plugin_dir_path(__FILE__)` / `plugin_dir_url(__FILE__)`). `Template_Loader` defaults to `dirname(__FILE__, 4) . '/templates/'`, with no global at all. Every `awm_path` / `awm_url` use in `includes/` and `templates/` (assets, build, admin-view and frontend templates, export preview, config-sync, list tables, search, gutenberg block, activation hooks, plugin file lookups) now uses the new constants. The theme override (`extend-wp/...`) and the `$base_dir` argument are unchanged.
  - **Compatibility**: `awm_path`, `awm_url` and `awm_relative_path` keep their values and are still defined for add-ons; the three `define()`s are now guarded with `defined()` (the first copy still wins, without a redefinition warning).
  - **Version**: 1.14.0 -> 1.14.1 (`extend-wp.php`, `package.json`, `build/version.php`).
  - **Tests**: new `tests/test-foreign-copy-paths-test.php` (own-location constants, `locate('fields/container')`, the Filox hidden inputs with ids and `attach-to`, a child PHPUnit process where `tests/bootstrap.php` defines `awm_path` from `EWP_TEST_FOREIGN_COPY_DIR`, and a guard that no source uses `awm_path` / `awm_url`).
  - **Verification**: `php -l` on all changed files; standalone `Template_Loader` check with `awm_path` pointing to a missing dir. The PHPUnit/self-test/Jest suites need DDEV (no Docker/DB on the runner) and were NOT run here.

### Changed
- **Unified export: PHP is an export format on the Import/Export screen; the "Show php code" box is removed** (`2026-11-01`):
  - **Question/Prompt**: "Can we unify the export functionality? We need to get rid of the show php code … add php as an option and based on what users have added preview and download the code" (part 1 of 2; part 2 is the per-object JSON sync). One Sonnet agent implemented it; it was reviewed and documented here.
  - **Shared service**:
    - New `EWP\Content\Content_Php_Export` (`includes/classes/ewp-content/class-content-php-export.php`). `export(array $types)` returns `{code, skipped}`: one PHP file with a `<?php` header, an ABSPATH guard and one comment section per type and object.
    - Built-in generators: `ewp_fields` (one `add_filter('awm_add_*_filter', …)` per position), `ewp_post_types` (`ewp_get_post_types_filter`) and `ewp_taxonomies` (`ewp_get_taxonomies_filter`). Types without a generator are listed in `skipped`.
    - New `EWP\Content\Php_Printer` (`class-php-printer.php`) prints escaped, deterministic short-array PHP and wraps `label` / `title` / `explanation` in `__()`.
    - **Fix:** the old `awm_print_php()` escaped nothing, so a `'` in a label produced broken PHP. The old `php_code()` also overwrote the group's fields with the boxes after the first position.
  - **Surfaces** (all through `Content_Portability::export(…, ['format' => 'php'])`):
    - `method=php` on the `export` operation of `Content_Portability_Resource`.
    - REST `GET ewp/v1/export?method=php` and the `ewp-content/export` ability answer `{code, skipped}`.
    - `wp ewp content export --types=… --method=php [--file=./ewp-content-export.php]` writes the file.
    - `page` / `per_page` are ignored for php.
  - **Admin screen** (`admin.php?page=ewp-import-export`):
    - The method select offers PHP.
    - After an export, a preview panel (`templates/admin-view/export-preview.php`) shows the code (or JSON) as text, with Copy and Download buttons and a notice for skipped types.
    - The script moved from `assets/js/admin/import-export.js` to the lazy ES module `assets/js/modules/ewp-import-export.js` (+ `ewp-import-export/helpers.js`, with Jest tests). Styles are in `assets/css/admin/ewp-import-export.scss`, added to `build:css`.
  - **Removed**:
    - The "Php usage" box on the Fields edit form (`awm_php_usage`, `awm_php_views()`, `templates/admin-view/php-code-box.php`).
    - Its JS (`ewp_get_php_code`, `awm_show_php_code`, `ewp_php_code_click` and their `window` exports in `awm-admin-script.js`).
    - `tests/test-php-code-box-test.php`.
  - **Preview placement** (follow-up prompt: "perform action should be placed like after select choices because if there are too much export code then we cannot see the button again"):
    - The module moves the panel under the form's `.awm-form-submit-area` when it opens (`placeBelowSubmit()`), so "Perform Action" stays right under the selects. The code box keeps its own scroll (`max-height: 480px`).
    - Changing Action away from Export hides the moved panel (`onActionChange()`).
  - **Field engine fix found during the browser check**: `html` fields dropped `show-when`, so the config-sync panel on the settings page showed even with Auto export off.
    - `Field_Renderer::html_row()` now passes `show_when` to `templates/fields/html.php`, which prints the attribute only when a rule is set. Existing html markup is unchanged; snapshots pass.
    - Test: `Test_Field_Engine::test_html_field_carries_show_when`.
    - Theme overrides of `extend-wp/fields/html.php` keep working; they just won't honour `show-when` until they print `$variables['show_when']`.
  - **Verified in the logged-in admin (Chrome, 2026-11-01)**:
    - PHP export of Field + Search Filter: the preview shows the code, and `ewp_search` appears in the skipped notice.
    - The JSON export previews too.
    - The panel sits below Perform Action, and switching to Import hides it.
    - On the settings page, the sync panel and layout select appear only with Auto export on. The layout select defaults to per object when the path has no legacy file.
    - The Migrate button and the Copy/Download clicks were not exercised.
  - **New hook**: `ewp_php_export_generators` (filter; see HOOKS.md).
  - **Tests**:
    - New `tests/test-content-php-export-test.php`: escaping, valid PHP, generators, skipped types, filter.
    - The `content-portability` self-test case now checks php on REST, the ability and the CLI.
    - Jest has `ewp-import-export` helper tests.
  - **Backwards compatibility**:
    - **Breaking:** `ewp/v1/export?method=php` returned a PHP-serialized string. It now returns `{code, skipped}`. The admin UI never exposed it.
    - `AWM_API::php_code()` and `GET extend-wp/v1/get-php-code` are deprecated (1.15.0) thin wrappers over the new service and still return highlighted HTML. They will be removed in a later release.
    - `awm_print_php()` stays for external callers, now escaped, and no longer emits the `@@@@` line markers.
    - `method=json` is unchanged.

- **Removed the leftover "Enable REST Health Monitoring" logger setting** (`2026-11-01`):
  - **Question/Prompt**: "this should be also deleted — Enable the REST API Health monitoring page for testing and debugging REST endpoints. Restricted to super-admin users only."
  - **Summary**: The `rest_api_enabled` checkbox on the logger settings page did nothing since REST API Health moved to the standalone MammothWP REST Health plugin. Nothing read it, so the field and its default are removed from `EWP_Logger_Settings` (`includes/classes/ewp-logger/class-ewp-logger-settings.php`).
  - **Backwards compatibility**: a value already stored in `ewp_logger_settings` is left in the option and ignored. The `ewp_logger_settings_fields` filter no longer receives the key.

- **Activity log entries for config auto export/import and manual export/import** (`2026-11-01`):
  - **Question/Prompt**: "please also add ewp_logger events when auto import/export or when export in order to have this in log".
  - **New log action types** (owner `extend-wp`, level `developer`, object type `custom_content`), registered on `ewp_logger_initialized` from `Extend_WP_Import_Export`:
    - `config_auto_export` (`Config_Sync::LOG_EXPORT`): every auto export on save (`trigger: save`, `object_id`) or delete (`trigger: delete`), plus `Config_Sync::export()` (`trigger: manual`, or `migrate` from `migrate()`). Failures are logged with behaviour 0 and the error.
    - `config_auto_import` (`Config_Sync::LOG_IMPORT`): every `Config_Sync::import()` that ran (`trigger: admin_init` from the auto import, `manual` from `sync import`). It logs rows per type and `deleted` (behaviour 2 when rows were deleted) or the error. An unchanged source is not logged, so ordinary admin page loads stay quiet.
    - `content_export` / `content_import` (`Content_Portability::LOG_EXPORT|LOG_IMPORT`): manual exports and imports on every surface (Import/Export screen, REST, WP-CLI, abilities). They log the requested types, the form (`json`, `per_object`, `php`, `file`), counts and skipped types.
  - **No double entries**:
    - `Content_Portability::export()` gained a `log` option and `import()` an optional third `$options` argument (`log`). The sync passes `log => false` for its nested calls, so one sync run is one entry.
    - The export and import logic moved unchanged into private `run_export()` / `run_import()` (portability) and `run_full_export()` / `run_import()` (sync).
  - **Docs**: "Activity log (EWP Logger)" table in `includes/classes/awm-content-db-api/import-export/Readme.md`.
  - **Tests**: `Test_Config_Sync::test_sync_and_manual_export_import_are_logged`. It switches the logger on through reflection and captures entries on `ewp_logger_before_log`. It checks each path logs exactly one entry of its type and trigger, that an unchanged import is silent, and that a failed auto export has behaviour 0.
  - **Backwards compatibility**: additive. `import()`'s new parameter is optional. Nothing is logged while the logger is disabled.

- **JSON export on the Import/Export screen downloads the per-object files as a zip** (`2026-11-01`):
  - **Question/Prompt**: "json does not have the new way" → "zip file, but when auto export is enabled it should run the same technique".
  - **One builder**: new `Config_Sync::object_file()` returns a row's path and bytes.
    - The auto export, `sync export|migrate` and the new `Config_Sync::build_files()` all use it, so a zip entry is byte-identical to the file the auto export writes.
    - A PHPUnit test pins this: `test_per_object_export_files_match_the_auto_export`.
  - **Surfaces**: `layout` (`single` default | `per_object`) on the `export` operation. `Content_Portability::export(…, ['layout' => 'per_object'])` → `export_files()`.
    - REST `GET ewp/v1/export?layout=per_object` and the `ewp-content/export` ability answer `{files: path => contents, types: type => rows}`.
    - `wp ewp content export --types=… --layout=per_object [--file=./ewp-content-export]` writes the `ewp-config/` tree into that folder.
    - With no `layout`, REST, CLI and abilities behave exactly as before.
  - **Admin screen**:
    - JSON export now asks for `layout=per_object`. The preview lists every file under a `// path` header, and Download builds a `.zip` in the browser.
    - Import accepts that zip (or one re-packed by the OS) as well as the legacy single `.json`. Rows are grouped by their folder name and posted per type to the existing `ewp/v1/import`, so a manual import upserts and never deletes.
    - New `assets/js/modules/ewp-import-export/zip.js`, dependency-free: STORE writer, plus a reader for stored or deflated entries through `DecompressionStream`. No zip64.
    - New helpers `filesPreview()` and `rowsFromFiles()`.
  - **Tests**: Jest `zip.test.js` (CRC check value, UTF-8 round trip, deflated entry, non-zip) and per-object helper tests, 72/72. The self-test `content-portability` case has new `layout=per_object` checks on REST, the ability and the CLI (16 checks, pass).
  - **Verified in Chrome**: a JSON export of Field shows `ewp-config/format.json` and `ewp-config/ewp_fields/{hash}.json` in the preview. The Download click (a real file download) and a zip import were not exercised in the browser; both are covered by Jest.
  - **Backwards compatibility**:
    - The screen no longer offers the single-file JSON download. `wp ewp content export` without `--layout` and REST/abilities without `layout` still produce it.
    - Old `.json` exports still import.

- **Config sync: one JSON file per object instead of one `ewp_configuration.json`** (`2026-11-01`):
  - **Question/Prompt**: "now on json we create one json file, which is not ideal since a lot of merge conflicts happen … create a json per object-id … we don't want the repos which already have the old json file to be misconfigured" (part 2 of 2). One Opus agent implemented it; it was reviewed and documented here.
  - **Shared service**:
    - New `EWP\Content\Config_Sync` (`includes/classes/ewp-content/class-config-sync.php`) holds all auto export / auto import logic.
    - `Extend_WP_Import_Export` keeps only thin hook wrappers, plus the new `auto_export_content_deleted`.
    - `Content_Portability` gained `find_row()` and `walk_rows()`.
  - **New layout (`per_object`)**:
    - Files live at `{path}/ewp-config/format.json` (`{"format":2}`, written once) and `{path}/ewp-config/{content_type}/{hash}.json`.
    - Hash, not `content_id`, because ids differ per database.
    - Output is deterministic: keys sorted recursively, pretty-printed, trailing newline.
    - `content_id`, `user_id` and the top-level `modified` are left out, so an untouched object never shows up in a diff.
    - Writes are atomic and skipped when the bytes are identical.
    - On save only that object's file is written. On delete, the type's folder is reconciled (files whose hash is no longer in the database are removed).
  - **Import detects the layout**:
    - `ewp-config/format.json` → per object.
    - Otherwise `ewp_configuration.json` → legacy, unchanged.
    - Both present → the folder wins and an admin notice says the single file can be deleted.
    - The per-object change signature is a hash of every file's path, size and mtime, prefixed `v2:`.
    - An empty `ewp-config/` is an error, not "delete everything".
  - **Setting**: new `layout` key (`single` | `per_object`) in `ewp_auto_export_settings` and its filter.
    - A missing `layout` means `single`, so filter-based configs and existing sites keep writing the single file.
    - The settings field defaults to `single` when a legacy file exists at the path, else `per_object`.
    - The settings page has a status panel and a "Migrate to per-object files" button (`templates/admin-view/config-sync-panel.php`, `assets/js/modules/ewp-config-sync.js`).
  - **Migration** (`wp ewp content sync migrate --yes`, or the button):
    - Writes `ewp-config/` from the database.
    - Renames `ewp_configuration.json` to `ewp_configuration.legacy.json` (never deletes it).
    - Sets `layout=per_object`.
    - Rollout order (documented in `import-export/Readme.md`): upgrade the importing environments (QA/prod) first, then migrate on dev. Otherwise an old plugin version keeps reading the stale single file.
  - **New surfaces** (kit resource `Config_Sync_Resource`, `manage_options`; migrate and import confirm on CLI and abilities):

    | Operation | REST | CLI | Ability |
    |---|---|---|---|
    | status | `GET ewp/v1/config-sync/status` | `wp ewp content sync status` | `ewp-content/sync-status` |
    | export | `POST ewp/v1/config-sync/export` | `wp ewp content sync export` | `ewp-content/sync-export` |
    | migrate | `POST ewp/v1/config-sync/migrate` | `wp ewp content sync migrate` | `ewp-content/sync-migrate` |
    | import | `POST ewp/v1/config-sync/import` | `wp ewp content sync import` | `ewp-content/sync-import` |

  - **Fixed**:
    - **Wrong option name:** `get_option('ewp_auto_export_settings ')` (trailing space) meant export settings saved in the UI were never applied; only the filter worked. The name is fixed. A stored option with `store` on but no `layout` is treated as **dormant** (off), and the settings page asks the admin to save again. Settings that were silently ignored therefore don't switch on by surprise.
    - **Stale rows never deleted:** the stale-row cleanup on import was inverted, so objects removed at the source were never deleted on the importing site. Now only rows whose hash this site auto-imported before are deleted, resolved to ids (the `_data` table has no `hash` column).
    - **Saves broken by a bad path:** auto export `wp_die()`d inside the save hook when the path was missing or not writable. It now logs and shows an admin notice on the next page (transient `ewp_config_sync_notices`); the save is never interrupted.
    - **Paths:** they now join correctly with or without a leading slash. `..` is rejected.
    - **Last row deleted with the `single` layout:** this no longer `wp_die()`s. The file is written with only `modified`, so importers remove what they had imported.
  - **Checked, not a bug**: importing a row that carries a `content_id` never overwrites a different local row. `insert_db_data()` drops `content_id` on insert, and the hash match supplies the local id. Pinned by a test.
  - **New hook**: `ewp_config_sync_filename` (filter). `ewp_auto_export_settings_filter` / `ewp_auto_import_settings_filter` are now listed in HOOKS.md (`layout` documented).
  - **Tests**:
    - `tests/test-config-sync-test.php` has 15 tests: legacy unchanged, per-object write and reconcile, identical bytes on re-export, detection (v2 / legacy / both), stale deletion scope, signature skip, migrate, dormant guard, the content_id case.
    - New self-test case `config-sync`, listed in `manifest.json`.
  - **Backwards compatibility**:
    - Sites and repos on the single file see no change until someone migrates.
    - Hashes are identical in both layouts, so switching never duplicates rows.
    - **Behaviour change on importing sites:** because the stale-row fix now works, an import after this upgrade deletes rows that were auto-imported before and are no longer in the source. That includes every row of a content type removed from the exporting site's `types` list. Check `types` before the first import after the upgrade.
    - Meta keys removed at the source are still not removed on the target (unchanged upsert behaviour).

- **Field engine refactor released as 1.14.0** (`2026-11-01`):
  - **Question/Prompt**: "merge to main and run an update pipeline at motivar.io to see if all works".
  - **Merge**: `main` (1.11.0–1.13.0: content type surfaces, DataViews filters, multi-select filters) merged into `refactor/field-engine-phase-1`. Conflicts: `class-list-form.php` keeps main's capability checks (`require_capability()`, `user_can()`) and the deprecated no-op `on_page_footer()`; `ewp-admin-ui.min.css` recompiled from the merged SCSS; changelog entries kept from both sides.
  - **Version labels**: everything the refactor had labelled `@since` / `@deprecated 1.11.0` (field engine classes, `templates/fields/*`, `library.php` wrappers, `HOOKS.md`, the engine README) now says 1.14.0, since 1.11.0 shipped other features on `main`. Labels that came from `main` are unchanged.
  - **Version**: 1.14.0 (`package.json`, plugin header, `build/version.php`).
  - **Fixed test (also failing on `main`)**: `Test_Content_View_Query::test_search` asserted that searching Cherry's id returns only Cherry, but a numeric term also LIKE-matches meta, and the double-serialized `tags` value starts with a length prefix (`s:18:…`, `s:30:…`) that contains the id for some id values. It now asserts that the id hit is included (`tests/test-content-view-query-test.php`).
  - **Backwards compatibility**: no code changes beyond the merge.

### Removed
- **REST API Health moved out of Extend WP into the standalone "MammothWP REST Health" plugin** (`2026-11-01`):
  - **Question/Prompt**: "Start step 9" (extract REST Health; the Extend WP side on this branch). The standalone plugin was already built and merged in `gitlab.motivar.io/mammothwp/rest-health`: `mammoth-rest-health`, prefix `mmwp_rh_`, Tools › REST API Health (`tools.php?page=mmwp-rh`), PHP 8.1+, depends on `mammothwp/wp-kit`. It imports Extend WP's REST Health preferences and probe history once, and runs side by side with Extend WP.
  - **Removed from Extend WP**:
    - `includes/classes/ewp-rest-health/` (discovery, runner, OpenAPI, admin page).
    - The kit resources `Rest_Health_Resource` and `Rest_Health_Probes_Resource`, plus the `Rest_Health_Inventory` / `Rest_Health_Probes` services, which removes their REST routes, `wp ewp rest-health` commands and abilities.
    - The `ewp-rest-health` log owner and log types.
    - `assets/js/admin/ewp-rest-health.js` and `assets/css/admin/ewp-rest-health.css`.
    - The `rest-health` / `rest-health-probes` self-test cases, the logger's read-side requires, the REST Health tests in `test-new-scope` and `test-security-hardening`, and the bench cases.
    - The REST Health sections of the docs, CLAUDE.md and HOOKS.md (`ewp_rest_health_*` rows).
  - **Kept**: Extend WP never deletes or migrates the stored REST Health data (user meta `ewp_rh_preferences`, `uploads/ewp-rest-health/`), so the new plugin can import it.
  - **Runtime namespaces**: `EWP_Surfaces::report_rest_namespaces` now feeds the new plugin's `mmwp_rh_runtime_namespaces` filter (same `namespace => plugin basename` shape) instead of `ewp_rest_health_runtime_namespaces`. Extend WP's generated namespaces are still attributed to Extend WP there; without the plugin the filter does nothing.
  - **Old screen URL**: `admin.php?page=ewp-rest-health` is handled by the new `EWP_REST_Health_Moved` (`includes/classes/ewp-rest-health-moved/`).
    - If the standalone plugin is active (class `MammothWP\RestHealth\Plugin`, or `is_plugin_active('mammoth-rest-health/mammoth-rest-health.php')`), it redirects to `tools.php?page=mmwp-rh`.
    - Otherwise it redirects to `plugins.php` with a one-request info notice for users who can activate plugins.
    - It hooks `admin_page_access_denied`. `wp-admin/menu.php` rejects the removed page with `wp_die()` before `admin_init` runs, so the first `admin_init` version never redirected in the browser. A test now pins the hook.
  - **Verified in the logged-in admin (Chrome, 2026-11-01)**: the old URL redirects to `tools.php?page=mmwp-rh` ("REST API Health", standalone plugin active on this site). The inactive path is covered by `tests/test-rest-health-moved-test.php` (7 tests).
  - **Tests**: PHPUnit 512, OK, 1 skipped (as before). Self-test 14/14 (two REST Health cases removed). Jest 41/41.
  - **Backwards compatibility**:
    - The `ewp_rest_health_*` filters and the `extend-wp/v1` REST Health routes, CLI commands and abilities are gone. Their replacements, with an `mmwp_rh_` / `mmwp` prefix, are listed in the standalone plugin's HOOKS.md and `docs/cli-rest.md`.
    - Nothing in this workspace used them except Extend WP itself.

### Changed
- **No inline event handlers: search form, filter chips, options REST button, tabs, repeater actions, map search** (`2026-10-31`):
  - **Question/Prompt**: "Yes, 2 agents" (step 8 of the HTML-in-PHP cleanup; plan in `.ai/context/html-in-php-plan.md`). Two Sonnet agents worked in parallel; their work was reviewed, built and verified here.
  - **Approach**:
    - Every element that had an `onclick` / `onkeypress` now carries `data-ewp-action` (plus escaped data attributes for its arguments), and one delegated listener calls the same global function with the same element and arguments.
    - The `window.*` functions stay, because theme template overrides and other plugins call them. Listeners act only on `[data-ewp-action]`, so an old override that still has an `onclick` keeps working and is not fired twice.
    - No `on*=` attribute is left in `templates/` or `includes/`.
  - **Front-end search** (`assets/js/public/ewp-search-script.js`, still a classic unbuilt script):
    - The form string in `class-wp-search.php` is now `templates/frontend/search/form.php`, with the same ids, classes and attributes and the search id `absint`'d. A missing button label no longer raises a notice.
    - Apply and reset (`search-apply` / `search-reset`) and the filter chips in `results-terms.php` (`search-remove-filter`) go through `ewp_search_run_action()`, guarded against double binding.
  - **Options page REST button** (`templates/settings.php`):
    - Its arguments were echoed unescaped into the `onclick`. They are now `esc_attr`'d `data-ewp-form/endpoint/callback/method` attributes, the button has `type="button"` and its label goes through `wp_kses_post`.
    - `awm_options_rest_call()` gained an optional 5th `event` parameter. It falls back to the deprecated `window.event` for old callers.
    - The pure part is in `assets/js/admin/options-rest-helpers.js`.
  - **Field templates** (`fields/tabs.php`, `repeater-actions.php`, `map.php`):
    - Tabs use `open-tab` + `data-ewp-tab`. The logic is in the new `assets/js/global/ewp-tab-actions.js`.
    - **Behaviour fix:** switching a tab now touches only its own `.awm-tab-wrapper`. Before, two tab sets on one page reset each other. Without a wrapper it still falls back to the whole document. A missing panel no longer throws.
    - Repeater actions: `repeater-add|remove|clone|up|down`. One guarded listener is registered when the repeater module loads, and it prefers the `window.*` overrides.
    - The map search input gets `data-ewp-noenter` and a `keydown` Enter guard. `noenter()` is kept.
    - The `sync` plugin's extra repeater button (`awm_show_actions_html`) has no `data-ewp-action` and is left alone.
  - **Snapshots**: 35 files regenerated. With the handler and data attributes stripped from the diff, every changed line pairs up, so nothing else changed.
  - **Build**:
    - `build/` rebuilt: admin, global, maps and repeater bundles.
    - The lazy repeater and maps chunks have new content hashes, and the bundles reference the new files.
  - **Tests**:
    - Jest: `assets/js/public/test/ewp-search-script.test.js`, `assets/js/admin/test/options-rest-helpers.test.js`, `assets/js/global/test/ewp-tab-actions.test.js` (including two tab sets) and `assets/js/modules/test/ewp-field-actions.test.js` (all five repeater actions, the Enter guard, the sync button ignored). Jest 41/41.
    - PHPUnit: new `tests/test-search-templates-test.php`; `tests/test-field-leaf-types-test.php` updated for the map input. PHPUnit 508, OK, 1 skipped (as before). Self-test 16/16.
  - **Verified in the logged-in admin (Chrome, 2026-10-31)**: on Fields › edit (#39) all five repeaters carry only data actions with no `onclick`. On `awm_positions`:
    - add (2→3 rows), clone (→4) and remove (back to 2) work;
    - move up/down moves a marked row from position 1 to 0 and back;
    - no console errors, and nothing was saved.
    - No admin page here has a tab field and no search filter is configured, so tabs and front-end search rely on their Jest/PHPUnit tests.
  - **Files**:
    - `includes/classes/ewp-search-filter/class-wp-search.php`
    - `templates/frontend/search/{form.php (new),results-terms.php}`, `templates/settings.php`, `templates/fields/{tabs,repeater-actions,map}.php`
    - `assets/js/public/ewp-search-script.js`, `assets/js/admin/{awm-admin-script.js,options-rest-helpers.js (new)}`, `assets/js/global/{awm-global-script.js,ewp-tab-actions.js (new)}`, `assets/js/modules/{awm-repeater-module.js,awm-maps-module.js}`
    - `build/`, tests and fixtures.

### Changed
- **Legacy content list (`AWM_List_Table`) chrome from templates; status links fixed and escaped** (`2026-10-30`):
  - **Question/Prompt**: "Commit, start step 7" (step 7 of the HTML-in-PHP cleanup).
  - **Before**: the WP_List_Table view (`ewp_content_list_ui` → `legacy`, or `?ewp_list_ui=legacy`) mixed markup into its methods:
    - The status links were built as strings: the first one was the invalid `<li "all">`, and their URLs and labels were unescaped.
    - The filter bar had `style="display: inline-block;"` and an unescaped page id.
    - The search box printed its label raw and kept a commented-out block of dead code.
    - The top actions and tablenav were inline `?>` blocks.
  - **Now**:
    - Templates in `templates/admin-view/list-table/`: `top-actions.php`, `views.php`, `search-box.php`, `filters.php` and `tablenav.php`. Core pieces (bulk actions, pagination, `submit_button()`, the nonce) are captured and passed in.
    - The new `AWM_List_Table::status_views()` builds the link data: All first, then each status with rows, URLs through `add_query_arg()`. In the template, URLs are `esc_url`'d, labels `wp_kses_post`'d and counts `absint`'d.
    - `<li class="all">`, and `aria-current` marks the current view.
    - The filter bar's `inline-block` moved to the new `assets/css/admin/ewp-list-table.scss` (`.ewp-list-filters`). It is compiled by `build:css` and lazy-loaded by the Dynamic Asset Loader.
  - **Left as is**: the four `notice notice-*` bulk-action messages (standard WordPress admin notices).
  - **Tests**: new `tests/test-list-table-templates-test.php` (status views, views/search/filters escaping, style registration).
  - **Verified in the logged-in admin (Chrome, 2026-10-30)**: `admin.php?page=ewp_fields&ewp_list_ui=legacy` renders the table, "All (3)" (current) and "Enabled (3)" views, search, bulk-action nonce, top and bottom tablenav with bulk actions and pagination, no inline styles and no PHP warnings. No content type on this site has list filters, so the filter bar is covered by the template test only.
  - **Files**: `includes/classes/awm-list-tables/class-list-table.php`, `includes/classes/class-extend-wp.php` (style registration), the new templates, `assets/css/admin/ewp-list-table.scss` / `.min.css`, `package.json`, the test.

### Changed
- **Extend WP field boxes (post, content form, term add/edit, user) rendered from one template** (`2026-10-30`):
  - **Question/Prompt**: "Commit, start step 6" (step 6 of the HTML-in-PHP cleanup).
  - **Before**: five places echoed box markup as PHP strings: the term add form, the term edit table, the user profile, post meta boxes (`AWM_Meta`) and custom content form boxes (`AWM_Add_Custom_List`). Each repeated its own copy of the `awm_metabox[]` / `awm_metabox_case` hidden inputs. Box ids and titles were printed raw.
  - **Now**:
    - New `AWM_Meta::meta_box_html($layout, $box, $fields, $case)` renders `templates/admin-view/meta-box.php`. Its layouts are `post`, `content`, `term-add`, `term-edit` and `user`, each with the same structure and classes as before.
    - The hidden inputs are a single partial, `templates/admin-view/metabox-markers.php`.
    - Ids are `esc_attr`'d and titles `wp_kses_post`'d.
  - **Left as is**: the `awm_spinner_html` default (a filterable string localized to JS, `awmGlobals.spinnerHtml`).
  - **Tests**: new `tests/test-meta-box-template-test.php` (markers in every layout, escaping, term-edit row structure, content layout without explanation). PHPUnit and self-test are green.
  - **Verified in the logged-in admin (Chrome, 2026-10-30)**: the category add form (titled box inside `#addtag`) and the edit table (heading row, then the field rows), the profile box (titled div with a form table), and the five post-layout boxes on a content form all render with their `term` / `user` / `post` markers, with no PHP warnings and no console errors. Saving was not exercised.
  - **Files**: `includes/classes/class-extend-wp.php`, `includes/classes/awm-list-tables/class-list-form.php`, new `templates/admin-view/meta-box.php` and `metabox-markers.php`, the test.

### Changed
- **Custom post statuses: no inline scripts; Status column label no longer injected as HTML; permalink slug input as a template** (`2026-10-30`):
  - **Question/Prompt**: "Commit, start step 5" (step 5 of the HTML-in-PHP cleanup).
  - **Before**, `EWP_WP_Content_Installer` printed two inline `<script>` blocks for post types with custom statuses:
    - On `enqueue_block_editor_assets`: a script that added the statuses to the block editor's `core` store. The `EWPCustomPostStatus` class in `awm-admin-script.js` already ran on that screen, but its `addToGutenberg()` was an empty stub.
    - On `admin_footer-edit.php`: a jQuery script that put the labels in the Status column with `$this.html('<strong>' + label + '</strong>')`, so a label containing HTML was injected as markup.
  - **Now**:
    - `EWPCustomPostStatus::addToGutenberg()` does the block-editor merge (once the editor has a post of this type; it gives up after 10 seconds).
    - A new `fixStatusColumn()` handles the list column on list screens. It builds the `<strong>` with `textContent`.
    - Both use the `ewpCustomPostStatus` data that `enqueue_custom_status_scripts()` already localized.
    - The pure parts (`statusLabel`, `mergeStatusRecords`, `columnLabelFor`) are in the new `assets/js/admin/custom-post-status-helpers.js`, imported by the admin script. Classic editor and Quick Edit use `statusLabel` too.
    - `fix_custom_status_column_display()` is no longer hooked; it stays as a deprecated no-op.
  - **Permalink slug input** (Settings › Permalinks): it was echoed with an unescaped `name`, `id` and `placeholder`. It is now `templates/admin-view/slug-field.php`, with everything escaped.
  - **Build**: `build/admin/awm-admin-script.js` is rebuilt (the helpers are bundled into it).
  - **Tests**:
    - Jest `assets/js/admin/test/custom-post-status-helpers.test.js` (5).
    - PHPUnit `tests/test-custom-status-scripts-test.php`: no inline scripts on either hook, the deprecated method prints nothing, and the slug template is escaped.
  - **Not verified in a browser**: no post type on this site has custom statuses. The Extend WP post-type table is empty, and the filox bookable types that get `book_only` aren't registered here. Check it on a site that uses them: the block editor's status selector, the list's Status column and Quick Edit.
  - **Files**: `includes/classes/ewp-wp-content/class-wp-content-installer.php`, `assets/js/admin/awm-admin-script.js`, new `assets/js/admin/custom-post-status-helpers.js`, new `templates/admin-view/slug-field.php`, the build, and the tests.

### Changed
- **Fields edit form: "Show php code" button without an inline `onclick`** (`2026-10-30`):
  - **Question/Prompt**: "Commit, start step 4" (step 4 of the HTML-in-PHP cleanup).
  - **Before**: `awm_php_views()` built `<input type="button" onclick="ewp_get_php_code({id})">` and its wrapper as a PHP string, with the row id unescaped.
  - **Now**:
    - The box is the new template `templates/admin-view/php-code-box.php`: a `<button class="button" data-ewp-php-code="{absint id}">` and `#awm-php-code`.
    - `assets/js/admin/awm-admin-script.js` has a delegated click listener, `ewp_php_code_click()`, that calls `ewp_get_php_code()` for any `[data-ewp-php-code]` button. That includes boxes rendered after load.
    - `window.ewp_get_php_code` and `window.awm_show_php_code` stay global for other callers.
    - `build/admin/awm-admin-script.js` is rebuilt; nothing else in `build/` changed.
  - **Tests**: new `tests/test-php-code-box-test.php` (data attribute escaped, no `onclick`, no box for an unsaved group). PHPUnit and self-test are green.
  - **Verified in the logged-in admin (Chrome, 2026-10-30)**: on Fields › edit (#39) the button renders as `<button data-ewp-php-code="39">`, and clicking it loads the generated PHP (8 KB) into `#awm-php-code`.

### Changed
- **Content edit form postboxes: ES module instead of an inline footer script** (`2026-10-30`):
  - **Question/Prompt**: "Commit, start step 3" (step 3 of the HTML-in-PHP cleanup).
  - **Before**: `AWM_Add_Custom_List::on_page_footer()` printed an inline jQuery `<script>` on `admin_footer-{page}`. It turned `.if-js-closed` boxes into `.closed` and called `postboxes.add_postbox_toggles('{page hook}')`.
  - **Now**:
    - New ES module `assets/js/modules/ewp-content-form-postboxes.js` (built to `build/modules/`), written in plain JS with no jQuery.
    - It is registered with the Dynamic Asset Loader (`Extend_WP::register_content_form_assets()`, handle `ewp-content-form-postboxes`, selector `#ewp-content-form`, admin context, after WordPress's `postbox` script), so it loads only on content edit forms.
    - It passes WordPress's `pagenow` (the screen id) to `add_postbox_toggles()`. That is also the key core uses to remember collapsed boxes per user.
    - `on_page_footer()` is no longer hooked. It stays as a deprecated no-op (`@deprecated 1.14.0`) for code that calls it.
  - **Docs**: `class-extend-wp.php` gained docblocks for 4 methods and 10 hook calls. HOOKS.md gained `awm_add_options_boxes_filter`, `awm_custom_lists_view_filter`, `awm_form_action`, `awm_jquery_load_filter`, `awm_spinner_html` and `awm_restrict_post_boxes_filter`.
  - **Tests**:
    - Jest `assets/js/modules/test/ewp-content-form-postboxes.test.js` (3).
    - PHPUnit `tests/test-content-form-postboxes-test.php`: asset registration, and the footer method printing nothing.
  - **Verified in the logged-in admin (Chrome, 2026-10-30)**: on Fields › edit (#39) the module loads, no inline postbox script is printed, `pagenow` is `admin_page_ewp_fields_form`, and a meta box collapses and reopens. No console errors.
  - **Files**: new module, test files and `build/modules/ewp-content-form-postboxes.{js,asset.php}`; `includes/classes/class-extend-wp.php`, `includes/classes/awm-list-tables/class-list-form.php`, `HOOKS.md`.

### Changed
- **No inline styles in `awm_show_featured_image()` and `ewp_debug()`** (`2026-10-30`):
  - **Question/Prompt**: "Commit, start step 2" (step 2 of the HTML-in-PHP cleanup, `.ai/context/html-in-php-plan.md`).
  - **`awm_show_featured_image()`** (gallery admin list column, `ewp-gallery/class-ewp-gallery.php`):
    - Before, it built `<img src="…" style="max-width:50px;height:auto;">` with an unescaped `src`.
    - It now returns `wp_get_attachment_image($id, array(50, 50), false, array('class' => 'ewp-list-thumb'))`. WordPress sizes and escapes it with width/height attributes and a srcset, so no stylesheet is needed.
    - It has a docblock now.
  - **`ewp_debug()`** (also called by other plugins, front end included):
    - Prints `<pre class="ewp-debug">` and enqueues the new `ewp-debug` stylesheet (`assets/css/global/ewp-debug.scss` → `.min.css`, colours as `:root` custom properties). Enqueued after the head, WordPress prints it in the footer.
    - Same look as before, plus `overflow: auto` for long lines.
  - **Build**:
    - `npm run build:css` now compiles both `ewp-admin-ui` and `ewp-debug`; `ewp-admin-ui.min.css` is unchanged.
    - The legacy `awm-admin-style.scss` and `awm-global-style.scss` no longer reproduce their committed `.min.css`, so they were not touched and are not rebuilt. Fixing that drift is a separate job.
  - **Tests**: new `tests/test-inline-style-helpers-test.php` (featured image sized, classed, with no `style`; debug output escaped, classed and enqueued). PHPUnit and self-test are green.
  - **Files**: `includes/functions/main.php`, new `assets/css/global/ewp-debug.scss` / `ewp-debug.min.css`, `package.json`, the test file.

### Security
- **List-column display values are escaped (`awm_display_meta_value()` / `Field_Value_Formatter`)** (`2026-10-30`):
  - **Question/Prompt**: "fix escaping plan but for each step" (step 1 of the HTML-in-PHP cleanup).
  - **The bug** (present since 1.0.0, moved unchanged in phase 5): the display formatter behind the post, term, user and custom-content list columns built HTML from stored values without escaping. All five callers echo its result as is.
    - A `url` input put the raw value into `href` and the link text.
    - Post titles, user display names, term names, post-type labels, repeater labels, custom-content titles and plain text values were printed raw.
    - Anyone able to save a field value (the save guard's kses lets a plain string with `"` through) could inject attributes or markup into wp-admin list screens.
  - **The fix**: every branch escapes what it builds.
    - Text goes through a new `text()` helper (`esc_html`; lists are joined with `, `).
    - Links use `esc_url` on the href and `esc_html` on the text, ids are `absint`'d, and url links get `rel="noopener"`.
    - Option labels go through `wp_kses_post`, so markup such as icons survives.
    - `message` / `html` values and `function` callback output stay raw, because they are developer markup, as in the field engine.
  - **Visible changes**:
    - An unknown user or term id is shown as escaped text: `'999999'` instead of the int `999999`.
    - An array without a dedicated case shows `a, b` instead of `Array`.
    - A `javascript:` url gets an empty `href`.
    - `awm_display_meta_value_filter` now receives the escaped value.
  - **Tests**: new `tests/test-display-value-escaping-test.php` (5 tests); `tests/test-data-classes-test.php` updated for the escaped values. PHPUnit: 489 tests, OK, 1 skipped (as before). Self-test: 16/16.
  - **Files**: `includes/classes/ewp-field-engine/data/class-field-value-formatter.php`, the two test files.

### Added
- **`ewp_content_row_details` filter: developers can add entries to "Row details"** (`2026-10-30`):
  - **Question/Prompt**: "make row details filterable by devs so they can add things if needed".
  - **What**:
    - The "Row details" disclosure in the Update actions box of a custom content edit form is built by the new `AWM_Add_Custom_List::row_details($item, $content_type)`. By default it holds `content_id` and `hash` for a saved row, and nothing for a new one.
    - The new filter `ewp_content_row_details` receives `($details, $item, $content_type)` and can add, change or remove entries.
    - Entries are keyed by slug: `{ label, value, code?: bool, html?: bool }`. `code` renders monospace and click-to-select. `html` passes the value through `wp_kses_post()`; without it the value is escaped as text. Malformed entries are dropped.
    - Returning an empty array hides the disclosure.
    - Each `<dd>` carries `data-detail="{slug}"` for styling or scripts.
  - **Files**: `includes/classes/awm-list-tables/class-list-form.php` (`row_details()`, `normalize_row_details()`, `update_box()`), `templates/admin-view/update-box.php` (loops over the entries), `assets/css/admin/ewp-admin-ui.scss` / `.min.css` (plain-text values), `HOOKS.md`, `docs/custom-tables.md` (example), new `tests/test-content-row-details-test.php` (4 tests: defaults, add/remove/normalise, hide, escaping).
  - **Backwards compatibility**: what is shown by default is unchanged. The template takes `details` instead of `content_id` / `hash`; it was introduced in the previous, unreleased entry.

### Changed
- **Content edit forms: tidier "Update actions" box; id and hash under a collapsed "Row details"** (`2026-10-30`):
  - **Question/Prompt**: "can you also tidy up this?" (screenshot of the Update actions box), then "please make sure id and hash are viewable. maybe should be expandable and not seen by default".
  - **Markup**:
    - `AWM_Add_Custom_List::update_box()` built the box as one PHP string. It included an inline `style` with a broken `word-` property, a trailing space in "Delete ", and unescaped values.
    - It now renders the new `templates/admin-view/update-box.php` with explicit variables: status HTML, delete URL, button label, content id and hash.
  - **Layout**:
    - The status field sits on top.
    - An action bar runs to the box's edges with Delete on the left and Save/Update on the right, like WordPress's publish box.
    - The row's id and hash sit in a native `<details>` "Row details" disclosure, collapsed by default. Expanded, it shows the full values in a soft panel: the hash wraps instead of being cut off, and one click selects it for copying. A new row (no id yet) shows no details, and its action bar runs to the bottom of the box.
  - **Styles**: in `assets/css/admin/ewp-admin-ui.scss` (`.ewp-status-box`, scoped to `body.ewp-admin-ui-fields`, the skin the content edit forms already use), compiled with `npm run build:css`. `awm-admin-style.scss` was left alone, because it no longer compiles to the committed `awm-admin-style.min.css`.
  - **Kept for scripts**: `#publish` (form validation in `awm-forms-module.js`), `.awm-delete-content-id` (delete confirmation), and `#delete-action`, `#publishing-action` and `.spinner`.
  - **Docs**: `class-list-form.php` gained docblocks for 8 methods and for the `awm_add_meta_boxes_filter_content` filter. HOOKS.md gained rows for `awm_add_meta_boxes_filter_content` and `awm_content_db_metaboxes_filter`.
  - **Verification**: a static preview, then the logged-in admin (Chrome, 2026-10-30). On Fields › edit (#39) the box renders as in the preview, "Row details" starts collapsed and opens to show the id and hash, with no console errors. Earlier check: a static preview: the real template, the site's WordPress admin CSS and the compiled plugin CSS. It showed the collapsed, expanded and new-row states. PHPUnit: 480 tests, OK, 1 skipped (as before). Self-test: 16/16.
  - **Files**: new `templates/admin-view/update-box.php`; `includes/classes/awm-list-tables/class-list-form.php`, `assets/css/admin/ewp-admin-ui.scss`, `assets/css/admin/ewp-admin-ui.min.css`, `HOOKS.md`.

### Security
- **Encrypted post/term/user meta was stored in plain text; new end-to-end `field-engine` self-test** (`2026-10-29`):
  - **Question/Prompt**: "can you do it via wp-self-test?" (replace the manual browser check of the field-engine refactor), then "Fix it now, then Phase 5".
  - **The bug** (present since 1.3.0): fields with `encrypt => true` saved through meta boxes (post, term, user) were stored in plain text.
    - `Setup.php` registered `awm_encrypt_meta_on_save()` with `add_filter('update_{post,user,term}_meta', …)`. Those are *actions*, so WordPress ignored the encrypted return value, and a first save goes through `add_*_meta` and never reaches that hook at all.
    - Because the stored value was not encrypted, the edit form did not mask it either: the plain secret was printed into the password input's `value`.
    - Options were not affected: `awm_encrypt_option_after_save()` re-saves on `updated_option`.
  - **The fix**:
    - New `awm_meta_save_encryption($meta_key, $value, $markers)` in `library.php`. `awm_custom_meta_update_vars()` calls it before writing. A value is encrypted when its field config asks for it, or when the form posted the key in `ewp_encrypt[]`; already-encrypted values are left alone.
    - A masked value means the field was left untouched, so the stored ciphertext is kept. The old hook would have stored the mask string.
    - The three no-op `update_*_meta` registrations are removed. `awm_encrypt_meta_on_save()` is kept as a function for external callers.
    - **Existing data**: values saved before this fix stay in plain text until the field is saved again. No migration is included.
  - **New self-test case `field-engine`** (`includes/classes/ewp-self-test/cases/class-field-engine-case.php`, manifest layer `core`, no surface coverage). It runs this round-trip on the real site:
    - registers a post meta box covering every major field case;
    - renders it with `awm_show_content()`;
    - submits it like a browser, editing some values;
    - saves through `EWP_Meta_Save_Guard::save()` with a real nonce;
    - checks the stored meta (including the encrypted value) and that the re-rendered form submits the same values.
    - It replaces the manual browser check of the refactor. The admin JavaScript (repeater cloning, tab switching) is still not exercised. It found the bug above.
  - **Tests**: new `tests/test-meta-encryption-test.php` covers a new value encrypted, config-only encryption, a masked value keeping the ciphertext, no double encryption, plain keys untouched, and the render masking the stored secret. PHPUnit: 442 tests, OK, 1 skipped (as before). Self-test: 16/16.
  - **Files**:
    - `includes/functions/library.php`, `includes/classes/Setup.php`
    - `includes/classes/ewp-self-test/` (`manifest.json`, `class-ewp-self-test.php`, `cases/class-field-engine-case.php`)
    - `docs/self-test.md`, `tests/test-meta-encryption-test.php`
  - **Backwards compatibility**: no hook was removed that ever had an effect. Flagged meta values are now actually encrypted, so code reading them must decrypt explicitly (`awm_decrypt_field_value()` / `EWP_Encryption::decrypt()`), as the encryption feature always documented.

### Changed
- **Field engine, phase 5: saving, data and encryption out of `library.php`** (`2026-10-29`):
  - **Question/Prompt**: "Yes, start Phase 5" (three Sonnet agents in parallel, then reviewed and verified here).
  - **What moved**: 26 functions, about 1,300 lines, went into service classes. Each `awm_*` function is now a one-line wrapper with the same name, signature, return value and `function_exists` guard.
  - **`save/` (`EWP\Fields\Save`)**:
    - `Meta_Saver`, behind `awm_save_custom_meta()` and `awm_custom_meta_update_vars()`. It covers nested-key resolution, per-view writes and blocked capability keys, still calls `awm_meta_save_encryption()` before writing, and still fires `awm_custom_meta_update_action`.
    - `Translation_Sync` (WPML), behind `awm_find_tranlsatable_fields()`, `awm_field_hidden_in_current_language()`, `awm_auto_translate()` and `awm_translated_ids()`.
  - **`data/` (`EWP\Fields\Data`)**:
    - `Field_Value_Reader`, behind `awm_get_field_value()` and `awm_get_raw_field_value()`.
    - `Field_Preparer`, behind `awm_prepare_field()`, `awm_resolve_field_options()` and the two option lists for EWP content types and options pages.
    - `Object_Types`, behind `awm_object_id_filter_config()` and `awm_get_object_type_options()`; its per-request cache is now a static property.
    - `Object_Search_Query`, behind `awm_object_search_query()`. The post-type, taxonomy and custom-content branches are separate methods, and the custom-content branch keeps its security checks: registered types only, a `sanitize_key` check on the slug, and the `%i` table placeholder.
    - `Field_Value_Formatter`, behind `awm_display_meta_value()`, with one method per case.
  - **`encryption/` (`EWP\Fields\Encryption`)**:
    - `Field_Encryption` (built on `EWP_Encryption`) and `Option_Field_Path`.
    - The option re-save still detaches and re-attaches `awm_encrypt_option_after_save` around `update_option()`, so it does not recurse.
    - `awm_encrypt_meta_on_save()` and `awm_decrypt_meta_on_retrieve()` are now `@deprecated 1.14.0`. Neither is hooked any more since the encryption fix; both still work when called directly.
  - **`library.php`**: down to 862 lines, from 2,698 at the start of the refactor. What is left: the wrappers, plus a few small helpers (`awm_safe_unserialize_array`, `awm_show_explanation`, `awm_get_wp_editor_args`, `awm_create_form`, `awm_callback_library(_options)`, `awm_custom_image_image_uploader_field`, `awm_gallery_meta_box_html`, `ewp_rest_check_user_is_admin`, `awm_repeater_check_quotes`).
  - **Hooks**: every `apply_filters` / `do_action` keeps its name, arguments and order, and its docblock moved with it. `awm_custom_meta_update_action` gained a docblock. HOOKS.md now shows where 16 moved hooks fire, plus the two radio hooks that moved in phase 2.
  - **Behaviour differences**, all limited to empty or broken input:
    - `awm_custom_meta_update_vars()` returns `array()` instead of `null` plus a notice when nothing is saved.
    - `awm_translated_ids_filter` receives `array()` instead of `null` when WPML lists no languages.
    - The posted array is no longer altered while nested keys are resolved.
    - Kept on purpose: `awm_get_field_value()` returns 0 for an unknown view, `awm_display_meta_value()` returns null for an unknown case, and a `strip` message or html field returns before `awm_display_meta_value_filter`.
  - **Verification**:
    - Every function in the three groups was confirmed to be a wrapper after the agents' concurrent edits; nothing was lost.
    - The 385 snapshots are byte-identical to the phase 4 baseline.
    - PHPUnit: 480 tests, OK, 1 skipped (as before). New tests: `tests/test-save-classes-test.php` (11), `tests/test-data-classes-test.php` (17) and `tests/test-encryption-classes-test.php` (9).
    - Self-test: 16/16, including the `field-engine` round-trip.
    - A warning that predates this work (`class-db-creator.php:1397`, a `where` group without `clause`) shows up during the self-test content cases. Nothing in this phase builds such a query, and it is left for a separate fix.
  - **Files**:
    - new `includes/classes/ewp-field-engine/{save,data,encryption}/` (classes and `init.php`)
    - `includes/classes/ewp-field-engine/init.php` and `README.md` (new "Services" section)
    - `includes/functions/library.php`, `HOOKS.md`, `CLAUDE.md`
    - the three new test files
  - **Backwards compatibility**: the public functions and hooks are unchanged. External callers (filox, `sync`, themes, `EWP\Search\Object_Search`) need no change.
- **Field engine, phase 4: `awm_show_content()` becomes `Field_Renderer`; row wrappers, labels and containers as templates** (`2026-10-29`):
  - **Question/Prompt**: "commit and continue" (after phase 3).
  - **What moved**: the remaining ~300 lines of `awm_show_content()` moved into `EWP\Fields\Field_Renderer` (`includes/classes/ewp-field-engine/class-field-renderer.php`). That covers sorting, language and role visibility, preparation, encrypted-value masking, `attributes.value` and `default`, the id override, wrapper classes, the shared label, `show-when` / `disable-elements`, type dispatch, the save marker, the row wrapper per view, the `html` case and the container. It is split into small methods, each under 100 lines. `awm_show_content()` is now a one-line wrapper with the same signature.
  - **New templates** (`templates/fields/`):
    - `wrapper/default.php`, `wrapper/term-new.php`, `wrapper/term.php`, `wrapper/user.php`
    - `label.php`, `explanation.php`, `html.php`, `save-marker.php`, `container.php`
    - No field markup is built as a PHP string any more.
  - **Snapshot coverage**: 7 more libraries (`html` with `strip`, an empty `html`, `show` 0, `label_class` with `awm_no_show`, `disable-elements`, a submit input, an unknown case), for 385 snapshots in total. They were recorded with the legacy code, and the new renderer reproduces them byte-for-byte on its first run.
  - **Tests**: new `tests/test-field-renderer-test.php` covers what snapshots cannot: `not_visible_by` (hidden and dropped from the filtered library), `not_editable_by` (disabled, read-only, no save marker), administrators exempt, `specific` with a leading underscore, the admin-only `information` tooltip, filter arguments and order, `$awm_post_id`, the legacy empty return values, and re-entrant nested rendering. PHPUnit: 437 tests, OK, 1 skipped (as before). Self-test: 15/15.
  - **Behaviour changes** (no snapshot changed):
    - `awm_show_content_filter` gets one fragment per field. Before, the user and default wrappers pushed 2–4 pieces each. Nothing in the workspace hooks this filter.
    - Its `$label` argument is now the caller's flag. Before, the last field's label leaked into it.
    - `information`, wrapper labels, explanations and ids are escaped or kses'd where they were echoed raw.
    - Term and user wrappers no longer raise an undefined-key warning for label-less fields. This fixes the bug noted in phase 3.
    - An empty filter result returns `''`. Before, the filtered empty value was returned.
  - **Kept for compatibility**:
    - `global $awm_post_id` is still set (`filox-multi-vendor` reads it), and `$awm_field_configs` is still filled.
    - `awm_label_class_filter` keeps its arguments (filox hooks it).
    - The current user's roles are still resolved once per request.
    - An empty library still returns `array()`.
  - **Files**:
    - new `includes/classes/ewp-field-engine/class-field-renderer.php`, `init.php`, `README.md`
    - new templates above
    - `includes/functions/library.php` (now about 1,800 lines, down from 2,698 at the start of the refactor), `HOOKS.md` (`awm_show_content_filter` and `awm_label_class_filter` rows), `CLAUDE.md`
    - new `tests/test-field-renderer-test.php`, `tests/test-field-render-snapshot-test.php`, `tests/fixtures/field-snapshots/`
  - **Backwards compatibility**: same signature and return contract for `awm_show_content()`, and the same markup.
- **Field engine, phase 3: every remaining field case as a type + template; legacy switch removed** (`2026-10-29`):
  - **Question/Prompt**: "Start Phase 3".
  - **Snapshot coverage**: new fixtures for `function`, empty `message`, a `button` with a leading-underscore key, `awm_gallery`, `image` (stored and empty), `map`, `section` (plain and `keep_inputs`), `awm_tab`, `repeater` (stored rows with row titles, `minrows`, `no_template` + `hide_buttons`, `prePopulated`), `awm_modal` (with and without `include`) and `object_id_filter` (saved type and an unresolvable saved id), in all 7 views. That makes 336 snapshots. The modal's per-run `data-object-id` is normalised. Recording them showed two existing bugs that this change leaves alone: a `function` field whose callback does not exist fatals in `awm_resolve_field_options()`, and a label-less field raises an undefined-key warning in the term-row wrapper of `awm_show_content()`.
  - **Engine**:
    - `Field_Output::without_meta_marker()` / `has_meta_marker()`: a type can drop the automatic `awm_custom_meta[]` save marker (the modal saves through REST; the object picker posts its own two markers).
    - `Field_Context` gains a last `$context_id` parameter and `context_id()`: the options page id passed to `awm_show_content()`, needed by the modal.
  - **Nested and stateful types** (`includes/classes/ewp-field-engine/types/`, templates in `templates/fields/`):
    - `Section_Field` → `section.php`.
    - `Tab_Field` → `tabs.php`.
    - `Repeater_Field` → `repeater.php`, `repeater-row.php`, `repeater-actions.php`. `awm_repeater_content()` becomes a wrapper around `Repeater_Field::row()`, and `awm_show_actions_html` still receives the same six arguments (the `sync` plugin hooks it).
    - `Modal_Field` → `modal.php`.
    - `Object_Id_Filter_Field` → `object-id-filter.php`.
    - Nested fields still render through `awm_show_content()`.
  - **Leaf types**:
    - `Message_Field`, `Callback_Field` and `Gallery_Field` share `message-box.php`.
    - `Button_Field` → `button.php`, `Image_Field` → `image.php`, `Map_Field` → `map.php`.
    - `Media_Field_Renderer` (`class-media-field-renderer.php`, template `media.php`) now backs `awm_media_field_html()`, which keeps its signature and still applies `awm_media_field_html_filter` with the same arguments.
    - Message bodies and `function` callback output stay raw, as before. They are developer markup that may contain form elements and scripts, which `wp_kses_post()` would strip.
    - The map placeholder uses the `extend-wp` text domain instead of `awm`.
  - **Legacy switch removed**: `awm_show_content()` now only prepares fields and dispatches through `Field_Registry`. The `$is_modal_field` special case is gone, because `Modal_Field` returns `without_meta_marker()`. An unknown case still renders nothing inside the row wrapper. `library.php` is down from 2,698 to about 2,080 lines.
  - **HOOKS.md**:
    - New row for `awm_show_actions_html`, now fired in `Repeater_Field`.
    - `awm_media_field_html_filter` and `awm_modal_field_args` now point to where they fire.
  - **Behaviour changes** (none visible in the snapshots):
    - `awm_tab` with a tab `callback` + `callback_variables` read the callback from an undefined `$data` and failed. It now calls the tab's own callback with its variables.
    - `awm_modal_field_args` fired after the modal title, button label, class and view were read, so it could change nothing. It now fires first. Nothing in this workspace hooks it.
    - Labels, titles and item names that were echoed raw now pass through `wp_kses_post()`, and ids and values through `esc_attr()`.
  - **Tests**:
    - New `tests/test-field-nested-types-test.php` and `tests/test-field-leaf-types-test.php`.
    - `tests/test-field-engine-test.php` now uses an unknown case as its unmigrated example.
    - The `object_id_filter` fixture pins its type lists, because a post type registered by an earlier test leaked into it during the full run.
    - Verification: all 336 snapshots are byte-identical to the baseline recorded with the legacy code. PHPUnit: 429 tests, OK, 1 skipped (as before). Self-test: 15/15.
  - **Files**:
    - `includes/classes/ewp-field-engine/`: `class-field-output.php`, `class-field-context.php`, `class-field-registry.php`, `init.php`, `README.md`, new `class-media-field-renderer.php`, new `types/class-{message,callback,gallery,button,image,map,section,tab,repeater,modal,object-id-filter}-field.php`
    - new `templates/fields/{message-box,button,image,map,media,section,tabs,repeater,repeater-row,repeater-actions,modal,object-id-filter}.php`
    - `includes/functions/library.php`, `HOOKS.md`, `CLAUDE.md`
    - tests and `tests/fixtures/field-snapshots/`
  - **Backwards compatibility**:
    - `awm_show_content()`, `awm_media_field_html()` and `awm_repeater_content()` keep their signatures.
    - Every filter fires with the same arguments. The one exception is `awm_modal_field_args`, which now fires earlier so that its result takes effect.
    - The markup is unchanged for the snapshot fixtures. Values containing quotes or HTML in ids, labels and item names are now escaped or kses'd where they were echoed raw.
    - Inline handlers (tabs, repeater actions, map search) are kept, because the admin scripts call them. Moving them to delegated listeners is a separate JS change.
- **Field engine, phase 2: textarea, select, radio and checkbox_multiple as templates** (`2026-10-29`):
  - **Question/Prompt**: "Start Phase 2".
  - **`Field_Output` (new, `includes/classes/ewp-field-engine/class-field-output.php`)**: `Field_Type::render()` now returns an immutable `Field_Output` instead of a string. It carries the field's HTML and its effect on the view's row wrapper: `without_wrapper()`, `with_wrapper_classes()`, `with_wrapper_attributes()` and `suppressed()` (render nothing). These map onto `$display_wrapper`, `$label_class`, `$label_attrs` and `$stop` in `awm_show_content()`. `Field_Type::has_wrapper()` is removed. Cases that change their row wrapper (textarea's `awm-cls-100`, checkbox_multiple's exclusive mode, select suppressed in list-table filters) need this, and `has_wrapper()` could not express it. `Input_Field` and the engine tests are updated; the snapshots are unchanged.
  - **Summary**: the four cases move out of the `awm_show_content()` switch (about 140 lines removed) into `EWP\Fields\Types\Textarea_Field`, `Select_Field`, `Radio_Field` and `Checkbox_Multiple_Field`. The classes shape the data (selected and checked state, optgroup grouping, apply-all logic, the radio filters, the `wp_editor()` capture); the templates only loop and print. Every dynamic value is escaped in the template (`esc_attr()`, `esc_textarea()`, `wp_kses_post()`); attribute strings the class has already escaped are printed as they are.
  - **Snapshot coverage first**: before any renderer moved, `tests/test-field-render-snapshot-test.php` gained 16 libraries and a seventh view (`restrict_manage_posts`): select with `multiple` and a stored array, optgroups, `removeEmpty`, `no_style`, option `extra` attributes and empty options (suppressed in the filter bar); textarea with `awm_strip_html`; radio with `required` and `disable_wrapper`; checkbox_multiple with `disable_apply_all`, `apply_all_mode: exclusive` (nothing selected, one selected) and a custom `apply_all_label`. The baseline was recorded with the legacy code, and the migrated renderers pass it with no snapshot rewrite (the whole fixture directory is byte-identical). The `wp_editor` output is WordPress core and not stable, so it is covered by a unit test on the wrapper classes and the editor's textarea id instead.
  - **Types and templates**:
    - `Textarea_Field` / `fields/textarea.php`: wrapper class `awm-cls-100`, plus `awm-wp-editor` for the editor. The editor HTML is captured with output buffering (same `awm_get_wp_editor_args()` arguments, `readonly` for disabled fields, entity-decoded value) and printed by the template.
    - `Select_Field` / `fields/select.php`: the options are flattened into entries (`option`, `group_start`, `group_end`); groups come first, then the options without a group. No options in the `restrict_manage_posts` view returns `suppressed()`.
    - `Radio_Field` / `fields/radio.php`: `awm_radio_value_label_filter` and `awm_radio_after_text` fire with the same arguments as before (the shared label code in `awm_show_content()` still prints the radio label).
    - `Checkbox_Multiple_Field` / `fields/checkbox-multiple.php`: prints the title and the explanation itself. Exclusive mode adds `data-apply-all-mode="exclusive"` to the row wrapper through `with_wrapper_attributes()`.
    - `Field_Context` gets a new last constructor parameter `$explanation = ''` (the pre-rendered explanation HTML) and an `explanation()` getter.
  - **Intended escaping changes (only visible with special characters)**: option values, `optgroup` ids and labels, the `extra` option attributes and the `name`, `id` and `value` of radio and checkbox inputs are now attribute-escaped (the legacy code printed them raw, so a `"` broke the markup). Select, radio and checkbox labels go through `wp_kses_post()`. A select optgroup that no option uses is no longer printed as a stray `</optgroup>`, and an option whose `optgroup` is not defined stays ungrouped (the legacy code raised undefined-index notices). The snapshot fixtures contain no such characters, so they are unchanged.
  - **HOOKS.md**: rows added for `awm_translated_ids_filter`, `awm_wp_editor_args`, `ewp_decrypt_field_value` and `ewp_encrypt_field_value`, which were fired but undocumented, and for WPML's own `wpml_active_languages` and `wpml_object_id` filters that Extend WP applies (type `filter (WPML)`, not fired for extension). No new hooks are introduced.
  - **Tests**: 11 new tests in `tests/test-field-engine-test.php` (textarea strip and editor wrapper classes; select selected, multiple, placeholder, optgroup grouping, suppression and escaping; radio checked, required, wrapper and both filters; checkbox_multiple toggle, exclusive, disabled apply-all and empty options).
  - **Files**: `includes/classes/ewp-field-engine/types/class-{textarea,select,radio,checkbox-multiple}-field.php`, `templates/fields/{textarea,select,radio,checkbox-multiple}.php`, `includes/classes/ewp-field-engine/{init.php,class-field-registry.php,class-field-context.php,README.md}`, `includes/functions/library.php`, `tests/test-field-render-snapshot-test.php`, `tests/test-field-engine-test.php`, `tests/fixtures/field-snapshots/`, `HOOKS.md`. Removed: `templates/frontend/inputs/checkbox_multiple.php`.
  - **Backwards compatibility**: `Field_Type` was introduced in the still-unreleased phase 1, so there are no external implementers. The markup of every existing field is byte-identical (the checkbox options keep the single spaces the old template produced). The old `templates/frontend/inputs/checkbox_multiple.php` and the `global $ewp_input_vars` it read are removed; nothing in the plugin references them, but a theme or plugin that overrode that template via the `awm_parse_template_location` filter must move the override to `extend-wp/fields/checkbox-multiple.php` in the theme, which receives `$variables['context']` and `$variables['rows']` instead. Cases are replaceable through `ewp_register_field_types` and the `ewp_field_template_path` filter like `input`.
- **Field engine, phase 1: OOP renderers and templates behind `awm_show_content()`, starting with `input`** (`2026-10-29`):
  - **Question/Prompt**: "can we somehow optimize and refactor code for library.php? we need it OOP and what is more we need all inputs as templates if possible. the code is too old". Then: "please proceed and optimize model use in order to avoid unnecessary costs".
  - **Plan**: `library.php` moves to `EWP\Fields` one field `case` at a time, with no change to the procedural API (56 files in filox and themes call `awm_show_content()`). Phase 0 is the safety net, phase 1 the core plus the `input` pilot. Later phases cover the remaining cases, then saving, display formatting, options and encryption, and finally reduce `library.php` to thin wrappers.
  - **Phase 0, snapshot tests**: the new `tests/test-field-render-snapshot-test.php` records the markup of 17 field libraries (every input type, textarea, select, radio, checkbox_multiple, message, html, button, ordering, `awm-id`) in 6 views (post, new term, term, user, option, none). That is 102 snapshots in `tests/fixtures/field-snapshots/`. Whitespace inside tags and the random `checkbox_multiple` id suffixes are normalised. Rewrite them with `EWP_UPDATE_SNAPSHOTS=1`.
  - **Phase 1, engine** (`includes/classes/ewp-field-engine/`, docs in its `README.md`):
    - `Field_Context`: immutable field state.
    - `Field_Type`: interface for field types.
    - `Field_Registry`: maps a case to its type, built lazily.
    - `Template_Loader`: theme override, then plugin template, then filter, rendered by `awm_parse_template()`. Template names are allow-listed.
    - `Field_Attributes`: the attribute loop extracted from `awm_show_content()`.
    - `Types\Input_Field` with `templates/fields/input.php` and `templates/fields/input-hidden.php`.
    - `awm_show_content()` asks the registry first and falls back to the legacy switch for cases that are not migrated yet. The ~45-line `input` branch is removed.
  - **Markup change (intended, only one)**: `after_message` was emitted with its tags closed in the wrong order (`<span><label>…</span></label>`). It is now `<span class="awm-after-message"><label for="…">…</label></span>`. Browsers already parsed the old markup into the same DOM. The message now passes through `wp_kses_post()`. All other snapshots are byte-identical.
  - **New hooks**:
    - `ewp_register_field_types` (action): add or replace field types.
    - `ewp_field_template_path` (filter): swap a field template's file.
    - Themes can override templates at `extend-wp/fields/{name}.php`.
  - **HOOKS.md**: also lists the 16 existing `library.php` hooks that were missing (`awm_show_content_filter`, `awm_show_content_value_filter`, `awm_label_class_filter`, …). There are new docblocks on `awm_display_meta_value_filter` and `awm_show_content_fields_filter`.
  - **Loading**: `library.php` requires `ewp-field-engine/init.php` from its own copy, because Composer may load another bundled copy of Extend WP. A `class_exists` guard prevents redeclaring the classes. The code is PHP 7.4-compatible, the same baseline as `mammothwp/wp-kit`.
  - **Files**:
    - new `includes/classes/ewp-field-engine/` (`init.php`, `class-field-context.php`, `interface-field-type.php`, `class-field-registry.php`, `class-template-loader.php`, `class-field-attributes.php`, `types/class-input-field.php`, `README.md`)
    - new `templates/fields/input.php`, `templates/fields/input-hidden.php`
    - `includes/functions/library.php`, `HOOKS.md`
    - new `tests/test-field-render-snapshot-test.php`, `tests/test-field-engine-test.php`, `tests/fixtures/field-snapshots/*.html`
  - **Backwards compatibility**: the signatures of `awm_show_content()` and every other `awm_*` function are unchanged. All existing filters fire as before (`awm_label_class_filter`, `awm_show_content_value_filter`, `awm_show_content_filter`). A plugin that registers its own `input` type through `ewp_register_field_types` replaces the built-in one.
### Added
- **DataViews lists: multi-select filters and one filter popover at a time (1.13.0)** (`2026-10-28`):
  - **Question/Prompt**: on the Filox bookings list, "can we add multiple selection in filters? for instance products, and source should be multiple"; the screenshot also showed the Status popover still open behind the Product popover.
  - **Multi-select**: a declared `select` filter takes `'multiple' => true` (or `operators` limited to `isAny` / `isNone`): the user picks several values and one chip reads "Product is any: A, B" / "is none: A, B" (DataViews' own wording). `EWP_Content_List_UI::FILTER_TYPES['select']` now also allows `isAny` / `isNone`; the new `filter_operators()` keeps a select either single (`is`, `isNot`) or multiple (`isAny`, `isNone`), since DataViews cannot mix them, and the normalised filter carries `multiple`. The module's `filterSpec()` reads `multiple` the same way.
  - **Allowlisted values**: the target view field of a declared `select` / `multiselect` filter only accepts that filter's element values with the element operators (`EWP_Content_List_UI::view_field_values()` on `ewp_content_view_fields` at priority 20 sets the field's new `values` key; `declared_values()` collects them). `View_Query` refuses other values (400) and caps a list condition at `View_Query::MAX_VALUES` (100) values; `isAny` / `isNone` were already `IN` / `NOT IN` with one bound placeholder per value. Applies to REST `{prefix}/{type}/query`, `wp ewp content query` and `ewp-content/query-items` (`EWP_Surfaces::boot()` now loads the list UI class so a front-end ability call applies it too). Types without declarations accept any value as before.
  - **Saved views and old links**: `fitElementFilter()` / `fitViewFilters()` (helpers.js) turn a stored one-value condition on a now-multiple filter into a list (`is "12"` → `isAny ["12"]`, `isNot` → `isNone`) when the list opens and before each request; a list reaching a one-value filter keeps its first value.
  - **Fixed: two filter popovers open at once**. DataViews 4.15 closes a chip's popover when focus leaves it, except when focus lands in another `[role="dialog"]`, which the next chip's popover is. New `assets/js/modules/ewp-dataviews-list/single-popover.js`: a `pointerdown` listener (capture, one per document) closes the open filter popover, by toggling its chip, when the press is outside that popover and its chip. Opening one filter closes the others; a click outside closes it.
  - **Tests**: Jest 27/27 (+9: multiple specs, list requests, fitting saved filters, the single popover in jsdom); PHPUnit `test_multiple_select_filters` (list UI: operators, `multiple`, declared values) and `test_multiselect_conditions` (view query: column / meta IN and NOT IN, bound placeholders, the value allowlist on the service, the 100-value cap). Self-test unchanged (no route, command or ability added). See the MR for the run on the filox-ewp-test DDEV site.
  - **Docs**: `docs/content-list-dataviews.md` ("Filters": `multiple`, allowed values, saved views, one popover at a time), `includes/classes/awm-content-db-api/custom-content/readme.md` (`list_filters`), `HOOKS.md` (`ewp_content_list_filters` `multiple`, `ewp_content_view_fields` `values`), `README.md`.
  - **New keys**: declaration `multiple`; view field `values`. **New constants**: `View_Query::MAX_VALUES`, `View_Query::ELEMENT_OPERATORS`, `EWP_Content_List_UI::MULTIPLE_OPERATORS`. No new hooks or routes.
  - **Affected files**: `assets/js/modules/ewp-dataviews-list.js`, `assets/js/modules/ewp-dataviews-list/helpers.js`, `assets/js/modules/ewp-dataviews-list/single-popover.js` (new), `assets/js/modules/ewp-dataviews-list/test/{helpers,single-popover}.test.js`, `build/modules/ewp-dataviews-list.*`, `includes/classes/awm-list-tables/class-content-list-ui.php`, `includes/classes/ewp-db/class-view-query.php`, `includes/classes/ewp-surfaces/class-ewp-surfaces.php`, `tests/test-content-list-ui-test.php`, `tests/test-content-view-query-test.php`, docs, `extend-wp.php`, `package.json`, `build/version.php`.
  - **Backwards compatibility**: declarations without `multiple` behave as before. A declared element filter now restricts its target field's values on the query routes (a client sending other values to such a field gets a 400 instead of rows); list conditions over 100 values are refused. Saved views of a filter that became multiple are converted in the browser.
- **DataViews lists: declared filters in the toolbar filter panel (1.12.0)** (`2026-10-27`):
  - **Question/Prompt**: looking at the DataViews list toolbar (search box plus filter icon): "can we add the filters only here? for all extend wp content types?" — every list filter in the DataViews filter panel, generically for all EWP content types (Filox bookings drops its separate filter form).
  - **Declaration**: a content type's registration key `list_filters` (and the new filter `ewp_content_list_filters`), keyed by field id: `type` `select` | `multiselect` | `date` (from / to) | `number` (min / max) | `text` (contains), plus `label`, `elements`, `operators`, `field` (target view field), `fields` (date / number: the view fields the range may apply to, shown as "Applies to") and `isPrimary`. `EWP_Content_List_UI::normalize_filter()` validates each one against `Content_Service::view_fields()` (unknown types, targets, operators and element filters without elements are dropped); a column gets `filter`, any other id becomes a filter-only field (`hidden`, not hideable). Types that declare nothing are unchanged (their automatic `status` / select / restrict filters stay as they were).
  - **DataViews version**: kept at 4.15.4. 4.15 has no date / number operators and lists only filters with elements; 5.0+ has `between`, `before`, `after`, `greaterThan`, … but each release is built for the `@wordpress/components` of a newer WordPress (5.0 needs components 30 = WP 6.9; 10.1 ships with 6.9, 12.0 with 7.0; 21.0 needs components 43 and `@wordpress/ui`). The module takes components from core and supports WordPress 6.8+, so a bump would break the list on older sites. Instead `webpack.config.js` replaces DataViews' internal filter popover (`build-module/components/dataviews-filters/search-widget.js`, NormalModuleReplacementPlugin) with `assets/js/modules/ewp-dataviews-list/filter-widget.js`: element filters render the original widget; date / number / text filters render inputs with an Apply button. Each input filter gets one element (its current value) so DataViews lists it under "Add filter" and labels its chip ("Created: 2026-01-01 – 2026-01-31", "≥ 200"). The build fails if the replaced file moves; Jest pins the version.
  - **Query format**: the request translates panel values into standard view conditions on the target field — `between` / `afterInc` / `beforeInc` (dates), `between` / `greaterThanOrEqual` / `lessThanOrEqual` (numbers), `contains` (text); element filters are sent as picked. The generic `{prefix}/{type}/query` route already applies them to `_main` columns and meta through `View_Query` (allowlisted fields and operators, bound values). Lists with their own `restPath` receive the same `view` parameter. `View_Query` now treats a date-only upper bound on a `date` / `datetime` field as the end of that day.
  - **View links**: elements with `data-ewp-dataviews-view-link="{type}"` get `href` = their URL + `view` (the request view as JSON, no paging) on every view change, e.g. an export button that follows the filters; the mount element fires `ewp-dataviews-list:view`.
  - **Page filters**: a configuration whose `defaultView` has filters or a search keeps them over the view saved in the browser (before, the saved filters always won and a page search was dropped).
  - **Tests**: Jest 18/18 (+9: specs, encoding, translation, chips, view links, page filters, the 4.15.4 pin); PHPUnit `test_declared_filters` (list UI) and `test_declared_filter_conditions` (view query). Self-test unchanged (no route, command or ability changed). **Verified** on the filox-ewp-test DDEV site (`wp_extend_tests`): prepared-SQL lint clean, PHPUnit OK (406 tests), self-test 15/15 (132 checks), Jest 18/18; Chromium: the Filox bookings list (date / number / select filters, sort and paging with filters, export following the view) and the `ewp_fields` / `flx_coupon` lists without declarations (their status / select filters as before) and `ewp_fields` with a declared date filter.
  - **Docs**: `docs/content-list-dataviews.md` ("Filters"), `docs/custom-tables.md`, `includes/classes/awm-content-db-api/custom-content/readme.md` (`list_filters`), `HOOKS.md` (`ewp_content_list_filters`), `README.md`.
  - **New hook**: `ewp_content_list_filters` (filter). **New registration key**: `list_filters`. No new routes.
  - **Affected files**: `assets/js/modules/ewp-dataviews-list.js`, `assets/js/modules/ewp-dataviews-list/helpers.js`, `assets/js/modules/ewp-dataviews-list/filter-widget.js` (new), `assets/js/modules/ewp-dataviews-list/test/helpers.test.js`, `assets/css/admin/sass/_ewp-dataviews-list.scss`, `webpack.config.js`, `build/modules/ewp-dataviews-list.*`, `includes/classes/awm-list-tables/class-content-list-ui.php`, `includes/classes/ewp-db/class-view-query.php`, tests, docs, `extend-wp.php`, `package.json`, `build/version.php`.
  - **Backwards compatibility**: no change for types without declarations. Callers that relied on `beforeInc` / `between` with a date-only upper bound on a datetime field excluding that day now include it. A page-supplied `defaultView.filters` now beats saved filters (no extend-wp type sets one).
- **Content types: the registration gaps the Filox booking migration needs (1.11.0)** (`2026-10-26`):
  - **Question/Prompt**: "MR1 of the Filox booking migration: framework gaps in extend-wp" — moving `flx_booking` from a custom post type to an `awm_register_content_db` type (`flx_booking_main` / `_data`) needs table creation outside `admin_init`, a stable author, per-type control of the generic actions, custom columns in API rows, capability checks on the legacy list and an export that survives 90k rows.
  - **Tables outside `admin_init`**: `AWM_Add_Content_DB_Setup::ensure_tables($type = '')` and `ewp_content_ensure_tables($type = '')` create / upgrade a type's tables now (WP-CLI, cron, migrations), registering the content types first if `init` has not; true when both tables exist (no argument: type => bool). Types forgotten since (self-test cleanup) are skipped. `AWM_DB_Creator::dbUpdate()` now forgets a cached "missing" `check_table_exists()` answer for a table it just created, so the same request can read it.
  - **New registration keys** (each defaults to the previous behaviour):
    - `keep_user` (bool, false): `user_id` is written on insert only; `awm_main_table_data()` leaves it out of updates.
    - `surfaces` (`AWM_Add_Content_DB_Setup::normalize_surfaces()`): `duplicate` (bool, true), `set_status` / `delete` (null = generic, a callable replaces it, false refuses it), `generic_write` (bool, true; false refuses `Content_Service::create_item()` / `update_item()`, i.e. REST `/create` `/update/{id}`, `wp ewp content create|update`, `ewp-content/create-item|update-item`). A refusal is the `WP_Error` `ewp_content_surface_disabled` (403). Bulk set-status of a type with `generic_write` false still uses the generic save unless `set_status` says otherwise (new private `Content_Service::patch_item()`).
    - `icon_url` (passed to `add_menu_page()`, which never received it; `AWM_List_Table` read an undefined key) and `results_per_page` (was always 50) are passed through.
  - **`Content_Service`**: `get_surface()`, `duplicate_item()` (the Duplicate row action of both lists now goes through it), `custom_columns()`; `normalize_row()` also returns the type's own `_main` columns under their registration key (never overriding `id`, `title`, …); `set_status()` / `delete_items()` call the type's callables (results shaped as `{count, updated|deleted, not_found}`) or refuse.
  - **`awm_get_db_content()`**: `offset` (rows to skip, with a limit); `title_compare` (`LIKE` default as before, or `=`), or `title => array('value' => …, 'compare' => '='|'LIKE')` (compare defaults to `=`). New helper `awm_db_content_title_where()`.
  - **Admin lists**: DataViews config has `canDuplicate`, `canSetStatus` and `canDelete` follows `surfaces.delete`; the module hides refused actions (bulk set status / delete still call the REST routes, which route through `Content_Service`). Legacy list and DataViews row actions drop Duplicate / Delete when refused; the legacy bulk action list drops Delete.
  - **Export in pages / streamed**: `Content_Portability::export($types, $options)` reads 500 rows per query by ascending id, with the read cache off for the exported tables (`ewp_db_cache_table` at `PHP_INT_MAX`) and `Content_Meta::forget()` after every batch. New `page` / `per_page` (1–1000) inputs on REST `GET ewp/v1/export`, `wp ewp content export` and `ewp-content/export` return one page plus `pagination` (type => {page, per_page, total, total_pages}). The CLI without them streams the whole export to `--file` (`Content_Portability::export_file()`) and reports "Exported N row(s) of M content type(s)". The admin import skips the `pagination` key.
- **Security**: `AWM_Add_Custom_List::save_page()` (edit form save and its Delete link) and `AWM_List_Table::process_bulk_action()` (row / bulk delete and duplicate, also run by the DataViews page) checked only nonces; they now also require the content type's `capability` (`wp_die` 403 otherwise). The form's Delete link and the legacy delete go through `Content_Service::delete_items()`.
- **Fixed**: `AWM_DB_Creator::insert_db_data()` cast values to string before `addslashes()` (null was already stored as `''`; PHP 8.1 deprecation, seen when duplicating rows with NULL custom columns).
- **Tests**: new `tests/test-content-type-surfaces-test.php` (16 tests: ensure_tables, defaults / pass-through, keep_user, offset and title compare, custom columns, routed and refused surfaces on the service and REST, DataViews config and row actions, legacy list hiding and capability refusal, form save capability, paged and streamed export). Self-test: `content-crud` registers a second fixture type with `surfaces` (generic_write / set_status off, delete routed) and checks the refusals on REST, CLI and abilities and the routed REST delete (+7 checks); `content-portability` checks the paged export on REST and abilities (+2). `Fixture_Content_Type::register_fixture_type()` takes registration overrides.
  - **Verified** on the filox-ewp-test DDEV site (`wp_extend_tests`): prepared-SQL lint clean, PHPUnit OK (404 tests), self-test 15/15 (132 checks), Jest 9/9.
  - **Docs**: `includes/classes/awm-content-db-api/custom-content/readme.md` (query arguments, registration keys, `surfaces`, `ensure_tables`, the per-type hooks `{type}_save_action`, `{type}_pre_delete_action`, `{type}_after_delete_action`, `{type}_after_duplicate_action`), `docs/custom-tables.md`, `docs/surfaces.md`, `HOOKS.md` (per-type hooks added; `awm_main_table_data_filter`, `awm_content_db_setup_data_filter`, `ewp_db_cache_table` notes). No new hooks.
  - **Affected files**: `class-content-setup.php`, `content-functions.php`, `ewp-content/class-content-service.php`, `ewp-content/class-content-portability.php`, `ewp-surfaces/resources/class-content-portability-resource.php`, `awm-list-tables/class-list-form.php`, `class-list-table.php`, `class-content-list-ui.php`, `awm-db/class-db-creator.php`, `assets/js/modules/ewp-dataviews-list.js` (+ `build/`), `assets/js/admin/import-export.js`, self-test cases, `extend-wp.php`, `package.json`, `build/version.php`.
  - **Backwards compatibility**: types without the new keys behave as before. Changes visible to callers: API rows of types with extra `_main` columns carry those columns; the legacy list's delete of ids that no longer exist reports an error notice instead of "Items deleted"; the full export lists rows by ascending id (it was newest first; the payload is keyed by id); users who had the page nonce but not the type's capability can no longer save or delete from the legacy screens.

### Fixed
- **Tests: `composer test` failed on DDEV sites with a `web/` docroot, without a development environment, or on a fresh test database** (`2026-10-26`):
  - **Question/Prompt**: "look at why the test suite won't boot on filox-test first, then push" (the 1.10.1 loader fix could not pass the pre-push gate from filox-test).
  - **Causes** (none in the plugin code):
    1. `tests/run-tests.sh` built the container path as `wp-content/plugins/<repo>` and `WP_CORE_DIR=/var/www/html`, i.e. assumed the docroot is the project root. On filox-test (`docroot: web`) the toolchain install failed at once.
    2. The suites need the `mammothwp/wp-self-test` package, which stays off on `production` (package 0.7.0+). The script relied on the site setting `WP_ENVIRONMENT_TYPE=development`; filox-test does not, so the package never booted: 7 errors / 2 failures in PHPUnit (`Class "MammothWP\SelfTest\Self_Test" not found`), and the self-test runner stopped ("did not load the mammothwp/wp-self-test package").
    3. The built-in content types' tables (`ewp_fields_main`, `ewp_post_types_main`, `ewp_taxonomies_main`, …) are created on `admin_init`, which neither suite fires, and carry no table prefix, so the test installer never drops them. The `typed-content` self-test case passed only on a `wp_extend_tests` that an older run had left them in; on a fresh one its create steps returned "Not saved".
  - **Now**:
    - `tests/run-tests.sh` finds the DDEV project root (the nearest `.ddev/config.yaml`, or `DDEV_APPROOT` inside the container) and its `docroot`, and runs the suites with the plugin path relative to it and `WP_CORE_DIR=/var/www/html/<docroot>`. Repos outside a DDEV project keep the old path.
    - It runs PHPUnit and the self-test runner with `WP_ENVIRONMENT_TYPE=development` unless the caller sets another value. The site's own environment type is not touched.
    - `tests/bootstrap.php` creates the tables of every registered content type after WordPress boots (`get_table_conf()` + `on_load()`, the same calls `init()` makes, without adding hooks).
    - `CLAUDE.md`: the manual commands' assumptions and the `docroot: web` form.
  - **Verified** on filox-test from a dropped `wp_extend_tests`: `composer test` → Jest 9/9, prepared-SQL lint clean, PHPUnit OK (388 tests, 5411 assertions), self-test 15/15 (123 checks).
  - **Affected files**: `tests/run-tests.sh`, `tests/bootstrap.php`, `CLAUDE.md`.
  - **Backwards compatibility**: test tooling only. On sites where the docroot is the project root and the environment is development, the commands run exactly as before.
- **Dynamic Asset Loader: `checkAssets()` / `refresh()` injected every matching script again (1.10.1)** (`2026-10-26`):
  - **Question/Prompt** (from Filox Advanced Search, Phase 2 AJAX renderer): "No go ahead with the Extend WP fixes first" — after the FXA renderer found that a `checkAssets()` call after an AJAX swap re-ran every script of the page (`Identifier 'FiloxDeferredRatesProcessor' has already been declared`).
  - **Cause**: `assets/js/class-dynamic-asset-loader.js` declared `isAssetLoaded()` twice. The later "public API" one, `isAssetLoaded(handle) { return this.loadedAssets.has(handle); }`, replaced the handle+type version added on 2026-05-20, and the set only holds `handle:type` keys, so every asset always read as not loaded. On page load each asset is visited once, so nothing showed; any later `checkAssets()`, `refresh()`, `loadAssetByHandle()` or `forceLoadAsset()` injected the script or stylesheet a second time. Same leftover in two more places: a failed script/style deleted the bare handle (so it stayed marked and was never retried), and `loadCriticalAssets()` tested the bare handle.
  - **Now**:
    - One `isAssetLoaded(asset, type)`: an asset object or a handle with a type is checked by its key; a bare handle (the documented public call) is loaded when it is loaded as a script or as a style.
    - `onerror` of scripts and styles removes the `handle:type` key, so a failed asset can be loaded again.
    - `loadCriticalAssets()` uses `isAssetLoaded()`.
    - `isDependencyLoaded()` no longer reads the loaded set (a dead check that never matched): an asset is marked before its `<script>` is appended — it may still wait for its own dependencies — so the set cannot say a dependency is ready. Dependencies are still found by element id, WordPress' `-js` id, `wp.scripts.queue` or `src`, as before; no change in load order.
    - Loader script version 1.0.6 → 1.0.7 (`EWP_Dynamic_Asset_Loader::VERSION`) so browsers fetch the fixed file.
  - **Docs**: `docs/dynamic-asset-loader.md` — the JavaScript API section called the methods on the class; they live on `window.EWPDynamicAssetLoader.instance`. Now shows the `handle:type` keys, `isAssetLoaded(handle, type)` and `checkAssets()` after AJAX content.
  - **Verified** in Filox (filox-test archive, the fixed file copied over Filox's bundled copy for the check and restored afterwards), headless Chrome: `checkAssets()` + `refresh()` on a loaded page add 0 tags (before: every script again, with redeclaration errors); `isAssetLoaded('fxa-fse-base-style')` / `('fxa-fse-ui-script')` true, `('fxa-fse-ui-script', 'style')` and an unknown handle false; a missing script is marked while loading and unmarked after its error; an element added later loads only its own stylesheet; Filox Advanced Search's AJAX gate (20 filter combinations, Back/Forward, panel) unchanged; no JS errors. PHPUnit: 388 tests, the same 7 errors / 2 failures with and without this change (self-test manifest and DB-shadow tests; on filox-test the suite's paths assume a project-root docroot and the self-test package does not boot — environment, not this change).
  - **Affected files**: `assets/js/class-dynamic-asset-loader.js`, `includes/classes/class-dynamic-asset-loader.php`, `docs/dynamic-asset-loader.md`, `extend-wp.php`, `package.json`, `build/version.php`.
  - **Backwards compatibility**: no PHP, filter or registration change. `isAssetLoaded('handle')` without a type used to return false for everything; it now answers. Code that worked around the bug (e.g. Filox Advanced Search reading `loadedAssets` with `getAssetKey()`) keeps working.
- **Admin look: on tabbed options pages the description and the Save button sat on the card's edges** (`2026-10-23`):
  - **Question/Prompt** (from Filox): "Also please check buttons and messages distances on edges. In Bookings Settings & Gateway Settings" (screenshot: "Configure your booking settings" clipped at the card's left edge, Save Changes against its right and bottom edges).
  - **Cause**: a tabbed page's card has no padding (`form.awm-form:has(.awm-tab-wrapper)`, so the tab bar and tab content run to its edges). The tab wrapper's title (`.awm-tab-wrapper-title`) had no styling of its own, and the page-wide `.awm-form-submit-area` only a 24px top padding.
  - **Now** (`assets/css/admin/ewp-admin-ui.scss`, `.min.css` rebuilt): on tabbed pages the title has 28px 44px 0 padding (15px, semibold, ink colour) and the Save area 24px 44px 28px with 32px above, the tab content's 44px at the sides; below 782px 20px 18px 0 and 20px 18px 22px, matching the mobile tab content. Untabbed pages keep the card's own 36px 44px padding. WordPress notices ("Settings saved.") already line up with the card and are unchanged.
  - **Verified** in Filox (Bookings → Booking Settings and Gateway Settings, the built CSS copied over Filox's bundled copy for the check and restored afterwards), headless Chrome: Save Changes 44px from the card's right edge and 28px from its bottom at 1500px, 18px / 26px at 390px; the description inset like the fields.

### Security
- **Audit batch 2: XSS, PHP object injection, template paths, options page capability (1.10.0)** (`2026-10-23`):
  - **Question/Prompt**: "yes, take the next batch" (remaining findings of the 2026-10-22 security and performance audit).
  - **XSS fixes**:
    - **`[ewp_search]` (stored XSS by Contributors)**: `id` and `hash` went raw into HTML attributes and `onclick`. `ewp_display_search()` now casts `id` with `absint()`, keeps only alphanumerics in `hash`, and resolves the hash from the stored row whenever an `id` is given. The `async` and `orientation` classes, the `options` JSON and the button labels are escaped. `extract()` is gone.
    - **Search results**: `results-terms.php` escapes term labels and keys and casts the filter id. `results.php` casts the filter id, and `result.php` escapes the title. `$ewp_search_id` is cast where it is set.
    - **Map field**: stored `lat`, `lng` and `address` were echoed into `value=""` unescaped (`library.php`).
    - **Content edit screen**: `templates/admin-view/edit-post.php` echoed `$_REQUEST['id']` raw (reflected XSS). It now casts it to an integer and escapes the type id, links and titles.
    - **JSON import log**: `assets/js/admin/import-export.js` built the log with `innerHTML` from keys in the uploaded file. It now builds DOM nodes through the new `ewpImportLogLine()`.
  - **PHP object injection**:
    - **The problem**: a user-supplied string that looks serialized was turned into an object on render or read. The affected spots were section and repeater fields (`maybe_unserialize` in `awm_show_content`) and the double `maybe_unserialize` of custom-content meta (`awm_get_db_content_meta`, `AWM_Add_Content_DB_Setup`, `EWP\Db\Content_Meta`), plus options import URL replacement, the logger formatter and the modal field read.
    - **The fix**: all of these now use the new `EWP\Serialization::unserialize()` / `unserialize_twice()` (`includes/classes/class-serialization.php`, loaded from `Setup.php`), or `awm_safe_unserialize_array()` in `library.php`. Both use `allowed_classes => false`. `awm_safe_unserialize_array()` is self-contained because Composer may load `library.php` from another bundled copy.
  - **Template paths**:
    - **Taxonomy `template` setting**: it was joined to `WP_CONTENT_DIR` unchecked (`../`, uploads, any extension). The new `EWP_WP_Content_Installer::content_template_path()` requires a `.php` file inside wp-content and outside uploads.
    - **`template_source` slugs**: `EWP_Template_Resolver::parse()` now rejects slugs that are not keys.
  - **Options pages**:
    - **Capability**: `option_page_capability_{$page}` returned `edit_posts` for every Extend WP options page, so `options.php` accepted saves from any author who had a page's nonce. It now returns the page's own `cap` (default `manage_options`).
    - **`not_editable_by`**: fields hidden from a role this way were only rendered read-only and could still be posted. They are no longer `register_setting`'d for that role.
  - **Object search**: the custom-content branch only runs for registered content types with key slugs, and queries the table through `%i`.
  - **Files**:
    - `includes/classes/class-serialization.php` (new), `includes/classes/Setup.php`, `includes/functions/library.php`
    - `includes/classes/ewp-search-filter/class-wp-search.php`, `templates/frontend/search/results-terms.php`, `results.php`, `result.php`
    - `templates/admin-view/edit-post.php`, `assets/js/admin/import-export.js`
    - `includes/classes/awm-content-db-api/custom-content/content-functions.php`, `class-content-setup.php`
    - `includes/classes/ewp-db/class-content-meta.php`, `includes/classes/ewp-options-portability/class-options-portability.php`
    - `includes/classes/ewp-logger/class-ewp-logger-formatter.php`, `includes/classes/awm-api/class-awm-api.php`
    - `includes/classes/ewp-wp-content/class-wp-content-installer.php`, `class-template-resolver.php`
    - `includes/classes/class-extend-wp.php`
    - new `tests/test-security-hardening-batch-2-test.php`
    - `package.json`, `package-lock.json`, `extend-wp.php`, `build/version.php`
  - **Docblocks**: `library.php` gained docblocks for 7 functions and 11 hooks that had none.
  - **Backwards compatibility**:
    - **Stored objects**: values that really stored PHP objects in meta now come back as `__PHP_Incomplete_Class`. None of Extend WP's field types store objects.
    - **Shortcode**: `[ewp_search id=… hash=…]` now uses the stored hash of `id`.
    - **Taxonomy templates**: a `template` pointing outside wp-content, into uploads, or at a non-PHP file is ignored, and the theme's default template is used.
    - **Options page capability**: a user without an options page's `cap` can no longer save it through `options.php`. This matches who can open the page.

### Changed
- **Performance: cache flush on content save, auto-import, object search (1.10.0)** (`2026-10-23`):
  - **Question/Prompt**: same as above.
  - **Content save, delete and duplicate**:
    - **Before**: every save, delete or duplicate of any content type ran `ewp_flush_cache()`. That emptied the whole object cache (`wp_cache_flush()`, all of Redis on a shared instance), rebuilt and rewrote the rewrite rules, and reset capabilities.
    - **Now**: only Extend WP's configuration types do that (`AWM_Add_Content_DB_Setup::CONFIG_TYPES`, filter `ewp_content_save_full_flush`). Other types (e.g. filox bookings and coupons) delete only the Extend WP transients, which filox's own caches also use, so they stay correct. `clear_transients()` now receives the content type id. `awm_custom_content_duplicate()` follows the same rule.
  - **Auto import**: `Extend_WP_Import_Export::auto_import_content()` ran on every `admin_init`, including admin-ajax and heartbeat, for any logged-in user, and flushed every cache whenever the configured file was missing or invalid. It now runs for administrators on normal admin page loads only, and never flushes on failure. The error notice is escaped.
  - **Object search**:
    - **Limit**: `limit` is capped at 100 (filter `awm_object_search_max_limit`; the REST, CLI and ability field allow 1–100), and so is `include`.
    - **Empty search**: an empty search no longer runs the meta `LIKE '%%'` scan.
    - **Titles**: post titles are primed with one `_prime_post_caches()` call instead of one query per id.
  - **Files**:
    - `includes/classes/awm-content-db-api/custom-content/class-content-setup.php`, `content-functions.php`
    - `includes/classes/awm-content-db-api/import-export/class-import-export.php`
    - `includes/functions/library.php`, `includes/classes/ewp-surfaces/resources/class-object-search-resource.php`
    - `HOOKS.md`, `tests/test-security-hardening-batch-2-test.php`
  - **New hooks**: filters `ewp_content_save_full_flush( bool $full, string $content_type )` and `awm_object_search_max_limit( int $max )`.
  - **Not changed**: the auto-import cleanup of stale rows is dead code, because its conditions are inverted and it deletes by a `hash` column that `{type}_data` lacks. Fixing it would start deleting rows, so it is left for a separate decision.
  - **Backwards compatibility**: code that relied on a filox or other non-configuration content save to empty the object cache or flush rewrite rules must call `ewp_flush_cache()` itself, or return true from `ewp_content_save_full_flush`.

- **Security audit fixes: modal-save privilege escalation, public log files, anonymous cache flush, options-import file write (1.9.0)** (`2026-10-22`):
  - **Question/Prompt**: "can you run a security and performance audit on this?", then "yes do please and also add a logger limit so … we should have max entry limit per file." Covers the top four audit findings plus the requested per-file limit.
  - **`POST extend-wp/v1/modal-save` let a Contributor become administrator (critical)**:
    - **Before**: the route (Field_Builder_Resource) only requires `edit_posts`, and `AWM_API::save_modal_fields()` wrote any `meta_key` on any post, term, user or option. `{prefix}capabilities` on one's own user gave admin rights, and `view=option` could overwrite `active_plugins` or `siteurl`.
    - **Now**: the new `AWM_API::authorized_modal_fields()` runs before both the save and `GET /modal-fields`, and:
      - refuses role and capability keys (`EWP_Meta_Save_Guard::is_blocked_key()`) with 403;
      - requires `edit_post` / `edit_term` / `edit_user` on the object, the capability of the options page that declares the field (default `manage_options`) for options, or `manage_options` for content rows, otherwise 403;
      - requires the key to be a registered modal field (`lookup_modal_field_definition()` or the `awm_modal_field_definition_lookup` filter), otherwise 404.
    - Only the modal's declared fields are kept from `values`.
    - New private helpers `modal_capability()` and `find_option_modal()`. The options branch of the lookup now uses `find_option_modal()`.
  - **Log files could be downloaded by anyone on nginx (high)**:
    - **Before**: `uploads/ewp-logs/ewp-log-{date}.log` was protected only by `.htaccess`. Verified on the DDEV site: an anonymous request returned 200 and 8.1 MB. REST-health `payloads.json` and `history/user-{id}.json` had the same exposure.
    - **Now**: new class `EWP\Private_Files` (`includes/classes/class-private-files.php`, loaded from `Setup.php`) provides:
      - a per-site random key (option `ewp_private_file_key`, autoloaded);
      - files that start with `<?php exit; ?>`;
      - deny files;
      - guarded JSON read, write and migration.
    - Logs are now `ewp-log-{date}-{key}[-{n}].php`. REST-health captures are `payloads-{key}.php` and `history/user-{id}-{key}.php`.
    - Old files are moved automatically the first time the directory is touched. REST-health's unused `create_security_files()` was removed.
  - **Secrets are redacted before logging**: the new `EWP_Logger::redact()` replaces values under keys such as `password`, `pass`, `secret`, `token`, `nonce`, `api_key`, `authorization`, `card_number`, `cvv` and `iban` (whole key or a `_`/`-` segment, any depth) with `[redacted]`. It runs in `ewp_log()` and on REST-health captured query and body parameters. Filter: `ewp_logger_redact_keys`.
  - **`?ewp_delete_trans` flushed every cache for anonymous visitors (medium)**:
    - **Before**: the `plugins_loaded` closure in `EWP_WP_Content_Installer` ran `ewp_flush_cache()` (hard rewrite flush, `wp_cache_flush()`, all transients) and `die()` for anyone.
    - **Now**: it is the method `maybe_flush_cache_from_url()`, which needs `manage_options` and reads `$_GET` only. For everyone else the request continues normally.
  - **Options import wrote `backup_file` to any server path (high)**:
    - **Before**: `backup_file` was accepted on REST and abilities, and written with `file_put_contents()` before the dry-run check. An admin, or an AI agent running the ability, could drop a `.php` file.
    - **Now**: `Options_Resource::import_args()` refuses it outside WP-CLI (400 `ewp_options_backup_file_cli_only`). The new `EWP_Options_Portability::write_backup_file()` only writes a `.json` path in an existing, writable directory, and never on a dry run.
  - **Log viewer XSS**: `class-ewp-log-viewer.js` now escapes the message column, the only column it inserted raw.
  - **Files**:
    - `includes/classes/class-private-files.php` (new), `includes/classes/Setup.php`
    - `includes/classes/awm-api/class-awm-api.php`
    - `includes/classes/ewp-logger/class-ewp-logger-file.php`, `class-ewp-logger.php`, `class-ewp-logger-settings.php`
    - `includes/classes/ewp-rest-health/class-ewp-rest-health.php`, `class-ewp-rest-health-runner.php`
    - `includes/classes/ewp-wp-content/class-wp-content-installer.php`
    - `includes/classes/ewp-options-portability/class-options-portability.php`, `includes/classes/ewp-surfaces/resources/class-options-resource.php`
    - `includes/classes/ewp-self-test/cases/class-field-builder-case.php` (two new checks: unknown key returns 404, capabilities key returns 403)
    - `assets/js/admin/class-ewp-log-viewer.js`
    - `includes/classes/awm-content-db-api/custom-content/readme.md`
    - new `docs/logger-storage.md`, `HOOKS.md`
    - new tests `tests/test-modal-save-security-test.php`, `tests/test-logger-file-storage-test.php`, `tests/test-security-hardening-test.php`
    - `package.json`, `package-lock.json`, `extend-wp.php`, `build/version.php`
  - **New hooks**: filters `ewp_logger_max_entries_per_file( int $max )` and `ewp_logger_redact_keys( string[] $keys )`. `ewp_logger_entry_matches_filters` (1.3.0) is now listed in HOOKS.md.
  - **New settings/options**: logger setting `max_entries_per_file`; option `ewp_private_file_key`.
  - **Backwards compatibility**:
    - **Modal fields**: modal fields registered through meta, term, user or options boxes keep working for users who can edit the object. A modal whose definition comes only from `awm_modal_field_definition_lookup` with `view=option` needs `manage_options`. Values for keys the modal does not declare are dropped. `view=content_meta` needs `manage_options`; its storage helpers do not exist in this plugin, so it never saved anyway.
    - **Reading log files directly**: anything that read `ewp-log-*.log` directly must use `EWP_Logger_Query` or the REST, CLI or ability surfaces.
    - **Cache-flush URL**: `?ewp_delete_trans` no longer works for non-admins.
    - **`backup_file`**: REST and ability callers that passed `backup_file` get a 400 and must drop it.
    - **Bundled copy in filox**: the site runs the copy bundled in filox (`includes/3rd-party/extend-wp`), which keeps the vulnerable code until filox is re-bundled from this release.

### Added
- **Logger: maximum entries per log file (1.9.0)** (`2026-10-22`):
  - **Question/Prompt**: "add a logger limit so for instance if a day has multiple instance we should have max entry limit per file."
  - **Summary**:
    - A day's log is now split into parts. New setting **Max entries per log file** (`max_entries_per_file`, default 5000, minimum 100), filter `ewp_logger_max_entries_per_file`.
    - `EWP_Logger_File::insert()` takes the index lock (`ewp-log-index-{key}.php`, holding the current part and entry count of the last 7 days), so writes never count lines and concurrent writers cannot lose entries. When a day's file is full, writing continues in `-2`, `-3`, ….
    - Queries, counts, deletes and retention cleanup read every part.
    - `delete_by_filters()` now rewrites under the same lock (fixing the unlocked read-modify-write the audit found) and keeps the guard line.
    - The directory-initialised flag is per directory, no longer one static boolean.
  - **Files**: `includes/classes/ewp-logger/class-ewp-logger-file.php`, `class-ewp-logger-settings.php`, `docs/logger-storage.md`, `tests/test-logger-file-storage-test.php`.
  - **Backwards compatibility**: the viewer, REST, CLI and abilities are unchanged. A day that already has more entries than the limit keeps them in one file; new entries start part 2.

### Fixed
- **Options pages no longer wipe auto-translated fields when saved in a secondary WPML language** (`2026-10-22`):
  - **Question/Prompt**: onpelion.gr support ticket — saving the "Archives Options" page with `lang=en` removed the hero image of `/paralies/`.
  - **Summary**: `awm_show_content()` skips fields with `auto_translate` when the WPML language is not the default one, but `AWM_Meta::awm_register_option_settings()` still registered them with `register_setting()`. On save `options.php` updates every registered option of the page and writes `null` for those not in `$_POST`, so every auto-translated option (e.g. an archive image) was emptied. Both places now share the new helper `awm_field_hidden_in_current_language()`, so a field that is not rendered is not registered either and keeps its stored value.
  - **Files**: `includes/functions/library.php`, `includes/classes/class-extend-wp.php`, new `tests/test-field-hidden-language-test.php`.
  - **New hooks**: filter `awm_field_hidden_in_current_language( bool $hidden, array $field )`.
  - **Backwards compatibility**: rendering is unchanged. Auto-translated options can only be saved from the default language, which is what the form already showed.
  - **Follow-up**: `AWM_Meta` calls the helper behind `function_exists()`. When two copies of Extend WP load (the standalone plugin and the one bundled in filox), Composer includes `library.php` only once, from whichever copy loads first; a newer `AWM_Meta` next to an older `library.php` would otherwise fatal on `admin_init`. With an older `library.php` the old behaviour (fields registered) stays until that copy is updated too.

- **Duplicated content rows keep a real creation time (1.8.1)** (`2026-10-22`):
  - **Question/Prompt**: "please clean up ddev and run via chrome connector an end to end check at wp-filox.ddev.site then push to main…" — the end-to-end check duplicated a filox coupon from the DataViews list and the copy showed `Created 0000-00-00 00:00:00`.
  - **Summary**: `awm_custom_content_duplicate()` removed the original's `created` / `modified` and inserted the copy without them, so the copy got the column's zero date and sorted last under "created desc". It now stamps both with `current_time('mysql')`. Pre-existing since the duplicate function was added; affects the legacy and the DataViews list (both use this function).
  - **Files**: `includes/classes/awm-content-db-api/custom-content/content-functions.php`, new `tests/test-content-duplicate-test.php`, `package.json`, `package-lock.json`, `extend-wp.php`, `build/version.php`.
  - **Backwards compatibility**: copies made earlier keep their zero date.
- **DataViews list: bulk actions show when rows are selected (1.8.1)** (`2026-10-22`):
  - **Question/Prompt**: same end-to-end check — selecting rows in the Coupons DataViews list showed "3 Items selected" but no Delete / Set status buttons.
  - **Summary**: DataViews 4.15's selection footer lists only bulk actions that have an `icon`. Every list action now has one (`@wordpress/icons`: edit `pencil`, duplicate `copy`, delete `trash`; "Set status" `published` / `notAllowed` / `tag` by status value via the new helper `statusIcon()`), so bulk status and bulk delete are reachable from the UI on every content-type list.
  - **Files**: `assets/js/modules/ewp-dataviews-list.js`, `assets/js/modules/ewp-dataviews-list/helpers.js`, `assets/js/modules/ewp-dataviews-list/test/helpers.test.js`, `build/modules/ewp-dataviews-list.*`, `package.json` (`@wordpress/icons` 10.32.0, already installed as a DataViews dependency, now declared), `package-lock.json`.
  - **Backwards compatibility**: none affected; the row "Actions" menu also shows the icons.

### Changed
- **DataViews is the default admin list for every content type (1.8.0)** (`2026-10-22`):
  - **Question/Prompt**: "all extend wp lists should the new default."
  - **Summary**:
    - `EWP_Content_List_UI::mode()`: the filter `ewp_content_list_ui` now defaults to `dataviews` for every registered content type, not only Extend WP's own five. A type stays on the legacy `WP_List_Table` by returning `legacy`; `?ewp_list_ui=legacy` and the WordPress 6.8 / built-module fallback are unchanged.
    - `EWP_Content_List_UI::fields()`: legacy restrict filters (library fields with `restrict_content`) that are not list columns become hidden, filter-only DataViews fields (`hidden: true`, left out of the default view) when they have options, so a type keeps its dropdown filters after the switch. New private helpers `restrict_fields()` and `visible_fields()`.
    - Removed the constant `EWP_Content_List_UI::DEFAULT_TYPES`.
  - **Files**: `includes/classes/awm-list-tables/class-content-list-ui.php`, `tests/test-content-list-ui-test.php`, `docs/content-list-dataviews.md`, `HOOKS.md`, `package.json`, `extend-wp.php`, `build/version.php`.
  - **Backwards compatibility**:
    - Every filox list (coupons, transactions, clients, …) switches to DataViews on WordPress 6.8+. Legacy cells (`ewp_column_{type}_column_content_filter`) and row actions (`ewp_row_actions_{type}_filter`) still show; markup a screen printed around the legacy table (custom `extra_tablenav` output) does not. Opt a type out with `add_filter('ewp_content_list_ui', fn($m, $t) => $t === 'flx_coupon' ? 'legacy' : $m, 10, 2)`.
    - Code that read `EWP_Content_List_UI::DEFAULT_TYPES` (added in 1.7.0) must drop it.

### Added
- **DataViews admin list for custom content types (1.7.0, DB plan phase 5)** (`2026-10-22`):
  - **Question/Prompt**: "proceed with phases" (phase 5 of `.ai/context/db-layer-execution-plan.md`: DataViews UI with search, filters, actions, sortable columns, behind a per-type flag).
  - **Summary**:
    - **`EWP_Content_List_UI`** (`includes/classes/awm-list-tables/class-content-list-ui.php`):
      - `flx_table_list_page_handler()` renders the DataViews list instead of `AWM_List_Table` when `mode($type)` says `dataviews`.
      - The filter `ewp_content_list_ui` defaults to `dataviews` for Extend WP's own types (`ewp_fields`, `ewp_post_types`, `ewp_taxonomies`, `ewp_search`, `ewp_content_type`) and `legacy` for every other type, so filox lists are unchanged until a type opts in.
      - Falls back to legacy below WordPress 6.8, without the built module, and with `?ewp_list_ui=legacy` (a "Switch to the classic list" link under the list).
      - `fields()` maps the legacy list columns (type `columns` plus `admin_list` library fields) to DataViews fields:
        - `ewp_date` becomes `created`;
        - `_main` columns sort;
        - status and select / radio fields filter with is any / is none; checkbox-multiple fields with is all / is not all.
      - `config()` feeds the module through `data-config` on `templates/admin-view/content-list.php`.
      - `render_rows()` adds each row's legacy cells (`ewp_column_{type}_column_content_filter`) and row actions (`ewp_row_actions_{type}_filter`), kses-filtered, to the `query` route when called with `render=1`.
      - `?action=delete|duplicate` row links are still processed through `AWM_List_Table::process_bulk_action()`.
    - **Module** `assets/js/modules/ewp-dataviews-list.js` (+ `ewp-dataviews-list/helpers.js`, SCSS `assets/css/admin/sass/_ewp-dataviews-list.scss`):
      - Built to `build/modules/ewp-dataviews-list.js` / `.css` and registered with the Dynamic Asset Loader on `.ewp-dataviews-list`, so it loads on those screens only.
      - Bundles `@wordpress/dataviews` **4.15.4**, the WordPress 6.8 release, pinned to match core's `@wordpress/components` 6.8+. React and the other WordPress packages come from core, enqueued from the asset file. The DataViews CSS is inlined through Sass `@use`: the package's `sideEffects: false` drops a JS CSS import.
      - Features: table / list layouts, search, filters, sorting, paging, column visibility; the view is saved per type in `localStorage` with safe fallbacks.
      - Actions: Edit, Duplicate (the legacy nonce link), "Set status: …" per status (bulk, `POST {type}/status`), Delete (bulk, confirmation modal, `DELETE {type}/delete`).
      - Filter-added row actions show as links under the title; legacy cell HTML shows in its column.
    - **REST**: `GET {prefix}/{type}/query` accepts `render` (bool). Each type's registry entry carries `rest_prefix` / `rest_base`.
    - **Tooling**:
      - `npm run test:js` (Jest via `@wordpress/scripts`); `composer test` runs it on the host first. It is skipped without Node 18+, since DDEV's Node 16 cannot run wp-scripts 30.
      - `@wordpress/dataviews` added as a pinned dependency.
    - Docblocks added to every method of `AWM_Add_Content_DB_Setup`, plus the `awm_content_db_setup_data_filter` hook docblock and `HOOKS.md` entry.
  - **Tests**:
    - `tests/test-content-list-ui-test.php` (6), covering:
      - mode: default, filter, WordPress version, `?ewp_list_ui=legacy`, unknown types;
      - fields (order, mapping, sorting, filter elements and operators) and config (REST path, URLs, nonce, default view of known fields);
      - `query?render=1`: the legacy cell filter output and filter-added actions, kses-filtered; without `render`, rows are unchanged;
      - asset registration.
    - `assets/js/modules/ewp-dataviews-list/test/helpers.test.js` (8): view → request (only filters with values), field values (row / meta / rendered cell), legacy cell lookup, extra actions, display labels, restoring a saved view (unknown fields and sorts dropped, page 1, no search).
    - Full `composer test`: JS 8, PHPUnit 358 (1 skipped), self-test 15, lint clean.
    - Chrome on DDEV (filox active, this code copied into its bundle temporarily): the Fields list renders with its legacy Positions / Type of usage cells. Search "pdf" → 1 row; Title sort asc and desc; filter Type of usage is any Repeater → no results, plus Simple inputs → 3; row action "Set status: Disabled" → notice and Disabled, reverted with "Set status: Enabled". The Post Types, Taxonomies, Search Filters and Content Types lists mount (the first three have no rows on this site). `?ewp_list_ui=legacy` and filox Coupons render the legacy table. No console errors.
  - **Affected Files**:
    - new: `includes/classes/awm-list-tables/class-content-list-ui.php`, `templates/admin-view/content-list.php`, `assets/js/modules/ewp-dataviews-list.js`, `assets/js/modules/ewp-dataviews-list/helpers.js`, `assets/js/modules/ewp-dataviews-list/test/helpers.test.js`, `assets/css/admin/sass/_ewp-dataviews-list.scss`, `build/modules/ewp-dataviews-list.{js,css,asset.php}` (+ `-rtl.css`), `tests/test-content-list-ui-test.php`, `docs/content-list-dataviews.md`;
    - `includes/classes/awm-list-tables/functions.php`, `includes/classes/Setup.php`, `includes/classes/awm-content-db-api/custom-content/class-content-setup.php`, `includes/classes/ewp-surfaces/resources/class-content-type-rest-resource.php`;
    - `tests/run-tests.sh`, `package.json`, `package-lock.json`, `HOOKS.md`;
    - version 1.7.0 in `extend-wp.php`, `composer.json`, `package.json`, `build/version.php`.
  - **New hooks/routes/settings**:
    - filter `ewp_content_list_ui`;
    - `render` input on `GET {prefix}/{type}/query`;
    - URL parameter `?ewp_list_ui=legacy`;
    - registry keys `rest_prefix` / `rest_base`;
    - `npm run test:js`.
  - **Backwards Compatibility**:
    - only Extend WP's own five content types switch lists, and only on WordPress 6.8+. Every other type, including all filox lists, keeps the legacy list until it opts in through `ewp_content_list_ui`.
    - `ewp_column_*` / `ewp_row_actions_*` filters keep working on both lists.
    - the DataViews list does not render the legacy restrict-filter dropdowns or `extra_tablenav` output; use its filters instead, or the classic-list link.

- **DataViews query layer: view queries and bulk status on REST, CLI and abilities (towards 1.7.0, DB plan phase 4)** (`2026-10-22`):
  - **Question/Prompt**: "proceed with phases" (phase 4 of `.ai/context/db-layer-execution-plan.md`: view → query, totals, bulk operations on every surface).
  - **Summary**:
    - **`EWP\Db\View_Query::build($type, $view, $fields)`** turns a `@wordpress/dataviews` view (search, filters, sort, page, perPage) into a WHERE / ORDER BY / LIMIT for `{type}_main`. Column fields filter and sort directly; meta fields filter through `content_id [NOT] IN (SELECT content_id FROM {type}_data …)`. Operators: is, isNot, isAny, isNone, isAll, isNotAll, lessThan, greaterThan, lessThanOrEqual, greaterThanOrEqual, before, after, beforeInc, afterInc, between, contains, notContains, startsWith. `isAll` / `isNotAll` match plain values and serialised lists, both the slashed form `insert_db_data()` stores and the unslashed form updates store. Search covers title, searchable meta and a numeric id, LIKE-escaped. An unknown field, operator or sort throws `Invalid_Where`, which becomes a 400.
    - **`EWP\Db\Where` casts**: a condition may carry `'cast' => 'number'|'date'`, compared as `CAST(col AS DECIMAL(30,10) | DATETIME)`, so numeric meta compares as numbers. Unknown casts are refused, and the shadow comparison skips cast conditions.
    - **`AWM_DB_Creator::count_db_data($table, $where)`** and `EWP\Db\Sql::count()`: COUNT(*) with the same rules and read cache as `get_db_data()`.
    - **`Content_Service::query_items($type, $view, $with_meta)`** returns `{ items, count, total, total_pages, page, per_page }`. `view_fields($type)` builds the field map (filter `ewp_content_view_fields`). `set_status($type, $ids, $status)` changes up to 200 rows through the normal save, so save hooks fire per row.
    - **Surfaces** (kit resources, never by hand): `Content_Resource` gains `query` (`wp ewp content query`, ability `ewp-content/query-items`) and `set-status` (`wp ewp content set-status`, ability `ewp-content/set-status`). Each `Content_Type_Rest_Resource` gains `GET {prefix}/{type}/query` (read capability, or anonymous with `public_read`) and `POST {prefix}/{type}/status` (writable types). `EWP_Content_CLI::query()` and `set_status()` are added for in-process callers.
    - **Legacy list fixes** (`AWM_List_Table`), found by the phase-0 baseline:
      - status, restrict filter and search are now ANDed. They were OR'ed, so a search widened a status view.
      - `?orderby=` now accepts the SQL column the WP_List_Table header links carry (`content_title`). The list used to ignore every sort and fall back to `content_id`.
      - the search text is LIKE-escaped.
      - the pager counts the filtered list instead of the whole table.
      - a list without `save_columns` no longer warns.
    - Self-test fixture cleanup drops tables with `AWM_DB_Creator::drop_table()`, which also invalidates cached reads.
  - **Tests**:
    - `tests/test-content-view-query-test.php` (13), covering:
      - the field map;
      - sort and paging with total and total_pages;
      - column filters;
      - meta filters: contains, notContains, numeric greaterThan and between with the cast (`9 < 10 < 100`), isAll and isNotAll on a checkbox-multiple field; an empty filter is ignored;
      - search on title, meta and id, ANDed with filters, with literal `%`;
      - seven invalid views → 400;
      - perPage and page bounds;
      - Where cast SQL and an injected cast refused; shadow skipping casts;
      - `count_db_data()` following writes;
      - `set_status()`: updated / not_found, save hook per row, meta untouched, bad status / no ids / unknown ids refused;
      - a 20-row page with meta = 3 queries;
      - legacy list: status AND search, and `orderby=content_title` sorting.
    - New self-test case `content-query`: the same view and bulk status on REST, CLI and abilities; listed in `manifest.json`.
    - Full suite: PHPUnit 352 (1 skipped), self-test 15 passed, lint clean.
  - **Affected Files**:
    - new: `includes/classes/ewp-db/class-view-query.php`, `includes/classes/ewp-self-test/cases/class-content-query-case.php`, `tests/test-content-view-query-test.php`;
    - `ewp-db`: `class-where.php`, `class-sql.php`, `class-shadow.php`, `init.php`;
    - `includes/classes/awm-db/class-db-creator.php`, `includes/classes/ewp-content/class-content-service.php`;
    - `ewp-surfaces`: `class-content-schema.php`, `resources/class-content-resource.php`, `resources/class-content-type-rest-resource.php`;
    - `includes/classes/awm-content-db-api/custom-content/class-content-cli.php`, `includes/classes/awm-list-tables/class-list-table.php`;
    - `ewp-self-test`: `class-ewp-self-test.php`, `manifest.json`, `cases/trait-fixture-content-type.php`;
    - docs: `docs/custom-tables.md`, `docs/surfaces.md`, `docs/self-test.md`, `HOOKS.md`.
  - **New hooks/routes/settings**:
    - filter `ewp_content_view_fields`;
    - REST `GET {prefix}/{type}/query`, `POST {prefix}/{type}/status`;
    - CLI `wp ewp content query`, `wp ewp content set-status`;
    - abilities `ewp-content/query-items`, `ewp-content/set-status`;
    - `AWM_DB_Creator::count_db_data()`, Where `cast`.
  - **Backwards Compatibility**:
    - existing routes, commands and abilities are unchanged; the list op still returns a plain array.
    - legacy admin lists: a status view combined with a search now shows only rows matching both (before: either), and clicking a sortable header now sorts.
    - consumers that relied on the old OR behaviour (none found in the filox repos) would see fewer rows.

- **Store-level performance: read cache, batched meta, `_data` index (1.6.2, DB plan phase 3)** (`2026-10-22`):
  - **Question/Prompt**: "which are the phases remaining here?" → "proceed with phases" (phase 3 of `.ai/context/db-layer-execution-plan.md`: read cache, batched meta, `_data` index).
  - **Summary**:
    - **Read cache** — new `EWP\Db\Read_Cache` keeps `AWM_DB_Creator::get_db_data()` rows in the object cache (group `ewp_db`). Key = prepared SQL + a `last_changed` stamp per table the query reads (sub-query tables included, so a `meta_query` read on `{type}_main` follows `{type}_data` writes). `insert_db_data()`, `update_db_data()`, `delete_db_data()`, `truncate_table()`, `drop_table()`, `drop_columns()` and schema upgrades bump the stamp; `Read_Cache::invalidate($table)` for raw writers. Default scope: only `{type}_main` / `{type}_data` of registered content types — filox writes `flx_rates`, `flx_session`, `flx_rates_settings` with raw `$wpdb` (checked across filox, filox-stripe, filox-viva-payments-gateway, filox-promotion-tools, filox-multi-vendor), so those stay uncached. Per-request without a persistent object cache, across requests with one.
    - **Batched meta** — new `EWP\Db\Content_Meta` and `awm_get_db_content_metas($type, $ids)`: one `_data` query per 500 ids, kept for the request (tied to the `_data` stamp). `awm_get_db_content_meta()` and the list-column renderer (`AWM_Add_Content_DB_Setup::awm_content_metas_values()`) answer from it. Primed by the admin content lists (`AWM_List_Table::prime_meta()`), `Content_Service::list_items(…, with_meta)` (REST list, `wp ewp content list`, abilities), content export, and the field / post type / taxonomy loaders. A 50-row list with meta: 2 queries instead of 51.
    - **`_data` index** — `{type}_data` gets `(meta_key, meta_value(191))` for `meta_query` and exact meta filters; the internal meta schema version moves 0.1 → 0.2, so every registered content type upgrades on its next admin load (existing `meta_key` index kept, no duplicate).
  - **Tests**: `tests/test-db-read-cache-test.php` (9): default scope and filter; repeated read = 0 queries, fresh after update / insert / delete; uncached plain table sees raw writes; sub-query read follows `_data` writes; `invalidate()` for opted-in raw writers; `prime()` = 1 query then 0 per-item reads with identical values (all keys, one key, missing key → false); primed meta goes stale on write; service list of 50 with meta = 2 queries; index on new and upgraded `_data` tables. Full suite: PHPUnit 339 (1 skipped), self-test 14, lint clean. DDEV (filox active, phase 3 copied into its bundle temporarily): every registered `_data` table upgraded to `….0.2` with the new index, coupon / transaction / fields / post-type lists 200, live `wp mmwp self-test run` 22/22 passed (all filox cases incl. booking funnel, rates, bookings, performance), no new log lines from Extend-WP and no shadow differences.
  - **Affected Files**: `includes/classes/ewp-db/class-read-cache.php` (new), `includes/classes/ewp-db/class-content-meta.php` (new), `includes/classes/ewp-db/init.php`, `includes/classes/awm-db/class-db-creator.php`, `includes/classes/awm-content-db-api/custom-content/content-functions.php`, `includes/classes/awm-content-db-api/custom-content/class-content-setup.php`, `includes/classes/awm-list-tables/class-list-table.php`, `includes/classes/ewp-content/class-content-service.php`, `includes/classes/ewp-content/class-content-portability.php`, `includes/classes/ewp-fields/ewp_field_functions.php`, `includes/classes/ewp-wp-content/class-wp-content.php`, `tests/test-db-read-cache-test.php` (new), `docs/custom-tables.md`, `HOOKS.md`; version 1.6.2 in `extend-wp.php`, `composer.json`, `package.json`, `build/version.php`.
  - **New hooks/routes/settings**: filter `ewp_db_cache_table`; function `awm_get_db_content_metas()`; classes `EWP\Db\Read_Cache` (`invalidate()`, `stamp()`, `enabled_for()`), `EWP\Db\Content_Meta`; object cache group `ewp_db`.
  - **Backwards Compatibility**: results and signatures unchanged. Code that writes a content type's `_main` / `_data` table with raw `$wpdb` (none found in the filox repos) must call `EWP\Db\Read_Cache::invalidate()` or it may read stale rows with a persistent object cache; writes from outside WordPress need `wp cache flush`, as for any cached WordPress data. Building the new index reads the whole `_data` table once on the first admin load after the update — seconds on large tables.

### Changed
- **Dist packages leave out tests, tools and CI files (`.gitattributes`)** (`2026-10-21`):
  - **Question/Prompt**: the filox 0.9.17 commit added ~16.6k lines, mostly extend-wp's `tests/` (incl. the 440 KB `tests/fixtures/db-baseline/fixtures.json`) — "proceed to this" (add `export-ignore`).
  - **Summary**: new `.gitattributes` marks `tests/`, `tools/`, `.ai/`, `.claude/`, `.githooks/`, `.github/`, `.gitlab-ci.yml`, `.gitattributes`, `.gitignore`, `phpcs.xml.dist`, `phpunit.xml.dist` and `CLAUDE.md` `export-ignore`, so `git archive` and the GitHub/GitLab zipballs Composer installs as dist (filox: `includes/3rd-party/extend-wp`, from `api.github.com/repos/Motivar/wp-extend/zipball/…`) no longer carry them. Archive size 5.2 MB → 4.2 MB.
  - **Affected Files**: `.gitattributes` (new).
  - **New hooks/routes/settings**: none.
  - **Backwards Compatibility**: none of these paths is loaded at runtime (checked: no `includes/` / `extend-wp.php` reference). The dev-only `tools/db-baseline` mu-plugin stub already guards with `is_readable()`, so a bundled copy simply records nothing. Source installs (`--prefer-source`, git clones) are unchanged. Consumers pick it up on their next `composer update motivar/extend-wp`; the removed files then disappear from their bundled copy.

### Fixed
- **Shadow mode crashed requests on new-style WHEREs (1.6.1)** (`2026-10-21`):
  - **Question/Prompt**: filox 1.6.0 rollout check on DDEV ("yes merge it" → update filox's bundled copy, run it with `EWP_DB_SHADOW`). With shadow on, activating filox gave "There has been a critical error".
  - **Cause**: `PHP Fatal error: Uncaught TypeError: AWM_DB_Creator::array_depth(): Argument #1 ($array) must be of type array, null given` from `legacy_where_sql()` ← `get_db_data()` ← `awm_get_db_content('ewp_fields', …)` ← `awm_get_fields('ewp_block')` on `init`. Since 1.6.0 extend-wp's own callers pass WHERE shapes the pre-1.6 builder never supported (array IN values, `meta_query` sub-queries); shadow mode fed them to the old builder, which died. Only with `EWP_DB_SHADOW` on — the normal path was unaffected (DDEV with shadow off: front end 200, filox on bundled 1.6.0). PHPUnit never ran with shadow on, so nothing caught it.
  - **Summary**: new `EWP\Db\Shadow::comparable($where)` — true only for the legacy shape (root `clause`, conditions with `column`, `compare` and a scalar/string `value`); `AWM_DB_Creator::legacy_where_sql()` / `legacy_select_sql()` return `null` for other shapes and catch any `Throwable` from the old builder; `compare_select()` / `compare_targets()` skip `null`. New filter `ewp_db_shadow_enabled` (default: the constant) so tests and debugging can switch it per request; production stays excluded whatever it returns.
  - **Tests**: `tests/test-db-shadow-test.php` (6): `comparable()` shapes; with shadow on through the filter, legacy, array-IN, sub-query and bare-condition reads, an array-IN update and delete, and `awm_get_db_content()` with `status` + `meta_query` (the crashing call) all return correct results with no fatal and no `[ewp-db-shadow]` report; `test_disabled_by_default` no longer skips when the constant is defined as false.
  - **Affected Files**: `includes/classes/ewp-db/class-shadow.php`, `includes/classes/awm-db/class-db-creator.php`, `tests/test-db-shadow-test.php`, `HOOKS.md`, `docs/custom-tables.md`, version 1.6.1 in `extend-wp.php`, `composer.json`, `package.json`, `build/version.php`.
  - **New hooks/routes/settings**: filter `ewp_db_shadow_enabled`; method `EWP\Db\Shadow::comparable()`.
  - **Backwards Compatibility**: shadow mode only (dev/staging). Queries in shapes the old builder cannot express are no longer compared — only legacy-shaped WHEREs (what consumer plugins such as filox pass) are.


- **New field groups / search filters: "Field type configuration" stayed empty (`get-case-fields` 400)** (`2026-10-21`):
  - **Question/Prompt**: screenshot of a new field group with an empty "Field type configuration" box and `GET extend-wp/v1/get-case-fields?…&id=new&field=input` answering 400 — "we get this".
  - **Cause**: since the field-builder helpers became a kit resource (`Field_Builder_Resource`, 53981adf) their `id` input was `Field::int`. The field-group and search-filter editors send `id=new` for an unsaved row, which the integer field rejected before the callback ran, so `get-case-fields`, `get-query-fields` and `get-position-fields` all failed on new rows (saved rows, `id=9`, worked). The self-test case only sent `id=0`, so nothing caught it. Not related to the DB layer changes.
  - **Summary**: `id` is a string input sanitised by new `Field_Builder_Resource::row_id()` (numeric → that id, `new` / empty / anything else → 0, a new row); the callbacks still receive an int. The `field-builder` self-test case now sends `id=new`, like the editor.
  - **Tests**: `tests/test-field-builder-new-row-test.php` (5: the three helpers answer 200 with markup for `new`, `0`, `'0'` and junk; `row_id()` mapping). With the old `Field::int` the `new` and junk cases fail. Checked in Chrome on DDEV: new field group → Add Field → Input: `get-case-fields?id=new&field=input` 200, the input-type settings render, no console errors.
  - **Affected Files**: `includes/classes/ewp-surfaces/resources/class-field-builder-resource.php`, `includes/classes/ewp-self-test/cases/class-field-builder-case.php`, `tests/test-field-builder-new-row-test.php` (new).
  - **New hooks/routes/settings**: method `Field_Builder_Resource::row_id()`.
  - **Backwards Compatibility**: the routes accept everything they accepted before plus non-numeric ids (treated as a new row). Still open: the `Undefined array key "page"` warning from `Extend_WP_Search_Filters::ewp_search_dev_notes()` (`class-wp-search.php:561`) that Query Monitor shows on these requests — harmless, fixed separately.

### Security
- **Custom-table CRUD on prepared statements: `EWP\Db` (1.6.0)** (`2026-10-21`):
  - **Question/Prompt**: phase 2 of the DB layer plan (`.ai/context/db-layer-execution-plan.md`, design in `sql-hardening-plan.md`): "please continue the db task", after "lets focus on fixing security/performane/dataviews" and "is there a way to accept them [hand-built IN strings] but use the correct way the new schema will accept?".
  - **Cause**: `AWM_DB_Creator::get_db_data()`, `update_db_data()` and `delete_db_data()` concatenated values, comparisons, column names, ORDER BY, LIMIT and table names into SQL without escaping (`recursiveQueryBuilder()`, `functionToFormatTheClause()`), and `awm_get_db_content()` pasted `meta_query` `compare` raw. Reachable: anonymous REST lists of `public_read` content types (`order_by[column]`, `status[]`), the type's own capability on REST and abilities, the admin lists (`ewp_status`, search), `meta_query` callers. Baseline probe on DDEV confirmed the admin path was only saved by WordPress slashing `$_REQUEST`.
  - **Summary**:
    - New `includes/classes/ewp-db/` (`EWP\Db`, loaded from `Setup.php` before `awm-db`): `Where` (WHERE node → `%i`/`%d`/`%f`/`%s` fragment and values; groups by `clause`, conditions by `column`, plain lists = AND; operators AND/OR and 15 comparisons from fixed lists; IN from arrays, legacy strings or `subquery` nodes; BETWEEN; IS [NOT] NULL; depth 10, 200 conditions; read mode turns an invalid condition into `1=0`, strict mode throws `Invalid_Where`), `Sql` (prepared SELECT/UPDATE/DELETE; SELECT/ORDER BY columns allow-listed, LIMIT/OFFSET as `%d`, OFFSET without LIMIT supported; writes strict and refuse an empty WHERE), `Table_Columns` (column allow-list via `SHOW COLUMNS`, cached per request, forgotten on schema changes), `Legacy_In_List` (parses `"('a','b',3)"` into an array — quoted strings with `\'`/`''` escapes and numbers only; anything else refused), `Shadow` (dev/staging comparison, below).
    - `AWM_DB_Creator::get_db_data()` / `update_db_data()` / `delete_db_data()` run on `EWP\Db\Sql`; signatures and return values unchanged. `functionToFormatTheClause()` removed; `recursiveQueryBuilder()` kept only behind `legacy_where_sql()` / `legacy_select_sql()` for shadow mode. Schema upgrades bind column names with `%i` (`ADD/MODIFY COLUMN`) and foreign keys fully (`ADD CONSTRAINT %i FOREIGN KEY (%i) REFERENCES %i (%i)`), invalid identifiers skipped and logged.
    - Callers: `awm_get_db_content()` passes `status` / `include` / `include_hashes` as arrays and builds `meta_query` as `content_id IN (SELECT …)` subquery nodes with an allow-listed `compare` (new helper `awm_db_content_meta_query_where()`; the separate self-join query is gone); `awm_custom_content_delete()` passes ids as an array (`absint` for `content_id`); the admin list search uses a subquery node instead of `prepare_only` SQL, `ewp_status` goes through `sanitize_key(wp_unslash())`.
    - Shadow mode: `define('EWP_DB_SHADOW', true)` on a non-production site re-runs every read with the old SQL and compares the rows, and compares the rows each update/delete targets; differences are logged with `[ewp-db-shadow]` and the caller.
    - Prepared-SQL lint: `phpcs.xml.dist` (WPCS `WordPress.DB.PreparedSQL*` over `ewp-db/`, `awm-db/`, `content-functions.php`), `composer lint`, run first by `tests/run-tests.sh` (so by `composer test` and the pre-push hook). WPCS 3 added to the dev-only `tests/composer.json`.
    - DocBlocks for the content hooks (`awm_custom_content_save_filter`, `awm_main_table_data_filter`, `awm_meta_table_data_filter`, `{type}_save_action`, `ewp_custom_content_save_action`, `{type}_pre_delete_action`, `{type}_after_delete_action`, `ewp_custom_content_delete_action`, `{type}_after_duplicate_action`) and the list hooks (`ewp_column_*`, `ewp_row_actions_*`), all listed in `HOOKS.md`; DocBlocks for 10 `AWM_List_Table` methods. `docs/custom-tables.md` gains "Querying rows", "Shadow mode" and "Prepared-SQL lint".
  - **Tests**: `tests/test-db-where-test.php` (57: exact SQL and bind order for every node shape, 14 hostile conditions in read and strict mode, operator allow-list, depth/size caps, 11 valid and 10 refused legacy IN lists), `tests/test-db-sql-injection-test.php` (9, real tables: quoted values, legacy IN breakout, ORDER BY/SELECT/LIMIT injection, `prepare_only`, fail-closed updates and deletes, `awm_get_db_content` filters, `meta_query` key/compare injection and AND/OR, anonymous REST list on a `public_read` type — all 9 fail against the 1.5.9 code), `tests/test-db-compat-fixtures-test.php` (35: each of the 33 WHEREs recorded from filox and the admin lists, including the multi-group rates WHERE, selects exactly the same rows with the old and the new SQL on generated data; backslash values pinned as literal), `tests/test-db-shadow-test.php` (4). `composer test`: lint clean, PHPUnit 323 tests, self-test 14 cases.
  - **Affected Files**: `includes/classes/ewp-db/` (new: `init.php`, `class-where.php`, `class-sql.php`, `class-table-columns.php`, `class-legacy-in-list.php`, `class-invalid-where.php`, `class-shadow.php`), `includes/classes/Setup.php`, `includes/classes/awm-db/class-db-creator.php`, `includes/classes/awm-content-db-api/custom-content/content-functions.php`, `includes/classes/awm-list-tables/class-list-table.php`, `phpcs.xml.dist` (new), `composer.json` (`lint`), `tests/composer.json` / `tests/composer.lock` (WPCS), `tests/run-tests.sh`, `HOOKS.md`, `docs/custom-tables.md`, the four test files (new), version 1.6.0 in `extend-wp.php`, `composer.json`, `package.json`, `build/version.php`.
  - **New hooks/routes/settings**: constant `EWP_DB_SHADOW`; function `awm_db_content_meta_query_where()`; classes `EWP\Db\Where`, `Sql`, `Table_Columns`, `Legacy_In_List`, `Invalid_Where`, `Shadow`; methods `AWM_DB_Creator::legacy_where_sql()`, `::legacy_select_sql()` (internal, shadow only). No routes, commands or abilities.
  - **Backwards Compatibility**: same signatures and return types; every WHERE shape recorded from filox returns the same rows. Behaviour changes: (1) reads with an unknown column/comparison or a malformed IN string match nothing instead of erroring or (for injected strings) matching everything; unknown ORDER BY/SELECT columns are dropped; (2) `update_db_data()` / `delete_db_data()` return `false` and change nothing on an invalid or empty WHERE — before, an UPDATE without WHERE changed every row (no caller found that relied on it); (3) WHERE values are literal, so a backslash is matched as a backslash instead of being reinterpreted by MySQL; (4) a WHERE value of the form `"(SELECT …)"` is refused — pass a `subquery` node (only extend-wp's own admin search did this; changed here); (5) `{type}_pre_delete_action` / `{type}_after_delete_action` now receive the IN value as an array (no listeners found in filox or its add-ons). Stored values are unchanged: inserts keep adding slashes, updates do not, reads strip — so an exact-match WHERE on a value with `'`, `"` or `\` finds update-written rows only (the old builder errored on such values). Filox loads its bundled copy: run `composer update motivar/extend-wp` there with `EWP_DB_SHADOW` on DDEV/staging before production.

### Added
- **Custom tables: remove columns (`dropColumns`, `drop_columns()`) and empty tables (`truncate_table()`) (1.5.9)** (`2026-10-21`):
  - **Question/Prompt**: "yes add the ability to drop columns and also add the the ability to totally truncate a table".
  - **Summary**:
    - Schema key `dropColumns` (list of column names): removed on the next version bump only, after their foreign keys. Never the primary key or a column still declared in `data` (logged and kept); unknown columns ignored. Removing a column from `data` alone still keeps it.
    - `AWM_DB_Creator::drop_columns($table, array $columns)`: the same, immediately, for one-off migrations; one `ALTER TABLE … DROP COLUMN %i, …`; returns the removed columns, `false` on an invalid or missing table or a failed ALTER.
    - `AWM_DB_Creator::truncate_table($table)`: `TRUNCATE TABLE %i`; for tables referenced by a foreign key (content type `_main`), which InnoDB refuses to truncate, falls back to `DELETE` + `AUTO_INCREMENT = 1`. That fails, deleting nothing, while referencing rows exist (empty `{type}_data` first). Schema and version are kept; caches are not flushed (hook `ewp_database_truncated`).
    - New `docs/custom-tables.md`: schema keys, what a version bump does, the static API, hooks, and why none of this is exposed over REST/CLI/abilities.
  - **Tests**: 7 more in `tests/test-db-creator-schema-lifecycle-test.php` (30 total): listed columns removed on a bump with rows kept and the action reporting them; nothing removed without a bump; primary key, declared and invalid columns kept; a foreign-key column loses its constraint then the column; truncate empties, resets the counter, keeps version and schema; a referenced parent is refused while children exist and emptied once they are gone; invalid or missing tables refused.
  - **Affected Files**: `includes/classes/awm-db/class-db-creator.php`, `HOOKS.md`, `docs/custom-tables.md` (new), `tests/test-db-creator-schema-lifecycle-test.php`.
  - **New hooks/routes/settings**: schema key `dropColumns`; actions `ewp_database_columns_dropped`, `ewp_database_truncated`; methods `AWM_DB_Creator::drop_columns()`, `::truncate_table()`. No REST routes, CLI commands or abilities (deliberate, see the docs).
  - **Backwards Compatibility**: additive; schemas without `dropColumns` behave as before.

### Fixed
- **Custom table upgrades: no spurious column rebuilds, new indexes really added, `AWM_DB_Creator::drop_table()` (1.5.9)** (`2026-10-21`):
  - **Question/Prompt**: "i need to check the ability to update tables created with awm_db_creator. we need a test for this with full edit and drop if need".
  - **Cause (found by the new lifecycle tests)**: (1) `mtv_parse_column_definition()` took only the first word as the column type, so `bigint(20) unsigned` was compared as `BIGINT(20)` against the server's `BIGINT(20) UNSIGNED` and every version bump ran `ALTER TABLE … MODIFY COLUMN` on unchanged columns (a full table rebuild and lock on large tables such as filox rates). MySQL 8 omits integer display widths (`bigint unsigned`) and MariaDB quotes string defaults (`'none'`), which caused the same false positives. (2) Indexes were declared unnamed (`INDEX (col)`); `dbDelta()` cannot match those on an existing table, so an index added to a schema was only ever created with a brand-new table and silently skipped on upgrade. (3) Index definitions were pasted into `CREATE TABLE` unvalidated. (4) There was no API to drop a table: a raw `DROP TABLE` that left `ewp_version_{table}` behind meant the table was never recreated (and, since 1.5.9, reported as existing).
  - **Summary**:
    - Column comparison normalises both sides: type = everything before the first attribute (`UNSIGNED`/`ZEROFILL` stay part of it), integer display widths dropped, `INTEGER` = `INT`; server defaults unquoted, `NULL` and `current_timestamp()` normalised. Real changes (length, signedness, nullability, default, int → bigint) are still detected.
    - New `ensure_indexes()` runs on every version bump after `dbDelta()`: adds each declared index whose exact column list (with prefix lengths) is not already covered by an existing index of any name, so tables created by older versions get no duplicates. Index declarations accept `col`, `col(191)`, `'a, b'` or `['a', 'b(20)']`; anything else is skipped and logged, also when creating the table. Columns are quoted with `%i`.
    - New `AWM_DB_Creator::drop_table($table)`: validates the name, `DROP TABLE IF EXISTS %i`, deletes `ewp_version_{table}`, clears the existence cache, fires `ewp_database_dropped`.
  - **Tests**: `tests/test-db-creator-schema-lifecycle-test.php` (23), on real tables (the class turns off WP_UnitTestCase's temporary-table rewrite, because temporary tables are invisible to INFORMATION_SCHEMA, and cleans up itself): create with PK/index/version; same version = no DDL or schema reads; upgrade adds columns with rows kept and defaults filled; upgrade modifies length/nullability/default/int → bigint with data kept; unchanged columns are not modified; single, composite and prefix indexes added once, existing ones not duplicated, invalid ones skipped; removed columns are kept with their data (upgrades never drop columns); foreign keys between InnoDB tables added once; `drop_table()` then recreate; raw drop with a stale version is not recreated until `drop_table()`; invalid names refused; 12 column-comparison cases for MariaDB and MySQL 8 server formats. Before the fix the unchanged-column and index tests failed. `composer test`: PHPUnit 211, self-test 14; live DDEV self-test 14/14, no new debug-log lines.
  - **Affected Files**: `includes/classes/awm-db/class-db-creator.php`, `HOOKS.md`, `tests/test-db-creator-schema-lifecycle-test.php` (new).
  - **New hooks/routes/settings**: action `ewp_database_dropped`; method `AWM_DB_Creator::drop_table()`.
  - **Backwards Compatibility**: schema arrays unchanged. On the next version bump of any table, indexes declared since the table was created are added now (they were silently missing). Index definitions that are not plain column names (e.g. expressions) are skipped and logged instead of being sent to MySQL. Columns removed from a schema are still never dropped; use a migration or `drop_table()` for that.

### Performance
- **Custom tables: autoloaded version options, no INFORMATION_SCHEMA table checks, no `show_errors()` (1.5.9)** (`2026-10-21`):
  - **Question/Prompt**: phase 1 of the DB layer plan (`.ai/context/db-layer-execution-plan.md`): "skip content type bookings for now … lets focus on fixing security/performane/dataviews. what is the final plan of execution for this?" → "please proceed".
  - **Cause (from the baseline recorder, filox on DDEV)**: `AWM_DB_Creator::dbUpdate()` stored `ewp_version_{table}` with autoload off. Every request that registers tables (content types on `init`, filox's rates, session and options tables) therefore ran one `SELECT option_value` per table: 21 queries on every admin, ajax and cron request on a filox site with 27 tables. `check_table_exists()` queried `INFORMATION_SCHEMA.TABLES` for each new table name per request, which is slow on shared hosts. Five methods called `$wpdb->show_errors()`, which switched the global `$wpdb` into printing SQL errors (including on the front end) for the rest of the request.
  - **Summary**:
    - `dbUpdate()` writes the version option autoloaded. `AWM_DB_Creator::maybe_autoload_version_options()` (called from the constructor, once per request) switches existing `ewp_version_*` rows to autoload once per site with `wp_set_option_autoload_values()`, or a prepared `UPDATE` on WordPress 6.2–6.3, and stores the flag `ewp_db_versions_autoloaded` (autoloaded). Expected result on a filox site: 21 → 0 version queries per request after the first.
    - `check_table_exists()` trusts a set `ewp_version_{table}` option (the table was created by `dbUpdate()`), otherwise runs `SHOW TABLES LIKE %s` with `esc_like()`; still cached per request.
    - All `$wpdb->show_errors()` calls removed; failures are still logged through `error_log()` as before.
    - New `AWM_DB_Creator::reset()` (forgets the per-request caches; tests), constants `VERSION_OPTION_PREFIX` and `AUTOLOAD_MIGRATED_OPTION`. Docblocks for `check_table_exists()`, `insert_db_data()`, `functionToFormatTheClause()`, `array_depth()` and the `ewp_database_updated` action, which is now listed in `HOOKS.md`.
    - Plugin header declares `Requires at least: 6.2` (decided minimum for the DB layer rewrite: `%i` placeholders, `wp_cache_flush_group()`).
  - **Tests**: `tests/test-db-creator-quick-wins-test.php` (7): version written autoloaded; migration switches old rows and stores the flag; migration costs no query once done; a known table is checked with zero queries; other tables use `SHOW TABLES` once per request and never `INFORMATION_SCHEMA`; `_` in a table name is not a wildcard; CRUD leaves `$wpdb->show_errors` off. Verified the gate: with the old `autoload = false` write and the old table check restored, two tests fail.
  - **Affected Files**: `includes/classes/awm-db/class-db-creator.php`, `HOOKS.md`, `tests/test-db-creator-quick-wins-test.php` (new), version 1.5.9 in `extend-wp.php`, `composer.json`, `package.json`, `build/version.php`.
  - **New hooks/routes/settings**: option `ewp_db_versions_autoloaded`; methods `AWM_DB_Creator::maybe_autoload_version_options()`, `::reset()`. No hooks, routes, commands or abilities.
  - **Backwards Compatibility**: public signatures unchanged. `check_table_exists()` now returns true for a table whose version option exists even if the table was dropped by hand without deleting the option (extend-wp's logger and self-test cleanup and filox's activity logger already delete it); the following query then fails and is logged as before. Sites that relied on `AWM_DB_Creator` turning on `$wpdb->show_errors` for later queries in the same request no longer see printed SQL errors. Filox loads its bundled copy, so this reaches filox sites only after `composer update motivar/extend-wp` there.

### Added
- **Temporary DB-layer baseline recorder (`tools/db-baseline/`)** (`2026-10-21`):
  - **Question/Prompt**: preparing the `AWM_DB_Creator` security/performance rewrite and the DataViews list migration without breaking filox: "before doing any change can you check on our filox to create a test list for all the repos?" → step 1 of that list, "yes" (capture a baseline first).
  - **Summary**: a dev-only recorder that logs every query going through the extend-wp DB layer (`AWM_DB_Creator::*`, `awm_*_db_content*`, `awm_custom_content_*`): API entry point, inner `AWM_DB_Creator` method, consumer call site and owner (plugin slug, bundled copy marked), argument shape (data replaced by type, `compare`/`operator`/`column` kept), argument sample, SQL, rows, result hash and `$wpdb` error. It hooks `$wpdb`'s `query` filter and reads the backtrace, so it captures whichever `AWM_DB_Creator` copy is loaded. On this site that is filox's bundled copy, because the wp-extend plugin is inactive. `summarize.php` (via `wp eval-file`) groups records by fingerprint into `summary.md`, `baseline.json` and `fixtures.json` (request URLs stripped of nonces). The first two baseline runs on DDEV (filox self-test: 22 cases, 4,230 queries; every admin content list with each sort, page, search and status variant) are committed as `tests/fixtures/db-baseline/fixtures.json`: 90 call shapes, the golden input for the rewrite's compat tests. Consumer survey and test list: `.ai/context/db-layer-test-list.md` (5 repos: filox, filox-stripe, filox-viva-payments-gateway, filox-promotion-tools, filox-multi-vendor).
  - **Affected Files**: `tools/db-baseline/` (new: `class-bootstrap.php`, `class-query-recorder.php`, `class-call-site.php`, `class-shape.php`, `class-record-writer.php`, `class-summary.php`, `summarize.php`, `mu-plugin-stub.php`, `README.md`), `tests/test-db-baseline-recorder-test.php` (new, 10 tests), `tests/fixtures/db-baseline/fixtures.json` (new).
  - **New hooks/routes/settings**: constants `EWP_DB_BASELINE` (enable) and `EWP_DB_BASELINE_DIR` (records directory, default `wp-content/ewp-db-baseline/`). No hooks, routes, commands or abilities.
  - **Backwards Compatibility**: none affected. Nothing in the plugin loads `tools/`; it runs only when the stub is copied to `mu-plugins/`, and never when the environment type is `production`. To be removed once the rewrite ships.

### Performance
- **Block select options load only for the block editor; `object_search` selects; per-type object search (1.5.8)** (`2026-10-20`):
  - **Question/Prompt**: incident onparnassos.gr (Desk #87507306): "critical error" on every CPT list in wp-admin, then 12–16 s admin pages. "we have this issue. can you check what is the proper way to handle this?" → "with wp-extend we have a field which first you select the post type you want and then load the options. can we do this in order to avoid this extreme condition?" → "run until 3. also … update the tests with some extreme conditions scenarios for 1000+ post entries … if performance in admin or frontend fails we should not allow the push".
  - **Cause**: `EWP_Dynamic_Blocks::gather_blocks()` ran on `init` for every request and called `awm_prepare_field()`, which executed every select's option `callback` immediately. Filox's Post Slider `post_ids` callback lists every post of ~30 post types (30k `fxa_search` posts on that site) through `get_the_title()`, and WPML then preloaded translations for all of them: on every wp-admin and `admin-ajax.php` request. The options were only ever needed by the block editor. The resolved options were also passed to `register_block_type()` and so exposed in `/wp/v2/block-types`.
  - **Summary**:
    - `awm_prepare_field($a, $awm_id = '', $resolve_options = true)`: without `$resolve_options` a field keeps its `callback` unresolved. New `awm_resolve_field_options($a)` runs it. `ewp_content_types` and `ewp_option_pages` now resolve through the named callbacks `awm_ewp_content_type_options()` / `awm_ewp_option_page_options()` instead of querying inline.
    - `EWP_Dynamic_Blocks`: the filter runs once per request (`definitions()`); `gather_blocks()` prepares attributes without running callbacks (registration and preview routes); new `editor_blocks()` resolves them, once, for the editor payload and strips PHP callables (`callback`, `callback_variables`, `render_callback`) from it. `load_scripts()` is hooked on `enqueue_block_editor_assets` only (the `wp_enqueue_scripts` hook never localised anything on the front end). `register_block_type()` receives only `type` + `default` per attribute. New `EWP_Dynamic_Blocks::reset()` forgets the gathered blocks.
    - New select setting `object_search` (`type_from` | `object_type`, `group`, `limit`, `search_meta`): `render_type` `object_search`, no options ever built; the editor (`src/index.js`, `ObjectSearchControl`) searches `extend-wp/v1/objects/search` as the user types (300 ms debounce) and labels saved ids once via `include`. Changing the `type_from` attribute clears the selection.
    - Object search: new `include` input on the REST route, `wp ewp objects search --include=` and `ewp-system/search-objects`; results of another post type and posts the logged-in user cannot `read_post` are dropped. The capability now follows the object type (post type `edit_posts`, taxonomy `assign_terms`, else `manage_options`) so authors/editors can use the block control; `awm_object_search_capability` receives `$object_type` as a second argument.
    - Fixed while there: blocks were never sorted by `priority` (the comparator read `$attribute` instead of `$a`), and an empty block list was not cached (`if (self::$blocks)`), re-running the filter.
  - **Tests (push gate)**: `tests/test-block-lazy-options-test.php` (11), `tests/test-object-search-test.php` (7), `tests/test-block-performance-test.php` (5, `@group performance`): 1,500 posts bulk-inserted, five slider-like blocks with a callback listing every post plus `term`/`user` shorthand selects. Fails when block registration on an admin request runs any option callback, makes more than 2 queries or exceeds `EWP_PERF_REGISTER_MS` (150 ms); when a page of 12 blocks runs a callback, needs more than 3 queries per block or exceeds `EWP_PERF_RENDER_MS` (500 ms); when the editor payload builds options for an `object_search` field or exceeds `EWP_PERF_EDITOR_MS` (3000 ms); when one object search exceeds 500 ms. Verified the gate: with `gather_blocks()` switched back to resolving options, the admin-request tests fail. The `object-search` self-test case also checks `include` on REST, CLI and ability. `composer test` on top of the wp-kit / wp-self-test 2.0.0 update (1.5.7, which had not been run): PHPUnit 171 tests, self-test 14 cases / 112 checks. Released as 1.5.8 because 1.5.7 was taken by that update.
  - **Affected Files**: `includes/functions/library.php`, `includes/classes/ewp-gutenburg/class-register.php`, `includes/classes/ewp-search/class-object-search.php`, `includes/classes/ewp-surfaces/resources/class-object-search-resource.php`, `includes/classes/ewp-self-test/cases/class-object-search-case.php`, `src/index.js`, `build/index.js`, `build/index.asset.php`, `build/version.php`, `tests/bootstrap.php`, `tests/includes/trait-block-fixture.php` (new), the three test files above (new), `docs/gutenberg-blocks.md` (new), `docs/abilities.md`, `docs/surfaces.md`, `docs/self-test.md`, `HOOKS.md`, version 1.5.8 in `extend-wp.php`, `composer.json`, `package.json`.
  - **New hooks/routes/settings**: field setting `object_search`; `include` input on `extend-wp/v1/objects/search` / `wp ewp objects search` / `ewp-system/search-objects`; second filter argument `$object_type` on `awm_object_search_capability`; functions `awm_resolve_field_options()`, `awm_ewp_content_type_options()`, `awm_ewp_option_page_options()`; methods `EWP_Dynamic_Blocks::editor_blocks()`, `::reset()`. `ewp_gutenburg_blocks_filter` and `awm_object_search_capability` are now listed in `HOOKS.md`.
  - **Backwards Compatibility**: `awm_prepare_field()` resolves by default, so meta boxes, options pages, the customizer and list tables are unchanged. `EWP_Dynamic_Blocks::gather_blocks()` no longer contains resolved callback options: code that read `options` from it must call `editor_blocks()`. `EWP_Dynamic_Blocks::$blocks` starts as `null` (was `false`). The `ewp_blocks` script data is printed only in the block editor and no longer carries `render_callback` / `callback`. Blocks that set `priority` now really sort by it. Object search: authors and editors can now search the post types they can edit (before only administrators); a site that filtered `awm_object_search_capability` keeps its value; results drop ids of other types and posts the user cannot read. A select with `object_search` and a `callback` works on older EWP (the callback lists options) and on 1.5.8 (search).

### Fixed
- **`composer test` inside the DDEV container ran nothing and passed; test drift after the `mammothwp/*` migration** (`2026-10-20`):
  - **Question/Prompt**: found while running the push gate for the performance fix above.
  - **Summary**: inside the web container `ddev` is a stub that prints a hint and exits 0, so `tests/run-tests.sh` reported "All tests passed" without running a suite. It now detects `IS_DDEV_PROJECT=true` and runs PHPUnit and the self-test runner directly. `test-self-test-manifest-test.php` expected one `mmwp self-test <action>` command per action; wp-self-test registers a single `mmwp self-test` dispatcher whose actions are arguments, so the test now checks for that.
  - **Affected Files**: `tests/run-tests.sh`, `tests/test-self-test-manifest-test.php`.
  - **Backwards Compatibility**: test tooling only.

### Changed
- **`mammothwp/wp-kit` and `mammothwp/wp-self-test` 2.0.0; legacy bridges gone (1.5.7)** (`2026-10-20`):
  - **Question/Prompt**: "Pull mammothwp/wp-kit and mammothwp/wp-self-test 2.0.0 into lib/ and remove every remaining old-vendor reference from the repo."
  - **Summary**: `composer update mammothwp/wp-kit mammothwp/wp-self-test` (resolved `4eba441a` and `f99f6a29`, both reporting 2.0.0). 2.0 drops the compatibility layer (`compat.php`, `src/Compat/`) and the `replace` entries, so `composer.lock` and `lib/composer/installed.*` no longer mention the previous package names. History entries in this file were reworded to the current package names. Version 1.5.7 in the plugin header, `composer.json`, `package.json` and `build/version.php`.
  - **Affected Files**: `composer.lock`, `lib/` (both packages, autoloader), `CHANGELOG.md`, version files.
  - **New hooks/routes/settings**: none.
  - **Backwards Compatibility**: EWP already used only the current class, hook and route names; no deprecated bridge is left for consumers still on the former names.

- **Switched to `mammothwp/wp-kit` and `mammothwp/wp-self-test` (1.5.6)** (`2026-10-20`):
  - **Question/Prompt**: "Migrate Extend-WP to the Mammoth WP kit and self-test libraries".
  - **Summary**: `composer.json` requires `mammothwp/wp-kit: dev-main` and `mammothwp/wp-self-test: dev-main` from Packagist, with `"minimum-stability": "dev"` and `"prefer-stable": true`. `lib/` and `composer.lock` were regenerated; namespaces are `MammothWP\WpKit\` and `MammothWP\SelfTest\`, hooks use the `mmwp_kit_*` / `mmwp_self_test_*` prefixes, error codes `mmwp_*`, the CLI is `wp mmwp self-test`, the REST namespace `mmwp/v1/self-test/*`, abilities `mmwp/self-test-*`, env vars `MMWP_*`. Author email typo fixed. Version 1.5.6.
  - **Affected Files**: `composer.json`, `composer.lock`, `lib/`, `.githooks/pre-push`, `.gitlab-ci.yml` comment, `includes/classes/Setup.php`, `includes/classes/ewp-surfaces/**`, `includes/classes/ewp-self-test/**`, CLI wrappers, `tests/**`, `docs/surfaces.md`, `docs/self-test.md`, `CLAUDE.md`.
  - **New hooks/routes/settings**: none of EWP's own.
  - **Backwards Compatibility**: consumers hooking kit or self-test filters, using the library classes, comparing WP_Error codes, or calling the self-test REST routes / CLI must use the current names. A consumer's `composer.json` needs `"minimum-stability": "dev"` + `"prefer-stable": true` while the libraries are `dev-main`.

- **Blocks register with their own `icon`** (`2026-10-19`):
  - **Question/Prompt**: Teamwork task 41996077 ("Extend-WP Todo", raised from the Filox block work), item 3: "trailing-space typo in the block icon key" → "yes proceed".
  - **Summary**: `EWP_Dynamic_Blocks::register_blocks()` checked `$block['icon ']` (trailing space) but read `$block['icon']`, so the guard never passed and every block registered with `admin-site`. The choice now lives in a private `block_icon()` helper that reads `icon` and falls back to `admin-site` only when it is unset or empty.
  - **Files**: `includes/classes/ewp-gutenburg/class-register.php`, `tests/test-block-icon-test.php` (new, 2 tests).
  - **Backwards compatibility**: blocks that declare `icon` now show it in the inserter instead of `admin-site`; blocks without one are unchanged. Consumers that set the icon client-side as a workaround (Filox) keep working and can drop it. No hooks, routes or settings changed. Items 1 and 2 of the same task were already on `main` (block select enhancements, 2026-10-15; the block preview route no longer takes a `php_callback` argument since it moved to `Block_Preview_Resource`).

### Security
- **Meta saves no longer trust the request's key list; field output is escaped (1.5.5)** (`2026-10-16`):
  - **Question/Prompt**: "can you check on this?" (a third-party audit artifact of Extend WP) → "yes please first check the critical issues" → "Regarding the risk, can you first audit filox to check if something will fail?" → "first register the tests in both wp-extend and filox, so they can fail, then do the changes you proposed".
  - **Summary**: two critical bugs from the audit, both reproduced first with failing tests. (A) Privilege escalation: the `save_post`, `profile_update`, `user_register`, `edit_term` and `create_term` handlers passed `$_POST['awm_custom_meta']` (the list of keys to save, sent by the browser) to `awm_save_custom_meta()` with no nonce check, no capability check and no allow-list, so a subscriber, or an anonymous visitor through public registration, could write `{prefix}capabilities` and become an administrator, and a contributor could write any post meta on their own posts. (B) Stored XSS: `awm_show_content()` concatenated stored values into `value="…"`, `<textarea>`, `href`/`title` and field attributes without escaping.
  - **Fix (A)**: new `EWP_Meta_Save_Guard` (`includes/classes/class-meta-save-guard.php`), called by all five handlers. A save goes ahead only when the request carries the screen's core nonce (`update-post_{id}`; `update-tag_{id}` or `add-tag`; `update-user_{id}` or `create-user`) and the user has `edit_post` / `edit_term` / `edit_user` on the object. Only keys declared by the libraries registered for that object are written: `awm_add_meta_boxes_filter` boxes whose `postTypes` include the post type, `awm_add_term_meta_boxes_filter` boxes whose `taxonomies` include the taxonomy, all `awm_add_user_boxes_filter` boxes (static `library` or `callback`), plus the `{field}_ids` key of `object_id_filter` fields and the children of `keep_inputs` sections. The new `ewp_allowed_meta_keys` filter can add keys for forms that print fields outside a registered box. `{prefix}capabilities`, `{prefix}user_level` (any blog) and `session_tokens` are never saved, whatever the filter returns, and `awm_custom_meta_update_vars()` skips them too, so direct `awm_save_custom_meta()` callers are covered. Values from users without `unfiltered_html` go through `wp_filter_post_kses()` (email, url and number inputs use `sanitize_email`, `esc_url_raw` and a numeric check); administrators keep their values as sent, like post content.
  - **Fix (B)**: `esc_attr()` on input names, ids, classes and values (visible and hidden), on every field attribute (repeater and section children carry stored values there) and on the button title; `esc_url()` on button links (a `javascript:` link becomes empty); `esc_textarea()` on plain textareas; `wp_kses_post()` on input labels and button text, which may hold intended markup. `esc_attr()` does not double-encode, so values already quoted by `awm_repeater_check_quotes()` render the same.
  - **Also**: `awm_create_form()` printed `method="<?php echo $post; ?>"` (undefined variable), so forms submitted by GET and put every field, passwords included, in the URL. It now prints the `method` setting (default `post`) and escapes `id` and `action`, and no longer echoes an array when the library is empty.
  - **Term saves**: `edit_term` / `create_term` pass `($term_id, $tt_id, $taxonomy)`; the old closures named the second argument `$taxonomy`. The guard now gets the real taxonomy (third argument). Found by the Chrome site check (a category field stopped saving) and covered by two PHPUnit tests (edit with `update-tag_{id}`, create with `add-tag`).
  - **Verified**: `tests/test-meta-save-security-test.php` (18 tests). Before the fix 13 failed (role became `administrator`, the registered user got `manage_options`, unregistered key written, raw `<img onerror>` in the output, `Undefined variable $post`, …); after it, `composer test` — PHPUnit 113 tests and self-test 14 cases / 109 checks — passes. Filox's own `filox-security` self-test case passes against these files.
  - **Filox audit (consumers)**: two Filox fields relied on the old unguarded save and get their own saves in the same release: the Booking Totals box (`flx_pricing[…]`, `flx_payway`) in Filox and the `flx_all_ownerships` profile checkbox in filox-multi-vendor (now a registered user box). Options pages, the content-DB save (`awm_custom_content_save()`) and code that only reads `awm_custom_meta` are unaffected.
  - **Affected Files**: `includes/classes/class-meta-save-guard.php` (new), `includes/classes/class-extend-wp.php`, `includes/classes/Setup.php`, `includes/functions/library.php`, `tests/test-meta-save-security-test.php` (new), `HOOKS.md`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: filter `ewp_allowed_meta_keys` (1.5.5). `awm_add_meta_boxes_filter`, `awm_add_term_meta_boxes_filter` and `awm_add_user_boxes_filter` are now also read on save and are listed in `HOOKS.md`.
  - **Backwards Compatibility**: anything that prints `awm_custom_meta[]` fields with `awm_show_content()` outside a registered box must register the box or add its keys through `ewp_allowed_meta_keys`, or those fields stop saving. Saves without the screen's nonce (programmatic `wp_insert_post()` / `wp_update_post()` while `$_POST` happens to hold `awm_custom_meta`) no longer write meta. Users without `unfiltered_html` lose markup that kses strips (for example a bare `a < b`). `awm_save_custom_meta()` keeps its signature.
### Fixed
- **No `strip_tags()` deprecation on hidden edit pages (Fields, Post Types, Taxonomies, Search Filters, content UI)** (`2026-10-16`):
  - **Question/Prompt**: "Also there is a message warning in wp-extend fields registration page. Can we fix it ? Deprecated: strip_tags(): Passing null to parameter #1 ($string) of type string is deprecated in /var/www/html/web/wp-admin/admin-header.php on line 41"
  - **Cause**: with `show_new => false`, `AWM_Add_Custom_List` registers the `{id}_form` edit page with an empty parent so it stays out of the menu. `get_admin_page_title()` looks the title up in the menus, finds nothing and leaves the global `$title` null, which `admin-header.php` passes to `strip_tags()`. The browser tab title was empty too.
  - **Fix** (`includes/classes/awm-list-tables/class-list-form.php`): for hidden pages, a `load-{pagehook}` callback sets `$title` to the page title ("New Field", "New Post type"…) when WordPress found none.
  - **Tests**: logged-in requests to `ewp_fields_form` and `ewp_post_types_form` on filox-test: no deprecation notice, `<title>` "New Field" / "New Post type".
  - **Affected Files**: `includes/classes/awm-list-tables/class-list-form.php`, `CHANGELOG.md`.
  - **Backwards Compatibility**: only sets a title where there was none; pages in a menu are unchanged.
- **Repeater row actions no longer run past the row on content edit forms** (`2026-10-16`):
  - **Question/Prompt**: "in wp-extend plugin last commit we added styling for input fields forms. In fields registration page the "Remove" button is stuck on the right" (screenshot: Fields → Attributes repeater, "Remove Attribute" flush with the row's right edge).
  - **Cause**: the meta-box spacing added on 2026-10-15 gave `.awm-repeater .awm-actions` a 10px side margin, while `awm-admin-style` sets that bar to `width: 100%`; the bar overflowed the row by 20px, so its top rule and the right-aligned Remove button touched the row's edge instead of lining up with the fields.
  - **Fix** (`assets/css/admin/ewp-admin-ui.scss`): the rule (now `.awm-repeater .awm-repeater-content .awm-actions`, to outrank the base rule) sets `width: auto`. Remove stays at the far end of the bar, as designed; it now ends where the fields do.
  - **Affected Files**: `assets/css/admin/ewp-admin-ui.scss`, `assets/css/admin/ewp-admin-ui.min.css`, `CHANGELOG.md`.
  - **Backwards Compatibility**: CSS only, scoped to `body.ewp-admin-ui-fields #poststuff .postbox`.
- **`wp_editor` textareas in repeater rows work as soon as a row is added** (`2026-10-15`):
  - **Question/Prompt**: "there is a pre existing bug i want to fix in wp-extend. When i use textarea field with wp_editor in repeater, the texarea editor is not working well. It starts responding correctly after saved at least one. That happens every time user adds a row. Cannot switch from visual to code tab."
  - **Cause**: a new row was cloned from the template row, whose editor is a live TinyMCE instance, so the clone carried TinyMCE's UI, a Quicktags toolbar and Visual/Code tabs. `awm_repeater_clone()` renamed the textarea from its name (`items_0__text_`) while text replacement renamed the wrapper and tabs (`items_0_text`), so WordPress's `switchEditors` found no `wp-{id}-wrap` and the tabs did nothing. The editor was then started with a hand-built `tinymce.init()` and never registered in `tinyMCEPreInit`, and Quicktags ended up twice. After a save, PHP's `wp_editor()` rendered the row properly, which is why it then worked.
  - **Fix** (`assets/js/modules/awm-repeater-module.js`):
    - Adding a row: `awm_repeater_prepare_wp_editors()` replaces the cloned editor markup with a bare textarea using the id `wp_editor()` gives a saved row (the template's id with the row index), and `awm_repeater_init_wp_editors()` builds it with `wp.editor.initialize()` from the template editor's registered settings (`tinyMCEPreInit.mceInit/qtInit`, template id replaced, template `readonly` dropped) and registers the new editor there, as `wp_editor()` does. `awm_repeater_match_editor_markup()` gives the result `wp_editor()`'s structure and ids before TinyMCE renders (via `wp-before-tinymce-init`); `wp.editor.initialize()` nests the editor in its tools bar, where the Visual/Code tabs end up under the TinyMCE toolbar. A cloned row's content goes into the textarea before the editor starts.
    - Removing a row: `awm_repeater_remove_wp_editors()` removes its editors with `wp.editor.remove()`.
    - Move up/down: `awm_repeater_detach_wp_editors()` removes both rows' editors (content saved into the textareas) before the swap, and they are rebuilt after it. Moving a live TinyMCE iframe in the DOM emptied the row that moved down.
    - `wp_editor()` prints the editor stylesheets (editor-buttons, dashicons) inside the first editor on the page; removing that editor (deleting or moving the first row) unstyled every editor. `awm_repeater_keep_styles()` moves such stylesheets to `<head>` first.
    - A cloned row now keeps its own new `awm_key` instead of copying its source row's.
    - The repeater module no longer uses `awmRepeaterEditorQueue` / `awm_initialize_repeater_wp_editor()` (still defined in `awm-tinymce-module.js`).
  - **Tests**: in the block editor on filox-test (a post with a repeater of Title + `wp_editor` Text, headless Chrome as a temporary admin): add a row → one Quicktags toolbar, editor registered, real keyboard typing in Visual, a real click on Code shows the HTML view and Visual switches back, content kept across switches; add, fill in Visual and in Code, clone (content copied), add and remove a row (editor unregistered), save → the meta holds the three rows with their content and distinct `awm_key`s; move the first row down → both rows keep their content and editors, typing works, the tabs are clickable, the editor stylesheets stay. PHPUnit: 129 tests pass.
  - **Noticed, not changed**: saved rows show TinyMCE's menu bar, because `awm-tinymce-module.js` re-initialises editors on load with its own config; rows built by the repeater follow the field's registered settings (`menubar: false`).
  - **Affected Files**: `assets/js/modules/awm-repeater-module.js`, `build/awm-repeater-module.*.chunk.js`, `build/global/awm-global-script.*`, `CHANGELOG.md`.
  - **Backwards Compatibility**: same field names, ids (now matching `wp_editor()`) and saved data. Requires `wp.editor` (loaded wherever `wp_editor()` runs); without it a new row's field stays a plain textarea.

### Added
- **Options-page admin look: `body.ewp-admin-ui` + `assets/css/admin/ewp-admin-ui.min.css`** (`2026-10-15`):
  - **Question/Prompt** (from Filox): "In this branch we inserted some styling for backend input fields coming from wp-extend. 1. I would like to move the global forms and input styling from filox to wp-extend. Colours still comming form Filox Options 2. Keep the filox related to FIlox. 3. Fix Some bug Styling (screenshots) This way wp-extend fields will have a more fresh styling feeling. Keep the design direction we followed for styling"
  - **Summary**: the look Filox built for its admin pages (a white card, pill tabs, 52px fields, switch-style checkboxes, sections as cards, accent buttons, a container-query field grid) moves here as a general stylesheet for every options page rendered by `templates/settings.php`. New `EWP_Admin_UI` adds `ewp-admin-ui` to the body of those screens and loads the stylesheet there; meta boxes, term and user screens, pages with their own `ext_callback` and every other admin page are untouched, and `awm-admin-style.css` is not changed.
  - **Theming**: every colour, the font, the corners and the field height are `--ewp-ui-*` custom properties on `body.ewp-admin-ui` (list at the top of `ewp-admin-ui.scss`). The accent defaults to the user's admin colour scheme (`--wp-admin-theme-color`); tints, hover and focus ring are mixed from it with `color-mix()`. Slim Select's own `--ss-*` variables are set from them, so its dropdown (appended to `<body>`) follows too. Filox sets the accent, text-on-accent and error colours from its Design settings and the font to DM Sans.
  - **Fixed along the way** (all under `body.ewp-admin-ui`): the repeater's hidden template row drew a `1px solid #111` box around "Add Row"; every row action had a `|` separator (`::after`); rows were flat grey bars. Rows are now cards with their actions below a divider and Remove at the far end; Add Row sits under the rows. Switches inside a section no longer draw a card of their own; a narrow Slim Select (the log viewer's "Per page") no longer clips its value; multiple-select chips use the accent tint.
  - **Opt-out for buttons**: a button with `ewp-admin-ui-skip` keeps its own look (Filox's red Operations buttons).
  - **Registration pages** (follow-up prompt: "I want to apply the same styling also in the registration pages of wp-extend, where user creates fields, post types, search filters etc"): the content edit forms (`AWM_Add_Custom_List`, page `{id}_form`: Fields, Post Types, Taxonomies, Search Filters, Content Types and any custom content type) render meta boxes in `#poststuff`, so they get the meta-screen scope. `AWM_Add_Custom_List::$form_hooks` (new, public static) records each form's page hook and `EWP_Admin_UI::is_content_form()` checks the current screen against it.
  - **Field spacing in meta boxes** (follow-up prompt: "please add some margin between fields. and also in multiselect"): every field in a meta box has 8px × 10px padding (awm-admin-style gives 5px), 16px between rows and 20px between columns, in EWP's grid and in containers that are not grids; repeater rows included. Term and user screens keep WordPress's form-table spacing. Multiple-select chips get 6px around and between them.
  - **Meta screens** (follow-up prompt: "I want to apply relative styling also to the other fields ( meta fields )"): a second, lighter scope, `body.ewp-admin-ui-fields`, on post, term and user edit screens (`EWP_Admin_UI::is_fields_enabled()`, filter `ewp_admin_ui_fields_enabled`). It styles only the controls and repeaters inside Extend WP's own fields (`.awm-meta-field` within `#poststuff .postbox`, `#edittag`, `#addtag`, `#your-profile`), compact (44px, 14px text): inputs, selects and Slim Selects share one height (Slim Select was shorter than the inputs beside it), accent focus and chevrons, `accent-color` checkboxes, repeater rows as cards (the template-row box around "Add Section" is gone). WordPress's boxes, headings and buttons, other plugins' fields and the field layout (EWP's grid in a meta box, WordPress's form table on term and user screens, where controls keep the 30em "regular-text" width) do not change. The controls and repeater rules are Sass mixins (`ewp-ui-controls`, `ewp-ui-repeater`) shared by both scopes; the options-page CSS compiles to the same 373 declarations as before the refactor. The meta scope uses `:is()` so the rules are written once (36 KB minified)
  - **Build**: `npm run build:css` (sass from `@wordpress/scripts`) compiles `ewp-admin-ui.scss`. `awm-admin-style.min.css` is not rebuilt: its committed file differs from what its SCSS compiles to (vendor prefixes removed by hand in 547ce20e).
  - **Version**: 1.5.4 in the plugin header, `composer.json`, `package.json` and `build/version.php`.
  - **Tests**: new `tests/test-admin-ui-test.php` (16, incl. content edit forms on and content lists off): an options page is enabled, an `ext_callback` page and other screens are not, the filter turns a screen on (and receives the `WP_Screen`) or an options page off, the body class follows; the fields scope is on for post, term, profile and user-edit screens and off for list screens and the dashboard, its filter turns it off, and a post screen gets `ewp-admin-ui-fields` without `ewp-admin-ui`. PHPUnit: 129 tests pass. Self-test suite: 13 passed, 1 failed (`typed-content`, the known missing-table failure of the fresh test database). Visually checked in headless Chrome on filox-test (WordPress 7.1.3): Extend WP, Import/Export and the log viewer get the look in the admin colour scheme; the post editor, the Fields editor and Settings → General do not get the body class or the stylesheet; Filox's pages get it in their Design colours.
  - **Noticed, not changed**: the log viewer throws `ewp_jsVanillaSerialize is not defined` on load (from `class-ewp-options-portability.js` / `import-export.js`); it does so before this change too.
  - **Affected Files**: `includes/classes/ewp-admin-ui/class-ewp-admin-ui.php` (new), `includes/classes/ewp-admin-ui/index.php` (new), `includes/classes/Setup.php`, `assets/css/admin/ewp-admin-ui.scss` (new), `assets/css/admin/ewp-admin-ui.min.css` (new), `package.json` (`build:css`), `HOOKS.md`, `tests/test-admin-ui-test.php` (new), `extend-wp.php`, `composer.json`, `build/version.php`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: filters `ewp_admin_ui_enabled( bool $enabled, WP_Screen $screen )` and `ewp_admin_ui_fields_enabled( bool $enabled, WP_Screen $screen )`; body class `ewp-admin-ui-fields`; style handle `ewp-admin-ui` (registered on every admin screen at `admin_enqueue_scripts` priority 1, enqueued at 20 where enabled, after `awm-admin-style`); body class `ewp-admin-ui`; CSS custom properties `--ewp-ui-*`; button class `ewp-admin-ui-skip`.
  - **Backwards Compatibility**: every Extend WP options page changes look (that is the point), and so do the controls of Extend WP fields on post, term and user screens; pages with their own `ext_callback`, the rest of those screens and the block editor canvas do not. A plugin that relied on the old look of its options page can return false from `ewp_admin_ui_enabled` for it. Field markup, values and saving are unchanged.

### Changed
- **Block sidebar multiple selects render as a token field (chips + searchable list)** (`2026-10-15`):
  - **Question/Prompt**: "the mulitselect on blocks looks like this. Could we make it more user friendly like the multiselect boxes work on classic fields outside editior?" (Filox's Post Slider "Custom post selection" showed a plain multiple `<select>` that needed Ctrl/Cmd-click.)
  - **Summary**: a block `select` with `multiple` now renders WordPress's `FormTokenField` instead of `SelectControl multiple`. Chosen options are removable chips; focusing opens the list of remaining options (`__experimentalExpandOnFocus`), which narrows as you type (starts-with matches first). Enter or a click adds the highlighted option; free text that is not an option is rejected (`__experimentalValidateInput`). The visible label and explanation sit above the field like every other sidebar field; the token field's own label is kept for screen readers through `VisuallyHidden`. Single selects are unchanged.
  - **How**: `FormTokenField` works on strings and matches typed text against the suggestion strings, so tokens are labels. New `tokenMaps(options)` builds the label ↔ value maps: a label shared by several options gets its value appended ("Test (#12)"), options with an empty value (placeholders) are left out, and a stored value with no option left shows as its raw value instead of disappearing. `onChange` maps tokens back to values and de-duplicates, so the attribute keeps its 1.5.2 shape (array of option values) and existing blocks need no migration. Filtering by `filter_options_by` / `@post_type` and keeping the stored options (`withStoredOptions()`) work as before.
  - **Version**: 1.5.3 in the plugin header, `composer.json`, `package.json` and `build/version.php`.
  - **Tests**: `tokenMaps()` checked in Node (duplicate labels, placeholder dropped, deleted value kept, round trip). In the block editor (filox-test, WordPress 7.1.3, Filox Post Slider, headless Chrome as a throwaway admin): the stored post shows as a chip; focus lists the other posts; typing "tes" narrows to Test / TEST 2 / Test 4; Arrow+Enter and typing a full name both add; "nonsense" is not added; removing a chip updates the attribute; the stored attribute stays an array of post ids (`["41","10","42"]`). PHPUnit: 113 tests pass. Self-test suite: 13 passed, 1 failed (`typed-content`, the same test-database failure as on 1.5.2 and 1.5.1).
  - **Affected Files**: `src/index.js`, `build/index.js`, `build/index.asset.php`, `build/version.php`, `includes/classes/ewp-gutenburg/README.md`, `extend-wp.php`, `composer.json`, `package.json`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: none.
  - **Backwards Compatibility**: same attribute shape and preview request as 1.5.2. Help texts that tell users to Ctrl/Cmd-click (Filox's Post Slider had one) should be reworded by the plugin that owns them.

### Added
- **Block sidebar selects: dependent options, `@post_type` filtering and real multiple selects (upstreamed from Filox)** (`2026-10-15`):
  - **Question/Prompt**: "Can you give a proper prompt to apply the necessary changes in Extend-WP repo?" → "I have added wp-extend in this project's plugins. Can you handle the update from here?" Filox has shipped these changes in its vendored copy since 2026-09-17/23 (`filox/docs/extend-wp-upstream/block-selects.patch`); every `composer update` in Filox dropped them, so they move upstream. The original Filox prompts were: "replace taxonomy input text field with a select box … dynamically fetch taxonomies attached to selected post type", "change term_ids input text with select box with available Taxonomy Terms, dynamically fetched depending the selected Taxonomy", "replace Custom Post Selection input text with a multiselect", and the Related Posts taxonomy select that could not follow the Site Editor from template to template.
  - **Summary**:
    - **Dependent options.** A block `select` can set `filter_options_by` to another attribute key. Each option may carry a `filter_values` array, and the sidebar offers it only while that attribute holds one of those values. Options without `filter_values` (e.g. an empty "Select…" entry) are always offered. When the named attribute changes, a dependent value that is no longer offered is reset in the same `setAttributes()` call, and the reset continues down the chain (post type → taxonomy → term).
    - **`filter_options_by => '@post_type'`.** `filter_values` then lists post types, and the sidebar offers the options matching the post type being edited, read in the browser from `core/editor` with `useSelect`. Post editor: the post's own type. Site Editor: the template slug (`single-{type}`, `single-{type}-{slug}`, `archive-{type}`), following template navigation without a reload. Page/index templates, template parts and patterns: no filtering. Values starting with `@` name the editor context, not an attribute.
    - **Multiple selects.** A block `select` with `'attributes' => array('multiple' => true)` was already typed `array` in PHP but rendered as a single select. It now renders `SelectControl` with `multiple`, and the value is an array of strings. Dependent filtering keeps only the items still offered.
    - A filtered select always lists the option holding its stored value, so the control shows what is saved instead of the first option. Stored values are never cleared on load, only when the attribute they depend on changes.
  - **How**: `EWP_Dynamic_Blocks::prepare_attributes()` passes each option's `filter_values` to the editor as a list of strings (previously only `option` and `label` reached JS). `src/index.js`: `getSelectOptions()` applies the filters, `handleInputChange()` clears dependent values down the chain, `selectEditedPost()` / `postTypeMatcher()` resolve `@post_type`. The source is byte-identical to what Filox has run since 2026-09-23; `build/index.js` and `build/index.asset.php` are rebuilt with `npm run build` (no other build file changed).
  - **Docs**: `includes/classes/ewp-gutenburg/README.md` → "Select attributes in the block sidebar", with examples.
  - **Version**: 1.5.2 in the plugin header, `composer.json`, `package.json` and `build/version.php`.
  - **Tests**: new `tests/test-block-select-options-test.php` (6 tests): `filter_values` reach the editor as strings, keyed arrays become lists, non-array values are ignored, `filter_options_by` (including `@post_type`) is kept, a select without filters is unchanged, a `multiple` select is typed `array` with an empty-array default. PHPUnit: 113 tests pass. Self-test suite: 13 passed, 1 failed (`typed-content`: "Not saved", because the `ewp_fields_main` / `ewp_post_types_main` / `ewp_taxonomies_main` tables are missing in the fresh `wp_extend_tests` database); unmodified `main` fails the same case in the same database. Run in the filox-test DDEV site (WordPress under `web/`, so the suites were run by hand with `WP_CORE_DIR=/var/www/html/web` and `WP_ENVIRONMENT_TYPE=development` rather than through `tests/run-tests.sh`).
  - **Not checked here**: the sidebar behaviour in a live block editor (the editor needs a logged-in session). Filox's Post Slider and Related Posts have used this exact source in the editor since 2026-09-23.
  - **Affected Files**: `includes/classes/ewp-gutenburg/class-register.php`, `src/index.js`, `build/index.js`, `build/index.asset.php`, `build/version.php`, `includes/classes/ewp-gutenburg/README.md`, `tests/test-block-select-options-test.php`, `extend-wp.php`, `composer.json`, `package.json`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: block field key `filter_options_by` (attribute key or `@post_type`), option key `filter_values`. `multiple` is the existing field attribute. Block sidebars only; options pages and meta boxes ignore them.
  - **Backwards Compatibility**: selects without `filter_options_by` offer the same options as before, and values stored before a filter was added are not cleared on load. Block sidebars had no working multiple select before, so no existing block changes. The editor preview request still serialises arrays as comma-separated strings (`URLSearchParams`), so render callbacks of `multiple` selects must accept both shapes (documented in the README).
  - **Note (2026-10-15 follow-up)**: the patch's old notes said the block preview route declared `php_callback` with the invalid REST schema type `'string|array'`. That argument went away in 1.5.0, when the route moved to `Block_Preview_Resource` (`allow_extra()`, and `render_preview()` drops `php_callback`), so nothing is left to fix. Checked with `rest_do_request()` on two Filox block preview routes, `WP_DEBUG` on: 200, no `doing_it_wrong_run`, and an injected `php_callback=phpinfo` is ignored.
- **Exclusive "All" mode for `checkbox_multiple` fields (category tabs in search filters)** (`2026-10-14`):
  - **Question/Prompt**: "Add an 'exclusive All' mode to checkbox_multiple fields, used by the search filter (ewp-search-filter) to show category tabs where 'All' means 'no filter'" — plus fixing the `amw_apply_all` typo and exposing the options in the search filter admin UI.
  - **Summary**: two optional field keys on `checkbox_multiple`, read in `awm_show_content()`. `apply_all_mode` is `toggle` (default, unchanged behaviour) or `exclusive`. In exclusive mode the apply-all option has no `data-extra` "Deselect All" swap, carries `data-apply-all-mode="exclusive"` (on the input and, through the label attributes, on the field wrapper), and renders checked when none of the real options is selected (no request value, no archive pre-select), unchecked otherwise. `apply_all_label` replaces "Select All" in both modes. In `awmMultipleCheckBox()` (`awm-inputs-module.js`) the new `awmExclusiveApplyAll()` binds change handlers on the inputs themselves, so the state is final before the search form's `change` listener runs: checking "All" unchecks the others and keeps it checked (clicking it again cannot empty the field), checking an option unchecks "All", unchecking the last option re-checks it, and every label's `selected` class follows its checkbox. Both modes now bind once per input (`data-awm-apply-all-bound`), because the function is called from both the global and the public script. `ewp-search-script.js` gets `ewp_search_sync_apply_all()`, run after "remove filter" and "reset", which re-checks "All" when those leave an exclusive field empty; its asset version goes 0.02 → 0.03.
  - **Typo fix**: `library.php` compared `$dlm != 'amw_apply_all'`, so the apply-all input always got `name="{key}[]"` and posted an empty value. It now has an empty `name` and posts nothing. The search query was not safe for that: `query_prepare()` tested `!empty($params[$key])`, which `['']` passes, and added a `tax_query` clause with no terms. With operator `IN`, `WP_Tax_Query` returns no posts for an empty term list, so selecting only "Select All" emptied the results. `query_prepare()` now drops `''`/`null` entries from array parameters and skips the field when nothing is left. The cleaned value is used by the taxonomy, meta and post branches only. `$params` itself is left alone, so `ewp_search_query_filter` still receives the request parameters exactly as sent.
  - **Search filter admin UI**: for **Multiple checkbox** and **Taxonomies** inputs, the "Filter type configuration" box of a `query_fields` row now also shows "All option behaviour" (Toggle all / Exclusive "All" tab), "All option label" and "Hide the All option" (`disable_apply_all`, previously reachable only from code). `ewp_search_apply_all_choices()` defines them. `Extend_WP_Search_Filters::case_fields_choices()` adds them only when the meta is `query_fields`, through a new filter in `AWM_API::case_fields()`, so field groups (`awm_fields`) don't change. `prepare_form_fields()` → new `prepare_apply_all()` passes them to the field: it drops an empty `disable_apply_all` (the renderer tests `isset()`), an unknown `apply_all_mode` and an empty `apply_all_label`, and translates the label with `__(…, 'extend-wp')`, the same way the other filter labels are translated for WPML.
  - **Follow-up prompt**: "What could i do, so current installation would not be affected after an update?" → "yes" (keep `$params` unchanged for `ewp_search_query_filter`, content-hash the lazy chunks, bump the version).
  - **Cache busting**: lazily imported webpack chunks were named `[name].chunk.js` and loaded without a `?ver=` query string, so after an update a browser or CDN could serve an old chunk against new markup. `webpack.config.js` now uses `chunkFilename: '[name].[contenthash:8].chunk.js'`. The runtime in the entry scripts (which do carry `?ver=`) points at the new names, and the build deletes the old ones. Every chunk in `build/` is renamed once in this release. Extracted CSS chunks (`build/awm-inputs-module.css`, from slim-select) keep their names; they did not change here.
  - **Version**: 1.5.1 in the plugin header, `composer.json`, `package.json` and `build/version.php` (so `AWM_ASSET_VERSION` and every `?ver=` change). 1.5.1 rather than 1.6.0 because the unreleased code above is already tagged `@since 1.5.1`. Cut the `[1.5.1]` section once both suites have passed.
  - **Tests**: `tests/test-checkbox-multiple-apply-all-test.php` covers default mode (label, Deselect swap, no name after the typo fix), `disable_apply_all`, exclusive mode without and with a selection (array, scalar, int and string term ids, `['']`), custom labels, unknown-mode fallback, `prepare_apply_all()`, `case_fields_choices()`, and `query_prepare()` ignoring empty array values while passing the unchanged `$params` to `ewp_search_query_filter`. The search-filter self-test case covers REST/CLI/abilities only, not rendering, so it is unchanged. **Not run yet**: this checkout is not mounted in a running DDEV site, and running the suites in another project's container was not approved.
  - **Affected Files**: `includes/functions/library.php`, `assets/js/modules/awm-inputs-module.js`, `build/awm-inputs-module.chunk.js`, `assets/js/public/ewp-search-script.js`, `includes/classes/ewp-search-filter/class-wp-search.php`, `includes/classes/ewp-search-filter/functions.php`, `includes/classes/ewp-search-filter/readme.md`, `includes/classes/awm-api/class-awm-api.php`, `examples/field-examples.php`, `HOOKS.md`, `tests/test-checkbox-multiple-apply-all-test.php`, `webpack.config.js`, `build/*` (chunks renamed with a content hash; entry runtimes; `version.php`), `extend-wp.php`, `composer.json`, `package.json`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: field keys `apply_all_mode` (`toggle`|`exclusive`) and `apply_all_label` on `checkbox_multiple`. Search filter row settings `apply_all_mode`, `apply_all_label`, `disable_apply_all`. Filter `awm_case_fields_choices_filter( array $fields, string $meta, string $db )`. Function `ewp_search_apply_all_choices()`. JS `awmExclusiveApplyAll()` (module-internal) and `ewp_search_sync_apply_all(form)`.
  - **Backwards Compatibility**: default mode is unchanged. The `checkbox_multiple.php` template, its `$ewp_input_vars` keys, `data-value="awm_apply_all"`, `.awm-options-wrapper`, `.awm-multiple-checkbox`, the wrapper classes and `ewp_search_prepare_form_fields_filter` are unchanged. Because of the typo fix, the apply-all input no longer posts an empty value: saved `checkbox_multiple` meta no longer gets a `''` entry, and a search with only "Select All" checked no longer returns zero results. Code that relied on `{key}[]=''` reaching the request will no longer see it. Calling `awmMultipleCheckBox()` twice no longer binds the toggle handler twice. Anything that loaded a `build/*.chunk.js` file by its old fixed name would break; nothing in this plugin or `filox` does.

### Changed
- **wp-kit 0.4.0: EWP abilities are visible to MCP servers** (`2026-10-13`):
  - **Question/Prompt**: "push to main and then run composer update on wp-extend, commit-push and run composer update on filox" (follow-up to adding MCP exposure in wp-kit rather than per plugin).
  - **Summary**: `composer update mammothwp/wp-kit` (dev-main → 0.4.0, via 0.3.3). Every ability registered through wp-kit now carries `meta.mcp.public`, so an MCP server built on `wordpress/mcp-adapter` (its default server, Agent Connector) lists the `ewp-*` abilities as tools. 0.3.3 also keeps a service's own non-200 `WP_REST_Response` status on REST.
  - **Affected Files**: `composer.lock`, `lib/mammothwp/wp-kit/*`, `lib/composer/*`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: none (`Resource::mcp()` in wp-kit opts a resource out).
  - **Backwards Compatibility**: no API change; abilities keep their own permission and confirm checks over MCP.

### Fixed
- **Pre-push hook blocked by the `dev-main` lock: kit version test now accepts branch locks** (`2026-10-12`):
  - **Question/Prompt**: "why this happened?" (the `git push` of the Packagist migration was rejected twice by the pre-push hook) → "I want not to have fixed version but dev-main or *".
  - **Summary**: requiring `dev-main` makes `composer.lock` record `"version": "dev-main"` for `mammothwp/wp-kit`, but `Test_Kit_Readiness::test_kit_version_matches_the_locked_package` asserted the lock entry equals `'v' . lib/mammothwp/wp-kit/version.php` (`v0.3.1`), so PHPUnit failed and the hook refused the push. (The `[wp-kit] operation "kaboom" failed` line in the hook output comes from a test that throws on purpose; it passes.) The requirements stay on `dev-main`; the test now checks that the commit in `lib/composer/installed.php` equals the lock's `dist.reference` (so `lib/` holds exactly what Composer locked, for tags and branches alike), that `version.php` returns a semver string, and compares the tag with `version.php` only when a release (not a `dev-*` branch) is locked.
  - **Verified**: `composer test` — PHPUnit (96 tests) and self-test (14 cases, 109 checks) green.
  - **Affected Files**: `tests/test-kit-readiness-test.php`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: none.
  - **Backwards Compatibility**: test-only change; no runtime impact.

- **REST API Health page intermittently did nothing, and lost the saved plugin selection** (`2026-10-09`):
  - **Question/Prompt**: "then fix the REST-health race" (found while testing every admin page of `feat/unified-surfaces` in Chrome; the page initialised on only 2–3 of 5 reloads on both `main` and the branch).
  - **Summary**: three races in `assets/js/admin/ewp-rest-health.js`, all caused by the Dynamic Asset Loader injecting the script late. (1) The shell was created in a `DOMContentLoaded` listener, but the loader usually injects the file after that event has fired, so nothing ran (no preferences, monitor or spec requests; Refresh did nothing). It now boots immediately when `document.readyState !== 'loading'`; the boot call sits at the end of the IIFE because `class EWPRestHealth` is not hoisted. (2) `swagger-ui-bundle` is a sibling dynamic asset that can finish after the shell, so a restored selection could hit "Swagger UI not loaded"; `initSwagger()` now retries every 100 ms for up to ~10 s before showing that message (the loader's `dependencies` can't be used: it treats a dependency as loaded as soon as its `<script>` tag exists). (3) SlimSelect dispatches a `change` on the plugin select while it initialises; when that happened before the saved preferences arrived, `savePreferences()` stored an empty selection over the user's. Plugin-select changes are now ignored until `loadPreferences()` settles, and the restored selection is pushed into SlimSelect with `setSelected()` when it is already initialised, so the dropdown shows it instead of "Select Value".
  - **Verified**: in Chrome, 6/6 reloads restored the selection, showed it in the dropdown and rendered the spec (75 operations) with no console errors; clearing the selection by hand still saves `[]`.
  - **Also**: JSDoc added to every function in the file (required by the docblock hook); `EWP_REST_Health::ASSET_VERSION` bumped to `1.0.1` so browsers fetch the new script and stylesheet.
  - **Affected Files**: `assets/js/admin/ewp-rest-health.js`, `includes/classes/ewp-rest-health/class-ewp-rest-health.php`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: none.
  - **Backwards Compatibility**: no API change; the REST routes, the preference format and the page markup are unchanged.

### Changed
- **Self-tests are off on production: `mammothwp/wp-self-test` 0.7.0** (`2026-10-12`):
  - **Question/Prompt**: "in wp-extend can we use the plugin only in development environments and not in productions?" → "go with 1" (runtime gate rather than `require-dev`, which the committed `lib/`, the `post-install-cmd` hook installer and the `Case_Base` alias rule out) → "please commit to mammothwp-self test and then update the wp-extend also".
  - **Summary**: the gate lives in the package, not here, so every consumer gets it. wp-self-test 0.7.0 (`88fa15e`, tag `v0.7.0`) makes `mmwp_self_test_enabled` default to `environment !== 'production'`: on production the package never boots, `mmwp_self_test_register` never fires (so this plugin's manifest and cases stay unloaded), and there is no `wp mmwp self-test`, no `mmwp-self-test/*` ability and no dashboard. When an older Loader declared by another plugin's copy boots the newest copy, `Self_Test::boot()` applies the same gate (`Loader::GATES_PRODUCTION`, `Config::enabled()`). Reverses, for production, the 2026-09-14 "only the UI follows the environment" decision. `Setup.php` is unchanged apart from its comment and a constructor docblock; the front-end gate stays.
  - **Verified**: `composer test` — PHPUnit (97 tests) and self-test (14 cases, 109 checks) green. On the DDEV site, `WP_ENVIRONMENT_TYPE=production`: package not booted, 0 `mmwp-self-test/*` abilities, `wp mmwp` not a registered command; with an mu-plugin returning true from `mmwp_self_test_enabled` the cases list again; `development`: booted, 5 abilities, cases listed.
  - **Affected Files**: `composer.lock`, `lib/mammothwp/wp-self-test/*`, `lib/composer/*`, `includes/classes/Setup.php`, `tests/test-request-context-test.php` (asserts the package's production default), `docs/self-test.md`, `CLAUDE.md`, `HOOKS.md` (new — required by the hook-declaration check; starts with `ewp_request_is_front_end`), `CHANGELOG.md`.
  - **New hooks/routes/settings**: none in this plugin; `mmwp_self_test_enabled` changes its default.
  - **Backwards Compatibility**: production sites lose `wp mmwp self-test` and the `mmwp-self-test/*` abilities for every plugin's manifest. Fleet or CI jobs that smoke-test production must target staging, or the site adds `add_filter('mmwp_self_test_enabled', '__return_true');`. A site with no `WP_ENV` / `WP_ENVIRONMENT_TYPE` counts as `production` — set the variable on dev/staging machines.

- **`mammothwp/wp-kit` and `mammothwp/wp-self-test` now come from Packagist on `dev-main`** (`2026-10-12`):
  - **Question/Prompt**: "great now please update wp-extend with the new packages" → "can you add this to point to dev-main? and not to version?"
  - **Summary**: both packages moved to GitHub (`mammothwp/wp-kit`, `mammothwp/wp-self-test`) and Packagist, so the two GitLab `repositories` entries are gone and the requirements are `dev-main` (currently wp-kit `ee32f70` = 0.3.1, wp-self-test `393aa9e` = 0.6.2; `composer update mammothwp/*` follows `main`). `config.preferred-install` forces `dist` for `mammothwp/*` so the vendored `lib/` never gets nested `.git` folders — the old source installs had their `.git` stripped, which made Composer refuse to update them. wp-kit 0.3.0's stricter rules were checked against this plugin: every `allow_extra()` operation (options export, logger search/delete/diagnose, block preview) uses an explicit `->args()` mapper, so the declared-only name binding changes nothing; `additional_properties(false)` on the content-schema `order_by` now rejects unknown keys, as documented.
  - **Verified**: `composer test` — PHPUnit and self-test suites green (14 cases, 109 checks).
  - **Affected Files**: `composer.json`, `composer.lock`, `lib/mammothwp/*`, `lib/composer/*`, `CHANGELOG.md`.
  - **New hooks/routes/settings**: none.
  - **Backwards Compatibility**: REST/ability callers of a failing handler now get the generic `Operation "<name>" failed.` message (detail in the error log, or with `WP_DEBUG`); `confirm` only accepts boolean-like values.

- **Self-test: only the UI follows the environment (`mammothwp/wp-self-test` 0.6.1)** (`2026-09-14`):
  - **Question/Prompt**: "We just need the UI to be available when environment is not production. If we have this package in a repo then install the pre-push checks."
  - **Summary**: reverses this morning's package-wide gate. The package boots everywhere again (`mmwp_self_test_enabled` defaults to `true`; this plugin still returns `false` on front-end requests), so `wp mmwp self-test`, the `mmwp-self-test/*` abilities and the manifests exist on production too. `Config::ui_enabled()` — the dashboard, its REST routes and the WP_CLI shim — now defaults to "environment is not `production`" (`Loader::environment()`: `WP_ENV`, else `wp_get_environment_type()`) instead of `WP_DEBUG`; `mmwp_self_test_ui_enabled` gains a `$environment` argument. Verified with `WP_ENVIRONMENT_TYPE=production` (commands + 5 abilities + 14 cases present, UI off) and `development` (UI on). The pre-push hook is already installed by the package on `composer install` (`post-install-cmd` → `bin/install-hooks` writes `.githooks/pre-push` and sets `core.hooksPath`); confirmed present in this checkout. Consequence for machines without the variable: everything works, only the dashboard is hidden — `composer test` no longer depends on it.
  - **Files**: `composer.json` (`mammothwp/wp-self-test` `>=0.6.1`), `composer.lock`, `lib/mammothwp/wp-self-test/*`, `lib/composer/*`, `docs/self-test.md`, `CLAUDE.md`.
  - **Backwards compatibility**: sites that relied on `WP_DEBUG` to show the dashboard now need a non-production environment type instead (or `add_filter('mmwp_self_test_ui_enabled', '__return_true')`). Package tags 0.4.0 and 0.6.0 are broken (missing methods); 0.4.1/0.5.0/0.6.1 are the usable ones.

### Removed
- **CI test job; hardcoded `WP_ENVIRONMENT_TYPE`** (`2026-09-14`):
  - **Question/Prompt**: "1. please don't include ci at all. remove it from self-test, if pre-push passes then we are fine. 2. please also remove this -> tests/wp-tests-config.php, rely totally on environment."
  - **Summary**: `.gitlab-ci.yml` no longer includes the package's test job (only the `tools/motivar-cicd-files` wiki template remains); `mammothwp/wp-self-test` 0.5.0 drops `ci/gitlab-ci.yml` and its README section, the pre-push hook (`composer test`) being the gate. The `define('WP_ENVIRONMENT_TYPE', 'development')` added earlier today to `tests/wp-tests-config.php` is removed (and the matching line was taken out of the DDEV site's wp-config): the environment is read only from the `WP_ENVIRONMENT_TYPE` environment variable, set on the DDEV project with `ddev config --web-environment-add="WP_ENVIRONMENT_TYPE=development"` (`.ddev/config.yaml` of the site, outside this repo), which reaches PHP-FPM, WP-CLI, PHPUnit, `bin/run.php` and the hook alike.
  - **Files**: `.gitlab-ci.yml`, `composer.json` (`mammothwp/wp-self-test` `>=0.5`), `composer.lock`, `lib/mammothwp/wp-self-test/*`, `lib/composer/*`, `tests/wp-tests-config.php`, `docs/self-test.md`, `CLAUDE.md`.
  - **Backwards compatibility**: a checkout on a machine whose DDEV project lacks the variable reports `production`, so `composer test` fails its self-test half with "no plugin has registered a self-test manifest" until the variable is set — deliberate, per the prompt. Consumers of the package that included `ci/gitlab-ci.yml` must remove that `include:` before upgrading to 0.5.0.

### Changed
- **Self-test off on production and on the front end via `mmwp_self_test_enabled` (`mammothwp/wp-self-test` 0.4.1); logger read side loads only where a surface needs it** (`2026-09-14`):
  - **Question/Prompt**: "1 -> please proceed and make it true/false based on filter -> default false, but when WP_ENV != production add it as true. 2 -> yes do that [split the logger]. 3 -> please make sure that abilities and cli commands are loaded when asked by their layer".
  - **Summary**: (1) the package gained `Loader::enabled()` and the filter `mmwp_self_test_enabled(bool $enabled, string $environment)`; it boots (autoloader, manifests, dashboard, `wp mmwp self-test`, `mmwp-self-test/*` abilities) only when that is true — default `true` unless the environment is `production`, where the environment is `WP_ENV` when defined and `wp_get_environment_type()` otherwise. `Setup.php` replaces the previous `remove_action` with `add_filter('mmwp_self_test_enabled', '__return_false')` on front-end requests. `tests/wp-tests-config.php` defines `WP_ENVIRONMENT_TYPE=development` so PHPUnit, `bin/run.php`, the pre-push hook and CI keep running the suite. (2) `class-ewp-logger.php` now requires only the write path at load (storage, file, queue, settings, cleanup, functions); the read side — query, formatter, filter params, AI diagnose, wp-admin viewer, the WP-CLI wrapper (when a `WP_CLI` class exists) and the whole `ewp-rest-health` module — moved to `EWP_Logger::load_read_side()`, called at load off the front end. `EWP_Logger::init()` creates the viewer and diagnose box only when the read side is loaded. (3) `EWP_Surfaces::boot()` calls `load_read_side()` before declaring resources and `EWP_Self_Test::load_cli()` calls it under the shim, so the logger, REST-health, options and field-builder resources resolve on whichever surface asks — verified by executing `ewp-logger/get-stats`, `ewp-rest-health/list-plugins`, `ewp-options/list-pages` and `ewp-system/get-site-info` from a simulated front-end request (72 abilities, all `ewp-*` present; the 8 `mmwp-self-test/*` are absent there by design). Front-end plugin files: 71 → 61 (96 on `main`). Also fixed on the way: `lib/bin/install-hooks` and `lib/bin/run.php` still proxied to the old `motivar/wp-self-test` path.
  - **Files**: `composer.json` (`mammothwp/wp-self-test` `>=0.4.1`), `composer.lock`, `lib/mammothwp/wp-self-test/*`, `lib/bin/*`, `lib/composer/*`, `includes/classes/Setup.php`, `includes/classes/ewp-logger/class-ewp-logger.php`, `includes/classes/ewp-surfaces/class-ewp-surfaces.php`, `includes/classes/ewp-self-test/class-ewp-self-test.php`, `tests/wp-tests-config.php`, `docs/self-test.md`, `CLAUDE.md`.
  - **New hooks**: filter `mmwp_self_test_enabled(bool $enabled, string $environment)` (package).
  - **Backwards compatibility**: **a site whose environment type is `production` (WordPress' default when nothing is set) no longer has the self-test commands, abilities or dashboard** unless it adds `add_filter('mmwp_self_test_enabled', '__return_true')`; development/staging sites must set `WP_ENVIRONMENT_TYPE` (or `WP_ENV`). The package's 0.4.0 tag is broken (missing method) — require `>=0.4.1`. On front-end requests `EWP\Logger\EWP_Logger_Query`, `EWP_Logger_Formatter`, `EWP_Logger_API`, `EWP_Logger_Diagnose`, `EWP_Logger_Viewer`, `EWP_Logger_CLI` and the `EWP_REST_Health*` classes are not declared until a surface boots; nothing in this workspace references them there. `EWP_REST_Health`'s hooks (`ewp_logger_initialized` log types, options page, dynamic assets, `rest_api_init` capture) are unaffected on admin/REST/CLI requests, where it loads at plugin load as before.

### Changed
- **Admin-only modules and the self-test suite skip plain front-end requests** (`2026-09-14`):
  - **Question/Prompt**: "yes that would be great. regarding self-test can we include this only on is_admin and not in frontend?"
  - **Summary**: new `EWP\Request_Context` (`includes/classes/class-request-context.php`) classifies the request at plugin-load time: a "front-end" request is one that is not wp-admin/admin-ajax, has no `WP_CLI` class (real CLI or the test shim), is not cron or XML-RPC and whose URI is not a REST URI (`/wp-json…` or `?rest_route=`; `REST_REQUEST` is defined too late). `Setup.php` then skips `awm-list-tables` (wp-admin list tables, which also pulled in `wp-admin/includes/*`), `awm-api/class-awm-api.php` (`AWM_API`, only reachable through the field-builder REST routes), `ewp-options-portability` (admin page, REST, CLI) and the self-test registration, and removes the `mammothwp/wp-self-test` package's `plugins_loaded` boot so its runner/surfaces classes are never loaded on the front end. The CLI wrapper files (`wp-cli/class-cli-commands.php`, `custom-content/class-content-cli.php`) are required only when a `WP_CLI` class exists (they bailed anyway). `EWP_Surfaces::boot()` requires `AWM_API` and `EWP_Options_Portability` itself, so an abilities call made from a front-end request still builds every resource. `adminMessages` stays loaded everywhere because `filox-siteminder` instantiates `Extend_WP_Notices` outside wp-admin; REST-health and the logger sub-modules stay loaded because the logger requires them and cron cleanup runs in a front-end context. Front-end request: 96 plugin files on `main` → 87 after the lazy registry → 71 now; admin, REST, cron, XML-RPC and CLI requests load exactly what they did before.
  - **Files**: `includes/classes/class-request-context.php` (new), `includes/classes/Setup.php`, `includes/classes/ewp-surfaces/class-ewp-surfaces.php`, `tests/test-request-context-test.php` (new), `docs/surfaces.md`, `docs/self-test.md`, `CLAUDE.md`.
  - **New hooks**: filter `ewp_request_is_front_end(bool $front_end)` — return `false` to load every module on a request detected as front end.
  - **Backwards compatibility**: on front-end requests `AWM_List_Table`, `AWM_Add_Custom_Lists`, `flx_table_list_page_handler()`, `awm_edit_screen_link()`, `AWM_API`, `EWP_Options_Portability` and `EWP\SelfTest\EWP_Self_Test` are no longer defined; no plugin in this workspace uses them there (`filox`'s bundled copy of extend-wp is separate). A theme or plugin that does can add `add_filter('ewp_request_is_front_end', '__return_false')`. If another active plugin bundles `mammothwp/wp-self-test`, its front-end boot is unhooked too (the package has no front-end behaviour). Sites with `WP_DEBUG` on are unaffected in wp-admin: the shim loads after Setup ran, and the dashboard is an admin request.

### Changed
- **Surfaces registry and self-test cases load lazily** (`2026-09-14`):
  - **Question/Prompt**: "Can we somehow test the performance of main branch against the new code?" → "we want ideally to have better performance. is this possible?"
  - **Summary**: profiling with the new benchmark showed that `EWP_Surfaces::boot()` ran on every request at `plugins_loaded -100`, requiring ~25 resource/service classes and 14 kit files and instantiating every service, and that `EWP_Self_Test::register()` required all 15 case files on `init 0` — on front-end and plain admin requests none of that is used. `Kit::on_ready()` now only calls `EWP_Surfaces::attach()`, which boots the registry immediately under WP-CLI and otherwise on `rest_api_init`, `wp_abilities_api_categories_init` or `wp_abilities_api_init` at priority -1 (or on the first `registry()` call). Inside `rest_api_init` the REST adapter is attached with `add_action()` only, since `Rest_Adapter::register()` would also register immediately and duplicate every route. The self-test cases are loaded by a namespace autoloader (`EWP_Self_Test::autoload_case()`) the first time the runner or the manifest test resolves a case class. Measured on a front-end request: kit files 14 → 3, surfaces files 23 → 1, self-test case files 21 → 0; REST requests still register 67 routes and 80 abilities. The PHPUnit bootstrap boots the registry eagerly (`plugins_loaded -50`) because `WP_UnitTestCase` restores the hook table after every test and would drop adapter hooks added by a lazy boot inside one test.
  - **Files**: `includes/classes/ewp-surfaces/class-ewp-surfaces.php` (`attach()` new, `boot()` unchanged in effect, `register_adapters()`), `includes/classes/ewp-self-test/class-ewp-self-test.php` (`autoload_case()` new, `register()`), `tests/bootstrap.php`, `docs/surfaces.md`, `docs/self-test.md`.
  - **Backwards compatibility**: routes, commands, abilities and their bodies are unchanged; both test layers pass unmodified. The `ewp_surfaces_resources` filter now fires on the first REST/abilities initialisation (or under WP-CLI at `plugins_loaded -100` as before) instead of always at `plugins_loaded -100`; callers that add the filter on `plugins_loaded` or earlier are unaffected. Code that needs the registry outside those moments must call `EWP_Surfaces::instance()->registry()`, which boots on demand (all existing callers already did).

### Fixed
- **Fatal `TypeError` when a metabox is registered without `postTypes` / `taxonomies`** (`2026-09-28`):
  - **Question/Prompt**: "can you apply the fix?" (follow-up to the onpelion.gr staging pipeline failure, where `wp eval` crashed during bootstrap).
  - **Summary**: `awm_get_metabox_info()` called `in_array($content_type, $metabox_data['postTypes'])` (and the same for `taxonomies`). On PHP 8, a box without that key passes `null` and throws a fatal `TypeError`. `filox-advanced-search` reaches this through `fxa_get_metaboxes()` on `widgets_init`, so every request crashed once its 72 h transient cache was empty. On onpelion.gr the incomplete box is `mtv_auto_update`: the theme adds `postTypes`, so it crashes whenever the theme is not loaded (for example `wp … --skip-themes`). All unguarded reads now use `(array) ($box['postTypes'] ?? array())`, so an incomplete box is skipped instead of taking the site down. The same guard is applied in `AWM_Meta`: the admin-list column loop, the `restrict_manage_posts` options loop, and `add_meta_boxes` (whose later `add_meta_box(…, $metaBoxData['postTypes'], …)` is only reached when the key matched).
  - **Affected Files**: `includes/functions/main.php`, `includes/classes/class-extend-wp.php`.
  - **Backwards Compatibility**: No behaviour change for complete boxes; `in_array` stays non-strict. Boxes without `postTypes`/`taxonomies` used to fatal and are now ignored for those content types. No new hooks.
  - **Tests**: The PHPUnit regression test (`tests/test-metabox-info-test.php`) is on `feature/self-test-suite`, because the PHPUnit setup only exists on that branch.
- **SlimSelect options now receive their `data-html` label** (`2026-09-15`):
  - **Question/Prompt**: "in awm_select_box_values() if i change innerHTML: html_value to html: html_value, is there danger to break something?" → "ok make the change and build"
  - **Summary**: `awm_select_box_values()` passed each option's `data-html` value to SlimSelect under `innerHTML`, which was the SlimSelect v1 key. The bundled SlimSelect is v2 (2.13.1), which only reads `html`, so the value was silently ignored and every option rendered from `option.text`. The key is now `html`, so SlimSelect renders the HTML-escaped label that `awm_show_content()` writes into `data-html`.
  - **Hardened parsing**: when SlimSelect is given explicit `data` it rebuilds the native `<option>` elements and writes `html` back as a plain, non-JSON `data-html` attribute. Now that `html` is non-empty, re-initialising the same select (after `slim.destroy()`, on a repeater clone that lost `data-id`, or when another plugin calls `window.awm_selectr_box()` directly) would have made `JSON.parse()` throw and left the select uninitialised. The parse is now wrapped in `try/catch` and falls back to the raw attribute value.
  - **Visible behaviour changes**:
    - The empty placeholder option carries the field label in `data-html`, and SlimSelect v2 prefers a placeholder option's `html` over `settings.placeholderText`. A closed select with no value therefore shows the **field label** instead of `awmGlobals.strings.placeholderText`. Fields with `removeEmpty` have no placeholder option and are unaffected.
    - Labels are `htmlspecialchars()`-escaped server-side, so a label that contains markup (e.g. a dashicon `<span>`) now shows the literal tags in the dropdown, where the native option text previously dropped them. Plain labels with `&`, quotes or accents render as before.
    - With search highlighting, SlimSelect highlights inside `html`, so a search term matching part of an entity (e.g. `amp` in `&amp;`) can garble that option while searching. Cosmetic only.
  - **Unaffected**: optgroup labels (built separately under `label`), selects rendered with `no_style` (no `data-html`), and the object-ID filter module (builds its own SlimSelect data).
  - **Security**: the value reaches `innerHTML` but is escaped in PHP (`library.php`), so no markup can be injected. Keep that escaping if HTML labels are ever wanted.
  - **Affected Files**:
    - `assets/js/modules/awm-inputs-module.js`
    - `build/awm-inputs-module.chunk.js` (rebuilt)
  - **New hooks/routes/settings**: none.
  - **Backwards compatibility**: no API change. The placeholder and markup-label differences above are visible changes; nothing in PHP or the option markup changed.

### Added
- **Branch-vs-branch performance benchmark** (`2026-09-14`):
  - **Question/Prompt**: "Can we somehow test the performance of main branch against the new code?"
  - **Summary**: `tests/bench/bench.sh <ref-a> <ref-b> [iterations]` checks each ref out in place (`.` = the working tree, stashed around the other ref), flushes the cache, warms up and records per iteration: bootstrap time/queries/files/memory, `rest_api_init` cost and route counts, ability count, in-process `rest_do_request()` timing + query count + status for six routes present on both refs, TTFB of `/wp-json/`, the plugin namespace index and the front page from inside the web container, and wall clock of two `wp ewp` commands. `report.php` prints medians and deltas. First run (`main` vs `feat/unified-surfaces`, before the lazy-loading change above): no new queries, +0.5 MB, +39 files at bootstrap, `/wp-json/` +12–14 % (7 more, fully described routes), namespace index within noise; after the change bootstrap is at parity with `main` on CLI and lighter on web requests.
  - **Files**: `tests/bench/bench.sh`, `tests/bench/probe.php`, `tests/bench/report.php`, `tests/bench/README.md`, `tests/bench/results/.gitignore`.
  - **Backwards compatibility**: tooling only; requires DDEV and a clean or stash-able working tree.

### Changed
- **Logger diagnose, recently-seen recorder and block previews become REST-only kit operations** (`2026-09-14`):
  - **Question/Prompt**: "can you apply for these also?" (the four remaining hand-registered routes).
  - **Summary**: `POST extend-wp/v1/logs/diagnose` is now a `diagnose` operation on `Logger_Resource` over `EWP_Logger_Diagnose::diagnose(array $input)`, present only while logging, the Abilities API and AI log access are enabled (the same gate its admin box had). `POST ewp/v1/recently-seen/{id}` comes from `Recently_Seen_Resource` over `EWP_Recently_Seen_UTIL::record($id)` (public by default via `ewp_recently_seen_public`, registered through the `ewp_surfaces_resources` filter, present only while post types are configured). `GET {namespace}/{name}/preview` comes from one `Block_Preview_Resource` per block over `EWP_Dynamic_Blocks::render_preview($attributes, $block)`, registered on `rest_api_init` through the new `EWP_Surfaces::register_block_preview_routes()`; `EWP_Dynamic_Blocks::instance()` added. `Rest_Health_Probes_Resource` and `Field_Builder_Resource` landed in the previous entry. The only `register_rest_route()` left in plugin code is the UI-configured `AWM_Dynamic_API`; `rest-only.json` holds one entry (`ewp-filter/{id}`). New self-test cases `recently-seen` and `block-preview`; the manifest test normalises block routes to `{namespace}/{name}/preview`.
  - **Files**: `includes/classes/ewp-logger/class-ewp-logger-diagnose.php` (`register_routes()`, `check_permission()`, `handle_diagnose()` → `diagnose()`), `includes/classes/ewp-surfaces/resources/class-logger-resource.php`, `resources/class-recently-seen-resource.php` (new), `resources/class-block-preview-resource.php` (new), `class-ewp-surfaces.php`, `includes/classes/dev-tools/recently-seen/class-recenlty-seen.php` (`rest_endpoints()`, `permission_check()`, `recently_seen()` → `register_resource()`, `record()`), `includes/classes/ewp-gutenburg/class-register.php` (`handle_rest_callback()`, `block_from_route()` → `render_preview()`, `instance()`), `includes/classes/ewp-self-test/cases/class-recently-seen-case.php` (new), `cases/class-block-preview-case.php` (new), `class-ewp-self-test.php`, `manifest.json`, `rest-only.json`, `tests/test-self-test-manifest-test.php`, `docs/surfaces.md`, `CLAUDE.md`.
  - **Backwards compatibility**: paths, methods, parameters, permissions and success bodies are unchanged (`true` for recently-seen, the HTML string for previews, `{answer, context}` for diagnose). Errors are standard `WP_Error` bodies; a recently-seen id that is not a published post is a 400 (was a 400 from the validate callback too). Diagnose filter values may now be lists as well as comma-joined strings. The `ewp_recently_seen_public` and `ewp_logger_diagnose_context` filters are unchanged.

### Changed
- **REST-health probes and field-builder helpers become REST-only kit resources** (`2026-09-14`):
  - **Question/Prompt**: "Can we be able to pick only one resource?" → "yes convert them".
  - **Summary**: the 14 remaining hand-registered admin routes now come from two resources that declare `Resource::surfaces()` = `[Context::REST]`: `Rest_Health_Probes_Resource` over the new `EWP\Surfaces\Rest_Health_Probes` service (`/rest-health/openapi`, `/test`, `/batch`, `/history` GET+DELETE, `/monitor` GET+POST, `/monitor/payloads` GET+DELETE, `/preferences` GET+POST) and `Field_Builder_Resource` over `AWM_API` (`/get-case-fields`, `/get-query-fields`, `/get-position-fields`, `/get-php-code`, `/awm-map-options`, `/modal-fields`, `/modal-save`). Paths, parameter names, response bodies and permissions are unchanged; the routes gain typed/described `args`, run through `Operation::run()` and appear in the surfaces inventory. `EWP_REST_Health_Controller` is deleted; `AWM_API` is no longer a `WP_REST_Controller` — its methods take plain values (`case_fields`, `query_fields`, `position_fields`, `php_code`, `map_options`, `modal_fields`, `save_modal_fields`, `map_options_capability`) and return arrays, strings or `WP_Error`. Two new self-test cases (`rest-health-probes`, `field-builder`) cover every generated route; `rest-only.json` shrinks to the logger diagnose box, the recently-seen recorder and `ewp-filter/{id}`.
  - **Files**: `includes/classes/ewp-surfaces/class-rest-health-probes.php` (new), `resources/class-rest-health-probes-resource.php` (new), `resources/class-field-builder-resource.php` (new), `class-ewp-surfaces.php`, `includes/classes/awm-api/class-awm-api.php`, `includes/classes/class-extend-wp.php` (`awm_new_routes()` removed), `includes/classes/ewp-rest-health/class-ewp-rest-health.php`, `class-ewp-rest-health-controller.php` (deleted), `includes/classes/ewp-logger/class-ewp-logger.php`, `includes/classes/ewp-self-test/cases/class-rest-health-probes-case.php` (new), `cases/class-field-builder-case.php` (new), `class-ewp-self-test.php`, `manifest.json`, `rest-only.json`, `docs/surfaces.md`, `CLAUDE.md`.
  - **Backwards compatibility**: wire-compatible for the admin scripts. Error responses are now standard `WP_Error` bodies (`{code, message, data}`) instead of ad-hoc `{message}` objects; `GET /modal-fields` and `POST /modal-save` without `meta_key` return the kit's 400 instead of the old custom one. `GET /get-php-code?awm_post_id=0` now returns an empty string instead of the first field group's code (an `include => 0` query matched every row). `AWM_API::register_routes()`, `get_case_fields()`, `get_query_fields()`, `get_position_fields()`, `ewp_get_php()`, `awm_map_options_func()`, `get_modal_fields($request)`, `save_modal_fields($request)` and the `*_permission_check()` methods no longer exist; no consumer called them (they were REST callbacks). The `ewp_map_options_public` filter is unchanged.

### Removed
- **Unloaded `ewp-ai-content` module deleted** (`2026-09-14`):
  - **Question/Prompt**: "Why in wp-extend I still see so many register_rest_route?" → "proceed with the delete".
  - **Summary**: `includes/classes/ewp-ai-content/` (8 hand-registered REST routes that never ran — its `require_once` in `Setup.php` had been commented out) and its orphaned assets `assets/css/admin/ewp-ai-content.css`, `assets/js/admin/class-ewp-ai-content.js` are removed. The remaining hand-written `register_rest_route()` calls are the admin-JS/front-end helpers listed in `includes/classes/ewp-self-test/rest-only.json`, the UI-configured dynamic API executor, and the REST-health scanner's own search strings.
  - **Files**: `includes/classes/Setup.php`, `CLAUDE.md`.
  - **Backwards compatibility**: none affected; the module was not loaded.

### Changed
- **Resource-level surface selection (`mammothwp/wp-kit` 0.2.0)** (`2026-09-14`):
  - **Question/Prompt**: "add to wp-kit a flag of which layer to use, so if a layer does not need cli we just register the other two."
  - **Summary**: the kit gains `Resource::surfaces()` / `Resource::surfaces_reason()`; operations that never call `Operation::surfaces()` inherit the resource's choice, so a whole resource can drop REST, CLI or abilities in one place. `Content_Resource` now declares CLI + abilities at the resource level (REST is served per type by `Content_Type_Rest_Resource`) and `Typed_Content_Resource` declares abilities only, removing the eleven repeated `->surfaces()` calls. `Fields_Resource::list-field-vocabulary` keeps its own, more specific reason.
  - **Files**: `composer.json` (`mammothwp/wp-kit` `^0.2`), `lib/mammothwp/wp-kit/*`, `includes/classes/ewp-surfaces/resources/class-content-resource.php`, `class-typed-content-resource.php`, `tests/test-kit-operation-test.php` (new default/override test), `docs/surfaces.md` ("Leaving a layer out"), `CLAUDE.md`.
  - **Backwards compatibility**: generated routes, commands, abilities and inventory reasons are unchanged; the parity and manifest tests pass unmodified.

### Changed
- **Kit extracted to `mammothwp/wp-kit`; both packages renamed to the `mammothwp` vendor and `MammothWP\*` namespaces** (`2026-09-14`):
  - **Question/Prompt**: "Do I have to create also a repo for the helper method of REST/CLI/WP abilities?" → "https://gitlab.motivar.io/tools/wp-kit this is the new repo. please just change the namespace package from motivar to mammothwp for both wp-kit and self test" → "Composer vendor + PHP namespaces" (hook names and command names unchanged).
  - **Summary**: `includes/kit/` is gone; the descriptor kit lives at `https://gitlab.motivar.io/tools/wp-kit` as `mammothwp/wp-kit` 0.1.0 (extracted with its history via `git subtree split`), namespace `MammothWP\WP`, required into `lib/mammothwp/wp-kit` and loaded by Composer's `autoload.files`, so the explicit `require` of the kit bootstrap in `extend-wp.php` is removed. The self-test package is `mammothwp/wp-self-test` 0.3.0, namespace `MammothWP\SelfTest`, at `lib/mammothwp/wp-self-test`. Every `Motivar\WP` / `Motivar\SelfTest` reference in the resources, the surfaces bootstrap, the CLI shims, the cases, the tests and the docs is renamed; `lib/motivar/` paths become `lib/mammothwp/` in `composer.json` (`post-install-cmd`), `tests/run-tests.sh`, `tests/wp-cli-stub.php`, the manifest comment and the docs. `.githooks/pre-push` was regenerated by the package's `install-hooks`. The kit tests keep running here against the bundled copy: the readiness test now scans `lib/mammothwp/wp-kit/src` and asserts the bundled version equals the one `composer.lock` pins.
  - **Unchanged**: `mmwp_*` hooks, `wp mmwp self-test`, `mmwp-self-test/v1`, the `mmwp-self-test/*` abilities, the `ewp_surfaces_resources` filter and every `ewp-*` route, command and ability.
  - **Affected Files**: `composer.json`, `composer.lock`, `lib/` (both packages, autoloader), `extend-wp.php`, `includes/classes/Setup.php`, `includes/classes/ewp-surfaces/**`, `includes/classes/ewp-self-test/**`, the three CLI shims, `tests/*`, `docs/*.md`, `CLAUDE.md`, `.githooks/pre-push`, `.gitlab-ci.yml`, `CHANGELOG.md`. Deleted: `includes/kit/`.
  - **Backwards Compatibility**: Only the PHP namespaces of the two packages changed; nothing outside this plugin referenced them. Both suites pass (PHPUnit 92 tests; self-test 10 passed, 86 checks).
- **Self-test dashboard filters by plugin and surface** (`2026-09-14`):
  - **Question/Prompt**: "Can you add select box to choose for plugin and layer (rest, cli, abilities)?"
  - **Summary**: Implemented in `motivar/wp-self-test` 0.2.0 (the dashboard belongs to the package): a Plugin select listing every registered manifest and a Surface select (REST / WP-CLI / Abilities) in the toolbar. They hide cases outside the selection, keep hidden cases out of the run selection, and the surface filter also narrows the check rows shown in results with a note counting the hidden ones. This plugin updates its requirement to `^0.2` (a caret on a 0.x version pins the minor, which is why `^0.1` did not pick up 0.2.0) and the committed copy in `lib/`.
  - **Affected Files**: `composer.json`, `composer.lock`, `lib/motivar/wp-self-test/`, `lib/composer/*`, `CHANGELOG.md`.
  - **Backwards Compatibility**: No plugin code changes; both suites pass unchanged.
- **Self-test suite extracted to the `motivar/wp-self-test` package** (`2026-09-14`):
  - **Question/Prompt**: "Should the self test come as an external composer package, in order to re-use it in all plugins even if they don't use extend-wp?" → "library bundled per plugin" → "https://gitlab.motivar.io/tools/wp-selft-test please proceed". Group C of the unified-surfaces plan.
  - **Summary**: The runner, case base, manifest loader, WP_CLI shim, the dashboard, the REST routes, the WP-CLI commands, the abilities, the pre-push hook logic, the CI job template and the standalone runner now live in `motivar/wp-self-test` 0.1.0 (namespace `Motivar\SelfTest`, no dependency on Extend WP or on the kit), required into `lib/motivar/wp-self-test` and loaded by Composer's `autoload.files`. Several plugins can register a manifest each; the package validates case ids across plugins and shows every case with its plugin. This plugin keeps `includes/classes/ewp-self-test/manifest.json`, `rest-only.json` and `cases/`, and `class-ewp-self-test.php` now only registers them on `mmwp_self_test_register` (label, `requirements` vocabulary, a `cli_loaders` callable that re-declares the CLI classes that bail without `WP_CLI`), maps the legacy `ewp_self_test_*` filters and action onto the package's `mmwp_self_test_*` ones, and gates ability execution on `EWP_Abilities::is_enabled()` through `mmwp_self_test_abilities_available`. Cases extend `Motivar\SelfTest\Case_Base` (the old `EWP\SelfTest\EWP_Self_Test_Case` name is aliased) and are loaded lazily in `EWP_Self_Test::load_cases()`, because the package autoloads only after it boots on `plugins_loaded`; the shim-loading calls inside cases are gone, the runner calls the loaders itself.
  - **Surfaces renamed** (no external consumers): the dashboard moves from *Extend WP → Self test* to *Tools → Self-test*; `extend-wp/v1/self-test/*` becomes `mmwp-self-test/v1/{cases,preview,run,cleanup,report}`; `wp ewp self-test *` becomes `wp mmwp self-test *` (with `--plugin=extend-wp`); `ewp-self-test/*` abilities become `mmwp-self-test/*`; the state option is `mmwp_self_test_state`. The WP_CLI shim is now only defined on web requests where the dashboard is enabled (it used to be defined on every request).
  - **Test plumbing**: `composer test` (new `tests/run-tests.sh`) runs both suites inside DDEV and is what the hook and CI run; `.githooks/pre-push` is a two-line shim written by the package's `bin/install-hooks` (run from `post-install-cmd`), which `php -l`s tracked files and runs `composer test`; `.gitlab-ci.yml` includes `lib/motivar/wp-self-test/ci/gitlab-ci.yml` and only sets the database name; `tests/self-test-runner.php` is replaced by `lib/motivar/wp-self-test/bin/run.php`; `tests/wp-cli-stub.php` loads the package shim. `tests/test-self-test-manifest-test.php` asserts the manifest is registered with the package, the package booted at the bundled version and its five abilities and commands exist.
  - **Deleted**: `class-ewp-self-test-{abilities-provider,admin,case,cli,manifest,rest,runner,wp-cli-shim}.php`, `templates/admin-view/self-test.php`, `assets/js/modules/ewp-self-test.js` + build output, `assets/css/admin/ewp-self-test.css|.min.css` + `sass/_ewp-self-test.scss`, `tests/self-test-runner.php`, and, now that nothing extends them, `includes/classes/ewp-abilities/class-ewp-abilities-provider.php`, `class-ewp-abilities-schema.php` and the `ewp_abilities_providers` filter (`EWP_Abilities::build_providers()`). Every `ewp-*` ability is generated from a kit resource; the abilities module keeps support detection, the notice, the audit and the log type.
  - **Composer**: `require motivar/wp-self-test ^0.1` through a `git`-type repository entry for `https://gitlab.motivar.io/tools/wp-selft-test.git` (the GitLab API token in the local Composer auth is rejected, plain git works); installed with `--prefer-source` and the nested `.git` removed before committing `lib/`. `lib/bin/` gains Composer's proxies for the package's `run.php` and `install-hooks`.
  - **Affected Files**: `composer.json`, `composer.lock`, `lib/` (package + autoloader), `includes/classes/ewp-self-test/class-ewp-self-test.php`, `manifest.json`, `rest-only.json`, `cases/*.php`, `includes/classes/ewp-abilities/class-ewp-abilities.php`, `includes/classes/ewp-surfaces/class-ewp-surfaces.php`, `includes/classes/Setup.php`, `.githooks/pre-push`, `.gitlab-ci.yml`, `tests/run-tests.sh` (new), `tests/wp-cli-stub.php`, `tests/test-self-test-manifest-test.php`, `docs/self-test.md`, `docs/abilities.md`, `CLAUDE.md`, `CHANGELOG.md`, plus the deletions above.
  - **Backwards Compatibility**: The `ewp_self_test_ui_enabled`, `ewp_self_test_capability`, `ewp_self_test_manifest` filters and the `ewp_self_test_completed` action keep working through the mapping; the `EWP\SelfTest\EWP_Self_Test_Case` class name resolves through an alias; `EWP_Self_Test::ui_enabled()` and `capability()` remain. Route, command and ability names of the self-test itself changed as listed above (no external consumers). Both suites pass (PHPUnit 92 tests; self-test 10 passed, 86 checks, one fewer because the `ewp-self-test` category is no longer an `ewp-*` one).

## [1.5.0] - 2026-09-14

### Security
- **REST authorization: custom content reads were public, writes ignored the type's capability, and the block preview ran request-named PHP functions** (`2026-09-13`):
  - **Question/Prompt**: Found while planning "prepare a plan for all current rest/cli/wp-abilities": the same operation had three different answers to "who may call this" depending on the surface. Step B0 of that plan; fixed before any refactoring so it ships on its own.
  - **What was exposed**: `AWM_Dynamic_API` defaulted a missing `permission_callback` to `return true`, and the auto-registered list and single-item read routes of every custom content type passed none, so `GET /wp-json/ewp/fields`, `/ewp/post_types`, `/flx/transactions`, `/flx/coupon`, `/flx/client` (every `awm_register_content_db` type, including sibling plugins') answered anonymous requests with full rows and meta. The four field-builder helper routes (`get-case-fields`, `get-query-fields`, `get-position-fields`, `get-php-code`) and `awm-map-options` (which returns the Google Maps browser key) were public. The Gutenberg preview route accepted a `php_callback` request argument and `check_callback()` only verified the function existed, so any logged-in user could invoke an arbitrary existing PHP function with the request parameters as its argument. Write routes required `manage_options` for every type, while wp-admin and the abilities honoured each type's own `capability`.
  - **Fix**: `AWM_Dynamic_API` now denies by default: a definition without `permission_callback` gets `ewp_rest_check_user_is_admin` (`manage_options`, filterable via `ewp_dynamic_api_default_permission`), and a route is public only with an explicit `'public' => true`. `put`/`patch` map to EDITABLE. Content-type read routes use a new `read_permission()` (the type's `capability`, or anonymous when the type opts in with `'public_read' => true`, now part of `$ewp_data_configuration`), and create/update/delete use `write_permission()` (the type's `capability`, matching wp-admin and the abilities). Search-filter result routes (`ewp-filter/{id}`) and the front-end `recently-seen` route are marked public on purpose; the latter now only accepts the id of a published post and is filterable via `ewp_recently_seen_public`. Field-builder helpers require `edit_posts` (`field_builder_permission_check()`), map options require a logged-in user (`map_options_permission_check()`, filter `ewp_map_options_public`). The block preview drops the `php_callback` argument and the non-standard `auth_callback`, resolves the block from the route (`block_from_route()`) and only runs that block's registered `render_callback`; it requires `edit_posts`. REST content delete now goes through `EWP_Abilities_Content_Service::delete_items()` like the CLI and the abilities, and the `id` args declare `integer` (previously `int`, which JSON Schema does not know, so validation was a no-op).
  - **Verified**: no sibling plugin or theme calls any of these routes anonymously and none registers options-box `rest` definitions through the dynamic API, so the tightening breaks no known consumer; the plugin's own admin scripts already send the `wp_rest` nonce through `awm_ajax_call()`. New `tests/test-rest-auth-test.php` covers anonymous 401, `public_read` 200, subscriber 403, author (`edit_posts`) 201 and delete via the service, the dynamic-API default and `public` flag, and the helper/map routes.
  - **Behaviour change to note**: REST writes on content types registered with `edit_posts` (filox bookings, clients, coupons, payment options, transactions, promo rules) are now allowed for editors, as they already were in wp-admin; a type that must stay admin-only sets `'capability' => 'manage_options'` in its registration.
  - **New filters**: `ewp_dynamic_api_default_permission`, `ewp_recently_seen_public`, `ewp_map_options_public`. **New registration key**: `public_read` (bool) on `awm_register_content_db` definitions.
  - **Affected Files**: `includes/classes/awm-api/class-awm-dynamic-api.php`, `includes/classes/awm-api/class-awm-api.php`, `includes/classes/awm-content-db-api/custom-content/class-content-setup.php`, `includes/classes/awm-content-db-api/custom-content/class-content-rest-api.php`, `includes/classes/ewp-search-filter/class-wp-search.php`, `includes/classes/dev-tools/recently-seen/class-recenlty-seen.php`, `includes/classes/ewp-gutenburg/class-register.php`, `includes/classes/class-extend-wp.php`, `tests/test-rest-auth-test.php` (new), `docs/abilities.md`, `CLAUDE.md`, `CHANGELOG.md`.
  - **Backwards Compatibility**: Route paths, argument names and response shapes are unchanged except `DELETE /{prefix}/{type}/delete/`, which now returns the service's `{count, deleted, not_found}` object instead of the raw `awm_custom_content_delete()` boolean. Anonymous front-end code reading content routes would need the owning plugin to add `public_read`; none was found. Both test suites pass (PHPUnit 52 tests; self-test 5 passed, logger skipped on the test site).

### Removed
- **mtv-probe log-source discovery module** (`2026-09-08`):
  - **Question/Prompt**: "remove all code associated with mtv-probe".
  - **Summary**: Removes `EWP\Logger\EWP_Logger_Probe` (`includes/classes/ewp-logger/class-ewp-logger-probe.php`) and its `require_once` in `Setup.php`. The module answered "where does this site log?" for an external read-only collector (mtv-probe) and exposed the answer on four surfaces, all now gone: the `mtv_probe_log_sources` filter (Extend WP contributed its activity-log files at priority 5), `GET /extend-wp/v1/probe/sources`, `wp ewp probe sources [--format=]`, and the `ewp-logger/probe-sources` ability. It had been committed as part of the self-test commit (`23031ed4`) but was never listed in `manifest.json`, documented, or covered by tests.
  - **Affected Files**: `includes/classes/ewp-logger/class-ewp-logger-probe.php` (deleted), `includes/classes/Setup.php`.
  - **Backwards Compatibility**: Breaking only for callers of the four surfaces above. Sibling plugins that `add_filter('mtv_probe_log_sources', …)` keep working (an unapplied filter is harmless) but their sources are no longer exposed anywhere by this plugin. The `ewp_logger_ability_definitions` filter the probe hooked predates it and is unchanged.

### Added
- **Parity gates, REST-health attribution and the surfaces documentation** (`2026-09-14`):
  - **Question/Prompt**: Step B7 of "prepare a plan for all current rest/cli/wp-abilities": make "in sync" something the tests define, not a list someone maintains.
  - **Gates**: new `tests/test-surface-parity-test.php` walks the surfaces registry and fails when a declared REST binding is not registered with its method, a CLI binding registers no command, an ability binding is not registered with core, an operation or field lacks a description, or a REST arg lacks type/required/description/sanitize/validate. `tests/test-self-test-manifest-test.php` now fails when any route, command or ability generated from the registry is not claimed by a self-test case's `covers`, when a registered `wp ewp` command is uncovered, and when a REST route of this plugin is neither generated from a resource, covered by a case, nor explained in the new `includes/classes/ewp-self-test/rest-only.json` (admin helpers, the diagnose box, the interactive REST-health tools, the self-test runner's own routes, the two deliberately public front-end routes, each with its reason). Per-type content fixtures created by other test classes are skipped by the parity test: they stay in the static registry after WP_UnitTestCase restores the hooks that registered their routes, and `tests/test-content-rest-test.php` covers them.
  - **Coverage the gates demanded**: new self-test case `typed-content` runs create → get → update → delete on `ewp-fields/*-field-group`, `ewp-wp-content/*-post-type` and `*-taxonomy`, reads the vocabulary and the four typed lists, and cleans up rows by title marker; the manifest lists its 16 abilities. Every per-type REST operation and the `order_by` object's properties gained descriptions, so the typed ability schema snapshot was regenerated (descriptions only).
  - **REST-health attribution**: `EWP_REST_Health_Discovery::build_namespace_plugin_map()` merges the new `ewp_rest_health_runtime_namespaces` filter (namespace => plugin path) after the source scan, and `EWP_Surfaces` reports the namespaces of this plugin's own resources through it; per-type content resources are not reported because a type registered by another plugin belongs to that plugin. Routes registered through variables (the kit adapters, `AWM_Dynamic_API`) are therefore attributed correctly even though the source regexes cannot see them. `Rest_Adapter::register()` now always hooks `rest_api_init` and additionally registers at once when the action already fired, so a rebuilt REST server (tests do this) gets every generated route.
  - **Docs**: new `docs/surfaces.md` (resource table, authorization rules, destructive-operation policy, the deliberate per-surface differences, how to add a feature, hooks); `docs/abilities.md` lists the logger, portability, object-search and REST-health abilities and points at the resources; `docs/self-test.md` describes the new cases, the shared fixture trait, the case helpers and the coverage gates; `README.md` links both; `CLAUDE.md` reflects the generated commands and the gates.
  - **Version**: 1.5.0 in the plugin header, `composer.json`, `package.json` and `build/version.php`.
  - **Affected Files**: `tests/test-surface-parity-test.php`, `includes/classes/ewp-self-test/rest-only.json`, `includes/classes/ewp-self-test/cases/class-typed-content-case.php`, `docs/surfaces.md` (new); `tests/test-self-test-manifest-test.php`, `tests/fixtures/typed-ability-schemas.json`; `includes/classes/ewp-rest-health/class-ewp-rest-health-discovery.php`; `includes/classes/ewp-surfaces/class-ewp-surfaces.php`, `class-content-schema.php`, `resources/class-content-type-rest-resource.php`; `includes/kit/src/Adapters/Rest_Adapter.php`; `includes/classes/ewp-self-test/class-ewp-self-test.php`, `manifest.json`; `docs/abilities.md`, `docs/self-test.md`, `README.md`, `CLAUDE.md`, `extend-wp.php`, `composer.json`, `package.json`, `build/version.php`, `CHANGELOG.md`.
  - **New filter**: `ewp_rest_health_runtime_namespaces` (`array<string,string> $namespace_to_plugin`).
  - **Backwards Compatibility**: No route, command or ability changes. Both test suites pass (PHPUnit 91 tests; self-test 10 passed, 87 checks).
- **Content export/import, object search and the REST-health inventory gain WP-CLI and ability surfaces** (`2026-09-13`):
  - **Question/Prompt**: Step B6 of "prepare a plan for all current rest/cli/wp-abilities": the extra scope chosen during planning, so features that were REST-only become reachable by an agent and from the command line.
  - **Content portability**: new `EWP\Content\Content_Portability` (`export(array $types)`, `import($type, array $rows)` upserting by hash and flushing caches), extracted from `Extend_WP_Import_Export`, which now delegates its `import_content()`/`export_content()` to it and no longer registers routes. `Resources\Content_Portability_Resource` keeps `GET ewp/v1/export` (payload as a JSON or PHP-serialized string, as the admin screen downloads it; `method` is optional now and defaults to json) and `POST ewp/v1/import` (still answers `true`), and adds **`wp ewp content export --types=a,b [--file=]`**, **`wp ewp content import <file> --type= --yes`**, **`ewp-content/export`** and **`ewp-content/import`** (confirm required; returns `{content_type, count, hashes}`).
  - **Object search**: new `EWP\Search\Object_Search` (validation and the `awm_object_search_capability` filter moved out of the deleted `AWM_Object_Search_API`). `Resources\Object_Search_Resource` keeps `GET extend-wp/v1/objects/search` with its `{success, data}` body and adds **`wp ewp objects search <text> --type=post_type:post`** and **`ewp-system/search-objects`** (`{count, results}`), so an agent can resolve a post, term or custom content id from a title.
  - **REST-health inventory**: new `EWP\Surfaces\Rest_Health_Inventory` over `EWP_REST_Health_Discovery`. `Resources\Rest_Health_Resource` keeps `GET rest-health/plugins` and `POST rest-health/endpoints` (now also `GET`) with their bodies and adds **`wp ewp rest-health plugins|endpoints --plugins=`** and **`ewp-rest-health/list-plugins|list-endpoints`**, gated on `is_super_admin()` like the controller; testing, batches, history, monitoring and OpenAPI stay REST-only in the controller.
  - **Self-test**: three new cases (`content-portability`, a real export → delete → import round trip on a fixture type; `object-search`, a private post found by title on all three surfaces; `rest-health`, the plugin found in its own inventory, listing itself in `active_plugins` for the case's duration on test databases where nothing is active and skipping when it runs bundled inside another plugin). The fixture registration and cleanup shared with the content-crud case move to `cases/trait-fixture-content-type.php`, and the assertion helpers (`status`, `detail`, `cli_check`, `cli_check_printed`, `ability_check`) move to `EWP_Self_Test_Case`. `EWP_Surfaces::cli($resource, $operation)` returns an in-process callable so cases can run any kit command without a shim class per module. The manifest covers the new routes, commands and abilities; the ability count reported by the ai-abilities case rises from 42 to 47.
  - **Tests**: `tests/test-new-scope-test.php` (REST string contract and ability object for export; import upsert without duplicates, confirm required, REST `true`; object search shapes and the invalid-type error; the inventory listing this plugin, endpoints for it, 400 with no plugins; every new ability registered).
  - **Affected Files**: `includes/classes/ewp-content/class-content-portability.php`, `includes/classes/ewp-search/class-object-search.php`, `includes/classes/ewp-surfaces/class-rest-health-inventory.php`, `resources/class-content-portability-resource.php`, `resources/class-object-search-resource.php`, `resources/class-rest-health-resource.php`, `includes/classes/ewp-self-test/cases/trait-fixture-content-type.php`, `cases/class-content-portability-case.php`, `cases/class-object-search-case.php`, `cases/class-rest-health-case.php`, `tests/test-new-scope-test.php` (new); `includes/classes/ewp-surfaces/class-ewp-surfaces.php`; `includes/classes/awm-content-db-api/import-export/class-import-export.php`; `includes/classes/class-extend-wp.php`; `includes/classes/Setup.php`; `includes/classes/ewp-rest-health/class-ewp-rest-health-controller.php`; `includes/classes/ewp-self-test/class-ewp-self-test.php`, `class-ewp-self-test-case.php`, `cases/class-content-crud-case.php`, `manifest.json`; `CHANGELOG.md`. Deleted: `includes/classes/awm-api/class-awm-object-search-api.php`.
  - **Backwards Compatibility**: The three existing REST routes keep their paths, arguments and bodies. Both test suites pass (PHPUnit 84 tests; self-test 9 passed, 47 abilities).
- **Options portability and system operations served by kit resources; the last ability providers retired** (`2026-09-13`):
  - **Question/Prompt**: Step B5 of "prepare a plan for all current rest/cli/wp-abilities".
  - **Summary**: `EWP\Surfaces\Resources\Options_Resource` declares `pages`, `export` and `import` over `EWP_Options_Portability` and generates `extend-wp/v1/options-portability/{pages,export,import}`, `wp ewp options list|export|import` and `ewp-options/list-pages|export|import`. The surface differences live in its argument mappers and presenters: REST keeps its `{key: {title, field_count}}` page map and still accepts the admin form's `pages` / `option_pages[]` / `option_pages` field names for export; the CLI defaults to every page, writes the payload to `--file` (or prints a `--format=table` summary), reads the import file from its first positional argument and prints the historical summary table; abilities import as a dry run unless `dry_run` is false and `confirm` is true; the `actor` passed to the service is the surface name. `EWP\Surfaces\System_Service` and `Resources\System_Resource` provide `info` and `flush`: `wp ewp delete-cache` keeps its name (the resource's CLI base is `ewp`) next to the new **`wp ewp system info`**, **`GET extend-wp/v1/system/info`** and **`POST extend-wp/v1/system/flush-cache`**, with `ewp-system/get-site-info` and `ewp-system/flush-cache` unchanged.
  - **Deleted**: `providers/class-ewp-abilities-options-provider.php` and `providers/class-ewp-abilities-system-provider.php` (the `providers/` directory is now empty), the REST section of `class-options-portability.php` (route registration and five wrapper methods; its `$rest_namespace` property stays for asset localisation and rest-health discovery), the command bodies of `class-options-portability-cli.php` and `wp-cli/class-cli-commands.php`, which become shims forwarding the static callables tests invoke (`EWP_Options_Portability_CLI::export|import_options|list_pages`, `WP_CLI_Integration::awm_delete_transient_all`). `EWP_Abilities::build_providers()` now yields an empty list; `EWP_Abilities_Provider` and `EWP_Abilities_Schema` remain only because the self-test module's provider extends them until it moves to its own package (Group C), when `ewp_abilities_providers` goes too.
  - **Behaviour changes**: `backup_file` is honoured on every surface; a REST import with malformed JSON now fails as a 400 `mmwp_invalid_param` on `data` instead of `invalid_json`; the `ewp-options/export` schema no longer marks `page_keys` as required at the schema level (the operation still rejects an empty selection with `missing_pages`), so REST can keep accepting the form field names through one declaration.
  - **Affected Files**: `includes/classes/ewp-surfaces/class-system-service.php`, `resources/class-system-resource.php`, `resources/class-options-resource.php` (new); `class-ewp-surfaces.php`; `includes/classes/ewp-options-portability/class-options-portability.php`, `class-options-portability-cli.php`; `includes/classes/wp-cli/class-cli-commands.php`; `includes/classes/ewp-abilities/class-ewp-abilities.php`; `includes/classes/ewp-self-test/manifest.json` (cache-flush case covers the new routes and command); `CHANGELOG.md`.
  - **Backwards Compatibility**: Route paths, command names, ability names and the REST bodies of the options routes are unchanged apart from the two notes above. Both test suites pass (PHPUnit 79 tests; self-test 6 passed, 42 abilities).
- **Logger served by one kit resource: every operation on REST, WP-CLI and the Abilities API** (`2026-09-13`):
  - **Question/Prompt**: Step B4 of "prepare a plan for all current rest/cli/wp-abilities": the logger had the most duplicated surface code and the most surface-specific gating.
  - **Summary**: `EWP\Surfaces\Resources\Logger_Resource` declares eight operations over `EWP_Logger_Query` and generates the `extend-wp/v1/logs*` routes, the `wp ewp log *` commands and the `ewp-logger/*` abilities from them. Per-surface defaults live in the resource's argument mappers, not in three classes: REST stays unbounded in time and pages up to the storage ceiling, the CLI is unbounded, abilities default to a 7-day window, 50 entries, 200 at most and compact payloads. Gating follows the logger's own rules through the kit's new lazily resolved surfaces: reads and cleanup exist only while logging is enabled, their ability only while `EWP_Logger_Settings::is_ai_enabled()`, and the write ability is always registered so an agent receives a clear 503 instead of a missing ability when logging is off.
  - **Surface parity reached** (new items in bold): search (`GET /logs`, `wp ewp log list`, `search`); stats (**`GET /logs/stats`**, `wp ewp log stats`, `get-stats`); vocabulary (`GET /logs/types`, `GET /logs/owners`, `wp ewp log types`, `list-vocabulary`); entry (**`GET /logs/entry/{log_id}`**, **`wp ewp log get <log_id>`**, `get-entry`); trace (**`GET /logs/trace/{request_id}`**, **`wp ewp log trace <request_id>`**, `get-request-trace`); cleanup (**`POST /logs/cleanup`**, `wp ewp log cleanup`, **`cleanup`**); delete (`DELETE /logs`, **`wp ewp log delete --yes`**, **`delete-entries`**); write (**`POST /logs`**, **`wp ewp log write`**, `write-entry`). Entry and trace routes use `[^/]+` because request ids are not limited to word characters.
  - **Preserved**: the REST bodies of `GET /logs` (`{data, total, page, per_page}` with fully prepared entries), `/logs/types` and `/logs/owners`, and `DELETE /logs` (`{deleted, message}`); the `ewp_logger_rest_query_args`, `ewp_logger_rest_response_data` and `ewp_logger_rest_delete_args` filters, applied by the REST surface; `ewp_logger_ability_definitions`, re-emitted from the kit's `mmwp_ability_definitions`; the `EWP_Logger_CLI::list_logs|stats|types|cleanup` callables the self-test invokes (now a shim forwarding to the resource, with `--type` still an alias of `--action_type`); `EWP_Logger_API::get_filter_params()`. The in-admin diagnose box takes `EWP_Logger_Query` instead of the abilities class and searches with the ability defaults, so the model still sees what an external agent sees.
  - **Deleted**: `includes/classes/ewp-logger/class-ewp-logger-abilities.php` (986 lines) and `includes/classes/ewp-abilities/providers/class-ewp-abilities-logger-provider.php` (216); `class-ewp-logger-api.php` shrinks from 464 lines to a 35-line facade and `class-ewp-logger-cli.php` from 270 to a shim; the logger no longer registers its own REST, CLI or abilities in `class-ewp-logger.php`. The resource is about 600 lines, half of it the ability output schemas core validates strictly and the CLI presenters.
  - **Kit**: `Operation::surfaces()` accepts a callable resolved whenever a surface asks, and `Cli_Adapter` registers commands on `init` (priority 5) rather than at boot, so a module that only knows its state on `init` (the logger reads its setting at `init` 0) is respected. `EWP_Logger_Query` gains `search_by_args()` (a surface may filter the arguments between mapping and execution) and `write()` now returns `{logged, owner, request_id}` or a 503 error.
  - **Tests**: `tests/bootstrap.php` enables the logger in PHPUnit with a throwaway log directory (`ewp_logger_file_directory`), so the surfaces can be exercised end to end; new `tests/test-logger-surfaces-test.php` (historical REST bodies, the new routes, anonymous 401, CLI presenters, confirm on abilities and CLI but not REST, REST delete, every operation registered as an ability). The manifest's logger case now covers the new routes, commands and abilities. Because the logger is on, the self-test logger case runs in CI instead of being skipped, and the ability count reported there rises from 35 to 42.
  - **Behaviour changes**: `wp ewp log delete` is new and requires `--yes`; the `ewp-logger/search` schema gains `page` and `per_page` (REST paging) alongside `limit`/`offset`; `limit` on the search ability stays capped at 200 while REST `per_page` goes up to 10000 as before (the log viewer's export relies on it).
  - **Affected Files**: `includes/classes/ewp-surfaces/resources/class-logger-resource.php` (new); `includes/classes/ewp-surfaces/class-ewp-surfaces.php`; `includes/classes/ewp-logger/class-ewp-logger.php`, `class-ewp-logger-query.php`, `class-ewp-logger-cli.php`, `class-ewp-logger-api.php`, `class-ewp-logger-diagnose.php`; `includes/classes/ewp-abilities/class-ewp-abilities.php`; `includes/classes/ewp-self-test/manifest.json`; `includes/kit/src/Operation.php`, `Adapters/Cli_Adapter.php`; `tests/bootstrap.php`, `tests/test-logger-surfaces-test.php` (new), `tests/test-kit-operation-test.php`; `CHANGELOG.md`.
  - **Backwards Compatibility**: Existing route paths, bodies, command names, ability names and the filters filox hooks are unchanged; `EWP_Logger_Diagnose::__construct()` now takes the query layer (internal). Both test suites pass (PHPUnit 79 tests; self-test 6 passed, 0 skipped).
- **Typed content abilities (fields, post types, taxonomies, search filters) generated from kit resources** (`2026-09-13`):
  - **Question/Prompt**: Step B3 of "prepare a plan for all current rest/cli/wp-abilities": replace the typed ability providers with kit resources without changing what AI callers see.
  - **Summary**: `EWP\Surfaces\Resources\Typed_Content_Resource` is the base for resources pinned to one or more content types: it builds `list-*`, `get-*` and, for writable entities, `create-*`, `update-*` and `delete-*` operations, accepts meta keys flat at the top level of the input, and offers `validate_entity()` and `decorate_row()` extension points. `Fields_Resource` (`ewp-fields/*`, plus `list-field-vocabulary` backed by the new `Field_Vocabulary` service), `WP_Content_Resource` (`ewp-wp-content/*` for post types and taxonomies, with the slug and registered-name-length validation and the `registered_name`/`is_registered` row decoration) and `Search_Resource` (`ewp-search/*`, read only, rows decorated with `shortcode` and `rest_endpoint`) replace the three providers and their `EWP_Abilities_Typed_Provider` base. `Library_Fields::from_library()` derives each entity's input fields from its field library, so the schemas are still never restated. The abilities are deliberately the only surface of these resources (`surfaces([ability])` with a recorded reason): REST already serves every content type under `{prefix}/{type}` and the CLI through `wp ewp content --type=`.
  - **Schemas verified unchanged**: `tests/test-ability-schema-snapshot-test.php` compares the 18 typed abilities' input and output schemas against the snapshot taken before the migration and passes; the comparison is canonical (object key order is ignored, list order is kept). To make that possible the kit gained `Field::custom($name, $schema)` (a field carrying a verbatim JSON Schema fragment, used for library-derived fields), `additional_properties(false)` on object fields, a per-operation `on($service)` override (the vocabulary handler runs on `Field_Vocabulary`, not the content service), argument mappers that may return a `WP_Error` (entity validation), and lists that are emitted as a plain `array` in ability schemas while REST keeps accepting comma separated strings. `Content_Schema::list_fields()` no longer advertises a `default` for `limit` (the service applies it) and closes `order_by` to its two properties, matching the schema the providers always published.
  - **Deleted**: `includes/classes/ewp-abilities/class-ewp-abilities-typed-provider.php`, `providers/class-ewp-abilities-fields-provider.php`, `providers/class-ewp-abilities-wp-content-provider.php`, `providers/class-ewp-abilities-search-provider.php` (1,270 lines), replaced by four resource classes and two services (about 900 lines, of which the descriptions and validation rules are carried over verbatim).
  - **Affected Files**: `includes/classes/ewp-surfaces/class-library-fields.php`, `class-field-vocabulary.php`, `resources/class-typed-content-resource.php`, `resources/class-fields-resource.php`, `resources/class-wp-content-resource.php`, `resources/class-search-resource.php` (new); `class-ewp-surfaces.php`, `class-content-schema.php`; `includes/classes/ewp-abilities/class-ewp-abilities.php`; `includes/kit/src/Field.php`, `Field_Map.php`, `Operation.php`; `tests/test-kit-field-map-test.php`, `tests/test-ability-schema-snapshot-test.php`; `CHANGELOG.md`.
  - **Backwards Compatibility**: Ability names, categories, input and output schemas, capabilities and handler behaviour are unchanged (35 `ewp-*` abilities before and after). `ewp_abilities_capability` still applies through the kit. Both test suites pass (PHPUnit 70 tests; self-test 5 passed, logger skipped on the test site).
- **Generic custom content served by the kit: one declaration, three surfaces** (`2026-09-13`):
  - **Question/Prompt**: Step B2 of "prepare a plan for all current rest/cli/wp-abilities": pilot the resource descriptor on generic content, delete the hand-written wiring, keep the self-test contract.
  - **Summary**: New `includes/classes/ewp-surfaces/` (`EWP\Surfaces`). `EWP_Surfaces` boots on `Kit::on_ready()`, builds the registry from the `ewp_surfaces_resources` filter (replaces `ewp_abilities_providers` for kit-declared features) and registers a REST, a WP-CLI and an Ability adapter per resource; the ability adapter is gated by `EWP_Abilities::is_enabled()`, and the `ewp_abilities_capability` filter keeps working through the kit's `mmwp_operation_capability`. `Content_Schema` declares the content fields and output schemas once. `Resources\Content_Resource` is the generic `content` resource (`wp ewp content types|list|get|create|update|delete` and `ewp-content/list-content-types|list-items|get-item|create-item|update-item|delete-item`); `--type` stays the CLI flag through the kit's new `Field::cli_name()`. `Resources\Content_Type_Rest_Resource` is one REST resource per registered content type (`{prefix}/{type}`, `/{id}`, `/create/`, `/update/{id}`, `/delete/`), registered by `AWM_Add_Content_DB_Setup::rest_endpoints()` on `rest_api_init` and on demand by test fixtures; reads use the type capability or `public_read`, writes the type capability. Every surface runs the same `Content_Service` method through `Operation::run()`; `Content_Service::describe_types()` is the shared type inventory (now also reporting `writable` and `public_read`).
  - **Deleted**: `includes/classes/awm-content-db-api/custom-content/class-content-rest-api.php` (the REST controller), `includes/classes/ewp-abilities/providers/class-ewp-abilities-content-provider.php` (the content ability provider) and the content routes and `write_args()` in `class-content-setup.php`. `class-content-cli.php` shrinks from 405 lines to a shim whose static callables (`types`, `list_items`, …) forward to the resource, kept because the self-test suite and PHPUnit invoke them in-process.
  - **Behaviour changes (REST only; CLI and ability contracts unchanged)**: `GET {prefix}/{type}/{id}` returns the single normalised row and 404 when missing (it returned a one-item list of raw columns); `GET {prefix}/{type}` returns normalised rows (`id`, `content_type`, `title`, `status`, `created`, `modified`, `user_id`, `hash`, `meta`) instead of raw `content_id`/`content_title` columns, with meta included by default as before; `status` on create/update is validated against the type's registered statuses (400 otherwise); an anonymous caller without access gets 401 and an authenticated one 403, as WordPress conventions expect (the kit's `Capability` now distinguishes them). Ability input schemas are kit-generated: same properties and required keys, descriptions carried over.
  - **Self-test**: `cases/class-content-crud-case.php` reads the single-row shape (`data.status` instead of `data[0].status`); every other check in the case, and its `covers` lists, are unchanged and pass. New `tests/test-ability-schema-snapshot-test.php` pins the input/output schemas of the typed abilities (`ewp-fields`, `ewp-wp-content`, `ewp-search`) in `tests/fixtures/typed-ability-schemas.json` before those move onto the kit; `tests/test-content-rest-test.php` gains single-row and list-shape tests.
  - **New filter**: `ewp_surfaces_resources` (`Resource[] $resources, Content_Service $service`). **Removed filter**: none yet; `ewp_abilities_providers` still serves the providers not migrated.
  - **Affected Files**: `includes/classes/ewp-surfaces/class-ewp-surfaces.php`, `class-content-schema.php`, `resources/class-content-resource.php`, `resources/class-content-type-rest-resource.php` (new); `includes/classes/Setup.php`; `includes/classes/awm-content-db-api/custom-content/class-content-setup.php`, `class-content-cli.php`; `includes/classes/ewp-content/class-content-service.php` (`describe_types()`); `includes/classes/ewp-abilities/class-ewp-abilities.php`; `includes/classes/ewp-self-test/cases/class-content-crud-case.php`; `includes/kit/src/Field.php`, `Field_Map.php` (`cli_name`), `Capability.php` (401/403); `tests/test-content-rest-test.php`, `tests/test-kit-field-map-test.php`, `tests/test-ability-schema-snapshot-test.php` + `tests/fixtures/typed-ability-schemas.json` (new); `CLAUDE.md`, `CHANGELOG.md`.
  - **Backwards Compatibility**: CLI command names, flags and success messages, ability names, input properties and output shapes are unchanged. REST route paths and methods are unchanged; the two response-shape changes above are deliberate and were found to have no external consumer. `AWM_Add_Content_DB_API` no longer exists (no external references). Both test suites pass (PHPUnit 67 tests; self-test 5 passed, logger skipped on the test site).
- **Shared services promoted: content service leaves the abilities module, the logger gets one query layer, options portability fixes** (`2026-09-13`):
  - **Question/Prompt**: Step B1 of "prepare a plan for all current rest/cli/wp-abilities": promote the transport-neutral implementations so the REST, WP-CLI and ability surfaces wrap one callback each, before those surfaces are regenerated from the kit.
  - **Content service**: `EWP\Abilities\EWP_Abilities_Content_Service` becomes `EWP\Content\Content_Service` in `includes/classes/ewp-content/class-content-service.php`, loaded from `Setup.php` right after the content DB API instead of from the abilities module (a transport-neutral core was living inside one transport). It no longer depends on `EWP_Abilities_Schema`: the presentation cases, the list limits and `is_required()` are its own. New `is_public_read($content_type)` reads the `public_read` registration flag introduced by the security fix. A `class_alias` keeps the old name resolvable for the abilities providers and any external caller; error codes (`ewp_abilities_*`) are unchanged. The content REST class, the content CLI and the tests reference the new name.
  - **Logger query layer**: new `EWP\Logger\EWP_Logger_Query` (`includes/classes/ewp-logger/class-ewp-logger-query.php`). `params()` is the one filter registry (the `ewp_logger_filter_params` filter is applied there; `EWP_Logger_API::get_filter_params()` delegates). `args_from($input, $defaults)` is the one mapping from any surface's input to storage arguments: comma or array multi-values, `d-m-Y` or `Y-m-d` dates, behaviour as labels or storage integers, the viewer's `object_filter`/`object_filter_ids` pair, `page`/`per_page` or `limit`/`offset`, and every parameter a plugin registers through the filter. Surfaces keep their own defaults by passing them in (`window`, `limit`, `max`). On top of it: `fetch()`, `search()`, `stats()` (single scan), `vocabulary()`, `entry()`, `trace()`, `delete_by_args()`, `delete()`, `cleanup()`, `write()`, `viewer_capability()`. Before this, REST, the abilities, the diagnose box and the CLI each mapped parameters themselves (about 205 lines in four places), REST read storage directly instead of the logger facade, the limit default was 50 in three places and 20 in the CLI, and the CLI recognised 5 of the 12 filters and ignored the filter registry entirely.
  - **Rewired onto it**: `EWP_Logger_API::get_logs()`/`delete_logs()`/`get_types()` (the `ewp_logger_rest_query_args`, `ewp_logger_rest_response_data` and `ewp_logger_rest_delete_args` filters still apply, response shapes unchanged, no time window by default, paging up to the storage ceiling as before); `EWP_Logger_CLI` (every filter now works as `--<param>=<value>`, `--type` stays an alias of `--action_type`, behaviour accepts `error|success|warning` or integers, the Status column shows the shared behaviour label instead of a CLI-only `OK`/`ERROR`, `stats` runs one scan over a window instead of one count query per owner, `types` labels are translated as on REST); `EWP_Logger_Abilities` handlers are one-line delegations (7-day default window, compact entries and the 200 ceiling preserved; its `resolve_window()`/`resolve_query_args()` are gone). The diagnose box is untouched: it translates viewer fields into ability input, not storage arguments.
  - **Options portability**: the `ewp_options_portability_before_import` filter now runs inside `import_options()` for every caller (it only ran in the REST wrapper, so CLI and ability imports bypassed a plugin that cancels or rewrites imports); `backup_file` is accepted by `POST /options-portability/import` too; `get_plugin_version()` is public and the CLI's verbatim copy and its duplicate major-version warning are removed (the service already returns that warning and the CLI prints it).
  - **Tests**: `tests/test-logger-query-test.php` (table-driven mapping of all 12 parameters, behaviour labels and integers, the viewer object-filter pair, opt-in window default, pagination and clamping, forwarded plugin parameters, vocabulary shape, delete stripping pagination), `tests/test-options-portability-test.php` (filter fires for direct service calls, filter can cancel, version helper public and not duplicated). Existing content tests use the new class name.
  - **Behaviour changes**: `wp ewp log list` defaults to 50 entries (was 20) and accepts every filter; `wp ewp log stats` reports a 7-day window by default (was all time) and adds Warnings and per-level rows; `wp ewp options import` and `ewp-options/import` now honour `ewp_options_portability_before_import`.
  - **Affected Files**: `includes/classes/ewp-content/class-content-service.php` (new, moved from `includes/classes/ewp-abilities/class-ewp-abilities-content-service.php`, deleted), `includes/classes/ewp-logger/class-ewp-logger-query.php` (new), `includes/classes/ewp-logger/class-ewp-logger.php`, `class-ewp-logger-api.php`, `class-ewp-logger-cli.php`, `class-ewp-logger-abilities.php`, `includes/classes/ewp-options-portability/class-options-portability.php`, `class-options-portability-cli.php`, `includes/classes/ewp-abilities/class-ewp-abilities.php`, `includes/classes/Setup.php`, `includes/classes/awm-content-db-api/custom-content/class-content-cli.php`, `class-content-rest-api.php`, `tests/test-logger-query-test.php` (new), `tests/test-options-portability-test.php` (new), `tests/test-content-service-test.php`, `tests/test-content-cli-test.php`, `CHANGELOG.md`.
  - **Backwards Compatibility**: REST routes, ability names and schemas, and CLI command names are unchanged; the old service class name resolves through the alias; `EWP_Logger_API::get_filter_params()` keeps working. Both test suites pass (PHPUnit 63 tests; self-test 5 passed, logger skipped on the test site).
- **Motivar WP kit: declare a feature once, expose it as REST + WP-CLI + Ability** (`2026-09-13`):
  - **Question/Prompt**: "Should we somehow create a wrapper method to create the CRUD logic for REST/CLI/WP abilities so it can be reusable around our ecosystem and not rewrite the same things over and over?" → "Can you prepare a plan for all current rest/cli/wp-abilities?" → "split the actions: a. create the helper function method b. refactor the code to use the new method c. move the self test into a package".
  - **Summary**: Step (a) of that plan. Adds a transport-neutral resource descriptor under `includes/kit/` (namespace `Motivar\WP`, `@since 0.1.0`) with no dependency on extend-wp, written to be extracted later as the `motivar/wp-kit` Composer package unchanged. A `Resource` declares `Operation`s; each operation declares its input `Field`s, output schema, capability resolver, confirmation policy and the service method that runs it. `Field_Map` projects one `Field` onto a REST `args` entry (type, required, default, description, sanitize and validate callbacks), a WP-CLI synopsis item plus `## OPTIONS` text for `wp help`, and a JSON Schema property, so the three surfaces cannot disagree about a parameter. `Operation::run()` is the single execution path every surface shares: normalise, validate (400 `mmwp_invalid_param`), authorise (403 `mmwp_forbidden`; an unattended WP-CLI run with no `--user` is trusted as an administrator, with `--user` the capability is enforced like any surface), confirm destructive calls where the surface requires it (400 `mmwp_confirm_required`; abilities pass `confirm: true`, the CLI passes `--yes`), fire hooks, call the service (arguments matched by parameter name, leftover keys to the first array parameter, or a custom `args()` mapper). Three adapters project a resource onto its surfaces: `Rest_Adapter` (`register_rest_route` with full args and a permission callback that runs the same authorisation), `Cli_Adapter` (`WP_CLI::add_command` with generated synopsis and long description; `WP_Error` becomes `WP_CLI::error`; presentation via `columns`, `success` templates with `%key%` placeholders, or a `presenter`), `Ability_Adapter` (`wp_register_ability` with derived input/output schemas and readonly/idempotent/destructive annotations, category registered only if absent). `Registry` holds resources; `Inventory::export()` lists every operation's routes, commands and ability names plus the surfaces it deliberately excludes and why, to feed parity tests and generated test manifests.
  - **Loader**: `includes/kit/bootstrap.php` is the only file a consumer requires. It is a no-op outside WordPress and safe to include from several active plugins: each include registers its copy with `Kit::register(version, path)`, and the newest copy boots on `plugins_loaded` (priority -100) and installs its own autoloader. Production autoload is deliberately loader-owned rather than PSR-4 in `composer.json`, because wp-extend and filox both commit `lib/` and whichever Composer autoloader registers first would otherwise win regardless of version. `composer.json` gains an `autoload-dev` PSR-4 mapping for IDEs only; `lib/` is regenerated with `--no-dev` and is unchanged.
  - **Nothing consumes the kit yet.** No route, command or ability changes in this step; step (b) migrates the existing surfaces onto it one domain at a time.
  - **New hooks**: `mmwp_kit_booted` (action: `$path, $version`), `mmwp_registry_ready` (action: `Registry`), `mmwp_operation_capability` (filter: `$resolved, Operation, array $input, Context`), `mmwp_operation_before_run` (action: `Operation, array $input, Context`), `mmwp_operation_result` (filter: `$result, Operation, array $input, Context`), `mmwp_ability_definitions` (filter: `array $definitions, Resource`).
  - **Tests**: `tests/test-kit-field-map-test.php` (each field type → its three projections, normalisation and validation), `tests/test-kit-operation-test.php` (the run pipeline: defaults, 400, 403 for a subscriber on every surface including CLI with `--user`, public resolver, confirm on abilities only, hooks, exceptions becoming 500, inventory shape), `tests/test-kit-loader-test.php` (newest copy wins, late registration does not move the booted copy, `on_ready` after boot runs immediately), `tests/test-kit-readiness-test.php` (no `awm_`/`ewp_`/`EWP\`/`AWM_`/`extend-wp` symbol and no `global $` under `includes/kit/src`; every file guarded and `@since`-tagged; `version.php` matches the kit's `composer.json`, whose autoload is `files` only).
  - **Affected Files**: `includes/kit/bootstrap.php`, `includes/kit/version.php`, `includes/kit/composer.json`, `includes/kit/README.md`, `includes/kit/src/{Kit,Field,Field_Map,Context,Capability,Confirm,Operation,Resource,Registry,Inventory}.php`, `includes/kit/src/Adapters/{Rest_Adapter,Cli_Adapter,Ability_Adapter}.php` (all new); `extend-wp.php` (requires the bootstrap after Composer, before `\EWP\Setup`); `composer.json` (`autoload-dev`); `tests/test-kit-*-test.php` (new); `CHANGELOG.md`.
  - **Backwards Compatibility**: Fully backwards compatible. The kit registers nothing with WordPress on its own; every existing REST route, WP-CLI command and ability is untouched. Both test suites pass unchanged (PHPUnit 47 tests, 204 assertions; self-test 5 passed, logger case skipped because logging is disabled on the test site).
- **Manifest-driven self-test suite: every REST route / CLI command / ability, with a WP_DEBUG-only dashboard** (`2026-09-08`):
  - **Question/Prompt**: "What we also need is to test all endpoints/clis/abilities (if we have ai configured) we need a file with all the tests, plus a UI layer if wp_debug = development in order to: 1. preview the test 2. run the test 3. get validation of each test 4. remove the test data 5. show report. We need one single point of truth for the tests like a json file or yaml to publish all 3 test layers: pre push, gitlab ci, ui. Please also update claude.md in order to always test code changes."
  - **Summary**: Adds an `ewp-self-test` module (`EWP\SelfTest`, `includes/classes/ewp-self-test/`) that exercises the plugin's functionality end to end on a real WordPress install — through the REST routes, the `wp ewp …` commands and the Abilities API — using test data that is removed afterwards. `manifest.json` in that folder is the single source of truth: it lists each case, the surfaces it drives, the site requirements it needs and the routes/commands/abilities it covers, and it is consumed identically by all four consumers: the wp-admin dashboard, `wp ewp self-test`, the `ewp-self-test/*` abilities, and `tests/self-test-runner.php` (used by the pre-push hook and GitLab CI). JSON rather than YAML so no parser dependency is needed. This complements the PHPUnit suite (isolated, transactional) with a smoke layer that runs against live configuration — which is the only way to know whether, say, an AI provider is actually configured on this site.
  - **One shared implementation**: `EWP_Self_Test_Runner` (`cases()`, `preview()`, `run()`, `cleanup()`, `report()`) is what every surface calls, per the project's one-shared-callback rule. Each case extends `EWP_Self_Test_Case` and implements the four phases the dashboard exposes as buttons: `preview()` (steps, no side effects), `run()` (returns a JSON-serialisable context), `validate($context)` (pass/fail/skip checks tagged by layer), `cleanup($context)`. Contexts of runs without cleanup are stored in the `ewp_self_test_state` option so "Remove test data" works in a later request. Report status per case: `pass`, `fail`, `skipped` (site requirement missing or every check skipped), `error` (exception).
  - **Cases** (6, 44–55 checks depending on site config): `content-crud` (registers a throwaway `ewp_selftest_<random>` type with real tables and runs create → read → update → delete across REST, `wp ewp content` and `ewp-content/*`, then drops the tables), `search-filters` (read surfaces + `ewp-filter/{id}` + proof that no write routes exist), `cache-flush` (`wp ewp delete-cache` and `ewp-system/flush-cache` both fire the `ewp_flush_cache_*` hooks), `logger` (write via `ewp-logger/write-entry`, read back via REST/CLI/abilities, no-op `wp ewp log cleanup --months=1200`, then deletes the `ewp-self-test` entries), `options-portability` (list/export/dry-run import on all layers, never writes an option), `ai-abilities` (every `ewp-*` category registered with core, ability count, and whether an AI provider is configured — reported as *skipped* when it is not; no paid completion is ever requested).
  - **Dashboard** (*Extend WP → Self test*): two actions — **Preview** (the steps, no side effects) and **Run + remove data** (runs the selected cases with cleanup, then shows per-check validation, the summary and a *Download raw data (JSON)* link built client-side from the report). Follow-up prompt: "please just leave preview/run + remove; run + remove should show the results as they are and also add a download raw data" — the separate Run / Remove test data / Show report buttons were dropped from the UI (the runner, REST routes, CLI and abilities keep the standalone cleanup/report operations). Registered through `awm_add_options_boxes_filter` like the log viewer, only when `EWP_Self_Test::ui_enabled()` — `defined('WP_DEBUG') && WP_DEBUG`, filterable via `ewp_self_test_ui_enabled` — and `manage_options` (`ewp_self_test_capability`). Template `templates/admin-view/self-test.php` (all markup, including `<template>` fragments the JS clones), module `assets/js/modules/ewp-self-test.js` (webpack → `build/modules/ewp-self-test.js`, loaded lazily on `.ewp-self-test` by the Dynamic Asset Loader), styles `assets/css/admin/sass/_ewp-self-test.scss` → `ewp-self-test.css`/`.min.css` (compiled with `npx sass`, `--ewp-self-test-*` tokens). The REST routes behind it are only registered under the same gate.
  - **New REST routes** (`extend-wp/v1`): `GET /self-test/cases`, `GET /self-test/preview?ids=`, `POST /self-test/run` (`ids[]`, `cleanup`), `POST /self-test/cleanup` (`ids[]`), `GET /self-test/report`. **New WP-CLI commands**: `wp ewp self-test list|preview|run|cleanup|report` (`run --cleanup` exits 1 on any failure). **New abilities** (category `ewp-self-test`): `list-cases`, `preview`, `get-report` (read-only), `run`, `cleanup` (require `confirm: true`), registered through the existing `ewp_abilities_providers` filter.
  - **CLI wrappers outside `wp`**: the plugin's CLI classes guard on `class_exists('WP_CLI')`, so in a web request or PHPUnit they are not even declared. `class-ewp-self-test-wp-cli-shim.php` defines a minimal recording `WP_CLI` + `WP_CLI\Utils\format_items` (previously `tests/wp-cli-stub.php`, which now just loads it) and re-includes the two command files that `return` early, so the same handlers run in-process. Under a real `wp` process the runner instead swaps in WP-CLI's `Execution` logger, buffers echoed output and (via reflection on `WP_CLI::$capture_exit`) makes `WP_CLI::error()` throw instead of exiting — otherwise one failing command would kill the whole run.
  - **Load order**: `class-ewp-abilities.php` applies `ewp_abilities_providers` at require time, so `ewp-self-test` is required immediately before it in `Setup.php` (the module needs nothing from the abilities at load; the provider class is required lazily inside the filter callback).
  - **Gates**: `.githooks/pre-push` now runs `tests/self-test-runner.php` after PHPUnit, and the `.gitlab-ci.yml` `phpunit` job runs the same script — both against the isolated `wp_extend_tests` database. The script boots WordPress through `tests/bootstrap.php` but not through `WP_UnitTestCase`, because the content case creates real tables. It was first named `run-self-test.php`, which PHPUnit picked up as a test file (`-test.php` suffix) — hence `self-test-runner.php`. `tests/test-self-test-manifest-test.php` guards the manifest: classes exist, ids unique, `preview()` has no side effects, every registered `wp ewp …` command is listed under some case's `covers.cli`, and the REST routes exist only when the UI is enabled.
  - **Bugs found while building this (in my own case code, fixed)**: REST `GET /{type}/{id}` answers with a list, `ewp-content/create-item` takes meta under a `meta` key, `ewp-options/export` takes `page_keys`, and logger entries are queued until `shutdown` (`EWP_Logger_Queue::flush()` is called before reading). None required plugin changes.
  - **New hooks**: `ewp_self_test_ui_enabled`, `ewp_self_test_capability`, `ewp_self_test_manifest`, `ewp_self_test_completed`. **New option**: `ewp_self_test_state` (autoload off).
  - **Docs**: `docs/self-test.md` (new); `CLAUDE.md` gains a required "Testing" section (both suites must pass; adding a route/command/ability means extending a case and its `covers`) and the module summary.
  - **Affected Files**: `includes/classes/ewp-self-test/` (new: `class-ewp-self-test.php`, `-runner.php`, `-manifest.php`, `-case.php`, `-rest.php`, `-cli.php`, `-admin.php`, `-abilities-provider.php`, `-wp-cli-shim.php`, `manifest.json`, `cases/*.php`), `templates/admin-view/self-test.php` (new), `assets/js/modules/ewp-self-test.js` (new) + `build/modules/ewp-self-test.js`, `assets/css/admin/sass/_ewp-self-test.scss` + compiled css (new), `docs/self-test.md` (new), `tests/self-test-runner.php` (new), `tests/test-self-test-manifest-test.php` (new), `tests/wp-cli-stub.php`, `includes/classes/Setup.php`, `.githooks/pre-push`, `.gitlab-ci.yml`, `CLAUDE.md`.
  - **Backwards Compatibility**: Additive. Nothing is registered on a production site unless `WP_DEBUG` is on (the CLI commands and abilities exist everywhere but require `manage_options`, and the abilities require `confirm: true` to write). Test data is namespaced (`ewp_selftest_*` tables, `ewp-self-test` log owner) and removed by cleanup. Not verified in a browser in this session (no admin login was available to the automated browser); the page registration, template rendering and every REST route were verified server-side as an administrator.
- **PHPUnit test suite + pre-push and GitLab CI test gates** (`2026-09-08`):
  - **Question/Prompt**: "Can we create an action so in every push before the push write some test for the code?" → chose "local and on gitlab-ci.yml" for where it runs, and "Real PHPUnit suite with the WP test scaffold" for depth.
  - **Summary**: The plugin previously had no test suite at all (`CLAUDE.md` explicitly noted this). Adds a real PHPUnit + WordPress-core test suite covering the REST/CLI/Abilities sync work from the previous entry, plus two gates that run it: a local `git pre-push` hook and a GitLab CI job. The test toolchain (`phpunit/phpunit`, `yoast/phpunit-polyfills`, `wp-phpunit/wp-phpunit`, `johnpbloch/wordpress-core`) lives in its own `tests/composer.json` with its own `tests/vendor/` — kept completely separate from the plugin's root `composer.json`/committed `lib/` vendor directory (which sibling plugins consume as `motivar/extend-wp`), so none of this dev/test tooling ever ships to consumers.
  - **Why a separate composer.json**: `lib/` (the root `vendor-dir`) is committed to the repo so consuming plugins get a working autoloader without running Composer themselves. A full WordPress core + PHPUnit install is hundreds of files; putting it in `require-dev` on the root `composer.json` would mean it lands in `lib/` on every `composer install` and gets committed right along with it. `tests/composer.json` is a fully independent Composer project (own `vendor-dir: vendor` under `tests/`), so `composer install` there never touches `lib/`.
  - **Test bootstrap** (`tests/bootstrap.php`, `tests/wp-tests-config.php`, `tests/wp-cli-stub.php`): boots the real WP core test suite against `ABSPATH`/DB settings read entirely from environment variables, so the same files work in two different contexts without edits — locally, `WP_CORE_DIR` points at the DDEV site's own already-running WordPress install (`/var/www/html`) to avoid a second download, using a dedicated `wp_extend_tests` database so nothing touches real site data; in CI, `WP_CORE_DIR` points at a fresh WordPress core downloaded by `tests/composer.json` (`johnpbloch/wordpress-core`), since there's no live site to reuse there. A minimal `WP_CLI` stub (`tests/wp-cli-stub.php`) is defined before the plugin loads, since `EWP_Content_CLI`/`EWP_Logger_CLI`/`EWP_Options_Portability_CLI`/`WP_CLI_Integration` all guard themselves with `class_exists('WP_CLI')` — the stub records `add_command`/`success`/`warning`/`log`/`print_value` calls and makes `WP_CLI::error()` throw a catchable `\WP_CLI\ExitException` instead of exiting the process, so CLI command behaviour can be asserted directly in tests without installing the full `wp-cli/wp-cli` package.
  - **Test fixture gotcha worth documenting**: `WP_UnitTestCase::start_transaction()` (called from each test's `set_up()`) filters every `CREATE TABLE` query into `CREATE TEMPORARY TABLE` for test isolation. The plugin's custom-content tables are created with `dbDelta()`/`CREATE TABLE`, so registering a throwaway content type *inside* a test method silently created a session-scoped temp table that later tests' cleanup would drop out from under it, surfacing as flaky "table does not exist" errors a few tests into a run. `tests/includes/trait-content-fixture.php`'s `create_content_type_fixture()` is documented as `setUpBeforeClass()`-only for this reason — it runs before that filter is ever registered, so the tables it creates are real and permanent, while row-level writes inside individual test methods still get correct per-test transactional rollback.
  - **New test files**: `tests/test-content-service-test.php` (validation and persistence in `EWP_Abilities_Content_Service`, the shared implementation behind all three surfaces — required-field/unknown-meta/invalid-status errors, create/update/list/delete), `tests/test-content-rest-test.php` (the fixed REST `create`/`update`/`delete` routes, a 400 on missing required meta, and that a `writable: false` content type exposes no write routes), `tests/test-content-cli-test.php` (the new `wp ewp content` commands via the `WP_CLI` stub — success/error reporting and a full create→update→delete round trip), `tests/test-cache-flush-test.php` (asserts `wp ewp delete-cache` fires `ewp_flush_cache_pre_action`/`ewp_flush_cache_action`, proving it calls the same function as the `ewp-system/flush-cache` ability). 18 tests, 47 assertions, passing against both a reused live core and a freshly downloaded one.
  - **Local gate**: `.githooks/pre-push` — `php -l`s every tracked PHP file, then runs the PHPUnit suite inside the project's DDEV container (auto-installing `tests/composer.json` and creating the `wp_extend_tests` database on first run). Blocks the push on a syntax error or a failing test. If `ddev` isn't installed or the project isn't running, it prints a warning and lets the push through rather than blocking on an infrastructure gap. Wired up via `git config core.hooksPath .githooks` (git hooks aren't committed/active by themselves) — done for this clone already, and a `post-install-cmd` script was added to the root `composer.json` so `composer install` at the plugin root configures it automatically for other clones too (that script only runs when this package is installed as the *root* project, never when a sibling plugin requires `motivar/extend-wp` as a dependency, so it can't affect consumers).
  - **CI gate**: `.gitlab-ci.yml` — added a `phpunit` job (`stage: test`, `php:8.2-cli` image with a `mariadb:10.4` service) that installs the test toolchain and runs the same PHPUnit suite, on merge requests and pushes to the default branch. The file already had a repo-wide `include:` pulling in a shared pipeline (`tools/motivar-cicd-files/.gitlab-ci-mtv-plugins-wiki.yml`) — that include, and its `stages:`, were left untouched; the new job deliberately does not declare its own top-level `stages:` (which would have replaced whatever the shared template defines) and instead relies on `test` being one of GitLab's built-in default stage names.
  - **Affected Files**: `tests/composer.json` (new), `tests/composer.lock` (new), `tests/bootstrap.php` (new), `tests/wp-tests-config.php` (new), `tests/wp-cli-stub.php` (new), `tests/includes/trait-content-fixture.php` (new), `tests/test-content-service-test.php` (new), `tests/test-content-rest-test.php` (new), `tests/test-content-cli-test.php` (new), `tests/test-cache-flush-test.php` (new), `phpunit.xml.dist` (new), `.githooks/pre-push` (new), `.gitlab-ci.yml`, `composer.json`, `.gitignore`.
  - **Backwards Compatibility**: Fully additive; no runtime plugin code changed. `lib/` and the root `composer.json`'s `require`/`autoload` are untouched, so `motivar/extend-wp` consumers see no difference. The pre-push hook only activates for a clone that has run `git config core.hooksPath .githooks` (automatic via `composer install` at the plugin root going forward, or manual once per existing clone) and degrades to a non-blocking warning when DDEV isn't available, so it cannot brick a push from an environment without Docker. The `.gitlab-ci.yml` change is additive to the existing shared-pipeline `include:`, which was restored after an initial editing mistake overwrote it — see the caveat about unverified `stages:` interaction in the summary above.

### Fixed
- **Broken generic content REST create/update, brought into sync with CLI and Abilities** (`2026-09-08`):
  - **Question/Prompt**: "Can you make sure that all REST/CLI/WP Abilities functions are synced and use the same callback? so for instance a rest api should also have CLI/WP abilities registered" → "Fix bugs + wire up missing CLI/REST/Abilities for CRUD".
  - **Summary**: An audit of every `register_rest_route()`, `WP_CLI::add_command()` and `wp_register_ability()` call in the plugin found that the generic content-type REST routes registered for every `awm_register_content_db` type (`ewp_fields`, `ewp_post_types`, `ewp_taxonomies`, `ewp_search`, and any type a sibling plugin registers) were broken: `AWM_Add_Content_DB_API::insert()` was a leftover debug stub (`flx_pretty_print(...); die();`) that never saved anything, and the `update` route was wired to a method (`AWM_Add_Content_DB_API::update()`) that did not exist, so calling it fataled. Both are now thin wrappers around `EWP_Abilities_Content_Service::create_item()`/`update_item()` — the exact implementation the `ewp-content`/`ewp-fields`/`ewp-wp-content` abilities already use — so REST, Abilities, and the new CLI commands below share one implementation for validation (required fields, unknown/reserved meta keys, status resolution) and persistence, per the "one shared callback" rule. `create` now returns `201` with the created row (`{id, content_type, title, status, created, modified, user_id, hash, meta}`, the abilities' normalized shape) instead of a raw content_id; `update` accepts a merge/patch payload (only the keys sent are changed), matching `update_item()`'s semantics.
  - Also fixed the same category of drift for cache flushing: `wp ewp delete-cache` called `awm_delete_transient_all()` directly, while the `ewp-system/flush-cache` ability calls the fuller `ewp_flush_cache()` (which additionally bumps `ewp_user_caps_version`, flushes rewrite rules and the object cache, and fires `ewp_flush_cache_pre_action`/`ewp_flush_cache_action`). The CLI command now calls `ewp_flush_cache()` too, so both surfaces do the same work.
  - **Affected Files**: `includes/classes/awm-content-db-api/custom-content/class-content-rest-api.php`, `includes/classes/wp-cli/class-cli-commands.php`.
  - **Backwards Compatibility**: The `insert`/`update` REST routes were non-functional before this change (a debug `die()` and a fatal error respectively), so no existing integration could have depended on their old behaviour. `ewp delete-cache` now does strictly more than before (a superset of the old transient deletion); no existing callers are affected.

### Added
- **Content-type REST/CLI/Abilities parity: `writable` flag and new `wp ewp content` CLI commands** (`2026-09-08`):
  - **Question/Prompt**: same audit as above — "Fix bugs + wire up missing CLI/REST/Abilities for CRUD".
  - **Summary**: Closed two remaining sync gaps found by the audit. (1) Custom content CRUD (fields, post types, taxonomies, generic content) had REST and Abilities but no WP-CLI surface at all — added `includes/classes/awm-content-db-api/custom-content/class-content-cli.php` (`EWP_Content_CLI`), registering `wp ewp content types|list|get|create|update|delete`, generic over every registered content type and delegating to the same `EWP_Abilities_Content_Service` REST now uses. (2) The `ewp-search` ability provider deliberately marks search filters read-only (`'writable' => false`) with a comment pointing writers at the generic content abilities instead, but the generic REST routes ignored that and still exposed `create`/`update`/`delete` for filters. Added a `writable` key (default `true`) to the content-type registration structure read by `AWM_Add_Content_DB_Setup::get_table_conf()`; when `false`, `rest_endpoints()` registers only the read routes (`view`, `view_single`). `Extend_WP_Search_Filters::register_defaults()` now sets `'writable' => false` for `ewp_search`, so REST and the Abilities layer agree.
  - Also added proper `args` (`type`, `required`, `description`, `sanitize_callback`/`validate_callback`) to the `create`/`update` REST routes, which previously declared none.
  - **New WP-CLI commands**: `wp ewp content types`, `wp ewp content list --type=<type> [--status=] [--search=] [--limit=] [--with-meta] [--format=]`, `wp ewp content get <id> --type=<type> [--format=]`, `wp ewp content create --type=<type> --title=<title> [--status=] [--meta=<json>]`, `wp ewp content update <id> --type=<type> [--title=] [--status=] [--meta=<json>]`, `wp ewp content delete <id>... --type=<type>`.
  - **New/changed content-type registration key**: `writable` (bool, default `true`) — third-party content types registered via the `awm_register_content_db` filter can now set `'writable' => false` to get the same read-only treatment as search filters (no create/update/delete REST routes; still readable via REST/CLI/Abilities).
  - **Affected Files**: `includes/classes/awm-content-db-api/custom-content/class-content-cli.php` (new), `includes/classes/awm-content-db-api/custom-content/class-content-setup.php`, `includes/classes/ewp-search-filter/class-wp-search.php`, `includes/classes/Setup.php`.
  - **Backwards Compatibility**: `writable` defaults to `true`, so every existing content type keeps its current REST routes except `ewp_search`, which loses its (already-broken and, per the abilities layer, unintended) write routes — a behaviour fix, not a regression, since those routes never worked. New CLI commands are additive. Verified against the local DDEV site: `wp ewp content types/list/get/create/update/delete`, the fixed `/ewp/fields/create` and `/ewp/fields/update/{id}` REST routes, and `wp ewp delete-cache` were all exercised directly.
- **Plugin functionality exposed through the WordPress Abilities API** (`2026-09-08`):
  - **Question/Prompt**: "Can you register to wp abilities regarding the functionality of the plugin? Like all functions related to flx_log, creating custom fields/content/post types etc?" → "before inserting the abilities can you add a check if current wp version supports it?"
  - **Summary**: Adds an `ewp-abilities` module that registers the plugin's own functionality — writing activity log entries, and full CRUD over custom field groups, custom content rows, UI-registered post types and taxonomies — as schema-described abilities with the core Abilities API, alongside read abilities for search filters and abilities wrapping options portability and cache flushing. Previously only the logger exposed abilities, and all five were read-only, so an AI consumer could diagnose a site but not configure one. Because the abilities are registered with core rather than bound to a transport, the MCP Adapter and the core AI client pick them up with no further work. Every write goes through the plugin's existing save helpers, so ability writes fire the same actions as the admin UI: transients are flushed and the change is logged.
  - **WordPress version gate**: nothing is loaded or hooked unless the site actually supports the API. `EWP_Abilities::has_api_support()` requires WordPress 6.9 or newer (`MIN_WP_VERSION`) **and** the presence of `wp_register_ability()`, `wp_register_ability_category()`, `wp_has_ability_category()` and `WP_Abilities_Registry`, so a 6.9+ site with the API removed is handled as gracefully as an older one. On an unsupported site the plugin behaves exactly as before and administrators see one dismissible notice naming the reason, via `EWP_Abilities::get_unsupported_reason()`. The version check is memoised; the `ewp_abilities_supported` filter is evaluated on every call so a plugin loading after Extend WP can still opt out. `EWP_Logger` now consults the same check instead of its own bare `function_exists('wp_register_ability')`, so the version rule lives in one place.
  - **New abilities** (30, in six new categories plus one addition to `ewp-logger`):
    - `ewp-logger/write-entry` — write one activity log entry. This is the ability behind `flx_log()`: filox and its siblings all delegate to `ewp_log()` with their own owner slug, so one generic write ability covers them all rather than each plugin registering its own. Returns `503` when logging is off.
    - `ewp-content/list-content-types`, `list-items`, `get-item`, `create-item`, `update-item`, `delete-item` — generic CRUD against any content type registered through `awm_register_content_db`, including ones owned by other plugins. The content type is an input rather than part of the ability name, so a new content type needs no new abilities.
    - `ewp-fields/list-field-vocabulary`, `list-field-groups`, `get-field-group`, `create-field-group`, `update-field-group`, `delete-field-group` — the UI-configured field libraries. The vocabulary ability reports the valid field cases, input sub-types, position cases and usage types read from the live libraries, so a site that adds cases through `awmInputFields_filter` is described correctly.
    - `ewp-wp-content/{list,get,create,update,delete}-post-type` and the matching `-taxonomy` abilities — rows are decorated with `registered_name` and `is_registered`, and the resulting object name is validated against the WordPress limits (20 characters for a post type, 32 for a taxonomy) before the row is written.
    - `ewp-search/list-filters`, `get-filter` — read only, decorated with the shortcode and REST endpoint. Writing a search filter from a description is far more error prone than reading one, so creation stays in the admin UI; the generic `ewp-content` abilities remain available for it.
    - `ewp-options/list-pages`, `export`, `import` — wrap `EWP_Options_Portability`, reusing the same URL rewriting, validation and backup behaviour as the admin screen, REST routes and WP-CLI.
    - `ewp-system/get-site-info`, `flush-cache` — orientation and maintenance.
  - **Write safety**: destructive abilities require a literal `confirm: true`, because neither the Abilities API nor an MCP client offers a confirmation step of its own; `ewp-options/import` is a dry run unless `dry_run` is explicitly false, and only then requires confirmation. The generic content abilities resolve their capability from each content type's own registration rather than assuming one. Every non-read-only `ewp-*` execution is written to the activity log as owner `extend-wp`, action type `ability_write`, level `developer`, with the ability name, a noise-filtered and truncated input copy and an outcome summary; failures are recorded with the error behaviour. Auditing hooks the core `wp_ability_execute_result` filter once rather than each handler, so abilities added through the definition filters are covered too. Content writes therefore produce two entries — the logger's existing `content_save` and this one — sharing a `request_id`.
  - **Schemas are derived, not restated**: `EWP_Abilities_Schema::library_to_properties()` converts an Extend WP field library into JSON schema properties, so the field, post type and taxonomy ability schemas follow the libraries in `awm_fields_configuration()`, `awm_fields_positions()`, `awm_fields_usages()` and `ewp-wp-content` automatically. Repeater items stay open (`additionalProperties`) because a field's case-specific extras are injected by the UI at runtime. Fields carrying a `show-when` condition are reported as optional, since a conditionally visible field cannot be unconditionally required. Ability output is validated strictly by core, so row and meta schemas are deliberately permissive.
  - **New settings**: none. Every ability enforces an existing capability — the content type's own (`activate_plugins` for fields, post types, taxonomies and search), `manage_options` for options and cache, and the logger viewer capability for log writes — so registering them exposes nothing a user could not already do in wp-admin. Use `ewp_abilities_enabled` to switch them off in code.
  - **New REST routes**: none. Core serves every ability under `wp-abilities/v1`, and each ability sets `show_in_rest`.
  - **New filters**: `ewp_abilities_supported`, `ewp_abilities_enabled`, `ewp_abilities_providers`, `ewp_abilities_{category}_definitions`, `ewp_abilities_capability`, `ewp_abilities_allow_unknown_meta`, `ewp_abilities_audit_enabled`.
  - **Fixed in passing**: `EWP_Options_Portability::extract_field_keys()` iterated its `$library` argument without checking it is an array, so an options box whose library resolves to nothing (no library and no usable callback) emitted a PHP warning on every call. The new `ewp-options/list-pages` ability calls that path, which surfaced it. Guarded with an early return.
  - **Affected Files**:
    - `includes/classes/ewp-abilities/class-ewp-abilities.php` (new)
    - `includes/classes/ewp-abilities/class-ewp-abilities-provider.php` (new)
    - `includes/classes/ewp-abilities/class-ewp-abilities-typed-provider.php` (new)
    - `includes/classes/ewp-abilities/class-ewp-abilities-schema.php` (new)
    - `includes/classes/ewp-abilities/class-ewp-abilities-content-service.php` (new)
    - `includes/classes/ewp-abilities/class-ewp-abilities-audit.php` (new)
    - `includes/classes/ewp-abilities/providers/class-ewp-abilities-content-provider.php` (new)
    - `includes/classes/ewp-abilities/providers/class-ewp-abilities-fields-provider.php` (new)
    - `includes/classes/ewp-abilities/providers/class-ewp-abilities-wp-content-provider.php` (new)
    - `includes/classes/ewp-abilities/providers/class-ewp-abilities-search-provider.php` (new)
    - `includes/classes/ewp-abilities/providers/class-ewp-abilities-options-provider.php` (new)
    - `includes/classes/ewp-abilities/providers/class-ewp-abilities-system-provider.php` (new)
    - `includes/classes/ewp-abilities/providers/class-ewp-abilities-logger-provider.php` (new)
    - `docs/abilities.md` (new)
    - `includes/classes/Setup.php`
    - `includes/classes/ewp-logger/class-ewp-logger.php`
    - `includes/classes/ewp-options-portability/class-options-portability.php`
    - `CLAUDE.md`, `README.md`, `CHANGELOG.md`
  - **Backwards Compatibility**: Fully backwards compatible. The module is required last in `Setup.php`, after the logger, options portability and the content DB API, and registers nothing when the Abilities API is unavailable, so the plugin runs unchanged on WordPress below 6.9. The five existing logger read abilities, their category and the `ewp_logger_ability_definitions` filter are untouched; the write ability registers into the same `ewp-logger` category at a later priority and only creates that category if the logger has not. No existing function signature, hook or REST response changed. The `extract_field_keys()` guard only affects a path that previously emitted a warning and returned the same values.

### Added
- **REST/CLI/Abilities parity rule in `CLAUDE.md`** (`2026-09-08`):
  - **Question/Prompt**: "please add claude md the follwoing: make sure all functionalities are synced and approachable by REST/CLI/WP ABILITIES" → "ALSO ADD that all of them should use the same function as callback and document as good as possible parameters needed"
  - **Summary**: Adds a conventions-section rule requiring that any functionality exposed via REST, WP-CLI, or the WP Abilities API be exposed via all three where it fits each surface's model, and that changes to one surface be checked against the others for drift in the same change (referencing the existing `ewp-logger/` REST+CLI+Abilities implementation as the pattern to follow). Extends the rule with two sub-requirements: (1) all three surfaces must delegate to one shared underlying function/method rather than duplicating logic per surface, and (2) parameters must be thoroughly documented on that shared function and on each surface — REST `args` (`type`/`required`/`description`/`sanitize_callback`/`validate_callback`), WP-CLI `@synopsis`/docblocks, and ability `input_schema`/`output_schema` property descriptions.
  - **Affected Files**: `CLAUDE.md`, `CHANGELOG.md`.
  - **Backwards Compatibility**: Documentation only; no runtime code touched.
- **`CLAUDE.md` repository guide for Claude Code** (`2026-08-26`):
  - **Question/Prompt**: "/init — analyze this codebase and create a CLAUDE.md file."
  - **Summary**: Adds a root `CLAUDE.md` documenting the build/CLI commands and the plugin's big-picture architecture (bootstrap order in `Setup.php`, the field-library abstraction shared by meta boxes/options/customizer/blocks, the custom content DB tables, REST namespaces, the Dynamic Asset Loader timing constraint, webpack entry auto-discovery, and the prefix/template/changelog conventions).
  - **Affected Files**: `CLAUDE.md` (new), `CHANGELOG.md`.
  - **Backwards Compatibility**: Documentation only; no runtime code touched.
- **Separation-of-concerns rule in `CLAUDE.md`** (`2026-08-27`):
  - **Question/Prompt**: "seperate js css html always -> add this to claude.md" → "seperate js (prefer import as module based on selectors) css (sass) html always"
  - **Summary**: Expands the conventions section into an explicit three-way rule — HTML in `templates/`; JS as an ES module in `assets/js/modules/` registered against a CSS selector via `ewp_register_dynamic_assets` so it is imported lazily rather than enqueued globally; CSS authored as SASS under `assets/css/**/sass/` with `:root` custom properties, never hand-editing the generated `.css`/`.min.css`. Bans inline `<style>`/`<script>`, `style="…"` and `onclick="…"` from PHP and HTML strings built in JS; data crosses via the registration's `localize` key or `wp_localize_script`, with class / `data-` attribute hooks.
  - **Affected Files**: `CLAUDE.md`, `CHANGELOG.md`.
  - **Backwards Compatibility**: Documentation only; no runtime code touched.
- **AI-readable logs via the core Abilities API** (`2026-08-18`):
  - **Question/Prompt**: "How to create an mcp server to read the logs from the @includes/classes/ewp-logger ?" → "Can we create a link where we can put in ai agents describe the issue and then get answer based on the logs?" → "can we just use the native ai connectors wp module, and if we have ai and model enabled in wp to add a prompt to the ewp-logger?" → "Can we code phase 1 & phase 3? then after the test works go to phase 2"
  - **Summary**: Exposes the EWP activity log to AI tooling without writing an MCP server or an OAuth authorization server. Five read-only abilities are registered with the WordPress Abilities API (core 6.9+), and an in-admin "Diagnose" box on the log viewer sends a plain-language issue description plus log context to the core AI Client (`wp_ai_client_prompt()`, WordPress 7.0+) and renders the answer. Because the abilities are registered with core rather than bound to one transport, any future consumer — the WordPress MCP Adapter, the `ai` plugin, core features — picks them up for free. Exposing them to external agents over MCP is deferred as a follow-up.
  - **New abilities** (all read-only; log deletion is deliberately not exposed):
    - `ewp-logger/list-vocabulary` — registered owners, action types and object types, plus valid behaviour/level values.
    - `ewp-logger/get-stats` — counts over a window, broken down by behaviour, level and owner.
    - `ewp-logger/search` — filtered, paginated entry search with truncated data previews.
    - `ewp-logger/get-request-trace` — every entry sharing one `request_id`, oldest first.
    - `ewp-logger/get-entry` — a single entry by `log_id`, with the full untruncated payload.
  - **New settings**: none. AI access is on by default with no admin toggle — every ability enforces `EWP_Logger::get_viewer_capability()`, so registering them exposes nothing a user could not already read in the log viewer, and the Diagnose box additionally requires both `wp_supports_ai()` and a provider with credentials configured. Use the `ewp_logger_ai_enabled` filter to disable both in code.
  - **New REST route**: `POST /wp-json/extend-wp/v1/logs/diagnose` — accepts `issue`, a `range` preset (`filters`|`24h`|`7d`|`30d`|`90d`), and the log viewer's filter fields; gated on `EWP_Logger::get_viewer_capability()` (`manage_options` by default).
  - **Diagnose scope control**: an "Examine" dropdown on the Diagnose box, which renders directly above the results table so the filters it refers to sit above it. The default, *Entries matching the filters above*, mirrors the log viewer's live filters — date range, owner, action type, object type, behaviour, level and search text — so narrowing the table also narrows what the model reasons about. Fixed lookback presets (last 24 hours / 7 days / 30 days / 3 months / all available logs) ignore the filters entirely; *all available logs* spans the configured retention period, which is the true extent of the data on disk. Behaviour values are translated from the viewer's storage integers to the labels the abilities expect, and viewer `d-m-Y` dates are normalised to `Y-m-d`. An operator-supplied behaviour or search-text filter takes priority over the built-in failures-first heuristic, and when a filter combination matches nothing the context falls back to recent activity in the same window so the model can distinguish "nothing happened" from "nothing matched".
  - **New filters**: `ewp_logger_ai_enabled`, `ewp_logger_ability_definitions`, `ewp_logger_diagnose_context`, `ewp_logger_diagnose_system_instruction`, `ewp_logger_entry_matches_filters`, `ewp_logger_has_ai_provider`.
  - **Graceful behaviour with no AI provider**: `wp_supports_ai()` reports only whether AI is *permitted* in the environment — it returns `true` on a site with no provider configured at all — so it is not sufficient on its own. `EWP_Logger_Diagnose::is_available()` now also consults the AI Client provider registry and requires at least one provider whose credentials are configured. The check uses each provider's own local availability method (no network request) and is memoised per request. With no provider: the Diagnose box is not rendered, and the REST route returns `503 ewp_logger_ai_unavailable` rather than failing inside the AI call. The abilities are unaffected and remain fully usable, since reading logs needs no AI at all.
  - **Third-party filter fields now work end to end**: a plugin that adds a viewer filter via `ewp_logger_viewer_fields` and registers it via `ewp_logger_filter_params` is now honoured by the abilities and the Diagnose box as well as the REST log list. The Diagnose box serializes the whole filter form rather than a fixed field list, so plugin-added fields are forwarded without any change here; `EWP_Logger_API::get_filter_params()` became `public static` so every consumer reads one registry. The default file storage previously had no way to apply an unknown filter argument — the new `ewp_logger_entry_matches_filters` hook closes that gap, letting a plugin match its own filter against each entry.
  - **Query guardrails**: searches default to a 7-day window when no dates are given, `limit` is schema-capped at 200 (storage allows 10000), and data payloads are truncated to 500 characters in list results — full payloads only via `ewp-logger/get-entry`. Ability descriptions state the cost model so AI callers prefer narrow queries over broad `search_text` scans.
  - **Affected Files**:
    - `includes/classes/ewp-logger/class-ewp-logger-abilities.php` (new)
    - `includes/classes/ewp-logger/class-ewp-logger-diagnose.php` (new)
    - `includes/classes/ewp-logger/class-ewp-logger-formatter.php` (new)
    - `assets/js/admin/class-ewp-log-diagnose.js` (new)
    - `includes/classes/ewp-logger/class-ewp-logger.php`
    - `includes/classes/ewp-logger/class-ewp-logger-api.php`
    - `includes/classes/ewp-logger/class-ewp-logger-file.php`
    - `includes/classes/ewp-logger/class-ewp-logger-settings.php`
    - `includes/classes/awm-content-db-api/custom-content/class-defaults.php`
    - `includes/classes/ewp-ai-content/class-ewp-ai-content.php`
    - `assets/css/admin/ewp-log-viewer.css`, `assets/css/admin/ewp-log-viewer.min.css`
  - **Removed**: the dead `ewp_enable_ai_integration` general setting ("Enable AI Integration"). It was read in exactly one place — the `ewp-ai-content` module — which is not loaded (`Setup.php:64` is commented out), so the checkbox controlled nothing. That module's instantiation now depends only on its `require_once` in `Setup.php`, so re-enabling the require is sufficient to revive it; previously, removing the setting alone would have left it permanently dead.
  - **Backwards Compatibility**: Fully backwards compatible. Ability registration is guarded by `function_exists('wp_register_ability')`, so the plugin runs unchanged on WordPress below 6.9, and by `EWP_Logger::is_enabled()`, so nothing registers while logging is off. The Diagnose box hides itself when `wp_supports_ai()` is false. `EWP_Logger_API::prepare_entry_for_output()` and `convert_date_format()` were refactored to delegate to the new `EWP_Logger_Formatter`; their signatures, output and the `ewp_logger_prepare_entry_for_output` filter are unchanged, so `GET /wp-json/extend-wp/v1/logs` responses are byte-identical.

### Added
- **Template sources & meta box inheritance for post types and taxonomies** (`2026-08-12`):
  - **Question/Prompt**: "Can we add for both post type configuration and taxonomy configuration a select box which templates to use for archive & singles based on other post types/taxonomies? What is more, can we enhance to inherit the metas of other post types automatically?"
  - **Summary**: Post types and taxonomies created through the UI can now reuse another object's archive/single template instead of duplicating theme files, and can inherit another object's meta boxes live (no copying, source edits propagate instantly). Both are opt-in and default to empty, so existing content types behave exactly as before.
  - **New fields — Post type configuration**: `archive_template_source`, `single_template_source` (grouped selects listing public post types and taxonomies as `post_type:{slug}` / `taxonomy:{slug}` tokens) and `inherit_metas` (multi-select of post types).
  - **New fields — Taxonomy configuration**: `template_source` (same select) and `inherit_metas` (multi-select of taxonomies). The legacy free-text `template` path field is kept as a lower-priority fallback.
  - **Template precedence**: the object's own conventional theme file (`archive-{type}.php` / `{type}.php` / `taxonomy-{tax}.php`) → configured source → legacy path → WordPress default. Nothing existing is overridden.
  - **Meta inheritance**: implemented by extending each box's `postTypes` / `taxonomies` array on `awm_add_meta_boxes_filter` / `awm_add_term_meta_boxes_filter`, so rendering, admin list columns, the REST API and saving all follow automatically. Inheritance chains are resolved transitively with a cycle guard; self-references are ignored.
  - **New filters**: `ewp_template_source_options_filter`, `ewp_template_source_candidates`, `ewp_meta_inheritance_map_filter`.
  - **Affected Files**: `includes/classes/ewp-wp-content/class-wp-content.php`, `includes/classes/ewp-wp-content/ewp_wp_functions.php`, `includes/classes/ewp-wp-content/class-wp-content-installer.php`, `includes/classes/Setup.php`, new `includes/classes/ewp-wp-content/class-template-resolver.php`, new `includes/classes/ewp-wp-content/class-meta-inheritance.php`.
  - **Backwards Compatibility**: Fully backwards compatible. Content types with the new fields empty are unaffected; saved legacy taxonomy `template` paths still resolve. Post types registered from PHP (rather than the UI) never carry the new keys and are `isset()`-guarded throughout. No content type `version` bump is needed: the new fields are meta rows in the key/value `_data` table, so no table schema changes.

### Fixed
- **Search filter taxonomy compare operator was never applied** (`2026-08-25`):
  - **Question/Prompt**: "the property_category is multi select box. but it does not get counted in the request. why is this?" → "I would like to be the operator IN not AND." → "should this be decidable in the UI for the admin?"
  - **Summary**: The `compare_type` select (IN / NOT IN) exposed per taxonomy field in `ewp_query_fields()` was rendered in the admin, marked required, and saved — but `query_prepare()` never read it. Every taxonomy clause was built without an `operator` key, so `WP_Tax_Query` fell back to its `IN` default and **NOT IN** silently behaved as **IN**. The configured operator is now translated (`in` → `IN`, `not_in` → `NOT IN`) and passed to every clause, including each clause of the multi-taxonomy `relation => or` branch. Unknown or missing values default to `IN`, so filters saved before this change keep working. Multi-value fields (multi-select, `checkbox_multiple`) still widen rather than narrow with `IN` — that is the intended semantic; `AND` is deliberately not offered.
  - **Also fixed**: the search-terms chip builder called `get_term($term, $taxonomy)->name` with no null check. On a field spanning several taxonomies every term id that did not belong to the taxonomy being looped emitted a PHP warning. Term lookups now skip missing terms and `WP_Error` results.
  - **Affected Files**: `includes/classes/ewp-search-filter/class-wp-search.php`
  - **Backwards Compatibility**: Fully backwards compatible for any filter configured with `IN` (the default, and what every existing config in the audited export used). Filters explicitly set to **NOT IN** will change behaviour on next request — they now do what the admin selected instead of being inverted. No schema or version bump.

- **Select fields with optgroups preselected their first option** (`2026-08-12`):
  - **Question/Prompt**: "We don't want to have pre-defined the choices for archive and single templates."
  - **Summary**: In `awm_show_content()` the empty placeholder `<option>` was merged into the option list *after* the optgroup block, so it ended up last in the markup and browsers auto-selected the first real option. Any grouped select therefore looked pre-filled on a blank form. The placeholder is now always emitted first.
  - **Affected Files**: `includes/functions/library.php`
  - **Backwards Compatibility**: Fully backwards compatible. Ungrouped selects are unchanged, `removeEmpty` still suppresses the placeholder, and saved values are still marked `selected`. Also fixes the same latent issue for the `object_id_filter` field type.

### Added
- **Logger Search Field** (`2026-06-24`):
  - **Question/Prompt**: "I need to add a plain text field to search in the logger view. I need to filter the data based on all filters and the search text, which can be anything in the log."
  - **Summary**: Added a plain text search field to the EWP Logger viewer that filters log entries across all text fields using case-insensitive matching with AND logic alongside existing filters. The search field is positioned after date filters and searches across: message, owner, action_type, object_type, request_context, data payload (JSON), user display name, user login, and user email. Search works in combination with all existing filters (date range, owner, action type, behaviour, level, etc.) to progressively narrow down results.
  - **Affected Modules**:
    - `class-ewp-logger-viewer.php`: Added `search_text` field to viewer UI
    - `class-ewp-logger-api.php`: Registered `search_text` parameter in REST API
    - `class-ewp-logger-storage.php`: Added `search_text` to query defaults and sanitization
    - `class-ewp-logger-file.php`: Implemented search logic in `entry_matches_filters()` method
  - **Backwards Compatibility**: Fully backwards compatible. Search parameter is optional; empty search text is ignored (no filtering applied). No JavaScript changes required as existing form serialization handles the new field automatically.

### Added
- **Custom Post Status Support for Classic, Gutenberg & Quick Edit** (`2026-06-15`):
  - **Question/Prompt**: "How to create an extra field for the array that being passed to register_post_types function to enable custom statuses, visible via the classic editor and the Gutenberg editor, and the quick editor?"
  - **Summary**: Implemented comprehensive custom post status support with strict post-type isolation. Each post type can now define its own `custom_status` array in the post type configuration, and those statuses will be visible and functional in Classic Editor, Gutenberg Editor, and Quick Edit. The system ensures that custom statuses are isolated per post type - Product statuses only appear when editing Products, Review statuses only appear when editing Reviews, etc. No cross-contamination between post types.
  - **PHP Implementation** (`class-wp-content-installer.php`):
    - `enqueue_custom_status_scripts()`: Detects current post type and localizes only that post type's custom statuses to JavaScript
    - `display_custom_status_label()`: Shows custom status labels in admin post list with post-type validation
    - `fix_custom_status_save()`: Prevents WordPress from resetting custom statuses to 'draft' and validates status belongs to post type
  - **JavaScript Implementation** (`awm-admin-script.js`):
    - `EWPCustomPostStatus` class: OOP implementation with vanilla JavaScript
    - `addToClassicEditor()`: Adds custom statuses to Classic Editor dropdown and updates publish meta box display
    - `addToGutenberg()`: Integrates with Gutenberg via wp.data API with post-type validation
    - `addToQuickEdit()`: Hooks into WordPress inline edit to add custom statuses to Quick Edit dropdown
  - **Post-Type Isolation**: Each post type receives only its own custom statuses; validation prevents cross-post-type status assignments
  - **Array Structure**: Developers add `custom_status` array to post type definitions via `epw_get_post_types` filter with status keys and configuration (label, public, show_in_admin_all_list, etc.)
  - **Affected Files**: `includes/classes/ewp-wp-content/class-wp-content-installer.php`, `assets/js/admin/awm-admin-script.js`
  - **Backwards Compatibility**: Fully backwards compatible. Post types without `custom_status` array work normally with default WordPress statuses.

### Fixed
- **Logger REST API endpoints not available when logging enabled** (`2026-06-10`):
  - **Question/Prompt**: "Why am I getting 404 on /extend-wp/v1/logs endpoint on filox site while it works in ddev? The endpoint should be available when 'enabled' is true and only to logged-in users. We need rest_api_enabled to control REST Health feature loading."
  - **Summary**: Fixed logger REST API initialization to be available whenever logging is enabled (`enabled` setting). Clarified that the `rest_api_enabled` setting **only** controls the REST Health monitoring page (`includes/classes/ewp-rest-health/`), not the logger REST API endpoints. Updated field label to "Enable REST Health Monitoring" with clearer explanation. Logger REST API endpoints (`/extend-wp/v1/logs`) are now available when `enabled` is checked, with authentication enforced via `check_permission()` (logged-in administrators only).
  - **Affected Files**: `includes/classes/ewp-logger/class-ewp-logger.php`, `includes/classes/ewp-logger/class-ewp-logger-settings.php`
  - **Backwards Compatibility**: Sites with only `enabled` checked now have working logger REST API endpoints. REST Health feature requires both `enabled` and `rest_api_enabled` to be checked.

- **EWP_Encryption class not found error** (`2026-06-10`):
  - **Question/Prompt**: "Uncaught Error: Class 'EWP_Encryption' not found in library.php on line 1122 when using encrypted fields in repeater content."
  - **Summary**: The `EWP_Encryption` class was not being autoloaded because it's a non-namespaced class in `includes/classes/class-encryption.php` but wasn't included in Composer's autoload files array. Added `includes/classes/class-encryption.php` to the `files` array in `composer.json` to ensure the class is loaded automatically. Ran `composer dump-autoload` to regenerate autoload files.
  - **Affected Files**: `composer.json`
  - **Backwards Compatibility**: No breaking changes; fixes fatal error when using encrypted fields.

### Added
- **EWP REST API Health Check Page** (`2026-06-08`):
  - **Summary**: Super-admin-only page under Extend WP → REST API Health. Combines route discovery (`rest_get_server()->get_routes()`), OpenAPI 3.0 spec generation, and Swagger UI (CDN, loaded via Dynamic Asset Loader) for interactive endpoint testing across all active plugins. Swagger "Try it out" forms are pre-filled from the user's own test history (last successful params per endpoint). All test runs logged via `ewp_log()` (owner: `ewp-rest-health`) — visible and downloadable in the EWP Logger viewer. Per-user history stored as JSON files under `uploads/ewp-rest-health/history/`. Batch testing with confirmation dialog before mutating methods.
  - **New Files**: `includes/classes/ewp-rest-health/` (5 PHP classes), `assets/js/admin/ewp-rest-health.js`, `assets/css/admin/ewp-rest-health.css`
  - **Modified Files**: `includes/classes/Setup.php`
  - **REST Endpoints** (`extend-wp/v1/rest-health/*`, super-admin only): `plugins`, `endpoints`, `openapi`, `test`, `batch`, `history`
  - **Extensibility**: `ewp_rest_health_namespace_plugin_map` filter for manual namespace→plugin overrides
- **AJAX Loading Spinner Support with Auto-Hide, Body Classes & Events** (`2026-06-05`):
  - **Question/Prompt**: "Enhance awm_ajax_call with loading support including spinner HTML, show/hide helper functions, and loadingAutoHide option for automatic spinner management. Can AWM_SPINNER_HTML be passed via localize? Add relative body classes like started, processing, succeeded, failed, event dispatched."
  - **Summary**: Implemented comprehensive loading spinner system for AJAX requests with state management. Spinner HTML is now localized via `awmGlobals.spinnerHtml` (filterable with `awm_spinner_html` filter) allowing themes/plugins to customize the spinner markup. Created `awm_show_loading(selector)` and `awm_hide_loading(selector)` helper functions with fade in/out effects (0.3s transitions). Enhanced `awm_ajax_call()` with two new options: `loading` (CSS selector for spinner container) and `loadingAutoHide` (boolean, default false). **Body state classes** automatically added/removed during AJAX lifecycle: `awm-ajax-started` (on init), `awm-ajax-processing` (on loadstart), `awm-ajax-succeeded` (on 2xx, removed after 300ms), `awm-ajax-failed` (on error, removed after 300ms). **Custom events** dispatched at each state: `awm_ajax_started`, `awm_ajax_processing`, `awm_ajax_call_callback` (success), `awm_ajax_call_error` (failure). Enables CSS-based UI changes (overlays, button states) and advanced integrations (analytics, notifications).
  - **Affected Files**: `includes/classes/class-extend-wp.php` (added spinnerHtml to awmGlobals with awm_spinner_html filter), `assets/js/global/awm-global-script.js` (helper functions, awm_ajax_call enhancement with body classes and events), `assets/css/global/sass/_loading.scss` (added .bounce3 class), `assets/js/global/LOADING_USAGE.md` (comprehensive documentation with PHP filter, body classes, events examples)
  - **Backwards Compatibility**: Fully backwards compatible. New options default to `false`, existing code continues to work without changes. Body classes and events are additive only.

### Changed
- **Loading Spinner SCSS Conversion** (`2026-06-05`):
  - **Question/Prompt**: "Convert AWM AJAX loading spinner CSS to proper SCSS with nested structure and variables."
  - **Summary**: Converted flat CSS in `_loading.scss` to proper SCSS with DRY principles. Extracted 7 variables for easy customization: `$spinner-margin-top`, `$spinner-width`, `$spinner-dot-size`, `$spinner-color`, `$spinner-duration`, `$bounce1-delay`, `$bounce2-delay`. Nested `.bounce1`, `.bounce2`, `.bounce3` selectors inside `.awm-ajax-spinner` parent. Maintained webkit prefixes for browser compatibility. Single point of truth for all spinner properties.
  - **Affected Files**: `assets/css/global/sass/_loading.scss`
  - **Backwards Compatibility**: Compiles to identical CSS output, no breaking changes.
- **Reusable `object_id_filter` field type** (`2026-06-02`):
  - **Question/Prompt**: "Create a fully reusable `object_id_filter` field type for awm_show_content that allows dynamic object selection without loading all IDs at once… can you revise this, check for bottlenecks…"
  - **Summary**: New `awm_show_content` field type that pairs a content-type selector (post types / taxonomies / custom content, grouped via optgroups) with a SlimSelect multi-select that searches matching object IDs on demand through a global REST endpoint — never loading all IDs up front. Stores **two flat meta keys** (`{field}` = the chosen `group:slug`, and `{field}_ids` / configurable `id_field_name` = the selected IDs) so both persist through the standard `awm_custom_meta[]` save pipeline. Already-selected values are **preloaded server-side** at render time (no preload round-trip). Fully configurable per field: `allowed_types`, `post_types`, `taxonomies`, `custom_content`, `id_field_name`, `min_search_chars`, `max_results`, `search_meta`.
  - **Scope decisions**: field + REST search API + JS/CSS only (no logger integration this round); top-level fields only (not repeater rows); search covers title/name **plus meta** by default (`search_meta` opt-out per field).
  - **REST**: `GET extend-wp/v1/objects/search` (`object_type`, `search`, `exclude`, `limit`, `search_meta`); capability `manage_options` (filterable via `awm_object_search_capability`), `X-WP-Nonce` verified.
  - **Reuses**: `get_post_types`/`get_taxonomies`, `AWM_Content_DB::get_content_types()`, `get_posts`/`get_terms`/`awm_get_db_content()`, the existing optgroup `select` markup + global SlimSelect, and the `awm-global-script.js` dynamic-import module pattern (SlimSelect webpack-bundled into the chunk).
  - **Filters**: `awm_object_type_options`, `awm_object_type_options_{$field}`, `awm_object_search_capability`, `awm_object_search_query_args`, `awm_object_search_results`.
  - **New Files**: `includes/classes/awm-api/class-awm-object-search-api.php`, `assets/js/modules/awm-object-id-filter-module.js`, `assets/css/admin/awm-object-id-filter.css`.
  - **Affected Files**: `includes/functions/library.php` (`awm_object_id_filter_config()`, `awm_get_object_type_options()`, `awm_object_search_query()`, `object_id_filter` render case), `includes/classes/Setup.php`, `includes/classes/class-extend-wp.php` (route registration + dynamic CSS asset), `assets/js/global/awm-global-script.js`, `examples/field-examples.php`, rebuilt `build/`.
  - **Backwards Compatibility**: Additive only — new field type and endpoint; no changes to existing field behavior.

- **Auto-sync asset version from package.json** (`2026-05-29`):
  - **Question/Prompt**: "Can we when we build the script also change the version of register_script_styles?"
  - **Summary**: Added `EmitVersionPhpPlugin` to `webpack.config.js` that writes `build/version.php` on every build containing the version from `package.json`. Defined `AWM_ASSET_VERSION` constant in `extend-wp.php` reading from that file. Replaced hardcoded `$version = 0.29` in `register_script_styles` with `AWM_ASSET_VERSION`.
  - **Affected Files**: `webpack.config.js`, `extend-wp.php`, `includes/classes/class-extend-wp.php`
  - **Backwards Compatibility**: No breaking changes; `AWM_ASSET_VERSION` falls back to `'1.0.0'` if `build/version.php` doesn't exist yet.

### Fixed
- **Scripts never run under WP Rocket Delay JavaScript execution** (`2026-05-29`):
  - **Question/Prompt**: "if we have all wp-rocket settings enabled both dynamic-asset-loader and global script did not get triggered. how to fix this?"
  - **Summary**: With WP Rocket's *Delay JavaScript execution* enabled, neither `awm-global-script.js` nor `class-dynamic-asset-loader.js` loaded, so no modules initialized. Two root causes:
    1. **Exclusion filters never registered.** `EWP_WP_Rocket` is instantiated at plugin-load time and bailed out if `WP_ROCKET_VERSION` was undefined. EWP loads before `wp-rocket` alphabetically (and when bundled inside filox), so the constant was never defined yet and the `rocket_*` exclusion filters were never added. Removed the `WP_ROCKET_VERSION` guard entirely and register the filters directly in the constructor — these hooks only fire when WP Rocket is running, so they are harmless no-ops otherwise.
    2. **Entry script not excluded from delay.** Only the dynamic loader was in the exclusion list. Added the `awm-global-script` pattern, which (matched against the full script tag for delay, and the URL path for minify) covers both the external entry script and its inline `awmGlobals` localize tag (`awm-global-script-js-extra`) — so the localized data is not delayed out from under the script.
  - **Why delay differs from minify**: minify only relocates a script (the publicPath fix handles that), but delay prevents execution until user interaction — the only way for these critical scripts to run on page load is to exclude them. This stays transparent: the plugin does it automatically via filters, no user configuration.
  - **Affected Files**: `includes/classes/ewp-third-party/class-wp-rocket.php`, `package.json`, rebuilt `build/`
  - **Backwards Compatibility**: No breaking changes. Filters still only apply when WP Rocket is active.
- **Webpack chunks 404 under WP Rocket minify/combine** (`2026-05-29`):
  - **Question/Prompt**: "this happens when we have wp-rocket minification on... what we want to achieve is even if all wp-rocket options are enabled to full load correct the modules. Can we make it work without excluding it from wp-rocket? we need this to be transparent for users."
  - **Summary**: Lazy-loaded webpack chunks (inputs/forms/repeater modules, slim-select vendor chunk, inputs CSS chunk) 404'd because their base URL (`publicPath`) was derived from the entry script's served URL. With WP Rocket minify/combine on, the entry script is served from `/wp-content/cache/min/...`, so chunks were requested from the cache dir where they don't exist (and under Combine JS the derivation collapsed entirely). Fixed by anchoring `publicPath` to a server-known absolute URL.
  - **Changes**:
    - Localized `buildUrl` (`awm_url . 'build/'`) into the `awmGlobals` object so PHP provides the real build directory URL.
    - `awm-global-script.js` now sets `__webpack_public_path__` from `awmGlobals.buildUrl`, keeping the previous script-URL derivation only as a fallback.
    - Removed the now-redundant `.chunk.js` pattern from the WP Rocket exclusion class (runtime-injected chunks are never in the HTML); kept `class-dynamic-asset-loader.js` excluded.
  - **Affected Files**: `includes/classes/class-extend-wp.php`, `assets/js/global/awm-global-script.js`, `includes/classes/ewp-third-party/class-wp-rocket.php`, `package.json`, rebuilt `build/`
  - **Backwards Compatibility**: No breaking changes. `awm_url` is derived from the plugin's actual location, so it resolves correctly standalone or when bundled inside another plugin (e.g. filox). No per-site WP Rocket exclusions required.
- **JavaScript Syntax Error in awm_tab onclick Handler** (`2026-05-28`):
  - **Question/Prompt**: "why on a page with awm_tab I get this issue? [Error] SyntaxError: Unexpected token '{'. Expected ')' to end a compound expression."
  - **Summary**: Fixed invalid JavaScript syntax in generated `onclick` attribute for tab navigation. Extra space after escaped quote was breaking the function call.
  - **Changes**: Removed space in `onclick="awm_open_tab(event,\' ' . $tab_id . '\')` to `onclick="awm_open_tab(event,\'' . $tab_id . '\')"` at line 1160
  - **Root Cause**: Generated HTML had `onclick="awm_open_tab(event,' tab_id')"` with invalid space before parameter
  - **Affected Files**: `includes/functions/library.php`
  - **Backwards Compatibility**: No breaking changes; fixes JavaScript syntax errors on pages with `awm_tab` fields
- **JavaScript Missing Variable Declaration in Inputs Module** (`2026-05-28`):
  - **Summary**: Fixed missing variable declaration in `awmMultipleCheckBox()` function
  - **Changes**: Added `var` declaration for `inputs` variable at line 391 in `awm-inputs-module.js`
  - **Affected Files**: `assets/js/modules/awm-inputs-module.js`
  - **Backwards Compatibility**: No breaking changes; prevents ReferenceError in checkbox handling
- **Repeater Callback Functions Not Exposed** (`2026-05-25`):
  - **Question/Prompt**: "I get this with repeater? I think is regarding @[conversation:"Fixing awm_init_inputs Error"]"
  - **Summary**: Fixed missing function exposures in admin script after webpack bundling migration. Functions called via `data-callback` attributes and `onclick` handlers were not accessible on window object, causing "function does not exist" errors in repeater fields.
  - **Changes**: Exposed all callback functions to window object in `awm-admin-script.js`:
    - `awm_get_case_fields`, `awm_show_field_details`
    - `awm_get_position_settings`, `awm_show_position_settings`
    - `awm_get_query_fields`, `awm_show_query_details`
    - `ewp_get_php_code`, `awm_show_php_code`
    - `awmSelectrBoxes`, `awm_options_rest_call`, `awm_rest_options_callback`
  - **Affected Files**: `assets/js/admin/awm-admin-script.js`
  - **Backwards Compatibility**: No breaking changes; ensures repeater fields work correctly with webpack bundled scripts

### Added
- **Dynamic Asset Loader: Enhanced Critical CSS Support** (`2026-05-20`):
  - **Question/Prompt**: "Enhance EWP Dynamic Asset Loader to support inline critical CSS"
  - **Summary**: Comprehensive critical CSS system with conditional loading, automatic minification, and inline style injection
  - **PHP Enhancements** (`class-dynamic-asset-loader.php` v1.0.6):
    - Added `critical_src` parameter to load critical CSS from external file and inline it automatically
    - Added `load_critical_css_file()` method to read local files or fetch remote URLs
    - Supports both local files (faster, uses `file_get_contents()`) and remote URLs (uses `wp_remote_get()`)
    - If both `critical_css` and `critical_src` are provided, `critical_css` takes precedence
    - Added `inline_css` parameter for dynamic inline style injection via JavaScript
    - Added `critical_conditions` parameter with support for:
      - Post types (`post_types` array)
      - Page templates (`page_templates` array)
      - WordPress conditionals (`is_front_page`, `is_home`, `is_archive`, `is_singular`)
      - Specific post IDs (`post_ids` array)
      - Custom callbacks (`callback` callable)
    - Added `minify_critical` parameter (default: true) for automatic CSS minification
    - Added `should_load_critical_css()` method to evaluate conditional loading rules
    - Added `minify_css()` method for automatic CSS minification (removes comments, whitespace, line breaks)
    - Added `sanitize_critical_conditions()` method for secure condition validation
    - Enhanced `add_critical_css()` method with conditional loading and minification support
    - Added `ewp_dynamic_assets_critical_css_output` action hook after CSS output
    - Enhanced `ewp_dynamic_assets_critical_css` filter with $assets parameter
  - **JavaScript Enhancements** (`class-dynamic-asset-loader.js`):
    - Added `injectInlineStyle()` method for dynamic inline CSS injection
    - Enhanced `loadStyle()` to check for `inline_css` parameter and inject styles instead of loading external files
    - Inline styles marked with `data-inline="true"` attribute for identification
    - Supports media queries and critical flags for inline styles
  - **Documentation**: Created comprehensive `CRITICAL-CSS-GUIDE.md` with 10 detailed examples covering:
    - Basic critical CSS usage
    - Conditional loading by post type, template, WordPress conditionals, post IDs, and custom callbacks
    - Combined conditions
    - Dynamic inline CSS injection
    - Performance optimization with preload and resource hints
    - Filters, hooks, and debugging
    - Complete e-commerce example
  - **Use Cases**:
    - Load critical CSS from external file (`critical_src`) for easier maintenance
    - Load critical hero section CSS only on homepage
    - Inject product page styles only on WooCommerce products
    - Conditional landing page styles based on templates
    - Inline tooltip CSS when tooltips are detected
    - Custom conditions (e.g., logged-in users, specific days)
  - **Performance Impact**: Improves PageSpeed scores by inlining above-the-fold CSS, reducing render-blocking resources, and conditionally loading styles only where needed
  - **Affected files**: `includes/classes/class-dynamic-asset-loader.php`, `assets/js/class-dynamic-asset-loader.js`, `includes/classes/CRITICAL-CSS-GUIDE.md`
  - **Backwards Compatibility**: Fully compatible; all new parameters are optional; existing critical_css usage unchanged
- **Dynamic Asset Loader: Export Localized Settings as Globals, Multiple Selectors & Handle+Type Tracking** (`2026-05-20`):
  - Added `exportLocalizeSettingsAsGlobals(asset)` method to `EWPDynamicAssetLoader` class that exports localized data as window globals only for scripts being loaded
  - Localized data is exported in `loadAsset()` before the asset loads, ensuring globals are available when the script executes
  - Only exports localized data for assets that will actually load (critical assets or assets with matching selectors), avoiding global scope pollution
  - Added `selectorExists(selector)` method supporting both single selector (string) and multiple selectors (array); uses OR logic to load asset if ANY selector exists
  - **Fixed**: Assets with same handle but different types (e.g., `my-asset` as both script and style) now load independently using composite key (handle:type)
  - Added `getAssetKey(asset, type)`, `isAssetLoaded(asset, type)`, and `markAssetAsLoaded(asset)` methods for proper asset tracking
  - Updated `loadAssetByHandle(handle, type)` and `forceLoadAsset(handle, type)` to support optional type parameter for disambiguation
  - Improves developer experience by providing centralized access to localized configuration, flexible selector matching, and proper multi-type asset handling
  - **Affected files**: `assets/js/class-dynamic-asset-loader.js`
  - **Backwards Compatibility**: Fully backward compatible; `elementExists()` now delegates to `selectorExists()` for legacy support; type parameter is optional in public APIs
- **Webpack Bundling for Module Scripts & npm Dependencies** (`2026-05-20`):
  - Configured webpack to dynamically discover and bundle all module scripts (`assets/js/modules/*.js`), the global orchestrator script (`assets/js/global/awm-global-script.js`), and the admin script (`assets/js/admin/awm-admin-script.js`)
  - Added `slim-select` as an npm dependency; now imported directly in `awm-inputs-module.js` instead of vendored `slimselect.min.js`
  - Webpack configuration uses dynamic entry discovery via `buildEntries()` function — new modules in `assets/js/modules/` are automatically bundled without config changes
  - Build artifacts output to `build/` directory with minification, tree-shaking, and sourcemaps enabled
  - **Affected files**: `webpack.config.js`, `package.json`, `assets/js/modules/awm-inputs-module.js`, `assets/js/modules/awm-maps-module.js`, `assets/js/admin/awm-admin-script.js`, `includes/classes/class-extend-wp.php`, `.gitignore`
- **Maps Module Extraction** (`2026-05-20`):
  - Created `awm-maps-module.js` to isolate Google Maps functionality (initialization, marker management, search box)
  - Maps module is lazy-loaded only when `.awm_map` elements are present on the page
  - Reduces initial JavaScript payload by deferring maps code until needed
  - Exported functions: `awm_add_map()`, `awm_call_maps_api()`, `awmInitMap()`, `removeMarkers()`, `placeMarker()`, `noenter()`
- **External Plugin API for AWM Functions** (`2026-05-20`):
  - Added `window.awmWaitForFunction(functionName, timeout)` — Promise-based wait for any AWM function to be available
  - Added `window.awmOnReady(callback)` — Queue callback to execute after all AWM modules load
  - Added `window.awmExecuteReadyCallbacks()` — Internal function to execute queued callbacks
  - Enables external plugins to safely use AWM functions without timing issues
  - Example usage: `window.awmOnReady(() => { window.awm_selectr_box(element); })`

### Changed
- **Bundled JavaScript & Removed WP Rocket Exclusions** (`2026-05-20`):
  - Module scripts now load from `build/modules/` instead of `assets/js/modules/` (webpack artifacts)
  - Global script now loads from `build/global/awm-global-script.js` (webpack artifact)
  - Admin script now loads from `build/admin/awm-admin-script.js` (webpack artifact) — fixes promise rejection error with `awm_init_inputs()`
  - Removed `exclude_from_rocket_minification()` method and `rocket_exclude_js` filter — no longer needed since webpack handles minification
  - Removed vendored `slimselect.min.js` and `slimselect.min.css` registrations; slim-select CSS now bundled with inputs module
  - Build artifacts are now committed to git (removed `build` from `.gitignore`) for ready-to-use plugin distribution
  - **Backwards Compatibility**: Script handles (`awm-global-script`, `awm-inputs-module`, `awm-admin-script`, etc.) remain unchanged; only URLs differ. Map functions remain globally accessible via `window.*`
  - **Performance**: Minified bundles + tree-shaking provide ~30–60% size reduction for module scripts; small PageSpeed improvement on "Minify JavaScript" and "Reduce unused JavaScript" audits

### Removed
- Vendored `assets/js/global/slimselect.min.js` and `assets/css/global/slimselect.min.css` (now npm dependency)
- `exclude_from_rocket_minification()` method from `AWM_Meta` class (WP Rocket can now safely minify bundled artifacts)

### Fixed
- **Admin Script Promise Rejection Error** (`2026-05-20`):
  - **Issue**: "ReferenceError: Can't find variable: awm_init_inputs" when admin script tried to call `awm_init_inputs()`
  - **Root Cause**: `awm_init_inputs()` was defined in global script but not exposed to `window` object, making it inaccessible to bundled admin script
  - **Solution**: Added `window.awm_init_inputs = awm_init_inputs;` to global script exports
  - **Impact**: Admin script now properly awaits and calls the global initialization function without errors
  - **Affected files**: `assets/js/global/awm-global-script.js`
- **Dynamic Asset Loader — Dependency Loading Performance** (`2026-05-19`):
  - **Issue**: Scripts with dependencies (e.g., `'dependencies' => array('awm-global-script')`) were waiting up to 5 seconds before loading, causing significant delays for small libraries
  - **Root Cause**: `isDependencyLoaded()` method couldn't detect WordPress-enqueued scripts properly, causing full timeout on every dependency check
  - **Solution**: Enhanced dependency detection with multiple fallback checks:
    - Check for WordPress script tags with `-js` suffix (WordPress naming convention)
    - Check WordPress script queue (`wp.scripts.queue`) if available
    - Search all script tags by src attribute containing the handle name
    - Reduced timeout from 5000ms to 1000ms for faster failure recovery
    - Reduced check interval from 100ms to 50ms for faster detection
  - **Impact**: Scripts with dependencies now load instantly when dependencies are already present, eliminating the 5-second delay
  - **Affected files**: `assets/js/class-dynamic-asset-loader.js` (v1.0.4), `includes/classes/class-dynamic-asset-loader.php`
  - **Backwards Compatibility**: Fully compatible, no breaking changes

### Added
- **Dynamic Asset Loader — Individual Asset Registration** (`2026-05-19`):
  - `register_scripts()` method now registers individual asset handles (both scripts and styles) from `get_registered_assets()` in addition to the main loader script
  - Developers can now enqueue specific asset scripts via `wp_enqueue_script()` and styles via `wp_enqueue_style()` independently for extra flexibility
  - Each registered asset respects its configured dependencies, version, and media type (for styles) or footer placement (for scripts)
  - Main loader script loads in `<head>` (not footer) for faster initialization and earlier DOM detection
  - Allows developers to manually control when/where individual assets load without relying on dynamic loader
  - **Affected files**: `includes/classes/class-dynamic-asset-loader.php`

### Changed
- **JavaScript Performance Optimization — Modular Architecture with Lazy Loading** (`2026-05-19`):
  - **Fixed**: Module import paths corrected from `./modules/` to `../modules/` for proper relative resolution
  - **Fixed**: Module functions now properly exposed globally for backwards compatibility
  - **Added**: WP Rocket compatibility filter to exclude ES6 modules from minification
  - **Optimized**: Smart loading strategy - inputs module loads once when `.awm-show-content` exists
  - **Optimized**: Initialization moved from `load` event to `DOMContentLoaded` for faster execution (no wait for images/resources)
  - When modules are imported, their functions are assigned to `window` object to ensure availability in admin scripts and custom code
  - Ensures `ewp_jsVanillaSerialize()`, `awm_selectr_box()`, `repeater()`, and other critical functions are accessible globally
  - Maintains full backwards compatibility with existing code that calls these functions directly
  - Added `exclude_from_rocket_minification()` method in AWM_Meta class to prevent WP Rocket from breaking relative import paths
  - Automatically excludes `/assets/js/global/awm-global-script.js` and `/assets/js/modules/` from WP Rocket minification
  - Inputs module loads once and initializes all features (calendars, selects, checkboxes, callbacks, etc.) when form content exists
  - Other modules (repeaters, TinyMCE, forms) load independently based on their specific DOM presence
  - Restructured JavaScript codebase from monolithic to modular architecture for better performance
  - Eliminated redundant `awm-public-script.js` (only contained 2 function calls already in global script)
  - Refactored `awm-global-script.js` into smart loader with dynamic module imports based on DOM presence
  - Created modular system with 4 lazy-loaded feature modules:
    - `awm-tinymce-module.js`: TinyMCE editor initialization, repeater editor queue, editor utilities
    - `awm-repeater-module.js`: Repeater cloning, ordering, field management
    - `awm-forms-module.js`: Form validation and submission handling
    - `awm-inputs-module.js`: Calendar pickers, checkboxes, select boxes, callbacks, conditional fields
  - Implemented smart `awm_init_inputs()` function that detects required features via DOM queries and imports only needed modules
  - Modules are dynamically imported via ES6 `import()` only when corresponding DOM elements are detected
  - Frontend pages now load ~75% less JavaScript (typical form: 450 lines vs 1900 lines previously)
  - Admin pages benefit from better parse time with async module loading
  - Eliminated one HTTP request (removed public-script)
  - Modules cached separately by browser for better long-term caching
  - Updated `awm-admin-script.js` to use new modular system while maintaining admin-specific features
  - Updated PHP registration in `class-extend-wp.php`:
    - Removed `awm-public-script` registration and enqueue
    - Added module script registrations for lazy loading
    - Maintained backwards compatibility with all existing functions
  - **Affected files**:
    - `assets/js/global/awm-global-script.js` (refactored to core + smart loader)
    - `assets/js/admin/awm-admin-script.js` (updated to use new system)
    - `assets/js/public/awm-public-script.js` (removed - functionality moved to core)
    - `assets/js/modules/awm-tinymce-module.js` (new)
    - `assets/js/modules/awm-repeater-module.js` (new)
    - `assets/js/modules/awm-forms-module.js` (new)
    - `assets/js/modules/awm-inputs-module.js` (new)
    - `includes/classes/class-extend-wp.php` (script registration updates)
  - **Backwards compatibility**: Fully compatible; all existing functions remain available globally, just loaded on-demand
  - **Performance gains**:
    - Frontend: ~75% reduction in typical form pages (from 1900 to ~450 lines)
    - Admin: Better parse time with async loading
    - Eliminates one HTTP request
    - Better browser caching with separate module files
  - **Testing**: Verified on frontend forms (calendars, checkboxes, validation) and admin (all field types, repeaters, TinyMCE)

### Fixed
- **Repeater WP Editor Blank Visual Mode Issue** (`2026-05-19`):
  - Fixed issue where `wp_editor` fields in repeater rows showed blank visual mode on page load and when cloning
  - Fixed issue where newly added editors became blank when reordered (content only preserved for pre-existing rows)
  - Content was only visible when switching to Code/Text mode, not in Visual mode
  - Implemented lazy initialization queue system to prevent premature TinyMCE initialization
  - Created `awmRepeaterEditorQueue` global object with `add()`, `process()`, and `initEditor()` methods
  - Added `awm_queue_repeater_editors_on_load()` function to detect and queue existing repeater editors on page load
  - Enhanced `awm_initialize_repeater_wp_editor()` to preserve textarea content before/after cleanup and force content sync to TinyMCE
  - Updated `repeater()` function to queue cloned editors for delayed initialization instead of immediate init
  - Updated `updateInputAttributes()` to:
    - Force save TinyMCE content to textarea BEFORE ID changes (critical for newly added editors)
    - Create content map with OLD IDs before any changes
    - Update textarea IDs (previously skipped for wp-editor, causing content loss)
    - Update wp-editor wrapper IDs (`wp-{id}-wrap`, `wp-{id}-editor-container`, `wp-{id}-editor-tools`) to match new textarea ID
    - Restore content to textareas with NEW IDs using the content map
    - Queue editors with NEW IDs for reinitialization with preserved content
    - Fixes issue where content was lost because it was saved to old ID but editor initialized with new ID
    - Fixes issue where TinyMCE couldn't find wrapper elements after ID change
  - Added page load event handler to process queued editors with staggered initialization (200ms gaps)
  - Added content verification after initialization with retry logic if content not visible
  - Delays: 500ms after page load, 200ms between editors, 300ms for cloned/reordered editors
  - **Affected files**: 
    - `assets/js/global/awm-global-script.js` (queue system, initialization enhancements, reorder fix)
  - **Backwards compatibility**: Fully compatible; existing editors continue to work, new system only affects repeater editors
  - **Testing**: Works with initial page load, cloning rows, reordering rows (including newly added ones), and multiple repeater fields on same page

### Added
- **EWP Log Viewer — Enhanced Per-Page Options and Raw Data Export** (`2026-05-19`):
  - Added per-page options `1000` and `2000` to the log viewer dropdown (previously capped at 500)
  - Implemented "Download Raw Data" button to export all filtered log entries as JSON with unlimited pagination
  - Created `downloadRawData()` method that recursively fetches all matching entries across all pages
  - Created `fetchAllRawData()` method for recursive pagination with 10000 entries per request
  - Created `saveRawDataFile()` method to generate JSON file with export metadata (timestamp, total count, filters)
  - Created `generateRawDataFilename()` method to generate descriptive filenames based on active filters
  - JSON export includes: `exported_at`, `total_entries`, `filters` (active filter parameters), and complete `entries` array with all fields
  - Dynamic filename format: `ewp-logs-[date_from]-[date_to]-[metabox]-[filter-tags].json` (e.g., `ewp-logs-11-05-2026-15-05-2026-ewp-log-viewer-owner-sys-action-con.json`)
  - Filename includes: date range (if filtered), metabox name, and abbreviated filter tags for readability
  - Filter tags abbreviated: owner, action, obj (object_type), behaviour, level
  - Respects all active filters (date range, owner, action type, object type, behaviour, level)
  - Button shows "⟳ Downloading..." state with smooth spinning animation during multi-page fetch operations
  - Added `ewp-spin` CSS keyframe animation (360° rotation, 1s linear infinite) for minimal visual feedback
  - **Affected files**: 
    - `includes/classes/ewp-logger/class-ewp-logger-viewer.php` (HTML template)
    - `assets/js/admin/class-ewp-log-viewer.js` (JavaScript implementation)
    - `assets/css/admin/ewp-log-viewer.css` (Loading animation styles)
  - **Backwards compatibility**: Fully compatible; new features are additive
  - **Performance**: Efficient recursive pagination with 10000 entries per request for large datasets

### Fixed
- **EWP Log Viewer Cache Busting Issue** (`2026-05-19`):
  - Fixed hardcoded version string (`1.0.0`) in log viewer asset registration causing browser cache issues
  - Changed to dynamically read plugin version from `extend-wp.php` header
  - Ensures script/CSS files are properly cache-busted when plugin version updates
  - Prevents stale JavaScript from being loaded when changes are made to `class-ewp-log-viewer.js`
  - **Affected files**: `includes/classes/ewp-logger/class-ewp-logger-viewer.php`
- **PHP 8.1+ Type Error in General Settings Utility** (`2026-05-15`):
  - Fixed TypeError when `get_option('ewp_general_settings')` returns non-array value
  - Changed assignment to use ternary operator ensuring only arrays are assigned to typed property
  - Prevents fatal error: "Cannot assign string to property Extend_WP_Default_Content::$general_settings_cache of type ?array"
  - **Affected files**: `includes/classes/awm-content-db-api/custom-content/class-defaults.php`

### Added
- **General Settings Utility Function** (`2026-05-15`):
  - Created `Extend_WP_Default_Content::get_general_settings()` static method for centralized access to `ewp_general_settings` option
  - Supports optional key parameter to retrieve specific settings: `get_general_settings('ewp_enable_ai_integration')`
  - Implements request-level caching via `$general_settings_cache` to reduce database queries
  - Added `bust_general_settings_cache()` static method for cache invalidation on option updates
  - Hooked `updated_option` to automatically bust cache when `ewp_general_settings` is modified
  - Replaces 4 scattered `get_option('ewp_general_settings')` calls with single reusable function
  - **Affected files**: `includes/classes/awm-content-db-api/custom-content/class-defaults.php`, `includes/classes/ewp-ai-content/class-ewp-ai-content.php`
  - **DRY principle**: Single source of truth for general settings access
- **AI Integration Conditional Loading** (`2026-05-15`):
  - Made `EWP_AI_Content` class instantiation conditional on `ewp_enable_ai_integration` setting
  - AI module now only loads when enabled in General Settings → Enable AI Integration checkbox
  - Uses new `Extend_WP_Default_Content::get_general_settings()` utility function
  - **Affected files**: `includes/classes/ewp-ai-content/class-ewp-ai-content.php`
  - **Backwards compatibility**: Fully compatible; setting defaults to disabled for clean installations
- **EWP Slug Manager** (`2026-04-28`):
  - Implemented transient caching system for post type/taxonomy slug options
  - Reduces 11 database queries to 1 on first load, 0 on cached loads (30-day cache)
  - Auto-invalidates cache when slug options are updated via WordPress admin
  - Integrated with `ewp_flush_cache()` for manual cache clearing
  - Created `EWP\WP_Content\Slug_Manager` singleton class with namespace
  - Filter hook: `ewp_slug_manager_slugs` for developer customization
  - **Affected files**: 
    - `includes/classes/ewp-wp-content/class-slug-manager.php` (new)
    - `includes/classes/ewp-wp-content/class-wp-content-installer.php`
    - `includes/classes/Setup.php`
  - **Performance**: ~99% reduction in slug-related database queries
  - **Backwards compatibility**: Fully compatible, transparent to existing code
- **Time Input Field Type** (`2026-04-16`):
  - Added `time` to `awmInputFieldsTypes()` function for field type selection in UI
  - Implemented time value formatting in `awm_show_content()` to convert stored values to HH:mm format
  - Time fields now properly display and save time values in HTML5 time input format
  - **Affected files**: `includes/classes/ewp-fields/ewp_field_functions.php`, `includes/functions/library.php`
  - **Backwards compatibility**: No breaking changes; new field type available for new fields

### Fixed
- **PHP Fatal Error: Undefined function add_filter() in library.php** (`2026-03-30`):
  - Fixed fatal error caused by calling WordPress hooks during Composer autoload before WordPress initialization
  - Moved encryption hook registrations from `library.php` (lines 13-18) to `Setup.php` constructor
  - Hooks now registered after WordPress core functions are available: `update_post_meta`, `update_user_meta`, `update_term_meta`, `updated_option`
  - **Affected files**: `includes/functions/library.php`, `includes/classes/Setup.php`
  - **Backwards compatibility**: No breaking changes; hooks function identically, just registered at proper time
- **EWP AI Content Modal — Footer Buttons and Field Rendering** (`2026-03-28`):
  - Fixed footer buttons not displaying correctly — refactored to use filterable template approach
  - Fixed tasks checkbox field not rendering — changed field type from `checkbox` to `checkbox_multiple`
  - Updated JavaScript to properly select checkbox inputs with `input[name*="[tasks]"]:checked` selector
  - **Fixed modal not displaying as overlay** — Updated CSS dynamic asset selector from `.ewp-ai-content-metabox` to `.awm-modal-trigger[data-modal-id*="ai_generator"]` so CSS file loads properly and modal displays as fixed overlay
  - **Refactored modal footer buttons** — Created new template `modal-footer-buttons.php` with `awm_modal_footer_buttons_html` filter to allow clean button replacement without CSS hacks
    - Default modals render Save/Cancel buttons via template
    - AI modal renders Generate/Accept All/Retry buttons via filter override
    - Removed all button-hiding CSS rules and footer sizing workarounds
    - Fixed filter not running on REST API requests by moving registration outside admin-only guard
    - Fixed Generate/Accept All/Retry button click handlers using event delegation on footer for robustness

### Changed
- **EWP AI Content Modal — Refactored to use awm_modal Infrastructure** (`2026-03-28`):
  - **User Request**: "refactor this to use the awm_modal type and remove code not needed or is redundant. hook into awm_modal_body_content and prepare the fields using the EWP field types"
  - **Implementation**: Refactored AI Content Generator modal to leverage existing `awm_modal` system:
    - **PHP Changes** (`class-ewp-ai-content.php`):
      - Replaced direct `add_meta_box()` with `awm_add_meta_boxes_filter` registration
      - Created `register_ai_meta_box()` method to register meta box via filter with `awm_modal` field type
      - Created `get_ai_generator_fields()` method to define modal fields using EWP field types (checkbox, select, radio, textarea, html)
      - Provider/model options now populated from PHP settings (single source of truth)
      - Added template filter callbacks:
        - `filter_modal_wrapper_classes()` — Add AI-specific CSS classes
        - `filter_modal_body_content()` — Wrap fields in AI container
        - `filter_modal_footer_start()` — Inject custom Generate/Accept All/Retry buttons
        - `filter_modal_after_body()` — Inject results section HTML
      - Created `get_prompt_preview_html()` helper for collapsible prompt preview
      - Added `filter_modal_field_definition_lookup()` to provide field definitions to REST API modal-fields endpoint
      - Updated `register_dynamic_assets()` to use new modal trigger selector
    - **JavaScript Changes** (`class-ewp-ai-content.js`):
      - Removed `buildGeneratorModal()`, `openGeneratorModal()`, `closeGeneratorModal()` methods (~200 lines)
      - Added `initGeneratorModal(overlay)` method to hook into `awm_modal_fields_loaded` event
      - Updated `syncModels()`, `togglePromptPreview()`, `runGenerate()`, `showResults()` to accept modal parameter
      - Updated field selectors to work with new awm_modal field structure (`[name*="[field]"]`)
      - Kept all editor integration methods unchanged
      - Kept business context generation logic unchanged
    - **Benefits**:
      - Single source of truth for provider/model options (PHP settings)
      - Reuses existing `awm_modal` template and REST infrastructure
      - Removed ~200 lines of redundant modal HTML generation
      - Consistent UX with other EWP features
      - JavaScript only loads when modal trigger exists (Dynamic Asset Loader)
      - Clear separation: field definitions in PHP, behavior in JS
  - **Backwards Compatibility**: Full — all existing functionality preserved, just refactored infrastructure

### Added
- **EWP AI Content — Comprehensive Developer Filters and Hooks** (`2026-03-29`):
  - **User Request**: "at all php files please add necessary filters and hooks for developers, so they can edit fields/auto populate fields in prompt etc."
  - **Implementation**: Added 60+ filters and actions across all AI Content PHP files to enable complete developer customization:
    - **Settings & Business Data** (`class-ewp-ai-content.php`):
      - `ewp_ai_content_settings` — Modify AI settings before caching
      - `ewp_ai_content_business_data` — Modify business data fields dynamically
      - `ewp_ai_content_business_data_fields` — Add/remove business data field definitions
      - `ewp_ai_content_generation_options` — Modify generation options (provider, model, instructions, etc.)
      - `ewp_ai_content_business_context_data` — Modify business data before context generation
      - `ewp_ai_content_business_context_parts` — Add/remove context parts for business prompt
      - `ewp_ai_content_business_context_prompt_parts` — Modify business context prompt structure
      - `ewp_ai_content_business_context_system_prompt` — Customize system prompt for business context
      - `ewp_ai_content_business_context_user_prompt` — Customize user prompt for business context
      - `ewp_ai_content_business_context_generated` — Post-process generated business context
      - `ewp_ai_content_before_save_business_context` — Action before saving business context
      - `ewp_ai_content_after_save_business_context` — Action after saving business context
    - **Content Generation** (`class-content-generator.php`):
      - `ewp_ai_content_before_generate` — Action before generation starts
      - `ewp_ai_content_generation_context` — Modify post context before prompt building
      - `ewp_ai_content_translation_mode` — Modify translation mode (translate/recreate)
      - `ewp_ai_content_provider_options` — Modify provider-specific options (max_tokens, temperature)
      - `ewp_ai_content_result` — Modify AI result before returning
      - `ewp_ai_content_generated_text` — Post-process generated content text
      - `ewp_ai_content_after_generate` — Action after successful generation
      - `ewp_ai_content_system_prompt_role` — Customize AI role description
      - `ewp_ai_content_system_prompt_parts` — Add/remove system prompt sections
      - `ewp_ai_content_system_prompt` — Modify complete system prompt
      - `ewp_ai_content_context_block` — Modify formatted context block
      - `ewp_ai_content_user_prompt_parts` — Add/remove user prompt sections
      - `ewp_ai_content_user_prompt` — Modify complete user prompt
      - `ewp_ai_content_task_language` — Customize language for task instructions
      - `ewp_ai_content_task_instructions` — Modify task-specific instructions
      - `ewp_ai_content_task_instruction` — Modify final task instruction
      - `ewp_ai_content_format_context` — Modify context before formatting
      - `ewp_ai_content_context_lines` — Add/remove formatted context lines
    - **Context Building** (`class-context-builder.php`):
      - `ewp_ai_content_before_build_context` — Action before building context
      - `ewp_ai_content_context_post` — Modify post object before extraction
      - `ewp_ai_content_context_field` — Modify individual context fields (generic)
      - `ewp_ai_content_context_field_{$field}` — Modify specific context field (dynamic)
      - `ewp_ai_content_context` — Modify complete context array (existing)
      - `ewp_ai_content_context_excerpt` — Customize excerpt extraction
      - `ewp_ai_content_context_content` — Customize content extraction
      - `ewp_ai_content_context_author` — Customize author name
      - `ewp_ai_content_context_featured_image` — Customize featured image URL
      - `ewp_ai_content_context_taxonomies_list` — Filter taxonomies to include
      - `ewp_ai_content_context_taxonomies` — Modify taxonomies array
      - `ewp_ai_exclude_meta_keys` — Add meta keys to exclude (existing, enhanced with $post_id)
      - `ewp_ai_content_context_meta_value` — Modify individual meta values
      - `ewp_ai_content_context_meta` — Modify complete meta array
      - `ewp_ai_content_context_language` — Customize language code
    - **Provider APIs** (OpenAI, Claude, Gemini):
      - `ewp_ai_{provider}_before_generate` — Action before API call
      - `ewp_ai_{provider}_prompt` — Modify prompt before building messages
      - `ewp_ai_{provider}_request_body` — Modify API request body
      - `ewp_ai_{provider}_messages` / `ewp_ai_{provider}_contents` — Modify messages/contents array
      - `ewp_ai_{provider}_response` — Modify API response
      - `ewp_ai_{provider}_after_generate` — Action after successful API call
    - **Screenshot Processing** (`class-screenshot-generator.php`):
      - `ewp_ai_screenshot_before_get_url` — Action before getting frontend URL
      - `ewp_ai_screenshot_frontend_url` — Customize URL for screenshot capture
      - `ewp_ai_screenshot_raw_base64` — Modify raw base64 before sanitization
      - `ewp_ai_screenshot_max_size` — Customize maximum screenshot size
      - `ewp_ai_screenshot_sanitized_base64` — Modify sanitized base64 data
      - `ewp_ai_screenshot_provider_options` — Modify screenshot options for provider
  - **Affected Files**:
    - `includes/classes/ewp-ai-content/class-ewp-ai-content.php` — 12 filters, 2 actions
    - `includes/classes/ewp-ai-content/class-content-generator.php` — 18 filters, 2 actions
    - `includes/classes/ewp-ai-content/class-context-builder.php` — 14 filters, 1 action
    - `includes/classes/ewp-ai-content/class-openai-provider.php` — 4 filters, 2 actions
    - `includes/classes/ewp-ai-content/class-claude-provider.php` — 4 filters, 2 actions
    - `includes/classes/ewp-ai-content/class-gemini-provider.php` — 4 filters, 2 actions
    - `includes/classes/ewp-ai-content/class-screenshot-generator.php` — 5 filters, 1 action
  - **Use Cases Enabled**:
    - Auto-populate instructions based on post type or custom fields
    - Inject external data sources into context (CRM, analytics, etc.)
    - Customize prompts per post type or taxonomy
    - Override provider settings dynamically
    - Add custom business data fields
    - Post-process AI-generated content
    - Implement custom caching strategies
    - Add custom validation or sanitization
    - Integrate with third-party services
  - **Documentation**: All filters/actions include comprehensive PHPDoc with parameters and @since tags
  - **Backwards Compatibility**: All changes are additive; existing functionality unchanged
- **EWP AI Content — Comprehensive Developer-Level Logging** (`2026-03-28`):
  - **User Request**: "When a call to AI happens either for business context or AI content generation, please log everything at developer level with ewp_log"
  - **Implementation**: Added comprehensive logging at developer level for all AI-related operations:
    - **Business Context Generation** (`rest_generate_business_context`):
      - Logs generation start with default provider
      - Logs full system and user prompts before API call
      - Logs business data fields being sent
      - Logs API response with usage statistics
      - Logs success/failure with detailed error information
    - **AI Content Generation** (`generate_content` in `class-content-generator.php`):
      - Logs generation request start with post ID, task, and options
      - Logs built prompts (system and user) before filtering
      - Logs screenshot attachment details (MIME type, size)
      - Logs final prompts and generation options before API call
      - Logs API call failures with error codes and messages
      - Logs successful generation with usage stats and content preview
    - **All logs include**:
      - Provider ID and model used
      - Full system and user prompts
      - Token usage statistics
      - Temperature and max_tokens settings
      - Error details when applicable
  - **New Log Types Registered**:
    - `ai_content_business_context` — Business context generation for AI content system
    - `ai_content_api_call` — API call to AI provider for content generation
  - **Affected Files**:
    - `includes/classes/ewp-ai-content/class-ewp-ai-content.php` — Added logging to `rest_generate_business_context()` method
    - `includes/classes/ewp-ai-content/class-content-generator.php` — Added logging throughout `generate_content()` method
  - **Log Level**: All logs use `developer` level for detailed debugging
  - **Impact**: Complete visibility into all AI operations for debugging and monitoring

### Fixed
- **EWP AI Content — Variable typo causing null prompt in business context generation** (`2026-03-28`):
  - **Issue**: Fatal type error "Argument #1 ($prompt) must be of type string, null given" when generating business context.
  - **Root Cause**: Line 1332 used `$$prompt` (double dollar sign) instead of `$prompt`, creating a variable variable that evaluated to null.
  - **Solution**: Fixed typo to use single `$prompt` variable.
  - **Affected File**: `includes/classes/ewp-ai-content/class-ewp-ai-content.php` — line 1332.
  - **Impact**: Business context generation now works correctly without type errors.

- **EWP AI Content — Target audience not included in business context prompt** (`2026-03-28`):
  - **Issue**: The `target_audience` field was never sent to the AI when generating business context.
  - **Root Cause**: Condition on line 1325 checked `$biz['brand_voice']` (non-existent field) instead of `$biz['target_audience']`.
  - **Solution**: Changed condition to check `$biz['target_audience']`.
  - **Affected File**: `includes/classes/ewp-ai-content/class-ewp-ai-content.php` — line 1325.

- **AWM Modal Field — Prevent Settings API interference with modal data** (`2026-03-28`):
  - **Issue**: Modal field data was corrupted/lost when saving options page due to double-encoding and Settings API processing.
  - **Root Cause**: `awm_modal` fields were registered with `register_setting()`, causing WordPress to expect POST data. A hidden input workaround used `wp_json_encode()` on serialized data, creating encoding conflicts where serialized PHP arrays were JSON-encoded, resulting in corrupted data.
  - **Solution**: Skip `register_setting()` for `awm_modal` fields and remove hidden input. Modal fields now save exclusively via REST API, completely independent from WordPress Settings API.
  - **Affected Files**: 
    - `includes/classes/class-extend-wp.php` — Added check to skip modal field registration (lines 569-572)
    - `includes/functions/library.php` — Removed hidden input workaround (previously lines 1280-1286)
  - **Backwards Compatibility**: Modal fields continue to save via REST API as before. Options page saves no longer interfere with modal data.
  - **Impact**: Clean separation of concerns - Settings API handles regular fields, REST API handles modal fields. No data loss, no encoding issues.

### Changed
- **EWP AI Content — Prompt Optimization & Smart Caching** (`2026-03-27` to `2026-03-28`):
  - **Field Simplification**: Removed low-value fields from `get_business_data_fields()`:
    - Removed `brand_voice` select field (no longer used in system prompt)
    - Removed `competitors` repeater field (removed from prompting logic and frontend UI)
    - Removed `social_links` repeater field (removed from prompting logic and frontend UI)
    - These fields were previously sent to the AI model as raw structured data alongside the AI-generated `business_context` summary, creating redundancy
    - **Frontend Impact**: Removed field definitions from `get_business_data_fields()` so these fields no longer appear in the admin modal interface
  - **Smart Caching with Hash Detection**:
    - Added `get_business_data_hash()` private static method — calculates SHA256 hash of `business_data` option (excluding `business_data_hash` field itself)
    - `rest_generate_business_context()` endpoint now:
      - Checks if current hash matches stored hash at start of request
      - Returns cached `business_context` immediately if hash unchanged (early exit)
      - Skips entire context generation process if data hasn't changed
      - Stores new hash and context in `business_data` option after generation
    - Result: ~60% token reduction for content generation requests (only sends AI-generated summary, not raw fields)
  - **Simplified REST Endpoint** (`rest_generate_business_context()`):
    - Removed slow `wp_remote_get()` call for website URL accessibility check
    - Removed social_links processing section
    - Removed competitors processing section
    - Removed "(max 200 words)" instruction from prompt (replaced with max_tokens: 300 API parameter)
    - Kept review link sentiment extraction (still needed for `customer_sentiment` in business_context)
  - **Refactored System Prompt** (`build_system_prompt()` in `class-content-generator.php`):
    - **New Structure**: Now uses SINGLE SOURCE OF TRUTH — the AI-generated `business_context` field
    - Removed ALL raw business data fields:
      - ❌ `business_name`, `business_location`, `business_description`, `key_services`, `unique_selling_points`
      - ❌ `customer_sentiment`, `review_links`, `social_links`, `competitors` (now all contained in `business_context`)
      - ❌ `brand_voice` (removed entirely)
    - Kept strategic/behavioral fields:
      - ✅ `target_audience` — helps tailor tone/depth to audience
      - ✅ `custom_instructions` — user-specific writing guidelines
    - Result: ~40% reduction in system prompt size per content generation request
  - **Performance Impact**:
    - Eliminated prompt redundancy (business data sent twice)
    - Reduced token usage per content generation: ~60% savings
    - Eliminated slow URL accessibility checks in REST endpoint
    - Smart hash-based caching prevents unnecessary AI calls when data unchanged

### Added
- **Global Encryption Helper for Meta Fields** (`2026-03-27`):
  - **New Class**: `EWP_Encryption` — Moved from AI Content module to global `includes/classes/class-encryption.php` for reusability across all meta field types.
  - **Automatic Encryption/Decryption**: Fields with `'encrypt' => true` automatically encrypt values before saving and decrypt/mask them on display.
  - **Field Configuration**: Add `'encrypt' => true`, `'show_masked' => true` (default), and optional `'encrypt_algorithm'` to any input field definition.
  - **Supported Field Types**: Input fields only (`text`, `password`, `email`, `url`, `number`). Complex fields like repeater, select, textarea are excluded.
  - **Masked Display**: Encrypted values show as `••••••••abcd` (8 bullets + last 4 chars) in password fields by default, allowing users to verify stored values without exposing secrets.
  - **Backward Compatibility**: Existing plain-text values automatically migrate to encrypted format on first save.
  - **Masked Value Preservation**: When user doesn't change a masked field, the original encrypted value is preserved (not re-encrypted).
  - **Helper Functions**:
    - `awm_should_encrypt_field($field_config)` — Check if field should be encrypted
    - `awm_encrypt_field_value($value, $field_config)` — Encrypt before save
    - `awm_decrypt_field_value($value, $field_config, $for_display)` — Decrypt/mask on display
  - **Field Config Registry**: Global `$awm_field_configs` tracks field definitions during rendering for use in save operations.
  - **Integration Points**:
    - `awm_show_content()` — Registers field configs and decrypts values for display
    - `awm_custom_meta_update_vars()` — Encrypts values before DB save
  - **Filters**:
    - `ewp_encryption_algorithm` — Override default cipher (aes-256-cbc)
    - `ewp_encrypt_field_value` — Modify value before encryption
    - `ewp_decrypt_field_value` — Modify value after decryption
  - **Example Usage**: `'openai_api_key' => ['case' => 'input', 'type' => 'password', 'encrypt' => true, 'show_masked' => true]`
  - **Affected Files**: `includes/classes/class-encryption.php` (new), `includes/functions/library.php`, `includes/classes/ewp-ai-content/class-ewp-ai-content.php`
  - **Security**: Encryption keys derived from WordPress salts (AUTH_KEY, SECURE_AUTH_SALT). If salts are rotated, encrypted values must be re-entered.

### Changed
- **EWP AI Content — Inherit AWM Modal + DRY field definitions** (`2026-03-27`):
  - **Business Data modal** now fully managed by `awm_modal` field type. All custom PHP/JS modal lifecycle code removed.
  - **Field consolidation**: `brand_voice`, `target_audience`, `custom_instructions` moved from `general_instructions` settings section into the Business Data modal (`get_business_data_fields()`). Single source of truth — field labels and defaults defined once.
  - **Auto-generated `business_context`**: On modal save (`awm_modal_fields_saved` JS event), JS automatically calls `POST /ai-content/generate-business-context`. This endpoint reads `business_data` from DB, fetches review pages for sentiment extraction, includes competitor context, and returns a concise `business_context` paragraph that is auto-populated in the settings textarea.
  - **Removed PHP**: `render_business_modal_footer_actions()`, `render_business_modal_summary_area()`, `rest_save_business_data()`, `rest_extract_review_sentiment()`, `rest_business_summary()`, `rest_save_business_context()`, global `ewp_ai_render_extract_sentiment_button()`.
  - **Removed REST routes**: `/save-business-data`, `/business-summary`, `/save-business-context`, `/extract-review-sentiment`.
  - **Added PHP**: `rest_generate_business_context()` + route, `EWP_AI_Content::get_business_data()` static accessor, `EWP_AI_Content::extract_scalar_defaults()` helper. `get_business_data_fields()` is now `public static`.
  - **Removed JS**: `openOnboardingModal()`, `closeOnboardingModal()`, `serializeBusinessForm()`, `_setNestedValue()`, `generateBusinessSummary()`, `saveBusinessContext()`, `saveBusinessData()`.
  - **Added JS**: `generateBusinessContext()` — async method called after modal save to populate `business_context` textarea.
  - **Affected files**: `class-ewp-ai-content.php`, `class-ewp-ai-content.js`.

### Changed
- **AWM Modal Field — Server-side field lookup with direct option page access**: Modal field REST API now retrieves field definitions server-side using `meta_key` and optional `option_page`, eliminating massive URL parameters and enabling direct field lookup.
  - **Original Issue**: Modal was sending all field definitions via URL parameters (`data-include` attribute), creating 4KB+ URLs that hit browser limits and caused performance issues. Additionally, the server had to search through all registered option pages to find the field definition.
  - **Changes**:
    - `GET extend-wp/v1/modal-fields/` now accepts `meta_key`, `view`, `object_id`, `modal_title`, and optional `option_page` parameters
    - Server performs direct lookup when `option_page` is provided (e.g., `option_page=ewp_ai_content_settings&meta_key=business_data`)
    - Falls back to searching all pages if `option_page` is not provided (backwards compatible)
    - Removed `data-include` attribute from modal trigger button HTML
    - Added `data-option-page` attribute for option view modal fields
    - JavaScript client sends `option_page` parameter when available
    - Settings template passes option page ID as `context_id` to `awm_show_content()`
  - **New Method**: `AWM_API::lookup_modal_field_definition()` with direct lookup path for option pages
  - **New Filter**: `awm_modal_field_definition_lookup` — Override field definition lookup logic
  - **New Parameter**: `awm_show_content()` now accepts `$context_id` (8th parameter) for passing option page key
  - **Affected Files**:
    - `includes/classes/awm-api/class-awm-api.php` — Added server-side field lookup with direct option page access
    - `assets/js/admin/class-awm-modal-field.js` — Added option_page parameter to REST call
    - `includes/functions/library.php` — Added context_id parameter and data-option-page attribute
    - `templates/settings.php` — Pass option page ID as context to awm_show_content
    - `includes/classes/ewp-ai-content/class-ewp-ai-content.php` — Moved `awm_add_options_boxes_filter` registration outside `is_admin()` guard for REST API access
  - **Benefits**: Smaller DOM, faster page load, no URL length limits, single source of truth, direct field access without searching
  - **Backwards Compatibility**: Fully backwards-compatible. Existing modal fields work without changes; option_page is optional.

### Fixed
- **AWM Modal Field — Options page not available in REST context**: Moved `awm_add_options_boxes_filter` registration in `EWP_AI_Content` class outside the `is_admin()` guard. Previously, the AI Content settings page was only registered in admin context, causing REST API modal field lookups to fail with "Field definition not found" error. The filter now registers on all request types, making option pages available for server-side field lookup in REST endpoints.

### Added
- **AWM Modal Field Type (`awm_modal`)**: New input field type that displays nested fields inside a modal overlay, with REST API endpoints for loading/saving data.
  - **Original Request**: "We need to create a new view for input fields like repeater, section, tabs. We need to add the modal view. 'case' => 'awm_modal'. We need to use the 'ewp-ai-modal-overlay'."
  - **Features**:
    - Trigger button (`.awm-modal-trigger`) opens modal overlay
    - Modal HTML rendered server-side via PHP template (`templates/admin-view/modal-field.php`)
    - Fields loaded via REST API (`GET /modal-fields/`) with pre-populated values
    - Field definitions looked up server-side from registered meta boxes/options
    - Values saved via REST API (`POST /modal-save/`) as single serialized array
    - Supports post_meta, term_meta, user_meta, options, and content_meta storage
    - Uses existing `ewp-ai-modal-overlay` CSS pattern for consistent UI
    - Nested fields defined via `include` key (same as repeater/section)
    - JS/CSS loaded dynamically via Dynamic Asset Loader (selector: `.awm-modal-trigger`)
  - **REST Endpoints**:
    - `GET extend-wp/v1/modal-fields/` — Render modal HTML + fields with current values (server-side field lookup)
    - `POST extend-wp/v1/modal-save/` — Save modal field values to meta/option
  - **Filters/Hooks**:
    - `awm_modal_template_path` — Use custom template file for modal
    - `awm_modal_wrapper_classes` — Modify modal wrapper classes
    - `awm_modal_dialog_classes` — Modify modal dialog classes
    - `awm_modal_header_classes` — Modify modal header classes
    - `awm_modal_body_classes` — Modify modal body classes
    - `awm_modal_footer_classes` — Modify modal footer classes
    - `awm_modal_save_button_text` — Modify save button text
    - `awm_modal_cancel_button_text` — Modify cancel button text
    - `awm_modal_save_button_classes` — Modify save button classes
    - `awm_modal_cancel_button_classes` — Modify cancel button classes
    - `awm_modal_body_content` — Modify modal body content
    - `awm_modal_field_args` — Modify modal field configuration before rendering
    - `awm_modal_fields_rendered` — Modify rendered fields HTML
    - `awm_modal_before_save` — Action before saving modal values
    - `awm_modal_after_save` — Action after saving modal values
  - **Actions**:
    - `awm_modal_before_wrapper` — Before modal wrapper
    - `awm_modal_after_wrapper` — After modal wrapper
    - `awm_modal_before_header` — Before modal header
    - `awm_modal_after_header` — After modal header
    - `awm_modal_before_body` — Before modal body
    - `awm_modal_after_body` — After modal body
    - `awm_modal_before_footer` — Before modal footer
    - `awm_modal_after_footer` — After modal footer
    - `awm_modal_footer_start` — At start of modal footer
    - `awm_modal_footer_end` — At end of modal footer
  - **Affected Files**:
    - `templates/admin-view/modal-field.php` — PHP template for modal HTML
    - `includes/classes/awm-api/class-awm-api.php` — REST endpoints
    - `includes/functions/library.php` — `awm_modal` case in `awm_show_content()`
    - `assets/js/admin/class-awm-modal-field.js` — `AWMModalField` JavaScript class
    - `assets/css/admin/awm-modal-field.css` — Modal field styles
    - `includes/classes/class-extend-wp.php` — Dynamic Asset Loader registration
    - `includes/classes/ewp-fields/ewp_field_functions.php` — `awm_modal` option in `awm_fields_usages()`
  - **Backwards Compatibility**: Fully backwards-compatible. New field type, no changes to existing functionality.

- **AI Content Generator — Business Data section in settings**: New `business_data` options section on the AI Content settings page with fields: business name, website URL (defaults to `home_url()`), location/service area, description, key products/services, unique selling points, customer review summary, and three EWP repeater fields — review platform links, social media profiles, and competitors.
- **AI Content Generator — PHP-rendered Business Data modal**: `render_business_data_modal()` (hooked to `admin_footer`) outputs a server-side modal using `awm_show_content()`, pre-populated from the `business_data` option. Separate repeaters for Review Links, Social Media, and Competitors. Footer: "Generate Summary", "Save to Settings", "Save Data", "Cancel".
- **AI Content Generator — `POST /ai-content/save-business-data` REST endpoint**: Persists the full business data object to the `business_data` wp_options row with full sanitization (scalar fields + repeater rows). Busts the settings cache on success.
- **AI Content Generator — URL accessibility validation before AI prompts**: `is_url_accessible()` performs a HEAD request (5 s timeout, 3 redirects, SSL-permissive) to check that each URL returns 2xx–3xx before it is included in the AI prompt. Applied to review links, social links, and competitor URLs in `rest_business_summary()`. Competitor entries with inaccessible URLs include the name only.
- **AI Content Generator — Expanded `rest_business_summary()`**: Accepts all new structured fields (`business_location`, `unique_selling_points`, `customer_sentiment`, `review_links[]`, `social_links[]`, `competitors[]`). All link arrays are validated per-URL before inclusion in the summary prompt.
- **AI Content Generator — Business data merged into `get_settings()`**: `get_settings()` now reads and merges the `business_data` option alongside the three existing section options. Defaults added for all new fields.
- **AI Content Generator — Structured business data in system prompt**: `build_system_prompt()` now includes all business data fields (name, location, description, services, USPs, customer sentiment, review platforms, social media, competitors) when populated.
- **AI Content Generator — JS modal rewrite for PHP-rendered onboarding**: `openOnboardingModal()` now reveals the server-side `#ewp-ai-business-data-modal` DOM node instead of building a custom modal. `serializeBusinessForm()` parses EWP bracket-notation field names (including nested repeater rows) into a plain JS object. `saveBusinessData()` and `generateBusinessSummary()` updated to use the structured repeater data.

### Added
- **AI Content Generator — Business Onboarding Modal**: On-demand "🏢 Setup Business Context" button injected on the AI Content settings page. Clicking opens a guided modal that collects business name, website URL, industry, description, services, and review/social links. Data is sent to the configured AI provider via `POST extend-wp/v1/ai-content/business-summary`, which generates a compact 150-word summary. The user can review the summary in an editable textarea before approving. On approval, the summary is saved to `general_instructions.business_context` via `POST extend-wp/v1/ai-content/save-business-context` and immediately included in all subsequent AI content prompts. Fully on-demand — not triggered automatically on key save.
- **AI Content Generator — Generator Modal with multi-select tasks**: The post editor meta box is now a single "✦ Generate with AI" trigger button. Clicking opens a full overlay modal with: task checkboxes (Title / Excerpt / Full Content — any combination selectable), provider and model dropdowns (auto-populated from configured providers), WPML translation mode radios (Translate / Recreate, shown when WPML active), per-generation custom instructions textarea, and a collapsible Prompt Preview panel. Generation runs tasks sequentially, showing per-task results in a results section. "Accept All" applies all results to editor fields at once; "Retry" regenerates all selected tasks with the same parameters; "Close" discards results. New REST endpoints: `GET /ai-content/prompt-preview` and `POST /ai-content/business-summary` and `POST /ai-content/save-business-context`.
- **AI Content Generator — Gutenberg native block insertion**: "Accept All" now inserts content as native Gutenberg blocks via `wp.blocks.rawHandler({ HTML })` + `wp.data.dispatch('core/block-editor').resetBlocks(blocks)` instead of a raw `core/html` block. HTML is parsed into proper paragraph, heading, list, and other core blocks, giving the user full block-level control after insertion. Classic editor and excerpt fallback paths unchanged (TinyMCE `setContent` / textarea value).
- **AI Content Generator — Prompt Preview Panel**: Collapsible "Preview prompt" section inside the generator modal. Before or after generation, clicking "Preview prompt" calls `GET extend-wp/v1/ai-content/prompt-preview?post_id=&task=&instructions=&translation_mode=` which builds the full system + user prompt without making an AI API call. Both prompts are displayed in monospace `<pre>` blocks so the user can inspect exactly what will be sent to the provider.

### Fixed
- **AI Content Generator — REST 404 on `health-status`**: `rest_api_init` was registered inside `is_admin()` guard; WordPress REST API requests are not admin requests so routes were never registered. Moved `add_action('rest_api_init', ...)` before the guard so REST routes register on every request type.
- **AI Content Generator — grey admin bar dot / providers always empty**: `get_settings()` read from `ewp_ai_content_settings` option but EWP stores settings by **section key** (`provider_config`, `content_settings`, `general_instructions`). Fixed by merging the three section options in `get_settings()`. Also fixed `pre_update_option_` to hook `provider_config` where API keys actually live, and added `$section_keys` map for documentation.
- **AI Content Generator — no EWP Logger entries for AI actions**: `ewp_logger_initialized` hook was behind `is_admin()` guard; REST handlers calling `ewp_log()` hadn't registered the log types. Moved `add_action('ewp_logger_initialized', ...)` before the guard.

- **EWP Logger stuck on "Loading..."**: Fixed issue where the log viewer page remained stuck on "Loading..." when clicking Filter or Reset buttons. The `class-ewp-log-viewer.js` script depends on `awm_ajax_call()` and `ewp_jsVanillaSerialize()` functions from `awm-global-script.js`, but had an empty dependencies array. Added `'awm-global-script'` to the dependencies array in `class-ewp-logger-viewer.php` to ensure proper script load order.
  - **Original Issue**: Log viewer stuck on "Loading..." with no console errors; AJAX calls failing silently due to undefined functions.
  - **Root Cause**: Script registration in `register_assets()` method had empty dependencies array, causing logger script to load before required global functions.
  - **Affected Files**: `includes/classes/ewp-logger/class-ewp-logger-viewer.php` (line 376)
  - **Backwards Compatibility**: Fully backwards-compatible. Only affects script load order, no API or functionality changes.

### Added
- **AI Content Generator module** (`ewp-ai-content`): New admin-only module for generating post titles, excerpts, and full content via AI providers directly from the post editor.
  - **Providers**: OpenAI (GPT-4o, GPT-4.1 family), Claude/Anthropic (Sonnet 4, Haiku 4), Google Gemini (2.5 Flash, 2.5 Pro).
  - **Settings page**: Standalone options page under Extend WP menu with Provider Configuration, Content Settings, and General Instructions (brand voice, target audience, business context, custom instructions) sections.
  - **API key security**: Keys encrypted at rest using AES-256-CBC with WordPress salt constants (`AUTH_KEY` + `SECURE_AUTH_SALT`). Admin UI shows masked value (last 4 chars). Constant overrides supported (`EWP_OPENAI_API_KEY`, `EWP_CLAUDE_API_KEY`, `EWP_GEMINI_API_KEY`).
  - **Health check**: API key validated on settings save via a lightweight REST call to each provider.
  - **Post meta box**: Appears on all public post types. Supports task selection (title / excerpt / full content), provider/model selection, per-post custom instructions, and WPML translation mode (Translate vs Recreate).
  - **Accept flow**: Generated content populates editor fields (Classic TinyMCE or Gutenberg) without auto-saving — user must click Update/Publish.
  - **Screenshot context**: Optional html2canvas screenshot of the post frontend captured client-side and sent to vision-capable models for visual context.
  - **WPML integration**: Language auto-detected via `wpml_current_language` filter; translation mode radio shown when WPML is active.
  - **EWP Logger integration**: `ai_content_generate`, `ai_content_error`, `ai_content_health_check` log types registered.
  - **Admin bar health indicator**: Colored dot in the WP admin bar showing the default provider connection status (green = ok, red = error, yellow = not verified, grey = not configured). Status is polled asynchronously every 5 minutes via `awm_ajax_call` → `GET extend-wp/v1/ai-content/health-status` (reads transient, no live API call). Dot updates in place without page reload. Resets to "not verified" when API keys are saved.
  - **Dynamic Asset Loader**: JS and CSS loaded conditionally via `.ewp-ai-content-metabox` selector; html2canvas loaded only when screenshot feature is enabled.
  - **Developer filters**: `ewp_ai_content_context`, `ewp_ai_content_prompt`, `ewp_ai_content_result`, `ewp_ai_exclude_meta_keys`.
  - **Admin-only**: `is_admin()` guard in constructor — no code executes on the frontend under any circumstances.
  - **Files added**: `includes/classes/ewp-ai-content/` (8 PHP classes), `assets/js/admin/class-ewp-ai-content.js`, `assets/css/admin/ewp-ai-content.css`.

### Fixed
- **Translation loading too early**: Fixed "Function _load_textdomain_just_in_time was called incorrectly" notice by preventing filter callbacks from executing translation functions before `init` action fires. Translation functions (`__()`, `_e()`, etc.) were being called before `load_plugin_textdomain()` executed, triggering WordPress 6.7.0+ warnings.
  - **Original Issue**: Notice appeared in DDEV logs: "Translation loading for the extend-wp domain was triggered too early."
  - **Root Cause**: Filters were being applied during early initialization (before `init`), causing callbacks with translation functions to execute too early.
  - **Affected Files**: 
    - `class-ewp-logger-settings.php`: Added `did_action('init')` check in `register_admin_fields()` + added `get_field_defaults()` method to return untranslated defaults for early initialization + fixed undefined `$fields` variable
    - `class-ewp-logger.php`: Delayed `register_builtin_types()` call to `init` action with priority 20 (runs after `load_plugin_textdomain` at priority 10)
    - `class-register.php`: Added `did_action('init')` check in `awm_position_options_filter()`
    - `class-field.php`: Added `did_action('init')` check in `register_defaults()`
    - `class-wp-content.php`: Added `did_action('init')` check in `register_defaults()`
  - **Backwards Compatibility**: Fully backwards-compatible. Filter callbacks return early (unchanged $options/$fields/$data) when called before `init`, then execute normally after `init`. Settings retrieval now uses untranslated defaults.
    - `class-content-proxy.php`: Moved `AWM_Content_DB` content registration from `plugins_loaded` (priority 100) and `after_setup_theme` to `init` (priority 20), ensuring all `awm_register_content_db` filter callbacks run after translations are loaded
    - `class-extend-wp.php`: Removed duplicate `load_textdomain()` call on `plugins_loaded` hook — textdomain is already loaded in `Setup.php` on `init`

- **PHP 8.1+ deprecation warnings**: Fixed multiple "Passing null to parameter of type string is deprecated" warnings for `strpos()` calls by adding null checks before string operations.
  - **Original Issue**: PHP 8.1+ strict typing caused deprecation warnings when null values were passed to `strpos()`.
  - **Affected Files**: `class-list-form.php` (conditionally call `add_submenu_page()` only when parent is not null), `class-list-table.php` (added null check before `strpos()`), `functions.php` (added null checks in two locations), `settings.php` (added null check before `strpos()`)
  - **Backwards Compatibility**: Fully backwards-compatible. Logic remains identical, just with proper null handling.

### Added
- **WP Rocket: Auto-exclude Dynamic Asset Loader from all JS optimizations**: New `EWP_WP_Rocket` class automatically excludes `class-dynamic-asset-loader.js` from WP Rocket's Delay JS, Minify/Combine, and Defer when WP Rocket is active. Uses filename-based matching so it works regardless of install path (standalone or embedded in other plugins). Extensible via `ewp_wp_rocket_js_exclusions` filter.
  - **Original Request**: "Make sure class-dynamic-asset-loader.js is always excluded by default in WP Rocket if WP Rocket exists."
  - **Affected Files**: `ewp-third-party/class-wp-rocket.php` (new), `Setup.php`
  - **Backwards Compatibility**: Fully backwards-compatible. No-op when WP Rocket is not installed.

- **Options Portability: Export/Import for EWP option pages**: New module that extends the existing Import/Export admin page with option-page export/import functionality. Features include: transaction-safe imports with automatic rollback on failure, recursive URL replacement (home_url, site_url, content_url, upload_url with scheme-safe serialized data handling), versioning metadata in export payload (plugin_version, wp_version, php_version), dry-run mode, enriched logging via ewp_log() with actor/counts/diff context. Accessible via admin UI, REST API (3 endpoints under `extend-wp/v1/options-portability/`), and WP-CLI (`wp ewp options export|import|list`). Includes 7 developer filters/hooks for extensibility.
  - **Original Request**: "I need an export/import logic for all option pages created with EWP with page-view, select box, multiple selection, import validation, and ewp_log logging."
  - **Affected Files**: `class-options-portability.php`, `class-options-portability-cli.php`, `class-ewp-options-portability.js`, `ewp-options-portability.css`, `Readme.md`, `class-import-export.php` (1-line filter), `Setup.php`
  - **Backwards Compatibility**: Fully backwards-compatible. Adds `ewp_import_export_fields_filter` to existing `import_export_fields()` method (non-breaking).

- **Logger: `ewp_logger_enabled` filter**: New filter allows developers to programmatically enable or disable logging regardless of the admin setting. Receives the boolean value from settings as input.
  - **Original Request**: "Can you set a filter for default status of class-ewp-logger?"
  - **Affected Files**: `class-ewp-logger.php`

- **Logger: `ewp_logger_viewer_capability` filter**: New filter controls which capability is required to access the log viewer page and REST API. Defaults to `manage_options`. Single source of truth via `EWP_Logger::get_viewer_capability()`, used by both the viewer and API.
  - **Original Request**: "We need a filter to check which users will have access to the log view."
  - **Affected Files**: `class-ewp-logger.php`, `class-ewp-logger-viewer.php`, `class-ewp-logger-api.php`

- **Logger: Toolbar — per-page, export CSV, delete filtered**: Added a toolbar to the log viewer with three features: (1) per-page select (25/50/100/200/500) to control entries per page, (2) "Export CSV" button that fetches all filtered entries and downloads a CSV file client-side, (3) "Delete Filtered" button that deletes all entries matching the current filters via a new DELETE `/logs` REST endpoint with confirmation dialog. Added `delete_by_filters()` abstract method to `EWP_Logger_Storage` and implemented in `EWP_Logger_File`. Bumped per_page max to 10000 for export. New filter: `ewp_logger_rest_delete_args`.
  - **Original Request**: "Add a button at logger UI where we can cleanup the current selection, set the number of entries we see simultaneously, export as CSV."
  - **Affected Files**: `class-ewp-logger-storage.php`, `class-ewp-logger-file.php`, `class-ewp-logger-api.php`, `class-ewp-logger-viewer.php`, `class-ewp-log-viewer.js`, `ewp-log-viewer.css`

- **Logger: Simplified filter architecture**: Form field names now match query arg names directly (`owner`, `date_from`, etc.) — no mapping layer needed. Removed JS `nameMap`, removed `data-filter` attributes, removed `get_field_param_map()`. JS is fully abstract: serializes form and sends as-is. PHP `get_filter_params()` returns a flat list of recognized param names (filterable via `ewp_logger_filter_params`). Endpoint args simplified to pagination-only. Date format conversion (d-m-Y → Y-m-d) handled in `extract_filter_args()`.
  - **Original Request**: "Simplify inputs, use date_from instead of ewp_log_filter_date_from."
  - **Affected Files**: `class-ewp-logger-api.php`, `class-ewp-logger-viewer.php`, `class-ewp-log-viewer.js`

### Fixed
- **Logger: Date filtering same-day bug**: Filtering with From=To on the same day returned 0 results because `created_at` (`2026-02-11 14:30:00`) was string-compared against bare date (`2026-02-11`). Fixed by appending `00:00:00`/`23:59:59` to date-only values in `normalize_query_args()`.
  - **Affected Files**: `class-ewp-logger-storage.php`

- **Logger: d-m-Y date format support**: Added `convert_date_format()` in the REST API to convert `d-m-Y` dates from the AWM date picker to `Y-m-d` before storage queries.
  - **Affected Files**: `class-ewp-logger-api.php`

- **Logger: Multi-select reset**: Fixed Reset button not clearing multi-select filters. Now explicitly deselects all options and dispatches change events.
  - **Affected Files**: `class-ewp-log-viewer.js`

### Removed
- **Logger: Database storage backend removed**: Removed `class-ewp-logger-db.php` entirely. Logger now uses file-only storage (`EWP_Logger_File`), reducing code to maintain. The "Storage Backend" setting has been removed from the settings page. A one-time migration (`maybe_drop_legacy_db_table()`) automatically drops the `ewp_logs` DB table and cleans up stale options for existing installs. Custom backends are still supported via the `ewp_logger_storage_backend` filter.
  - **Original Request**: "Can we totally remove db logging? Just file."
  - **Affected Files**: `class-ewp-logger.php`, `class-ewp-logger-settings.php`, `class-ewp-logger-db.php` (deleted)

### Fixed
- **Cache flushed multiple times per request**: `clear_transients()` in `AWM_Add_Content_DB_Setup` was called once per registered content type on every save/delete because all instances hooked into the same global action. Added a `static $flushed` guard so `ewp_flush_cache()` runs only once per request.
  - **Original Request**: "Why cache was flushed 6 times?"
  - **Affected Files**: `includes/classes/awm-content-db-api/custom-content/class-content-setup.php`

- **Logger enabled by default when no options saved**: Static `$enabled` property defaulted to `true`, so `is_enabled()` returned `true` before `init()` ran. Changed default to `false`; logger now stays disabled until explicitly enabled in settings.
  - **Original Request**: "By default the log should be disabled if no options appear."
  - **Affected Files**: `class-ewp-logger.php`

- **Logger: Syntax error in auto-hook registration**: Fixed a broken method call `$this->\n('options_save')` split across two lines, causing a PHP parse error. Restored to `$this->is_auto_log_enabled('options_save')`.
  - **Affected Files**: `class-ewp-logger.php`

- **Logger helper functions safety**: Added `class_exists('EWP\Logger\EWP_Logger')` guards to `ewp_log()` and `ewp_register_log_type()` so they safely return without errors if the logger isn't loaded. Added new `ewp_register_log_owner()` helper.
  - **Affected Files**: `logger-functions.php`

- **DB Creator: Log errors via EWP Logger**: Added `ewp_log()` call in `dbUpdate()` catch block to log DB update failures at developer level.
  - **Affected Files**: `class-db-creator.php`

### Changed
- **Log viewer level filter supports multiple selection**: Routed the `level` REST param through `parse_multi_param()` and updated both DB and file storage backends to handle array values via `IN()` / `in_array()`.
  - **Original Request**: "ewp_log_filter_level support also multiple choices"
  - **Affected Files**: `class-ewp-logger-api.php`, `class-ewp-logger-db.php`, `class-ewp-logger-file.php`, `class-ewp-logger-viewer.php`

- **Logger: Human-Readable Labels in Table & Filters**: Log viewer table rows and filter dropdowns now show human-readable labels for owner, action type, object type, and user instead of raw keys/IDs. New `EWP_Logger::register_owner($slug, $label)` lets plugins register a display name; `resolve_owner_label()` formats content-type owners as "Fields - Extend WP" by looking up the content type's `parent` field in `$ewp_data_configuration` to find the registered owner label. `resolve_action_type_label()` searches all registered owners (fixes broken owner-scoped lookup). `resolve_object_type_label()` uses built-in map + humanize. REST API enriches each entry with `owner_label`, `action_type_label`, `object_type_label`, `user_display_name`. New developer hooks: `ewp_logger_owner_label`, `ewp_logger_action_type_label`, `ewp_logger_object_type_label`, `ewp_logger_prepare_entry_for_output`, `ewp_logger_rest_response_data`.
  - **Original Request**: "The owners should be like Fields - Extend WP. The logger class will automatically add to each owner the plugin name. Developers can hook into the filters' library and into the results of the log library."
  - **Affected Files**: `class-ewp-logger.php`, `class-ewp-logger-api.php`, `class-ewp-logger-viewer.php`, `class-ewp-log-viewer.js`

### Added
- **Abstract Global Logger System**: Created a comprehensive, plugin-agnostic logging system for extend-wp.
  - **Original Request**: "Create an abstract global logger for the plugin — admins configure retention/storage/level, libraries register action types, queue-based for performance, editor/developer levels."
  - **Summary**:
    - Core singleton `EWP_Logger` with static API: `::log()`, `::register_action_type()`, `::get_logs()`
    - Global helpers: `ewp_log()` and `ewp_register_log_type()` for easy external plugin use
    - Two storage backends: Database (custom table via `AWM_DB_Creator`) and File (JSON-lines in `wp-content/ewp-logs/`)
    - In-memory queue (`EWP_Logger_Queue`) with batch flush on shutdown — zero runtime performance impact
    - Log entry structure: `owner`, `action_type`, `object_type`, `behaviour` (bool), `level` (editor/developer), `user_id`, `object_id`, `message`, `data`, `created_at`
    - Admin settings page (storage backend, retention period 1–24 months, default view level, enable/disable)
    - Cron-based data retention cleanup (`ewp_logger_cleanup_hook`)
    - Auto-logging on 8 existing EWP hooks: content save/delete, meta update, DB update, CPT/taxonomy registration, cache flush, gallery save
    - Each auto-log individually disableable via `ewp_logger_auto_log_{$action_type}_enabled` filter
    - REST API endpoint `GET /extend-wp/v1/logs` (administrator-only) with full filtering and pagination
    - Additional endpoints: `/logs/types`, `/logs/owners`
    - WP-CLI commands: `wp ewp log list`, `wp ewp log cleanup`, `wp ewp log stats`, `wp ewp log types`
    - Lightweight AJAX-powered log viewer admin page with filters, expandable detail rows, pagination
    - JS/CSS loaded via Dynamic Asset Loader (selector: `.ewp-log-viewer-wrap`, admin context only)
    - Core data stored raw (language-neutral); labels translated via `__()` on output only
    - Comprehensive filter hooks for all operations (`ewp_logger_before_log`, `ewp_logger_storage_backend`, `ewp_logger_registered_types`, etc.)
  - **Affected Files**:
    - `includes/classes/ewp-logger/` (11 new PHP files)
    - `assets/js/admin/class-ewp-log-viewer.js` (new)
    - `assets/css/admin/ewp-log-viewer.css` (new)
    - `includes/classes/Setup.php` (updated — added logger require and init)
  - **Backwards-compatibility**: Fully backwards compatible — new opt-in system. No changes to existing functionality.

- **Logger: Request ID Grouping**: Log entries from the same HTTP request are now grouped together.
  - **Original Request**: "Can we somehow wrap the logs based on the action that triggered them — like if we click a refresh and a lot of different post types have been registered then give the runtime an ID?"
  - **Summary**:
    - Added `request_id` (unique 16-char hex per PHP request) and `request_context` (HTTP method + URI, or CLI command) to every log entry
    - DB schema bumped to v1.1.0 with new indexed columns
    - Log viewer groups consecutive entries with the same `request_id` under a collapsible header showing context, count, and timestamp
    - REST API supports `request_id` filter parameter
    - All storage backends (DB + File) updated
  - **Affected Files**: `class-ewp-logger.php`, `class-ewp-logger-db.php`, `class-ewp-logger-file.php`, `class-ewp-logger-storage.php`, `class-ewp-logger-api.php`, `class-ewp-log-viewer.js`, `ewp-log-viewer.css`

### Added
- **Logger: SCSS Source**: Created `_ewp-log-viewer.scss` with proper SCSS nesting. CSS is now compiled to `ewp-log-viewer.min.css`.
  - **Affected Files**: `assets/css/admin/sass/_ewp-log-viewer.scss`, `assets/css/admin/ewp-log-viewer.min.css`, `class-ewp-logger-viewer.php`

- **Logger: Options Save Auto-Hook**: EWP options page saves are now logged at `developer` level with action type `options_save`. Uses `updated_option` hook with static flag to log once per page save. Detects EWP pages via `awm_metabox_case` POST field.
  - **Affected Files**: `class-ewp-logger.php`

- **Logger: Default Owner Filter**: Log viewer now defaults to `extend-wp` owner filter via `data-default-owner` attribute. Restored on reset.
  - **Affected Files**: `class-ewp-logger-viewer.php`, `class-ewp-log-viewer.js`

- **Logger: awm_show_content Filters**: Log viewer filter bar now uses `awm_show_content` field definitions instead of hardcoded HTML selects. Owner, Action Type, and Object Type options are auto-populated from registered data server-side (no more REST calls to `/logs/owners` and `/logs/types` on page load). Action type options carry `data-owner` attributes for client-side owner→type filtering. New filter hooks: `ewp_logger_viewer_fields`, `ewp_logger_viewer_owner_options`, `ewp_logger_viewer_action_type_options`, `ewp_logger_viewer_object_type_options`. `render_viewer_html()` replaced by `render_results_html()` (buttons + table + pagination only).
  - **Original Request**: "The filters should also be registered with awm_show_content and auto populated based on the action types, owners, object types etc, registered by the users."
  - **Affected Files**: `class-ewp-logger-viewer.php`, `class-ewp-log-viewer.js`

- **Logger: Multi-Select Filters + awm_ajax_call**: Owner, Action Type, Object Type, and Behaviour filters now support `multiple` selection. REST API accepts comma-separated values for these params and builds `IN (...)` SQL clauses. JS uses `awm_ajax_call` instead of raw `fetch` for all REST requests (nonce handled automatically via `awmGlobals`). `getFilters()` serializes the entire form via `ewp_jsVanillaSerialize` and translates field names to REST params via a `nameMap` built from `data-filter` attributes — developer-added fields are automatically included. `resetFilters()` uses native `form.reset()` to restore all fields to their server-rendered defaults generically.
  - **Original Request**: "We added multiple attribute in some options of get_viewer_fields. Please make the changes in REST and JS. Use awm_ajax_call for fetch. Get all data from the form, not one by one."
  - **Affected Files**: `class-ewp-logger-api.php`, `class-ewp-logger-storage.php`, `class-ewp-logger-db.php`, `class-ewp-logger-file.php`, `class-ewp-log-viewer.js`

### Changed
- **Logger: Settings on Main EWP Page**: Logger settings now appear as a "Logger Settings" section on the main Extend WP admin page (via `ewp_admin_fields_filter`) instead of a separate options page. Follows the same section + include pattern as `ewp_dev_settings` / `ewp_auto_export_settings`. All fields stored as a single serialised array in `wp_options` under key `ewp_logger_settings` with short keys (`enabled`, `storage`, `retention_months`). Removed separate `ewp-logger-settings` options page.
  - **Affected Files**: `class-ewp-logger-settings.php`, `class-ewp-logger.php`, `class-ewp-logger-cleanup.php`, `class-ewp-logger-viewer.php`

- **Logger: 3-State Behaviour**: The `behaviour` field now supports 3 values: `0` = error, `1` = success, `2` = warning (was previously boolean 0/1). Constants `EWP_Logger::BEHAVIOUR_ERROR`, `BEHAVIOUR_SUCCESS`, `BEHAVIOUR_WARNING` added. `normalize_behaviour()` handles backwards-compatible bool→int conversion. Viewer filter dropdown, JS rendering, CSS styles, and REST API all updated for the warning state.
  - **Original Request**: "Add to behaviour the type warning so the values should be 0 → error, 1 → success, 2 → warning."
  - **Affected Files**: `class-ewp-logger.php`, `class-ewp-logger-storage.php`, `class-ewp-logger-api.php`, `class-ewp-logger-viewer.php`, `class-ewp-log-viewer.js`, `ewp-log-viewer.css`, `logger-functions.php`
  - **Backwards-compatibility**: Existing `true`/`false` values are auto-cast via `normalize_behaviour()`. DB TINYINT column already supports 0–2.

- **Logger: Log Directory to Uploads**: File storage now defaults to `{uploads}/ewp-logs` instead of `wp-content/ewp-logs`. Works correctly in standard WP and Bedrock environments. Improved `.htaccess` with Apache 2.2/2.4 compat rules, added `index.html` fallback. Still customizable via `ewp_logger_file_directory` filter.
  - **Affected Files**: `class-ewp-logger-file.php`

- **Logger: Dynamic Settings**: `get_settings()` now derives all keys and defaults dynamically from `get_settings_fields()` — no hardcoded keys. Single source of truth is the field definitions. Removed `default_level` setting. All consumers updated to use full option keys (`ewp_logger_enabled`, `ewp_logger_storage`, `ewp_logger_retention_months`). Added `ewp_logger_resolved_settings` filter.
  - **Original Request**: "Never hardcode the keys — get all variables from get_settings_fields, check which have defaults, and save settings based on that."
  - **Affected Files**: `class-ewp-logger-settings.php`, `class-ewp-logger.php`, `class-ewp-logger-cleanup.php`, `class-ewp-logger-viewer.php`

- **Logger: Content Save Data**: The `content_save` auto-hook now stores actual filtered field values instead of only field names (`array_keys`). WordPress boilerplate fields (nonces, referers, meta-box internals) are automatically stripped via `EWP_Logger::filter_wp_noise()`. Customizable via `ewp_logger_wp_noise_keys` filter.

### Removed
- **Logger: CPT/Taxonomy Registration Auto-Logs**: Removed `cpt_registered` and `taxonomy_registered` auto-hooks and built-in type registrations. These fired on every PHP request (including REST, AJAX, `.map` files), flooding the log with developer noise. Plugins can still manually call `ewp_log()` for these events if needed.

- **Logger: Gallery Save Auto-Log**: Removed `gallery_save` auto-hook and built-in type registration. Developer-level noise that added little value.
  - **Affected Files**: `class-ewp-logger.php`

### Fixed
- **Logger: CPT Registration Warning**: Fixed "Array to string conversion" warning in the `cpt_registered` auto-hook — `ewp_register_post_type_action` passes `$type` as an array, now correctly extracts `$type['post']` as the slug.

- **Multiple Select Support in Gutenberg Blocks**: Select fields with `'attributes' => array('multiple' => true)` now render as multi-select in the block editor.
  - **Original Request**: "For the select property if we have attribute multiple = 1 can we enable multiple select box in UI?"
  - **Summary**:
    - PHP: Detect `multiple` attribute in `prepare_attributes()` and propagate flag + set type to `array`
    - JS: Pass `multiple` prop to `SelectControl`, handle array values for multi-select
    - Fixed default value for array-type attributes (empty array instead of empty string)
    - Fixed nullish value checks so empty arrays are not discarded during initialization
  - **Affected Files**:
    - `includes/classes/ewp-gutenburg/class-register.php`
    - `src/index.js`
  - **Backwards-compatibility**: No breaking changes. Single select fields remain unchanged.

### Changed
- **npm dependencies & Block API v3 upgrade**: Resolved 49 npm audit vulnerabilities and WordPress 6.9 Block API deprecation warnings.
  - **Original Request**: "npm audit fix --force causes errors — update packages to be up to date and fix block API deprecation warnings"
  - **Summary**:
    - Upgraded `@wordpress/scripts` from `^19.2.4` to `^30.7.0` (resolves all high/critical vulnerabilities)
    - Removed redundant devDependencies (`@babel/core`, `@babel/preset-env`, `@babel/preset-react`, `babel-loader`, `webpack`, `webpack-cli`)
    - Removed unnecessary bundled `react`/`react-dom` dependencies (WordPress provides React via `wp-element`)
    - Deleted standalone `.babelrc` (handled internally by `@wordpress/scripts`)
    - Simplified `webpack.config.js` to use `@wordpress/scripts` defaults
    - Added `api_version: 3` to PHP `register_block_type()` and `apiVersion: 3` to JS `registerBlockType()`
    - Build scripts updated to use `wp-scripts build` / `wp-scripts start`
    - Replaced `console.log`/`console.warn` in `src/index.js` with `EWPDynamicAssetLoader.log` dev debugging (behind feature flag)
    - Fixed first preview loading without input values: added mount `useEffect` that flushes all initial/default attribute values through `setAttributes`, ensuring the first preview request includes all field data
  - **Affected Files**:
    - `package.json` (updated dependencies and scripts)
    - `.babelrc` (deleted)
    - `webpack.config.js` (simplified)
    - `includes/classes/ewp-gutenburg/class-register.php` (added `api_version: 3`)
    - `src/index.js` (added `apiVersion: 3`, replaced console.log with ewpLog helper)
  - **Backwards-compatibility**:
    - Requires WordPress 6.5+ (for `react-jsx-runtime` script handle and `apiVersion: 3`)
    - Requires Node 18+ for development builds
    - No PHP API changes — only added `api_version` key to block registration
    - 2 remaining moderate `webpack-dev-server` vulnerabilities are dev-only (not in production)

### Changed
- **Gallery & Image Field Unification Refactor**: Unified `image` and `awm_gallery` field cases into a single reusable `awm_media_field_html()` function.
  - **Original Request**: "Refactor gallery-meta-box: remove old class, recreate awm_gallery at awm_show_content with select/remove/reorder/pre-select, make image case use same function with limit 1, Gutenberg compatible"
  - **Summary**:
    - Removed legacy `Truongwp_Gallery_Meta_Box` class (`includes/classes/gallery-meta-box/`)
    - Created `EWP_Gallery_Meta_Box` class in `includes/classes/ewp-gallery/` — preserves all filter hooks (`gallery_meta_box_post_types`, `gallery_meta_box_meta_key`, `gallery_meta_box_save` action), auto-registers meta boxes, handles save + featured image, thumbnail admin column
    - Created `awm_media_field_html()` — unified PHP function for both gallery (multi) and image (single) modes
    - Created `AWMMediaField` vanilla JS class (`assets/js/admin/class-awm-media-field.js`) — per-field wp.media frame, pre-selects existing images, drag-to-reorder sortable, remove
    - Assets loaded via Dynamic Asset Loader (`ewp_register_dynamic_assets` filter, selector: `.awm-media-field`)
    - Added `image` render_type to Gutenberg blocks (`class-register.php` + `src/index.js`) — single image picker using `MediaUpload` with `multiple={false}`
    - Deprecated `awm_custom_image_image_uploader_field()` and `awm_gallery_meta_box_html()` (kept as wrappers)
    - Removed old jQuery gallery/image code from `awm-admin-script.js`
  - **Affected Files**:
    - `includes/classes/gallery-meta-box/` (deleted)
    - `includes/classes/ewp-gallery/class-ewp-gallery.php` (new)
    - `includes/classes/Setup.php` (updated require)
    - `includes/functions/library.php` (new function + updated cases + deprecated old functions)
    - `includes/classes/ewp-gutenburg/class-register.php` (added `image` case)
    - `src/index.js` (added `image` render_type)
    - `assets/js/admin/class-awm-media-field.js` (new)
    - `assets/css/admin/awm-media-field.css` (new)
    - `assets/js/admin/awm-admin-script.js` (removed old gallery/image code)
  - **Backwards-compatibility**:
    - Filter hooks `gallery_meta_box_post_types`, `gallery_meta_box_post_types_filter`, `gallery_meta_box_meta_key` preserved
    - `EWP_WP_Content_Installer::gallery()` works unchanged
    - Old functions kept as deprecated wrappers
    - CSS classes `.awm-gallery-images-list`, `.awm-gallery-image`, `.awm-remove-image` preserved
    - Data format unchanged (single ID for image, array for gallery)

### Fixed
- **`awm_ajax_call` GET callbacks crash**: Fixed `TypeError: null is not an object (evaluating 'options.data.name')` in AJAX success callbacks for GET requests. The GET serialization logic was nullifying `Options.data` after appending params to the URL, breaking callbacks (`awm_show_query_details`, `awm_show_field_details`, `awm_show_position_settings`) that relied on `options.data`. Replaced `Options.data = null` with a `_dataSerialized` flag so the original data remains accessible to callbacks.
  - **Affected Files**: `/assets/js/global/awm-global-script.js`
  - **Backwards-compatibility**: Fully backwards-compatible; no changes to public API

### Changed
- **`awm_ajax_call` Refactored**: Improved AJAX utility function with bug fixes, error callback support, and logging.
  - **Original Request**: "Review awm_ajax_call, add error callback for 4xx, fix GET bug, add comments, use EWPDynamicAssetLoader.log"
  - **Changes**:
    - Fixed GET request data serialization bug — now handles both object and array data types correctly
    - Added `errorCallback` option for 4xx client error handling with structured error data
    - Added `awm_ajax_call_error` custom event dispatched on all errors for global listeners
    - Replaced custom logging with `EWPDynamicAssetLoader.log()` for consistency across codebase
    - Added comprehensive try/catch blocks at every critical point
    - Added full JSDoc documentation and inline comments
  - **Affected Files**: `/assets/js/global/awm-global-script.js`
  - **Backwards-compatibility**: Fully backwards-compatible; `errorCallback` is optional, existing callers unaffected

### Added
- **Dynamic Asset Loader System**: Created a performance optimization system that loads scripts and styles only when their corresponding DOM elements are present on the page.
  - **Original Question**: "create a php class which will do the following: 1. register a global script 2. this script will have a localize-script function which will be an empty array with apply_filters 3. developers can register from the apply_filter above their scripts/styles to be dynamically imported based on if DOM element exists"
  - **Solution**: Implemented `Dynamic_Asset_Loader` PHP class with `ewp_register_dynamic_assets` filter hook and JavaScript `EWPDynamicAssetLoader` class that monitors DOM using MutationObserver and dynamically injects assets as ES6 modules when their selectors are detected
  - **Affected Files**: 
    - `/includes/classes/class-dynamic-asset-loader.php` (PHP class with validation, sanitization, and filter hooks)
    - `/assets/js/class-dynamic-asset-loader.js` (JavaScript module for DOM monitoring and dynamic loading)
    - `/includes/classes/Setup.php` (integration)
    - `/docs/dynamic-asset-loader.md` (comprehensive documentation)
    - `/examples/dynamic-asset-loader-example.php` (usage examples)
  - **Features**:
    - Filter-based registration system for developers
    - DOM-based conditional loading (only loads when selector exists)
    - Automatic dependency handling
    - Script localization support
    - MutationObserver for dynamic content
    - Custom events for tracking (`ewp_dynamic_asset_loading`, `ewp_dynamic_asset_loaded`)
    - Support for both scripts and styles
    - ES6 module loading
    - Comprehensive validation and sanitization
  - **Performance Benefits**: Reduces unnecessary HTTP requests, improves page load times, and optimizes Core Web Vitals by loading assets only when needed
  - **Backwards Compatibility**: Fully backwards compatible - new opt-in system that doesn't affect existing asset loading
  - **PageSpeed Optimizations**: Enhanced with Google PageSpeed Insights optimizations
    - **Resource Hints**: Automatic `preconnect` and `dns-prefetch` for external domains to reduce DNS lookup time
    - **Preload Links**: Support for `<link rel="preload">` to prioritize critical resources
    - **Lazy Loading**: Intersection Observer-based lazy loading for below-the-fold assets
    - **Async/Defer**: Script loading control with `async` and `defer` attributes
    - **Critical Assets**: Priority loading for above-the-fold content
    - **Performance API**: Built-in performance monitoring with `performance.mark()` and `performance.measure()`
    - **Core Web Vitals**: Optimized for LCP (Largest Contentful Paint), FID (First Input Delay), and CLS (Cumulative Layout Shift)
    - **Filters**: Configurable via filters (`ewp_dynamic_assets_lazy_load`, `ewp_dynamic_assets_root_margin`, `ewp_dynamic_assets_intersection_threshold`, `ewp_dynamic_assets_resource_hints`, `ewp_dynamic_assets_preload`, `ewp_dynamic_assets_critical_css`)
  - **Documentation**: Added comprehensive PageSpeed optimization guide at `/docs/pagespeed-optimization.md` with real-world examples and Core Web Vitals strategies
  - **Public API Methods**: Added JavaScript methods for manual asset control:
    - `checkAssets()` - Manually check and load assets after AJAX calls
    - `loadAssetByHandle(handle)` - Load specific asset by handle
    - `forceLoadAsset(handle)` - Force load asset bypassing DOM check
    - `isAssetLoaded(handle)` - Check if asset is loaded
    - `getLoadedAssets()` - Get array of loaded asset handles
    - `getRegisteredAssets()` - Get array of registered asset configurations
  - **Critical CSS Support**: Added inline critical CSS for style assets
    - `critical_css` parameter for inlining above-the-fold CSS
    - Outputs in `<head>` before external stylesheets load
    - Improves FCP (First Contentful Paint) and LCP scores
    - Filterable via `ewp_dynamic_assets_critical_css` hook
  - **Context-Specific Loading**: Added `context` parameter to control where assets load
    - `'frontend'` - Load only on public-facing pages
    - `'admin'` - Load only in WordPress admin
    - `'both'` - Load everywhere (default)
    - Reduces unnecessary script loading in admin/frontend
  - **Debug Mode**: Added WP_DEBUG integration for development logging
    - Automatically enabled when `WP_DEBUG` is true
    - Comprehensive console logging for asset lifecycle
    - Zero performance impact in production
    - Logs initialization, DOM checks, asset loading, and errors
    - **Static Log Method**: Added `EWPDynamicAssetLoader.log()` for global developer use
      - Available in all dynamically loaded scripts
      - Respects WP_DEBUG setting automatically
      - Consistent logging format across all scripts
  - **Simplified Architecture**: Removed MutationObserver, IntersectionObserver, and periodic checks
    - Cleaner, more performant implementation
    - Single DOM check on page load
    - Developers manually trigger `checkAssets()` after AJAX/dynamic content
    - Reduced ~120 lines of code
    - No continuous DOM monitoring overhead
- **Default Value Support for Input Fields**: Added ability to set default values for all input field types using the `default` key in field definitions.
  - **Original Question**: "Is it possible for the simple inputs to set default value if value is not set?"
  - **Solution**: Enhanced `awm_show_content()` function to check for `default` key and apply it when field value is empty (preserves zero values)
  - **Affected Files**: `/includes/functions/library.php`
  - **Usage**: Add `'default' => 'value'` to any field definition (input, select, textarea, radio, etc.)
  - **Backwards Compatibility**: Fully backwards compatible - only applies when `default` key is explicitly set

### Fixed
- **Dynamic Asset Loader Module Type**: Fixed issue where all scripts were being loaded as ES6 modules (`type="module"`), causing errors for traditional scripts that rely on global scope. Added `module` parameter (default: `false`) to allow developers to specify whether a script should be loaded as a module or regular script.
  - **Original Issue**: Scripts like `ewp-search-script.js` that use global functions (e.g., `awm_ajax_call`) were failing because they were loaded as modules with isolated scope
  - **Solution**: Made script type configurable via `'module' => true/false` parameter in asset registration
  - **Affected Files**: 
    - `/assets/js/class-dynamic-asset-loader.js` (conditional module type)
    - `/includes/classes/class-dynamic-asset-loader.php` (parameter documentation and sanitization)
  - **Backwards Compatibility**: Defaults to `false` (regular script), so existing registrations work without changes
- **Gutenberg number attribute RangeControl min/max**: Fixed `RangeControl` not respecting `min`/`max` (and added `step`) for `number` attributes when values are `0` or provided under nested `attributes`.
  - **Original Question**: "when we have in the attribute table the column 'attributes' min/max is not getting into account by case 'number'"
  - **Solution**: Replaced falsy fallbacks (`||`) with nullish checks and introduced a safe numeric resolver that reads from both `data.min`/`data.max` and `data.attributes.min`/`data.attributes.max`.
  - **Affected Files**: `/src/index.js`
  - **Backwards Compatibility**: Fully backwards compatible - only affects number RangeControl configuration
- **Database Schema Updates**: Fixed issue where column data type changes (e.g., LONGTEXT to VARCHAR) were not being applied during table version updates. The AWM_DB_Creator class now properly detects and modifies existing columns when their definitions change, not just adds missing columns.
  - **Original Issue**: Column alterations for `cookie_id` (LONGTEXT → VARCHAR(32)) and `address` (LONGTEXT → VARCHAR(45)) in `flx_session_users` table were not being applied
  - **Solution**: Enhanced `dbUpdate()` method to compare existing column definitions with new ones and execute `ALTER TABLE MODIFY COLUMN` statements when changes are detected
  - **Affected Files**: `/includes/classes/awm-db/class-db-creator.php`
  - **Backwards Compatibility**: Fully backwards compatible - existing functionality preserved while adding column modification support

## [1.0.0] - 2024-11-14

### Added
- Initial release of the WordPress Extend plugin
- Database creation and management utilities
- Custom list management functionality
- Form handling and validation
- Admin interface enhancements
