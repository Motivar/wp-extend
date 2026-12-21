# Admin and front-end assets inventory

Phase 0 of "Tailwind in Extend WP admin" (as of 1.20.0; since 1.21.0 the admin stylesheets are built into `build/css/`, see [admin-tailwind.md](admin-tailwind.md)): a snapshot of every stylesheet and script Extend WP ships, where it
loads (as of 1.20.0), who depends on it, the styling variants in play and the screens to screenshot before and
after a change. Sizes are the files on disk (uncompressed). Since 1.20.0 every asset below is declared to the
Dynamic Asset Loader ([dynamic-asset-loader.md](dynamic-asset-loader.md)); the plugin's own declarations live in
`EWP\Assets\Core_Assets` (`includes/classes/ewp-assets/class-core-assets.php`).

## 1. Assets

Where: **A** admin, **F** front end, **A+F** both. "Screens" = the `screens` key (admin screen id / base / hook
suffix). Default screens (`Core_Assets::admin_screens()`, filter `ewp_admin_asset_screens`): `post`, `edit`, `term`,
`edit-tags`, `upload`, `profile`, `user-edit`, `user` (user-new.php), `users` (+ the `-network` variants of the four user screens), `nav-menus`, `widgets`, `site-editor`,
`*_page_*` (every top-level / sub-menu / options / tools page, i.e. all Extend WP and add-on pages).

### Server-side (`load` => `enqueue` / `register`), declared in `Core_Assets`

| Handle | File | Size | Where / condition | Depends on / used by |
| --- | --- | --- | --- | --- |
| `awm-global-style` | `assets/css/global/awm-global-style.min.css` | 3,667 B | A (default screens) + F (every page). F: look half switchable (setting / `ewp_frontend_styles`), then the functional half is served | Filox external widget; `ewp-admin-ui` is registered after it |
| `awm-global-functional` | `assets/css/global/awm-global-functional.min.css` | 1,208 B | registered; served in place of `awm-global-style` on the front end when the look is off | — |
| `awm-global-look` | `assets/css/global/awm-global-look.min.css` | 2,460 B | registered only (reference for the look half) | — |
| `awm-admin-style` | `assets/css/admin/awm-admin-style.min.css` | 16,271 B | A, default screens | `ewp-admin-ui`; Filox |
| `ewp-admin-ui` | `assets/css/admin/ewp-admin-ui.min.css` | 41,833 B | A, when `EWP_Admin_UI::should_load()` (options pages rendered by `templates/settings.php`, post/term/user edit screens, content edit forms) | deps: `awm-admin-style` |
| `jquery-ui-awm` | `assets/css/global/jquery-ui.min.css` | 32,130 B | A, default screens (F: lazily with the calendar, see below) | datepicker theme |
| `ewp-debug` | `assets/css/global/ewp-debug.min.css` | 244 B | registered; `ewp_debug()` enqueues it by handle when called | — |
| `awm-global-script` | `build/global/awm-global-script.js` | 16,638 B | A (default screens) + F (every page), footer. Localizes `awmGlobals` (`strings`, `url`, `restUrl`, `nonce`, `buildUrl`, `wpEditorArgs`, `spinnerHtml`) on registration, so an add-on enqueuing it still gets it | `awm-admin-script`, `awm-slim-lib-script`; Filox blocks (`awmGlobals.nonce`) and external widget |
| `awm-admin-script` | `build/admin/awm-admin-script.js` | 8,980 B | A, default screens, footer | deps: `awm-global-script` |
| `jquery-ui-datepicker` | WordPress core | — | A, default screens (core handle, only enqueued) | admin date fields (`.awm_cl_date`) |
| `awm-dynamic-block-events` | `assets/js/admin/class-dynamic-block-events.js` | 4,821 B | A, default screens, footer, `defer` | — |
| `awm-delete-confirmation` | `assets/js/class-delete-confirmation.js` | 7,068 B | A, only on custom list table pages (`awm_custom_lists_view_filter`, incl. `*_form`), `defer`; localizes `awmDeleteConfirmationL10n` | — |
| `ewp-recently-seen` | `assets/js/public/ewp-recently.js` | 1,630 B | F, single view of a post type listed in Developer Settings, `defer`; localizes `ewpRecentlySeen` | — |
| `awm-tinymce-module`, `awm-repeater-module`, `awm-forms-module`, `awm-inputs-module` | `build/modules/awm-*-module.js` | 7,679 / 12,784 / 23 / 23 B | registered only (the real code is lazily `import()`ed by `awm-global-script` as hashed chunks) | kept for add-ons that enqueue them |
| `awm-slim-lib-style`, `awm-slim-lib-script` | none (aliases) | 0 | registered only; the script alias depends on `awm-global-script`. Slim Select is bundled in the inputs chunk | Filox external widget |

### Selector-driven (`load` => `dynamic`, injected client-side when the selector is in the DOM)

| Handle | File | Size | Where | Selector |
| --- | --- | --- | --- | --- |
| `awm-modal-field` / `-style` | `assets/js/admin/class-awm-modal-field.js` / `assets/css/admin/awm-modal-field.css` | 14,311 / 6,277 B | A | `.awm-modal-trigger` |
| `awm-object-id-filter-style` | `assets/css/admin/awm-object-id-filter.css` | 1,317 B | A | `.awm-object-id-filter-wrap` |
| `awm-media-field-script` / `-style` | `assets/js/admin/class-awm-media-field.js` / `assets/css/admin/awm-media-field.css` | 17,981 / 3,435 B | A | `.awm-media-field` |
| `awm-calendar` (+ `jquery-ui-core`, `jquery-ui-datepicker`, `jquery-ui-awm` on F) | `build/modules/awm-calendar.js` | 1,764 B | A+F (datepicker libs: F only) | `.awm_cl_date` (F skips the libs when `awm_jquery_load_filter` is false) |
| `ewp-content-form-postboxes` | `build/modules/ewp-content-form-postboxes.js` | 562 B | A | `#ewp-content-form` |
| `ewp-tabbed-layout` / `-style` | `build/modules/ewp-tabbed-layout.js` / `assets/css/admin/ewp-tabbed-layout.min.css` | 2,538 / 5,025 B | A | `.ewp-layout` |
| `ewp-list-table` | `assets/css/admin/ewp-list-table.min.css` | 40 B | A | `.ewp-list-filters` |
| `ewp-dataviews-list` / `-style` | `build/modules/ewp-dataviews-list.js` / `.css` | 159,326 / 31,798 B | A | `.ewp-dataviews-list` (deps: React, `wp-components`, `wp-data`, `wp-api-fetch`, …) |
| `ewp-options-portability` / `-css` | `assets/js/admin/class-ewp-options-portability.js` / `assets/css/admin/ewp-options-portability.css` | 12,894 / 1,737 B | A | `.ewp-options-portability-wrap` |
| `extend-wp-import-export` / `-style` | `build/modules/ewp-import-export.js` / `assets/css/admin/ewp-import-export.min.css` | 8,130 / 1,274 B | A | `.wrap[data-page="ewp-import-export"]` |
| `ewp-config-sync` | `build/modules/ewp-config-sync.js` | 1,212 B | A | `.ewp-config-sync` |
| `ewp-log-viewer-script` / `-style` | `assets/js/admin/class-ewp-log-viewer.js` / `assets/css/admin/ewp-log-viewer.min.css` | 32,551 / 6,345 B | A | `.ewp-log-viewer-wrap` |
| `ewp-log-diagnose-script` | `assets/js/admin/class-ewp-log-diagnose.js` | 7,475 B | A | `.ewp-log-diagnose` |
| `ewp-search` | `assets/js/public/ewp-search-script.js` | 13,891 B | A+F | `.ewp-search-box` |

### Lazy chunks and render-time enqueues (not declared, by design)

* `build/*.chunk.js` (inputs 6.4 KB, forms 1.3 KB, repeater 12.9 KB, TinyMCE 7.8 KB, object-id filter 2.9 KB, maps 7.3 KB, Slim Select vendor 40.6 KB):
  `import()`ed by `awm-global-script` when `.awm-show-content`, `.awm-repeater`, `textarea.wp-editor-area`, … are in the DOM.
  The chunk CSS (`build/awm-inputs-module.css`, `build/awm-object-id-filter-module.css`, 10 KB each, Slim Select) is requested by the chunk loader.
* Render-time enqueues of core handles, run by the component that needs them: `wp_enqueue_media()` + `jquery-ui-sortable` (media and gallery
  fields), `common`/`wp-lists`/`postbox` (content list form), the `wp-components` style + the DataViews script dependencies
  (`Content_List_UI::render()`), `ewp-gutenberg-blocks` (block editor, `register_block_type`), `ewp-debug` (`ewp_debug()`).
  They already load only where the component renders.
* Not referenced by any PHP/JS (left in place, candidates for removal): `assets/css/admin/awm-style.min.css` (8 KB),
  `assets/js/global/awm-global-script.js.bak` (79 KB), `assets/js/public/awm-public-script.js` (45 B).
* Duplicate build output removed in 1.20.0: `build/modules/awm-inputs-module(-rtl).css` and
  `build/modules/awm-object-id-filter-module(-rtl).css` (copies of the chunk CSS; nothing referenced them; webpack no longer emits them).

## 2. Styling variants and their selector roots

| Variant | Source | Selector roots |
| --- | --- | --- |
| `awm-global-style` (front + admin) | `assets/css/global/awm-global-style.scss` + `sass/_tab,_all,_search,_loading`; built from the same partials as `awm-global-functional.scss` / `awm-global-look.scss` via `$ewp-part` | `.awm-tab-wrapper`, `.awm_tablinks`, `.awm_tabcontent`, `.awm-meta-field`, `.awm_no_show`, `.awm-needed`, `.awm-form-error`, `.awm-ajax-spinner`, `.ss-content`, `.ewp-search-terms-display` |
| `awm-admin-style` (field look in wp-admin) | `assets/css/admin/awm-admin-style.scss` + `sass/_main,_user,types/*,placements/*` | `.awm-meta-field`, `.awm-show-content`, `.awm-repeater`, `.awm-repeater-content`, `.awm-form`, `.awm-meta-html`, `.awm-after-message`, `.ss-main` / `.ss-arrow`, `.wp-admin …`, `.wp-core-ui …`, `.gmnoprint` |
| `ewp-admin-ui` scopes | `assets/css/admin/ewp-admin-ui.scss` | `body.ewp-admin-ui` (whole options page: `.awm-settings-form`, `.postbox`, `.ewp-status-box`, `.awm-tab-wrapper`) and `body.ewp-admin-ui-fields` (compact fields only, inside `.awm-meta-field` / `.awm-repeater`, on post/term/user edit and content forms). Body classes added by `EWP_Admin_UI::body_class()` |
| Tabs | `sass/_tab.scss`; tabbed edit layout `ewp-tabbed-layout.scss` | `.awm-tab-wrapper`, `.awm-tab`, `.awm_tablinks`, `.awm_tabcontent`, `.tab-explanation`; `.ewp-layout`, `.ewp-card`, `.ewp-menu__*`, `.ewp-button`, `.ewp-snackbar`, `.ewp-columns` |
| Repeater | `sass/types/_repeater.scss` (inside `awm-admin-style`) | `.awm-repeater`, `.awm-repeater-row`, `.awm-repeater-content`, `.awm-repeater-actions` |
| Modal field | `assets/css/admin/awm-modal-field.css` | `.awm-modal-trigger`, `.awm-modal-body`, `.awm-modal-loading`, `.awm-modal-error`, `.ewp-ai-modal*` |
| Media / gallery field | `assets/css/admin/awm-media-field.css` | `.awm-media-field`, `.awm-gallery-image`, `.awm-img-wrapper`, `.awm-remove-image` |
| Legacy list tables | `ewp-list-table.scss`, `awm-admin-style` placements | `.ewp-list-filters`, `.wp-list-table`, `restrict_manage_posts` forms |
| DataViews list | `build/modules/ewp-dataviews-list.css` (from `@wordpress/dataviews` + `sass/_ewp-dataviews-list.scss`) | `.ewp-dataviews-list`, `.dataviews-view-table|list|grid`, `.dataviews-filters__*`, `.components-*` |
| Slim Select | `slim-select` package CSS in the inputs/object-id chunks, tweaks in `awm-global-style` and `awm-admin-style` | `.ss-main`, `.ss-content`, `.ss-list`, `.ss-option`, `.ss-values`, `.ss-arrow` |
| Log viewer, import/export, options portability | `ewp-log-viewer.min.css`, `ewp-import-export.min.css`, `ewp-options-portability.css` | `.ewp-log-viewer-wrap`, `.ewp-log-*`, `.wrap[data-page="ewp-import-export"]`, `.ewp-options-portability-wrap` |
| jQuery UI datepicker theme | `assets/css/global/jquery-ui.min.css` | `.ui-datepicker`, `.ui-widget`, `.ui-state-*`, `.hasDatepicker` |

## 3. Screens to screenshot before / after

Admin (logged in as administrator; use a site with at least one UI-built field group, one content type with a
list, one search filter and a gallery/repeater/modal/date field on a post type):

| # | Screen | Path | Why |
| --- | --- | --- | --- |
| 1 | Dashboard | `/wp-admin/index.php` | must be pixel-identical (no EWP assets since 1.20.0) |
| 2 | Plugins | `/wp-admin/plugins.php` | same |
| 3 | General settings | `/wp-admin/options-general.php` | same |
| 4 | Posts list | `/wp-admin/edit.php` | restrict filters, admin columns |
| 5 | Pages list with filters | `/wp-admin/edit.php?post_type=page` | list table variant |
| 6 | Post edit, block editor | `/wp-admin/post.php?post=ID&action=edit` | meta boxes: repeater, modal, media, date, tabs, Slim Select |
| 7 | New post | `/wp-admin/post-new.php` | same |
| 8 | Classic editor post (CPT with `show_in_rest` off) | `/wp-admin/post.php?post=ID&action=edit` | tabs + fields, `ewp-admin-ui-fields` |
| 9 | Category list / term edit | `/wp-admin/edit-tags.php?taxonomy=category`, `/wp-admin/term.php?taxonomy=category&tag_ID=ID` | term fields |
| 10 | Profile / user edit / new user | `/wp-admin/profile.php`, `/wp-admin/user-edit.php?user_id=ID`, `/wp-admin/user-new.php` | user fields |
| 11 | Users list | `/wp-admin/users.php` | user columns |
| 12 | Media library, attachment edit | `/wp-admin/upload.php`, `/wp-admin/post.php?post=ATTACHMENT_ID&action=edit` | attachment fields, media modal |
| 13 | Menus, widgets | `/wp-admin/nav-menus.php`, `/wp-admin/widgets.php` | block/field rendering |
| 14 | Extend WP settings (every tab, incl. Developer Settings) | `/wp-admin/admin.php?page=extend-wp` | `ewp-admin-ui` whole-page scope, tabs |
| 15 | An add-on options page (e.g. Filox settings) | `/wp-admin/admin.php?page=SLUG` | `*_page_*` screens, tabs, repeater |
| 16 | Field groups list + edit form | `/wp-admin/admin.php?page=ewp_fields`, `…page=ewp_fields_form&id=ID` | DataViews list, tabbed layout, field builder |
| 17 | Search filters, post types, taxonomies lists and forms | `/wp-admin/admin.php?page=ewp_search`, `…ewp_post_types`, `…ewp_taxonomies` (+ `_form`) | same |
| 18 | Content type list with DataViews + legacy list | `/wp-admin/admin.php?page=CONTENT_TYPE_ID` | DataViews, delete confirmation |
| 19 | Import / export | `/wp-admin/admin.php?page=ewp-import-export` | dynamic style |
| 20 | Log viewer | `/wp-admin/admin.php?page=ewp-log-viewer` | dynamic style |
| 21 | Options portability | the options page carrying `.ewp-options-portability-wrap` | dynamic style |
| 22 | Modal open (click a `.awm-modal-trigger`, incl. a failing save) | on screen 6 or 15 | modal variant |
| 23 | Date field with the datepicker open | on screen 6 | `hasDatepicker`, `jquery-ui-awm` |

Front end (logged out, desktop 1280 and mobile 390 widths), each with the setting at its default; repeat 24–26 with
"Front-end styles" = "Do not load the look styles" to document the delta (expected: unstyled tabs/spinner, functional rules intact):

| # | Screen | Path |
| --- | --- | --- |
| 24 | A page with an EWP form (`awm_show_content()` fields, tabs, required asterisk, date field + datepicker open, Slim Select open) | the page embedding the form |
| 25 | A page with `[ewp_search id="…"]` (results, pagination, spinner while loading, filter chips) | the page with the shortcode |
| 26 | A single post of a post type with Recently Seen enabled | `/?p=ID` |
| 27 | A plain front page without EWP output | `/` (must be identical; only `awm-global-*` assets) |
| 28 | A Filox page (external widget + a Filox block) | per Filox |

## 4. Script / byte counts, before and after (1.19.5 vs 1.20.0)

Measured with a PHPUnit harness that boots WordPress, fires `admin_enqueue_scripts` (admin, user 1) or
`wp_enqueue_scripts` (front, logged out) for the screen and sums the files of everything WordPress would print,
dependencies included (core handles counted with their own files, uncompressed). The loader script is included.

| Page | Scripts before | Scripts after | Script bytes before | Script bytes after | Styles before | Styles after | Style bytes before | Style bytes after |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Plain admin page (Dashboard `index.php`) | 53 | **48** | 3,439,351 | **3,350,505** | 7 | **4** | 220,128 | **168,060** |
| EWP options page (`toplevel_page_*`) | 53 | 53 | 3,439,351 | 3,439,156 | 7 | 7 | 220,128 | 220,128 |
| Post edit screen (`post.php`) | 53 | 53 | 3,439,351 | 3,439,156 | 9 | 9 | 339,777 | 339,777 |
| Front page (global assets; the form modules are lazy `import()`s that load on demand) | 2 | 2 | 44,128 | 43,933 | 3 | 3 | 123,316 | 123,316 |
| Front page, "Front-end styles" = none | — | 2 | — | 43,933 | — | 3 | — | 120,857 (`awm-global-style` 3,667 → 1,208 B) |

Reading: screens that use EWP still need the same assets (that is the point of "nothing changes visually"); the saving is on
every admin screen that does not (dashboard, plugins, themes, general settings…: −5 scripts, −88.8 KB, −3 styles, −52 KB),
and the global script is 195 B smaller (the Ajax helper moved to a leaner module). The 53 scripts include WordPress
core's own on those screens. Strategy changes: `awm-dynamic-block-events`, `awm-delete-confirmation` and
`ewp-recently-seen` are `defer`; everything else was already in the footer, and no EWP script is render-blocking.
The front-end global script stays eager on purpose: add-ons call `awm_*` globals synchronously and Filox reads
`awmGlobals.nonce`; the dynamic modules it imports are already lazy per selector.
