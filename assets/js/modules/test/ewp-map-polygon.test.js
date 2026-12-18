/**
 * Tests for the map polygon GeoJSON helpers.
 */
import { buildGeoJson, parseGeoJson, sanitizeGeoJson, closeRing, MAX_VERTICES } from '../ewp-map-polygon';

const square = [
    { lat: 0, lng: 0 },
    { lat: 0, lng: 1 },
    { lat: 1, lng: 1 },
    { lat: 1, lng: 0 },
];

describe('buildGeoJson', () => {
    it('builds a closed Polygon with [lng, lat] positions', () => {
        const data = JSON.parse(buildGeoJson([square]));
        expect(data.type).toBe('Polygon');
        expect(data.coordinates[0]).toHaveLength(5);
        expect(data.coordinates[0][1]).toEqual([1, 0]);
        expect(data.coordinates[0][0]).toEqual(data.coordinates[0][4]);
    });

    it('builds a MultiPolygon for several rings and skips rings under 3 points', () => {
        const data = JSON.parse(buildGeoJson([square, square, square.slice(0, 2)]));
        expect(data.type).toBe('MultiPolygon');
        expect(data.coordinates).toHaveLength(2);
    });

    it('returns an empty string without usable rings', () => {
        expect(buildGeoJson([])).toBe('');
        expect(buildGeoJson([square.slice(0, 2)])).toBe('');
        expect(buildGeoJson(null)).toBe('');
    });

    it('does not double-close an already closed ring', () => {
        expect(closeRing(square.concat([square[0]]))).toHaveLength(5);
    });
});

describe('parseGeoJson', () => {
    it('round-trips rings', () => {
        expect(parseGeoJson(buildGeoJson([square]))).toEqual([square]);
        expect(parseGeoJson(buildGeoJson([square, square]))).toEqual([square, square]);
    });

    it('returns [] for invalid input', () => {
        expect(parseGeoJson('')).toEqual([]);
        expect(parseGeoJson('nope')).toEqual([]);
    });
});

describe('sanitizeGeoJson', () => {
    const valid = buildGeoJson([square]);

    it('keeps valid GeoJSON', () => {
        expect(JSON.parse(sanitizeGeoJson(valid))).toEqual(JSON.parse(valid));
    });

    it.each([
        ['empty', ''],
        ['not json', '{oops'],
        ['wrong type', JSON.stringify({ type: 'Point', coordinates: [1, 2] })],
        ['lat out of range', JSON.stringify({ type: 'Polygon', coordinates: [[[0, 0], [0, 91], [1, 1], [0, 0]]] })],
        ['lng out of range', JSON.stringify({ type: 'Polygon', coordinates: [[[0, 0], [181, 0], [1, 1], [0, 0]]] })],
        ['string coordinate junk', JSON.stringify({ type: 'Polygon', coordinates: [[[0, 0], ['a', 0], [1, 1], [0, 0]]] })],
        ['unclosed ring', JSON.stringify({ type: 'Polygon', coordinates: [[[0, 0], [0, 1], [1, 1], [1, 0]]] })],
        ['too few positions', JSON.stringify({ type: 'Polygon', coordinates: [[[0, 0], [0, 1], [0, 0]]] })],
        ['missing coordinates', JSON.stringify({ type: 'Polygon' })],
    ])('rejects %s', (name, input) => {
        expect(sanitizeGeoJson(input)).toBe('');
    });

    it('rejects more than the vertex limit', () => {
        const ring = [];
        for (let i = 0; i < MAX_VERTICES; i++) {
            ring.push([(i % 100) / 10, Math.floor(i / 100) / 10 + (i % 7) / 100]);
        }
        ring.push(ring[0]);
        expect(sanitizeGeoJson(JSON.stringify({ type: 'Polygon', coordinates: [ring] }))).toBe('');
    });

    it('accepts a MultiPolygon and rejects an empty one', () => {
        expect(sanitizeGeoJson(buildGeoJson([square, square]))).not.toBe('');
        expect(sanitizeGeoJson(JSON.stringify({ type: 'MultiPolygon', coordinates: [] }))).toBe('');
    });
});
