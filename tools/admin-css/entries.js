/**
 * The admin CSS bundles: names, sources and output directory (shared by build.js and the Jest guard).
 *
 * @package ExtendWP
 * @since 1.21.0
 */
const path = require('path');

const ROOT = path.resolve(__dirname, '..', '..');
const OUT_DIR = path.join(ROOT, 'build', 'css');
const SRC = 'assets/css/admin/';

/**
 * Output name => source (relative to the plugin root). `legacy/*` are the stylesheets exactly as 1.20.0 shipped them
 * (the SCSS they came from had drifted: vendor prefixes, rule order), frozen so the output stays identical.
 */
const LEGACY_ENTRIES = {
  'awm-admin-style': SRC + 'legacy/awm-admin-style.css',
  'ewp-admin-ui': SRC + 'ewp-admin-ui.scss',
  'ewp-tabbed-layout': SRC + 'ewp-tabbed-layout.scss',
  'ewp-list-table': SRC + 'ewp-list-table.scss',
  'ewp-import-export': SRC + 'ewp-import-export.scss',
  'awm-modal-field': SRC + 'awm-modal-field.css',
  'awm-media-field': SRC + 'awm-media-field.css',
  'awm-object-id-filter': SRC + 'awm-object-id-filter.css',
  'ewp-log-viewer': SRC + 'legacy/ewp-log-viewer.css',
  'ewp-options-portability': SRC + 'ewp-options-portability.css',
};

const TAILWIND_ENTRY = 'ewp-admin-tailwind';

module.exports = { ROOT, OUT_DIR, SRC, LEGACY_ENTRIES, TAILWIND_ENTRY };
