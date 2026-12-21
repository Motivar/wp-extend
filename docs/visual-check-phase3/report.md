# Visual check, phase 3 (1.21.0): admin styles

## Verdict

**The Docker screenshot pass was NOT run in this task** (60 minute unattended budget: merging !34, the conversion and the
measurements used it; the Docker WordPress with Filox `feat/booking-ewp`, add-ons and demo data was not started). `before/`,
`after/` and `diff/` are empty. Do not read this as "zero pixel differences confirmed".

What was proven instead, at the CSS level:

| Check | Result |
| --- | --- |
| For every selector of the 10 stylesheets of 1.20.0 (97b2f627) the effective declarations equal the built ones (`node tools/admin-css/compare-with-ref.js 97b2f627`) | IDENTICAL x 10 (14 dead selectors removed, listed in `tools/admin-css/optimize-lib.js`) |
| Legacy rules are unscoped, as in 1.20.0 (no `:where(.ewp-admin)` rewrite) | Jest |
| `ewp-admin-tailwind` is not enqueued, so no new rule reaches any page | PHPUnit |
| Body class `ewp-admin` only on EWP screens; nothing styled by it except the (unused) Tailwind output | PHPUnit |
| Front end (`awm-global-*`) | untouched |

Still to run before merge: the screenshot pairs (1.20.0 vs this branch; default and Ocean colour scheme) for every screen of
[admin-styles-inventory.md](../admin-styles-inventory.md) section 3 plus the Filox screens, with the filox !259 method.
