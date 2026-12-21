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
        $scope = new Admin_Scope();
        $this->assertSame('wp-admin ewp-admin', $scope->body_class('wp-admin'));
        $this->assertSame('wp-admin ewp-admin', $scope->body_class('wp-admin ewp-admin'));
        $this->assertSame('ewp-admin', $scope->body_class(''));
        $this->assertSame('ewp-admin-ui ewp-admin', $scope->body_class('ewp-admin-ui'), 'ewp-admin-ui is a different class');
    }

    public function test_admin_body_class_filter_adds_the_scope()
    {
        set_current_screen('dashboard');
        $this->assertStringContainsString('ewp-admin', apply_filters('admin_body_class', ''));
    }

    public function test_built_stylesheets_exist_and_are_declared()
    {
        $loader = Dynamic_Asset_Loader::get_instance();
        $loader->register_scripts();
        foreach (array('awm-admin-style', 'ewp-admin-ui', 'ewp-admin-tailwind') as $handle) {
            $this->assertTrue(wp_style_is($handle, 'registered'), $handle . ' stays registered');
        }
        $this->assertContains('awm-admin-style', wp_styles()->registered['ewp-admin-ui']->deps, 'ewp-admin-ui keeps its dependency');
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
