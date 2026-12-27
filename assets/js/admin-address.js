/**
 * Suggests thanas while editing an order or customer address.
 *
 * Suggestions are used rather than a dropdown, so staff can still type an
 * address that is not in the list and existing values are never changed.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

/* global jQuery, bdafAdminAddress */
( function ( $ ) {
	'use strict';

	var groups = [ '_billing_', '_shipping_', 'billing_', 'shipping_' ];

	function refresh() {
		$.each( groups, function ( index, prefix ) {
			var city  = document.getElementById( prefix + 'city' );
			var state = document.getElementById( prefix + 'state' );
			var id    = 'bdaf-list-' + prefix;
			var list  = document.getElementById( id );
			var names;

			if ( ! city || ! state || 'INPUT' !== city.tagName ) {
				return;
			}

			if ( ! list ) {
				list    = document.createElement( 'datalist' );
				list.id = id;
				document.body.appendChild( list );
				city.setAttribute( 'list', id );
				city.setAttribute( 'autocomplete', 'off' );
			}

			names            = bdafAdminAddress.thanas[ state.value ] || {};
			list.textContent = '';

			Object.keys( names ).forEach( function ( english ) {
				var option = document.createElement( 'option' );

				option.value = english;
				option.label = names[ english ];
				list.appendChild( option );
			} );
		} );
	}

	$( refresh );
	$( document.body ).on( 'focus', '#_billing_city, #_shipping_city, #billing_city, #shipping_city', refresh );
	$( document.body ).on( 'change', '#_billing_state, #_shipping_state, #billing_state, #shipping_state', refresh );
}( jQuery ) );
