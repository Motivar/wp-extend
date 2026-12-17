# Tabbed edit layout ("Modern" admin look)

Since 1.18.0. A reusable edit layout in the WordPress 7.0 admin look, built on the `awm_tab` field component. Any Extend WP custom content type can opt in, and any admin page can render it through `ewp_render_tabbed_layout()`. Sections (cards) save themselves through REST.

Visual reference: the owner-approved mockup (https://claude.ai/artifact/S8h93GcVeTfbk3jW5Up2A6).

## Plan / spec

| Part | What |
|---|---|
| Header | Title, optional status pill (or `status_html` slot), ONE primary action, a "More actions" dropdown, optional summary cards |
| Tab bar | The `awm_tab` component: 48px, underlined active tab, theme accent (`--wp-admin-theme-color`, #3858e9 in the Modern scheme), no boxed nav-tabs |
| Body | Per tab a main column of cards (white, 1px #e0e0e0 border, 8px radius, header `h2` 15px/600 with at most one text-button action) and an optional side column (280-340px). One column under 782px |
| Saving | Each card saves itself: a Save button appears only while the card is dirty; `POST {prefix}/{type}/section/{id}`; the answer's message shows in a snackbar. No whole-page form post |
| Tokens | Colours, radii and spacing mirror WP 7.0 `_tokens.scss` (`assets/css/global/sass/_wp-tokens.scss`); the accent follows `--wp-admin-theme-color` (+ `-darker-10`), focus rings `--wp-admin-border-width-focus`, state colours `--ewp-ui-ok` / `--ewp-ui-error`, font `--ewp-ui-font`. `prefers-reduced-motion` switches transitions off |

Assets are lazy: `ewp-tabbed-layout.min.css` and `build/modules/ewp-tabbed-layout.js` load through the Dynamic Asset Loader when `.ewp-layout` is on the page. Sources: `assets/css/admin/ewp-tabbed-layout.scss` (`npm run build:css`), `assets/js/modules/ewp-tabbed-layout.js` (`npm run build`). Templates (theme-overridable through `Template_Loader`): `templates/admin-view/tabbed-layout.php`, `-panel.php`, `-card.php`.

## The `awm_tab` field (restyled, same API)

```php
'my_tabs' => array(
    'case'     => 'awm_tab',
    'label'    => __('Details', 'x'),
    'awm_tabs' => array(
        'one' => array('label' => 'One', 'include' => array(/* fields */)),
        'two' => array('label' => 'Two', 'callback' => 'my_fields', 'callback_variables' => array('a')),
    ),
),
```

Unchanged: `awm_tabs`, `include`, `callback`, `callback_variables`, the stored value (`{meta}[{tab}][{key}]`), the element ids (`{tab}_tab`, `{tab}_content_tab`) and the classes `awm-tab-wrapper`, `awm_tablinks`, `awm_tabcontent`, `active`. New: `role="tablist"` / `tab` / `tabpanel`, `aria-selected`, `aria-controls`, `aria-labelledby`, roving `tabindex`, `<button>` tabs, `hidden` panels instead of inline `display`. Left/Right arrows, Home and End move between tabs; the open tab is written to the URL hash (`#tab-{id}`) and reopened on load and `hashchange`. `Tab_Field::render_panels($panels, $args)` renders a tab bar from ready-made panels (used by the layout).

## Opting a content type in

In the `awm_register_content_db` registration:

```php
$data['my_booking'] = array(
    'list_name' => 'Bookings', 'list_name_singular' => 'Booking',
    'capability' => 'edit_posts',
    'layout' => 'tabs',                                   // 'default' (classic meta boxes) | 'tabs'
    'tabs' => array(                                      // optional; id => { label, order }
        'details'  => array('label' => __('Details', 'x'),  'order' => 10),
        'payments' => array('label' => __('Payments', 'x'), 'order' => 20),
    ),
    'metaboxes' => array(
        'guest' => array(
            'title' => __('Guest', 'x'),
            'tab' => 'details',                           // tab id; missing or unknown = the first tab
            'area' => 'main',                             // 'main' (default) | 'side' | 'header'
            'order' => 10,                                // position inside the column (default 10)
            'action' => array('label' => 'Edit', 'url' => '…'), // optional text button in the card header
            'library' => array(/* fields */),
        ),
    ),
);
```

Rules:

- Without `tabs`, tabs are derived from the `tab` values of the boxes; without any, one "General" tab.
- A box without `tab` goes to the first tab. `area: header` cards sit between the header and the tabs. Tabs without a card are dropped.
- Boxes registered by other code with `add_meta_box($id, $title, $cb, $page_hook, …)` for the edit screen are collected into an **Add-ons** tab (cards that never save through REST), so nothing disappears.
- The layout applies to a **saved** row. A new row (no `id`) uses the classic form, because a section can only be saved against an existing row; after the first save the user lands on the tabbed screen.
- `layout` defaults to `default`: existing types are untouched.

### Header, summary and arguments

```php
add_filter('ewp_content_layout_header', function (array $header, $type, array $item) {
    if ('my_booking' !== $type) { return $header; }
    $header['status_html']    = '<span class="ewp-pill ewp-pill--success">Paid</span>'; // slot, replaces the pill
    $header['primary_action'] = array('label' => __('Send voucher', 'x'), 'url' => $url);   // ONE primary
    $header['more_actions'][] = array('label' => __('Duplicate', 'x'), 'url' => $dup);
    $header['summary']        = array(array('label' => 'Total', 'value' => '€120', 'hint' => '2 nights'));
    return $header;
}, 10, 3);
```

`ewp_content_layout_args` filters the complete argument array (tabs, boxes, add-ons, REST config) before rendering. Both hooks are in `HOOKS.md`.

## Rendering on any admin page

```php
echo ewp_render_tabbed_layout(array(
    'title'          => 'Settings overview',
    'status'         => array('label' => 'Active', 'tone' => 'success'), // neutral|success|warning|error
    'primary_action' => array('label' => 'Run', 'url' => $url),          // or 'id' for a button
    'more_actions'   => array(array('label' => 'Export', 'url' => $export)),
    'summary'        => array(array('label' => 'Items', 'value' => '12')),
    'tabs'           => array('a' => array('label' => 'A', 'order' => 1), 'b' => 'B'),
    'boxes'          => array(
        'intro' => array('title' => 'Intro', 'html' => $trusted_html, 'tab' => 'a', 'area' => 'main'),
        'help'  => array('title' => 'Help',  'html' => $trusted_html, 'tab' => 'a', 'area' => 'side'),
    ),
    'addons'         => array(),                                         // cards collected in the Add-ons tab
    'rest'           => array('url' => rest_url('my/route/5'), 'nonce' => wp_create_nonce('wp_rest')), // optional
    'active'         => 'a',                                             // open tab (default: first)
));
```

`html` is trusted, already-escaped markup (field engine output, a template). Without `rest`, cards have no Save button. With `rest`, every card with a `data-ewp-section` posts `{ section: <card id>, meta: { … } }` to `rest.url` — the route must answer like the content route below (`message`). `EWP\Layout\Tabbed_Layout::group()` does the grouping and is usable on its own (pure function).

## REST save contract

`POST {rest_prefix}/{rest_base}/section/{id}` (for a type registered without a custom prefix: `ewp/{type}/section/{id}`). Declared with wp-kit as operation `section` on `Content_Type_Rest_Resource` (calls `Content_Service::save_section()`), **REST only** (WP-CLI and abilities patch fields through `update`).

| | |
|---|---|
| Auth | Cookie session + `X-WP-Nonce` (`wp_rest`); logged out is 401, missing capability 403. Capability = the content type's `capability` |
| Body | `section` (string, required): the metabox key. `meta` (object, required): values keyed by field key |
| Validation | Only keys of that metabox's library: any other key is rejected with `ewp_content_unknown_section_field` (400) and nothing is saved; an unknown metabox is `ewp_content_unknown_section` (404); an unknown row is 404 |
| Sanitizing | `EWP\Content\Section_Sanitizer`, by field case/type: text `sanitize_text_field`, number numeric or empty, email, url, textarea `sanitize_textarea_field`, wysiwyg/html `wp_kses_post`, password untouched (encrypted by the save), arrays element-wise. Written through the classic save (`awm_custom_content_save()`); other fields of the row are untouched |
| Response 200 | `{ "id": 5, "section": "guest", "values": { "<key>": "<saved value>" }, "message": "Saved." }` (the module shows `message` in a snackbar) |
| Action | `do_action('ewp_content_section_saved', $content_type, $id, $section, $values, $meta)` after each successful section save |
| Not subject to | `surfaces.generic_write` (like the admin form it is the type's own screen saving) |

Dirty tracking, unchecked checkboxes (sent as `''` through the card's `awm_custom_meta[]` markers) and nested names (`a[b][]`) are handled by `assets/js/modules/ewp-tabbed-layout.js` (`collectMeta()`).

## Back-compat

- `awm_tab` field API and stored value unchanged (see above); markup changed (classes added, `style="display"` replaced by `hidden`). Snapshots in `tests/fixtures/field-snapshots/tabs.*.html` were regenerated.
- `layout` absent or `default` = classic form, classic save. `awm_custom_content_save()`, the generic `update` route, CLI and abilities are unchanged.
- The classic form for new rows keeps working for tabbed types.

## Tests

PHPUnit: `tests/test-tabbed-layout-test.php` (grouping, tabs, render, sanitizer), `tests/test-tabbed-form-test.php` (edit screen: opt-in, new-row fallback, cards, side column, add-ons, header filter), snapshots in `tests/test-field-render-snapshot-test.php`. Jest: `assets/js/global/test/ewp-tab-actions.test.js`, `assets/js/modules/test/ewp-tabbed-layout.test.js`. Self-test case `tabbed-layout` (`docs/self-test.md`): awm_tab back-compat, grouping, REST section save (permission denied, sanitized save, unknown field rejected).

## Open questions

- Title editing: the layout shows the row title in the header; changing it still needs the classic form or a card with a field. A header title input could be added if wanted.
- The dynamic (UI-registered) content types have no `layout` / `tab` UI yet; they use `default`.
