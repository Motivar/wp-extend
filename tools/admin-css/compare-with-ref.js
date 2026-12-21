#!/usr/bin/env node
/**
 * Pixel-identity proof at the CSS level: compares every declaration (at-rule chain, selector with the
 * `.ewp-admin` scope stripped, property, value) of build/css/*.css with the stylesheet the reference
 * revision shipped. Prints one line per file and exits 1 on any difference.
 *
 *   node tools/admin-css/compare-with-ref.js <ref>     (default HEAD, e.g. the commit before the migration)
 *
 * @package ExtendWP
 * @since 1.21.0
 */
const fs = require('fs');
const path = require('path');
const postcss = require('postcss');
const { execFileSync } = require('child_process');
const { ROOT, OUT_DIR } = require('./entries');

const ref = process.argv[2] || 'HEAD';
const A = 'assets/css/admin/';
const SHIPPED = {
  'awm-admin-style': A + 'awm-admin-style.min.css', 'ewp-admin-ui': A + 'ewp-admin-ui.min.css', 'ewp-tabbed-layout': A + 'ewp-tabbed-layout.min.css',
  'ewp-list-table': A + 'ewp-list-table.min.css', 'ewp-import-export': A + 'ewp-import-export.min.css', 'awm-modal-field': A + 'awm-modal-field.css',
  'awm-media-field': A + 'awm-media-field.css', 'awm-object-id-filter': A + 'awm-object-id-filter.css', 'ewp-log-viewer': A + 'ewp-log-viewer.min.css',
  'ewp-options-portability': A + 'ewp-options-portability.css',
};

const norm = (v) => v.replace(/\s+/g, ' ').replace(/\s*([,:;>+~()])\s*/g, '$1').trim();

/**
 * Selector without the scope (`:where(.ewp-admin)` prefix / suffix, `.ewp-admin` standing in for `:root`).
 *
 * @param {string} selector Scoped selector list.
 * @return {string}
 */
function unscope(selector) {
  return selector.replace(/(^|,):where\(\.ewp-admin\) /g, '$1').replace(/:where\(\.ewp-admin\)/g, '').replace(/(^|,)\.ewp-admin(?![\w-])/g, '$1:root');
}

/**
 * Flatten a stylesheet to comparable declaration strings (in source order).
 *
 * @param {string} css CSS text.
 * @param {boolean} scoped Strip the scope from selectors.
 * @return {string[]}
 */
function flatten(css, scoped) {
  const out = [];
  postcss.parse(css).walkDecls((d) => {
    const chain = [];
    for (let p = d.parent; p && p.type !== 'root'; p = p.parent) {
      chain.unshift(p.type === 'atrule' ? '@' + p.name + p.params : (scoped ? unscope(p.selector) : p.selector));
    }
    out.push(chain.map(norm).join('|') + '{' + d.prop + ':' + norm(d.value) + (d.important ? '!important' : ''));
  });
  return out;
}

let failed = false;
Object.entries(SHIPPED).forEach(([name, file]) => {
  const before = flatten(execFileSync('git', ['show', ref + ':' + file], { cwd: ROOT, maxBuffer: 1 << 26 }).toString(), false);
  const after = flatten(fs.readFileSync(path.join(OUT_DIR, name + '.css'), 'utf8'), true);
  const same = before.length === after.length && before.every((line, i) => line === after[i]);
  failed = failed || !same;
  process.stdout.write(`${same ? 'IDENTICAL' : 'DIFFERENT'}  ${name}.css  (${before.length} declarations, same order)\n`);
});
process.exit(failed ? 1 : 0);
