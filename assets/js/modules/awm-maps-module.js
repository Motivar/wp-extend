/**
 * Maps Module
 * Handles Google Maps initialization and marker management
 * Lazy-loaded only when map fields are present
 */

import { buildGeoJson, parseGeoJson, sanitizeGeoJson, canFinish, clickTarget, hasPoint, pointsToRing, polygonOptions } from './ewp-map-polygon';

const POLYGON_STYLE = { fillColor: '#3858e9', fillOpacity: 0.25, strokeColor: '#3858e9', strokeWeight: 2 };
const OTHER_STYLE = { fillColor: '#3858e9', fillOpacity: 0.08, strokeColor: '#3858e9', strokeOpacity: 0.3, strokeWeight: 1, clickable: false };

let markers = [];
let awm_map_options = [];
let awm_call_map = false;

/**
 * Initialize maps if present on the page
 */
function awm_add_map() {
    const map = document.getElementsByClassName("awm_map");
    if (typeof (map) != 'undefined' && map != null && map.length > 0 && typeof (awmGlobals) != 'undefined' && awmGlobals != null && !awm_call_map) {
        awm_call_map = true;
        awm_ajax_call({
            method: 'GET',
            url: awmGlobals.url + '/wp-json/extend-wp/v1/awm-map-options/',
            callback: 'awm_call_maps_api'
        });
    }
}

/**
 * Load Google Maps API and initialize maps
 * @param {Object} data Map options from API
 */
function awm_call_maps_api(data) {
    awm_map_options = data;
    let src = "//maps.googleapis.com/maps/api/js?libraries=places&callback=awmInitMap";
    if (awm_map_options.key !== null) {
        src += '&key=' + awm_map_options.key;
    }
    const script = document.createElement("script");
    script.type = "text/javascript";
    script.src = src;
    script.async = true;
    script.defer = true;
    document.body.appendChild(script);
}

/**
 * Initialize all Google Maps on the page
 */
function awmInitMap() {
    const maps = document.getElementsByClassName("awm_map");

    for (let i = 0; i < maps.length; i++) {
        const map_id = maps[i].id;
        const myLatlng = {
            lat: parseFloat(document.getElementById(map_id + '_lat').value !== '' ? document.getElementById(map_id + '_lat').value : awm_map_options['lat']),
            lng: parseFloat(document.getElementById(map_id + '_lat').value !== '' ? document.getElementById(map_id + '_lng').value : awm_map_options['lng'])
        };

        const map = new google.maps.Map(document.getElementById(map_id), {
            zoom: 10,
            center: myLatlng,
        });
        const polygonMode = maps[i].dataset.ewpMapMode === 'polygon';
        const editor = polygonMode ? initPolygonMap(map, map_id, maps[i]) : null;
        const drawing = () => !!editor && editor.isDrawing();
        if (!polygonMode || hasPoint(document.getElementById(map_id + '_lat').value, document.getElementById(map_id + '_lng').value)) {
            markers.push(new google.maps.Marker({
                position: myLatlng,
                map: map
            }));
        }
        google.maps.event.addListener(map, 'click', function (event) {
            if (clickTarget(drawing()) === 'marker') {
                placeMarker(map, event.latLng, map_id);
            }
        });
        if (polygonMode) {
            bindSearchBox(map, map_id, function (place) {
                if (clickTarget(drawing()) === 'marker') {
                    placeMarker(map, place.geometry.location, map_id);
                }
                fitPlace(map, place);
            });
            continue;
        }

        // Search box initialization
        const input = document.getElementById(map_id + '_search_box');
        const searchBox = new google.maps.places.SearchBox(input);

        // Bias the SearchBox results towards current map's viewport
        map.addListener('bounds_changed', function () {
            searchBox.setBounds(map.getBounds());
        });
        searchBox.addListener('places_changed', function () {
            const places = searchBox.getPlaces();

            if (places.length == 0) {
                return;
            }

            // For each place, get the icon, name and location
            let bounds = new google.maps.LatLngBounds();
            places.forEach(function (place) {
                if (!place.geometry) {
                    console.log("Returned place contains no geometry");
                    return;
                }

                placeMarker(map, place.geometry.location, map_id);
                map.fitBounds(bounds);
            });
        });
    }
}

/**
 * Wire the Places search box of a map to a callback with the chosen location.
 *
 * @param {Object} map Google Maps instance.
 * @param {string} map_id Map element ID.
 * @param {Function} onPlace Called with the first place that has a geometry.
 */
function bindSearchBox(map, map_id, onPlace) {
    const input = document.getElementById(map_id + '_search_box');
    const searchBox = new google.maps.places.SearchBox(input);
    map.addListener('bounds_changed', function () {
        searchBox.setBounds(map.getBounds());
    });
    searchBox.addListener('places_changed', function () {
        const place = searchBox.getPlaces().find(function (item) {
            return item.geometry;
        });
        if (place) {
            onPlace(place);
        }
    });
}

/**
 * Polygon mode: own click-to-add-vertex editor on google.maps.Polygon (the
 * deprecated Drawing library is not used). Value: GeoJSON in `{map_id}_polygon`.
 *
 * @param {Object} map Google Maps instance.
 * @param {string} map_id Map element ID.
 * @param {HTMLElement} canvas Map element (data-ewp-map-others holds other areas).
 * @return {?{isDrawing: Function}} Editor handle, or null when the toolbar/field is missing.
 */
function initPolygonMap(map, map_id, canvas) {
    const field = document.getElementById(map_id + '_polygon');
    const toolbar = canvas.previousElementSibling;
    if (!field || !toolbar || !toolbar.classList.contains('ewp-map-toolbar')) {
        console.warn('Extend WP: polygon toolbar or field missing for ' + map_id);
        return null;
    }
    const polygons = [];
    let active = null;
    const bounds = new google.maps.LatLngBounds();

    const toPath = (ring) => ring.map((p) => new google.maps.LatLng(p.lat, p.lng));
    const sync = () => {
        field.value = buildGeoJson(polygons.map((p) => pointsToRing(p.getPath().getArray())));
    };
    const newPolygon = (path) => {
        const polygon = new google.maps.Polygon(polygonOptions(map, path, POLYGON_STYLE, google.maps.MVCArray));
        const mvc = polygon.getPath();
        ['set_at', 'insert_at', 'remove_at'].forEach((name) => mvc.addListener(name, sync));
        polygons.push(polygon);
        return polygon;
    };

    parseGeoJson(field.value).forEach((ring) => {
        ring.forEach((p) => bounds.extend(p));
        newPolygon(toPath(ring));
    });
    try {
        JSON.parse(canvas.dataset.ewpMapOthers || '[]').forEach((json) => {
            parseGeoJson(json).forEach((ring) => {
                new google.maps.Polygon(Object.assign({ map, paths: toPath(ring) }, OTHER_STYLE));
            });
        });
    } catch (e) {
        // Malformed context data only costs the faint layer.
    }
    if (!bounds.isEmpty()) {
        map.fitBounds(bounds);
    }

    map.addListener('click', (event) => {
        if (active) {
            active.getPath().push(event.latLng);
        }
    });

    const stopDrawing = () => {
        active = null;
        map.setOptions({ draggableCursor: null });
        sync();
    };
    const actions = {
        draw: () => {
            if (active) {
                return;
            }
            active = newPolygon(null);
            map.setOptions({ draggableCursor: 'crosshair' });
        },
        undo: () => {
            if (active && active.getPath().getLength() > 0) {
                active.getPath().pop();
            }
        },
        finish: () => {
            if (!active) {
                return;
            }
            if (!canFinish(active.getPath().getLength())) {
                active.setMap(null);
                polygons.splice(polygons.indexOf(active), 1);
            }
            stopDrawing();
        },
        clear: () => {
            polygons.splice(0).forEach((p) => p.setMap(null));
            active = null;
            stopDrawing();
        },
    };
    toolbar.addEventListener('click', (event) => {
        const button = event.target.closest('[data-ewp-map-action]');
        if (button && actions[button.dataset.ewpMapAction]) {
            actions[button.dataset.ewpMapAction]();
        }
    });
    // An unfinished shape is finished on submit so it is not silently lost.
    const form = canvas.closest('form');
    if (form) {
        form.addEventListener('submit', () => {
            actions.finish();
            field.value = sanitizeGeoJson(field.value);
        });
    }
    return { isDrawing: () => active !== null };
}

/**
 * Move the view to a Places result (viewport when given, else centre + zoom).
 *
 * @param {Object} map Google Maps instance.
 * @param {Object} place Places result with geometry.
 */
function fitPlace(map, place) {
    if (place.geometry.viewport) {
        map.fitBounds(place.geometry.viewport);
        return;
    }
    map.setCenter(place.geometry.location);
    map.setZoom(15);
}

/**
 * Remove markers from the map (all maps when none is given)
 * @param {Object} [map] Google Maps instance whose markers are removed
 */
function removeMarkers(map) {
    markers = markers.filter(function (marker) {
        if (map && marker.getMap() !== map) {
            return true;
        }
        marker.setMap(null);
        return false;
    });
}

/**
 * Place a marker on the map and update location fields
 * @param {Object} map Google Maps instance
 * @param {Object} location LatLng location
 * @param {string} map_id Map element ID
 */
function placeMarker(map, location, map_id) {
    removeMarkers(map);

    // Publish coordinates to hidden fields
    document.getElementById(map_id + '_lat').value = location.lat();
    document.getElementById(map_id + '_lng').value = location.lng();

    const geocoder = new google.maps.Geocoder();
    geocoder.geocode({
        'latLng': location,
    }, function (results, status) {
        if (status == google.maps.GeocoderStatus.OK) {
            if (results[0]) {
                document.getElementById(map_id + '_address').value = results[0].formatted_address;
                document.getElementById(map_id + '_search_box').value = results[0].formatted_address;
            } else {
                document.getElementById(map_id + '_address').value = '-';
                document.getElementById(map_id + '_search_box').value = '-';
            }
        }
    });

    // Create and place marker
    const marker = new google.maps.Marker({
        position: location,
        map: map
    });

    markers.push(marker);
    map.panTo(marker.getPosition());
    map.fitBounds();
}

/**
 * Prevent Enter key submission in search box
 */
function noenter() {
    return !(window.event && window.event.keyCode == 13);
}

/**
 * Whether a keydown event is Enter on an element flagged `data-ewp-noenter`.
 *
 * @param {KeyboardEvent} event Keydown event.
 * @return {boolean} True when the event should be cancelled.
 */
function shouldBlockEnter(event) {
    if (event.key !== 'Enter' || !event.target || typeof event.target.closest !== 'function') {
        return false;
    }
    return null !== event.target.closest('[data-ewp-noenter]');
}

/**
 * Keydown handler: stops Enter from submitting the form from a map search box.
 *
 * @param {KeyboardEvent} event Keydown event.
 * @return {boolean} True when the event was cancelled.
 */
function handleNoEnterKeydown(event) {
    if (!shouldBlockEnter(event)) {
        return false;
    }
    event.preventDefault();
    return true;
}

if (typeof document !== 'undefined' && !document.__ewpNoEnter) {
    document.__ewpNoEnter = true;
    document.addEventListener('keydown', handleNoEnterKeydown);
}

// Export functions
export {
    awm_add_map,
    awm_call_maps_api,
    awmInitMap,
    removeMarkers,
    placeMarker,
    noenter,
    shouldBlockEnter,
    handleNoEnterKeydown
};
