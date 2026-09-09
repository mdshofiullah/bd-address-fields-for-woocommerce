/**
 * Cascading district to thana/upazila dropdowns.
 *
 * @package BD_Address_Fields
 * @since   1.0.0
 */

/* global jQuery, bdafParams, wc_country_select_params */
( function ( $ ) {
	'use strict';

	if ( typeof bdafParams === 'undefined' || ! bdafParams.places ) {
		return;
	}

	var places    = bdafParams.places;
	var isSyncing = false;

	/**
	 * Builds the select2 localisation strings supplied by WooCommerce.
	 *
	 * @return {Object} Format strings, or an empty object when unavailable.
	 */
	function select2Strings() {
		if ( typeof wc_country_select_params === 'undefined' ) {
			return {};
		}

		return {
			formatNoMatches: function () {
				return wc_country_select_params.i18n_no_matches;
			},
			formatSearching: function () {
				return wc_country_select_params.i18n_searching;
			},
			formatAjaxError: function () {
				return wc_country_select_params.i18n_ajax_error;
			}
		};
	}

	/**
	 * Applies select2 to visible thana dropdowns.
	 *
	 * @return {void}
	 */
	function enhanceSelects() {
		if ( ! $().select2 ) {
			return;
		}

		$( 'select.city_select:visible' ).each( function () {
			$( this ).select2( $.extend(
				{ placeholderOption: 'first', width: '100%' },
				select2Strings()
			) );
		} );
	}

	/**
	 * Assigns a value, emitting change only when it actually differs.
	 *
	 * WooCommerce schedules an AJAX checkout refresh on every change event, so
	 * emitting one unconditionally during a resync would trigger an endless
	 * update loop.
	 *
	 * @param {jQuery} $field Target field.
	 * @param {string} value  Value to assign.
	 * @return {void}
	 */
	function setValue( $field, value ) {
		var previous = $field.val();

		$field.val( value );

		if ( previous !== value ) {
			$field.trigger( 'change' );
		}
	}

	/**
	 * Converts a dropdown back into a free text input.
	 *
	 * @param {jQuery} $field Target field.
	 * @return {void}
	 */
	function toTextInput( $field ) {
		if ( $field.is( 'input' ) ) {
			$field.prop( 'disabled', false );

			return;
		}

		var name        = $field.attr( 'name' );
		var id          = $field.attr( 'id' );
		var placeholder = $field.attr( 'placeholder' ) || '';

		$field.parent().find( '.select2-container' ).remove();
		$field.replaceWith(
			$( '<input>', {
				type: 'text',
				'class': 'input-text',
				name: name,
				id: id,
				placeholder: placeholder
			} )
		);
	}

	/**
	 * Populates a thana dropdown for the supplied list.
	 *
	 * @param {jQuery} $field Target field.
	 * @param {Array}  list   Thana names.
	 * @return {void}
	 */
	function toDropdown( $field, list ) {
		if ( ! $field.length ) {
			return;
		}

		var previous = $field.val();

		if ( $field.is( 'input' ) ) {
			var id          = $field.attr( 'id' );
			var placeholder = $field.attr( 'placeholder' ) || '';

			$field.replaceWith(
				$( '<select>', {
					name: $field.attr( 'name' ),
					id: id,
					'class': 'city_select',
					'data-placeholder': placeholder
				} )
			);

			$field = $( '#' + id );
		} else {
			$field.prop( 'disabled', false );
		}

		var names  = list || [];
		var prompt = names.length ? bdafParams.i18nSelectThana : bdafParams.i18nSelectFirst;

		/*
		 * Nothing is preselected. A previous choice is restored only when it
		 * still exists in the new district, so the customer always makes the
		 * selection deliberately.
		 */
		var target = ( previous && -1 !== $.inArray( previous, names ) ) ? previous : '';

		var $options = $( document.createDocumentFragment() );

		$options.append( $( '<option>', { value: '', text: prompt } ) );

		$field.attr( 'data-placeholder', prompt );

		for ( var i = 0; i < names.length; i++ ) {
			$options.append( $( '<option>', { value: names[ i ], text: names[ i ] } ) );
		}

		$field.empty().append( $options );

		setValue( $field, target );

		enhanceSelects();
	}

	/**
	 * Returns the field id prefix that a district select belongs to.
	 *
	 * Field ids are unique, so pairing the district with its thana and country
	 * fields by prefix works on any theme. Walking up the DOM does not: themes
	 * that wrap each field in its own container leave the thana field outside
	 * the district field's ancestors, and the update is silently skipped.
	 *
	 * @param {jQuery} $district District select.
	 * @return {string} Field prefix.
	 */
	function prefixFor( $district ) {
		var id = $district.attr( 'id' ) || '';

		if ( 0 === id.indexOf( 'calc_shipping' ) ) {
			return 'calc_shipping_';
		}

		if ( 0 === id.indexOf( 'shipping' ) ) {
			return 'shipping_';
		}

		return 'billing_';
	}

	/**
	 * Rebuilds the thana field belonging to a district select.
	 *
	 * @param {jQuery} $district District select.
	 * @return {void}
	 */
	function refresh( $district ) {
		if ( ! $district.length ) {
			return;
		}

		var prefix   = prefixFor( $district );
		var $thana   = $( '#' + prefix + 'city' );
		var $country = $( '#' + prefix + 'country' );

		if ( ! $thana.length ) {
			return;
		}

		// Stores that sell to a single country often hide the country field.
		var country = $country.length ? $country.val() : '';

		if ( ! country ) {
			country = bdafParams.defaultCountry || '';
		}

		var district = $district.val();

		if ( ! places[ country ] ) {
			toTextInput( $thana );

			return;
		}

		if ( places[ country ] instanceof Array ) {
			toDropdown( $thana, places[ country ] );

			return;
		}

		if ( ! district ) {
			toDropdown( $thana, [] );

			return;
		}

		if ( places[ country ][ district ] ) {
			toDropdown( $thana, places[ country ][ district ] );

			return;
		}

		toTextInput( $thana );
	}

	/**
	 * Resyncs every district and thana pair on the page.
	 *
	 * Rebuilds fields directly rather than emitting a change event on the
	 * district select, which WooCommerce would answer with another checkout
	 * refresh.
	 *
	 * @return {void}
	 */
	function refreshAll() {
		if ( isSyncing ) {
			return;
		}

		isSyncing = true;

		try {
			$( '#billing_state, #shipping_state, #calc_shipping_state' ).each( function () {
				refresh( $( this ) );
			} );
		} finally {
			isSyncing = false;
		}
	}

	// Bound by id as well as class, because some themes drop the state_select
	// class when they rebuild the checkout markup.
	$( document.body ).on(
		'change',
		'select.state_select, #billing_state, #shipping_state, #calc_shipping_state',
		function () {
			refresh( $( this ) );
		}
	);

	$( document.body ).on( 'country_to_state_changed', refreshAll );

	$( function () {
		refreshAll();

		if ( $( '.cart-collaterals' ).length && $( '#calc_shipping_state' ).length && window.MutationObserver ) {
			new window.MutationObserver( refreshAll ).observe(
				document.querySelector( '.cart-collaterals' ),
				{ childList: true }
			);
		}
	} );
}( jQuery ) );
