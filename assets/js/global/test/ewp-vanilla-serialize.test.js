/**
 * Regression: ewp_jsVanillaSerialize() must not be fooled by prototype-named fields.
 */
describe( 'ewp_jsVanillaSerialize', () => {
	beforeAll( () => {
		window.awmGlobals = { nonce: 'n' };
		require( '../awm-global-script.js' );
	} );

	test( 'a field named constructor does not wrap the prototype member', () => {
		document.body.innerHTML = '<form id="f"><input name="constructor" value="a"><input name="constructor" value="b"><input name="__proto__" value="x"><input name="ok" value="1"></form>';
		const result = window.ewp_jsVanillaSerialize( document.getElementById( 'f' ), true );
		expect( result.constructor ).toEqual( [ 'a', 'b' ] );
		expect( Object.getPrototypeOf( result ) ).toBe( Object.prototype );
		expect( result.ok ).toBe( '1' );
	} );
} );
