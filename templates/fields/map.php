<?php
/**
 * Field template: case `map` (search box, map canvas and lat/lng/address inputs).
 *
 * Override in a theme at `extend-wp/fields/map.php`. Lines end in `?>` so PHP
 * drops the newline: the markup must not gain whitespace text nodes.
 *
 * @var array $variables {
 *     @type string $meta     Input name (meta key).
 *     @type string $id       DOM id base.
 *     @type string $lat      Latitude.
 *     @type string $lng      Longitude.
 *     @type string $address  Address.
 *     @type bool   $required Search box carries required="true".
 *     @type string $mode     `marker` (default) or `polygon`.
 *     @type string $polygon  Polygon mode: stored GeoJSON string.
 *     @type array  $others   Polygon mode: GeoJSON strings of other areas.
 * }
 *
 * @since 1.14.0 (polygon mode 1.19.0)
 */

if (!defined('ABSPATH')) {
    exit;
}

$id      = $variables['id'];
$polygon = isset($variables['mode']) && 'polygon' === $variables['mode'];
$canvas  = $polygon ? ' data-ewp-map-mode="polygon" data-ewp-map-others="' . esc_attr(wp_json_encode(isset($variables['others']) ? $variables['others'] : array())) . '"' : '';
$toolbar = array(
    'draw'   => __('Draw', 'extend-wp'),
    'undo'   => __('Undo last point', 'extend-wp'),
    'finish' => __('Finish', 'extend-wp'),
    'clear'  => __('Clear', 'extend-wp'),
);
?>
<input id="awm_map<?php echo esc_attr($id); ?>_search_box" class="controls" type="text" placeholder="<?php echo esc_attr__('Type to search', 'extend-wp'); ?>" value="<?php echo esc_attr($variables['address']); ?>" <?php echo $variables['required'] ? 'required="true"' : ''; ?> data-ewp-noenter><?php if ($polygon) { ?><div class="ewp-map-toolbar" role="toolbar" aria-label="<?php echo esc_attr__('Polygon tools', 'extend-wp'); ?>"><?php foreach ($toolbar as $action => $label) { ?><button type="button" class="button<?php echo 'draw' === $action ? ' button-primary' : ''; ?>" data-ewp-map-action="<?php echo esc_attr($action); ?>"><?php echo esc_html($label); ?></button><?php } ?></div><?php } ?><div class="awm_map" id="awm_map<?php echo esc_attr($id); ?>"<?php echo $canvas; // phpcs:ignore WordPress.Security.EscapeOutput ?>></div><input type="hidden" name="<?php echo esc_attr($variables['meta']); ?>[lat]" id="awm_map<?php echo esc_attr($id); ?>_lat" value="<?php echo esc_attr($variables['lat']); ?>" /><input type="hidden" name="<?php echo esc_attr($variables['meta']); ?>[lng]" id="awm_map<?php echo esc_attr($id); ?>_lng" value="<?php echo esc_attr($variables['lng']); ?>" /><input type="hidden" name="<?php echo esc_attr($variables['meta']); ?>[address]" id="awm_map<?php echo esc_attr($id); ?>_address" value="<?php echo esc_attr($variables['address']); ?>" /><?php if ($polygon) { ?><input type="hidden" name="<?php echo esc_attr($variables['meta']); ?>[polygon]" id="awm_map<?php echo esc_attr($id); ?>_polygon" value="<?php echo esc_attr($variables['polygon']); ?>" /><?php } ?>