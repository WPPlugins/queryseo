/**
 * Paco Live Search: the Videos screen. Pick a record or post, change the texts of the
 * video if you like, preview each scene, create the MP4 in the browser, download it
 * and save it to the Media Library, linked to its content.
 */
( function () {
	'use strict';

	var D = window.QueryPressVideoData;
	var R = window.QueryPressVideoRender;
	if ( ! D || ! R ) {
		return;
	}

	var $ = function ( id ) {
		return document.getElementById( id );
	};
	var select = $( 'qpv-item' );
	var createBtn = $( 'qpv-create' );
	var editLink = $( 'qpv-edit' );
	var canvas = $( 'qpv-preview' );
	var video = $( 'qpv-video' );
	var status = $( 'qpv-status' );
	var bar = document.querySelector( '.qpv-progress' );
	var actions = document.querySelector( '.qpv-actions' );
	var download = $( 'qpv-download' );
	var saveBtn = $( 'qpv-save' );
	var textsBox = $( 'qpv-texts' );
	var scenesBox = $( 'qpv-scenes' );
	var note = $( 'qpv-note' );
	var musicBox = $( 'qpv-music' );
	var tracks = D.tracks || [];
	var musicSelect = null;
	var player = null;

	var blob = null;
	var objectUrl = '';
	var current = null; // The item with the texts as they are now in the form.
	var sceneIndex = 0;
	var previewTimer = 0;
	var busy = false;

	function setStatus( text, isError ) {
		status.textContent = text;
		status.classList.toggle( 'qpv-error', !! isError );
	}

	function el( tag, attrs, text ) {
		var e = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			e.setAttribute( k, attrs[ k ] );
		} );
		if ( text !== undefined ) {
			e.textContent = text;
		}
		return e;
	}

	function slug( text ) {
		return (
			String( text || 'video' )
				.normalize( 'NFD' )
				.replace( /[\u0300-\u036f]/g, '' )
				.toLowerCase()
				.replace( /[^a-z0-9]+/g, '-' )
				.replace( /^-|-$/g, '' )
				.slice( 0, 60 ) || 'video'
		);
	}

	/* A fresh copy of an item, with the default closing texts. */
	function original( index ) {
		var it = JSON.parse( JSON.stringify( D.items[ index ] ) );
		it.moreInfo = it.kind === 'post' ? D.readMore : D.more;
		it.site = D.site;
		it.listTitle = D.listTitle;
		return it;
	}

	function resetResult() {
		if ( objectUrl ) {
			URL.revokeObjectURL( objectUrl );
			objectUrl = '';
		}
		blob = null;
		video.hidden = true;
		video.removeAttribute( 'src' );
		canvas.hidden = false;
		actions.hidden = true;
	}

	/* ------------------------------------------------------------------
	 * Preview of one scene
	 * ---------------------------------------------------------------- */

	function drawPreview() {
		var times = R.sceneTimes( current );
		var s = times[ Math.min( sceneIndex, times.length - 1 ) ];
		// A moment when everything of the scene is already on screen.
		var t = s.start + Math.min( s.dur - 0.7, sceneIndex === 1 ? s.dur - 0.8 : 2.5 );
		R.preview( canvas, current, t );
	}

	function schedulePreview() {
		clearTimeout( previewTimer );
		previewTimer = setTimeout( function () {
			resetResult();
			drawPreview();
		}, 150 );
	}

	function buildSceneButtons() {
		scenesBox.textContent = '';
		D.i18n.scenes.forEach( function ( name, i ) {
			var b = el( 'button', { type: 'button', class: 'button' + ( i === sceneIndex ? ' qpv-on' : '' ) }, name );
			b.addEventListener( 'click', function () {
				sceneIndex = i;
				buildSceneButtons();
				resetResult();
				drawPreview();
			} );
			scenesBox.appendChild( b );
		} );
	}

	/* ------------------------------------------------------------------
	 * Form with the texts of the video
	 * ---------------------------------------------------------------- */

	function input( labelText, value, onInput, multiline ) {
		var wrap = el( 'p', { class: 'qpv-field' } );
		var id = 'qpv-f-' + Math.random().toString( 36 ).slice( 2 );
		wrap.appendChild( el( 'label', { for: id }, labelText ) );
		var f = el( multiline ? 'textarea' : 'input', multiline ? { id: id, rows: '4' } : { id: id, type: 'text' } );
		f.value = value || '';
		f.addEventListener( 'input', function () {
			onInput( f.value );
			schedulePreview();
		} );
		wrap.appendChild( f );
		return wrap;
	}

	function buildTexts() {
		textsBox.textContent = '';
		textsBox.appendChild( el( 'h2', {}, D.i18n.texts ) );
		textsBox.appendChild( el( 'p', { class: 'description' }, D.i18n.textsHelp ) );

		textsBox.appendChild(
			input( D.i18n.title, current.title, function ( v ) {
				current.title = v;
			} )
		);
		textsBox.appendChild(
			input( D.i18n.label, current.category || current.typeLabel, function ( v ) {
				current.category = v;
				current.typeLabel = '';
			} )
		);

		if ( current.kind === 'record' && current.fields.length ) {
			textsBox.appendChild( el( 'h3', {}, D.i18n.data ) );
			current.fields.forEach( function ( f ) {
				var row = el( 'div', { class: 'qpv-row' } );
				var lab = el( 'input', { type: 'text', 'aria-label': D.i18n.label } );
				lab.value = f.label;
				lab.addEventListener( 'input', function () {
					f.label = lab.value;
					schedulePreview();
				} );
				var val = el( 'input', { type: 'text', 'aria-label': D.i18n.data } );
				val.value = f.value;
				val.addEventListener( 'input', function () {
					f.value = val.value;
					schedulePreview();
				} );
				row.appendChild( lab );
				row.appendChild( val );
				textsBox.appendChild( row );
			} );
		}

		if ( current.kind === 'post' && current.headings.length ) {
			textsBox.appendChild( el( 'h3', {}, D.i18n.headings ) );
			current.headings.slice( 0, 4 ).forEach( function ( h, i ) {
				textsBox.appendChild(
					input( String( i + 1 ), h, function ( v ) {
						current.headings[ i ] = v;
					} )
				);
			} );
		}

		// The summary is used by records with little data and by posts without headings.
		var usesSummary = current.kind === 'post' ? ! current.headings.length : current.fields.length <= 2;
		if ( usesSummary ) {
			textsBox.appendChild(
				input(
					D.i18n.summary,
					current.description,
					function ( v ) {
						current.description = v;
					},
					true
				)
			);
		}

		textsBox.appendChild( el( 'h3', {}, D.i18n.scenes[ 2 ] ) );
		textsBox.appendChild(
			input( D.i18n.closing, current.moreInfo, function ( v ) {
				current.moreInfo = v;
			} )
		);
		textsBox.appendChild(
			input( D.i18n.address, current.site, function ( v ) {
				current.site = v;
			} )
		);

		var restore = el( 'button', { type: 'button', class: 'button-link' }, D.i18n.restore );
		restore.addEventListener( 'click', function () {
			loadItem();
		} );
		textsBox.appendChild( el( 'p' ) ).appendChild( restore );
	}

	function loadItem() {
		current = original( select.value );
		editLink.href = current.edit || '#';
		editLink.hidden = ! current.edit;
		note.hidden = !! current.image;
		note.textContent = current.image ? '' : D.i18n.noPhoto;
		buildTexts();
		buildSceneButtons();
		resetResult();
		setStatus( R.supported() ? '' : D.i18n.unsupported, ! R.supported() );
		drawPreview();
	}

	/* ------------------------------------------------------------------
	 * Music
	 * ---------------------------------------------------------------- */

	function stopListening( btn ) {
		if ( player ) {
			player.pause();
			player = null;
		}
		if ( btn ) {
			btn.textContent = D.i18n.listen;
		}
	}

	function buildMusic() {
		if ( ! tracks.length ) {
			return;
		}
		var label = el( 'label', { for: 'qpv-track' }, D.i18n.music );
		musicSelect = el( 'select', { id: 'qpv-track' } );
		musicSelect.appendChild( el( 'option', { value: '' }, D.i18n.noMusic ) );
		tracks.forEach( function ( t, i ) {
			var o = el( 'option', { value: String( i ) }, t.title + ' · ' + t.artist );
			if ( i === 0 ) {
				o.selected = true;
			}
			musicSelect.appendChild( o );
		} );
		var listen = el( 'button', { type: 'button', class: 'button' }, D.i18n.listen );
		listen.addEventListener( 'click', function () {
			if ( player ) {
				stopListening( listen );
				return;
			}
			var t = tracks[ musicSelect.value ];
			if ( ! t ) {
				return;
			}
			player = new Audio( t.url );
			player.addEventListener( 'ended', function () {
				stopListening( listen );
			} );
			player.play();
			listen.textContent = D.i18n.stop;
		} );
		musicSelect.addEventListener( 'change', function () {
			stopListening( listen );
			listen.disabled = musicSelect.value === '';
		} );
		musicBox.appendChild( label );
		musicBox.appendChild( musicSelect );
		musicBox.appendChild( listen );
		musicBox.appendChild( el( 'span', { class: 'description' }, D.i18n.musicHelp ) );
	}

	function chosenTrack() {
		if ( ! musicSelect || musicSelect.value === '' ) {
			return '';
		}
		var t = tracks[ musicSelect.value ];
		return t ? t.url : '';
	}

	/* ------------------------------------------------------------------
	 * Start
	 * ---------------------------------------------------------------- */

	buildMusic();

	if ( ! D.items.length ) {
		createBtn.disabled = true;
		select.disabled = true;
		editLink.hidden = true;
		setStatus( D.i18n.none );
		return;
	}

	var groups = {};
	D.items.forEach( function ( it, i ) {
		var g = it.group || it.typeLabel;
		if ( ! groups[ g ] ) {
			groups[ g ] = el( 'optgroup', { label: g } );
			select.appendChild( groups[ g ] );
		}
		var o = el( 'option', { value: String( i ) }, it.title || '#' + it.id );
		if ( D.selected && Number( it.id ) === Number( D.selected ) ) {
			o.selected = true;
		}
		groups[ g ].appendChild( o );
	} );

	if ( ! R.supported() ) {
		createBtn.disabled = true;
	}

	select.addEventListener( 'change', function () {
		sceneIndex = 0;
		loadItem();
	} );
	loadItem();

	/* ------------------------------------------------------------------
	 * Create, download and save
	 * ---------------------------------------------------------------- */

	createBtn.addEventListener( 'click', function () {
		if ( busy ) {
			return;
		}
		busy = true;
		createBtn.disabled = true;
		select.disabled = true;
		resetResult();
		bar.hidden = false;
		bar.firstElementChild.style.width = '0%';
		setStatus( D.i18n.creating );
		var item = JSON.parse( JSON.stringify( current ) );
		var started = performance.now();

		var music = chosenTrack();
		if ( player ) {
			player.pause();
			player = null;
			var b = musicBox.querySelector( 'button' );
			if ( b ) {
				b.textContent = D.i18n.listen;
			}
		}

		R.render( item, {
			music: music,
			onProgress: function ( p ) {
				bar.firstElementChild.style.width = Math.round( p * 100 ) + '%';
			},
		} )
			.then( function ( result ) {
				blob = result;
				objectUrl = URL.createObjectURL( blob );
				video.addEventListener(
					'loadeddata',
					function () {
						video.currentTime = 2;
					},
					{ once: true }
				);
				video.src = objectUrl;
				video.hidden = false;
				canvas.hidden = true;
				download.href = objectUrl;
				download.download = slug( item.title ) + '.mp4';
				actions.hidden = false;
				var info = ( ( performance.now() - started ) / 1000 ).toFixed( 1 ) + ' s · ' + ( blob.size / 1048576 ).toFixed( 1 ) + ' MB';
				setStatus( D.i18n.done.replace( '%s', info ) + ( music && ! blob.qpMusic ? ' ' + D.i18n.noAudio : '' ) );
			} )
			.catch( function ( e ) {
				setStatus( e && e.message === 'unsupported' ? D.i18n.unsupported : D.i18n.error + ' ' + ( e && e.message ? e.message : e ), true );
			} )
			.finally( function () {
				busy = false;
				bar.hidden = true;
				createBtn.disabled = ! R.supported();
				select.disabled = false;
			} );
	} );

	saveBtn.addEventListener( 'click', function () {
		if ( ! blob ) {
			return;
		}
		var item = current;
		saveBtn.disabled = true;
		setStatus( D.i18n.saving );

		fetch( D.restUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'X-WP-Nonce': D.nonce,
				'Content-Type': 'video/mp4',
				'Content-Disposition': 'attachment; filename="' + slug( item.title ) + '.mp4"',
			},
			body: blob,
		} )
			.then( function ( r ) {
				return r.json().then( function ( j ) {
					if ( ! r.ok ) {
						throw new Error( j && j.message ? j.message : r.status );
					}
					return j;
				} );
			} )
			.then( function ( media ) {
				var body = new URLSearchParams();
				body.append( 'action', 'querypress_video_saved' );
				body.append( 'nonce', D.ajaxNonce );
				body.append( 'attachment', media.id );
				body.append( 'item', item.id );
				return fetch( D.ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } ).then( function () {
					return media;
				} );
			} )
			.then( function ( media ) {
				status.classList.remove( 'qpv-error' );
				status.textContent = D.i18n.saved + ' ';
				var a = el( 'a', { href: 'post.php?post=' + media.id + '&action=edit' }, D.i18n.open );
				status.appendChild( a );
			} )
			.catch( function ( e ) {
				setStatus( D.i18n.saveError + ' ' + ( e && e.message ? e.message : e ), true );
			} )
			.finally( function () {
				saveBtn.disabled = false;
			} );
	} );
} )();
