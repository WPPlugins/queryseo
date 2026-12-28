/**
 * Paco Live Search video renderer: draws a short video from a record or a post and
 * encodes it to MP4 in the browser (WebCodecs + mp4-muxer). Nothing is sent anywhere.
 *
 * window.QueryPressVideoRender.render( item, options ) → Promise<Blob>
 * window.QueryPressVideoRender.preview( canvas, item, time ) → Promise
 *
 * Item: { kind: 'record'|'post', title, category, image, fields: [{label, value}],
 *         description, headings: [], moreInfo, site, listTitle }
 */
( function () {
	'use strict';

	var W = 1280;
	var H = 720;
	var FPS = 30;
	var FADE = 0.5;

	var C = {
		navy: '#0b2545',
		gold: '#d4a62a',
		white: '#ffffff',
		soft: 'rgba(255,255,255,0.74)',
	};
	var FONT = 'system-ui, -apple-system, "Segoe UI", Roboto, Helvetica, Arial, sans-serif';

	/* Colour pairs for items without a photo: always the same pair for the same item. */
	var PALETTES = [
		[ '#13315c', '#1d6fa5' ],
		[ '#3d1f5c', '#8a3fa0' ],
		[ '#0f4c45', '#1f8f7a' ],
		[ '#5c1f2e', '#b3473f' ],
		[ '#2b3a12', '#6a8f2a' ],
		[ '#4a2a0f', '#c07a26' ],
	];

	/* ------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------- */

	function clamp( v, a, b ) {
		return Math.max( a, Math.min( b, v ) );
	}
	function easeOut( t ) {
		t = clamp( t, 0, 1 );
		return 1 - Math.pow( 1 - t, 3 );
	}
	function easeInOut( t ) {
		t = clamp( t, 0, 1 );
		return t < 0.5 ? 4 * t * t * t : 1 - Math.pow( -2 * t + 2, 3 ) / 2;
	}
	function appear( t, start, dur ) {
		return easeOut( ( t - start ) / ( dur || 0.6 ) );
	}
	function hash( text ) {
		var h = 0;
		text = String( text || '' );
		for ( var i = 0; i < text.length; i++ ) {
			h = ( h * 31 + text.charCodeAt( i ) ) | 0;
		}
		return Math.abs( h );
	}

	function loadImage( url ) {
		return new Promise( function ( resolve ) {
			if ( ! url ) {
				resolve( null );
				return;
			}
			var img = new Image();
			img.crossOrigin = 'anonymous';
			img.onload = function () {
				resolve( img );
			};
			img.onerror = function () {
				resolve( null );
			};
			img.src = url;
		} );
	}

	function roundRect( ctx, x, y, w, h, r ) {
		ctx.beginPath();
		ctx.moveTo( x + r, y );
		ctx.arcTo( x + w, y, x + w, y + h, r );
		ctx.arcTo( x + w, y + h, x, y + h, r );
		ctx.arcTo( x, y + h, x, y, r );
		ctx.arcTo( x, y, x + w, y, r );
		ctx.closePath();
	}

	/* Splits text into lines that fit `maxW`, at most `maxLines` (the last one ends in …). */
	function wrap( ctx, text, maxW, maxLines ) {
		var words = String( text || '' ).split( /\s+/ ).filter( Boolean );
		var lines = [];
		var line = '';
		var i;
		for ( i = 0; i < words.length; i++ ) {
			var test = line ? line + ' ' + words[ i ] : words[ i ];
			if ( ctx.measureText( test ).width > maxW && line ) {
				lines.push( line );
				line = words[ i ];
				if ( lines.length === maxLines ) {
					break;
				}
			} else {
				line = test;
			}
		}
		if ( lines.length < maxLines && line ) {
			lines.push( line );
		} else if ( lines.length === maxLines && i < words.length ) {
			var last = lines[ maxLines - 1 ];
			while ( last && ctx.measureText( last + '…' ).width > maxW ) {
				last = last.slice( 0, -1 );
			}
			lines[ maxLines - 1 ] = last.replace( /\s+$/, '' ) + '…';
		}
		return lines;
	}

	/* Largest font size (down to `min`) that fits the text in `maxLines` lines. */
	function fitText( ctx, text, weight, size, min, maxW, maxLines ) {
		for ( var s = size; s >= min; s -= 2 ) {
			ctx.font = weight + ' ' + s + 'px ' + FONT;
			if ( wrap( ctx, text, maxW, maxLines + 1 ).length <= maxLines ) {
				return { size: s, lines: wrap( ctx, text, maxW, maxLines ) };
			}
		}
		ctx.font = weight + ' ' + min + 'px ' + FONT;
		return { size: min, lines: wrap( ctx, text, maxW, maxLines ) };
	}

	function chip( ctx, text, x, y, alpha ) {
		if ( ! text ) {
			return;
		}
		ctx.save();
		ctx.globalAlpha = alpha;
		ctx.font = '600 22px ' + FONT;
		var tw = Math.min( ctx.measureText( text ).width, 700 );
		roundRect( ctx, x, y, tw + 36, 44, 22 );
		ctx.fillStyle = C.gold;
		ctx.fill();
		ctx.fillStyle = C.navy;
		ctx.textBaseline = 'middle';
		ctx.fillText( text, x + 18, y + 23, 700 );
		ctx.restore();
	}

	/* ------------------------------------------------------------------
	 * Backgrounds: the photo, or a design of its own when there is none
	 * ---------------------------------------------------------------- */

	/* Draws the item's visual in the box: its photo with a slow zoom, or the "no photo" design. */
	function drawVisual( ctx, item, img, x, y, w, h, t, zoom, panX ) {
		ctx.save();
		ctx.beginPath();
		ctx.rect( x, y, w, h );
		ctx.clip();
		if ( img ) {
			var scale = Math.max( w / img.width, h / img.height ) * ( zoom || 1 );
			var dw = img.width * scale;
			var dh = img.height * scale;
			ctx.drawImage( img, x + ( w - dw ) / 2 + ( panX || 0 ), y + ( h - dh ) / 2, dw, dh );
		} else {
			drawNoPhoto( ctx, item, x, y, w, h, t );
		}
		ctx.restore();
	}

	/* "No photo" design: two colours of the item, soft moving circles and its initial. */
	function drawNoPhoto( ctx, item, x, y, w, h, t ) {
		var pal = PALETTES[ hash( item.category || item.title ) % PALETTES.length ];
		var g = ctx.createLinearGradient( x, y, x + w, y + h );
		g.addColorStop( 0, pal[ 0 ] );
		g.addColorStop( 1, pal[ 1 ] );
		ctx.fillStyle = g;
		ctx.fillRect( x, y, w, h );

		// Soft circles that drift slowly.
		var seed = hash( item.title );
		for ( var i = 0; i < 6; i++ ) {
			var cx = x + ( ( ( seed >> ( i * 3 ) ) % 100 ) / 100 ) * w + Math.sin( t * 0.4 + i ) * 18;
			var cy = y + ( ( ( seed >> ( i * 2 + 1 ) ) % 100 ) / 100 ) * h + Math.cos( t * 0.35 + i ) * 14;
			var r = ( 0.12 + ( i % 3 ) * 0.07 ) * Math.max( w, h );
			ctx.beginPath();
			ctx.arc( cx, cy, r, 0, Math.PI * 2 );
			ctx.fillStyle = 'rgba(255,255,255,' + ( 0.04 + ( i % 2 ) * 0.03 ) + ')';
			ctx.fill();
		}

		// Thin gold diagonal lines.
		ctx.strokeStyle = 'rgba(212,166,42,0.35)';
		ctx.lineWidth = 2;
		for ( var k = 0; k < 3; k++ ) {
			var off = ( k * 46 + t * 12 ) % ( w + h );
			ctx.beginPath();
			ctx.moveTo( x + w - off, y );
			ctx.lineTo( x + w - off - h * 0.6, y + h );
			ctx.stroke();
		}

		// The initial of the item, big and translucent.
		var letter = String( item.title || '?' ).trim().charAt( 0 ).toUpperCase();
		var size = Math.min( w, h ) * 0.62;
		ctx.save();
		ctx.font = '800 ' + size + 'px ' + FONT;
		ctx.textAlign = 'center';
		ctx.textBaseline = 'middle';
		ctx.fillStyle = 'rgba(255,255,255,0.13)';
		ctx.fillText( letter, x + w * ( w > 900 ? 0.78 : 0.5 ), y + h * 0.46 );
		ctx.restore();
	}

	/* ------------------------------------------------------------------
	 * Scenes. Each receives t = seconds since the scene started.
	 * ---------------------------------------------------------------- */

	/* Cover: full visual, label and title. */
	function sceneCover( ctx, t, item, img ) {
		drawVisual( ctx, item, img, 0, 0, W, H, t, 1.04 + t * 0.018, 0 );

		var g = ctx.createLinearGradient( 0, H * 0.25, 0, H );
		g.addColorStop( 0, 'rgba(11,37,69,0)' );
		g.addColorStop( 1, 'rgba(11,37,69,' + ( img ? 0.92 : 0.55 ) + ')' );
		ctx.fillStyle = g;
		ctx.fillRect( 0, 0, W, H );

		var fit = fitText( ctx, item.title, '800', 76, 40, W - 160, 3 );
		var lineH = fit.size * 1.12;
		var bottom = 600;
		var top = bottom - ( fit.lines.length - 1 ) * lineH;

		chip( ctx, item.label, 80, top - fit.size - 70 + ( 1 - appear( t, 0.3 ) ) * 20, appear( t, 0.3 ) );

		var a = appear( t, 0.6, 0.8 );
		ctx.save();
		ctx.globalAlpha = a;
		ctx.fillStyle = C.white;
		ctx.font = '800 ' + fit.size + 'px ' + FONT;
		fit.lines.forEach( function ( l, i ) {
			ctx.fillText( l, 80, top + i * lineH + ( 1 - a ) * 30 );
		} );
		ctx.restore();

		ctx.fillStyle = C.gold;
		ctx.fillRect( 80, bottom + 36, 160 * appear( t, 1.2, 0.7 ), 6 );
	}

	/* Left side of the inner scenes: the visual sliding in. Returns the x where the text starts. */
	function sidePanel( ctx, t, item, img ) {
		ctx.fillStyle = C.navy;
		ctx.fillRect( 0, 0, W, H );
		var pw = 560;
		var slide = easeInOut( t / 0.7 );
		drawVisual( ctx, item, img, -pw + pw * slide, 0, pw, H, t, 1.12 - t * 0.012, -20 + t * 4 );
		return 640;
	}

	/* Small label and title at the top of an inner scene. Returns the y below them. */
	function sideHeader( ctx, t, item, x, maxW, kicker ) {
		ctx.save();
		ctx.globalAlpha = appear( t, 0.4 );
		ctx.fillStyle = C.gold;
		ctx.font = '700 22px ' + FONT;
		ctx.fillText( String( kicker || '' ).toUpperCase(), x, 110, maxW );
		var fit = fitText( ctx, item.title, '800', 42, 28, maxW, 2 );
		ctx.fillStyle = C.white;
		ctx.font = '800 ' + fit.size + 'px ' + FONT;
		fit.lines.forEach( function ( l, i ) {
			ctx.fillText( l, x, 160 + i * fit.size * 1.15 );
		} );
		ctx.restore();
		return 160 + fit.lines.length * fit.size * 1.15 + 30;
	}

	/* Paragraph that fades in. */
	function paragraph( ctx, t, start, text, x, y, maxW, lines ) {
		ctx.save();
		ctx.globalAlpha = appear( t, start );
		ctx.fillStyle = C.soft;
		ctx.font = '400 28px ' + FONT;
		wrap( ctx, text, maxW, lines ).forEach( function ( l, i ) {
			ctx.fillText( l, x, y + i * 42 );
		} );
		ctx.restore();
	}

	/* Record details: the data rows appear one by one; with few rows they are bigger
	   and the description fills the space below. */
	function sceneDetails( ctx, t, item, img ) {
		var x = sidePanel( ctx, t, item, img );
		var maxW = W - x - 70;
		var top = sideHeader( ctx, t, item, x, maxW, item.label );
		var rows = item.fields.slice( 0, 4 );

		if ( ! rows.length ) {
			paragraph( ctx, t, 1.0, item.description, x, top + 30, maxW, 7 );
			return;
		}

		var big = rows.length <= 2;
		var rowH = big ? 120 : Math.min( 96, ( H - top - 50 ) / rows.length );
		var labelSize = big ? 24 : 21;
		var valueSize = big ? 44 : 34;

		rows.forEach( function ( f, i ) {
			var a = appear( t, 1.0 + i * 0.9, 0.6 );
			var y = top + i * rowH + ( 1 - a ) * 24;
			ctx.save();
			ctx.globalAlpha = a;
			ctx.fillStyle = C.gold;
			ctx.fillRect( x, y + 6, 6, rowH - 26 );
			ctx.fillStyle = C.soft;
			ctx.font = '500 ' + labelSize + 'px ' + FONT;
			ctx.fillText( f.label, x + 26, y + labelSize + 6, maxW - 26 );
			ctx.fillStyle = C.white;
			var vf = fitText( ctx, f.value, '700', valueSize, 22, maxW - 26, 1 );
			ctx.font = '700 ' + vf.size + 'px ' + FONT;
			ctx.fillText( vf.lines[ 0 ] || '', x + 26, y + labelSize + vf.size + 14 );
			ctx.restore();
		} );

		if ( big && item.description ) {
			var after = top + rows.length * rowH + 20;
			var room = Math.floor( ( H - 60 - after ) / 42 );
			if ( room > 0 ) {
				paragraph( ctx, t, 1.0 + rows.length * 0.9, item.description, x, after + 20, maxW, Math.min( room, 4 ) );
			}
		}
	}

	/* Post: its headings appear one by one as a numbered list. */
	function sceneHeadings( ctx, t, item, img ) {
		var x = sidePanel( ctx, t, item, img );
		var maxW = W - x - 70;
		var top = sideHeader( ctx, t, item, x, maxW, item.listTitle );
		var list = item.headings.slice( 0, 4 );
		var rowH = Math.min( 100, ( H - top - 40 ) / list.length );

		list.forEach( function ( h, i ) {
			var a = appear( t, 0.9 + i * 0.9, 0.6 );
			var y = top + i * rowH + ( 1 - a ) * 20;
			ctx.save();
			ctx.globalAlpha = a;
			ctx.beginPath();
			ctx.arc( x + 22, y + 26, 22, 0, Math.PI * 2 );
			ctx.fillStyle = C.gold;
			ctx.fill();
			ctx.fillStyle = C.navy;
			ctx.font = '800 22px ' + FONT;
			ctx.textAlign = 'center';
			ctx.textBaseline = 'middle';
			ctx.fillText( String( i + 1 ), x + 22, y + 27 );
			ctx.textAlign = 'left';
			ctx.textBaseline = 'alphabetic';
			ctx.fillStyle = C.white;
			var f = fitText( ctx, h, '700', 30, 22, maxW - 64, 2 );
			ctx.font = '700 ' + f.size + 'px ' + FONT;
			f.lines.forEach( function ( l, k ) {
				ctx.fillText( l, x + 64, y + 36 + k * f.size * 1.15 );
			} );
			ctx.restore();
		} );
	}

	/* Post without headings: its summary. */
	function sceneSummary( ctx, t, item, img ) {
		var x = sidePanel( ctx, t, item, img );
		var maxW = W - x - 70;
		var top = sideHeader( ctx, t, item, x, maxW, item.label );
		paragraph( ctx, t, 1.0, item.description, x, top + 30, maxW, 7 );
	}

	/* Closing: title again and where to find it. */
	function sceneClose( ctx, t, item, img ) {
		drawVisual( ctx, item, img, 0, 0, W, H, t, 1.18 - t * 0.02, 0 );
		ctx.fillStyle = 'rgba(11,37,69,' + ( img ? 0.86 : 0.6 ) + ')';
		ctx.fillRect( 0, 0, W, H );

		var a = appear( t, 0.2, 0.7 );
		ctx.save();
		ctx.textAlign = 'center';
		ctx.globalAlpha = a;
		var fit = fitText( ctx, item.title, '800', 60, 34, W - 240, 2 );
		ctx.fillStyle = C.white;
		ctx.font = '800 ' + fit.size + 'px ' + FONT;
		var y0 = 300 - ( fit.lines.length - 1 ) * fit.size * 0.55;
		fit.lines.forEach( function ( l, i ) {
			ctx.fillText( l, W / 2, y0 + i * fit.size * 1.12 + ( 1 - a ) * 20 );
		} );

		ctx.globalAlpha = appear( t, 0.9, 0.7 );
		ctx.fillStyle = C.soft;
		ctx.font = '500 28px ' + FONT;
		ctx.fillText( item.moreInfo, W / 2, 430, W - 200 );

		if ( item.site ) {
			ctx.font = '700 34px ' + FONT;
			var uw = Math.min( ctx.measureText( item.site ).width, W - 260 ) + 64;
			roundRect( ctx, W / 2 - uw / 2, 462, uw, 66, 33 );
			ctx.fillStyle = C.gold;
			ctx.fill();
			ctx.fillStyle = C.navy;
			ctx.textBaseline = 'middle';
			ctx.fillText( item.site, W / 2, 496, W - 260 );
		}
		ctx.restore();
	}

	/* The scenes of an item, depending on its kind and data. */
	function scenesFor( item ) {
		var middle;
		if ( item.kind === 'post' ) {
			middle = item.headings && item.headings.length ? sceneHeadings : sceneSummary;
		} else {
			middle = sceneDetails;
		}
		var middleDur = 6.5;
		if ( middle === sceneHeadings ) {
			middleDur = Math.max( 5.5, 1.6 + Math.min( item.headings.length, 4 ) * 1.1 + 1.5 );
		}
		return [
			{ draw: sceneCover, dur: 4.5 },
			{ draw: middle, dur: middleDur },
			{ draw: sceneClose, dur: 4.0 },
		];
	}

	function totalDuration( scenes ) {
		return scenes.reduce( function ( s, sc ) {
			return s + sc.dur;
		}, 0 );
	}

	/* Normalises the item so every scene finds what it needs. */
	function prepare( item ) {
		var it = Object.assign( { fields: [], headings: [], description: '' }, item );
		it.fields = ( it.fields || [] ).filter( function ( f ) {
			return f && String( f.value || '' ).trim();
		} );
		it.headings = ( it.headings || [] ).filter( function ( h ) {
			return String( h || '' ).trim();
		} );
		it.label = it.category || it.typeLabel || '';
		return it;
	}

	/* Draws the frame at `time` seconds, with crossfades between scenes. */
	function drawFrame( ctx, time, item, img, tmp, scenes ) {
		var total = totalDuration( scenes );
		var start = 0;
		for ( var i = 0; i < scenes.length; i++ ) {
			var sc = scenes[ i ];
			var end = start + sc.dur;
			if ( time < end || i === scenes.length - 1 ) {
				var t = time - start;
				sc.draw( ctx, t, item, img );
				if ( i < scenes.length - 1 && t > sc.dur - FADE ) {
					var tctx = tmp.getContext( '2d' );
					tctx.clearRect( 0, 0, W, H );
					scenes[ i + 1 ].draw( tctx, t - sc.dur, item, img );
					ctx.save();
					ctx.globalAlpha = easeInOut( ( t - ( sc.dur - FADE ) ) / FADE );
					ctx.drawImage( tmp, 0, 0 );
					ctx.restore();
				}
				var fade = Math.min( time / 0.4, ( total - time ) / 0.5, 1 );
				if ( fade < 1 ) {
					ctx.fillStyle = 'rgba(0,0,0,' + ( 1 - clamp( fade, 0, 1 ) ) + ')';
					ctx.fillRect( 0, 0, W, H );
				}
				return;
			}
			start = end;
		}
	}

	/* ------------------------------------------------------------------
	 * Encoding
	 * ---------------------------------------------------------------- */

	function supported() {
		return typeof window.VideoEncoder === 'function' && typeof window.VideoFrame === 'function';
	}

	function pickCodec() {
		var list = [ 'avc1.640028', 'avc1.4d0028', 'avc1.42001f' ];
		var i = 0;
		function next() {
			if ( i >= list.length ) {
				return Promise.resolve( null );
			}
			var cfg = { codec: list[ i++ ], width: W, height: H, bitrate: 5000000, framerate: FPS };
			return VideoEncoder.isConfigSupported( cfg ).then(
				function ( r ) {
					return r.supported ? cfg : next();
				},
				next
			);
		}
		return next();
	}

	function newCanvas() {
		var c = document.createElement( 'canvas' );
		c.width = W;
		c.height = H;
		return c;
	}

	/* ------------------------------------------------------------------
	 * Music
	 * ---------------------------------------------------------------- */

	var RATE = 48000;

	/* Audio codec the browser can encode: AAC when it can (best compatibility), else Opus. */
	function pickAudioCodec() {
		if ( typeof window.AudioEncoder !== 'function' || typeof window.AudioData !== 'function' ) {
			return Promise.resolve( null );
		}
		var list = [
			{ codec: 'mp4a.40.2', mux: 'aac' },
			{ codec: 'opus', mux: 'opus' },
		];
		var i = 0;
		function next() {
			if ( i >= list.length ) {
				return Promise.resolve( null );
			}
			var c = list[ i++ ];
			var cfg = { codec: c.codec, sampleRate: RATE, numberOfChannels: 2, bitrate: 128000 };
			return AudioEncoder.isConfigSupported( cfg ).then(
				function ( r ) {
					return r.supported ? { cfg: cfg, mux: c.mux } : next();
				},
				next
			);
		}
		return next();
	}

	/* The track cut to the length of the video, with a soft start and end. */
	function mixMusic( url, duration ) {
		if ( ! url || typeof window.OfflineAudioContext !== 'function' ) {
			return Promise.resolve( null );
		}
		var length = Math.ceil( duration * RATE );
		var ctx = new OfflineAudioContext( 2, length, RATE );
		return fetch( url, { credentials: 'same-origin' } )
			.then( function ( r ) {
				if ( ! r.ok ) {
					throw new Error( r.status );
				}
				return r.arrayBuffer();
			} )
			.then( function ( data ) {
				return new Promise( function ( resolve, reject ) {
					ctx.decodeAudioData( data, resolve, reject );
				} );
			} )
			.then( function ( buffer ) {
				var src = ctx.createBufferSource();
				src.buffer = buffer;
				var gain = ctx.createGain();
				gain.gain.setValueAtTime( 0, 0 );
				gain.gain.linearRampToValueAtTime( 0.9, 0.4 );
				gain.gain.setValueAtTime( 0.9, Math.max( 0.5, duration - 1.8 ) );
				gain.gain.linearRampToValueAtTime( 0, duration );
				src.connect( gain );
				gain.connect( ctx.destination );
				src.start( 0 );
				return ctx.startRendering();
			} )
			.catch( function () {
				return null; // The video is still made, without music.
			} );
	}

	/* Encodes the mixed music into the muxer. Resolves true when the music was added. */
	function encodeMusic( muxer, audio, buffer ) {
		return new Promise( function ( resolve ) {
			var failed = false;
			var encoder = new AudioEncoder( {
				output: function ( chunk, meta ) {
					muxer.addAudioChunk( chunk, meta );
				},
				error: function () {
					failed = true;
				},
			} );
			encoder.configure( audio.cfg );
			var left = buffer.getChannelData( 0 );
			var right = buffer.numberOfChannels > 1 ? buffer.getChannelData( 1 ) : left;
			var size = 1024;
			for ( var pos = 0; pos < buffer.length && ! failed; pos += size ) {
				var n = Math.min( size, buffer.length - pos );
				var planar = new Float32Array( n * 2 );
				planar.set( left.subarray( pos, pos + n ), 0 );
				planar.set( right.subarray( pos, pos + n ), n );
				var data = new AudioData( {
					format: 'f32-planar',
					sampleRate: RATE,
					numberOfFrames: n,
					numberOfChannels: 2,
					timestamp: Math.round( ( pos * 1e6 ) / RATE ),
					data: planar,
				} );
				encoder.encode( data );
				data.close();
			}
			encoder.flush().then(
				function () {
					encoder.close();
					resolve( ! failed );
				},
				function () {
					resolve( false );
				}
			);
		} );
	}

	/* ------------------------------------------------------------------
	 * Render
	 * ---------------------------------------------------------------- */

	function render( rawItem, opts ) {
		opts = opts || {};
		var onProgress = opts.onProgress || function () {};
		if ( ! supported() ) {
			return Promise.reject( new Error( 'unsupported' ) );
		}

		var item = prepare( rawItem );
		var scenes = scenesFor( item );
		var canvas = newCanvas();
		var ctx = canvas.getContext( '2d' );
		var tmp = newCanvas();
		var duration = totalDuration( scenes );
		var withMusic = false;

		return Promise.all( [ loadImage( item.image ), pickCodec(), opts.music ? pickAudioCodec() : null, opts.music ? mixMusic( opts.music, duration ) : null ] ).then( function ( res ) {
			var img = res[ 0 ];
			var cfg = res[ 1 ];
			var audio = res[ 2 ];
			var music = res[ 3 ];
			if ( ! cfg ) {
				throw new Error( 'unsupported' );
			}
			var useAudio = !! ( audio && music );

			var muxOpts = {
				target: new Mp4Muxer.ArrayBufferTarget(),
				video: { codec: 'avc', width: W, height: H, frameRate: FPS },
				fastStart: 'in-memory',
			};
			if ( useAudio ) {
				muxOpts.audio = { codec: audio.mux, numberOfChannels: 2, sampleRate: RATE };
			}
			var muxer = new Mp4Muxer.Muxer( muxOpts );

			var musicDone = useAudio
				? encodeMusic( muxer, audio, music ).then( function ( ok ) {
						withMusic = ok;
				  } )
				: Promise.resolve();

			return musicDone.then( function () {
				return encodeVideo( muxer, cfg, img );
			} );
		} );

		function encodeVideo( muxer, cfg, img ) {
			var failure = null;
			var encoder = new VideoEncoder( {
				output: function ( chunk, meta ) {
					muxer.addVideoChunk( chunk, meta );
				},
				error: function ( e ) {
					failure = e;
				},
			} );
			encoder.configure( cfg );

			var frames = Math.round( totalDuration( scenes ) * FPS );
			var i = 0;

			function step() {
				if ( failure ) {
					return Promise.reject( failure );
				}
				if ( i >= frames ) {
					return encoder.flush().then( function () {
						encoder.close();
						muxer.finalize();
						var blob = new Blob( [ muxer.target.buffer ], { type: 'video/mp4' } );
						blob.qpMusic = withMusic;
						return blob;
					} );
				}
				var batchEnd = Math.min( frames, i + 6 );
				for ( ; i < batchEnd; i++ ) {
					drawFrame( ctx, i / FPS, item, img, tmp, scenes );
					var frame = new VideoFrame( canvas, {
						timestamp: Math.round( ( i * 1e6 ) / FPS ),
						duration: Math.round( 1e6 / FPS ),
					} );
					encoder.encode( frame, { keyFrame: i % ( FPS * 2 ) === 0 } );
					frame.close();
				}
				onProgress( i / frames );
				return new Promise( function ( r ) {
					( function wait() {
						if ( encoder.encodeQueueSize > 12 ) {
							setTimeout( wait, 5 );
						} else {
							setTimeout( r, 0 );
						}
					} )();
				} ).then( step );
			}

			return step();
		}
	}

	/* Draws one still frame on a canvas (the preview). `time` in seconds. */
	var imageCache = {};
	function preview( canvas, rawItem, time ) {
		var item = prepare( rawItem );
		var scenes = scenesFor( item );
		var key = item.image || '';
		var p = imageCache[ key ] ? Promise.resolve( imageCache[ key ] ) : loadImage( item.image );
		return p.then( function ( img ) {
			if ( img ) {
				imageCache[ key ] = img;
			}
			canvas.width = W;
			canvas.height = H;
			drawFrame( canvas.getContext( '2d' ), time, item, img, newCanvas(), scenes );
		} );
	}

	/* Start time and length of each scene, for the preview buttons. */
	function sceneTimes( rawItem ) {
		var scenes = scenesFor( prepare( rawItem ) );
		var out = [];
		var start = 0;
		scenes.forEach( function ( sc ) {
			out.push( { start: start, dur: sc.dur } );
			start += sc.dur;
		} );
		return out;
	}

	window.QueryPressVideoRender = {
		render: render,
		preview: preview,
		supported: supported,
		sceneTimes: sceneTimes,
		width: W,
		height: H,
	};
} )();
