<?php
/**
 * Dynamic Asset Loader: the `screens` key, server-side (`load` => 'enqueue') assets, core and alias handles,
 * and the Core_Assets declarations (back-compat handles).
 */

use EWP\Assets\Core_Assets;
use EWP\DynamicAssets\Asset_Screen_Matcher;
use EWP\DynamicAssets\Dynamic_Asset_Loader;

class Test_Dynamic_Asset_Screens extends WP_UnitTestCase
{
    public function set_up()
    {
        parent::set_up();
        Dynamic_Asset_Loader::clear_cache();
    }

    public function tear_down()
    {
        Dynamic_Asset_Loader::clear_cache();
        remove_all_filters('ewp_register_dynamic_assets');
        parent::tear_down();
    }

    /**
     * Sanitize raw assets through the loader's own filter pipeline.
     *
     * @param array $assets Raw assets.
     * @return array Sanitized assets keyed by handle.
     */
    private function load(array $assets)
    {
        add_filter('ewp_register_dynamic_assets', function () use ($assets) {
            return $assets;
        });
        Dynamic_Asset_Loader::clear_cache();
        $by_handle = array();
        foreach (Dynamic_Asset_Loader::get_assets() as $asset) {
            $by_handle[$asset['handle']] = $asset;
        }
        return $by_handle;
    }

    public function test_matcher_handles_exact_wildcard_and_empty_patterns()
    {
        $this->assertTrue(Asset_Screen_Matcher::matches(array(), array('dashboard')));
        $this->assertTrue(Asset_Screen_Matcher::matches(array('post'), array('post.php', 'page', 'post')));
        $this->assertTrue(Asset_Screen_Matcher::matches(array('*_page_*'), array('toplevel_page_ewp')));
        $this->assertTrue(Asset_Screen_Matcher::matches(array('*'), array('anything')));
        $this->assertFalse(Asset_Screen_Matcher::matches(array('post', 'edit-tags'), array('dashboard', 'index.php')));
        $this->assertFalse(Asset_Screen_Matcher::matches(array('post'), array('postal')), 'Exact patterns are not prefixes.');
        $this->assertFalse(Asset_Screen_Matcher::matches(array('*_page_*'), array('dashboard')));
    }

    public function test_enqueue_assets_need_no_selector_and_keep_their_keys()
    {
        $assets = $this->load(array(
            array('handle' => 'my-style', 'type' => 'style', 'src' => 'https://example.org/a.css', 'load' => 'enqueue', 'screens' => array('post', 'edit-tags'), 'context' => 'admin'),
            array('handle' => 'dyn', 'type' => 'script', 'src' => 'https://example.org/a.js'),
            array('handle' => 'core-dp', 'type' => 'script', 'core' => true, 'load' => 'enqueue'),
            array('handle' => 'alias', 'type' => 'script', 'alias' => true, 'load' => 'register', 'dependencies' => array('jquery')),
        ));

        $this->assertArrayHasKey('my-style', $assets);
        $this->assertSame(array('post', 'edit-tags'), $assets['my-style']['screens']);
        $this->assertTrue($assets['my-style']['head']);
        $this->assertArrayNotHasKey('dyn', $assets, 'A dynamic asset still needs a selector.');
        $this->assertTrue($assets['core-dp']['core']);
        $this->assertTrue($assets['alias']['alias']);
    }

    public function test_asset_applies_checks_context_screen_and_condition()
    {
        $assets = $this->load(array(
            array('handle' => 'a', 'type' => 'style', 'src' => 'https://e.org/a.css', 'load' => 'enqueue', 'context' => 'admin', 'screens' => array('post')),
            array('handle' => 'b', 'type' => 'style', 'src' => 'https://e.org/b.css', 'load' => 'enqueue', 'context' => 'frontend', 'condition' => '__return_false'),
            array('handle' => 'c', 'type' => 'style', 'src' => 'https://e.org/c.css', 'load' => 'enqueue', 'context' => 'both', 'condition' => 'no_such_function_ewp'),
        ));

        $this->assertTrue(Dynamic_Asset_Loader::asset_applies($assets['a'], 'admin', array('post')));
        $this->assertFalse(Dynamic_Asset_Loader::asset_applies($assets['a'], 'admin', array('dashboard')));
        $this->assertFalse(Dynamic_Asset_Loader::asset_applies($assets['a'], 'frontend'));
        $this->assertFalse(Dynamic_Asset_Loader::asset_applies($assets['b'], 'frontend'));
        $this->assertFalse(Dynamic_Asset_Loader::asset_applies($assets['c'], 'admin'), 'An uncallable condition disables the asset.');
    }

    public function test_server_assets_are_not_sent_to_the_client_loader()
    {
        $this->load(array(
            array('handle' => 'srv', 'type' => 'style', 'src' => 'https://e.org/a.css', 'load' => 'enqueue'),
            array('handle' => 'dyn', 'type' => 'style', 'src' => 'https://e.org/b.css', 'selector' => '.x'),
        ));
        $loader = Dynamic_Asset_Loader::get_instance();
        $loader->register_scripts();
        $loader->enqueue_loader();

        $data = wp_scripts()->get_data('ewp-dynamic-asset-loader', 'data');
        $this->assertStringContainsString('dyn', $data);
        $this->assertStringNotContainsString('srv', $data);
    }

    public function test_front_end_enqueue_registers_and_enqueues_by_handle()
    {
        $this->load(array(
            array('handle' => 'ewp-t-front', 'type' => 'script', 'src' => 'https://e.org/f.js', 'load' => 'enqueue', 'context' => 'frontend', 'strategy' => 'defer'),
            array('handle' => 'ewp-t-admin', 'type' => 'script', 'src' => 'https://e.org/g.js', 'load' => 'enqueue', 'context' => 'admin'),
        ));
        $loader = Dynamic_Asset_Loader::get_instance();
        $loader->register_scripts();
        $loader->enqueue_server_assets();

        $this->assertTrue(wp_script_is('ewp-t-front', 'enqueued'));
        $this->assertFalse(wp_script_is('ewp-t-admin', 'enqueued'));
        $this->assertTrue(wp_script_is('ewp-t-admin', 'registered'), 'Registered for add-ons even where it is not enqueued.');
    }

    public function test_core_assets_keep_the_back_compat_handles_registered()
    {
        $loader = Dynamic_Asset_Loader::get_instance();
        $loader->register_scripts();

        $scripts = array('awm-global-script', 'awm-admin-script', 'awm-dynamic-block-events', 'awm-slim-lib-script', 'awm-tinymce-module', 'awm-repeater-module', 'awm-forms-module', 'awm-inputs-module');
        $styles = array('awm-global-style', 'awm-admin-style', 'jquery-ui-awm', 'awm-slim-lib-style');
        foreach ($scripts as $handle) {
            $this->assertTrue(wp_script_is($handle, 'registered'), $handle);
        }
        foreach ($styles as $handle) {
            $this->assertTrue(wp_style_is($handle, 'registered'), $handle);
        }
        $this->assertContains('awm-global-script', wp_scripts()->registered['awm-admin-script']->deps);
        $this->assertContains('awm-global-script', wp_scripts()->registered['awm-slim-lib-script']->deps);
    }

    public function test_awm_globals_are_localized_without_enqueueing()
    {
        $loader = Dynamic_Asset_Loader::get_instance();
        $loader->register_scripts();
        $loader->localize_early();

        $data = wp_scripts()->get_data('awm-global-script', 'data');
        $this->assertStringContainsString('awmGlobals', $data);
        $this->assertStringContainsString('"nonce"', $data);
        $this->assertStringContainsString('restUrl', $data);
    }

    public function test_admin_screens_filter_can_widen_the_list()
    {
        $this->assertContains('post', Core_Assets::admin_screens());
        $this->assertNotContains('dashboard', Core_Assets::admin_screens());
        add_filter('ewp_admin_asset_screens', function () {
            return array('*');
        });
        $this->assertSame(array('*'), Core_Assets::admin_screens());
    }

    public function test_custom_list_pages_are_matched_with_their_form_page()
    {
        $this->assertTrue(Core_Assets::page_in_lists('orders', array('orders')));
        $this->assertTrue(Core_Assets::page_in_lists('orders_form', array('orders')));
        $this->assertFalse(Core_Assets::page_in_lists('other', array('orders')));
    }

    public function test_script_args_use_the_strategy_array_on_wp_6_3_plus()
    {
        $this->assertTrue(Dynamic_Asset_Loader::script_args(array('in_footer' => true, 'strategy' => '')));
        $this->assertSame(
            array('strategy' => 'defer', 'in_footer' => true),
            Dynamic_Asset_Loader::script_args(array('in_footer' => true, 'strategy' => 'defer'))
        );
    }
}
