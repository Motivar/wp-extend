<?php
/**
 * The tabbed edit layout (docs/tabbed-layout.md): grouping, tab normalisation, markup of the layout and the
 * awm_tab component, section value sanitizing. The REST section save is covered by the `tabbed-layout`
 * self-test case.
 */

use EWP\Content\Section_Sanitizer;
use EWP\Layout\Tabbed_Layout;

class Test_Tabbed_Layout extends WP_UnitTestCase
{
    /**
     * Only `tabs` opts in.
     *
     * @return void
     */
    public function test_layout_of()
    {
        $this->assertSame('tabs', Tabbed_Layout::layout_of(array('layout' => 'tabs')));
        $this->assertSame('default', Tabbed_Layout::layout_of(array('layout' => 'grid')));
        $this->assertSame('default', Tabbed_Layout::layout_of(array()));
    }

    /**
     * Tabs sort by order, ties keep the input order, a bare string is the label.
     *
     * @return void
     */
    public function test_normalize_tabs_orders_and_labels()
    {
        $tabs = Tabbed_Layout::normalize_tabs(array('b' => array('label' => 'B', 'order' => 5), 'a' => 'A', 'c' => array('order' => 5)));
        $this->assertSame(array('b', 'c', 'a'), array_keys($tabs));
        $this->assertSame('A', $tabs['a']['label']);
        $this->assertSame('C', $tabs['c']['label']);
    }

    /**
     * Tab, area, first-tab fallback, header area and the Add-ons tab.
     *
     * @return void
     */
    public function test_group_places_boxes_by_tab_and_area()
    {
        $boxes  = array(
            'late'   => array('tab' => 'one', 'order' => 20),
            'early'  => array('tab' => 'one', 'order' => 1),
            'side'   => array('tab' => 'one', 'area' => 'side'),
            'loose'  => array(),
            'ghost'  => array('tab' => 'missing'),
            'head'   => array('tab' => 'two', 'area' => 'header'),
            'second' => array('tab' => 'two', 'area' => 'bogus'),
        );
        $grouped = Tabbed_Layout::group($boxes, array('one' => 'One', 'two' => 'Two'), array('third' => array('title' => 'T')), 'More');

        $this->assertSame(array('one', 'two', Tabbed_Layout::ADDONS_TAB), array_keys($grouped['tabs']));
        $this->assertSame(array('early', 'loose', 'ghost', 'late'), array_keys($grouped['tabs']['one']['main']));
        $this->assertSame(array('side'), array_keys($grouped['tabs']['one']['side']));
        $this->assertSame(array('second'), array_keys($grouped['tabs']['two']['main']));
        $this->assertSame(array('head'), array_keys($grouped['header']));
        $this->assertSame('More', $grouped['tabs'][Tabbed_Layout::ADDONS_TAB]['label']);
    }

    /**
     * Without tab definitions the tabs come from the boxes, or one General tab; empty tabs and an empty add-ons list vanish.
     *
     * @return void
     */
    public function test_group_derives_and_drops_tabs()
    {
        $derived = Tabbed_Layout::group(array('a' => array('tab' => 'first'), 'b' => array('tab' => 'second')));
        $this->assertSame(array('first', 'second'), array_keys($derived['tabs']));

        $single = Tabbed_Layout::group(array('a' => array()));
        $this->assertSame(array('general'), array_keys($single['tabs']));

        $dropped = Tabbed_Layout::group(array('a' => array('tab' => 'one')), array('one' => 'One', 'empty' => 'Empty'));
        $this->assertSame(array('one'), array_keys($dropped['tabs']));
    }

    /**
     * The layout is the awm_tab component with cards; only saveable cards carry a Save button.
     *
     * @return void
     */
    public function test_render_outputs_tabs_cards_and_save_buttons()
    {
        $html = Tabbed_Layout::render(array(
            'title'          => 'Booking',
            'status'         => array('label' => 'Paid', 'tone' => 'success'),
            'primary_action' => array('label' => 'Send', 'url' => 'https://example.test/'),
            'more_actions'   => array(array('label' => 'Delete', 'url' => 'https://example.test/d', 'danger' => true)),
            'boxes'          => array('one' => array('title' => 'Card', 'html' => '<p>body</p>', 'tab' => 't1')),
            'addons'         => array('x' => array('title' => 'Addon', 'html' => '<p>x</p>', 'section' => false)),
            'tabs'           => array('t1' => 'First'),
            'rest'           => array('url' => 'https://example.test/section/1', 'nonce' => 'abc'),
        ));
        $this->assertStringContainsString('role="tablist"', $html);
        $this->assertStringContainsString('data-ewp-rest-nonce="abc"', $html);
        $this->assertStringContainsString('data-ewp-section="one"', $html);
        $this->assertStringNotContainsString('data-ewp-section="x"', $html);
        $this->assertSame(1, substr_count($html, 'data-ewp-section-save'));
        $this->assertSame(1, substr_count($html, 'button button-primary"' . ' href'), 'one primary action');
        $this->assertStringContainsString('More actions', $html);
        $this->assertStringContainsString('Add-ons', $html);
    }

    /**
     * Values are cleaned by field case and type.
     *
     * @return void
     */
    public function test_section_sanitizer()
    {
        $library = array(
            'text'   => array('case' => 'input', 'type' => 'text'),
            'num'    => array('case' => 'input', 'type' => 'number'),
            'mail'   => array('case' => 'input', 'type' => 'email'),
            'area'   => array('case' => 'textarea'),
            'multi'  => array('case' => 'select'),
            'secret' => array('case' => 'input', 'type' => 'password'),
        );
        $clean = Section_Sanitizer::sanitize($library, array(
            'text'   => ' a <b>b</b><script>x()</script>',
            'num'    => 'abc',
            'mail'   => ' x@example.test ',
            'area'   => "l1\nl2<b>",
            'multi'  => array('<i>a</i>', 'b'),
            'secret' => 'p<a>ss',
        ));
        $this->assertSame('a b', $clean['text']);
        $this->assertSame('', $clean['num']);
        $this->assertSame('x@example.test', $clean['mail']);
        $this->assertSame("l1\nl2", $clean['area']);
        $this->assertSame(array('a', 'b'), $clean['multi']);
        $this->assertSame('p<a>ss', $clean['secret']);
    }
}
