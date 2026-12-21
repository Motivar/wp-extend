/**
 * PostCSS plugin: scopes every rule of the legacy admin stylesheets under `.ewp-admin` WITHOUT changing
 * specificity (the pixel-identical rule of the Tailwind migration).
 *
 * - `body…` / `.wp-admin…` first compound (the <body> itself): `:where(.ewp-admin)` is appended to it.
 * - `:root` (custom property defaults): replaced by `.ewp-admin` (same specificity).
 * - anything else: prefixed with the descendant `:where(.ewp-admin) `.
 * Selectors that already contain `.ewp-admin` (Tailwind output) and keyframe steps are left alone.
 *
 * @package ExtendWP
 * @since 1.21.0
 */
const parser = require('postcss-selector-parser');

const SCOPE = '.ewp-admin';

/**
 * Whether a first compound targets the <body> element (so a descendant prefix would never match).
 *
 * @param {Object[]} nodes Selector nodes of the first compound.
 * @return {boolean}
 */
function targetsBody(nodes) {
  return nodes.some((n) => (n.type === 'tag' && n.value === 'body') || (n.type === 'class' && n.value === 'wp-admin'));
}

/**
 * Whether a selector already contains the scope class (a class node: `.ewp-admin-ui` does not count).
 *
 * @param {Object} selector postcss-selector-parser selector node.
 * @return {boolean}
 */
function hasScope(selector) {
  let found = false;
  selector.walkClasses((node) => {
    found = found || node.value === SCOPE.slice(1);
  });
  return found;
}

/**
 * Scope one parsed selector in place.
 *
 * @param {Object} selector postcss-selector-parser selector node.
 * @return {void}
 */
function scopeSelector(selector) {
  if (hasScope(selector)) {
    return;
  }
  const first = [];
  for (const node of selector.nodes) {
    if (node.type === 'combinator') {
      break;
    }
    first.push(node);
  }
  if (first.length === 1 && first[0].type === 'pseudo' && first[0].value === ':root') {
    first[0].replaceWith(parser.className({ value: SCOPE.slice(1) }));
    return;
  }
  const where = parser.pseudo({ value: ':where' });
  where.append(parser.selector({ nodes: [parser.className({ value: SCOPE.slice(1) })] }));
  if (targetsBody(first)) {
    selector.insertAfter(first[first.length - 1], where);
    return;
  }
  selector.first.spaces.before = '';
  selector.prepend(parser.combinator({ value: ' ' }));
  selector.prepend(where);
}

/**
 * Scope a selector list string.
 *
 * @param {string} selectors Comma separated selectors.
 * @return {string}
 */
function scopeSelectorList(selectors) {
  return parser((root) => root.each(scopeSelector)).processSync(selectors);
}

/**
 * The plugin.
 *
 * @return {Object} PostCSS plugin.
 */
module.exports = () => ({
  postcssPlugin: 'ewp-scope-selectors',
  Rule(rule) {
    if (rule.parent && rule.parent.type === 'atrule' && /keyframes$/.test(rule.parent.name)) {
      return;
    }
    if (rule.__ewpScoped) {
      return;
    }
    rule.__ewpScoped = true;
    rule.selector = scopeSelectorList(rule.selector);
  },
});
module.exports.postcss = true;
module.exports.scopeSelectorList = scopeSelectorList;
