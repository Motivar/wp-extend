<?php

namespace EWP\Fields\Types;

use EWP\Fields\Field_Context;
use EWP\Fields\Field_Output;
use EWP\Fields\Field_Type;
use EWP\Fields\Map_Polygon;
use EWP\Fields\Template_Loader;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Case `map`: a Google-map picker; the value is `array( lat, lng, address )`.
 * With `'map_mode' => 'polygon'` the value also carries `polygon`, a GeoJSON
 * Polygon/MultiPolygon string; `'show_others' => 'post_type'` draws that type's
 * areas faintly. See docs/map-polygon.md.
 *
 * The row wrapper gets `awm-cls-100`. Markup lives in templates/fields/map.php.
 *
 * @package EWP\Fields
 * @since 1.14.0
 */
final class Map_Field implements Field_Type
{
    /** @var Template_Loader Template resolver. */
    private $templates;

    /**
     * @param Template_Loader $templates Template resolver.
     */
    public function __construct(Template_Loader $templates)
    {
        $this->templates = $templates;
    }

    /**
     * Field case handled.
     *
     * @return string
     */
    public function case_name()
    {
        return 'map';
    }

    /**
     * Render the map picker.
     *
     * @param Field_Context $context Resolved field state.
     * @return Field_Output
     */
    public function render(Field_Context $context)
    {
        $value = self::normalise($context->value());
        $mode  = Map_Polygon::is_polygon_field($context->field()) ? 'polygon' : 'marker';
        $html  = $this->templates->render('fields/map', array(
            'meta'     => $context->name(),
            'id'       => $context->id(),
            'lat'      => $value['lat'],
            'lng'      => $value['lng'],
            'address'  => $value['address'],
            'required' => $context->required(),
            'mode'     => $mode,
            'polygon'  => 'polygon' === $mode ? $this->stored_polygon($context) : '',
            'others'   => 'polygon' === $mode ? $this->other_polygons($context) : array(),
        ));
        return (new Field_Output($html))->with_wrapper_classes(array('awm-cls-100'));
    }

    /**
     * Sanitized polygon GeoJSON stored in the value ('' when none).
     *
     * @param Field_Context $context Resolved field state.
     * @return string
     */
    private function stored_polygon(Field_Context $context)
    {
        $value = $context->value();
        return is_array($value) && isset($value['polygon']) ? Map_Polygon::sanitize($value['polygon']) : '';
    }

    /**
     * Other areas of the `show_others` post type, as GeoJSON strings.
     *
     * @param Field_Context $context Resolved field state.
     * @return string[]
     */
    private function other_polygons(Field_Context $context)
    {
        $post_type = (string) $context->field('show_others', '');
        if ('' === $post_type) {
            return array();
        }
        return Map_Polygon::others($post_type, (string) $context->name(), (int) $context->object_id());
    }

    /**
     * Pick lat, lng and address from a stored value; missing parts are ''.
     *
     * @param mixed $value Stored value.
     * @return array{lat:string, lng:string, address:string}
     */
    public static function normalise($value)
    {
        $value = is_array($value) ? $value : array();
        return array(
            'lat'     => !empty($value['lat']) ? $value['lat'] : '',
            'lng'     => !empty($value['lng']) ? $value['lng'] : '',
            'address' => !empty($value['address']) ? $value['address'] : '',
        );
    }
}
