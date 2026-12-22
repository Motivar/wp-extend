/**
 * Tailwind preset for the Extend WP admin design tokens (names -> `--ewp-*` custom properties).
 *
 * Plugins that style their own admin screens (e.g. Filox) can reuse the same vocabulary:
 *
 *   // tailwind.config.js
 *   module.exports = { presets: [require('../wp-extend/tailwind.admin.preset.js')], prefix: 'ewp-', important: '.ewp-admin' };
 *
 * The variables are defined on `.ewp-admin` by assets/css/admin/tailwind/tokens.css; every default can be
 * overridden through the older `--ewp-ui-*` variables (Filox_Admin_UI sets them from Filox > Settings > Design).
 *
 * @package ExtendWP
 * @since 1.21.0
 */
const v = (name) => `var(--ewp-${name})`;

module.exports = {
  theme: {
    extend: {
      colors: {
        accent: { DEFAULT: v('accent'), hover: v('accent-hover'), tint: v('accent-tint'), line: v('accent-line'), ring: v('accent-ring') },
        'on-accent': v('on-accent'),
        ink: v('ink'),
        text: v('text'),
        muted: v('muted'),
        placeholder: v('placeholder'),
        line: v('line'),
        'field-line': v('field-line'),
        surface: v('surface'),
        page: v('page'),
        soft: v('soft'),
        track: v('track'),
        error: v('error'),
        ok: v('ok'),
      },
      borderRadius: { field: v('radius'), card: v('card-radius') },
      fontFamily: { ui: [v('font')] },
      height: { field: v('field-height') },
      minHeight: { field: v('field-height') },
    },
  },
};
