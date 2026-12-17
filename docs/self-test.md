# Self-test suite

One manifest, one runner, five ways to drive it. The self-test suite exercises every REST route, WP-CLI command and Abilities API ability the plugin exposes, **on a real WordPress install**, with test data that is removed afterwards. It complements the PHPUnit suite (`tests/`), which covers the shared implementations in isolation.

Since 1.5.0 the runner, the dashboard, the REST routes, the commands, the abilities, the pre-push hook all come from the **`mammothwp/wp-self-test`** package (`lib/mammothwp/wp-self-test`, [repository](https://github.com/mammothwp/wp-self-test)). This plugin contributes only its manifest and cases and registers them on the package's `mmwp_self_test_register` action (`includes/classes/ewp-self-test/class-ewp-self-test.php`). Any other plugin can register its own manifest the same way; every surface then shows all of them, grouped by plugin.

## Single source of truth

`includes/classes/ewp-self-test/manifest.json` lists every case:

| key | meaning |
| --- | --- |
| `id` | case id, used by `--cases=`, `ids[]` and the dashboard |
| `label`, `category` | display |
| `layers` | surfaces the case drives: `rest`, `cli`, `ability`, or `core` for in-process PHP checks (no surface; `covers` stays `{}`) |
| `class` | a class extending `MammothWP\SelfTest\Case_Base` (the old `EWP\SelfTest\EWP_Self_Test_Case` name is aliased) |
| `requires` | site requirements: `abilities`, `logger`, `ai` (reported as *unavailable*, never as failures) |
| `args` | free-form config passed to the case |
| `covers` | the routes / commands / abilities the case exercises — the coverage matrix |

`tests/test-self-test-manifest-test.php` fails when a case class is missing, ids collide, or a generated surface is not covered (see *Coverage gates*). **Add an entry whenever you add a REST route, CLI command or ability.**

Other plugins register their own manifest with the package rather than appending to this one; `ewp_self_test_manifest` still filters this plugin's manifest.

## The four phases

Every case implements the same contract, and each phase can be driven on its own:

1. **preview()** – the steps `run()` will take. No side effects.
2. **run()** – performs the steps and returns a JSON-serialisable *context* (ids created, responses observed).
3. **validate(context)** – turns the context into `pass` / `fail` / `skip` checks, each tagged with the layer (`rest`, `cli`, `ability`, `core`, `ai`).
4. **cleanup(context)** – removes what `run()` created. The runner stores the context, so cleanup can happen in a later request ("Remove test data").

A case is `skipped` when its site requirement is missing (logger off, no Abilities API, no AI provider configured), `fail` when any check fails, `error` when it throws.

## Where it runs

| layer | how | database |
| --- | --- | --- |
| **wp-admin dashboard** — *Tools → Self-test* | **Preview** the steps, or **Run + remove data**: runs the selected cases with cleanup and shows per-check validation, the summary and a *Download raw data (JSON)* link. Only registered when the environment is not `production` (`mmwp_self_test_ui_enabled`, onto which `ewp_self_test_ui_enabled` is mapped); requires `manage_options` (`mmwp_self_test_capability` / `ewp_self_test_capability`). | the live site |
| **WP-CLI** — `wp mmwp self-test list\|preview\|run\|cleanup\|report [--plugin=extend-wp]` | `run --cleanup` exits 1 on any failure. | the live site |
| **Abilities API** — `mmwp/self-test-list-cases`, `preview`, `run`, `cleanup`, `get-report` | `run` and `cleanup` require `confirm: true`. | the live site |
| **pre-push hook** — `.githooks/pre-push` (a shim to the package's `bin/pre-push`) | `php -l`, then `composer test` (`tests/run-tests.sh`: PHPUnit + `bin/run.php`). This is the gate: there is no CI test job. | `wp_extend_tests` (isolated) |

`lib/mammothwp/wp-self-test/bin/run.php` boots WordPress through `tests/bootstrap.php` (same isolated database as PHPUnit) but *without* PHPUnit's per-test transaction wrapper, because the content case creates real tables and `WP_UnitTestCase` would silently turn them into temporary ones. Run it by hand with:

```bash
ddev exec bash -c "cd wp-content/plugins/wp-extend && WP_CORE_DIR=/var/www/html WP_TESTS_DB_HOST=db php lib/mammothwp/wp-self-test/bin/run.php"
```

The REST routes live under `mmwp/v1/self-test/{cases,preview,run,cleanup,report}`. The hook is installed by `composer install` (`post-install-cmd` runs the package's `bin/install-hooks`, which writes the shim and sets `core.hooksPath`).

## Running the CLI layer outside `wp`

The plugin's CLI classes guard themselves with `class_exists('WP_CLI')`. In a web request or under PHPUnit that class does not exist, so the package's `src/Wp_Cli_Shim.php` defines a minimal recording `WP_CLI` (and `WP_CLI\Utils\format_items`); since wp-self-test 2.3.2 the package loads it (`Wp_Cli_Shim::load()`) only when a self-test run starts, never on ordinary web requests, so plugins that detect WP-CLI with `class_exists('WP_CLI')` (e.g. WooCommerce Subscriptions) are not misled. The command classes that bail without `WP_CLI` are declared again by `EWP_Self_Test::load_cli()`, passed to the package as a `cli_loaders` callable and run once before every run. Under a real `wp` process the runner swaps in WP-CLI's `Execution` logger to capture output instead. `tests/wp-cli-stub.php` requires the package shim and calls `Wp_Cli_Shim::load()`.

## Cases

| id | what it proves |
| --- | --- |
| `content-crud` | a throwaway content type (real tables) goes through create → read → update → delete on REST, `wp ewp content` and `ewp-content/*`; cleanup drops the tables |
| `content-query` | three rows of a throwaway content type queried with the same DataViews view (meta filter, sort, paging, search, unknown field refused) and bulk status changes on REST `{type}/query` / `{type}/status`, `wp ewp content query` / `set-status` and `ewp-content/query-items` / `set-status` |
| `search-filters` | read surfaces on all layers, `ewp-filter/{id}` execution, and that no write routes exist (`writable => false`) |
| `cache-flush` | `wp ewp delete-cache` and `ewp-system/flush-cache` both go through `ewp_flush_cache()` (hooks fire) |
| `logger` | writes one entry, reads it back on REST / CLI / abilities, runs a no-op retention cleanup; cleanup deletes the `ewp-self-test` entries |
| `options-portability` | list / export / dry-run import on all layers — never writes an option |
| `ai-abilities` | every `ewp-*` category (content, fields, wp-content, search, options, system, logger) is registered with core; reports whether an AI provider is configured (skipped, not failed, when it is not; no paid completion is ever requested) |
| `field-engine` | `core` layer, in place of clicking through an edit screen: registers a post meta box covering every major field case (input text/number/checkbox/hidden/encrypted password, textarea, select multiple, radio, checkbox_multiple, map, section, awm_tab, repeater), renders it with `awm_show_content()`, submits it like a browser (enabled controls, checked boxes, selected options) with edited values, saves through `EWP_Meta_Save_Guard::save()` with the post nonce, then checks the stored meta (unchecked checkbox deleted, arrays for multi-value and nested fields, repeater template row not saved, encrypted value encrypted) and that the re-rendered form submits the same values. Does not run the admin JavaScript. Cleanup deletes the post |
| `tabbed-layout` | `core` + `rest` layers: the `awm_tab` markup (roles, aria, unchanged ids and nested names), a `layout: tabs` content type grouped by tab / area with the first-tab fallback and the Add-ons tab, the rendered cards, and the REST section save `POST {prefix}/{type}/section/{id}` (logged out is refused, markup is sanitized, `ewp_content_section_saved` fires once, a key of another section is 400, an unknown section 404). Cleanup drops the fixture tables |

## Request kinds and environments

**Production loads no self-tests.** Since `mammothwp/wp-self-test` 0.7.0 the package does not boot when the environment is `production` — `WP_ENV` when defined, otherwise `wp_get_environment_type()`, which reads the **`WP_ENVIRONMENT_TYPE` environment variable** (nothing in this repo defines it; on DDEV run `ddev config --web-environment-add="WP_ENVIRONMENT_TYPE=development"`, which covers the site, PHPUnit, `bin/run.php` and the pre-push hook alike; a site with no value counts as `production`). Then `mmwp_self_test_register` never fires, so this plugin's manifest and cases are not loaded, and `wp mmwp self-test`, the `mmwp/self-test-*` abilities and the dashboard are absent — for every plugin's manifest on that site. To smoke-test a production site anyway, return true from `mmwp_self_test_enabled` (e.g. in an mu-plugin):

```php
add_filter('mmwp_self_test_enabled', '__return_true');
```

In every other environment (`development`, `local`, `staging`, …) commands, abilities and manifests are registered; the dashboard, its `mmwp/v1/self-test` routes and the in-process CLI shim follow the package's own gate (`mmwp_self_test_ui_enabled`, also "not `production`").

On a plain front-end request (`EWP\Request_Context::is_front_end()`) the self-tests are skipped in every environment; `ewp_request_is_front_end` forces the full load if a front-end integration ever needs it.

## Adding a case

1. Create `includes/classes/ewp-self-test/cases/class-<name>-case.php` extending `MammothWP\SelfTest\Case_Base`; implement `preview()`, `run()`, `validate()`, and `cleanup()` when `run()` creates anything. Use the helpers `rest()`, `cli()`, `ability()`, `check()`, `skip()`, `status()`, `detail()`, `cli_check()`, `cli_check_printed()`, `ability_check()`.
2. Add it to the list in `EWP_Self_Test::load_cases()`. The list is loaded on demand by the `EWP\SelfTest\Cases\*` autoloader registered in `EWP_Self_Test::register()`, so cases cost nothing on requests that never run a self-test.
3. Add the manifest entry, including `covers`.
4. Run `composer test` (or `wp mmwp self-test run --cases=<id> --cleanup` on a site).

## Hooks

Package hooks (`mmwp_self_test_*`, see the package README) are the primary API. This plugin keeps its own names mapped onto them:

- `ewp_self_test_ui_enabled` (bool) — default `defined('WP_DEBUG') && WP_DEBUG`.
- `ewp_self_test_capability` (string) — default `manage_options`.
- `ewp_self_test_manifest` (array $manifest, string $path) — alter this plugin's cases.
- `ewp_self_test_completed` (array $report) — fires after a run.

## Cases added in 1.5.0

- `content-portability`: exports a fixture row through REST, CLI and ability, deletes it and imports it back on each surface (upsert by hash).
- `object-search`: finds a private post by title through `GET /objects/search`, `wp ewp objects search` and `ewp-system/search-objects`, and with `include=<post>,<page>` gets only the post back on all three (ids of another type are dropped).

Cases that need somewhere safe to write use the `Fixture_Content_Type` trait (`cases/trait-fixture-content-type.php`), and the assertion helpers `status()`, `detail()`, `cli_check()`, `cli_check_printed()` and `ability_check()` live on the package's `Case_Base`. `EWP\Surfaces\EWP_Surfaces::cli($resource, $operation)` returns an in-process callable for any kit command, so a case can run `wp ewp objects search` without a shim class per module.

## Coverage gates

`tests/test-self-test-manifest-test.php` fails when:

- a route, command or ability generated from the surfaces registry (`MammothWP\WpKit\Inventory`) is not listed under some case's `covers`;
- a registered `wp ewp` command is uncovered;
- a REST route of this plugin is neither generated from a resource, covered by a case, nor explained in `includes/classes/ewp-self-test/rest-only.json`.

`tests/test-surface-parity-test.php` fails when a declared surface is not actually registered or an operation or field lacks a description. Together they replace hand-maintained lists as the definition of "in sync".

