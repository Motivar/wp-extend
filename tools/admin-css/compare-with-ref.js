#!/usr/bin/env node
/**
 * Rendering-identity proof at the CSS level: for every (at-rule chain, selector) of the stylesheet the reference revision
 * shipped, the effective declarations (last one per property wins; vendor-prefixed twins of a standard property and IE hacks
 * ignored) must equal those of build/css/*.css. The only allowed differences are the selectors listed as dead in optimize.js
 * (reported as REMOVED). Prints one line per file and exits 1 on any other difference.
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
const { DEAD } = require('./optimize-lib');

const ref = process.argv[2] || 'HEAD';
const A = 'assets/css/admin/';
const SHIPPED = {
  'awm-admin-style': A + 'awm-admin-style.min.css', 'ewp-admin-ui': A + 'ewp-admin-ui.min.css', 'ewp-tabbed-layout': A + 'ewp-tabbed-layout.min.css',
  'ewp-list-table': A + 'ewp-list-table.min.css', 'ewp-import-export': A + 'ewp-import-export.min.css', 'awm-modal-field': A + 'awm-modal-field.css',
  'awm-media-field': A + 'awm-media-field.css', 'awm-object-id-filter': A + 'awm-object-id-filter.css', 'ewp-log-viewer': A + 'ewp-log-viewer.min.css',
  'ewp-options-portability': A + 'ewp-options-portability.css',
};

const norm = (v) => v.replace(/\s+/g, ' ').replace(/\s*([,:;>+~()])\s*/g, '$1').trim();
const VENDOR = /^-(webkit|moz|ms|o)-(.+)$/;

/**
 * Effective declarations per (at-rule chain | selector).
 *
 * @param {string} css CSS text.
 * @return {Map<string, Object>} key => property => value.
 */
function effective(css) {
  const map = new Map();
  postcss.parse(css).walkRules((rule) => {
    const chain = [];
    for (let p = rule.parent; p && p.type !== 'root'; p = p.parent) chain.unshift('@' + p.name + p.params);
    rule.selectors.forEach((sel) => {
      const key = chain.concat(norm(sel)).join('|');
      const props = map.get(key) || {};
      rule.walkDecls((d) => { props[d.prop] = norm(d.value) + (d.important ? '!important' : ''); });
      map.set(key, props);
    });
  });
  map.forEach((props) => Object.keys(props).forEach((k) => {
    const m = VENDOR.exec(k);
    if ((m && props[m[2]] !== undefined) || /^(\*|_)|^-ms-filter$/.test(k) || (k === 'filter' && /progid/i.test(props[k]))) delete props[k];
  }));
  return map;
}

let failed = false;
Object.entries(SHIPPED).forEach(([name, file]) => {
  const before = effective(execFileSync('git', ['show', ref + ':' + file], { cwd: ROOT, maxBuffer: 1 << 26 }).toString());
  const after = effective(fs.readFileSync(path.join(OUT_DIR, name + '.css'), 'utf8'));
  const removed = []; const changed = [];
  before.forEach((props, key) => {
    const selector = key.split('|').pop();
    if (!after.has(key)) return (DEAD.has(selector) ? removed : changed).push(key);
    if (JSON.stringify(Object.entries(props).sort()) !== JSON.stringify(Object.entries(after.get(key)).sort())) changed.push(key);
  });
  const added = [...after.keys()].filter((k) => !before.has(k));
  const same = !changed.length && !added.length;
  failed = failed || !same;
  process.stdout.write(`${same ? 'IDENTICAL' : 'DIFFERENT'}  ${name}.css  (${before.size} selectors, ${removed.length} dead removed)\n`);
  changed.concat(added).forEach((k) => process.stdout.write('   ' + k + '\n'));
});
process.exit(failed ? 1 : 0);
