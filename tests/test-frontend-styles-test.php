<?php
/**
 * "Front-end styles" setting and the `ewp_frontend_styles` filter.
 */

use EWP\Assets\Frontend_Styles;

class Test_Frontend_Styles extends WP_UnitTestCase
{
    public function tear_down()
    {
        delete_option(Frontend_Styles::OPTION);
        remove_all_filters('ewp_frontend_styles');
        set_current_screen('front');
        parent::tear_down();
    }

    public function test_default_loads_the_look()
    {
        $this->assertTrue(Frontend_Styles::setting_loads(array()));
        $this->assertTrue(Frontend_Styles::setting_loads(false));
        $this->assertTrue(Frontend_Styles::setting_loads(array('frontend_styles' => 'load')));
        $this->assertTrue(Frontend_Styles::is_enabled());
    }

    public function test_setting_none_switches_the_look_off()
    {
        update_option(Frontend_Styles::OPTION, array('frontend_styles' => 'none'));

        $this->assertFalse(Frontend_Styles::is_enabled());
    }

    public function test_filter_overrides_the_setting_and_receives_the_handle()
    {
        $seen = array();
        add_filter('ewp_frontend_styles', function ($load, $handle) use (&$seen) {
            $seen[] = $handle;
            return false;
        }, 10, 2);

        $this->assertFalse(Frontend_Styles::is_enabled());
        $this->assertSame(array('awm-global-style'), $seen);

        remove_all_filters('ewp_frontend_styles');
        update_option(Frontend_Styles::OPTION, array('frontend_styles' => 'none'));
        add_filter('ewp_frontend_styles', '__return_true');
        $this->assertTrue(Frontend_Styles::is_enabled());
    }

    public function test_src_is_untouched_by_default_and_swapped_to_the_functional_half_when_off()
    {
        $full = EWP_PLUGIN_URL . 'assets/css/global/awm-global-style.min.css?ver=' . AWM_ASSET_VERSION;
        $styles = new Frontend_Styles();

        $this->assertSame($full, $styles->filter_src($full, 'awm-global-style'));

        add_filter('ewp_frontend_styles', '__return_false');
        $this->assertStringContainsString('awm-global-functional.min.css', $styles->filter_src($full, 'awm-global-style'));
        $this->assertSame('x.css', $styles->filter_src('x.css', 'other-handle'), 'Only awm-global-style is swapped.');
    }

    public function test_admin_always_keeps_the_full_stylesheet()
    {
        set_current_screen('dashboard');
        add_filter('ewp_frontend_styles', '__return_false');
        $full = EWP_PLUGIN_URL . 'assets/css/global/awm-global-style.min.css';

        $this->assertSame($full, (new Frontend_Styles())->filter_src($full, 'awm-global-style'));
    }

    public function test_split_stylesheets_cover_the_full_one()
    {
        $dir = EWP_PLUGIN_DIR . 'assets/css/global/';
        $full = file_get_contents($dir . 'awm-global-style.min.css');
        $functional = file_get_contents($dir . 'awm-global-functional.min.css');
        $look = file_get_contents($dir . 'awm-global-look.min.css');

        $this->assertStringContainsString('.awm_no_show{display:none !important}', $functional);
        $this->assertStringNotContainsString('.awm_tablinks{', $functional);
        $this->assertStringContainsString('.awm_tablinks{', $look);
        $this->assertStringNotContainsString('.awm_no_show', $look);
        $this->assertLessThan(strlen($full), strlen($functional));
        $this->assertGreaterThanOrEqual(strlen($full), strlen($functional) + strlen($look) + 40, 'No rule is lost by the split.');
    }
}
