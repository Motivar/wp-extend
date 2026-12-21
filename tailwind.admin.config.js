/**
 * Tailwind 3.4 configuration for the Extend WP admin bundle (build/css/ewp-admin-tailwind.css).
 *
 * - `prefix: 'ewp-'`: every utility is `ewp-*`, so none clashes with WordPress core or add-on classes.
 * - `important: '.ewp-admin'`: every utility is scoped under the body class added to every admin screen
 *   (`EWP\Assets\Admin_Scope`).
 * - Preflight is off: no reset leaks into WordPress admin.
 * - Content: only templates/admin-ui/ (see below), so no legacy class name can become a utility by accident.
 * - Tokens come from tailwind.admin.preset.js (the same file add-ons can reuse).
 *
 * Built by tools/build-admin-css.js (part of `npm run build`).
 *
 * @package ExtendWP
 * @since 1.21.0
 */
module.exports = {
  presets: [require('./tailwind.admin.preset.js')],
  prefix: 'ewp-',
  important: '.ewp-admin',
  corePlugins: { preflight: false },
  // Utilities are generated only from templates/admin-ui/: scanning the whole plugin would turn existing class
  // names such as `ewp-block` or `ewp-filter` into utilities and change today's look. Opt in by placing markup there.
  content: ['./templates/admin-ui/**/*.php'],
  // The `ewp-ui-*` components are always emitted (they are not found in any markup yet).
  safelist: [{ pattern: /^ewp-ui-/ }],
};
