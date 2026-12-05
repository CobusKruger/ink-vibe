/**
 * /kompetisies/gala/<jaar>/: the photo lightbox and "Deel foto" (board KompetisieGalaLightbox).
 *
 * Each tile is a real link to the large image, so without JS a photo still opens. With JS the
 * tile opens a modal dialog: counter "7 / 24", previous / next, close, and "Deel foto". On a
 * phone (coarse pointer with a share sheet) the photo itself goes to the device's share sheet
 * with a link back to it; elsewhere a menu offers "Kopieer skakel" and "Laai foto af". The link
 * is the photo's deep link (`?bladsy=N#foto-M`); opening the page with that anchor opens the photo.
 *
 * Keys: Esc closes (or closes the menu first), arrows step, Tab stays inside the dialog, and
 * focus returns to the tile on close. The words come from the grid's `data-ink-lb` (PHP).
 */
( function () {
	'use strict';

	var grid = document.querySelector( '[data-ink-gala-fotos]' );

	if ( ! grid ) {
		return;
	}

	var words = {};

	try {
		words = JSON.parse( grid.getAttribute( 'data-ink-lb' ) || '{}' );
	} catch ( e ) {
		words = {};
	}

	var total = parseInt( grid.getAttribute( 'data-ink-totaal' ), 10 ) || 0;
	var icons = {
		deel: '<path d="M12 2v13"/><path d="m16 6-4-4-4 4"/><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"/>',
		skakel: '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
		reg: '<path d="M20 6 9 17l-5-5"/>',
		aflaai: '<path d="M12 15V3"/><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/>'
	};
	var box;
	var image;
	var counter;
	var share;
	var menu;
	var copyItem;
	var current = null;
	var opener = null;
	var waiting = false;

	function svg( paths ) {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + paths + '</svg>';
	}

	function word( key ) {
		return words[ key ] || '';
	}

	function tiles() {
		return Array.prototype.slice.call( grid.querySelectorAll( '[data-ink-foto]' ) );
	}

	function hasMore() {
		var next = document.querySelector( '.ink-komp-gala-fotos__volgende' );

		return !! next;
	}

	function button( className, label, html ) {
		var el = document.createElement( 'button' );

		el.type = 'button';
		el.className = className;
		el.setAttribute( 'aria-label', label );
		el.innerHTML = html;

		return el;
	}

	function build() {
		box = document.createElement( 'div' );
		box.className = 'ink-lb';
		box.hidden = true;
		box.setAttribute( 'role', 'dialog' );
		box.setAttribute( 'aria-modal', 'true' );

		var backdrop = document.createElement( 'div' );
		backdrop.className = 'ink-lb__toe';
		backdrop.addEventListener( 'click', close );

		image = document.createElement( 'img' );
		image.className = 'ink-lb__beeld';
		image.alt = '';

		counter = document.createElement( 'span' );
		counter.className = 'ink-lb__teller';
		counter.setAttribute( 'aria-live', 'polite' );

		var prev = button( 'ink-lb__knoppie ink-lb__knoppie--vorige', word( 'vorige' ), '&#x2039;' );
		var next = button( 'ink-lb__knoppie ink-lb__knoppie--volgende', word( 'volgende' ), '&#x203A;' );
		var shut = button( 'ink-lb__knoppie ink-lb__knoppie--x', word( 'toe' ), '&#x2715;' );

		prev.addEventListener( 'click', function () {
			step( -1 );
		} );
		next.addEventListener( 'click', function () {
			step( 1 );
		} );
		shut.addEventListener( 'click', close );

		share = document.createElement( 'button' );
		share.type = 'button';
		share.className = 'ink-lb__deel';
		share.setAttribute( 'aria-haspopup', 'menu' );
		share.setAttribute( 'aria-expanded', 'false' );
		share.innerHTML = svg( icons.deel ) + '<span></span>';
		share.lastChild.textContent = word( 'deel' );
		share.addEventListener( 'click', onShare );

		menu = document.createElement( 'div' );
		menu.className = 'ink-deel-kieslys';
		menu.setAttribute( 'role', 'menu' );
		menu.hidden = true;

		copyItem = document.createElement( 'button' );
		copyItem.type = 'button';
		copyItem.setAttribute( 'role', 'menuitem' );
		copyItem.addEventListener( 'click', copyLink );

		var download = document.createElement( 'a' );
		download.setAttribute( 'role', 'menuitem' );
		download.setAttribute( 'download', '' );
		download.innerHTML = svg( icons.aflaai ) + '<span></span>';
		download.lastChild.textContent = word( 'aflaai' );
		download.addEventListener( 'click', function () {
			hideMenu( false );
		} );

		menu.appendChild( copyItem );
		menu.appendChild( download );

		box.appendChild( backdrop );
		box.appendChild( image );
		box.appendChild( counter );
		box.appendChild( prev );
		box.appendChild( next );
		box.appendChild( share );
		box.appendChild( shut );
		box.appendChild( menu );
		box.addEventListener( 'keydown', onKey );
		document.body.appendChild( box );
	}

	function setCopyLabel( done ) {
		copyItem.innerHTML = svg( done ? icons.reg : icons.skakel ) + '<span></span>';
		copyItem.lastChild.textContent = word( done ? 'gekopieer' : 'kopieer' );
	}

	function show( tile ) {
		var position = parseInt( tile.getAttribute( 'data-ink-foto' ), 10 );
		var img = tile.querySelector( 'img' );
		var count = Math.max( total, tiles().length );

		current = tile;
		image.src = tile.getAttribute( 'data-ink-groot' ) || tile.href;
		image.alt = img ? img.alt : '';
		counter.textContent = position + ' / ' + count;
		box.setAttribute( 'aria-label', word( 'dialoog' ).replace( '%1$d', position ).replace( '%2$d', count ) );
		menu.querySelector( 'a' ).href = tile.getAttribute( 'data-ink-volledig' ) || image.src;
		hideMenu( false );

		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', '#' + tile.id );
		}
	}

	function open( tile ) {
		if ( ! box ) {
			build();
		}

		opener = tile;
		box.hidden = false;
		document.documentElement.classList.add( 'ink-lb-oop' );
		show( tile );
		share.focus();
	}

	function close() {
		if ( ! box || box.hidden ) {
			return;
		}

		box.hidden = true;
		waiting = false;
		document.documentElement.classList.remove( 'ink-lb-oop' );

		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', window.location.pathname + window.location.search );
		}

		if ( current ) {
			current.focus();
		} else if ( opener ) {
			opener.focus();
		}
	}

	function step( by ) {
		var list = tiles();
		var index = list.indexOf( current );

		if ( index < 0 ) {
			return;
		}

		if ( by > 0 && index === list.length - 1 ) {
			// Past the last loaded photo: ask kompetisies.js for the next batch, then step on.
			if ( hasMore() ) {
				waiting = true;
				grid.dispatchEvent( new window.CustomEvent( 'ink-gala-meer' ) );
			} else {
				show( list[ 0 ] );
			}
			return;
		}

		show( list[ ( index + by + list.length ) % list.length ] );
	}

	function hideMenu( focusShare ) {
		menu.hidden = true;
		share.setAttribute( 'aria-expanded', 'false' );
		setCopyLabel( false );

		if ( focusShare ) {
			share.focus();
		}
	}

	function link() {
		var path = current.getAttribute( 'data-ink-skakel' );

		return path ? new URL( path, window.location.href ).href : window.location.href;
	}

	function onShare() {
		var coarse = window.matchMedia && window.matchMedia( '(pointer: coarse)' ).matches;

		if ( coarse && navigator.share ) {
			sharePhoto();
			return;
		}

		if ( menu.hidden ) {
			menu.hidden = false;
			share.setAttribute( 'aria-expanded', 'true' );
			copyItem.focus();
		} else {
			hideMenu( true );
		}
	}

	// The phone's share sheet: the photo itself where the device can share files, with the link.
	function sharePhoto() {
		var url = link();
		var data = { title: document.title, url: url };
		var src = image.src;

		if ( ! window.fetch || ! window.File || ! navigator.canShare ) {
			navigator.share( data ).catch( function () {} );
			return;
		}

		window.fetch( src, { credentials: 'same-origin' } )
			.then( function ( response ) {
				return response.ok ? response.blob() : Promise.reject( response.status );
			} )
			.then( function ( blob ) {
				var name = src.split( '/' ).pop().split( '?' )[ 0 ] || 'foto.jpg';
				var file = new window.File( [ blob ], name, { type: blob.type } );
				var withFile = { title: data.title, text: url, files: [ file ] };

				return navigator.share( navigator.canShare( withFile ) ? withFile : data );
			} )
			.catch( function () {
				navigator.share( data ).catch( function () {} );
			} );
	}

	function copyLink() {
		var url = link();
		var done = function () {
			setCopyLabel( true );
		};

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( url ).then( done ).catch( function () {} );
		}
	}

	function focusables() {
		return Array.prototype.slice.call( box.querySelectorAll( 'button, a[href]' ) ).filter( function ( el ) {
			return ! el.closest( '[hidden]' );
		} );
	}

	function onKey( event ) {
		if ( 'Escape' === event.key ) {
			event.preventDefault();

			if ( ! menu.hidden ) {
				hideMenu( true );
			} else {
				close();
			}
			return;
		}

		if ( 'ArrowLeft' === event.key || 'ArrowRight' === event.key ) {
			if ( ! menu.hidden ) {
				return;
			}
			event.preventDefault();
			step( 'ArrowRight' === event.key ? 1 : -1 );
			return;
		}

		if ( 'Tab' === event.key ) {
			var list = focusables();
			var first = list[ 0 ];
			var last = list[ list.length - 1 ];

			if ( event.shiftKey && document.activeElement === first ) {
				event.preventDefault();
				last.focus();
			} else if ( ! event.shiftKey && document.activeElement === last ) {
				event.preventDefault();
				first.focus();
			}
		}
	}

	grid.addEventListener( 'click', function ( event ) {
		var tile = event.target.closest ? event.target.closest( '[data-ink-foto]' ) : null;

		if ( ! tile || event.metaKey || event.ctrlKey || event.shiftKey ) {
			return;
		}

		event.preventDefault();
		open( tile );
	} );

	// kompetisies.js loaded the next batch: step on if the reader was waiting at the end.
	grid.addEventListener( 'ink-gala-gelaai', function () {
		if ( waiting && box && ! box.hidden ) {
			waiting = false;
			step( 1 );
		}
	} );

	// A deep link (`#foto-7`) opens that photo.
	var hash = window.location.hash.slice( 1 );

	if ( /^foto-\d+$/.test( hash ) ) {
		var target = document.getElementById( hash );

		if ( target && target.hasAttribute( 'data-ink-foto' ) ) {
			open( target );
		}
	}
}() );
