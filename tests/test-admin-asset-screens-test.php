<?php
/**
 * The Extend WP admin assets load on every real WordPress screen that can render EWP fields.
 */

use EWP\DynamicAssets\Dynamic_Asset_Loader;

class Test_Admin_Asset_Screens extends WP_UnitTestCase
{
    /** Handles that must be enqueued where fields render. */
    const HANDLES = array('awm-admin-style', 'awm-global-style', 'jquery-ui-awm', 'awm-global-script', 'awm-admin-script', 'jquery-ui-datepicker');

    /**
     * Enqueue the loader's assets for a screen and report which of HANDLES are queued.
     *
     * @param string $screen Screen id as WordPress builds it.
     * @return string[] Missing handles.
     */
    private function missing_on($screen)
    {
        global $wp_scripts, $wp_styles;
        $wp_scripts = new WP_Scripts();
        $wp_styles = new WP_Styles();
        wp_default_scripts($wp_scripts);
        wp_default_styles($wp_styles);
        Dynamic_Asset_Loader::get_instance()->register_scripts();
        // EWP_Admin_UI caches its screen decision per request; a test walks many screens.
        foreach (array('enabled', 'fields_enabled') as $name) {
            $property = new ReflectionProperty('EWP_Admin_UI', $name);
            $property->setAccessible(true);
            $property->setValue(null, null);
        }
        set_current_screen($screen);
        $current = get_current_screen();
        Dynamic_Asset_Loader::get_instance()->enqueue_server_assets($current->base);

        $missing = array();
        foreach (self::HANDLES as $handle) {
            if (!wp_script_is($handle, 'enqueued') && !wp_style_is($handle, 'enqueued')) {
                $missing[] = $handle;
            }
        }
        return $missing;
    }

    /**
     * @return array<string, array{0: string}> screen id.
     */
    public function field_screens()
    {
        $ids = array(
            'post', 'page', 'attachment', 'edit-post', 'edit-page', 'edit', 'upload', 'term', 'edit-tags', 'edit-category',
            'profile', 'user-edit', 'user', 'users', 'nav-menus', 'widgets',
            'profile-network', 'user-edit-network', 'user-network', 'users-network',
            'toplevel_page_extend-wp', 'settings_page_x', 'tools_page_x', 'extend-wp_page_ewp-import-export',
        );
        return array_combine($ids, array_map(function ($id) {
            return array($id);
        }, $ids));
    }

    /**
     * @dataProvider field_screens
     * @param string $screen Screen id.
     */
    public function test_assets_are_enqueued_where_fields_render($screen)
    {
        $this->assertSame(array(), $this->missing_on($screen), $screen);
    }

    public function test_user_new_screen_id_is_user()
    {
        $GLOBALS['hook_suffix'] = 'user-new.php';
        set_current_screen('user-new.php');
        $this->assertSame('user', get_current_screen()->id);
        $this->assertSame(array(), $this->missing_on('user-new.php'));
    }

    public function test_core_screens_without_fields_load_nothing()
    {
        foreach (array('dashboard', 'plugins', 'themes', 'options-general', 'edit-comments') as $screen) {
            $this->assertSame(self::HANDLES, $this->missing_on($screen), $screen);
        }
    }
}
