<?php
/**
 * Field template: case `awm_tab` (also the tab bar of the tabbed edit layout, docs/tabbed-layout.md).
 *
 * Override in a theme at `extend-wp/fields/tabs.php`. Lines end in `?>` so
 * PHP drops the newline: the markup must not gain whitespace text nodes.
 * The first tab is open (`aria-selected`, `.active`; the other panels carry
 * `hidden`); a delegated listener (`data-ewp-action="open-tab"`) calls
 * `awm_open_tab()`, arrow keys / Home / End move between tabs and the open
 * tab is remembered in the URL hash (`#tab-{id}`). Tab and panel ids
 * (`{id}_tab`, `{id}_content_tab`) and the `awm_tablinks` / `awm_tabcontent`
 * classes are unchanged for external scripts.
 *
 * @var array $variables {
 *     @type \EWP\Fields\Field_Context|null $context     Resolved field state; null for the layout.
 *     @type array                          $panels      Per tab: `id`, `label`, `inner` (rendered content).
 *     @type string                         $label       Optional. Title above the tab bar (default: the field label).
 *     @type string                         $explanation Optional. Text above each panel (default: the field explanation).
 *     @type string                         $variant     Optional. `field` (default) or `layout` (tabbed edit layout).
 *     @type string                         $active      Optional. Id of the open tab (default: the first).
 * }
 *
 * @since 1.14.0
 * @since 1.18.1 The open panel carries `style="display: block;"` (closed: `hidden` + `display: none`) so an old
 *              stylesheet with `.awm_tabcontent{display:none}` cannot hide it.
 * @since 1.18.0 Modern look: role=tablist/tab/tabpanel, buttons, `hidden` panels, `ewp-tabs` classes.
 */

if (!defined('ABSPATH')) {
    exit;
}

$context     = isset($variables['context']) ? $variables['context'] : null;
$label       = isset($variables['label']) ? $variables['label'] : ($context ? $context->field('label', '') : '');
$explanation = isset($variables['explanation']) ? $variables['explanation'] : ($context ? $context->explanation() : '');
$variant     = isset($variables['variant']) ? sanitize_html_class($variables['variant']) : 'field';
$ids         = array_column($variables['panels'], 'id');
$active      = isset($variables['active']) && in_array($variables['active'], $ids, true) ? $variables['active'] : reset($ids);
?>
<div class="awm-tab-wrapper ewp-tabs ewp-tabs--<?php echo esc_attr($variant); ?>" data-ewp-tabs="1"><?php
if ('' !== (string) $label) :
?><div class="awm-tab-wrapper-title ewp-tabs__title"><?php echo wp_kses_post($label); ?></div><?php
endif;
?><div class="awm-tab ewp-tabs__list" role="tablist"><?php
foreach ($variables['panels'] as $panel) :
    $is_open = $panel['id'] === $active;
?><button type="button" role="tab" id="<?php echo esc_attr($panel['id']); ?>_tab" class="awm_tablinks ewp-tabs__tab <?php echo $is_open ? 'awm-tab-show active' : ''; ?>" aria-selected="<?php echo $is_open ? 'true' : 'false'; ?>" aria-controls="<?php echo esc_attr($panel['id']); ?>_content_tab" tabindex="<?php echo $is_open ? '0' : '-1'; ?>" data-ewp-action="open-tab" data-ewp-tab="<?php echo esc_attr($panel['id']); ?>"><?php echo wp_kses_post($panel['label']); ?></button><?php
endforeach;
?></div><?php
foreach ($variables['panels'] as $panel) :
    $is_open = $panel['id'] === $active;
?><div id="<?php echo esc_attr($panel['id']); ?>_content_tab" class="awm_tabcontent ewp-tabs__panel" role="tabpanel" aria-labelledby="<?php echo esc_attr($panel['id']); ?>_tab"<?php echo $is_open ? ' style="display: block;"' : ' hidden style="display: none;"'; ?>><?php
    if ($explanation) :
?><div class="tab-explanation"><?php echo wp_kses_post($explanation); ?></div><?php
    endif;
    echo $panel['inner']; // phpcs:ignore WordPress.Security.EscapeOutput -- awm_show_content() / layout output.
?></div><?php
endforeach;
?></div><?php
