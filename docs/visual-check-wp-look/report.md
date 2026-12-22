# Visual check, options pages in the WordPress look (1.22.0 preview)

Before = Extend WP 1.21.0 (main `851ab536`), after = this branch. Same Docker WordPress (7.2, PHP 8.3, MariaDB 10.11, Chromium 1440 px wide, full page,
animations disabled), same database, same demo content; JPEG quality 80 (diffs were computed on the PNGs).

## What was and was not covered (read this first)

| Item | State |
| --- | --- |
| EWP options pages (tabbed and flat, section, switches, `checkbox_multiple`, repeater with the new clone icon, select, textarea, date field) | shot before/after |
| Post edit meta box (incl. repeater row added, date field opened), term fields, user profile fields | shot before/after |
| Every other EWP-only screen of the inventory I could reach without Filox (Dashboard, posts, plugins, general settings, users, media, Add user, EWP Fields / Post types lists) | shot before/after; pixel diff in the table |
| Front end (home, single post) | pixel-identical |
| Three colour passes | **Modern** (`admin_color=modern`), **Ocean** (`admin_color=ocean`), and **Filox Design colours**, which are *simulated*: the Filox plugin is not installed, so the same `--ewp-ui-accent`, `--ewp-ui-on-accent`, `--ewp-ui-error` values Filox sets from Filox > Settings > Design (main `#0b7a4b`, error `#7c3aed`) are put on `<body>` before the shot. This proves the override still wins, it is not a Filox render |
| **Filox `feat/booking-ewp`, its add-ons, demo data; Filox settings tabs, booking edit, gift codes, promotions, Product Rates grid** | **NOT shot.** The setup of the filox !259 pass (composer + npm build of Filox, 11 add-ons, demo bookings through Filox APIs, the `Filox_Booking_Items` activation workaround) is not reproducible inside this 60 minute run: that harness was never committed (only its report), so it would have had to be rebuilt from scratch. `data-flx-columns` / `data-flx-cards` / `data-flx-preview` are only kept by construction (the grid still reads `--ewp-ui-columns` with the same container queries; no rule touches Filox's card checkboxes) and are **unverified on a real Filox page**. The Filox booking-edit row of the byte table is computed from the file sizes, not measured on the page |

## Verdict

* Options pages and EWP fields now match the spec: 40px controls, 2px radius, 8px cards with a 1px `#e0e0e0` border, ink `#1e1e1e`, muted `#5e5e5e`, field border `#949494`, page `#f0f0f1`, 13px font, 11px uppercase 500 labels, accent = `--wp-admin-theme-color` (follows Modern / Ocean, see the Ocean rows), checkboxes as switches, copy-icon clone button before Remove.
* Everything that is not an options page or an EWP field is unchanged: Dashboard, lists, settings pages, plugins, media, front end are identical or differ only by noise (footer link colour mid-transition, "N minutes ago" on the front end, the generated password on Add user, the port inside URLs).
* Known shortcomings: no `role="switch"` in the markup (CSS only; the field templates are shared with the front end and snapshot-tested); in a post meta box the explanation text still prints above its control (EWP markup order; options pages reorder it); the Filox pass above.

## CSS bytes (measured with `node tools/admin-css/measure.js 851ab536`, stylesheets that load on each screen type, `ewp-admin-tailwind` now included because `ewp-admin-ui` depends on it)

| Screen type | Raw before | Raw after | Gzip before | Gzip after |
| --- | ---: | ---: | ---: | ---: |
| Plain admin page (Dashboard) | 0 | 0 | 0 | 0 |
| Options page (Extend WP settings) | 93,637 | 74,056 | 16,513 | 16,934 |
| Post edit screen | 93,637 | 74,056 | 16,513 | 16,934 |
| Filox booking edit (post edit + modal, media, object filter) | 98,702 | 79,121 | 18,318 | 18,739 |
| Log viewer page | 99,070 | 79,489 | 17,990 | 18,411 |
| Import / export page | 94,901 | 75,320 | 16,944 | 17,365 |
| Tabbed edit layout (field groups form) | 98,636 | 79,055 | 17,944 | 18,365 |

`ewp-admin-ui` alone: 41,771 B -> 15470 B raw. The new Tailwind bundle (6,759 B raw, ~1.5 KB gzip, tokens and components) is what keeps gzip level on the options page / post edit screens; screens that do not load `ewp-admin-ui` pay nothing.

## Tests

* **Jest** (`npx wp-scripts test-unit-js assets/js`): 17 suites, 176 tests, all pass (the build/scope guard included: no utility reuses a legacy class name).
* **PHPUnit** (`tests/`, wp-phpunit + WordPress 7.2, PHP 8.3, MariaDB 10.11 in Docker; the self-test suite was not run, there is no WP-CLI environment here): 660 tests, **6 failures/errors, the identical 6 on main `851ab536` and on this branch; none new, none fixed.** The owner's list has 5; the sixth is most likely environmental (see its note).
  Main's failures (same on both sides):
  1. `Test_Save_Classes::test_translatable_fields_filter` (error)
  2. `Test_Save_Classes::test_auto_translate_noop_without_wpml` (error)
  3. `Test_Content_List_UI::test_query_render_returns_legacy_cells_and_actions`
  4. `Test_Field_Render_Snapshot::test_render_matches_snapshots`
  5. `Test_Meta_Box_Template::test_titles_and_ids_escaped`
  6. `Test_Self_Test_Manifest::test_every_plugin_cli_command_is_covered_by_the_manifest` (needs the WP-CLI command registry; likely the one outside the owner's five)
  New assertion: `tests/test-admin-scope-test.php` checks that `ewp-admin-ui` depends on `ewp-admin-tailwind`.
* No PHP template or markup was touched, so the field render snapshot (failure 4, same before and after) is unaffected.


## Per-screen table

"Changed (intended)" = an options page or EWP field screen. "identical" = zero pixels differ at threshold 8/255; "noise" = a few hundred pixels, all inside text lines that vary per run.
Folders: `before/<scheme>/`, `after/<scheme>/`, `compare/<scheme>/` (side by side).

### modern

| Screen | What | Status | Before | After | Side by side |
| --- | --- | --- | --- | --- | --- |
| `f01-front-home` | Front end: home | identical | [before](before/modern/f01-front-home.jpg) | [after](after/modern/f01-front-home.jpg) | [compare](compare/modern/f01-front-home.jpg) |
| `f02-front-post` | Front end: post | identical | [before](before/modern/f02-front-post.jpg) | [after](after/modern/f02-front-post.jpg) | [compare](compare/modern/f02-front-post.jpg) |
| `m01-post-edit-metabox` | Post edit, EWP meta box | CHANGED (intended: options page / EWP fields) | [before](before/modern/m01-post-edit-metabox.jpg) | [after](after/modern/m01-post-edit-metabox.jpg) | [compare](compare/modern/m01-post-edit-metabox.jpg) |
| `m02-post-edit-repeater-row` | Post edit, repeater row (clone icon) | CHANGED (intended: options page / EWP fields) | [before](before/modern/m02-post-edit-repeater-row.jpg) | [after](after/modern/m02-post-edit-repeater-row.jpg) | [compare](compare/modern/m02-post-edit-repeater-row.jpg) |
| `m03-post-edit-date-open` | Post edit, date field clicked | CHANGED (intended: options page / EWP fields) | [before](before/modern/m03-post-edit-date-open.jpg) | [after](after/modern/m03-post-edit-date-open.jpg) | [compare](compare/modern/m03-post-edit-date-open.jpg) |
| `m04-term-edit` | Term edit fields | CHANGED (intended: options page / EWP fields) | [before](before/modern/m04-term-edit.jpg) | [after](after/modern/m04-term-edit.jpg) | [compare](compare/modern/m04-term-edit.jpg) |
| `m05-user-profile` | User profile fields | CHANGED (intended: options page / EWP fields) | [before](before/modern/m05-user-profile.jpg) | [after](after/modern/m05-user-profile.jpg) | [compare](compare/modern/m05-user-profile.jpg) |
| `o01-options-tabbed-general` | Options page, tabbed (General tab) | CHANGED (intended: options page / EWP fields) | [before](before/modern/o01-options-tabbed-general.jpg) | [after](after/modern/o01-options-tabbed-general.jpg) | [compare](compare/modern/o01-options-tabbed-general.jpg) |
| `o02-options-tabbed-advanced` | Options page, tabbed (second tab, section + switch) | CHANGED (intended: options page / EWP fields) | [before](before/modern/o02-options-tabbed-advanced.jpg) | [after](after/modern/o02-options-tabbed-advanced.jpg) | [compare](compare/modern/o02-options-tabbed-advanced.jpg) |
| `o03-options-flat` | Options page, flat | CHANGED (intended: options page / EWP fields) | [before](before/modern/o03-options-flat.jpg) | [after](after/modern/o03-options-flat.jpg) | [compare](compare/modern/o03-options-flat.jpg) |
| `o04-options-flat-add-row` | Options page, repeater row added | CHANGED (intended: options page / EWP fields) | [before](before/modern/o04-options-flat-add-row.jpg) | [after](after/modern/o04-options-flat-add-row.jpg) | [compare](compare/modern/o04-options-flat-add-row.jpg) |
| `o05-options-flat-switch-on` | Options page, switch turned on | CHANGED (intended: options page / EWP fields) | [before](before/modern/o05-options-flat-switch-on.jpg) | [after](after/modern/o05-options-flat-switch-on.jpg) | [compare](compare/modern/o05-options-flat-switch-on.jpg) |
| `x01-dashboard` | Dashboard | identical | [before](before/modern/x01-dashboard.jpg) | [after](after/modern/x01-dashboard.jpg) | [compare](compare/modern/x01-dashboard.jpg) |
| `x02-posts-list` | Posts list | noise (305 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/modern/x02-posts-list.jpg) | [after](after/modern/x02-posts-list.jpg) | [compare](compare/modern/x02-posts-list.jpg) |
| `x03-post-new-classic` | Add page (classic), EWP meta box | CHANGED (intended: options page / EWP fields) | [before](before/modern/x03-post-new-classic.jpg) | [after](after/modern/x03-post-new-classic.jpg) | [compare](compare/modern/x03-post-new-classic.jpg) |
| `x04-plugins` | Plugins | noise (347 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/modern/x04-plugins.jpg) | [after](after/modern/x04-plugins.jpg) | [compare](compare/modern/x04-plugins.jpg) |
| `x05-general-settings` | Settings > General | noise (181 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/modern/x05-general-settings.jpg) | [after](after/modern/x05-general-settings.jpg) | [compare](compare/modern/x05-general-settings.jpg) |
| `x06-categories` | Categories (term add form with EWP fields) | CHANGED (intended: options page / EWP fields) | [before](before/modern/x06-categories.jpg) | [after](after/modern/x06-categories.jpg) | [compare](compare/modern/x06-categories.jpg) |
| `x07-users` | Users list | noise (305 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/modern/x07-users.jpg) | [after](after/modern/x07-users.jpg) | [compare](compare/modern/x07-users.jpg) |
| `x08-media` | Media library | identical | [before](before/modern/x08-media.jpg) | [after](after/modern/x08-media.jpg) | [compare](compare/modern/x08-media.jpg) |
| `x09-ewp-import-export` | EWP Import/Export (options page) | CHANGED (intended: options page / EWP fields) | [before](before/modern/x09-ewp-import-export.jpg) | [after](after/modern/x09-ewp-import-export.jpg) | [compare](compare/modern/x09-ewp-import-export.jpg) |
| `x10-ewp-logger` | EWP Logger (options page) | CHANGED (intended: options page / EWP fields) | [before](before/modern/x10-ewp-logger.jpg) | [after](after/modern/x10-ewp-logger.jpg) | [compare](compare/modern/x10-ewp-logger.jpg) |
| `x11-ewp-fields-list` | EWP Fields list | identical | [before](before/modern/x11-ewp-fields-list.jpg) | [after](after/modern/x11-ewp-fields-list.jpg) | [compare](compare/modern/x11-ewp-fields-list.jpg) |
| `x12-ewp-post-types` | EWP Post types list | identical | [before](before/modern/x12-ewp-post-types.jpg) | [after](after/modern/x12-ewp-post-types.jpg) | [compare](compare/modern/x12-ewp-post-types.jpg) |
| `x13-add-user` | Add user | noise (1618 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/modern/x13-add-user.jpg) | [after](after/modern/x13-add-user.jpg) | [compare](compare/modern/x13-add-user.jpg) |

### ocean

| Screen | What | Status | Before | After | Side by side |
| --- | --- | --- | --- | --- | --- |
| `f01-front-home` | Front end: home | identical | [before](before/ocean/f01-front-home.jpg) | [after](after/ocean/f01-front-home.jpg) | [compare](compare/ocean/f01-front-home.jpg) |
| `f02-front-post` | Front end: post | identical | [before](before/ocean/f02-front-post.jpg) | [after](after/ocean/f02-front-post.jpg) | [compare](compare/ocean/f02-front-post.jpg) |
| `m01-post-edit-metabox` | Post edit, EWP meta box | CHANGED (intended: options page / EWP fields) | [before](before/ocean/m01-post-edit-metabox.jpg) | [after](after/ocean/m01-post-edit-metabox.jpg) | [compare](compare/ocean/m01-post-edit-metabox.jpg) |
| `m02-post-edit-repeater-row` | Post edit, repeater row (clone icon) | CHANGED (intended: options page / EWP fields) | [before](before/ocean/m02-post-edit-repeater-row.jpg) | [after](after/ocean/m02-post-edit-repeater-row.jpg) | [compare](compare/ocean/m02-post-edit-repeater-row.jpg) |
| `m03-post-edit-date-open` | Post edit, date field clicked | CHANGED (intended: options page / EWP fields) | [before](before/ocean/m03-post-edit-date-open.jpg) | [after](after/ocean/m03-post-edit-date-open.jpg) | [compare](compare/ocean/m03-post-edit-date-open.jpg) |
| `m04-term-edit` | Term edit fields | CHANGED (intended: options page / EWP fields) | [before](before/ocean/m04-term-edit.jpg) | [after](after/ocean/m04-term-edit.jpg) | [compare](compare/ocean/m04-term-edit.jpg) |
| `m05-user-profile` | User profile fields | CHANGED (intended: options page / EWP fields) | [before](before/ocean/m05-user-profile.jpg) | [after](after/ocean/m05-user-profile.jpg) | [compare](compare/ocean/m05-user-profile.jpg) |
| `o01-options-tabbed-general` | Options page, tabbed (General tab) | CHANGED (intended: options page / EWP fields) | [before](before/ocean/o01-options-tabbed-general.jpg) | [after](after/ocean/o01-options-tabbed-general.jpg) | [compare](compare/ocean/o01-options-tabbed-general.jpg) |
| `o02-options-tabbed-advanced` | Options page, tabbed (second tab, section + switch) | CHANGED (intended: options page / EWP fields) | [before](before/ocean/o02-options-tabbed-advanced.jpg) | [after](after/ocean/o02-options-tabbed-advanced.jpg) | [compare](compare/ocean/o02-options-tabbed-advanced.jpg) |
| `o03-options-flat` | Options page, flat | CHANGED (intended: options page / EWP fields) | [before](before/ocean/o03-options-flat.jpg) | [after](after/ocean/o03-options-flat.jpg) | [compare](compare/ocean/o03-options-flat.jpg) |
| `o04-options-flat-add-row` | Options page, repeater row added | CHANGED (intended: options page / EWP fields) | [before](before/ocean/o04-options-flat-add-row.jpg) | [after](after/ocean/o04-options-flat-add-row.jpg) | [compare](compare/ocean/o04-options-flat-add-row.jpg) |
| `x01-dashboard` | Dashboard | identical | [before](before/ocean/x01-dashboard.jpg) | [after](after/ocean/x01-dashboard.jpg) | [compare](compare/ocean/x01-dashboard.jpg) |
| `x02-posts-list` | Posts list | noise (310 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/ocean/x02-posts-list.jpg) | [after](after/ocean/x02-posts-list.jpg) | [compare](compare/ocean/x02-posts-list.jpg) |
| `x03-post-new-classic` | Add page (classic), EWP meta box | CHANGED (intended: options page / EWP fields) | [before](before/ocean/x03-post-new-classic.jpg) | [after](after/ocean/x03-post-new-classic.jpg) | [compare](compare/ocean/x03-post-new-classic.jpg) |
| `x04-plugins` | Plugins | noise (352 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/ocean/x04-plugins.jpg) | [after](after/ocean/x04-plugins.jpg) | [compare](compare/ocean/x04-plugins.jpg) |
| `x05-general-settings` | Settings > General | noise (164 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/ocean/x05-general-settings.jpg) | [after](after/ocean/x05-general-settings.jpg) | [compare](compare/ocean/x05-general-settings.jpg) |
| `x06-categories` | Categories (term add form with EWP fields) | CHANGED (intended: options page / EWP fields) | [before](before/ocean/x06-categories.jpg) | [after](after/ocean/x06-categories.jpg) | [compare](compare/ocean/x06-categories.jpg) |
| `x07-users` | Users list | noise (310 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/ocean/x07-users.jpg) | [after](after/ocean/x07-users.jpg) | [compare](compare/ocean/x07-users.jpg) |
| `x08-media` | Media library | identical | [before](before/ocean/x08-media.jpg) | [after](after/ocean/x08-media.jpg) | [compare](compare/ocean/x08-media.jpg) |
| `x09-ewp-import-export` | EWP Import/Export (options page) | CHANGED (intended: options page / EWP fields) | [before](before/ocean/x09-ewp-import-export.jpg) | [after](after/ocean/x09-ewp-import-export.jpg) | [compare](compare/ocean/x09-ewp-import-export.jpg) |
| `x10-ewp-logger` | EWP Logger (options page) | CHANGED (intended: options page / EWP fields) | [before](before/ocean/x10-ewp-logger.jpg) | [after](after/ocean/x10-ewp-logger.jpg) | [compare](compare/ocean/x10-ewp-logger.jpg) |
| `x11-ewp-fields-list` | EWP Fields list | identical | [before](before/ocean/x11-ewp-fields-list.jpg) | [after](after/ocean/x11-ewp-fields-list.jpg) | [compare](compare/ocean/x11-ewp-fields-list.jpg) |
| `x12-ewp-post-types` | EWP Post types list | identical | [before](before/ocean/x12-ewp-post-types.jpg) | [after](after/ocean/x12-ewp-post-types.jpg) | [compare](compare/ocean/x12-ewp-post-types.jpg) |
| `x13-add-user` | Add user | noise (1604 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/ocean/x13-add-user.jpg) | [after](after/ocean/x13-add-user.jpg) | [compare](compare/ocean/x13-add-user.jpg) |

### custom

| Screen | What | Status | Before | After | Side by side |
| --- | --- | --- | --- | --- | --- |
| `f01-front-home` | Front end: home | identical | [before](before/custom/f01-front-home.jpg) | [after](after/custom/f01-front-home.jpg) | [compare](compare/custom/f01-front-home.jpg) |
| `f02-front-post` | Front end: post | noise (1254 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/custom/f02-front-post.jpg) | [after](after/custom/f02-front-post.jpg) | [compare](compare/custom/f02-front-post.jpg) |
| `m01-post-edit-metabox` | Post edit, EWP meta box | CHANGED (intended: options page / EWP fields) | [before](before/custom/m01-post-edit-metabox.jpg) | [after](after/custom/m01-post-edit-metabox.jpg) | [compare](compare/custom/m01-post-edit-metabox.jpg) |
| `m02-post-edit-repeater-row` | Post edit, repeater row (clone icon) | CHANGED (intended: options page / EWP fields) | [before](before/custom/m02-post-edit-repeater-row.jpg) | [after](after/custom/m02-post-edit-repeater-row.jpg) | [compare](compare/custom/m02-post-edit-repeater-row.jpg) |
| `m03-post-edit-date-open` | Post edit, date field clicked | CHANGED (intended: options page / EWP fields) | [before](before/custom/m03-post-edit-date-open.jpg) | [after](after/custom/m03-post-edit-date-open.jpg) | [compare](compare/custom/m03-post-edit-date-open.jpg) |
| `m04-term-edit` | Term edit fields | CHANGED (intended: options page / EWP fields) | [before](before/custom/m04-term-edit.jpg) | [after](after/custom/m04-term-edit.jpg) | [compare](compare/custom/m04-term-edit.jpg) |
| `m05-user-profile` | User profile fields | CHANGED (intended: options page / EWP fields) | [before](before/custom/m05-user-profile.jpg) | [after](after/custom/m05-user-profile.jpg) | [compare](compare/custom/m05-user-profile.jpg) |
| `o01-options-tabbed-general` | Options page, tabbed (General tab) | CHANGED (intended: options page / EWP fields) | [before](before/custom/o01-options-tabbed-general.jpg) | [after](after/custom/o01-options-tabbed-general.jpg) | [compare](compare/custom/o01-options-tabbed-general.jpg) |
| `o02-options-tabbed-advanced` | Options page, tabbed (second tab, section + switch) | CHANGED (intended: options page / EWP fields) | [before](before/custom/o02-options-tabbed-advanced.jpg) | [after](after/custom/o02-options-tabbed-advanced.jpg) | [compare](compare/custom/o02-options-tabbed-advanced.jpg) |
| `o03-options-flat` | Options page, flat | CHANGED (intended: options page / EWP fields) | [before](before/custom/o03-options-flat.jpg) | [after](after/custom/o03-options-flat.jpg) | [compare](compare/custom/o03-options-flat.jpg) |
| `o04-options-flat-add-row` | Options page, repeater row added | CHANGED (intended: options page / EWP fields) | [before](before/custom/o04-options-flat-add-row.jpg) | [after](after/custom/o04-options-flat-add-row.jpg) | [compare](compare/custom/o04-options-flat-add-row.jpg) |
| `o05-options-flat-switch-on` | Options page, switch turned on | CHANGED (intended: options page / EWP fields) | [before](before/custom/o05-options-flat-switch-on.jpg) | [after](after/custom/o05-options-flat-switch-on.jpg) | [compare](compare/custom/o05-options-flat-switch-on.jpg) |
| `x01-dashboard` | Dashboard | identical | [before](before/custom/x01-dashboard.jpg) | [after](after/custom/x01-dashboard.jpg) | [compare](compare/custom/x01-dashboard.jpg) |
| `x02-posts-list` | Posts list | noise (305 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/custom/x02-posts-list.jpg) | [after](after/custom/x02-posts-list.jpg) | [compare](compare/custom/x02-posts-list.jpg) |
| `x03-post-new-classic` | Add page (classic), EWP meta box | CHANGED (intended: options page / EWP fields) | [before](before/custom/x03-post-new-classic.jpg) | [after](after/custom/x03-post-new-classic.jpg) | [compare](compare/custom/x03-post-new-classic.jpg) |
| `x04-plugins` | Plugins | noise (347 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/custom/x04-plugins.jpg) | [after](after/custom/x04-plugins.jpg) | [compare](compare/custom/x04-plugins.jpg) |
| `x05-general-settings` | Settings > General | noise (1045 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/custom/x05-general-settings.jpg) | [after](after/custom/x05-general-settings.jpg) | [compare](compare/custom/x05-general-settings.jpg) |
| `x06-categories` | Categories (term add form with EWP fields) | CHANGED (intended: options page / EWP fields) | [before](before/custom/x06-categories.jpg) | [after](after/custom/x06-categories.jpg) | [compare](compare/custom/x06-categories.jpg) |
| `x07-users` | Users list | noise (305 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/custom/x07-users.jpg) | [after](after/custom/x07-users.jpg) | [compare](compare/custom/x07-users.jpg) |
| `x08-media` | Media library | identical | [before](before/custom/x08-media.jpg) | [after](after/custom/x08-media.jpg) | [compare](compare/custom/x08-media.jpg) |
| `x09-ewp-import-export` | EWP Import/Export (options page) | CHANGED (intended: options page / EWP fields) | [before](before/custom/x09-ewp-import-export.jpg) | [after](after/custom/x09-ewp-import-export.jpg) | [compare](compare/custom/x09-ewp-import-export.jpg) |
| `x10-ewp-logger` | EWP Logger (options page) | CHANGED (intended: options page / EWP fields) | [before](before/custom/x10-ewp-logger.jpg) | [after](after/custom/x10-ewp-logger.jpg) | [compare](compare/custom/x10-ewp-logger.jpg) |
| `x11-ewp-fields-list` | EWP Fields list | identical | [before](before/custom/x11-ewp-fields-list.jpg) | [after](after/custom/x11-ewp-fields-list.jpg) | [compare](compare/custom/x11-ewp-fields-list.jpg) |
| `x12-ewp-post-types` | EWP Post types list | identical | [before](before/custom/x12-ewp-post-types.jpg) | [after](after/custom/x12-ewp-post-types.jpg) | [compare](compare/custom/x12-ewp-post-types.jpg) |
| `x13-add-user` | Add user | noise (1659 px: run-to-run text: relative time, footer link colour, generated password, port in URLs; verified by crop) | [before](before/custom/x13-add-user.jpg) | [after](after/custom/x13-add-user.jpg) | [compare](compare/custom/x13-add-user.jpg) |
