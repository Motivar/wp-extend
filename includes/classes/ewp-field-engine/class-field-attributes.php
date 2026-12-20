<?php

namespace EWP\Fields;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Normalises and renders the `attributes` array of a field definition.
 *
 * @package EWP\Fields
 * @since 1.14.0
 */
final class Field_Attributes
{
    /**
     * Normalise raw attributes: array values become comma lists, the
     * placeholder is translated.
     *
     * @param array $attributes Raw `attributes` of a field definition.
     * @return array<string, string> Key => unescaped scalar value.
     */
    public static function prepare(array $attributes)
    {
        $prepared = array();
        foreach ($attributes as $key => $value) {
            if (is_array($value)) {
                $value = implode(',', $value);
            }
            if ('placeholder' === $key) {
                $value = __($value, 'extend-wp'); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- labels defined by the plugin registering the field / content type, translated with that plugin's .po (intended).
            }
            $prepared[$key] = $value;
        }
        return $prepared;
    }

    /**
     * Render attributes as escaped `key="value"` pairs separated by spaces.
     *
     * @param array<string, string> $attributes Prepared attributes.
     * @param string[]              $skip       Keys the template already prints itself (never printed twice).
     * @return string Escaped markup, '' when empty.
     */
    public static function render(array $attributes, array $skip = array())
    {
        $pairs = array();
        foreach ($attributes as $key => $value) {
            if (in_array($key, $skip, true)) {
                continue;
            }
            $pairs[] = esc_attr($key) . '="' . esc_attr($value) . '"';
        }
        return implode(' ', $pairs);
    }

    /**
     * Template defaults overridden by the field's attributes (attributes win),
     * so each attribute is printed once.
     *
     * @since 1.19.3
     * @param array<string, string> $defaults   Attributes the template wants when the field sets none, e.g. `array('rows' => '5')`.
     * @param array<string, string> $attributes Prepared attributes of the field.
     * @return array<string, string> Merged attributes, defaults first.
     */
    public static function with_defaults(array $defaults, array $attributes)
    {
        return array_merge($defaults, $attributes);
    }

    /**
     * Join the computed classes with a `class` set in the attributes.
     *
     * @since 1.19.3
     * @param string                $classes    Classes computed by the renderer (the scripts rely on them).
     * @param array<string, string> $attributes Prepared attributes of the field.
     * @return string Space separated, de-duplicated class list.
     */
    public static function merge_classes($classes, array $attributes)
    {
        $extra = isset($attributes['class']) ? (string) $attributes['class'] : '';
        $all   = preg_split('/\s+/', trim($classes . ' ' . $extra), -1, PREG_SPLIT_NO_EMPTY);
        return implode(' ', array_unique($all));
    }
}
