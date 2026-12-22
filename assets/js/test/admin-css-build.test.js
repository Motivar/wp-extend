/**
 * Build guard + scope guard for the admin CSS bundles (build/css/*.css, tools/admin-css/build.js).
 */
const fs = require('fs');
const path = require('path');
const postcss = require('postcss');
const parser = require('postcss-selector-parser');
const { execFileSync } = require('child_process');
const { LEGACY_ENTRIES, TAILWIND_ENTRY, OUT_DIR, ROOT } = require('../../../tools/admin-css/entries');
const { scopeSelectorList } = require('../../../tools/admin-css/scope-selectors');

const NAMES = [TAILWIND_ENTRY, ...Object.keys(LEGACY_ENTRIES)];

/**
 * Parsed rules (outside keyframes) of a built file.
 *
 * @param {string} name Output name.
 * @return {Object[]} PostCSS rules.
 */
function rulesOf(name) {
  const rules = [];
  postcss.parse(fs.readFileSync(path.join(OUT_DIR, name + '.css'), 'utf8')).walkRules((rule) => {
    if (!(rule.parent && rule.parent.type === 'atrule' && /keyframes$/.test(rule.parent.name))) {
      rules.push(rule);
    }
  });
  return rules;
}

describe('build guard', () => {
  test.each(NAMES)('build/css/%s.css exists and is not empty', (name) => {
    const file = path.join(OUT_DIR, name + '.css');
    expect(fs.existsSync(file)).toBe(true);
    expect(fs.statSync(file).size).toBeGreaterThan(0);
    expect(rulesOf(name).length).toBeGreaterThan(0);
  });

  test('the Tailwind bundle ships the tokens and the ewp-ui components', () => {
    const css = fs.readFileSync(path.join(OUT_DIR, TAILWIND_ENTRY + '.css'), 'utf8');
    expect(css).toContain('--ewp-accent');
    expect(css).toContain('--ewp-ui-accent');
    ['field', 'label', 'help', 'card', 'tag', 'notice', 'toggle', 'repeater', 'table', 'filter-bar', 'modal'].forEach((component) => {
      expect(css).toContain('.ewp-ui-' + component);
    });
    // Buttons are WordPress core (owner rule, 1.22.0): no button component and no rule restyling core buttons.
    expect(css).not.toContain('.ewp-ui-btn');
    const ui = fs.readFileSync(path.join(OUT_DIR, 'ewp-admin-ui.css'), 'utf8').replace(/\.awm-actions \.button \.dashicons\{[^}]*\}/, '');
    expect(ui).not.toMatch(/\.button|\bbutton[,{ ]/);
  });

  test('a rebuilt Tailwind bundle is never empty', () => {
    const script = "require('./tools/admin-css/build').buildTailwind().then((css) => process.stdout.write(String(css.length)))";
    const length = Number(execFileSync('node', ['-e', script], { cwd: ROOT, encoding: 'utf8' }).trim().split('\n').pop());
    expect(length).toBeGreaterThan(500);
  });
});

describe('scope guard', () => {
  test('every rule of the Tailwind bundle sits under .ewp-admin', () => {
    const outside = rulesOf(TAILWIND_ENTRY).filter((rule) => rule.selectors.some((selector) => !/\.ewp-admin(?![\w-])/.test(selector)));
    expect(outside.map((rule) => rule.selector)).toEqual([]);
  });

  test.each(Object.keys(LEGACY_ENTRIES))('the legacy stylesheet %s.css is not rewritten with the scope', (name) => {
    const scoped = rulesOf(name).filter((rule) => /:where\(\.ewp-admin\)/.test(rule.selector));
    expect(scoped.map((rule) => rule.selector)).toEqual([]);
  });

  test.each(['awm-admin-style', 'ewp-tabbed-layout', 'ewp-list-table', 'ewp-import-export', 'ewp-log-viewer', 'awm-modal-field'])('%s.css has no vendor-prefixed twin, IE hack or dead selector', (name) => {
    const { DEAD } = require('../../../tools/admin-css/optimize-lib');
    const offenders = [];
    rulesOf(name).forEach((rule) => {
      rule.selectors.forEach((selector) => DEAD.has(selector) && offenders.push(selector));
      const props = new Set(rule.nodes.filter((n) => n.type === 'decl').map((n) => n.prop));
      rule.walkDecls((d) => {
        const m = /^-(webkit|moz|ms|o)-(.+)$/.exec(d.prop);
        if ((m && props.has(m[2])) || /^(\*|_)/.test(d.prop)) offenders.push(rule.selector + '{' + d.prop);
      });
    });
    expect(offenders).toEqual([]);
  });

  test('no Tailwind utility reuses a class name the legacy stylesheets already style', () => {
    const legacy = new Set();
    Object.keys(LEGACY_ENTRIES).forEach((name) => {
      rulesOf(name).forEach((rule) => parser((root) => root.walkClasses((cls) => legacy.add(cls.value))).processSync(rule.selector));
    });
    const clashes = [];
    rulesOf(TAILWIND_ENTRY).forEach((rule) => parser((root) => root.walkClasses((cls) => {
      if (cls.value !== 'ewp-admin' && legacy.has(cls.value)) clashes.push(cls.value);
    })).processSync(rule.selector));
    expect(clashes).toEqual([]);
  });

  test('Tailwind bundle: no unprefixed utility and no Preflight/base rule', () => {
    const offenders = [];
    rulesOf(TAILWIND_ENTRY).forEach((rule) => {
      parser((root) => root.walkClasses((cls) => {
        if (cls.value !== 'ewp-admin' && !cls.value.startsWith('ewp-')) {
          offenders.push(cls.value);
        }
      })).processSync(rule.selector);
    });
    expect(offenders).toEqual([]);
  });
});

describe('scope-selectors', () => {
  test.each([
    ['.awm-meta-field input', ':where(.ewp-admin) .awm-meta-field input'],
    ['body.ewp-admin-ui .x', 'body.ewp-admin-ui:where(.ewp-admin) .x'],
    ['.wp-admin .awm-form, #a b', '.wp-admin:where(.ewp-admin) .awm-form,:where(.ewp-admin) #a b'],
    [':root', '.ewp-admin'],
    ['.ewp-admin .ewp-flex', '.ewp-admin .ewp-flex'],
  ])('%s', (input, expected) => {
    expect(scopeSelectorList(input)).toBe(expected);
  });

  test('scoping never changes specificity of a legacy selector', () => {
    const specificity = (selector) => {
      let ids = 0; let classes = 0; let tags = 0;
      parser((root) => {
        root.walk((node) => {
          if (node.type === 'id') ids++;
          if (node.type === 'class' || node.type === 'attribute' || (node.type === 'pseudo' && !node.value.startsWith('::') && node.value !== ':where' && !/^:(before|after)$/.test(node.value))) classes++;
          if (node.type === 'tag') tags++;
        });
        // Anything inside :where() counts for nothing.
        root.walk((node) => { if (node.type === 'pseudo' && node.value === ':where') { node.walkClasses(() => { classes--; }); } });
      }).processSync(selector);
      return [ids, classes, tags];
    };
    ['.awm-meta-field input', 'body.ewp-admin-ui #wpbody-content select', '.wp-admin .awm-form .awm-show-content'].forEach((selector) => {
      expect(specificity(scopeSelectorList(selector))).toEqual(specificity(selector));
    });
  });
});
