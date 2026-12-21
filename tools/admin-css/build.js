/**
 * Builds the admin CSS bundles into build/css/ (one file per asset handle, same names as before).
 *
 * - Legacy stylesheets (SCSS / CSS sources) are compiled, scoped under `.ewp-admin` by scope-selectors.js
 *   (specificity unchanged) and minified.
 * - The Tailwind bundle (tokens + `ewp-ui-*` components + `ewp-` utilities) goes through Tailwind 3.4.
 * Fails when an output is empty (the build guard).
 *
 * @package ExtendWP
 * @since 1.21.0
 */
const fs = require('fs');
const path = require('path');
const sass = require('sass');
const postcss = require('postcss');
const discardComments = require('postcss-discard-comments');
const normalizeWhitespace = require('postcss-normalize-whitespace');
const tailwindcss = require('tailwindcss');
const scopeSelectors = require('./scope-selectors');
const { ROOT, OUT_DIR, SRC, LEGACY_ENTRIES, TAILWIND_ENTRY } = require('./entries');


/**
 * Read a source file as CSS (compiling SCSS).
 *
 * @param {string} relative Path relative to the plugin root.
 * @return {string} CSS.
 */
function readCss(relative) {
  const file = path.join(ROOT, relative);
  if (relative.endsWith('.scss')) {
    return sass.compile(file, { style: 'compressed', silenceDeprecations: ['import'], logger: sass.Logger.silent }).css;
  }
  return fs.readFileSync(file, 'utf8');
}

/**
 * Whitespace / comment minification only (postcss-discard-comments + postcss-normalize-whitespace): values and selectors stay byte-for-byte what the
 * source says, which is what keeps the output pixel-identical.
 *
 * @return {Object[]} PostCSS plugins.
 */
function minify() {
  return [discardComments(), normalizeWhitespace()];
}

/**
 * Build one legacy stylesheet.
 *
 * @param {string} name Output name.
 * @param {string} source Source path.
 * @param {boolean} compress Minify the output.
 * @return {Promise<string>} Scoped CSS.
 */
async function buildLegacy(name, source, compress = true) {
  const plugins = [scopeSelectors()].concat(compress ? minify() : []);
  const result = await postcss(plugins).process(readCss(source), { from: undefined });
  return result.css;
}

/**
 * Build the Tailwind bundle (tokens, components, utilities).
 *
 * @param {boolean} compress Minify the output.
 * @return {Promise<string>} CSS.
 */
async function buildTailwind(compress = true) {
  const dir = path.join(ROOT, SRC, 'tailwind');
  const input = ['tokens.css', 'components.css', TAILWIND_ENTRY + '.css'].map((f) => fs.readFileSync(path.join(dir, f), 'utf8')).join('\n');
  const config = require(path.join(ROOT, 'tailwind.admin.config.js'));
  config.content = config.content.map((glob) => path.join(ROOT, glob.slice(2)));
  const plugins = [tailwindcss(config), scopeSelectors()].concat(compress ? minify() : []);
  const result = await postcss(plugins).process(input, { from: undefined });
  return result.css;
}

/**
 * Build every bundle and write build/css/*.css.
 *
 * @param {boolean} compress Minify the output.
 * @return {Promise<Object<string,number>>} Output name => bytes.
 */
async function buildAll(compress = true) {
  fs.mkdirSync(OUT_DIR, { recursive: true });
  const outputs = { [TAILWIND_ENTRY]: await buildTailwind(compress) };
  for (const [name, source] of Object.entries(LEGACY_ENTRIES)) {
    outputs[name] = await buildLegacy(name, source, compress);
  }
  const sizes = {};
  for (const [name, css] of Object.entries(outputs)) {
    if (!css || css.trim() === '') {
      throw new Error('Admin CSS build guard: ' + name + '.css is empty.');
    }
    fs.writeFileSync(path.join(OUT_DIR, name + '.css'), css);
    sizes[name] = Buffer.byteLength(css);
  }
  return sizes;
}

module.exports = { buildAll, buildLegacy, buildTailwind, LEGACY_ENTRIES, TAILWIND_ENTRY, OUT_DIR };
