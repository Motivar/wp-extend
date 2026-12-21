# Visual check, phase 3 (1.21.0): admin styles through the Tailwind build

## Verdict

**Screenshot comparison was NOT produced in this run.** The unattended task had a 60 minute budget and could not
stand up the Docker WordPress with Filox `feat/booking-ewp`, its add-ons and demo data, nor take, mask and diff the
before/after (and Ocean colour scheme) pairs. `before/`, `after/` and `diff/` are therefore empty and the MR must
not be read as "zero real differences confirmed by pixels". What was proven instead is at the CSS level, which is
what decides the rendering:

| Check | Result |
| --- | --- |
| Every declaration (at-rule chain, selector with scope stripped, property, value, `!important`) of the 10 built stylesheets equals the 1.20.0 shipped file, **in the same order** (`node tools/admin-css/compare-with-ref.js <ref>`) | IDENTICAL x 10 |
| Scope adds no specificity (`:where(.ewp-admin)`; `:root` -> `.ewp-admin` has the same weight) | Jest `scope-selectors` tests |
| New CSS (tokens, `ewp-ui-*`, utilities) matches no markup class that exists today | Jest "no clash with legacy classes"; utilities are generated only from `templates/admin-ui/` (empty) |
| `--ewp-ui-*` overrides still win (tokens read them first; `ewp-admin-ui` rules unchanged, so `body.ewp-admin-ui.<screen>` overrides from Filox_Admin_UI still apply; `wp_add_inline_style('ewp-admin-ui')` unchanged) | by construction, not by screenshot |
| Handles, dependencies, screens, head rules | PHPUnit `test-admin-asset-screens`, `test-dynamic-asset-screens`, `test-admin-scope` |
| Front end (`awm-global-*`) | files untouched (not in the diff) |

Residual risks a screenshot pass should still rule out (this is why it must be run before merging):

1. The `ewp-admin` class must be on the `<body>` wherever an EWP stylesheet loads (`admin_body_class` filter, every admin screen). A screen that does not call `admin_body_class` (custom full-page iframes, the login screen) would lose the styles.
2. Selectors that targeted `html`/`:root` now target `.ewp-admin` (the body); the log viewer and import/export custom properties are inherited by everything inside, so no visible change is expected.
3. `:where()` needs Chrome 88 / Firefox 78 / Safari 14 (WordPress admin's own floor is newer).

## How to produce the pairs (same method as filox !259)

Build this branch and `main` into two Docker WordPress sites with the same data, then for each screen of
[admin-styles-inventory.md](../admin-styles-inventory.md) section 3 plus the Filox screens (settings tabs incl. Design with custom
colours, Product Rates grid, bookings list/edit, product edit with meta boxes and gallery, users / user-new / profile, gift codes,
promotions) take screenshots at 1280 px for the default colour scheme and Ocean, mask noise (timestamps, nonces, ids), pixel-diff
each pair and store the PNGs in `before/`, `after/`, `diff/` of this directory.

| Screen | Before | After | Diff | Status |
| --- | --- | --- | --- | --- |
| all | - | - | - | not run |
