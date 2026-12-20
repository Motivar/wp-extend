<?php
/**
 * Field template: case `input`, type `hidden` (rendered bare, no label or wrapper).
 *
 * Override in a theme at `extend-wp/fields/input-hidden.php`.
 *
 * @var array $variables {
 *     @type \EWP\Fields\Field_Context $context Resolved field state.
 * }
 *
 * @since 1.14.0
 */

if (!defined('ABSPATH')) {
    exit;
}

$context    = $variables['context'];
$attributes = $context->attributes();
?>
<input type="hidden"
    name="<?php echo esc_attr($context->name()); ?>"
    id="<?php echo esc_attr($context->id()); ?>"
    value="<?php echo esc_attr($context->value()); ?>"
    <?php echo \EWP\Fields\Field_Attributes::render($attributes, array('type', 'name', 'id', 'value', 'class')); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Field_Attributes::render(), escaped per pair. ?>
    class="<?php echo esc_attr(\EWP\Fields\Field_Attributes::merge_classes($context->classes(), $attributes)); ?>"
    <?php echo $context->required() ? 'required="true"' : ''; ?>/><?php
