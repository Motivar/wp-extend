/**
 * Map polygon helpers: pure GeoJSON build / parse / sanitize functions used by
 * the polygon mode of the map field (awm-maps-module.js). No Google Maps or DOM
 * access here, so they run under jest. The PHP twin is EWP\Fields\Map_Polygon.
 *
 * Rings are arrays of `{ lat, lng }`; GeoJSON positions are `[lng, lat]`.
 */

export const MAX_VERTICES = 500;

/**
 * Whether a value is a finite number (or numeric string) within a range.
 *
 * @param {*}      value Candidate.
 * @param {number} limit Absolute maximum.
 * @return {boolean} True when valid.
 */
function inRange(value, limit) {
    if (typeof value === 'boolean' || value === null || value === '' || value === undefined) {
        return false;
    }
    const number = Number(value);
    return Number.isFinite(number) && Math.abs(number) <= limit;
}

/**
 * Close a ring: repeat the first point at the end when needed.
 *
 * @param {Array<{lat:number,lng:number}>} ring Open or closed ring.
 * @return {Array<{lat:number,lng:number}>} Closed ring.
 */
export function closeRing(ring) {
    const first = ring[0];
    const last = ring[ring.length - 1];
    if (first.lat === last.lat && first.lng === last.lng) {
        return ring.slice();
    }
    return ring.concat([{ lat: first.lat, lng: first.lng }]);
}

/**
 * Build a GeoJSON string from rings. Rings with fewer than 3 points are ignored.
 *
 * @param {Array<Array<{lat:number,lng:number}>>} rings Outer rings.
 * @return {string} Polygon (one ring), MultiPolygon (several) or '' (none).
 */
export function buildGeoJson(rings) {
    const polygons = (rings || [])
        .filter((ring) => Array.isArray(ring) && ring.length >= 3)
        .map((ring) => [closeRing(ring).map((p) => [Number(p.lng), Number(p.lat)])]);
    if (polygons.length === 0) {
        return '';
    }
    if (polygons.length === 1) {
        return JSON.stringify({ type: 'Polygon', coordinates: polygons[0] });
    }
    return JSON.stringify({ type: 'MultiPolygon', coordinates: polygons });
}

/**
 * Parse a GeoJSON string into outer rings (holes are not editable and dropped).
 * Closing duplicate points are removed, so rings are open lists of vertices.
 *
 * @param {string} json GeoJSON Polygon / MultiPolygon.
 * @return {Array<Array<{lat:number,lng:number}>>} Rings; [] for empty or invalid input.
 */
export function parseGeoJson(json) {
    const clean = sanitizeGeoJson(json);
    if (clean === '') {
        return [];
    }
    const data = JSON.parse(clean);
    const polygons = data.type === 'Polygon' ? [data.coordinates] : data.coordinates;
    return polygons.map((polygon) =>
        polygon[0].slice(0, -1).map(([lng, lat]) => ({ lat, lng }))
    );
}

/**
 * Count all vertices of a GeoJSON coordinates structure.
 *
 * @param {Array} polygons List of polygons (list of rings).
 * @return {number} Vertex count.
 */
function countVertices(polygons) {
    return polygons.reduce((sum, rings) => sum + rings.reduce((s, ring) => s + ring.length, 0), 0);
}

/**
 * Validate and canonicalise a GeoJSON string.
 *
 * Accepts only Polygon / MultiPolygon with closed rings of at least 4 positions,
 * finite lng in [-180,180] and lat in [-90,90], at most MAX_VERTICES vertices.
 *
 * @param {*} json Candidate GeoJSON string.
 * @return {string} Canonical JSON, or '' when invalid.
 */
export function sanitizeGeoJson(json) {
    let data;
    try {
        data = typeof json === 'string' ? JSON.parse(json) : json;
    } catch (e) {
        return '';
    }
    if (!data || typeof data !== 'object' || !Array.isArray(data.coordinates)) {
        return '';
    }
    let polygons;
    if (data.type === 'Polygon') {
        polygons = [data.coordinates];
    } else if (data.type === 'MultiPolygon') {
        polygons = data.coordinates;
    } else {
        return '';
    }
    if (polygons.length === 0) {
        return '';
    }
    const cleaned = [];
    for (const rings of polygons) {
        if (!Array.isArray(rings) || rings.length === 0) {
            return '';
        }
        const cleanRings = [];
        for (const ring of rings) {
            const cleanRing = cleanRingPositions(ring);
            if (cleanRing === null) {
                return '';
            }
            cleanRings.push(cleanRing);
        }
        cleaned.push(cleanRings);
    }
    if (countVertices(cleaned) > MAX_VERTICES) {
        return '';
    }
    const coordinates = data.type === 'Polygon' ? cleaned[0] : cleaned;
    return JSON.stringify({ type: data.type, coordinates });
}

/**
 * Clean one linear ring.
 *
 * @param {*} ring Candidate ring.
 * @return {Array<Array<number>>|null} Positions, or null when invalid.
 */
function cleanRingPositions(ring) {
    if (!Array.isArray(ring) || ring.length < 4) {
        return null;
    }
    const out = [];
    for (const position of ring) {
        if (!Array.isArray(position) || position.length !== 2 || !inRange(position[0], 180) || !inRange(position[1], 90)) {
            return null;
        }
        out.push([Math.round(Number(position[0]) * 1e7) / 1e7, Math.round(Number(position[1]) * 1e7) / 1e7]);
    }
    const first = out[0];
    const last = out[out.length - 1];
    return first[0] === last[0] && first[1] === last[1] ? out : null;
}

export const MIN_VERTICES = 3;

/**
 * Whether a finished shape has enough vertices to be kept.
 *
 * @param {number} count Vertex count of the shape.
 * @return {boolean} True when the shape can be finished.
 */
export function canFinish(count) {
    return Number(count) >= MIN_VERTICES;
}

/**
 * What a map click does: add a polygon vertex while drawing, else move the marker.
 *
 * @param {boolean} drawing Whether a polygon is being drawn.
 * @return {string} 'vertex' or 'marker'.
 */
export function clickTarget(drawing) {
    return drawing ? 'vertex' : 'marker';
}

/**
 * Whether the lat/lng input values describe a stored marker position.
 *
 * @param {*} lat Latitude input value.
 * @param {*} lng Longitude input value.
 * @return {boolean} True when both are finite numbers.
 */
export function hasPoint(lat, lng) {
    return inRange(lat, 90) && inRange(lng, 180);
}

/**
 * Convert Google LatLng-like points (`lat()` / `lng()` methods) into a ring.
 *
 * @param {Array<{lat:Function,lng:Function}>} points Path points.
 * @return {Array<{lat:number,lng:number}>} Ring of plain coordinates.
 */
export function pointsToRing(points) {
    return (points || []).map((p) => ({ lat: p.lat(), lng: p.lng() }));
}

/**
 * Polygon constructor options. A new in-progress shape gets an explicit empty MVCArray
 * path: `paths: []` would leave `getPath()` undefined.
 *
 * @param {Object}        map   Google Maps instance.
 * @param {Array|Object} path  Path (array or MVCArray) of LatLng, or null for a new shape.
 * @param {Object}        style Style options merged in.
 * @param {Function}      MVC   MVCArray constructor (google.maps.MVCArray).
 * @return {Object} Options for `new google.maps.Polygon()`.
 */
export function polygonOptions(map, path, style, MVC) {
    return Object.assign({ map, paths: [path || new MVC()], editable: true }, style);
}
