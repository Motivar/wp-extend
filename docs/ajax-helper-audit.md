# Ajax helper audit (1.20.0)

Scope: `awm_ajax_call()`, `awm_js_ajax_call()`, `awm_serialize_data()`, `ewp_jsVanillaSerialize()`
(`assets/js/global/awm-global-script.js`, now `assets/js/global/ewp-ajax.js` for the Ajax functions) and the REST
endpoints the plugin's own scripts call through them: `extend-wp/v1/get-case-fields|get-query-fields|get-position-fields|awm-map-options|modal-fields|modal-save`,
`extend-wp/v1/logs…`, options portability and import/export routes, `ewp-filter/{id}`, `ewp/v1/recently-seen/{id}`.
Method: read the code, read each route's resource declaration (kit resources: permission, argument schema, sanitize
callbacks) and the service it wraps, then JS unit tests for the helper (`assets/js/global/test/awm-ajax-call.test.js`).
Not covered: a line-by-line review of every service behind the log, import/export and search routes (their permission and
argument declarations were reviewed; their query building was not).

Severity: High = exploitable by an unprivileged visitor; Medium = needs a mistake by a caller or a privileged user, or
breaks the UI; Low = hardening / robustness; Info = by design, recorded.

## Findings

| # | Sev. | Finding | Status |
| --- | --- | --- | --- |
| 1 | Medium | The default headers always carried `X-WP-Nonce`, whatever the URL. A caller passing a cross-origin URL (a user-supplied or filter-supplied endpoint) leaked the REST nonce (a CSRF/auth token for the logged-in user) to that origin. | **Fixed.** The nonce is only added for same-origin targets and removed from cross-origin requests even when the caller supplied the header (`buildHeaders()`); tests cover both. |
| 2 | Low | No URL validation: any string reached `XMLHttpRequest.open()` (browsers refuse most non-http schemes, but nothing reported them). | **Fixed.** `resolveUrl()` accepts only `http(s)` URLs (relative URLs resolve against the page); invalid URLs log and return `false`. |
| 3 | Medium | No timeout and no abort: a stalled request left the page in `awm-ajax-processing`, spinners spinning and buttons disabled indefinitely. | **Fixed.** `AbortController` + `timeout` option (default 120 s, `0` = none) + `signal` option + `promise.abort()`. Timeout/abort set `timedOut`/`aborted` on the error object. |
| 4 | Medium | `errorCallback` was only called for 4xx. 5xx, network failures and JSON parse errors fired only the global event, so UIs such as the modal save stayed on "Saving…" (noted in the 1.19.5 changelog). | **Fixed.** Every failed request (4xx, 5xx, status 0, timeout, abort, invalid JSON) calls `errorCallback` and dispatches `awm_ajax_call_error`. Behaviour change: an `errorCallback` now also runs on 5xx/0; it receives `{status, message, options}` as before. |
| 5 | Low | Every 2xx response was `JSON.parse`d; non-JSON bodies (HTML, plain text) and `204 No Content` were treated as errors. | **Fixed.** JSON when declared or parseable, raw text otherwise, `null` for 204/empty. A response that *declares* JSON but is invalid is still an error. |
| 6 | Low | `Content-Type: application/json` forced on every call and the body always `JSON.stringify`d: FormData/file uploads impossible. | **Fixed.** FormData, Blob, URLSearchParams and strings are sent as is; FormData drops the Content-Type so the browser sets the multipart boundary. |
| 7 | Low | GET data: arrays inside objects were comma-joined, nested objects became `[object Object]`, `null` became `"null"` (also in `awm_serialize_data`). | **Fixed.** Nested objects use bracket notation; `null`/`undefined` become an empty value. Array values stay comma-joined (compat). |
| 8 | Medium | `ewp_jsVanillaSerialize(form, true)` used `key in obj`: a field named `constructor`, `toString`… was wrapped as an array around the prototype member, and `__proto__` assigned the prototype of the result. | **Fixed.** Own-property check; `__proto__` is skipped. Test added. |
| 9 | Low | `awm_serialize_data()` iterated with `obj.hasOwnProperty(p)` (breaks on objects without a prototype or with an own `hasOwnProperty` field). | **Fixed** (`Object.prototype.hasOwnProperty.call`). |
| 10 | Low | Methods were passed through unnormalised (`'patch'` is not upper-cased by the browser). Credentials mode was implicit. | **Fixed.** Methods upper-cased (GET/POST/PUT/PATCH/DELETE all work), `credentials: 'same-origin'` explicit and overridable. |
| 11 | Info | Callback exceptions were already isolated per callback in the XHR version; kept (logged, never turn a success into an error). | No change. |
| 12 | Info | `callback`/`errorCallback` may be a global function *name* (`window[name]`). Not `eval`; only invoked when the value is a function; all in-repo callers use literal names. Kept for compatibility. No `eval` / `new Function` anywhere in the helper. | No change. |
| 13 | Low | Response HTML is written with `innerHTML` in `awm-admin-script.js` (`awm_show_query_details`, `awm_show_field_details`, `awm_show_position_settings`, `awm_options_rest_call` results) and `ewp-search-script.js` (search results, front end). The HTML is server-rendered by `awm_show_content()` / the search renderer through the plugin's escaping, from same-origin REST routes; the admin ones require `edit_posts`. The helper does not add an `innerHTML` path itself. | No change (markup is the contract of these routes); recommendation: keep escaping in the renderers, never echo request parameters unescaped. |
| 14 | Low | `awmGlobals.url + '/wp-json/…'` is hard-coded in the admin scripts: breaks with a custom REST prefix or plain permalinks (`?rest_route=`). | **Partly addressed.** `awmGlobals.restUrl` (`rest_url()`) is now localized for new code; existing callers were not migrated in this change. |
| 15 | Low | The nonce is created at page render. A wp-admin tab open for more than 12–24 h gets `rest_cookie_invalid_nonce` (403). | Not fixed (needs a nonce refresh endpoint/heartbeat hook). The 403 now reaches `errorCallback`. |
| 16 | Low | Field-builder routes (`get-case-fields`, `get-query-fields`, `get-position-fields`, `get-php-code`) require only `edit_posts` (declared on `Field_Builder_Resource::capability()` for the whole resource, because the modal routes share it). They render the stored field-group configuration of any `ewp_fields` / `ewp_search` row id, while the editors of those rows need `activate_plugins`. A contributor can read field-group configuration. `tests/test-rest-auth-test.php` asserts `edit_posts` explicitly. | Not changed (deliberate in the existing tests); recommendation: `activate_plugins` per operation for the four builder operations, keeping `edit_posts` + object-level checks for `modal-fields`/`modal-save`. |
| 17 | Info | `modal-fields` / `modal-save`: object-level capability check, definition looked up server-side, only declared fields kept, values sanitised (`sanitize_modal_values`), `WP_Error` 403/404 (since 1.9.0). Nonce is enforced by WordPress core's REST cookie authentication (a request without a valid `X-WP-Nonce` is treated as logged out, then the capability check fails). | OK. |
| 18 | Info | Every route is generated from a kit resource with an explicit permission (default-deny): `awm-map-options` needs a logged-in user (`ewp_map_options_public`), `recently-seen` is anonymous by default (`ewp_recently_seen_public`) but validates a published post id and stores only ids in the session, `ewp-filter/{id}` is explicitly `public` (front-end search results). Arguments are declared with types and sanitize callbacks (`Field::string/int/enum`); markup responses go through `awm_show_content()` escaping. | OK. |
| 19 | Low | `recently-seen` starts a PHP session (`session_start()`) on every request while any post type is configured, which makes those pages uncacheable by some page caches. | Not changed (feature design); noted. |
| 20 | Info | `awm_show_loading()` writes `awmGlobals.spinnerHtml` with `innerHTML`; the HTML comes from the `awm_spinner_html` filter (trusted PHP). | No change. |

## Compatibility notes for the rewritten helper

* Signature and option names are unchanged: `method`, `data`, `url`, `headers` (`[{header, value}]`; an object also works), `callback`,
  `errorCallback`, `log`, `element`, `loading`, `loadingAutoHide`. New optional: `timeout`, `signal`, `credentials`, `nonce`.
* The return value was `true`; it is now a Promise (truthy) with an `abort()` method, resolving with the parsed response (or the error object — it never rejects, so
  existing callers without `.catch()` cannot cause unhandled rejections). `false` is returned for an invalid URL.
* Callbacks now run asynchronously after `fetch()` settles (they already did with XHR in browsers; only the old unit test relied on a synchronous mock).
* `body.awm-ajax-started` → `awm-ajax-processing` → `awm-ajax-succeeded|failed`, the `awm_ajax_started`, `awm_ajax_processing`,
  `awm_ajax_call_callback` and `awm_ajax_call_error` events keep their names and details.
* Unchanged default: `X-WP-Nonce` from `awmGlobals.nonce` on same-origin requests. Passing your own `headers` replaces the defaults, as before.
