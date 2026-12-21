<?php
/**
 * The "Front-end styles" setting: whether the look half of awm-global-style loads on the front end.
 *
 * awm-global-style.scss is built from the same partials in three files: the full original
 * (`awm-global-style.min.css`), the functional half (show/hide, required asterisk, spinner) and the look
 * half. With the default (load) the full file is served exactly as before; with "don't load" the
 * `awm-global-style` handle serves the functional half only, so nothing depending on the handle breaks.
 *
 * @package ExtendWP
 * @since 1.20.0
 */

namespace EWP\Assets;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Front-end styles switch (setting + `ewp_frontend_styles` filter).
 */
class Frontend_Styles
{
    /** Option holding the Extend WP developer settings. */
    const OPTION = 'ewp_dev_settings';

    /** Key of the setting inside the option: 'load' (default) or 'none'. */
    const SETTING = 'frontend_styles';

    /** Handle of the stylesheet the setting controls. */
    const HANDLE = 'awm-global-style';

    /** Handle of the functional half. */
    const FUNCTIONAL_HANDLE = 'awm-global-functional';

    /**
     * Hook the src swap.
     *
     * @return void
     */
    public function register()
    {
        add_filter('style_loader_src', array($this, 'filter_src'), 10, 2);
    }

    /**
     * Whether the look stylesheet loads, from the stored setting alone (default: load).
     *
     * @param array $options Value of the `ewp_dev_settings` option.
     * @return bool
     */
    public static function setting_loads($options)
    {
        $options = is_array($options) ? $options : array();
        return ($options[self::SETTING] ?? 'load') !== 'none';
    }

    /**
     * Whether the look stylesheet loads for a handle: the setting, then the `ewp_frontend_styles` filter.
     *
     * @param string $handle Stylesheet handle being printed.
     * @return bool
     */
    public static function is_enabled($handle = self::HANDLE)
    {
        $load = self::setting_loads(get_option(self::OPTION, array()));

        /**
         * Filters whether the Extend WP front-end look stylesheet loads (awm-global-style).
         *
         * Returning false keeps only the functional rules (.awm_no_show, tab panels, required
         * asterisk, spinner). Does not affect the admin.
         *
         * @since 1.20.0
         *
         * @param bool   $load   Whether to load the look styles. Default true, or the "Front-end styles" setting.
         * @param string $handle The stylesheet handle ('awm-global-style').
         */
        return (bool) apply_filters('ewp_frontend_styles', $load, $handle);
    }

    /**
     * Serve the functional half in place of the full file when the look is switched off.
     *
     * @param string $src    Stylesheet URL.
     * @param string $handle Stylesheet handle.
     * @return string URL to print.
     */
    public function filter_src($src, $handle)
    {
        if ($handle !== self::HANDLE || is_admin() || self::is_enabled($handle)) {
            return $src;
        }
        return add_query_arg('ver', AWM_ASSET_VERSION, EWP_PLUGIN_URL . 'assets/css/global/awm-global-functional.min.css');
    }
}
