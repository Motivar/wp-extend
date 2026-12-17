<?php
if (!defined('ABSPATH')) {
    exit;
}


class AWM_Meta
{
    public static $ewp_post_boxes = false;
    public static $ewp_term_boxes = false;
    public static $ewp_user_boxes = false;
    public static $ewp_options = false;

    /**
     * Boot the plugin: define the jQuery-load flag and register early hooks and assets.
     *
     * @return void
     */
    public function init()
    {
        /**
         * Filters whether the jQuery UI datepicker script and style are enqueued (`AWM_JQUERY_LOAD`).
         *
         * @since 1.0.0
         *
         * @param bool $load Whether to enqueue the jQuery UI datepicker assets. Default true.
         */
        define('AWM_JQUERY_LOAD', apply_filters('awm_jquery_load_filter', true));

        // Register modal field assets early (before Dynamic Asset Loader collects at init priority 1)
        add_filter('ewp_register_dynamic_assets', array($this, 'register_modal_field_assets'));
        add_filter('ewp_register_dynamic_assets', array($this, 'register_calendar_assets'));
        add_filter('ewp_register_dynamic_assets', array($this, 'register_content_form_assets'));

        add_action('init', array($this, 'awm_init'), 10);
        add_action('wp_enqueue_scripts', array($this, 'enqueue_styles_script'), 10);
        add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_styles_scripts'), 10);
        add_action('add_meta_boxes', array($this, 'awm_add_post_meta_boxes'), 10, 2);
        add_action('admin_init', array($this, 'awm_admin_post_columns'), 10);
        add_action('admin_menu', array($this, 'awm_admin_terms_columns'), 10);
        add_action('admin_menu', array($this, 'awm_admin_user_columns'), 10);
        add_action('admin_init', array($this, 'awm_add_term_meta_boxes'), 10);
        add_action('admin_init', array($this, 'awm_add_user_meta_boxes'), 10);
        add_action('admin_menu', array($this, 'awm_add_options_page'), 10);
        add_action('admin_init', array($this, 'awm_register_option_settings'), 10);
        add_action('restrict_manage_posts', array($this, 'awm_add_restrict_posts_form'), 10);
        add_filter('pre_get_posts', array($this, 'awm_pre_get_posts'), 10);
        add_action(
            'save_post',
            function ($post_id) {
                if ((!wp_is_post_revision($post_id) && 'auto-draft' != get_post_status($post_id) && 'trash' != get_post_status($post_id))) {
                    EWP_Meta_Save_Guard::save('post', $post_id, get_post_type($post_id));
                }
            },
            100
        );

        add_action('profile_update', 'awm_profile_update', 10, 10);
        add_action('user_register', 'awm_profile_update', 10, 10);
        /**
         * Save the AWM user fields posted with a profile or new-user form.
         *
         * @param int $user_id Required. ID of the user being saved.
         * @return void
         */
        function awm_profile_update($user_id)
        {
            EWP_Meta_Save_Guard::save('user', $user_id);
        }

        add_action(
            'edit_term',
            function ($term_id, $tt_id, $taxonomy) {
                EWP_Meta_Save_Guard::save('term', $term_id, (string) $taxonomy);
            },
            100,
            3
        );

        add_action(
            'create_term',
            function ($term_id, $tt_id, $taxonomy) {
                EWP_Meta_Save_Guard::save('term', $term_id, (string) $taxonomy);
            },
            100,
            3
        );
        add_action('rest_api_init', array($this, 'awm_dynamic_routes'), 10);
    }

    /**
     * Register REST routes declared by options boxes through their `rest` key.
     *
     * Each entry is an AWM_Dynamic_API endpoint definition. Since 1.5.0 a
     * definition without `permission_callback` requires `manage_options`
     * (filterable via `ewp_dynamic_api_default_permission`); pass
     * `'public' => true` for a deliberately anonymous route.
     *
     * @return bool
     */
    public function awm_dynamic_routes()
    {
        if (empty($this->options_boxes())) {
            return true;
        }
        $options_with_endpoint = array();
        foreach ($this->options_boxes() as $option_box => $option_data) {
            if (isset($option_data['rest'])) {
                $options_with_endpoint[$option_box] = $option_data['rest'];
            }
        }
        $d_api = new AWM_Dynamic_API($options_with_endpoint);
        $d_api->register_routes();
    }


    /**
     * Register admin list columns, and sortable columns, for post-type meta fields flagged `admin_list`.
     *
     * Runs only on edit.php for the post type in the request; a no-op elsewhere.
     *
     * @return void
     */
    public function awm_admin_post_columns()
    {
        global $pagenow;

        switch ($pagenow) {
            case 'edit.php':
                $metaBoxes = $this->meta_boxes();
                if (!empty($metaBoxes)) {
                    foreach ($metaBoxes as $metaBoxKey => $metaBoxData) {
                        $metaBoxData['library'] = awm_callback_library(awm_callback_library_options($metaBoxData), $metaBoxKey);
                        if (!empty($metaBoxData['library'])) {
                            foreach ($metaBoxData['library'] as $meta => $data) {
                                if (isset($data['admin_list']) && $data['admin_list']) {
                                    $data['key'] = $meta;
                                    foreach ((array) ($metaBoxData['postTypes'] ?? array()) as $postType) {
                                        if (isset($_GET['post_type']) && $_GET['post_type'] == $postType) {
                                            /*add post columns*/
                                            add_filter('manage_' . $postType . '_posts_columns', function ($columns) use ($data) {
                                                $columns[$data['key']] = $data['label'];
                                                return $columns;
                                            }, 10, 1);
                                            /*add the value of the post columns*/
                                            add_action('manage_' . $postType . '_posts_custom_column', function ($column) use ($data) {
                                                global $post;
                                                if ($data['key'] == $column) {
                                                    echo wp_kses_post(awm_display_meta_value($data['key'], $data, $post->ID, '', 'post_type'));
                                                }
                                            }, 10, 1);
                                            /*add the sortables*/
                                            if (isset($data['sortable']) && $data['sortable']) {
                                                add_filter('manage_edit-' . $postType . '_sortable_columns', function ($columns) use ($data) {
                                                    $columns[$data['key']] = $data['key'] . '_ewp_sort_by_' . $data['sortable'];
                                                    return $columns;
                                                }, 10, 1);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                break;
            default:
                break;
        }
    }





    /**
     * admin enqueue scripts and styles
     */
    public function admin_enqueue_styles_scripts()
    {
        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_style('jquery-ui-awm');
        wp_enqueue_style('awm-admin-style');
        wp_enqueue_style('awm-global-style');
        wp_enqueue_script('awm-global-script');
        wp_enqueue_script('awm-admin-script');
        wp_enqueue_script('awm-dynamic-block-events');


        // Only load delete confirmation script when custom list tables are active
        if ($this->is_custom_list_table_page()) {
            wp_enqueue_script('awm-delete-confirmation');
            
            // Localize script with translatable strings
            wp_localize_script(
                'awm-delete-confirmation',
                'awmDeleteConfirmationL10n',
                array(
                    'singleDeleteMessage' => __('Are you sure you want to delete this item? This action cannot be undone.', 'extend-wp'),
                    'bulkDeleteMessage' => __('Are you sure you want to delete the selected items? This action cannot be undone and will permanently remove all selected data.', 'extend-wp'),
                    'noItemsSelectedMessage' => __('Please select at least one item to delete.', 'extend-wp')
                )
            );
        }
    }

    /**
     * enquee scripts and styles
     */
    public function enqueue_styles_script()
    {
        // The datepicker is no longer enqueued here: register_calendar_assets() hands it to the
        // Dynamic Asset Loader, which loads it only when a .awm_cl_date field is in the DOM.
        wp_enqueue_style('awm-global-style');
        wp_enqueue_script('awm-global-script');
    }

    /**
     * Check if current admin page is a custom list table page
     * 
     * @return bool True if on a custom list table page, false otherwise
     */
    private function is_custom_list_table_page()
    {
        // Check if we're in admin area
        if (!is_admin()) {
            return false;
        }

        // Get current page parameter
        $current_page = isset($_GET['page']) ? sanitize_text_field($_GET['page']) : '';
        
        if (empty($current_page)) {
            return false;
        }

        // Get all registered custom lists
        /**
         * Filters the registered custom list views (custom content list table pages).
         *
         * @since 1.0.0
         *
         * @param array $custom_lists Custom list definitions keyed by page slug. Default empty array.
         */
        $custom_lists = apply_filters('awm_custom_lists_view_filter', array());
        
        if (empty($custom_lists)) {
            return false;
        }

        // Check if current page matches any custom list ID or form page
        foreach ($custom_lists as $list_id => $list_config) {
            // Check for main list page or form page (list_id + '_form')
            if ($current_page === $list_id || $current_page === $list_id . '_form') {
                return true;
            }
        }

        return false;
    }

    /**
     * init function
     */
    public function awm_init()
    {

        $this->register_script_styles();
        $this->add_nonce_action();
    }




    /**
     * private function add awm save action
     */
    private function add_nonce_action()
    {
        if (isset($_REQUEST['awm_form_nonce_field'])) {
            /**
             * Fires when a request carries the Extend WP form nonce field (`awm_form_nonce_field`).
             *
             * @since 1.0.0
             */
            do_action('awm_form_action');
        }
    }

    /**
     * register scripts and styles
     */
    private function register_script_styles()
    {
        $version = AWM_ASSET_VERSION;
        wp_register_style('awm-global-style', EWP_PLUGIN_URL . 'assets/css/global/awm-global-style.min.css', false, $version);
        wp_register_style('awm-admin-style', EWP_PLUGIN_URL . 'assets/css/admin/awm-admin-style.min.css', false, $version);

        wp_register_script('awm-global-script', EWP_PLUGIN_URL . 'build/global/awm-global-script.js', array(), $version, true);

        // Get wp_editor args for JavaScript use
        $wp_editor_args = awm_get_wp_editor_args('', '', '');

        // Spinner HTML template - filterable for customization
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

        wp_localize_script('awm-global-script', 'awmGlobals', array(
            'strings' => array(
                'placeholderText' => __('Select Value', 'extend-wp'), 
                'noResults' => __('No results', 'extend-wp'), 
                'searchText' => __('Search', 'extend-wp')
            ), 
            'url' => esc_url(home_url()),
            'nonce' => wp_create_nonce('wp_rest'),
            'buildUrl' => esc_url(EWP_PLUGIN_URL . 'build/'),
            'wpEditorArgs' => $wp_editor_args,
            'spinnerHtml' => $spinner_html
        ));

        // Register module scripts for lazy loading (bundled via webpack)
        wp_register_script('awm-tinymce-module', EWP_PLUGIN_URL . 'build/modules/awm-tinymce-module.js', array(), $version, true);
        wp_register_script('awm-repeater-module', EWP_PLUGIN_URL . 'build/modules/awm-repeater-module.js', array(), $version, true);
        wp_register_script('awm-forms-module', EWP_PLUGIN_URL . 'build/modules/awm-forms-module.js', array(), $version, true);
        wp_register_script('awm-inputs-module', EWP_PLUGIN_URL . 'build/modules/awm-inputs-module.js', array(), $version, true);

        wp_register_script('awm-admin-script', EWP_PLUGIN_URL . 'build/admin/awm-admin-script.js', array('awm-global-script'), $version, true);
        wp_register_style('jquery-ui-awm', EWP_PLUGIN_URL . 'assets/css/global/jquery-ui.min.css');
        // Enqueue delete confirmation script for admin pages
        wp_register_script(
            'awm-delete-confirmation',
            EWP_PLUGIN_URL . '/assets/js/class-delete-confirmation.js',
            array(), // No dependencies - pure vanilla JS
            $version,
            true // Load in footer
        );
        // Register dynamic block events handler for admin area
        wp_register_script(
            'awm-dynamic-block-events',
            EWP_PLUGIN_URL . '/assets/js/admin/class-dynamic-block-events.js',
            array(), // No dependencies - pure vanilla JS
            $version,
            true // Load in footer
        );
    }

    /**
     * Register custom content screen assets for the Dynamic Asset Loader: the
     * edit form's postbox module (#ewp-content-form) and the legacy list
     * table's filter-bar style (.ewp-list-filters), each loaded only where
     * its element is on the page.
     *
     * @param array $assets Registered assets.
     * @return array Assets with the content screen entries added.
     * @since 1.14.0
     */
    public function register_content_form_assets($assets)
    {
        $assets[] = array(
            'handle'       => 'ewp-content-form-postboxes',
            'selector'     => '#ewp-content-form',
            'type'         => 'script',
            'src'          => EWP_PLUGIN_URL . 'build/modules/ewp-content-form-postboxes.js',
            'version'      => defined('AWM_ASSET_VERSION') ? AWM_ASSET_VERSION : '1.0.0',
            'context'      => 'admin',
            'dependencies' => array('postbox'),
            'in_footer'    => true,
        );
        // Tabbed edit layout (docs/tabbed-layout.md): section cards saved through REST, and their stylesheet.
        $assets[] = array(
            'handle'    => 'ewp-tabbed-layout',
            'selector'  => '.ewp-layout',
            'type'      => 'script',
            'src'       => EWP_PLUGIN_URL . 'build/modules/ewp-tabbed-layout.js',
            'version'   => defined('AWM_ASSET_VERSION') ? AWM_ASSET_VERSION : '1.0.0',
            'context'   => 'admin',
            'in_footer' => true,
        );
        $assets[] = array(
            'handle'   => 'ewp-tabbed-layout-style',
            'selector' => '.ewp-layout',
            'type'     => 'style',
            'src'      => EWP_PLUGIN_URL . 'assets/css/admin/ewp-tabbed-layout.min.css',
            'version'  => defined('AWM_ASSET_VERSION') ? AWM_ASSET_VERSION : '1.0.0',
            'context'  => 'admin',
        );
        // Legacy list table: the restrict filters inline with the Filter button.
        $assets[] = array(
            'handle'   => 'ewp-list-table',
            'selector' => '.ewp-list-filters',
            'type'     => 'style',
            'src'      => EWP_PLUGIN_URL . 'assets/css/admin/ewp-list-table.min.css',
            'version'  => defined('AWM_ASSET_VERSION') ? AWM_ASSET_VERSION : '1.0.0',
            'context'  => 'admin',
        );
        return $assets;
    }

    /**
     * Register the calendar assets with the Dynamic Asset Loader.
     *
     * On the front end jQuery UI core, the datepicker and its stylesheet are loaded only when a
     * `.awm_cl_date` field exists (the admin still enqueues the datepicker itself). The `awm-calendar`
     * script then initialises the fields. Skipped on the front end when `AWM_JQUERY_LOAD` is false.
     *
     * @since 1.15.0
     *
     * @param array $assets Registered assets array.
     * @return array Modified assets array.
     */
    public function register_calendar_assets($assets)
    {
        $selector = '.awm_cl_date';

        if (AWM_JQUERY_LOAD) {
            $assets[] = array(
                'handle'       => 'jquery-ui-core',
                'selector'     => $selector,
                'type'         => 'script',
                'src'          => self::core_script_src('jquery-ui-core'),
                'version'      => self::core_script_version('jquery-ui-core'),
                'context'      => 'frontend',
                'dependencies' => array('jquery'),
            );
            $assets[] = array(
                'handle'       => 'jquery-ui-datepicker',
                'selector'     => $selector,
                'type'         => 'script',
                'src'          => self::core_script_src('jquery-ui-datepicker'),
                'version'      => self::core_script_version('jquery-ui-datepicker'),
                'context'      => 'frontend',
                'dependencies' => array('jquery-ui-core'),
            );
            $assets[] = array(
                'handle'   => 'jquery-ui-awm',
                'selector' => $selector,
                'type'     => 'style',
                'src'      => EWP_PLUGIN_URL . 'assets/css/global/jquery-ui.min.css',
                'version'  => AWM_ASSET_VERSION,
                'context'  => 'frontend',
            );
        }

        $assets[] = array(
            'handle'       => 'awm-calendar',
            'selector'     => $selector,
            'type'         => 'script',
            'src'          => EWP_PLUGIN_URL . 'build/modules/awm-calendar.js',
            'version'      => AWM_ASSET_VERSION,
            'context'      => 'both',
            'dependencies' => array('jquery-ui-datepicker'),
            'localize'     => array(
                'objectName' => 'awmCalendar',
                'data'       => array('regional' => self::datepicker_regional()),
            ),
        );

        return $assets;
    }

    /**
     * Absolute URL of a script WordPress core registered.
     *
     * @param string $handle Registered script handle.
     * @return string Script URL, or an empty string when the handle is not registered.
     */
    private static function core_script_src($handle)
    {
        $script = wp_scripts()->registered[$handle] ?? null;
        if (!$script || !$script->src) {
            return '';
        }
        return preg_match('|^(https?:)?//|', $script->src) ? $script->src : wp_scripts()->base_url . $script->src;
    }

    /**
     * Version of a script WordPress core registered.
     *
     * @param string $handle Registered script handle.
     * @return string Version string (the WordPress version when the script has none).
     */
    private static function core_script_version($handle)
    {
        $script = wp_scripts()->registered[$handle] ?? null;
        return ($script && $script->ver) ? (string) $script->ver : get_bloginfo('version');
    }

    /**
     * Localized datepicker defaults (month and day names, first day), as core's
     * wp_localize_jquery_ui_datepicker() builds them for an enqueued datepicker.
     *
     * @return array Options for `$.datepicker.setDefaults()`.
     */
    private static function datepicker_regional()
    {
        global $wp_locale;

        return array(
            'closeText'       => __('Close', 'extend-wp'),
            'currentText'     => __('Today', 'extend-wp'),
            'monthNames'      => array_values($wp_locale->month),
            'monthNamesShort' => array_values($wp_locale->month_abbrev),
            'nextText'        => __('Next', 'extend-wp'),
            'prevText'        => __('Previous', 'extend-wp'),
            'dayNames'        => array_values($wp_locale->weekday),
            'dayNamesShort'   => array_values($wp_locale->weekday_abbrev),
            'dayNamesMin'     => array_values($wp_locale->weekday_initial),
            'firstDay'        => (int) get_option('start_of_week'),
            'isRTL'           => (bool) $wp_locale->is_rtl(),
        );
    }

    /**
     * Register AWM Modal Field assets for Dynamic Asset Loader
     * 
     * Loads JS/CSS only when .awm-modal-trigger exists on the page.
     * 
     * @param array $assets Registered assets array
     * @return array Modified assets array
     * @since 1.2.0
     */
    public function register_modal_field_assets($assets)
    {
        $version = '1.1.0';

        // AWM Modal Field — JavaScript
        $assets[] = array(
            'handle'       => 'awm-modal-field',
            'selector'     => '.awm-modal-trigger',
            'type'         => 'script',
            'src'          => EWP_PLUGIN_URL . 'assets/js/admin/class-awm-modal-field.js',
            'version'      => $version,
            'context'      => 'admin',
            'dependencies' => array(),
            'in_footer'    => true,
            'localize'     => array(
                'objectName' => 'awmModalField',
                'data'       => array(
                    'restUrl' => rest_url('extend-wp/v1/'),
                    'nonce'   => wp_create_nonce('wp_rest'),
                    'strings' => array(
                        'save'    => __('Save', 'extend-wp'),
                        'cancel'  => __('Cancel', 'extend-wp'),
                        'saving'  => __('Saving…', 'extend-wp'),
                        'loading' => __('Loading…', 'extend-wp'),
                        'error'   => __('Error saving data', 'extend-wp'),
                        'edit'    => __('Edit', 'extend-wp'),
                    ),
                ),
            ),
        );

        // AWM Modal Field — CSS
        $assets[] = array(
            'handle'   => 'awm-modal-field-style',
            'selector' => '.awm-modal-trigger',
            'type'     => 'style',
            'src'      => EWP_PLUGIN_URL . 'assets/css/admin/awm-modal-field.css',
            'version'  => $version,
            'context'  => 'admin',
        );

        // Object ID Filter — CSS (JS is dynamically imported by awm-global-script.js
        // so SlimSelect can be webpack-bundled into the chunk).
        $assets[] = array(
            'handle'   => 'awm-object-id-filter-style',
            'selector' => '.awm-object-id-filter-wrap',
            'type'     => 'style',
            'src'      => EWP_PLUGIN_URL . 'assets/css/admin/awm-object-id-filter.css',
            'version'  => defined('AWM_ASSET_VERSION') ? AWM_ASSET_VERSION : $version,
            'context'  => 'admin',
        );

        return $assets;
    }


    /**
     * this function is responsible for the admin pre get posts based on the awm restrict manage posts
     */
    public function awm_pre_get_posts($query)
    {
        global $pagenow;

        if (!is_admin()) {
            return;
        }

        if (isset($_REQUEST['awm_restict_post_list']) && !empty($_REQUEST['awm_restict_post_list'])) {
            $lists = $_REQUEST['awm_restict_post_list'];
            $registered = $this->restrict_post_forms();
            if ($query->is_main_query() && is_admin() && $pagenow == 'edit.php') {
                foreach ($lists as $list) {
                    if (isset($registered[$list])) {
                        if (isset($registered[$list]['callback']) && function_exists($registered[$list]['callback'])) {
                            $query = call_user_func_array($registered[$list]['callback'], array($query));
                        }
                    }
                }
            }
        }


        /*check order by*/
        $orderby = $query->get('orderby') ?: '';

        if ($orderby != '' &&  !is_array($orderby) && strpos($orderby, '_ewp_sort_by_') !== false) {
            $awm_info = explode('_ewp_sort_by_', $orderby);
            $meta = $awm_info[0];
            $type = $awm_info[1];
            $query->set('meta_key', $meta);
            $query->set('orderby', $type);
        }

        return $query;
    }

    /**
     * 
     */


    /**
     * get all the registered options pages
     *
     * @return array
     */
    public function options_boxes()
    {
        if (self::$ewp_options !== false) {
            return self::$ewp_options;
        }
        /**
         * Filters the options pages (settings screens) and their field libraries.
         *
         * @since 1.0.0
         *
         * @param array $optionsPages Options page definitions keyed by page slug. Default empty array.
         */
        $optionsPages = apply_filters('awm_add_options_boxes_filter', array());
        /**
         * sort settings by order
         */
        if (!empty($optionsPages)) {
            uasort($optionsPages, function ($a, $b) {
                $first = isset($a['order']) ? $a['order'] : 100;
                $second = isset($b['order']) ? $b['order'] : 100;
                return $first - $second;
            });
        }


        self::$ewp_options = $optionsPages;

        return $optionsPages;
    }


    /**
     * Get post types for this meta box.
     *
     * @return array
     */
    public function meta_boxes()
    {


        if (self::$ewp_post_boxes !== false) {
            return self::$ewp_post_boxes;
        }
        /**
         * Filters the post meta box definitions and their field libraries.
         *
         * @since 1.0.0
         *
         * @param array $metaBoxes Meta box definitions keyed by box ID. Default empty array.
         * @param int   $context   Internal context flag. Always 1.
         */
        $metaBoxes = apply_filters('awm_add_meta_boxes_filter', array(), 1);
        /**
         * sort settings by order
         */
        uasort($metaBoxes, function ($a, $b) {
            $first = isset($a['order']) ? $a['order'] : 100;
            $second = isset($b['order']) ? $b['order'] : 100;
            return $first - $second;
        });
        self::$ewp_post_boxes = $metaBoxes;

        return $metaBoxes;
    }

    /**
     * Get post types for this meta box.
     *
     * @return array
     */
    public function term_meta_boxes()
    {
        if (self::$ewp_term_boxes !== false) {
            return self::$ewp_term_boxes;
        }
        /**
         * Filters the term (taxonomy) meta box definitions and their field libraries.
         *
         * @since 1.0.0
         *
         * @param array $boxes Term meta box definitions keyed by box ID. Default empty array.
         */
        $boxes = apply_filters('awm_add_term_meta_boxes_filter', array());
        uasort($boxes, function ($a, $b) {
            $first = isset($a['order']) ? $a['order'] : 100;
            $second = isset($b['order']) ? $b['order'] : 100;
            return $first - $second;
        });
        self::$ewp_term_boxes = $boxes;
        return $boxes;
    }

    /**
     * get all the restict post forms
     */
    protected function restrict_post_forms()
    {
        /**
         * Filters the admin list restrict (filter) forms shown above post list tables.
         *
         * @since 1.0.0
         *
         * @param array $restrict_forms Restrict form definitions keyed by form ID. Default empty array.
         */
        $restrict_forms = apply_filters('awm_restrict_post_boxes_filter', array());
        /**
         * sort settings by order
         */

        uasort($restrict_forms, function ($a, $b) {
            $first = isset($a['order']) ? $a['order'] : 100;
            $second = isset($b['order']) ? $b['order'] : 100;
            return $first - $second;
        });

        return $restrict_forms;
    }


    /**
     * get all the forms added to certain post types via awm
     */
    public function awm_add_restrict_posts_form()
    {
        $restrict_post_forms = $this->restrict_post_forms();
        if (!empty($restrict_post_forms)) {

            $post_type = isset($_GET['post_type']) ? $_GET['post_type'] : 'post';

            foreach ($restrict_post_forms as $optionKey => $optionData) {
                if (in_array($post_type, (array) ($optionData['postTypes'] ?? array())) && !empty($optionData['library'])) {
                    $library = array();
                    foreach ($optionData['library'] as $key => $data) {
                        $library[$key] = $data;
                        $library[$key]['exclude_meta'] = true;
                    }
                    $library['awm-id'] = $optionKey;
                    $library['awm_restict_post_list[]'] = array('case' => 'input', 'type' => 'hidden', 'exclude_meta' => true, 'attributes' => array('value' => $optionKey));

                    echo awm_show_content($library, 0, 'restrict_manage_posts'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside awm_show_content().
                }
            }
        }
    }

    /**
     * register settings for the options
     */
    public function awm_register_option_settings()
    {
        $optionsPages = $this->options_boxes();
        if (!empty($optionsPages)) {
            // Get current user roles
            $current_user = wp_get_current_user();
            $user_roles = $current_user->roles;

            foreach ($optionsPages as $optionKey => $optionData) {
                if ((isset($optionData['library']) && !empty($optionData['library'])) || (isset($optionData['callback']) && !empty($optionData['callback']))) {
                    $args = array();
                    $options = awm_callback_library(awm_callback_library_options($optionData), $optionKey);

                    if (!isset($optionData['disable_register']) || !$optionData['disable_register']) {
                        // Check role-based visibility for individual fields within options
                        if (!in_array('administrator', $user_roles)) {
                            foreach ($options as $fieldKey => $fieldData) {
                                if (isset($fieldData['not_visible_by']) && !empty($fieldData['not_visible_by'])) {
                                    $fieldData['not_visible_by'] = is_array($fieldData['not_visible_by']) ? $fieldData['not_visible_by'] : array($fieldData['not_visible_by']);
                                    $matching_roles = array_intersect($user_roles, $fieldData['not_visible_by']);

                                    if (!empty($matching_roles)) {
                                        unset($options[$fieldKey]);
                                        continue;
                                    }
                                }
                                if (isset($fieldData['not_editable_by']) && !empty($fieldData['not_editable_by'])) {
                                    $fieldData['not_editable_by'] = is_array($fieldData['not_editable_by']) ? $fieldData['not_editable_by'] : array($fieldData['not_editable_by']);
                                    $matching_roles = array_intersect($user_roles, $fieldData['not_editable_by']);
                                    // Not registered, so options.php cannot write it for this role (it renders read-only elsewhere).
                                    if (!empty($matching_roles)) {
                                        unset($options[$fieldKey]);
                                    }
                                }
                            }
                        }

                        foreach ($options as $key => $data) {
                            // Skip registering awm_modal fields - they save via REST API only
                            if (isset($data['case']) && $data['case'] === 'awm_modal') {
                                continue;
                            }
                            // Auto-translated fields are not rendered in a secondary WPML language;
                            // registering them would make options.php save them as null and wipe the value.
                            if (function_exists('awm_field_hidden_in_current_language') && awm_field_hidden_in_current_language($data)) {
                                continue;
                            }
                            register_setting($optionKey, $key, $args);
                        }
                        // options.php checks this capability; it must match the page's own (was always edit_posts before 1.10.0).
                        $page_cap = !empty($optionData['cap']) ? $optionData['cap'] : 'manage_options';
                        add_filter('option_page_capability_' . $optionKey, function () use ($page_cap) {
                            return $page_cap;
                        });
                    }
                }
            }
        }
    }

    /**
     * add options pages
     */
    public function awm_add_options_page()
    {
        global $pagenow; // Get the current page in the WordPress admin area.

        // Retrieve the options pages array (defined elsewhere in your class).
        $optionsPages = $this->options_boxes();

        // Check if there are options pages to add.
        if (!empty($optionsPages)) {
            // Iterate through each option page and configure its settings.
            foreach ($optionsPages as $optionKey => $optionData) {
                $optionData['id'] = $optionKey; // Assign the key as the ID for the option page.

                // Define settings for the options page.
                $parent = isset($optionData['parent']) ? $optionData['parent'] : 'options-general.php'; // Parent menu (default: Options menu).
                $icon = isset($optionData['icon']) ? $optionData['icon'] : ''; // Menu icon (used for top-level menus).
                $cap = (isset($optionData['cap']) && !empty($optionData['cap'])) ? $optionData['cap'] : 'manage_options'; // Capability required to access this page.
                $callback = isset($optionData['ext_callback']) ? $optionData['ext_callback'] : 'awm_options_callback'; // Callback function to render the page.

                global $awm_settings; // Set global settings for access in callbacks.
                $awm_settings = $optionData;

                // Add the submenu or top-level menu based on the parent setting.
                if ($parent) {
                    // Add a submenu under the specified parent menu.
                    add_submenu_page(
                        $parent,
                        ucwords($optionData['title']), // Page title (displayed in the browser tab).
                        ucwords($optionData['title']), // Menu title (displayed in the admin menu).
                        $cap,                          // Capability required to access this page.
                        $optionKey,                    // Unique slug for the menu page.
                        $callback                      // Function to render the page content.
                    );
                    continue; // Skip to the next iteration for submenu items.
                }

                // Add a top-level menu if no parent is specified.
                add_menu_page(
                    ucwords($optionData['title']), // Page title.
                    ucwords($optionData['title']), // Menu title.
                    $cap,                          // Capability.
                    $optionKey,                    // Unique slug.
                    $callback,                     // Function to render the content.
                    $icon                          // Icon for the top-level menu.
                );
            }
        }
    }



    /**
     * Register admin list columns for term meta fields flagged `admin_list`.
     *
     * Runs only on edit-tags.php for the taxonomy in the request; a no-op elsewhere.
     *
     * @return void
     */
    public function awm_admin_terms_columns()
    {
        global $pagenow;

        if ($pagenow === 'edit-tags.php') {
            $metaBoxes = $this->term_meta_boxes();

            if (!empty($metaBoxes)) {
                foreach ($metaBoxes as $metaBoxKey => $metaBoxData) {
                    $metaBoxData['library'] = awm_callback_library(awm_callback_library_options($metaBoxData), $metaBoxKey);

                    if (!empty($metaBoxData['library'])) {
                        foreach ($metaBoxData['library'] as $meta => $data) {
                            if (isset($data['admin_list']) && $data['admin_list']) {
                                $data['key'] = $meta;

                                foreach ($metaBoxData['taxonomies'] as $taxonomy) {
                                    if (isset($_GET['taxonomy']) && $_GET['taxonomy'] === $taxonomy) {
                                        /* Add term columns */
                                        add_filter('manage_edit-' . $taxonomy . '_columns', function ($columns) use ($data) {
                                            $columns[$data['key']] = $data['label'];
                                            return $columns;
                                        });

                                        /* Display term column values */
                                        add_filter('manage_' . $taxonomy . '_custom_column', function ($content, $column, $term_id) use ($data) {
                                            if ($data['key'] === $column) {
                                                return awm_display_meta_value($data['key'], $data, $term_id, '', 'term');
                                            }
                                            return $content;
                                        }, 10, 3);

                                        /* Add sortable term columns */
                                        if (isset($data['sortable']) && $data['sortable']) {
                                            add_filter('manage_edit-' . $taxonomy . '_sortable_columns', function ($columns) use ($data) {
                                                $columns[$data['key']] = $data['key'] . '_ewp_sort_by_' . $data['sortable'];
                                                return $columns;
                                            });
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }


    /**
     * Render an Extend WP field box in a screen's layout, with its save
     * markers (templates/admin-view/meta-box.php).
     *
     * @param string $layout post|content|term-add|term-edit|user.
     * @param array  $box    Box definition (`id`, `title`, optional `explanation`).
     * @param string $fields Rendered fields (awm_show_content() output).
     * @param string $case   post|term|user, posted as `awm_metabox_case`.
     * @return string HTML.
     * @since 1.14.0
     */
    public static function meta_box_html($layout, array $box, $fields, $case)
    {
        return awm_parse_template(EWP_PLUGIN_DIR . 'templates/admin-view/meta-box.php', array(
            'layout'      => (string) $layout,
            'box_id'      => isset($box['id']) ? (string) $box['id'] : '',
            'title'       => isset($box['title']) ? (string) $box['title'] : '',
            'explanation' => awm_show_explanation($box),
            'fields'      => (string) $fields,
            'case'        => (string) $case,
        ));
    }

    /**
     * add term meta boxes to taxonomies
     */
    public function awm_add_term_meta_boxes()
    {
        global $pagenow;
        if (in_array($pagenow, array('edit-tags.php', 'term.php'))) {
            $metaBoxes = $this->term_meta_boxes();
            if (!empty($metaBoxes)) {
                /**
                 * sort settings by order
                 */
                uasort($metaBoxes, function ($a, $b) {
                    $first = isset($a['order']) ? $a['order'] : 100;
                    $second = isset($b['order']) ? $b['order'] : 100;
                    return $first - $second;
                });
                foreach ($metaBoxes as $metaBoxKey => $metaBoxData) {
                    $metaBoxData['library'] = awm_callback_library(awm_callback_library_options($metaBoxData), $metaBoxKey);
                    if (isset($metaBoxData['library']) && !empty($metaBoxData['library']) && isset($metaBoxData['taxonomies'])) {
                        $metaBoxData['id'] = $metaBoxKey;
                        foreach ($metaBoxData['taxonomies'] as $taxonomy) {
                            if (isset($_REQUEST['taxonomy']) && $_REQUEST['taxonomy'] == $taxonomy) {
                                add_action($taxonomy . '_add_form_fields', function ($term) use ($metaBoxData) {
                                    $metas = awm_show_content($metaBoxData['library'], 0, 'term');
                                    if (!empty($metas)) {
                                        echo self::meta_box_html('term-add', $metaBoxData, $metas, 'term'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the template.
                                    }
                                });
                                add_action($taxonomy . '_edit_form_fields', function ($term) use ($metaBoxData) {
                                    $metas = awm_show_content($metaBoxData['library'], $term->term_id, 'term');
                                    if (!empty($metas)) {
                                        echo self::meta_box_html('term-edit', $metaBoxData, $metas, 'term'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the template.
                                    }
                                });
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Register users.php list columns for user meta fields flagged `admin_list`.
     *
     * Runs only on users.php; a no-op elsewhere.
     *
     * @return void
     */
    public function awm_admin_user_columns()
    {
        global $pagenow;

        if ($pagenow === 'users.php') {
            $metaBoxes = $this->user_boxes();

            if (!empty($metaBoxes)) {
                foreach ($metaBoxes as $metaBoxKey => $metaBoxData) {
                    $metaBoxData['library'] = awm_callback_library(awm_callback_library_options($metaBoxData), $metaBoxKey);

                    if (!empty($metaBoxData['library'])) {
                        foreach ($metaBoxData['library'] as $meta => $data) {
                            if (isset($data['admin_list']) && $data['admin_list']) {
                                $data['key'] = $meta;

                                /* Add user columns */
                                add_filter('manage_users_columns', function ($columns) use ($data) {
                                    $columns[$data['key']] = $data['label'];
                                    return $columns;
                                });

                                /* Display user column values */
                                add_filter('manage_users_custom_column', function ($output, $column_name, $user_id) use ($data) {
                                    if ($data['key'] === $column_name) {
                                        return awm_display_meta_value($data['key'], $data, $user_id, '', 'user');
                                    }
                                    return $output;
                                }, 10, 3);

                                /* Add sortable user columns */
                                if (isset($data['sortable']) && $data['sortable']) {
                                    add_filter('manage_users_sortable_columns', function ($columns) use ($data) {
                                        $columns[$data['key']] = $data['key'] . '_ewp_sort_by_' . $data['sortable'];
                                        return $columns;
                                    });
                                }
                            }
                        }
                    }
                }
            }
        }
    }


    /**
     * Get all user boxes across the plugin
     *
     * @return array
     */
    public function user_boxes()
    {

        if (self::$ewp_user_boxes !== false) {
            return self::$ewp_user_boxes;
        }
        /**
         * Filters the user profile meta box definitions and their field libraries.
         *
         * @since 1.0.0
         *
         * @param array $user_boxes User box definitions keyed by box ID. Default empty array.
         * @param int   $context    Internal context flag. Always 1.
         */
        $user_boxes = apply_filters('awm_add_user_boxes_filter', array(), 1);
        /**
         * sort settings by order
         */
        uasort($user_boxes, function ($a, $b) {
            $first = isset($a['order']) ? $a['order'] : 100;
            $second = isset($b['order']) ? $b['order'] : 100;
            return $first - $second;
        });
        self::$ewp_user_boxes = $user_boxes;
        return $user_boxes;
    }

    /**
     * with this function we set the user boxes in the various profile checks
     */
    public function awm_add_user_meta_boxes()
    {
        $metaBoxes = $this->user_boxes();

        if (!empty($metaBoxes)) {
            foreach ($metaBoxes as $metaBoxKey => $metaBoxData) { {
                    $metaBoxData['library'] = awm_callback_library(awm_callback_library_options($metaBoxData), $metaBoxKey);
                    if (!empty($metaBoxData['library'])) {
                        $metaBoxData['id'] = $metaBoxKey;
                        $fields = function ($user) use ($metaBoxData) {
                            $user_id = isset($user->ID) ? $user->ID : 0;
                            $metaBoxData['library']['awm-id'] = $metaBoxData['id'];
                            $metas = awm_show_content($metaBoxData['library'], $user_id, 'user');
                            if (!empty($metas)) {
                                echo self::meta_box_html('user', $metaBoxData, $metas, 'user'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the template.
                            }
                        };
                        add_action('show_user_profile', $fields);
                        add_action('edit_user_profile', $fields);
                        add_action('user_new_form', $fields);
                    }
                }
            }
        }
    }


    /**
     * add metaboxes to the admin
     * @param array $postType all the post type sto show the post box
     * @param object $post the post object
     */
    public function awm_add_post_meta_boxes($postType, $post)
    {

        $metaBoxes = $this->meta_boxes();

        if (!empty($metaBoxes)) {
            foreach ($metaBoxes as $metaBoxKey => $metaBoxData) {
                if (in_array($postType, (array) ($metaBoxData['postTypes'] ?? array()))) {

                    $metaBoxData['library'] = awm_callback_library(awm_callback_library_options($metaBoxData), $metaBoxKey);
                    if (!empty($metaBoxData['library'])) {
                        $metaBoxData['post'] = $post;
                        $metaBoxData['id'] = $metaBoxKey;
                        $metaBoxData['library']['awm-id'] = $metaBoxData['id'];
                        $view = isset($metaBoxData['view']) ? $metaBoxData['view'] : 'post';
                        /**
                         * Filters the rendered fields HTML of a post meta box.
                         *
                         * @since 1.0.0
                         *
                         * @param string $metas  Rendered meta box fields HTML.
                         * @param string $box_id Meta box key.
                         */
                        $metas = apply_filters('awm_add_meta_boxes_filter_content', awm_show_content($metaBoxData['library'], $metaBoxData['post']->ID, $view), $metaBoxData['id']);
                        $metaBoxData['metas'] = $metas;
                        if (!empty($metas)) {
                            add_meta_box(
                                $metaBoxKey,
                                $metaBoxData['title'], // $title
                                function () use ($metaBoxData) {
                                    echo self::meta_box_html('post', $metaBoxData, $metaBoxData['metas'], 'post'); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the template.
                                },
                                $metaBoxData['postTypes'], // $page
                                isset($metaBoxData['context']) ? $metaBoxData['context'] : 'normal', // $context
                                isset($metaBoxData['priority']) ? $metaBoxData['priority'] : 'low' // $priority
                            );
                        }
                    }
                }
            }
        }
    }
}






$metas = new AWM_Meta();
$metas->init();