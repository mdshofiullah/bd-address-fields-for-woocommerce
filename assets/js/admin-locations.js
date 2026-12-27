/**
 * Location manager: districts on the left, the chosen district's thanas on the
 * right. The result is written to a hidden field and saved with the form.
 *
 * @package BD_Address_Fields
 * @since   1.1.0
 */

/* global bdafLocations */
( function () {
	'use strict';

	var root  = document.getElementById( 'bdaf-locations' );
	var field = document.getElementById( 'bdaf_locations_json' );

	if ( ! root || ! field || 'undefined' === typeof bdafLocations ) {
		return;
	}

	var text      = bdafLocations.i18n;
	var districts = bdafLocations.districts;
	var thanas    = bdafLocations.thanas;
	var saved     = bdafLocations.saved;
	var offCodes  = {};
	var offNames  = {};
	var custom    = {};
	var codes     = Object.keys( districts );
	var chosen    = codes.indexOf( 'BD-13' ) > -1 ? 'BD-13' : codes[ 0 ];

	Object.keys( saved.districts || {} ).forEach( function ( key ) {
		offCodes[ saved.districts[ key ] ] = true;
	} );

	codes.forEach( function ( code ) {
		offNames[ code ] = {};
		custom[ code ]   = {};

		( saved.thanas[ code ] || [] ).forEach( function ( name ) {
			offNames[ code ][ name ] = true;
		} );

		Object.keys( saved.custom[ code ] || {} ).forEach( function ( name ) {
			custom[ code ][ name ] = saved.custom[ code ][ name ];
		} );
	} );

	function el( tag, attributes, children ) {
		var node = document.createElement( tag );

		Object.keys( attributes || {} ).forEach( function ( name ) {
			if ( 'text' === name ) {
				node.textContent = attributes[ name ];
			} else if ( name in node && 'list' !== name ) {
				node[ name ] = attributes[ name ];
			} else {
				node.setAttribute( name, attributes[ name ] );
			}
		} );

		( children || [] ).forEach( function ( child ) {
			node.appendChild( child );
		} );

		return node;
	}

	function names( code ) {
		return Object.keys( thanas[ code ] || {} );
	}

	function countText( code ) {
		var all = names( code );
		var on  = offCodes[ code ] ? 0 : all.filter( function ( name ) {
			return ! offNames[ code ][ name ];
		} ).length;

		return text.count.replace( '%1$s', on ).replace( '%2$s', all.length );
	}

	// Marks the form as changed so WooCommerce enables its save button.
	function store( changed ) {
		var data = { districts: Object.keys( offCodes ), thanas: {}, custom: {} };

		codes.forEach( function ( code ) {
			var off = Object.keys( offNames[ code ] );

			if ( off.length ) {
				data.thanas[ code ] = off;
			}

			if ( Object.keys( custom[ code ] ).length ) {
				data.custom[ code ] = custom[ code ];
			}
		} );

		field.value = JSON.stringify( data );

		if ( changed ) {
			field.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			field.dispatchEvent( new Event( 'input', { bubbles: true } ) );
		}
	}

	var search = el( 'input', { type: 'search', className: 'bdaf-search', placeholder: 'Dhaka / ঢাকা', 'aria-label': text.search } );
	var list   = el( 'ul', { className: 'bdaf-districts' } );
	var panel  = el( 'div', { className: 'bdaf-panel' } );

	function drawDistricts() {
		var term  = search.value.toLowerCase().trim();
		var shown = codes.filter( function ( code ) {
			return -1 !== districts[ code ].join( ' ' ).toLowerCase().indexOf( term );
		} );

		list.textContent = '';

		if ( ! shown.length ) {
			list.appendChild( el( 'li', { className: 'bdaf-empty', text: text.empty } ) );
		}

		shown.forEach( function ( code ) {
			var button = el( 'button', { type: 'button', 'aria-pressed': code === chosen ? 'true' : 'false', className: offCodes[ code ] ? 'is-off' : '' }, [
				el( 'span', { className: 'bdaf-name', text: districts[ code ][ 0 ] + ' ' }, [ el( 'span', { lang: 'bn', text: districts[ code ][ 1 ] } ) ] ),
				el( 'span', { className: 'bdaf-count', text: countText( code ) } )
			] );

			button.addEventListener( 'click', function () {
				chosen = code;
				drawDistricts();
				drawPanel();
			} );

			list.appendChild( el( 'li', {}, [ button ] ) );
		} );
	}

	function changed( redraw ) {
		var top = list.scrollTop;

		store( true );
		drawDistricts();
		list.scrollTop = top;

		if ( redraw ) {
			drawPanel();
		}
	}

	function setAll( on ) {
		offNames[ chosen ] = {};

		if ( ! on ) {
			names( chosen ).forEach( function ( name ) {
				offNames[ chosen ][ name ] = true;
			} );
		}

		changed( true );
	}

	function drawPanel() {
		var code    = chosen;
		var deliver = el( 'input', { type: 'checkbox', checked: ! offCodes[ code ] } );
		var all     = el( 'button', { type: 'button', className: 'button', text: text.all, disabled: !! offCodes[ code ] } );
		var none    = el( 'button', { type: 'button', className: 'button', text: text.none, disabled: !! offCodes[ code ] } );
		var grid    = el( 'div', { className: 'bdaf-thanas' + ( offCodes[ code ] ? ' is-off' : '' ) } );
		var english = el( 'input', { type: 'text', placeholder: text.english, 'aria-label': text.english } );
		var bangla  = el( 'input', { type: 'text', placeholder: text.bangla, 'aria-label': text.bangla, lang: 'bn' } );
		var add     = el( 'button', { type: 'button', className: 'button', text: text.add } );
		var error   = el( 'span', { className: 'bdaf-error', role: 'alert' } );

		deliver.addEventListener( 'change', function () {
			if ( deliver.checked ) {
				delete offCodes[ code ];
			} else {
				offCodes[ code ] = true;
			}

			changed( true );
		} );

		all.addEventListener( 'click', function () {
			setAll( true );
		} );

		none.addEventListener( 'click', function () {
			setAll( false );
		} );

		names( code ).forEach( function ( name ) {
			var box   = el( 'input', { type: 'checkbox', checked: ! offNames[ code ][ name ], disabled: !! offCodes[ code ] } );
			var label = el( 'label', {}, [ box, el( 'span', { text: name + ' ' }, [ el( 'span', { lang: 'bn', text: thanas[ code ][ name ] || '' } ) ] ) ] );
			var item  = el( 'div', { className: 'bdaf-thana-item' }, [ label ] );

			box.addEventListener( 'change', function () {
				if ( box.checked ) {
					delete offNames[ code ][ name ];
				} else {
					offNames[ code ][ name ] = true;
				}

				changed( false );
			} );

			if ( Object.prototype.hasOwnProperty.call( custom[ code ], name ) ) {
				var remove = el( 'button', { type: 'button', className: 'button-link button-link-delete', text: text.remove, 'aria-label': text.remove + ' ' + name } );

				remove.addEventListener( 'click', function () {
					delete custom[ code ][ name ];
					delete offNames[ code ][ name ];
					delete thanas[ code ][ name ];
					changed( true );
				} );

				item.appendChild( el( 'span', { className: 'bdaf-own' }, [ el( 'span', { text: text.added + ' · ' } ), remove ] ) );
			}

			grid.appendChild( item );
		} );

		function addArea() {
			var name  = english.value.replace( /\s+/g, ' ' ).trim();
			var taken = names( code ).some( function ( other ) {
				return other.toLowerCase() === name.toLowerCase();
			} );

			if ( ! name ) {
				english.focus();

				return;
			}

			if ( taken ) {
				error.textContent = text.exists;

				return;
			}

			custom[ code ][ name ] = bangla.value.trim();
			thanas[ code ][ name ] = bangla.value.trim();
			changed( true );
		}

		add.addEventListener( 'click', addArea );

		[ english, bangla ].forEach( function ( input ) {
			input.addEventListener( 'keydown', function ( event ) {
				if ( 'Enter' === event.key ) {
					event.preventDefault();
					addArea();
				}
			} );
		} );

		panel.textContent = '';
		panel.appendChild( el( 'div', { className: 'bdaf-panel-head' }, [
			el( 'h3', { text: districts[ code ][ 0 ] + ' ' }, [ el( 'span', { lang: 'bn', text: districts[ code ][ 1 ] } ) ] ),
			el( 'label', { className: 'bdaf-deliver' }, [ deliver, el( 'span', { text: text.deliver } ) ] ),
			el( 'div', { className: 'bdaf-bulk' }, [ all, none ] )
		] ) );
		panel.appendChild( grid );
		panel.appendChild( el( 'div', { className: 'bdaf-add' }, [ english, bangla, add, error ] ) );
	}

	search.addEventListener( 'input', function ( event ) {
		event.stopPropagation();
		drawDistricts();
	} );

	search.addEventListener( 'keydown', function ( event ) {
		if ( 'Enter' === event.key ) {
			event.preventDefault();
		}
	} );

	root.textContent = '';
	root.appendChild( el( 'div', { className: 'bdaf-side' }, [ search, list ] ) );
	root.appendChild( panel );

	store( false );
	drawDistricts();
	drawPanel();
}() );
