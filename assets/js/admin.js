( function () {
	'use strict';

	var button = document.getElementById( 'qseo-scan' );
	if ( ! button || ! window.QuerySEOAdmin ) {
		return;
	}

	var status = document.getElementById( 'qseo-scan-status' );
	var progress = document.getElementById( 'qseo-progress' );
	var bar = progress ? progress.querySelector( 'span' ) : null;
	var config = window.QuerySEOAdmin;

	function call( step ) {
		var body = new FormData();
		body.append( 'action', 'queryseo_scan' );
		body.append( 'nonce', config.nonce );
		body.append( 'step', step );
		return fetch( config.ajax, { method: 'POST', credentials: 'same-origin', body: body } )
			.then( function ( response ) {
				return response.json();
			} )
			.then( function ( json ) {
				if ( ! json || ! json.success ) {
					throw new Error( 'scan' );
				}
				return json.data;
			} );
	}

	function show( data ) {
		var total = data.total || 0;
		var done = data.done || 0;
		status.textContent = config.reading + ' ' + done + ' / ' + total + ' ' + config.pages;
		if ( bar ) {
			bar.style.width = ( total ? Math.round( ( 100 * done ) / total ) : 100 ) + '%';
		}
	}

	function next( data ) {
		show( data );
		if ( data.done < data.total ) {
			return call( 'step' ).then( next );
		}
		status.textContent = config.mapping;
		return call( 'finish' );
	}

	button.addEventListener( 'click', function () {
		button.disabled = true;
		if ( progress ) {
			progress.hidden = false;
		}
		status.textContent = config.reading;
		call( 'start' )
			.then( next )
			.then( function () {
				window.location.reload();
			} )
			.catch( function () {
				status.textContent = config.error;
				button.disabled = false;
			} );
	} );
} )();

( function () {
	'use strict';
	document.querySelectorAll( '.qseo-move select' ).forEach( function ( select ) {
		select.addEventListener( 'change', function () {
			if ( select.value ) {
				select.form.submit();
			}
		} );
	} );
} )();

( function () {
	'use strict';
	document.querySelectorAll( '.qseo-schema' ).forEach( function ( cell ) {
		var type = cell.querySelector( '.qseo-schema-type' );
		var business = cell.querySelector( '.qseo-schema-business' );
		if ( ! type || ! business ) {
			return;
		}
		function update() {
			business.hidden = 'LocalBusiness' !== type.value;
			cell.querySelectorAll( '.qseo-schema-fields' ).forEach( function ( block ) {
				var shown = block.getAttribute( 'data-kind' ) === type.value;
				block.hidden = ! shown;
				// Only the currency of the kind shown is sent.
				block.querySelectorAll( '[data-currency]' ).forEach( function ( input ) {
					input.disabled = ! shown;
				} );
			} );
		}
		type.addEventListener( 'change', update );
	} );
} )();
