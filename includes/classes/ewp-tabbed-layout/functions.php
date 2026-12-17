<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Render the tabbed edit layout on any admin screen.
 *
 * @param array $args See EWP\Layout\Tabbed_Layout::render() (id, title, status, primary_action, more_actions, summary, tabs, boxes, addons, rest, active).
 * @return string HTML, to echo inside a `.wrap`.
 * @since 1.18.0
 */
function ewp_render_tabbed_layout(array $args)
{
    /**
     * Filters the arguments of a tabbed layout before it is rendered.
     *
     * @since 1.18.0
     *
     * @param array $args Layout arguments (see ewp_render_tabbed_layout()).
     */
    return \EWP\Layout\Tabbed_Layout::render(apply_filters('ewp_tabbed_layout_args', $args));
}
