#!/usr/bin/env node
/**
 * Prints raw and gzip bytes of the Extend WP stylesheets per screen type (Markdown table):
 * node tools/admin-css/measure.js <before-ref e.g. main>. "Before" files are read with `git show <ref>:path`.
 *
 * @package ExtendWP
 * @since 1.21.0
 */
const fs = require('fs');
const zlib = require('zlib');
const { execFileSync } = require('child_process');
const { ROOT } = require('./entries');

const ref = process.argv[2] || 'main';
const A = 'assets/css/admin/';
const G = 'assets/css/global/';
// handle => [before path, after path]
const FILES = {
  'awm-global-style': [G + 'awm-global-style.min.css', G + 'awm-global-style.min.css'],
  'jquery-ui-awm': [G + 'jquery-ui.min.css', G + 'jquery-ui.min.css'],
  'awm-admin-style': ['build/css/awm-admin-style.css', 'build/css/awm-admin-style.css'],
  // 1.22.0: a dependency of ewp-admin-ui, so it loads on options pages / field screens only (new on those screens, absent before).
  'ewp-admin-tailwind': [null, 'build/css/ewp-admin-tailwind.css'],
  'ewp-list-table': ['build/css/ewp-list-table.css', 'build/css/ewp-list-table.css'],
  'extend-wp-import-export-style': ['build/css/ewp-import-export.css', 'build/css/ewp-import-export.css'],
  'ewp-log-viewer-style': ['build/css/ewp-log-viewer.css', 'build/css/ewp-log-viewer.css'],
  'ewp-admin-ui': ['build/css/ewp-admin-ui.css', 'build/css/ewp-admin-ui.css'],
  'awm-modal-field-style': ['build/css/awm-modal-field.css', 'build/css/awm-modal-field.css'],
  'awm-media-field-style': ['build/css/awm-media-field.css', 'build/css/awm-media-field.css'],
  'awm-object-id-filter-style': ['build/css/awm-object-id-filter.css', 'build/css/awm-object-id-filter.css'],
  'ewp-tabbed-layout-style': ['build/css/ewp-tabbed-layout.css', 'build/css/ewp-tabbed-layout.css'],
};
const SCREENS = {
  'Plain admin page (Dashboard)': [],
  'Options page (Extend WP settings)': ['awm-global-style', 'jquery-ui-awm', 'awm-admin-style', 'ewp-admin-ui', 'ewp-admin-tailwind'],
  'Post edit screen': ['awm-global-style', 'jquery-ui-awm', 'awm-admin-style', 'ewp-admin-ui', 'ewp-admin-tailwind'],
  'Filox booking edit (post edit + modal, media, object filter)': ['awm-global-style', 'jquery-ui-awm', 'awm-admin-style', 'ewp-admin-ui', 'ewp-admin-tailwind', 'awm-modal-field-style', 'awm-media-field-style', 'awm-object-id-filter-style'],
  'Log viewer page': ['awm-global-style', 'jquery-ui-awm', 'awm-admin-style', 'ewp-admin-ui', 'ewp-admin-tailwind', 'ewp-log-viewer-style'],
  'Import / export page': ['awm-global-style', 'jquery-ui-awm', 'awm-admin-style', 'ewp-admin-ui', 'ewp-admin-tailwind', 'extend-wp-import-export-style'],
  'Tabbed edit layout (field groups form)': ['awm-global-style', 'jquery-ui-awm', 'awm-admin-style', 'ewp-admin-ui', 'ewp-admin-tailwind', 'ewp-tabbed-layout-style'],
};

/**
 * Raw and gzip size of a stylesheet.
 *
 * @param {string|null} file Path, relative to the plugin root.
 * @param {boolean} before Read it from the reference branch instead of the worktree.
 * @return {number[]} [raw, gzip].
 */
function size(file, before) {
  if (!file) return [0, 0];
  if (before && file.endsWith('.min.css') && !tracked(file)) file = file.replace('.min.css', '.css');
  const buf = before ? execFileSync('git', ['show', ref + ':' + file], { cwd: ROOT, maxBuffer: 1 << 26 }) : fs.readFileSync(ROOT + '/' + file);
  return [buf.length, zlib.gzipSync(buf, { level: 9 }).length];
}

/**
 * Whether the reference revision has the file.
 *
 * @param {string} file Path.
 * @return {boolean}
 */
function tracked(file) {
  try { execFileSync('git', ['cat-file', '-e', ref + ':' + file], { cwd: ROOT, stdio: 'ignore' }); return true; } catch (e) { return false; }
}

const fmt = (n) => n.toLocaleString('en-US');
const rows = ['| Screen type | Raw before | Raw after | Gzip before | Gzip after |', '| --- | ---: | ---: | ---: | ---: |'];
Object.entries(SCREENS).forEach(([name, handles]) => {
  // gzip is per file (each stylesheet is its own response).
  const sum = (idx, before) => handles.reduce((t, h) => t + size(FILES[h][before ? 0 : 1], before)[idx], 0);
  rows.push(`| ${name} | ${fmt(sum(0, true))} | ${fmt(sum(0, false))} | ${fmt(sum(1, true))} | ${fmt(sum(1, false))} |`);
});
process.stdout.write(rows.join('\n') + '\n');
