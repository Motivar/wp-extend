<?php
/**
 * The `.ewp-admin` scope class and the build/css stylesheets the Dynamic Asset Loader serves (1.21.0).
 */

use EWP\Assets\Admin_Scope;
use EWP\DynamicAssets\Dynamic_Asset_Loader;

class Test_Admin_Scope extends WP_UnitTestCase
{
    /** Stylesheet handles whose file now comes from build/css, with their file names. */
    const BUILT = array(
        'awm-admin-style'              => 'awm-admin-style.css',
        'ewp-admin-ui'                 => 'ewp-admin-ui.css',
        'ewp-admin-tailwind'           => 'ewp-admin-tailwind.css',
        'ewp-tabbed-layout-style'      => 'ewp-tabbed-layout.css',
        'ewp-list-table'               => 'ewp-list-table.css',
        'awm-modal-field-style'        => 'awm-modal-field.css',
        'awm-object-id-filter-style'   => 'awm-object-id-filter.css',
        'awm-media-field-style'        => 'awm-media-field.css',
        'ewp-log-viewer-style'         => 'ewp-log-viewer.css',
        'extend-wp-import-export-style' => 'ewp-import-export.css',
        'ewp-options-portability-css'  => 'ewp-options-portability.css',
    );

    public function test_body_class_is_added_once_and_keeps_the_others()
    {
        $this->assertSame('wp-admin ewp-admin', Admin_Scope::add_class('wp-admin'));
        $this->assertSame('wp-admin ewp-admin', Admin_Scope::add_class('wp-admin ewp-admin'));
        $this->assertSame('ewp-admin', Admin_Scope::add_class(''));
        $this->assertSame('ewp-admin-ui ewp-admin', Admin_Scope::add_class('ewp-admin-ui'), 'ewp-admin-ui is a different class');
    }

    public function test_admin_body_class_filter_adds_the_scope_on_ewp_screens_only()
    {
        set_current_screen('edit-post');
        $this->assertStringContainsString('ewp-admin', apply_filters('admin_body_class', ''));
        unset($GLOBALS['hook_suffix']);
        set_current_screen('dashboard');
        $this->assertStringNotContainsString('ewp-admin', apply_filters('admin_body_class', ''), 'the dashboard loads no EWP admin asset');
    }

    public function test_tailwind_handle_is_registered_but_not_enqueued_by_default()
    {
        $asset = null;
        $method = new ReflectionMethod(Dynamic_Asset_Loader::class, 'get_registered_assets');
        $method->setAccessible(true);
        foreach ($method->invoke(Dynamic_Asset_Loader::get_instance()) as $candidate) {
            if ($candidate['handle'] === 'ewp-admin-tailwind') {
                $asset = $candidate;
            }
        }
        $this->assertNotNull($asset);
        $this->assertSame('register', $asset['load']);
    }

    public function test_built_stylesheets_exist_and_are_declared()
    {
        $loader = Dynamic_Asset_Loader::get_instance();
        $loader->register_scripts();
        foreach (array('awm-admin-style', 'ewp-admin-ui', 'ewp-admin-tailwind') as $handle) {
            $this->assertTrue(wp_style_is($handle, 'registered'), $handle . ' stays registered');
        }
        $this->assertContains('awm-admin-style', wp_styles()->registered['ewp-admin-ui']->deps, 'ewp-admin-ui keeps its dependency');
        $this->assertContains('ewp-admin-tailwind', wp_styles()->registered['ewp-admin-ui']->deps, 'ewp-admin-ui pulls in the tokens and components (1.22.0)');
        foreach (self::BUILT as $file) {
            $path = awm_path . 'build/css/' . $file;
            $this->assertFileExists($path);
            $this->assertGreaterThan(0, filesize($path), $file . ' is not empty');
        }
    }

    public function test_registered_sources_point_at_build_css()
    {
        Dynamic_Asset_Loader::get_instance()->register_scripts();
        foreach (array('awm-admin-style' => 'awm-admin-style.css', 'ewp-admin-ui' => 'ewp-admin-ui.css', 'ewp-admin-tailwind' => 'ewp-admin-tailwind.css') as $handle => $file) {
            $this->assertStringContainsString('build/css/' . $file, wp_styles()->registered[$handle]->src);
        }
    }
}
