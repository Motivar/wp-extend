<?php

namespace EWP\Fields;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Polygon mode of the `map` field: GeoJSON sanitizing and the "other areas" lookup.
 *
 * The polygon is stored as a GeoJSON `Polygon` or `MultiPolygon` string under the
 * `polygon` key of the map value (`array( lat, lng, address, polygon )`). Pure
 * functions, no hidden state; the JS twin lives in assets/js/modules/ewp-map-polygon.js.
 *
 * @package EWP\Fields
 * @since 1.19.0
 */
final class Map_Polygon
{
    /** Maximum number of vertices (all rings together) accepted per value. */
    const MAX_VERTICES = 500;

    /** Maximum number of other areas drawn for context. */
    const MAX_OTHERS = 200;

    /**
     * Whether a field definition asks for polygon mode.
     *
     * @param array $field Prepared field definition (`map_mode`).
     * @return bool
     */
    public static function is_polygon_field(array $field)
    {
        return isset($field['map_mode']) && 'polygon' === $field['map_mode'];
    }

    /**
     * Clean a stored/posted polygon value.
     *
     * @param mixed $raw GeoJSON string (or an already decoded array).
     * @return string Canonical GeoJSON string; '' when the value is empty or invalid.
     */
    public static function sanitize($raw)
    {
        if (is_array($raw)) {
            $data = $raw;
        } elseif (is_string($raw) && '' !== trim($raw)) {
            $data = json_decode($raw, true);
            if (null === $data) {
                $data = json_decode(wp_unslash($raw), true); // Posted data may still be slashed.
            }
        } else {
            return '';
        }
        if (!is_array($data) || !isset($data['type'], $data['coordinates']) || !is_array($data['coordinates'])) {
            return '';
        }
        $count = 0;
        if ('Polygon' === $data['type']) {
            $coordinates = self::clean_polygon($data['coordinates'], $count);
        } elseif ('MultiPolygon' === $data['type']) {
            $coordinates = self::clean_multi($data['coordinates'], $count);
        } else {
            return '';
        }
        if (null === $coordinates || $count > self::MAX_VERTICES) {
            return '';
        }
        return wp_json_encode(array('type' => $data['type'], 'coordinates' => $coordinates));
    }

    /**
     * Clean a MultiPolygon coordinate list.
     *
     * @param array $polygons List of polygon coordinate lists.
     * @param int   $count    Running vertex count (by reference).
     * @return array|null Cleaned coordinates; null when anything is invalid.
     */
    private static function clean_multi(array $polygons, &$count)
    {
        $out = array();
        foreach ($polygons as $polygon) {
            $clean = is_array($polygon) ? self::clean_polygon($polygon, $count) : null;
            if (null === $clean) {
                return null;
            }
            $out[] = $clean;
        }
        return $out ? $out : null;
    }

    /**
     * Clean one polygon (list of linear rings).
     *
     * @param array $rings Linear rings, each a list of `[lng, lat]`.
     * @param int   $count Running vertex count (by reference).
     * @return array|null Cleaned rings; null when anything is invalid.
     */
    private static function clean_polygon(array $rings, &$count)
    {
        $out = array();
        foreach ($rings as $ring) {
            if (!is_array($ring) || count($ring) < 4 || $count + count($ring) > self::MAX_VERTICES) {
                return null;
            }
            $clean_ring = array();
            foreach ($ring as $position) {
                $point = self::clean_position($position);
                if (null === $point) {
                    return null;
                }
                $clean_ring[] = $point;
                ++$count;
            }
            if ($clean_ring[0] !== $clean_ring[count($clean_ring) - 1]) {
                return null;
            }
            $out[] = $clean_ring;
        }
        return $out ? $out : null;
    }

    /**
     * Clean one `[lng, lat]` position.
     *
     * @param mixed $position Candidate position.
     * @return float[]|null `[lng, lat]` rounded to 7 decimals; null when invalid.
     */
    private static function clean_position($position)
    {
        if (!is_array($position) || 2 !== count($position) || !isset($position[0], $position[1])) {
            return null;
        }
        foreach ($position as $number) {
            if (is_bool($number) || !is_numeric($number) || !is_finite((float) $number)) {
                return null;
            }
        }
        $lng = (float) $position[0];
        $lat = (float) $position[1];
        if ($lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
            return null;
        }
        return array(round($lng, 7), round($lat, 7));
    }

    /**
     * Sanitize the `polygon` key of a posted map value; other values pass through.
     *
     * Only arrays shaped like a map value (subset of lat, lng, address, polygon) are touched.
     *
     * @param mixed $value Posted meta value.
     * @return mixed The value, with `polygon` cleaned (dropped when invalid).
     */
    public static function sanitize_map_value($value)
    {
        if (!is_array($value) || !array_key_exists('polygon', $value)) {
            return $value;
        }
        if (array_diff_key($value, array_flip(array('lat', 'lng', 'address', 'polygon')))) {
            return $value;
        }
        $value['polygon'] = self::sanitize($value['polygon']);
        if ('' === $value['polygon']) {
            unset($value['polygon']);
        }
        return $value;
    }

    /**
     * Polygons of other posts of a type, for the faint read-only layer.
     *
     * @param string $post_type Post type to read.
     * @param string $meta_key  Meta key that holds the map value.
     * @param int    $exclude   Post id left out (the one being edited).
     * @return string[] Sanitized GeoJSON strings.
     */
    public static function others($post_type, $meta_key, $exclude = 0)
    {
        if (!$post_type || !post_type_exists($post_type) || '' === $meta_key) {
            return array();
        }
        $ids = get_posts(array(
            'post_type'              => $post_type,
            'post_status'            => 'any',
            'posts_per_page'         => self::MAX_OTHERS,
            'fields'                 => 'ids',
            'post__not_in'           => $exclude ? array((int) $exclude) : array(),
            'meta_key'               => $meta_key,
            'no_found_rows'          => true,
            'update_post_term_cache' => false,
        ));
        $out = array();
        foreach ($ids as $id) {
            $value = get_post_meta($id, $meta_key, true);
            $clean = is_array($value) && isset($value['polygon']) ? self::sanitize($value['polygon']) : '';
            if ('' !== $clean) {
                $out[] = $clean;
            }
        }
        return $out;
    }
}
