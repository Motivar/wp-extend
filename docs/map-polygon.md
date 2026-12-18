# Map field: polygon mode

The `map` field picks one marker by default. With `'map_mode' => 'polygon'` it lets admins draw one or more areas instead (since 1.19.0). Fields without `map_mode` are unchanged.

```php
'service_area' => array(
    'case'        => 'map',
    'label'       => 'Service area',
    'map_mode'    => 'polygon',   // default 'marker'
    'show_others' => 'branch',    // optional: post type whose areas are drawn faintly
),
```

| Option | Type | Default | Meaning |
|---|---|---|---|
| `map_mode` | `marker`\|`polygon` | `marker` | `polygon` shows the drawing toolbar and a hidden `polygon` input. |
| `show_others` | string (post type) | none | Areas stored by other posts of that type under the same meta key are drawn read-only, faint, for context (max 200, the current post is left out). |

## Editing

Own click-to-add-vertex editor on `google.maps.Polygon` with `editable: true`; the deprecated Google Drawing library is **not** loaded (the maps URL keeps `libraries=places`). Buttons: **Draw** (click the map to add points), **Undo last point**, **Finish** (needs 3 points; an unfinished shape is finished on submit), **Clear**. Drag vertices to edit finished shapes. The same map also holds the point marker (since 1.19.2): while **not** drawing, a map click or a Places search result moves the marker and fills the hidden lat/lng/address inputs, exactly as in marker mode (same `placeMarker()` code); while drawing, clicks add vertices instead and a search result only moves the view. Holes are not editable: an existing hole is dropped when the area is edited.

## Stored value

The meta value stays `array( lat, lng, address )`, plus `polygon`: a GeoJSON `Polygon` (one area) or `MultiPolygon` (several) string, `[lng, lat]` positions.

Sanitized on save (`EWP\Fields\Map_Polygon::sanitize()`, called by `Meta_Saver`) and again on render: valid JSON, type `Polygon` or `MultiPolygon`, closed rings of at least 4 positions, numeric `lng` in [-180, 180] and `lat` in [-90, 90], at most 500 vertices in total. Anything else is dropped (the `polygon` key is removed, marker data is kept).

## Code

- PHP: `includes/classes/ewp-field-engine/class-map-polygon.php`, `types/class-map-field.php`, `templates/fields/map.php`.
- JS: `assets/js/modules/awm-maps-module.js` (editor), `assets/js/modules/ewp-map-polygon.js` (pure GeoJSON build / parse / sanitize helpers, tested in `assets/js/modules/test/ewp-map-polygon.test.js`).
- PHPUnit: `tests/test-map-polygon-test.php`.
