<?php
/**
 * Adds the `ewp-admin` scope class to the admin <body>.
 *
 * Every Extend WP admin stylesheet (build/css/*.css) and every `ewp-` Tailwind utility is scoped under
 * `.ewp-admin` (tailwind.admin.config.js: `important: '.ewp-admin'`; only the Tailwind output is scoped; the legacy rules stay unscoped as before). The class carries no styles of its own, so adding it to every admin screen
 * changes nothing visually; it is added only on the screens the Extend WP admin assets load on (Core_Assets::admin_screens()).
 *
 * @package ExtendWP
 * @since 1.21.0
 */

namespace EWP\Assets;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Body class for the admin scope.
 */
class Admin_Scope
{
    /** Scope class, mirrored by tailwind.admin.config.js and tools/admin-css/scope-selectors.js. */
    const BODY_CLASS = 'ewp-admin';

    /**
     * Hook the body class.
     *
     * @return void
     */
    public function register()
    {
        add_filter('admin_body_class', array($this, 'body_class'));
    }

    /**
     * Append the scope class to the admin body classes, on the screens the Extend WP admin assets load on only.
     *
     * @param string $classes Space separated body classes (WordPress passes a string).
     * @return string
     */
    public function body_class($classes)
    {
        if (!self::is_scoped_screen()) {
            return (string) $classes;
        }
        return self::add_class((string) $classes);
    }

    /**
     * Whether the current admin screen is one of Core_Assets::admin_screens() (screen id, base or hook suffix).
     *
     * @return bool
     */
    public static function is_scoped_screen()
    {
        global $hook_suffix;
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        $candidates = array_filter(array(
            isset($hook_suffix) ? (string) $hook_suffix : '',
            $screen ? (string) $screen->id : '',
            $screen ? (string) $screen->base : '',
        ));
        return Core_Assets::screens_match($candidates);
    }

    /**
     * Add the scope class to a class string once.
     *
     * @param string $classes Space separated classes.
     * @return string
     */
    public static function add_class($classes)
    {
        $list = preg_split('/\s+/', trim($classes), -1, PREG_SPLIT_NO_EMPTY);
        if (in_array(self::BODY_CLASS, $list, true)) {
            return $classes;
        }
        return trim($classes) === '' ? self::BODY_CLASS : $classes . ' ' . self::BODY_CLASS;
    }
}
