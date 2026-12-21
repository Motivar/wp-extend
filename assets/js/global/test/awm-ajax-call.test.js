/**
 * Unit tests for the fetch-based Ajax helper (`npm run test:js`).
 *
 * Covers the legacy behaviours (string JSON response, element attachment), the 1.20.0 additions
 * (Promise return, timeout, abort, same-origin-only nonce, FormData, error paths) and the pure helpers.
 */
import {
	awm_ajax_call,
	awm_serialize_data,
	appendQuery,
	buildHeaders,
	buildBody,
	parseResponse,
	resolveUrl,
	isSameOrigin,
} from '../ewp-ajax.js';

/**
 * Install a fake fetch answering with a fixed response.
 *
 * @param {string} body Raw body.
 * @param {Object} [init] status / contentType.
 * @return {jest.Mock} The fetch mock.
 */
function mockFetch( body, init = {} ) {
	const status = init.status || 200;
	global.fetch = jest.fn( () => Promise.resolve( {
		ok: status >= 200 && status < 300,
		status,
		headers: { get: () => init.contentType || 'application/json' },
		text: () => Promise.resolve( body ),
	} ) );
	return global.fetch;
}

describe( 'awm_ajax_call', () => {
	beforeEach( () => {
		window.awmGlobals = { nonce: 'n123' };
		jest.spyOn( console, 'error' ).mockImplementation( () => {} );
	} );
	afterEach( () => {
		console.error.mockRestore();
		jest.useRealTimers();
	} );

	test( 'passes a JSON string response to the callback untouched', async () => {
		mockFetch( '"<div>html</div>"' );
		const callback = jest.fn();
		const errorCallback = jest.fn();
		const element = document.createElement( 'div' );
		await awm_ajax_call( { url: '/x', callback, errorCallback, element } );

		expect( errorCallback ).not.toHaveBeenCalled();
		expect( callback.mock.calls[ 0 ][ 0 ] ).toBe( '<div>html</div>' );
		expect( callback.mock.calls[ 0 ][ 1 ] ).toEqual( expect.objectContaining( { url: '/x', element } ) );
	} );

	test( 'attaches element to an object response and resolves with it', async () => {
		mockFetch( '{"ok":true}' );
		const element = document.createElement( 'div' );
		const callback = jest.fn();
		const result = await awm_ajax_call( { url: '/x', callback, element } );
		expect( callback.mock.calls[ 0 ][ 0 ] ).toEqual( { ok: true, element } );
		expect( result ).toEqual( { ok: true, element } );
	} );

	test( 'returns a promise carrying abort()', () => {
		mockFetch( '{}' );
		const promise = awm_ajax_call( { url: '/x' } );
		expect( typeof promise.then ).toBe( 'function' );
		expect( typeof promise.abort ).toBe( 'function' );
		return promise;
	} );

	test( 'sends the nonce to the same origin and JSON-encodes the body', async () => {
		const fetchMock = mockFetch( '{}' );
		await awm_ajax_call( { url: '/wp-json/a', data: { a: 1 } } );
		const [ , init ] = fetchMock.mock.calls[ 0 ];
		expect( init.headers[ 'X-WP-Nonce' ] ).toBe( 'n123' );
		expect( init.body ).toBe( '{"a":1}' );
		expect( init.credentials ).toBe( 'same-origin' );
	} );

	test( 'never sends the nonce cross-origin, even when the caller supplied it', async () => {
		const fetchMock = mockFetch( '{}' );
		await awm_ajax_call( { url: 'https://evil.example/x' } );
		await awm_ajax_call( {
			url: 'https://evil.example/x',
			headers: [ { header: 'X-WP-Nonce', value: 'n123' }, { header: 'X-Other', value: '1' } ],
		} );
		fetchMock.mock.calls.forEach( ( [ , init ] ) => {
			expect( Object.keys( init.headers ).map( ( h ) => h.toLowerCase() ) ).not.toContain( 'x-wp-nonce' );
		} );
		expect( fetchMock.mock.calls[ 1 ][ 1 ].headers[ 'X-Other' ] ).toBe( '1' );
	} );

	test( 'rejects non-http(s) URLs without fetching', () => {
		const fetchMock = mockFetch( '{}' );
		expect( awm_ajax_call( { url: 'javascript:alert(1)' } ) ).toBe( false );
		expect( awm_ajax_call( { url: '' } ) ).toBe( false );
		expect( fetchMock ).not.toHaveBeenCalled();
	} );

	test( 'GET puts data in the query string and sends no body', async () => {
		const fetchMock = mockFetch( '{}' );
		await awm_ajax_call( { url: '/x?a=1', method: 'get', data: { b: 'c d', e: { f: 1 } } } );
		const [ url, init ] = fetchMock.mock.calls[ 0 ];
		expect( url ).toContain( '/x?a=1&b=c%20d&e%5Bf%5D=1' );
		expect( init.method ).toBe( 'GET' );
		expect( init.body ).toBeUndefined();
	} );

	test( 'FormData is sent as is without a Content-Type header', async () => {
		const fetchMock = mockFetch( '{}' );
		const data = new FormData();
		data.append( 'file', 'x' );
		await awm_ajax_call( { url: '/up', data } );
		const [ , init ] = fetchMock.mock.calls[ 0 ];
		expect( init.body ).toBe( data );
		expect( Object.keys( init.headers ).map( ( h ) => h.toLowerCase() ) ).not.toContain( 'content-type' );
	} );

	test( 'HTTP errors call errorCallback (4xx and 5xx) with the response text', async () => {
		for ( const status of [ 400, 500 ] ) {
			mockFetch( '{"code":"bad"}', { status } );
			const errorCallback = jest.fn();
			const callback = jest.fn();
			await awm_ajax_call( { url: '/x', callback, errorCallback } );
			expect( callback ).not.toHaveBeenCalled();
			expect( errorCallback ).toHaveBeenCalledWith( expect.objectContaining( { status, message: '{"code":"bad"}' } ) );
		}
	} );

	test( 'a network failure reports status 0', async () => {
		global.fetch = jest.fn( () => Promise.reject( new TypeError( 'offline' ) ) );
		const errorCallback = jest.fn();
		await awm_ajax_call( { url: '/x', errorCallback } );
		expect( errorCallback ).toHaveBeenCalledWith( expect.objectContaining( { status: 0, message: 'offline' } ) );
	} );

	test( 'invalid JSON declared as JSON is an error; plain text is returned as text', async () => {
		mockFetch( 'not json', { contentType: 'application/json' } );
		const errorCallback = jest.fn();
		await awm_ajax_call( { url: '/x', errorCallback } );
		expect( errorCallback ).toHaveBeenCalledWith( expect.objectContaining( { message: expect.stringContaining( 'JSON parse error' ) } ) );

		mockFetch( '<p>hi</p>', { contentType: 'text/html' } );
		const callback = jest.fn();
		await awm_ajax_call( { url: '/x', callback } );
		expect( callback.mock.calls[ 0 ][ 0 ] ).toBe( '<p>hi</p>' );
	} );

	test( 'times out and aborts the request', async () => {
		jest.useFakeTimers();
		global.fetch = jest.fn( ( url, init ) => new Promise( ( resolve, reject ) => {
			init.signal.addEventListener( 'abort', () => reject( new Error( 'aborted' ) ) );
		} ) );
		const errorCallback = jest.fn();
		const promise = awm_ajax_call( { url: '/x', timeout: 50, errorCallback } );
		jest.advanceTimersByTime( 60 );
		await promise;
		expect( errorCallback ).toHaveBeenCalledWith( expect.objectContaining( { status: 0, timedOut: true } ) );
	} );

	test( 'abort() and an external AbortSignal cancel the request', async () => {
		global.fetch = jest.fn( ( url, init ) => new Promise( ( resolve, reject ) => {
			init.signal.addEventListener( 'abort', () => reject( new Error( 'aborted' ) ) );
		} ) );
		const errorCallback = jest.fn();
		const promise = awm_ajax_call( { url: '/x', errorCallback } );
		promise.abort();
		await promise;
		expect( errorCallback ).toHaveBeenCalledWith( expect.objectContaining( { aborted: true } ) );

		const external = new AbortController();
		const second = awm_ajax_call( { url: '/x', errorCallback, signal: external.signal } );
		external.abort();
		await second;
		expect( errorCallback ).toHaveBeenCalledTimes( 2 );
	} );

	test( 'a throwing callback does not break the request', async () => {
		mockFetch( '{}' );
		const callback = jest.fn( () => {
			throw new Error( 'boom' );
		} );
		await expect( awm_ajax_call( { url: '/x', callback } ) ).resolves.toEqual( {} );
	} );
} );

describe( 'ajax helpers', () => {
	test( 'resolveUrl / isSameOrigin', () => {
		expect( resolveUrl( 'data:text/html,x' ) ).toBeNull();
		expect( resolveUrl( 'ftp://a/b' ) ).toBeNull();
		expect( isSameOrigin( resolveUrl( '/a' ) ) ).toBe( true );
		expect( isSameOrigin( resolveUrl( 'https://other.test/a' ) ) ).toBe( false );
	} );

	test( 'buildHeaders drops an empty nonce and keeps defaults', () => {
		expect( buildHeaders( undefined, true, false, 'n' ) ).toEqual( { 'Content-Type': 'application/json', 'X-WP-Nonce': 'n' } );
		expect( buildHeaders( undefined, true, false, '' ) ).toEqual( { 'Content-Type': 'application/json' } );
		expect( buildHeaders( { 'x-wp-nonce': 'n' }, false, false, 'n' ) ).toEqual( {} );
	} );

	test( 'buildBody and parseResponse', () => {
		expect( buildBody( { a: 1 }, 'POST' ) ).toBe( '{"a":1}' );
		expect( buildBody( 'a=1', 'POST' ) ).toBe( 'a=1' );
		expect( buildBody( { a: 1 }, 'GET' ) ).toBeUndefined();
		expect( parseResponse( '', 'application/json', 204 ) ).toBeNull();
		expect( parseResponse( '[1]', '', 200 ) ).toEqual( [ 1 ] );
	} );

	test( 'appendQuery handles arrays, objects and existing queries', () => {
		expect( appendQuery( '/x', [ 'a=1', 'b=2' ] ) ).toBe( '/x?a=1&b=2' );
		expect( appendQuery( '/x?z=1', { a: null } ) ).toBe( '/x?z=1&a=' );
		expect( appendQuery( '/x', {} ) ).toBe( '/x' );
	} );

	test( 'awm_serialize_data nests keys and ignores inherited properties', () => {
		expect( awm_serialize_data( { a: { b: 1 }, c: null } ) ).toBe( 'a%5Bb%5D=1&c=' );
		const child = Object.create( { inherited: 1 } );
		child.own = 2;
		expect( awm_serialize_data( child ) ).toBe( 'own=2' );
	} );
} );
