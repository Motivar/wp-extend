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
 * Output name => source (relative to the plugin root). `src/*` are the readable CSS sources of the converted stylesheets
 * (1.21.0: dead rules, duplicate declarations, vendor prefixes and IE hacks removed, see optimize.js); the SCSS they replace is gone.
 */
const LEGACY_ENTRIES = {
  'awm-admin-style': SRC + 'src/awm-admin-style.css',
  'ewp-admin-ui': SRC + 'src/ewp-admin-ui.css',
  'ewp-tabbed-layout': SRC + 'src/ewp-tabbed-layout.css',
  'ewp-list-table': SRC + 'src/ewp-list-table.css',
  'ewp-import-export': SRC + 'src/ewp-import-export.css',
  'awm-modal-field': SRC + 'src/awm-modal-field.css',
  'awm-media-field': SRC + 'awm-media-field.css',
  'awm-object-id-filter': SRC + 'awm-object-id-filter.css',
  'ewp-log-viewer': SRC + 'src/ewp-log-viewer.css',
  'ewp-options-portability': SRC + 'ewp-options-portability.css',
};

const TAILWIND_ENTRY = 'ewp-admin-tailwind';

module.exports = { ROOT, OUT_DIR, SRC, LEGACY_ENTRIES, TAILWIND_ENTRY };
