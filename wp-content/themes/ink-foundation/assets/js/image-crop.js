/**
 * Shared ImageCrop component: one crop dialog for every user image.
 *
 * Round 1:1 frame for the profile photo, wide 3:1 frame for the cover image;
 * only the frame differs. Drag to position, slider to zoom (100% to 300%).
 * The cropped result is drawn on a canvas and handed to `onSave( blob )`.
 *
 *   window.InkImageCrop.open( {
 *     kind: 'rond' | 'breed',
 *     file: File,                              // the chosen image
 *     title, hint,
 *     strings: { zoom, remove, cancel, save, error },
 *     canRemove: bool,
 *     onSave: function ( blob ) -> Promise,    // reject( { message } ) shows the error
 *     onRemove: function () -> Promise,
 *     onLoadError: function ()                 // the file is not a readable image
 *   } );
 *
 * Markup/CSS: `ink-crop*` in primitives.css. The server re-checks type, size and
 * ratio (Ink\Social\ImageCrop), so this is convenience, not the security gate.
 */
( function () {
	'use strict';

	var FRAMES = { rond: { out: [ 512, 512 ] }, breed: { out: [ 1500, 500 ] } };

	function el( tag, cls, text ) {
		var node = document.createElement( tag );
		if ( cls ) {
			node.className = cls;
		}
		if ( text ) {
			node.textContent = text;
		}
		return node;
	}

	function open( opts ) {
		var kind = FRAMES[ opts.kind ] ? opts.kind : 'rond';
		var frameDef = FRAMES[ kind ];
		var s = opts.strings || {};
		var url = window.URL.createObjectURL( opts.file );
		var img = new window.Image();
		var previouslyFocused = document.activeElement;

		var root = el( 'div', 'ink-crop-dialoog' );
		var backdrop = el( 'div', 'ink-crop-dialoog__agtergrond' );
		var card = el( 'div', 'ink-card ink-crop' );
		card.setAttribute( 'role', 'dialog' );
		card.setAttribute( 'aria-modal', 'true' );
		var title = el( 'h2', 'ink-heading-h3 ink-crop__titel', opts.title );
		title.id = 'ink-crop-titel';
		card.setAttribute( 'aria-labelledby', title.id );
		var hint = el( 'p', 'ink-crop__wenk', opts.hint );
		var stage = el( 'div', 'ink-crop__verhoog' + ( 'breed' === kind ? ' ink-crop__verhoog--breed' : '' ) );
		var frame = el( 'div', 'ink-crop__raam ink-crop__raam--' + kind );
		stage.appendChild( frame );

		var controls = el( 'div', 'ink-crop__beheer' );
		var range = el( 'input' );
		range.type = 'range';
		range.min = '100';
		range.max = '300';
		range.value = '100';
		range.setAttribute( 'aria-label', s.zoom || '' );
		var zoomValue = el( 'span', '', '100%' );
		controls.appendChild( el( 'span', '', s.zoom ) );
		controls.appendChild( range );
		controls.appendChild( zoomValue );

		var actions = el( 'div', 'ink-crop__aksies' );
		var removeBtn = el( 'button', 'ink-btn ink-btn--sm ink-btn--subtle ink-crop__verwyder', s.remove );
		removeBtn.type = 'button';
		var cancelBtn = el( 'button', 'ink-btn ink-btn--subtle', s.cancel );
		cancelBtn.type = 'button';
		var saveBtn = el( 'button', 'ink-btn ink-btn--primary', s.save );
		saveBtn.type = 'button';
		if ( opts.canRemove && opts.onRemove ) {
			actions.appendChild( removeBtn );
		}
		actions.appendChild( cancelBtn );
		actions.appendChild( saveBtn );

		var status = el( 'p', 'ink-crop__status' );
		status.setAttribute( 'role', 'alert' );

		card.appendChild( title );
		card.appendChild( hint );
		card.appendChild( stage );
		card.appendChild( controls );
		card.appendChild( actions );
		card.appendChild( status );
		root.appendChild( backdrop );
		root.appendChild( card );

		// State in screen px: baseScale (cover-fit the frame) x zoom = image scale;
		// ox/oy = image top-left relative to the frame's top-left.
		var fw = 0, fh = 0, fl = 0, ft = 0, baseScale = 1, zoom = 1, ox = 0, oy = 0;

		function measure() {
			var sr = stage.getBoundingClientRect();
			var fr = frame.getBoundingClientRect();
			fw = fr.width;
			fh = fr.height;
			fl = fr.left - sr.left;
			ft = fr.top - sr.top;
		}

		function clampOffsets() {
			var scale = baseScale * zoom;
			ox = Math.min( 0, Math.max( fw - img.naturalWidth * scale, ox ) );
			oy = Math.min( 0, Math.max( fh - img.naturalHeight * scale, oy ) );
		}

		function paint() {
			var scale = baseScale * zoom;
			stage.style.backgroundSize = ( img.naturalWidth * scale ) + 'px ' + ( img.naturalHeight * scale ) + 'px';
			stage.style.backgroundPosition = ( fl + ox ) + 'px ' + ( ft + oy ) + 'px';
			zoomValue.textContent = Math.round( zoom * 100 ) + '%';
		}

		function setZoom( next ) {
			// Keep the frame centre on the same image point.
			var oldScale = baseScale * zoom;
			var cx = ( fw / 2 - ox ) / oldScale;
			var cy = ( fh / 2 - oy ) / oldScale;
			zoom = Math.min( 3, Math.max( 1, next ) );
			var scale = baseScale * zoom;
			ox = fw / 2 - cx * scale;
			oy = fh / 2 - cy * scale;
			clampOffsets();
			paint();
		}

		function onKey( e ) {
			if ( 'Escape' === e.key ) {
				e.stopPropagation();
				close();
			}
		}

		function onResize() {
			if ( ! img.naturalWidth ) {
				return;
			}
			measure();
			baseScale = Math.max( fw / img.naturalWidth, fh / img.naturalHeight );
			clampOffsets();
			paint();
		}

		function close() {
			document.removeEventListener( 'keydown', onKey, true );
			window.removeEventListener( 'resize', onResize );
			window.URL.revokeObjectURL( url );
			if ( root.parentNode ) {
				root.parentNode.removeChild( root );
			}
			if ( previouslyFocused && previouslyFocused.focus ) {
				previouslyFocused.focus();
			}
		}

		function busy( on ) {
			saveBtn.disabled = on;
			cancelBtn.disabled = on;
			removeBtn.disabled = on;
		}

		function fail( err ) {
			status.textContent = ( err && err.message ) || s.error || '';
			busy( false );
		}

		var drag = null;
		stage.addEventListener( 'pointerdown', function ( e ) {
			drag = { x: e.clientX, y: e.clientY, ox: ox, oy: oy };
			stage.classList.add( 'is-sleep' );
			stage.setPointerCapture( e.pointerId );
		} );
		stage.addEventListener( 'pointermove', function ( e ) {
			if ( ! drag ) {
				return;
			}
			ox = drag.ox + ( e.clientX - drag.x );
			oy = drag.oy + ( e.clientY - drag.y );
			clampOffsets();
			paint();
		} );
		function endDrag() {
			drag = null;
			stage.classList.remove( 'is-sleep' );
		}
		stage.addEventListener( 'pointerup', endDrag );
		stage.addEventListener( 'pointercancel', endDrag );

		range.addEventListener( 'input', function () {
			setZoom( parseInt( range.value, 10 ) / 100 );
		} );

		cancelBtn.addEventListener( 'click', close );
		backdrop.addEventListener( 'click', close );

		removeBtn.addEventListener( 'click', function () {
			busy( true );
			status.textContent = '';
			Promise.resolve( opts.onRemove() ).then( close, fail );
		} );

		saveBtn.addEventListener( 'click', function () {
			var scale = baseScale * zoom;
			var canvas = document.createElement( 'canvas' );
			canvas.width = frameDef.out[ 0 ];
			canvas.height = frameDef.out[ 1 ];
			var ctx = canvas.getContext( '2d' );
			ctx.fillStyle = '#fff'; // JPEG has no alpha: transparent PNGs land on white.
			ctx.fillRect( 0, 0, canvas.width, canvas.height );
			ctx.drawImage( img, -ox / scale, -oy / scale, fw / scale, fh / scale, 0, 0, canvas.width, canvas.height );
			busy( true );
			status.textContent = '';
			canvas.toBlob( function ( blob ) {
				if ( ! blob ) {
					fail( null );
					return;
				}
				Promise.resolve( opts.onSave( blob ) ).then( close, fail );
			}, 'image/jpeg', 0.9 );
		} );

		img.onload = function () {
			document.body.appendChild( root );
			stage.style.backgroundImage = 'url("' + url + '")';
			document.addEventListener( 'keydown', onKey, true );
			window.addEventListener( 'resize', onResize );
			measure();
			baseScale = Math.max( fw / img.naturalWidth, fh / img.naturalHeight );
			ox = ( fw - img.naturalWidth * baseScale ) / 2;
			oy = ( fh - img.naturalHeight * baseScale ) / 2;
			paint();
			saveBtn.focus();
		};
		img.onerror = function () {
			window.URL.revokeObjectURL( url );
			if ( opts.onLoadError ) {
				opts.onLoadError();
			}
		};
		img.src = url;
	}

	window.InkImageCrop = { open: open };
}() );
