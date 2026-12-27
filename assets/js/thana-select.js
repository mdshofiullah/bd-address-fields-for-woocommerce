/**
 * District and thana dropdowns on the classic checkout, My Account and the
 * cart shipping calculator.
 *
 * @package BD_Address_Fields
 * @since   1.0.0
 */

/* global jQuery, bdafParams, bdafCore, wc_country_select_params */
( function ( $ ) {
	'use strict';

	if ( 'undefined' === typeof bdafParams || 'undefined' === typeof bdafCore ) {
		return;
	}

	var data       = bdafParams.data;
	var core       = bdafCore( data );
	var prefixes   = [ 'billing_', 'shipping_', 'calc_shipping_' ];
	var saved      = {};
	var isSyncing  = false;
	var totalTimer = null;

	/**
	 * Applies the searchable dropdown to a select.
	 *
	 * @param {jQuery}   $select  Select element.
	 * @param {Function} isMatch  Receives the search term and option value.
	 * @param {string}   prompt   Placeholder.
	 * @return {void}
	 */
	function enhance( $select, isMatch, prompt ) {
		if ( ! $.fn.selectWoo || ! $select.is( 'select:visible, .select2-hidden-accessible' ) ) {
			return;
		}

		var text = 'undefined' === typeof wc_country_select_params ? {} : wc_country_select_params;

		$select.selectWoo( {
			width: '100%',
			placeholder: prompt,
			language: {
				noResults: function () {
					return text.i18n_no_matches || '';
				},
				searching: function () {
					return text.i18n_searching || '';
				}
			},
			matcher: function ( params, option ) {
				var term = $.trim( params.term || '' );

				if ( ! term ) {
					return option;
				}

				// Placeholder rows have no value and never match a search.
				if ( ! option.id ) {
					return null;
				}

				return isMatch( term, option.id ) || -1 !== core.normalise( option.text ).indexOf( core.normalise( term ) ) ? option : null;
			}
		} );
	}

	/**
	 * Swaps an element for another tag while keeping its name, id and
	 * accessibility attributes, so other scripts still find it.
	 *
	 * @param {jQuery} $field Field.
	 * @param {string} tag    select or input.
	 * @return {jQuery} New element.
	 */
	function swap( $field, tag ) {
		var $new = $( document.createElement( tag ) );

		$.each( [ 'name', 'id', 'autocomplete', 'aria-required', 'aria-describedby' ], function ( index, name ) {
			if ( undefined !== $field.attr( name ) ) {
				$new.attr( name, $field.attr( name ) );
			}
		} );

		if ( 'input' === tag ) {
			$new.attr( 'type', 'text' ).addClass( 'input-text' );
		} else {
			$new.addClass( 'select bdaf-thana' );
		}

		if ( $field.hasClass( 'select2-hidden-accessible' ) ) {
			$field.selectWoo( 'destroy' );
		}

		$field.replaceWith( $new );

		return $new;
	}

	/**
	 * Country a set of fields is showing.
	 *
	 * @param {string} prefix Field prefix.
	 * @return {string} Country code.
	 */
	function countryOf( prefix ) {
		return $( '#' + prefix + 'country' ).val() || data.defaultCountry;
	}

	/**
	 * Remembers the thana the page loaded with.
	 *
	 * @param {string} prefix Field prefix.
	 * @return {void}
	 */
	function remember( prefix ) {
		var $thana = $( '#' + prefix + 'city' );

		if ( saved[ prefix ] || ! $thana.length ) {
			return;
		}

		saved[ prefix ] = {
			district: $( '#' + prefix + 'state' ).val() || '',
			value: $thana.attr( 'data-bdaf-saved' ) || $thana.val() || ''
		};
	}

	/**
	 * Rebuilds the thana field for the current district.
	 *
	 * @param {string} prefix Field prefix.
	 * @return {void}
	 */
	function refresh( prefix ) {
		var $district = $( '#' + prefix + 'state' );
		var $thana    = $( '#' + prefix + 'city' );

		if ( ! $thana.length ) {
			return;
		}

		if ( data.country !== countryOf( prefix ) ) {
			if ( $thana.is( 'select.bdaf-thana' ) ) {
				swap( $thana, 'input' );
			}

			return;
		}

		remember( prefix );

		var district = $district.val() || '';
		var list     = core.thanas( district );
		var before   = $thana.val() || '';
		var current  = before || ( saved[ prefix ].district === district ? saved[ prefix ].value : '' );
		var target   = core.canonical( district, current );
		var prompt   = list.length ? data.i18n.selectThana : data.i18n.selectFirst;
		var options  = [ new Option( prompt, '' ) ];

		$.each( list, function ( index, names ) {
			options.push( new Option( core.label( names ), names[ 0 ] ) );
		} );

		/*
		 * A saved thana that is not in the list stays available in its own
		 * district, so a returning customer does not lose the address.
		 */
		if ( ! target && current && data.keepUnknown && saved[ prefix ].value === current && saved[ prefix ].district === district ) {
			options.push( new Option( current, current ) );
			target = current;
		}

		if ( ! $thana.is( 'select' ) ) {
			$thana = swap( $thana, 'select' );
		}

		$thana.addClass( 'bdaf-thana' ).prop( 'disabled', false ).empty().append( options ).val( target );

		// The attribute printed by the server wins over the option passed below.
		$thana.attr( 'data-placeholder', prompt ).data( 'placeholder', prompt );

		// Emitting change only on a real difference avoids a refresh loop.
		if ( before !== target ) {
			$thana.trigger( 'change' );
		}

		enhance( $thana, function ( term, value ) {
			return core.matches( term, district, value );
		}, prompt );

		if ( $district.is( 'select' ) ) {
			$district.find( 'option[value=""]' ).text( data.i18n.selectDistrict );

			enhance( $district, function ( term, value ) {
				return core.matches( term, value );
			}, data.i18n.selectDistrict );
		}
	}

	/**
	 * Rebuilds every address form on the page.
	 *
	 * @return {void}
	 */
	function refreshAll() {
		if ( isSyncing ) {
			return;
		}

		isSyncing = true;

		try {
			$.each( prefixes, function ( index, prefix ) {
				refresh( prefix );
			} );
		} finally {
			isSyncing = false;
		}
	}

	/**
	 * Updates the order total as soon as the area is known. WooCommerce would
	 * otherwise wait until every required address field is filled.
	 *
	 * @return {void}
	 */
	function updateTotals() {
		if ( ! data.instantTotals || isSyncing || ! $( 'form.checkout' ).length ) {
			return;
		}

		clearTimeout( totalTimer );

		totalTimer = setTimeout( function () {
			$( document.body ).trigger( 'update_checkout' );
		}, 200 );
	}

	$( document.body ).on( 'change', '#billing_state, #shipping_state, #calc_shipping_state', function () {
		var prefix = this.id.replace( /state$/, '' );

		if ( data.country === countryOf( prefix ) ) {
			refresh( prefix );
			updateTotals();
		}
	} );

	$( document.body ).on( 'change', '#billing_city, #shipping_city', function () {
		if ( data.country === countryOf( this.id.replace( /city$/, '' ) ) ) {
			updateTotals();
		}
	} );

	// WooCommerce rebuilds the district field on these events.
	$( document.body ).on( 'country_to_state_changed updated_wc_div updated_shipping_method', refreshAll );

	// Hidden fields can only be enhanced once they are shown.
	$( document.body ).on( 'click change', '#ship-to-different-address input, .shipping-calculator-button', function () {
		setTimeout( refreshAll, 450 );
	} );

	$( refreshAll );
}( jQuery ) );
