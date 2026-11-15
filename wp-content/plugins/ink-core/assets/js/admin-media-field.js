/**
 * Media-library buttons for the `media` and `gallery` inputs in the FieldSets box.
 *
 * Progressive enhancement: the real input stays in the form and is what saves, so
 * without this script an editor can still type an attachment id or a comma-separated
 * list. `media` holds one attachment id; `gallery` holds ids in the modal's order.
 * Captions are edited in the modal, on the attachment.
 *
 * Gala photos: the `gallery` input is the gala's photo list. A `media` input with
 * `data-ink-orient` (landscape|portrait) is a feature slot; its "Kies" button opens a grid
 * of the gala's own photos, each labelled landscape or portrait, filtered to the slot's
 * orientation. `window.inkMediaField.photos` carries the server's known photos (stored list
 * and the images uploaded to the post); photos picked in this session are cached here.
 */
( function () {
	'use strict';

	var config = window.inkMediaField || { photos: [], text: {} };
	var text = config.text || {};
	var cache = {};

	( config.photos || [] ).forEach( function ( photo ) {
		cache[ photo.id ] = photo;
	} );

	function ids( input ) {
		return input.value
			.split( ',' )
			.map( function ( id ) {
				return parseInt( id, 10 );
			} )
			.filter( function ( id ) {
				return id > 0;
			} );
	}

	function orientation( photo ) {
		if ( ! photo || ! photo.width || ! photo.height ) {
			return '';
		}

		return photo.width > photo.height ? 'landscape' : 'portrait';
	}

	function orientationLabel( photo ) {
		var kind = orientation( photo );

		return kind ? text[ kind ] : '';
	}

	function fromAttachment( attachment ) {
		var sizes = attachment.get( 'sizes' );
		var thumb = sizes && sizes.thumbnail ? sizes.thumbnail.url : attachment.get( 'url' );

		return {
			id: attachment.id,
			title: attachment.get( 'title' ) || attachment.get( 'filename' ) || String( attachment.id ),
			thumb: 'image' === attachment.get( 'type' ) ? thumb : '',
			width: attachment.get( 'width' ) || 0,
			height: attachment.get( 'height' ) || 0,
		};
	}

	/** Resolve one id to {id,title,thumb,width,height}, from cache or the media API. */
	function photo( id ) {
		if ( cache[ id ] ) {
			return Promise.resolve( cache[ id ] );
		}

		var attachment = window.wp.media.attachment( id );

		return new Promise( function ( resolve ) {
			attachment.fetch().always( function () {
				cache[ id ] = fromAttachment( attachment );
				resolve( cache[ id ] );
			} );
		} );
	}

	function badge( photoData ) {
		var label = orientationLabel( photoData );
		var element = document.createElement( 'span' );

		element.textContent = label;
		element.style.cssText =
			'display:inline-block;padding:1px 6px;border-radius:3px;font-size:11px;color:#fff;background:' +
			( 'landscape' === orientation( photoData ) ? '#2271b1' : '#996800' );

		return label ? element : document.createDocumentFragment();
	}

	function drawPreview( preview, input ) {
		var all = ids( input );
		var LIMIT = 60;

		preview.textContent = '';

		if ( 'gallery' === input.dataset.inkMedia ) {
			var count = document.createElement( 'p' );
			count.textContent = ( text.count || '%d' ).replace( '%d', String( all.length ) );
			count.style.fontWeight = '600';
			preview.appendChild( count );
		}

		all.slice( 0, LIMIT ).forEach( function ( id ) {
			photo( id ).then( function ( data ) {
				var cell = document.createElement( 'figure' );

				cell.style.cssText = 'display:inline-block;margin:0 6px 6px 0;text-align:center;vertical-align:top;';

				if ( data.thumb ) {
					var image = document.createElement( 'img' );
					image.src = data.thumb;
					image.alt = '';
					image.style.cssText = 'display:block;width:' + ( 'gallery' === input.dataset.inkMedia ? 70 : 90 ) + 'px;height:70px;object-fit:cover;';
					cell.appendChild( image );
				} else {
					var name = document.createElement( 'span' );
					name.textContent = data.title;
					cell.appendChild( name );
				}

				cell.appendChild( badge( data ) );
				preview.appendChild( cell );
			} );
		} );

		if ( all.length > LIMIT ) {
			var more = document.createElement( 'span' );
			more.textContent = '+' + ( all.length - LIMIT );
			preview.appendChild( more );
		}
	}

	function openModal( input, isGallery, preview ) {
		var frame = window.wp.media( {
			title: input.dataset.inkMediaKies,
			multiple: isGallery ? 'add' : false,
			library: { type: 'image' },
			button: { text: input.dataset.inkMediaKies },
		} );

		frame.on( 'open', function () {
			var selection = frame.state().get( 'selection' );

			ids( input ).forEach( function ( id ) {
				var attachment = window.wp.media.attachment( id );
				attachment.fetch();
				selection.add( attachment );
			} );
		} );

		frame.on( 'select', function () {
			var selection = frame.state().get( 'selection' );

			selection.each( function ( attachment ) {
				cache[ attachment.id ] = fromAttachment( attachment );
			} );

			input.value = selection
				.map( function ( attachment ) {
					return attachment.id;
				} )
				.join( ',' );
			drawPreview( preview, input );
		} );

		frame.open();
	}

	function button( label ) {
		var element = document.createElement( 'button' );
		element.type = 'button';
		element.className = 'button';
		element.textContent = label;
		element.style.marginLeft = '4px';

		return element;
	}

	/** The photos a feature slot may choose from: the gala list as it is now, else what was uploaded to the post. */
	function galaPhotoIds() {
		var gallery = document.querySelector( 'input[data-ink-media="gallery"]' );
		var listed = gallery ? ids( gallery ) : [];

		if ( listed.length > 0 ) {
			return listed;
		}

		return ( config.photos || [] ).map( function ( data ) {
			return data.id;
		} );
	}

	function openFeaturePicker( input, preview ) {
		var wanted = input.dataset.inkOrient;
		var overlay = document.createElement( 'div' );
		var box = document.createElement( 'div' );
		var head = document.createElement( 'div' );
		var grid = document.createElement( 'div' );
		var showAll = document.createElement( 'input' );
		var showAllLabel = document.createElement( 'label' );
		var close = button( text.close );
		var library = button( text.library );
		var heading = document.createElement( 'strong' );
		var photos = [];

		overlay.style.cssText = 'position:fixed;inset:0;z-index:160000;background:rgba(0,0,0,.7);display:flex;align-items:center;justify-content:center;';
		box.style.cssText = 'background:#fff;width:min(960px,94vw);max-height:90vh;display:flex;flex-direction:column;border-radius:4px;';
		head.style.cssText = 'padding:12px 16px;border-bottom:1px solid #dcdcde;display:flex;gap:12px;align-items:center;flex-wrap:wrap;';
		grid.style.cssText = 'padding:16px;overflow:auto;display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:12px;';
		heading.textContent = ( 'landscape' === wanted ? text.pickLandscape : text.pickPortrait ) || '';
		showAll.type = 'checkbox';
		showAllLabel.append( showAll, ' ' + text.showAll );
		showAllLabel.style.marginLeft = 'auto';
		close.style.marginLeft = '0';
		library.style.marginLeft = '0';
		head.append( heading, showAllLabel, library, close );
		box.append( head, grid );
		overlay.appendChild( box );

		function done() {
			overlay.remove();
		}

		function draw() {
			grid.textContent = '';

			var shown = 0;

			photos.forEach( function ( data ) {
				var kind = orientation( data );

				if ( ! showAll.checked && kind && kind !== wanted ) {
					return;
				}

				shown++;

				var cell = document.createElement( 'button' );
				cell.type = 'button';
				cell.style.cssText =
					'border:2px solid ' + ( Number( input.value ) === data.id ? '#2271b1' : '#dcdcde' ) + ';background:#fff;padding:4px;cursor:pointer;text-align:center;';

				if ( data.thumb ) {
					var image = document.createElement( 'img' );
					image.src = data.thumb;
					image.alt = '';
					image.style.cssText = 'display:block;width:100%;aspect-ratio:1;object-fit:cover;margin-bottom:4px;';
					cell.appendChild( image );
				}

				cell.appendChild( badge( data ) );
				cell.addEventListener( 'click', function () {
					input.value = String( data.id );
					drawPreview( preview, input );
					done();
				} );
				grid.appendChild( cell );
			} );

			if ( 0 === shown ) {
				var empty = document.createElement( 'p' );
				empty.textContent = text.none;
				grid.appendChild( empty );
			}
		}

		close.addEventListener( 'click', done );
		library.addEventListener( 'click', function () {
			done();
			openModal( input, false, preview );
		} );
		showAll.addEventListener( 'change', draw );
		document.body.appendChild( overlay );

		Promise.all( galaPhotoIds().map( photo ) ).then( function ( list ) {
			photos = list.filter( function ( data ) {
				return data.thumb;
			} );
			draw();
		} );
	}

	function enhance( input ) {
		var isGallery = 'gallery' === input.dataset.inkMedia;
		var isFeature = !! input.dataset.inkOrient;
		var choose = button( input.dataset.inkMediaKies );
		var remove = button( input.dataset.inkMediaVerwyder );
		var preview = document.createElement( 'div' );

		preview.style.marginTop = '4px';

		choose.addEventListener( 'click', function () {
			if ( isFeature ) {
				openFeaturePicker( input, preview );
			} else {
				openModal( input, isGallery, preview );
			}
		} );

		remove.addEventListener( 'click', function () {
			input.value = '';
			drawPreview( preview, input );
		} );

		input.after( choose, remove );

		if ( isGallery && ( config.photos || [] ).length > 0 ) {
			var addUploaded = button( text.addUploaded );

			addUploaded.addEventListener( 'click', function () {
				var merged = ids( input );

				( config.photos || [] ).forEach( function ( data ) {
					if ( merged.indexOf( data.id ) < 0 ) {
						merged.push( data.id );
					}
				} );
				input.value = merged.join( ',' );
				drawPreview( preview, input );
			} );
			input.after( choose, addUploaded, remove );
		}

		remove.after( preview );
		drawPreview( preview, input );

		if ( isGallery ) {
			// Keep the feature previews' pickers honest: they read this input when opened.
			input.addEventListener( 'change', function () {
				drawPreview( preview, input );
			} );
		}
	}

	function start() {
		if ( ! window.wp || ! window.wp.media ) {
			return;
		}

		document.querySelectorAll( 'input[data-ink-media]' ).forEach( enhance );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
} )();
