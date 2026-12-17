<?php
/**
 * One card (section) of the tabbed edit layout.
 *
 * A card saved through REST carries `data-ewp-section` and its own Save button (hidden until a field changes).
 *
 * @var array $variables {
 *     @type string $id   Box id (the section id).
 *     @type array  $box  `title`, `html` (trusted, rendered), `action` (`label`, `url` | `id`), `section` (false = not saved through REST).
 *     @type bool   $rest Whether the layout saves sections through REST.
 * }
 *
 * @since 1.18.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$id        = $variables['id'];
$box       = $variables['box'];
$action    = isset($box['action']) && is_array($box['action']) && !empty($box['action']['label']) ? $box['action'] : array();
$saveable  = $variables['rest'] && (!isset($box['section']) || false !== $box['section']);
$heading   = 'ewp-card-title-' . sanitize_html_class($id);
?>
<section class="ewp-card" id="ewp-card-<?php echo esc_attr($id); ?>" aria-labelledby="<?php echo esc_attr($heading); ?>"<?php echo $saveable ? ' data-ewp-section="' . esc_attr($id) . '"' : ''; ?>>
    <div class="ewp-card__header">
        <h2 class="ewp-card__title" id="<?php echo esc_attr($heading); ?>"><?php echo esc_html(isset($box['title']) ? $box['title'] : ''); ?></h2>
        <?php if ($action && !empty($action['url'])) : ?>
            <a class="ewp-button ewp-button--text" href="<?php echo esc_url($action['url']); ?>"><?php echo esc_html($action['label']); ?></a>
        <?php elseif ($action) : ?>
            <button type="button" class="ewp-button ewp-button--text"<?php echo !empty($action['id']) ? ' id="' . esc_attr($action['id']) . '"' : ''; ?>><?php echo esc_html($action['label']); ?></button>
        <?php endif; ?>
    </div>
    <div class="ewp-card__body"><?php echo isset($box['html']) ? $box['html'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- rendered by the field engine / the box callback. ?></div>
    <?php if ($saveable) : ?>
        <div class="ewp-card__footer" hidden>
            <button type="button" class="ewp-button ewp-button--primary" data-ewp-section-save="1"><?php esc_html_e('Save changes', 'extend-wp'); ?></button>
        </div>
    <?php endif; ?>
</section>
