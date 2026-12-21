#!/usr/bin/env node
/**
 * Lists the selectors of a stylesheet whose own-prefix class / id (awm, ewp, flx, filox...) appears in no source file of a corpus
 * directory (EWP + Filox + add-ons checkouts). Output is a candidate list: classes built by string concatenation need a manual look.
 *
 * Usage: node tools/admin-css/audit-dead.js <corpus-dir> <css-file> [--drop <out-file>]
 *
 * @package ExtendWP
 * @since 1.21.0
 */
const fs = require('fs');
const path = require('path');
const postcss = require('postcss');
const selectorParser = require('postcss-selector-parser');

const OWN = /^(awm|ewp|flx|filox)/i;
const SKIP_DIR = new Set(['node_modules', 'vendor', 'lib', 'build', '.git', 'languages']);
const EXT = /\.(php|js|jsx|ts|tsx|html|twig|json|md)$/;

/**
 * Collect every identifier token of the corpus text files.
 *
 * @param {string} dir Corpus directory.
 * @param {Set<string>} tokens Output set.
 * @param {string[]} blobs Output: file texts (for substring checks).
 * @return {void}
 */
function walk(dir, tokens, blobs) {
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      if (!SKIP_DIR.has(entry.name)) walk(full, tokens, blobs);
    } else if (EXT.test(entry.name) && !/\.min\.js$/.test(entry.name)) {
      const text = fs.readFileSync(full, 'utf8');
      blobs.push(text);
      (text.match(/[A-Za-z0-9_-]+/g) || []).forEach((t) => tokens.add(t));
    }
  }
}

/**
 * Own-prefix class and id names of a selector.
 *
 * @param {string} selector One complex selector.
 * @return {string[]}
 */
function ownNames(selector) {
  const names = [];
  selectorParser((root) => root.walk((n) => {
    if ((n.type === 'class' || n.type === 'id') && OWN.test(n.value)) names.push(n.value);
  })).processSync(selector);
  return names;
}

const [corpus, file, flag, out] = process.argv.slice(2);
const tokens = new Set();
const blobs = [];
walk(corpus, tokens, blobs);
const all = blobs.join('\n');
const root = postcss.parse(fs.readFileSync(file, 'utf8'));
const dead = [];
root.walkRules((rule) => {
  if (rule.parent && rule.parent.type === 'atrule' && /keyframes$/.test(rule.parent.name)) return;
  const keep = [];
  rule.selectors.forEach((sel) => {
    const missing = ownNames(sel).filter((n) => !tokens.has(n));
    if (missing.length) {
      // a prefix of the name followed by a quote / dollar / variable suggests concatenation: report it
      const partial = missing.filter((n) => all.includes(n.replace(/[-_][^-_]*$/, '') + '-') || all.includes(n.replace(/[-_][^-_]*$/, '') + '_'));
      dead.push({ sel, missing, partial: partial.length > 0 });
    } else keep.push(sel);
  });
  if (flag === '--drop') {
    if (!keep.length) rule.remove();
    else rule.selectors = keep;
  }
});
dead.forEach((d) => console.log((d.partial ? '[maybe-dynamic] ' : '[dead] ') + d.sel + '   <- ' + d.missing.join(', ')));
if (flag === '--drop') fs.writeFileSync(out, root.toString());
console.error(dead.length + ' dead selectors in ' + file);
