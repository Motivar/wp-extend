<?php
/**
 * Declares every stylesheet and script Extend WP ships to the Dynamic Asset Loader.
 *
 * Replaces the hand-written wp_register_* / wp_enqueue_* calls: the handles keep their names and sources
 * (add-ons such as Filox enqueue or depend on them), the loader registers them and enqueues the
 * `load` => 'enqueue' ones where they are used (admin: the `screens` key; front end: always or by condition).
 * Inventory of handles, files and screens: docs/admin-styles-inventory.md.
 *
 * @package ExtendWP
 * @since 1.20.0
 */

namespace EWP\Assets;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Asset declarations for the `ewp_register_dynamic_assets` filter.
 */
class Core_Assets
{
    /**
     * Hook the declarations (must run before init priority 1, when the loader collects them).
     *
     * @return void
     */
    public function register()
    {
        add_filter('ewp_register_dynamic_assets', array($this, 'declare_assets'));
        (new Frontend_Styles())->register();
        (new Admin_Scope())->register();
    }

    /**
     * Admin screens (ids, bases, hook suffixes, `*` wildcards) the Extend WP admin assets load on:
     * post, term, user and media edit screens, their list tables, and every plugin/options/tools page.
     *
     * @return string[] Patterns.
     */
    public static function admin_screens()
    {
        // Screen bases first (post.php incl. attachments, edit.php, term.php, edit-tags.php, upload.php), then the
        // user screens by their real ids: user-new.php is `user` (not `user-new`), and the network admin adds a
        // `-network` suffix to profile, user-edit, user (new user) and users. `*_page_*` covers every menu page.
        $screens = array(
            'post', 'edit', 'term', 'edit-tags', 'upload',
            'profile', 'profile-network', 'user-edit', 'user-edit-network', 'user', 'user-network', 'user-new.php',
            'users', 'users-network', 'nav-menus', 'widgets', 'site-editor', '*_page_*',
        );

        /**
         * Filters the admin screens the Extend WP admin assets (styles, global/admin scripts, datepicker) load on.
         *
         * Each pattern is a screen id, screen base or hook suffix; `*` is a wildcard. Return array('*') to load
         * everywhere (the behaviour before 1.20.0), or add the screen of a page that renders Extend WP fields.
         *
         * @since 1.20.0
         *
         * @param string[] $screens Screen patterns.
         */
        return (array) apply_filters('ewp_admin_asset_screens', $screens);
    }

    /**
     * Whether any of the given screen identifiers is one of the admin asset screens.
     *
     * @param string[] $candidates Screen id, base and/or hook suffix.
     * @return bool
     */
    public static function screens_match($candidates)
    {
        return \EWP\DynamicAssets\Asset_Screen_Matcher::matches(self::admin_screens(), array_values($candidates));
    }

    /**
     * The asset declarations.
     *
     * @param array $assets Assets registered so far.
     * @return array Assets with the Extend WP ones added.
     */
    public function declare_assets($assets)
    {
        $screens = self::admin_screens();
        return array_merge(
            $assets,
            $this->style_assets($screens),
            $this->script_assets($screens),
            $this->compat_assets()
        );
    }

    /**
     * Stylesheets: awm-global-style (both sides), awm-admin-style, ewp-admin-tailwind, jquery-ui-awm, ewp-admin-ui.
     *
     * @param string[] $screens Admin screen patterns.
     * @return array
     */
    private function style_assets($screens)
    {
        return array(
            // Enqueue order is the cascade order, kept as before 1.20.0: datepicker theme, admin style, then global style.
            $this->style('jquery-ui-awm', 'assets/css/global/jquery-ui.min.css', 'admin', $screens),
            $this->style('awm-admin-style', 'build/css/awm-admin-style.css', 'admin', $screens),
            // Tailwind admin bundle: `--ewp-*` tokens, `ewp-ui-*` components, `ewp-` utilities (all under `.ewp-admin`).
            // Registered only; enqueued as a dependency of ewp-admin-ui (1.22.0), so it loads on options pages and field screens only.
            $this->style('ewp-admin-tailwind', 'build/css/ewp-admin-tailwind.css', 'admin', $screens, array(), array('load' => 'register')),
            $this->style('awm-global-style', 'assets/css/global/awm-global-style.min.css', 'both', $screens),
            $this->style('ewp-admin-ui', 'build/css/ewp-admin-ui.css', 'admin', array(), array('awm-admin-style', 'ewp-admin-tailwind'), array('condition' => array(\EWP_Admin_UI::class, 'should_load'))),
            // Halves of awm-global-style, see Frontend_Styles. Registered for direct use; the setting swaps the handle's source.
            $this->style('awm-global-functional', 'assets/css/global/awm-global-functional.min.css', 'both', array(), array(), array('load' => 'register')),
            $this->style('awm-global-look', 'assets/css/global/awm-global-look.min.css', 'both', array(), array(), array('load' => 'register')),
            $this->style('ewp-debug', 'assets/css/global/ewp-debug.min.css', 'both', array(), array(), array('load' => 'register')),
        );
    }

    /**
     * Scripts: global/admin scripts, datepicker, delete confirmation, block events, recently seen.
     *
     * @param string[] $screens Admin screen patterns.
     * @return array
     */
    private function script_assets($screens)
    {
        return array(
            array(
                'handle' => 'jquery-ui-datepicker', 'type' => 'script', 'core' => true, 'load' => 'enqueue',
                'context' => 'admin', 'screens' => $screens,
            ),
            $this->script('awm-global-script', 'build/global/awm-global-script.js', 'both', $screens, array(), array(
                'localize_callback' => array(self::class, 'global_localization'),
                'localize_early'    => true,
            )),
            $this->script('awm-admin-script', 'build/admin/awm-admin-script.js', 'admin', $screens, array('awm-global-script')),
            $this->script('awm-dynamic-block-events', 'assets/js/admin/class-dynamic-block-events.js', 'admin', $screens, array(), array('strategy' => 'defer')),
            $this->script('awm-delete-confirmation', 'assets/js/class-delete-confirmation.js', 'admin', array(), array(), array(
                'condition'         => array(self::class, 'is_custom_list_table_page'),
                'localize_callback' => array(self::class, 'delete_confirmation_localization'),
                'strategy'          => 'defer',
            )),
            $this->script('ewp-recently-seen', 'assets/js/public/ewp-recently.js', 'frontend', array(), array(), array(
                'version'           => '0.02',
                'condition'         => array(\EWP_Recently_Seen_UTIL::class, 'should_load'),
                'localize_callback' => array(\EWP_Recently_Seen_UTIL::class, 'script_data'),
                'strategy'          => 'defer',
            )),
        );
    }

    /**
     * Handles that are only registered (lazy module chunks) or kept as aliases for add-ons.
     *
     * `awm-slim-lib-style` / `awm-slim-lib-script` were the Slim Select files before it was bundled into the
     * input module; they stay as source-less aliases so a stylesheet or script that lists them as a
     * dependency (Filox) still prints.
     *
     * @return array
     */
    private function compat_assets()
    {
        $assets = array();
        foreach (array('tinymce', 'repeater', 'forms', 'inputs') as $module) {
            $assets[] = $this->script('awm-' . $module . '-module', 'build/modules/awm-' . $module . '-module.js', 'both', array(), array(), array('load' => 'register'));
        }
        $assets[] = $this->script('awm-slim-lib-script', '', 'both', array(), array('awm-global-script'), array('load' => 'register', 'alias' => true));
        $assets[] = $this->style('awm-slim-lib-style', '', 'both', array(), array(), array('load' => 'register', 'alias' => true));
        return $assets;
    }

    /**
     * One style declaration.
     *
     * @param string   $handle  Handle.
     * @param string   $path    Path relative to the plugin root.
     * @param string   $context 'admin', 'frontend' or 'both'.
     * @param string[] $screens Admin screen patterns (empty = every admin screen).
     * @param string[] $deps    Dependencies.
     * @param array    $extra   Extra keys overriding the defaults.
     * @return array
     */
    private function style($handle, $path, $context, $screens, $deps = array(), $extra = array())
    {
        return array_merge(array(
            'handle'       => $handle,
            'type'         => 'style',
            'src'          => $path === '' ? '' : EWP_PLUGIN_URL . $path,
            'version'      => AWM_ASSET_VERSION,
            'context'      => $context,
            'screens'      => $screens,
            'dependencies' => $deps,
            'load'         => 'enqueue',
        ), $extra);
    }

    /**
     * One script declaration (footer by default).
     *
     * @param string   $handle  Handle.
     * @param string   $path    Path relative to the plugin root.
     * @param string   $context 'admin', 'frontend' or 'both'.
     * @param string[] $screens Admin screen patterns (empty = every admin screen).
     * @param string[] $deps    Dependencies.
     * @param array    $extra   Extra keys overriding the defaults.
     * @return array
     */
    private function script($handle, $path, $context, $screens, $deps = array(), $extra = array())
    {
        return array_merge(array(
            'handle'       => $handle,
            'type'         => 'script',
            'src'          => $path === '' ? '' : EWP_PLUGIN_URL . $path,
            'version'      => AWM_ASSET_VERSION,
            'context'      => $context,
            'screens'      => $screens,
            'dependencies' => $deps,
            'in_footer'    => true,
            'load'         => 'enqueue',
        ), $extra);
    }

    /**
     * Data of the `awmGlobals` object read by awm-global-script.js and add-ons (Filox reads awmGlobals.nonce).
     *
     * @return array `objectName` and `data` for wp_localize_script().
     */
    public static function global_localization()
    {
        /**
         * Filters the AJAX spinner HTML localized to `awmGlobals.spinnerHtml`.
         *
         * @since 1.0.0
         *
         * @param string $spinner_html Spinner markup.
         */
        $spinner_html = apply_filters(
            'awm_spinner_html',
            '<div class="awm-ajax-spinner"><div class="bounce1"></div><div class="bounce2"></div><div class="bounce3"></div></div>'
        );

        return array(
            'objectName' => 'awmGlobals',
            'data'       => array(
                'strings' => array(
                    'placeholderText' => __('Select Value', 'extend-wp'),
                    'noResults'       => __('No results', 'extend-wp'),
                    'searchText'      => __('Search', 'extend-wp'),
                ),
                'url'          => esc_url(home_url()),
                'restUrl'      => esc_url_raw(rest_url()),
                'nonce'        => wp_create_nonce('wp_rest'),
                'buildUrl'     => esc_url(EWP_PLUGIN_URL . 'build/'),
                'wpEditorArgs' => awm_get_wp_editor_args('', '', ''),
                'spinnerHtml'  => $spinner_html,
            ),
        );
    }

    /**
     * Translatable strings of the delete confirmation script.
     *
     * @return array `objectName` and `data` for wp_localize_script().
     */
    public static function delete_confirmation_localization()
    {
        return array(
            'objectName' => 'awmDeleteConfirmationL10n',
            'data'       => array(
                'singleDeleteMessage'    => __('Are you sure you want to delete this item? This action cannot be undone.', 'extend-wp'),
                'bulkDeleteMessage'      => __('Are you sure you want to delete the selected items? This action cannot be undone and will permanently remove all selected data.', 'extend-wp'),
                'noItemsSelectedMessage' => __('Please select at least one item to delete.', 'extend-wp'),
            ),
        );
    }

    /**
     * Whether the current admin request is a custom list table page (or its form page).
     *
     * @return bool
     */
    public static function is_custom_list_table_page()
    {
        $page = isset($_GET['page']) ? sanitize_text_field(wp_unslash($_GET['page'])) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- read-only screen check.
        if (!is_admin() || $page === '') {
            return false;
        }

        /** This filter is documented in includes/classes/class-extend-wp.php (awm_custom_lists_view_filter). */
        $custom_lists = (array) apply_filters('awm_custom_lists_view_filter', array());

        return self::page_in_lists($page, array_keys($custom_lists));
    }

    /**
     * Whether a page slug is one of the list ids or a `{id}_form` page.
     *
     * @param string   $page     Current `page` query value.
     * @param string[] $list_ids Registered custom list ids.
     * @return bool
     */
    public static function page_in_lists($page, array $list_ids)
    {
        foreach ($list_ids as $list_id) {
            if ($page === (string) $list_id || $page === $list_id . '_form') {
                return true;
            }
        }
        return false;
    }
}
