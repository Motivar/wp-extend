<?php
/**
 * The tabbed layout on a custom content edit screen (AWM_Add_Custom_List): opt-in, the new-row fallback,
 * cards per tab, third-party boxes in the Add-ons tab and the header filter.
 */

require_once __DIR__ . '/includes/trait-content-fixture.php';

class Test_Tabbed_Form extends WP_UnitTestCase
{
    use EWP_Test_Content_Fixture;

    /** @var string Fixture content type. */
    private static $type = '';

    /**
     * Register the fixture type with layout tabs (tables must be real, so here).
     *
     * @return void
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$type = self::create_content_type_fixture(array(
            'layout'    => 'tabs',
            'tabs'      => array('details' => array('label' => 'Details', 'order' => 1), 'more' => array('label' => 'More', 'order' => 2)),
            'metaboxes' => array(
                'main'  => array('title' => 'Main', 'tab' => 'details', 'library' => array('example_field' => array('case' => 'input', 'label' => 'Example'))),
                'aside' => array('title' => 'Aside', 'tab' => 'details', 'area' => 'side', 'library' => array('side_field' => array('case' => 'input', 'label' => 'Side'))),
                'extra' => array('title' => 'Extra', 'tab' => 'more', 'library' => array('extra_field' => array('case' => 'input', 'label' => 'Extra'))),
            ),
        ));
    }

    /**
     * Build an edit form for the fixture type, as the content list registers it.
     *
     * @param array $overrides List arguments merged over the type's configuration.
     * @return AWM_Add_Custom_List
     */
    private function form(array $overrides = array())
    {
        $config = AWM_Add_Content_DB_Setup::$ewp_data_configuration[self::$type];
        $args   = array_merge($config, array('id' => self::$type, 'rest_prefix' => 'ewp', 'rest_base' => substr(self::$type, 4)), $overrides);
        $form   = (new ReflectionClass('AWM_Add_Custom_List'))->newInstanceWithoutConstructor();
        $set    = function ($name, $value) use ($form) {
            $property = new ReflectionProperty('AWM_Add_Custom_List', $name);
            $property->setAccessible(true);
            $property->setValue($form, $value);
        };
        $set('custom_id', self::$type);
        $set('meta_boxes', $args['metaboxes']);
        $set('page_hook', 'toplevel_page_' . self::$type . '_form');
        $set('page_id', self::$type);
        $set('page_link', 'admin.php?page=' . self::$type);
        $set('show_delete', true);
        $set('capability', 'read');
        $set('list_args', $args);
        return $form;
    }

    /**
     * The registration carries the layout and tab definitions.
     *
     * @return void
     */
    public function test_configuration_carries_layout_and_tabs()
    {
        $config = AWM_Add_Content_DB_Setup::$ewp_data_configuration[self::$type];
        $this->assertSame('tabs', $config['layout']);
        $this->assertSame('Details', $config['tabs']['details']['label']);
    }

    /**
     * A saved row renders the layout; a new row (no id) keeps the classic form.
     *
     * @return void
     */
    public function test_uses_layout_only_for_a_saved_row()
    {
        unset($_REQUEST['id']);
        $this->assertFalse($this->form()->uses_tabbed_layout());
        $_REQUEST['id'] = '5';
        $this->assertTrue($this->form()->uses_tabbed_layout());
        $this->assertFalse($this->form(array('layout' => 'default'))->uses_tabbed_layout());
        unset($_REQUEST['id']);
    }

    /**
     * Cards per tab, the side column, the add-ons tab, REST attributes and the header filter.
     *
     * @return void
     */
    public function test_edit_screen_renders_cards_addons_and_header()
    {
        wp_set_current_user(self::factory()->user->create(array('role' => 'administrator')));
        $id = (int) awm_custom_content_save(self::$type, array('content_id' => 'new', 'title' => 'Row title', 'status' => 'enabled', 'awm_custom_meta' => array('example_field'), 'example_field' => 'stored value'));
        $_REQUEST['id'] = (string) $id;
        $hook = 'toplevel_page_' . self::$type . '_form';
        add_meta_box('third_party_box', 'Third party', function () {
            echo '<p class="third-party-content">hello</p>';
        }, $hook, 'normal');
        $filter = function ($header) {
            $header['primary_action'] = array('label' => 'Do it', 'url' => 'https://example.test/do');
            return $header;
        };
        add_filter('ewp_content_layout_header', $filter);

        $form = $this->form();
        $form->on_load_page();
        ob_start();
        $form->flx_table_list_sub_page_handler(array('id' => self::$type, 'list_name' => 'Fixtures', 'list_name_singular' => 'Fixture', 'is_data_encrypted' => false, 'disable_new' => true));
        $html = ob_get_clean();
        remove_filter('ewp_content_layout_header', $filter);
        unset($_REQUEST['id']);

        $this->assertStringContainsString('Row title', $html);
        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertStringContainsString('stored value', $html);
        $this->assertStringContainsString('ewp-columns__side', $html);
        $this->assertStringContainsString('data-ewp-section="extra"', $html);
        $this->assertStringContainsString('third-party-content', $html);
        $this->assertStringNotContainsString('data-ewp-section="third_party_box"', $html);
        $this->assertStringContainsString('Add-ons', $html);
        $this->assertStringContainsString('Do it', $html);
        $this->assertStringContainsString('/section/' . $id, $html);
    }
}
