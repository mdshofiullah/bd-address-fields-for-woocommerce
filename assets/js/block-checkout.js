/**
 * Thana dropdown for the Cart and Checkout blocks.
 *
 * The blocks have no extension point for replacing the city field, so a
 * dropdown is placed beside WooCommerce's own input and writes to it. The
 * input stays in charge of the value, validation and saving. If anything here
 * fails, the customer still has WooCommerce's text field.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

/* global bdafBlockParams, bdafCore */
( function () {
	'use strict';

	if ( 'undefined' === typeof bdafBlockParams || 'undefined' === typeof bdafCore ) {
		return;
	}

	var data   = bdafBlockParams.data;
	var core   = bdafCore( data );
	var setter = Object.getOwnPropertyDescriptor( window.HTMLInputElement.prototype, 'value' ).set;
	var queued = false;

	/**
	 * Writes to a React-controlled input.
	 *
	 * @param {HTMLInputElement} input Input.
	 * @param {string}           value Value.
	 * @param {boolean}          blur  Whether to run the field's validation.
	 * @return {void}
	 */
	function write( input, value, blur ) {
		if ( input.value !== value ) {
			setter.call( input, value );
			input.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		}

		if ( blur ) {
			input.dispatchEvent( new FocusEvent( 'focusout', { bubbles: true } ) );
		}
	}

	/**
	 * Creates the dropdown with the block's own class names, so it follows the
	 * theme's styling.
	 *
	 * @param {HTMLInputElement} input City input.
	 * @return {HTMLElement} Wrapper.
	 */
	function build( input ) {
		var wrapper = document.createElement( 'div' );
		var id      = input.id + '-bdaf';

		wrapper.className = 'bdaf-block-thana wc-block-components-state-input wc-block-components-address-form__state';
		wrapper.innerHTML =
			'<div class="wc-blocks-components-select"><div class="wc-blocks-components-select__container">' +
			'<label class="wc-blocks-components-select__label"></label>' +
			'<select class="wc-blocks-components-select__select" size="1"></select>' +
			'<svg viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" width="24" height="24" class="wc-blocks-components-select__expand" aria-hidden="true" focusable="false"><path d="M17.5 11.6L12 16l-5.5-4.4.9-1.2L12 14l4.5-3.6 1 1.2z"></path></svg>' +
			'</div></div>';

		var label  = wrapper.querySelector( 'label' );
		var select = wrapper.querySelector( 'select' );

		label.htmlFor     = id;
		label.textContent = data.i18n.thana;
		select.id         = id;

		select.addEventListener( 'change', function () {
			var target = document.getElementById( input.id );

			if ( target ) {
				write( target, select.value, true );
			}
		} );

		return wrapper;
	}

	/**
	 * Matches one address form's dropdown to its district and city.
	 *
	 * @param {HTMLInputElement} input City input.
	 * @return {void}
	 */
	function sync( input ) {
		var base     = input.id.replace( /city$/, '' );
		var country  = document.getElementById( base + 'country' );
		var state    = document.getElementById( base + 'state' );
		var field    = input.closest( '.wc-block-components-text-input' );
		var existing = document.getElementById( input.id + '-bdaf' );
		var wrapper  = existing ? existing.closest( '.bdaf-block-thana' ) : null;

		if ( ! field || ! field.parentNode ) {
			return;
		}

		if ( data.country !== ( country && country.value ? country.value : data.defaultCountry ) || ! state ) {
			if ( wrapper ) {
				wrapper.remove();
			}

			return;
		}

		if ( ! wrapper || wrapper.nextElementSibling !== field ) {
			if ( wrapper ) {
				wrapper.remove();
			}

			wrapper = build( input );
			field.parentNode.insertBefore( wrapper, field );
		}

		var select   = wrapper.querySelector( 'select' );
		var district = state.value || '';
		var list     = core.thanas( district );
		var value    = core.canonical( district, input.value );
		var unknown  = ! value && input.value;
		var before   = wrapper.getAttribute( 'data-district' );

		// A thana from another district is cleared when the district changes.
		if ( unknown && ( ! data.keepUnknown || ( null !== before && before !== district ) ) ) {
			unknown = '';
			write( input, '', false );
		} else if ( value && value !== input.value ) {
			write( input, value, false );
		}

		var signature = district + '|' + ( unknown || '' );

		if ( wrapper.getAttribute( 'data-signature' ) !== signature ) {
			select.textContent = '';
			select.add( new Option( list.length ? data.i18n.selectThana : data.i18n.selectFirst, '' ) );

			list.forEach( function ( names ) {
				select.add( new Option( core.label( names ), names[ 0 ] ) );
			} );

			if ( unknown ) {
				select.add( new Option( unknown, unknown ) );
			}

			wrapper.setAttribute( 'data-signature', signature );
		}

		wrapper.setAttribute( 'data-district', district );

		if ( select.value !== ( value || unknown || '' ) ) {
			select.value = value || unknown || '';
		}

		var invalid = field.classList.contains( 'has-error' );

		wrapper.classList.toggle( 'has-error', invalid );
		select.setAttribute( 'aria-invalid', invalid ? 'true' : 'false' );
		select.setAttribute( 'aria-required', input.required ? 'true' : 'false' );
	}

	/**
	 * Syncs every address form on the page.
	 *
	 * @return {void}
	 */
	function syncAll() {
		queued = false;

		document.querySelectorAll( '.wc-block-components-address-form input[id$="-city"]' ).forEach( sync );
	}

	/**
	 * Groups bursts of changes into one sync.
	 *
	 * @return {void}
	 */
	function queue() {
		if ( ! queued ) {
			queued = true;
			window.setTimeout( syncAll, 30 );
		}
	}

	function start() {
		new MutationObserver( queue ).observe( document.body, {
			childList: true,
			subtree: true,
			attributes: true,
			attributeFilter: [ 'class' ]
		} );

		document.addEventListener( 'change', queue );

		// Value changes made by the blocks leave no trace in the DOM tree.
		if ( window.wp && window.wp.data ) {
			window.wp.data.subscribe( queue );
		}

		queue();
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
