<?php
/**
 * Tabbed edit layout: header, summary cards and the tab bar (docs/tabbed-layout.md).
 *
 * @var array $variables {
 *     @type array  $args      Layout arguments (EWP\Layout\Tabbed_Layout::render()).
 *     @type array  $header    Boxes placed in the `header` area.
 *     @type string $tabs_html Rendered tab bar and panels (the awm_tab component).
 * }
 *
 * @since 1.18.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$args   = $variables['args'];
$status = is_array($args['status']) ? $args['status'] : array();
$tone   = isset($status['tone']) ? sanitize_html_class($status['tone']) : 'neutral';
$action = is_array($args['primary_action']) ? $args['primary_action'] : array();
$rest   = is_array($args['rest']) ? $args['rest'] : array();
?>
<div id="<?php echo esc_attr($args['id']); ?>" class="ewp-layout"<?php
if (!empty($rest['url'])) :
?> data-ewp-rest-url="<?php echo esc_url($rest['url']); ?>" data-ewp-rest-nonce="<?php echo esc_attr(isset($rest['nonce']) ? $rest['nonce'] : ''); ?>" data-ewp-msg-saved="<?php esc_attr_e('Saved.', 'extend-wp'); ?>" data-ewp-msg-saving="<?php esc_attr_e('Saving…', 'extend-wp'); ?>" data-ewp-msg-error="<?php esc_attr_e('Could not save. Try again.', 'extend-wp'); ?>"<?php
endif;
?>>
    <header class="ewp-layout__header">
        <div class="ewp-layout__heading">
            <h1 class="ewp-layout__title"><?php echo esc_html($args['title']); ?></h1>
            <?php if (!empty($args['status_html'])) : echo wp_kses_post($args['status_html']); elseif (!empty($status['label'])) : ?>
                <span class="ewp-pill ewp-pill--<?php echo esc_attr($tone); ?>"><?php echo esc_html($status['label']); ?></span>
            <?php endif; ?>
        </div>
        <div class="ewp-layout__actions">
            <?php if (!empty($args['more_actions'])) : ?>
                <div class="ewp-menu" data-ewp-menu="1">
                    <button type="button" class="ewp-button ewp-button--secondary" aria-haspopup="true" aria-expanded="false" data-ewp-menu-toggle="1"><?php esc_html_e('More actions', 'extend-wp'); ?></button>
                    <ul class="ewp-menu__list" role="menu" hidden>
                        <?php foreach ($args['more_actions'] as $item) : ?>
                            <li role="none"><a role="menuitem" class="ewp-menu__item<?php echo !empty($item['danger']) ? ' ewp-menu__item--danger' : ''; ?>" href="<?php echo esc_url(isset($item['url']) ? $item['url'] : '#'); ?>"><?php echo esc_html(isset($item['label']) ? $item['label'] : ''); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <?php if (!empty($action['label'])) : ?>
                <?php if (!empty($action['url'])) : ?>
                    <a class="ewp-button ewp-button--primary" href="<?php echo esc_url($action['url']); ?>"><?php echo esc_html($action['label']); ?></a>
                <?php else : ?>
                    <button type="button" class="ewp-button ewp-button--primary"<?php echo !empty($action['id']) ? ' id="' . esc_attr($action['id']) . '"' : ''; ?>><?php echo esc_html($action['label']); ?></button>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </header>
    <?php if (!empty($variables['header'])) : ?>
        <div class="ewp-layout__header-cards">
            <?php foreach ($variables['header'] as $id => $box) : echo \EWP\Layout\Tabbed_Layout::render_card($id, $box, false); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the card template. ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if (!empty($args['summary'])) : ?>
        <ul class="ewp-summary">
            <?php foreach ($args['summary'] as $card) : ?>
                <li class="ewp-summary__card">
                    <span class="ewp-label"><?php echo esc_html(isset($card['label']) ? $card['label'] : ''); ?></span>
                    <strong class="ewp-summary__value"><?php echo esc_html(isset($card['value']) ? $card['value'] : ''); ?></strong>
                    <?php if (!empty($card['hint'])) : ?><span class="ewp-summary__hint"><?php echo esc_html($card['hint']); ?></span><?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php echo $variables['tabs_html']; // phpcs:ignore WordPress.Security.EscapeOutput -- the awm_tab template escapes its own values. ?>
    <div class="ewp-snackbar" role="status" aria-live="polite" hidden></div>
</div>
