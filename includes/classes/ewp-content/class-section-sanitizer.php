<?php

namespace EWP\Content;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Sanitizes the values of one section (metabox) saved through the tabbed layout's REST route.
 *
 * The classic form post stores what the browser sent; the REST save is reachable by scripts, so each
 * value is cleaned by the field's `case` / `type` before it is written. Pure functions of (field, value).
 *
 * @package EWP\Content
 * @since 1.18.0
 */
final class Section_Sanitizer
{
    /**
     * Sanitize submitted values against a field library.
     *
     * @param array $library Field library keyed by meta key.
     * @param array $meta    Submitted values keyed by meta key; keys outside the library are passed through the default cleaner.
     * @return array Sanitized values, same keys.
     */
    public static function sanitize(array $library, array $meta)
    {
        $clean = array();
        foreach ($meta as $key => $value) {
            $clean[$key] = self::sanitize_value(isset($library[$key]) && is_array($library[$key]) ? $library[$key] : array(), $value);
        }

        return $clean;
    }

    /**
     * Sanitize one value by its field definition; arrays are cleaned element by element.
     *
     * @param array $field Field definition (`case`, `type`).
     * @param mixed $value Submitted value.
     * @return mixed Sanitized value.
     */
    public static function sanitize_value(array $field, $value)
    {
        if (is_array($value)) {
            return array_map(function ($item) use ($field) {
                return self::sanitize_value(array('case' => 'nested'), $item);
            }, $value);
        }
        if (is_bool($value) || is_int($value) || is_float($value) || null === $value) {
            return $value;
        }
        $value = (string) $value;
        $case  = isset($field['case']) ? (string) $field['case'] : '';
        $type  = isset($field['type']) ? (string) $field['type'] : 'text';

        switch ($case) {
            case 'textarea':
            case 'nested':
                return sanitize_textarea_field($value);
            case 'wysiwyg':
            case 'html':
                return wp_kses_post($value);
            case 'input':
                return self::sanitize_input($type, $value);
            default:
                return sanitize_text_field($value);
        }
    }

    /**
     * Sanitize an `input` field by its HTML type.
     *
     * @param string $type  Input type (`text`, `number`, `email`, `url`, `password`, `checkbox`, …).
     * @param string $value Submitted value.
     * @return string
     */
    private static function sanitize_input($type, $value)
    {
        switch ($type) {
            case 'number':
                return is_numeric($value) ? $value : '';
            case 'email':
                return sanitize_email($value);
            case 'url':
                return esc_url_raw($value);
            case 'password':
                return $value; // Encrypted or masked by the save; cleaning would corrupt secrets.
            case 'checkbox':
                return '' === $value ? '' : '1';
            default:
                return sanitize_text_field($value);
        }
    }
}
