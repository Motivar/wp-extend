<?php

namespace EWP\SelfTest\Cases;

use MammothWP\SelfTest\Case_Base;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The tabbed edit layout (docs/tabbed-layout.md): awm_tab markup back-compat, grouping of a `layout: tabs`
 * content type's metaboxes (tab, area, first-tab fallback, add-ons tab) and the REST section save
 * (permission denied, sanitized save, unknown field rejected).
 *
 * @package EWP\SelfTest
 * @since   1.18.0
 */
class Tabbed_Layout_Case extends Case_Base
{
    use Fixture_Content_Type;

    /** {@inheritDoc} */
    public function preview()
    {
        return [
            __('Render an awm_tab field with awm_show_content() — expect role=tablist/tab/tabpanel, aria-selected on the first tab only, unchanged ids ({id}_tab, {id}_content_tab) and nested names {meta}[{tab}][{key}].', 'extend-wp'),
            __('Register a temporary content type with layout "tabs", two tabs and metaboxes with tab / area keys (one without a tab) and group them with the layout — expect tab placement, the side area, the first-tab fallback and a separate Add-ons tab for third-party boxes.', 'extend-wp'),
            __('Render the whole layout — expect one card per box and a Save button only on cards that can be saved through REST.', 'extend-wp'),
            __('REST: POST /{type}/section/{id} logged out — expect a permission error (401/403) and nothing saved.', 'extend-wp'),
            __('REST: POST /{type}/section/{id} with markup in a text field — expect 200, a message, the sanitized value stored and the ewp_content_section_saved action fired once.', 'extend-wp'),
            __('REST: POST /{type}/section/{id} with a key of another section — expect 400 and nothing saved; an unknown section — expect 404.', 'extend-wp'),
            __('Cleanup: delete the row, drop the fixture tables.', 'extend-wp'),
        ];
    }

    /** {@inheritDoc} */
    public function run()
    {
        $key          = 'selftest_' . substr(md5(uniqid('', true)), 0, 6);
        $prefix       = isset($this->args()['namespace']) ? (string) $this->args()['namespace'] : 'ewp';
        $content_type = $prefix . '_' . $key;
        $o            = [];
        $context      = ['content_type' => $content_type, 'observed' => &$o];

        $o['tab_html'] = awm_show_content(['st_tabs' => ['case' => 'awm_tab', 'label' => 'Tabs', 'awm_tabs' => [
            'one' => ['label' => 'One', 'include' => ['a' => ['case' => 'input', 'type' => 'text', 'label' => 'A']]],
            'two' => ['label' => 'Two', 'include' => ['b' => ['case' => 'input', 'type' => 'text', 'label' => 'B']]],
        ]]]);

        $this->register_fixture_type($key, $prefix, [
            'layout'    => 'tabs',
            'tabs'      => ['details' => ['label' => 'Details', 'order' => 1], 'notes' => ['label' => 'Notes', 'order' => 2]],
            'metaboxes' => [
                'info'  => ['title' => 'Info', 'tab' => 'details', 'area' => 'main', 'library' => ['name' => ['case' => 'input', 'type' => 'text', 'label' => 'Name'], 'amount' => ['case' => 'input', 'type' => 'number', 'label' => 'Amount']]],
                'aside' => ['title' => 'Aside', 'tab' => 'details', 'area' => 'side', 'library' => ['aside_note' => ['case' => 'input', 'type' => 'text', 'label' => 'Aside']]],
                'notes' => ['title' => 'Notes', 'tab' => 'notes', 'library' => ['remark' => ['case' => 'textarea', 'label' => 'Remark']]],
                'loose' => ['title' => 'Loose', 'library' => ['loose_field' => ['case' => 'input', 'type' => 'text', 'label' => 'Loose']]],
            ],
        ]);

        $config            = \AWM_Add_Content_DB_Setup::$ewp_data_configuration[$content_type];
        $o['layout']       = $config['layout'];
        $boxes             = [];
        foreach ($config['metaboxes'] as $id => $box) {
            $boxes[$id] = ['title' => $box['title'], 'html' => '<p>' . $id . '</p>', 'tab' => isset($box['tab']) ? $box['tab'] : '', 'area' => isset($box['area']) ? $box['area'] : 'main'];
        }
        $addons            = ['third_party' => ['title' => 'Third party', 'html' => '<p>x</p>', 'section' => false]];
        $o['grouped']      = \EWP\Layout\Tabbed_Layout::group($boxes, $config['tabs'], $addons);
        $o['layout_html']  = \EWP\Layout\Tabbed_Layout::render(['title' => 'Row', 'boxes' => $boxes, 'tabs' => $config['tabs'], 'addons' => $addons, 'rest' => ['url' => 'https://example.test/section/1', 'nonce' => 'n']]);

        $id = (int) awm_custom_content_save($content_type, ['content_id' => 'new', 'title' => 'Section row', 'status' => 'enabled', 'awm_custom_meta' => ['name', 'remark'], 'name' => 'Original', 'remark' => 'keep me']);
        $context['id'] = $id;
        $route         = '/' . $prefix . '/' . $key . '/section/' . $id;
        $fired         = new \ArrayObject();
        $listener      = function ($type, $row, $section) use ($fired) {
            $fired[] = [$type, $row, $section];
        };
        add_action('ewp_content_section_saved', $listener, 10, 3);

        $admin = get_current_user_id();
        wp_set_current_user(0);
        $o['denied'] = $this->rest('POST', $route, ['section' => 'info', 'meta' => ['name' => 'Hacked']], ['id' => $id]);
        wp_set_current_user($admin);
        $o['after_denied'] = awm_get_db_content_meta($content_type, $id);

        $o['saved'] = $this->rest('POST', $route, ['section' => 'info', 'meta' => ['name' => ' Saved <script>alert(1)</script>', 'amount' => '12.5']], ['id' => $id]);
        $o['stored']  = awm_get_db_content_meta($content_type, $id);
        $o['fired']   = count($fired);
        $o['foreign'] = $this->rest('POST', $route, ['section' => 'info', 'meta' => ['remark' => 'from another section']], ['id' => $id]);
        $o['missing'] = $this->rest('POST', $route, ['section' => 'nope', 'meta' => ['name' => 'x']], ['id' => $id]);
        $o['after_rejected'] = awm_get_db_content_meta($content_type, $id);
        remove_action('ewp_content_section_saved', $listener, 10);

        return $context;
    }

    /** {@inheritDoc} */
    public function validate(array $context)
    {
        $o      = $context['observed'];
        $g      = $o['grouped'];
        $html   = $o['tab_html'];
        $checks = [];

        $checks[] = $this->check('core', 'awm_tab keeps its ids and nested names and gains the tab roles', strpos($html, 'role="tablist"') !== false && strpos($html, 'id="one_tab"') !== false && strpos($html, 'aria-controls="one_content_tab"') !== false && strpos($html, 'id="two_content_tab"') !== false && strpos($html, 'name="st_tabs[one][a]"') !== false && strpos($html, 'role="tabpanel"') !== false, '');
        $checks[] = $this->check('core', 'awm_tab: only the first tab is selected, the other panel is hidden', strpos($html, 'aria-selected="true"') === strrpos($html, 'aria-selected="true"') && substr_count($html, 'aria-selected="false"') === 1 && preg_match('/id="two_content_tab"[^>]* hidden/', $html) === 1, '');
        $checks[] = $this->check('core', 'The content type carries layout "tabs"', $o['layout'] === 'tabs', (string) $o['layout']);
        $checks[] = $this->check('core', 'Boxes are grouped by tab and area; the first-tab fallback takes a box without tab', array_keys($g['tabs']) === ['details', 'notes', 'ewp-addons'] && array_keys($g['tabs']['details']['main']) === ['info', 'loose'] && array_keys($g['tabs']['details']['side']) === ['aside'] && array_keys($g['tabs']['notes']['main']) === ['notes'], wp_json_encode(array_keys($g['tabs'])));
        $checks[] = $this->check('core', 'Third-party boxes land in the Add-ons tab', isset($g['tabs']['ewp-addons']['main']['third_party']), '');
        $checks[] = $this->check('core', 'The layout renders one card per box and only saveable cards get a Save button', substr_count($o['layout_html'], 'class="ewp-card"') === 5 && substr_count($o['layout_html'], 'data-ewp-section-save') === 4, (string) substr_count($o['layout_html'], 'class="ewp-card"'));

        $denied = isset($o['denied']['status']) ? (int) $o['denied']['status'] : 0;
        $checks[] = $this->check('rest', 'POST /section/{id} without permission is refused and saves nothing', in_array($denied, [401, 403], true) && $o['after_denied']['name'] === 'Original', $this->detail($o, 'denied'));
        $data     = isset($o['saved']['data']) ? $o['saved']['data'] : [];
        $checks[] = $this->check('rest', 'POST /section/{id} saves, answers with the values and a message', $this->status($o, 'saved') === 200 && !empty($data['message']) && isset($data['values']['name']) && $data['values']['name'] === 'Saved' && $data['section'] === 'info', $this->detail($o, 'saved'));
        $checks[] = $this->check('rest', 'The saved value is sanitized and other sections are untouched', $o['stored']['name'] === 'Saved' && $o['stored']['remark'] === 'keep me', wp_json_encode($o['stored']));
        $checks[] = $this->check('rest', 'ewp_content_section_saved fires once per section save', $o['fired'] === 1, (string) $o['fired']);
        $checks[] = $this->check('rest', 'A field of another section is rejected with 400 and nothing is saved', $this->status($o, 'foreign') === 400 && $o['after_rejected']['remark'] === 'keep me', $this->detail($o, 'foreign'));
        $checks[] = $this->check('rest', 'An unknown section is rejected with 404', $this->status($o, 'missing') === 404, $this->detail($o, 'missing'));

        return $checks;
    }

    /** {@inheritDoc} */
    public function cleanup(array $context)
    {
        return $this->cleanup_fixture_type(isset($context['content_type']) ? (string) $context['content_type'] : '');
    }
}
