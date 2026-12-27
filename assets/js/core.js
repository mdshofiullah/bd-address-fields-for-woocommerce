/**
 * Shared lookup helpers for the classic and block scripts.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */
( function () {
	'use strict';

	/**
	 * Reduces text to a comparable form. NFC puts the Bangla letters that can
	 * be typed in two ways into a single form.
	 *
	 * @param {string} text Text.
	 * @return {string} Comparable text.
	 */
	function normalise( text ) {
		return String( text || '' ).normalize( 'NFC' ).toLowerCase().replace( /[\u2018\u2019]/g, "'" ).replace( /\s+/g, ' ' ).trim();
	}

	/**
	 * Builds the lookup object.
	 *
	 * @param {Object} data Data printed by BDAF_Data::script_data().
	 * @return {Object} Lookup helpers.
	 */
	window.bdafCore = function ( data ) {
		var core = {
			data: data,

			normalise: normalise,

			label: function ( names ) {
				if ( 'en' === data.language || ! names[ 1 ] ) {
					return names[ 0 ];
				}

				return 'bn' === data.language ? names[ 1 ] : names[ 0 ] + ' (' + names[ 1 ] + ')';
			},

			// [ [ English, Bangla ], ... ] for a district, or an empty list.
			thanas: function ( district ) {
				return data.thanas[ district ] || [];
			},

			// Current English name for a typed, translated or older spelling.
			canonical: function ( district, value ) {
				var needle  = normalise( value );
				var list    = core.thanas( district );
				var aliases = data.aliases[ district ] || {};
				var i, alias;

				if ( ! needle ) {
					return '';
				}

				for ( i = 0; i < list.length; i++ ) {
					if ( needle === normalise( list[ i ][ 0 ] ) || needle === normalise( list[ i ][ 1 ] ) ) {
						return list[ i ][ 0 ];
					}
				}

				for ( alias in aliases ) {
					if ( normalise( alias ) === needle ) {
						for ( i = 0; i < list.length; i++ ) {
							if ( list[ i ][ 0 ] === aliases[ alias ] ) {
								return aliases[ alias ];
							}
						}
					}
				}

				return '';
			},

			// Whether a search term matches a place in either language.
			matches: function ( term, district, thana ) {
				var needle = normalise( term );
				var names, i, list;

				if ( ! needle ) {
					return true;
				}

				if ( ! thana ) {
					names = data.districts[ district ];
				} else {
					list = core.thanas( district );

					for ( i = 0; i < list.length; i++ ) {
						if ( list[ i ][ 0 ] === thana ) {
							names = list[ i ];
						}
					}
				}

				return !! names && -1 !== normalise( names.join( ' ' ) ).indexOf( needle );
			}
		};

		return core;
	};
}() );
