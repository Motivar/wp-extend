<?php

namespace EWP\Layout;

use EWP\Fields\Template_Loader;
use EWP\Fields\Types\Tab_Field;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * The tabbed edit layout ("Modern" admin look): a page header, optional
 * summary cards, a tab bar (the `awm_tab` component) and, per tab, a main
 * column of section cards plus an optional side column.
 *
 * The grouping (group()) is pure data in, data out. render() turns the
 * grouped boxes into HTML with templates/admin-view/tabbed-layout*.php; the
 * tab bar itself is Tab_Field::render_panels(). Docs: docs/tabbed-layout.md.
 *
 * @package EWP\Layout
 * @since 1.18.0
 */
final class Tabbed_Layout
{
    /** Layout value that opts a content type in. */
    const LAYOUT_TABS = 'tabs';

    /** Areas a box can be placed in. */
    const AREAS = array('main', 'side', 'header');

    /** Id of the tab collecting boxes registered by third parties. */
    const ADDONS_TAB = 'ewp-addons';

    /**
     * Layout of a content type configuration.
     *
     * @param array $config Content type configuration (`layout` key).
     * @return string `tabs` or `default`.
     */
    public static function layout_of(array $config)
    {
        return isset($config['layout']) && self::LAYOUT_TABS === $config['layout'] ? self::LAYOUT_TABS : 'default';
    }

    /**
     * Normalise tab definitions: keyed by id, each `label` and `order`, sorted by order (ties keep their input order).
     *
     * @param array $tabs `id => { label, order }`, or `id => label`.
     * @return array<string, array{label: string, order: int}>
     */
    public static function normalize_tabs(array $tabs)
    {
        $normalized = array();
        $position   = 0;
        foreach ($tabs as $id => $tab) {
            $id = sanitize_key($id);
            if ('' === $id) {
                continue;
            }
            $tab = is_array($tab) ? $tab : array('label' => $tab);
            $normalized[$id] = array(
                'label'     => isset($tab['label']) && '' !== (string) $tab['label'] ? (string) $tab['label'] : ucfirst(str_replace(array('-', '_'), ' ', $id)),
                'order'     => isset($tab['order']) ? (int) $tab['order'] : 10,
                'position'  => $position++,
            );
        }
        uasort($normalized, function ($a, $b) {
            return $a['order'] === $b['order'] ? $a['position'] - $b['position'] : $a['order'] - $b['order'];
        });
        foreach ($normalized as &$tab) {
            unset($tab['position']);
        }

        return $normalized;
    }

    /**
     * Group boxes by tab and area.
     *
     * A box without `tab` (or with an unknown one) goes to the first tab; an
     * invalid `area` means `main`; `area` header boxes leave the tabs and are
     * returned under `header`. `addons` boxes (registered by third parties)
     * form a last tab, so nothing disappears. Tabs without a card are dropped.
     *
     * @param array $boxes  `id => { title, html, tab, area, order, ... }` configured boxes.
     * @param array $tabs   Tab definitions (see normalize_tabs()); empty = one `general` tab plus the tabs the boxes name.
     * @param array $addons Boxes of third parties (same shape), placed in the add-ons tab.
     * @param string $addons_label Label of the add-ons tab.
     * @return array{tabs: array<string, array{label: string, main: array, side: array}>, header: array}
     */
    public static function group(array $boxes, array $tabs = array(), array $addons = array(), $addons_label = '')
    {
        $tabs = self::normalize_tabs($tabs ? $tabs : self::tabs_from_boxes($boxes));
        if (empty($tabs)) {
            $tabs = array('general' => array('label' => __('General', 'extend-wp'), 'order' => 10));
        }
        $first   = key($tabs);
        $grouped = array('tabs' => array(), 'header' => array());
        foreach ($tabs as $id => $tab) {
            $grouped['tabs'][$id] = array('label' => $tab['label'], 'main' => array(), 'side' => array());
        }

        foreach (self::sort_boxes($boxes) as $id => $box) {
            $area = isset($box['area']) && in_array($box['area'], self::AREAS, true) ? $box['area'] : 'main';
            if ('header' === $area) {
                $grouped['header'][$id] = $box;
                continue;
            }
            $tab = isset($box['tab']) && isset($grouped['tabs'][$box['tab']]) ? $box['tab'] : $first;
            $grouped['tabs'][$tab][$area][$id] = $box;
        }

        if (!empty($addons)) {
            $grouped['tabs'][self::ADDONS_TAB] = array(
                'label' => '' !== (string) $addons_label ? (string) $addons_label : __('Add-ons', 'extend-wp'),
                'main'  => self::sort_boxes($addons),
                'side'  => array(),
            );
        }

        foreach ($grouped['tabs'] as $id => $tab) {
            if (empty($tab['main']) && empty($tab['side'])) {
                unset($grouped['tabs'][$id]);
            }
        }

        return $grouped;
    }

    /**
     * Tabs implied by the `tab` keys of the boxes (when the type declares none): one per distinct value, in first-seen order.
     *
     * @param array $boxes Boxes.
     * @return array Tab id => label.
     */
    private static function tabs_from_boxes(array $boxes)
    {
        $tabs = array();
        foreach ($boxes as $box) {
            if (!empty($box['tab']) && is_string($box['tab'])) {
                $tabs[$box['tab']] = $box['tab'];
            }
        }

        return $tabs;
    }

    /**
     * Sort boxes by their `order` (default 10), keeping the input order for ties.
     *
     * @param array $boxes Boxes keyed by id.
     * @return array Sorted boxes, same keys.
     */
    private static function sort_boxes(array $boxes)
    {
        $position = 0;
        $keyed    = array();
        foreach ($boxes as $id => $box) {
            $keyed[$id] = array(isset($box['order']) ? (int) $box['order'] : 10, $position++);
        }
        uasort($keyed, function ($a, $b) {
            return $a[0] === $b[0] ? $a[1] - $b[1] : $a[0] - $b[0];
        });

        return array_replace(array_flip(array_keys($keyed)), $boxes);
    }

    /**
     * Render the layout.
     *
     * @param array $args {
     *     @type string $id             Optional. Element id of the layout (default `ewp-layout`).
     *     @type string $title          Page title.
     *     @type array  $status         Optional. Status pill: `label`, `tone` (`neutral`|`success`|`warning`|`error`).
     *     @type string $status_html    Optional. Trusted markup replacing the pill (status slot).
     *     @type array  $primary_action Optional. ONE button: `label`, `url` (a link) or `id` (a button), `attributes` (data-/aria- only).
     *     @type array  $more_actions   Optional. Menu entries: `label`, `url`, `danger` (bool).
     *     @type array  $summary        Optional. Summary cards: `label`, `value`, `hint`.
     *     @type array  $tabs           Optional. Tab definitions (see normalize_tabs()).
     *     @type array  $boxes          Cards: `id => { title, html, tab, area, order, action, section }` (`html` is trusted, already rendered).
     *     @type array  $addons         Optional. Cards of third parties (same shape).
     *     @type array  $rest           Optional. Section saving: `url` (route with the item id, no trailing slash), `nonce` (wp_rest).
     *     @type string $active         Optional. Id of the tab open first.
     * }
     * @return string HTML.
     */
    public static function render(array $args)
    {
        $args    = array_merge(array(
            'id' => 'ewp-layout', 'title' => '', 'status' => array(), 'status_html' => '', 'primary_action' => array(), 'more_actions' => array(),
            'summary' => array(), 'tabs' => array(), 'boxes' => array(), 'addons' => array(), 'rest' => array(), 'active' => '',
        ), $args);
        $grouped = self::group((array) $args['boxes'], (array) $args['tabs'], (array) $args['addons']);
        $loader  = new Template_Loader();
        $panels  = array();
        foreach ($grouped['tabs'] as $id => $tab) {
            $panels[] = array(
                'id'    => $id,
                'label' => $tab['label'],
                'inner' => $loader->render('admin-view/tabbed-layout-panel', array('tab' => $tab, 'rest' => !empty($args['rest']))),
            );
        }
        $tabs_html = (new Tab_Field($loader))->render_panels($panels, array('variant' => 'layout', 'label' => '', 'explanation' => '', 'active' => (string) $args['active']));

        return $loader->render('admin-view/tabbed-layout', array(
            'args'      => $args,
            'header'    => $grouped['header'],
            'tabs_html' => $tabs_html,
        ));
    }

    /**
     * Render one card (section).
     *
     * @param string $id  Box id.
     * @param array  $box `title`, `html`, `action` (`label`, `url` | `id`), `section` (false = never saved through REST).
     * @param bool   $rest Whether the layout saves sections through REST.
     * @return string HTML.
     */
    public static function render_card($id, array $box, $rest)
    {
        return (new Template_Loader())->render('admin-view/tabbed-layout-card', array('id' => $id, 'box' => $box, 'rest' => $rest));
    }
}
