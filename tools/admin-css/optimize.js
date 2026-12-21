#!/usr/bin/env node
/**
 * One-off source optimiser used for the 1.21.0 conversion (kept so the steps are reviewable and repeatable):
 * reads a built stylesheet and writes a readable, smaller source that renders the same.
 *
 * Transformations (each one cannot change the cascade result in a supported browser):
 *  - rules whose own-prefix class/id exists in no EWP / Filox / add-on source (dead selectors, see audit-dead.js and DEAD below);
 *  - an earlier declaration of the same property with the same value, or an earlier declaration superseded by the same rule's
 *    unprefixed / later declaration (`display:-webkit-box` before `display:flex`, `-webkit-transition` next to `transition`);
 *  - vendor-prefixed properties whose standard property is in the same rule, and IE-only hacks (`*zoom`, `_prop`, `filter:progid`, `-ms-filter`);
 *  - an earlier rule identical (selector, at-rule chain, declarations) to a later one.
 *
 * Usage: node tools/admin-css/optimize.js <in.css> <out.css> "<header comment>"
 *
 * @package ExtendWP
 * @since 1.21.0
 */
const fs = require('fs');
const postcss = require('postcss');

const { DEAD } = require('./optimize-lib');

const HACK = /^(\*|_)|^-ms-filter$/;
const VENDOR = /^-(webkit|moz|ms|o)-(.+)$/;

/**
 * Clean the declarations of one rule.
 *
 * @param {Object} rule PostCSS rule.
 * @return {void}
 */
function cleanDecls(rule) {
  const decls = rule.nodes.filter((n) => n.type === 'decl');
  const props = new Set(decls.map((d) => d.prop));
  decls.forEach((d) => {
    const m = VENDOR.exec(d.prop);
    if (HACK.test(d.prop) || (d.prop === 'filter' && /progid/i.test(d.value)) || (m && props.has(m[2]))) d.remove();
  });
  const live = rule.nodes.filter((n) => n.type === 'decl');
  live.forEach((d, i) => {
    const later = live.slice(i + 1).filter((o) => o.prop === d.prop);
    const sameValue = later.some((o) => o.value === d.value && o.important === d.important);
    // `display:-webkit-box;display:flex`: the prefixed value is only a fallback for a browser that cannot read the next one.
    const prefixedFallback = /^-(webkit|moz|ms)-/.test(d.value) && later.length > 0;
    if (sameValue || prefixedFallback) d.remove();
  });
}

/**
 * Print a rule list readably.
 *
 * @param {Object} node Container.
 * @param {string} pad Indent.
 * @return {string}
 */
function print(node, pad = '') {
  return node.nodes.map((n) => {
    if (n.type === 'rule') return `${pad}${n.selector} {\n${n.nodes.map((d) => `${pad}  ${d.prop}: ${d.value}${d.important ? ' !important' : ''};`).join('\n')}\n${pad}}\n`;
    if (n.type === 'atrule' && n.nodes) return `${pad}@${n.name} ${n.params} {\n${print(n, pad + '  ')}${pad}}\n`;
    return n.type === 'atrule' ? `${pad}@${n.name} ${n.params};\n` : '';
  }).join('');
}

const [input, output, header] = process.argv.slice(2);
const root = postcss.parse(fs.readFileSync(input, 'utf8'));
const before = Buffer.byteLength(fs.readFileSync(input, 'utf8'));
root.walkComments((c) => c.remove());
root.walkRules((rule) => {
  if (rule.parent && rule.parent.type === 'atrule' && /keyframes$/.test(rule.parent.name)) return;
  const kept = rule.selectors.filter((s) => !DEAD.has(s));
  if (!kept.length) return rule.remove();
  rule.selectors = kept;
  cleanDecls(rule);
  if (!rule.nodes.length) rule.remove();
});
root.walkAtRules((a) => a.nodes && !a.nodes.length && a.remove());
// earlier rule identical to a later one (same at-rule chain)
const sig = (r) => {
  const chain = [];
  for (let p = r.parent; p && p.type === 'atrule'; p = p.parent) chain.push(p.name + p.params);
  return chain.join('>') + '|' + r.selector + '|' + r.nodes.map((d) => `${d.prop}:${d.value}${d.important ? '!' : ''}`).join(';');
};
const seen = new Map();
const rules = [];
root.walkRules((r) => rules.push(r));
rules.forEach((r) => {
  if (r.parent && r.parent.type === 'atrule' && /keyframes$/.test(r.parent.name)) return;
  const key = sig(r);
  if (seen.has(key)) seen.get(key).remove();
  seen.set(key, r);
});
root.walkAtRules((a) => a.nodes && !a.nodes.length && a.remove());
fs.writeFileSync(output, `/*\n * ${header}\n */\n` + print(root));
const min = require('postcss')([require('postcss-discard-comments')(), require('postcss-normalize-whitespace')()]).process(fs.readFileSync(output, 'utf8'), { from: undefined }).css;
console.log(`${input}: ${before} -> ${Buffer.byteLength(min)} B minified`);
