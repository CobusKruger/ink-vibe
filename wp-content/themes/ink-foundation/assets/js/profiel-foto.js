/**
 * My Profiel profile photo and cover image, through the shared ImageCrop dialog.
 *
 * Entry points (all open the same dialog, `image-crop.js`):
 *  - the pencil on the identity-strip avatar (`data-ink-profiel-foto-trigger`),
 *  - the "Verander" buttons of the `ink-foto-veld` rows in the edit-profile
 *    modal (`data-ink-foto-veld="foto"` round, `="omslag"` 3:1).
 *
 * The cropped image is POSTed (multipart, field `foto`) to `ink/v1/profiel/foto`
 * or `ink/v1/profiel/omslag`; "Verwyder foto" sends DELETE to the same route.
 * Config: `window.inkProfielFoto` (urls, nonce, copy).
 */
( function () {
	'use strict';

	var cfg = window.inkProfielFoto;
	if ( ! cfg || ! window.InkImageCrop ) {
		return;
	}

	var status = document.querySelector( '[data-ink-profiel-foto-status]' );

	function say( text ) {
		if ( status ) {
			status.textContent = text || '';
		}
	}

	function request( url, method, body ) {
		var init = { method: method, credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } };
		if ( body ) {
			init.body = body;
		}
		return window.fetch( url, init ).then( function ( res ) {
			return res.ok ? res.json() : res.json().then( function ( err ) {
				return Promise.reject( err );
			}, function () {
				return Promise.reject( {} );
			} );
		} ).catch( function ( err ) {
			return Promise.reject( { message: ( err && err.message ) || cfg.errorText } );
		} );
	}

	/**
	 * Slots: the photo shows in every avatar <img> in the identity strip and the
	 * edit modal row; the cover only in its edit-modal row preview.
	 */
	var slots = {
		foto: {
			kind: 'rond',
			url: cfg.fotoUrl,
			title: cfg.fotoTitle,
			hint: cfg.fotoHint,
			show: function ( url ) {
				Array.prototype.forEach.call( document.querySelectorAll( '.ink-profiel-identiteit__avatar img, [data-ink-foto-veld="foto"] img' ), function ( img ) {
					img.src = url;
					img.removeAttribute( 'srcset' );
				} );
			}
		},
		omslag: {
			kind: 'breed',
			url: cfg.omslagUrl,
			title: cfg.omslagTitle,
			hint: cfg.omslagHint,
			show: function ( url ) {
				var preview = document.querySelector( '[data-ink-foto-veld="omslag"] [data-ink-foto-voorskou]' );
				if ( preview ) {
					preview.style.backgroundImage = url ? 'url("' + url + '")' : '';
				}
			}
		}
	};

	function pick( slotName, file ) {
		var slot = slots[ slotName ];
		var preview = document.querySelector( '[data-ink-foto-veld="' + slotName + '"] [data-ink-foto-voorskou]' );
		var hasImage = 'omslag' === slotName ? !! ( preview && preview.style.backgroundImage ) : true;

		window.InkImageCrop.open( {
			kind: slot.kind,
			file: file,
			title: slot.title,
			hint: slot.hint,
			strings: { zoom: cfg.zoomText, remove: cfg.removeText, cancel: cfg.cancelText, save: cfg.saveText, error: cfg.errorText },
			canRemove: hasImage,
			onLoadError: function () {
				say( cfg.errorText );
			},
			onSave: function ( blob ) {
				var body = new window.FormData();
				body.append( 'foto', blob, slotName + '.jpg' );
				say( cfg.savingText );
				return request( slot.url, 'POST', body ).then( function ( data ) {
					slot.show( data.url );
					say( '' );
				} );
			},
			onRemove: function () {
				return request( slot.url, 'DELETE' ).then( function ( data ) {
					slot.show( data.url || '' );
					say( '' );
				} );
			}
		} );
	}

	function wire( trigger, input, slotName ) {
		trigger.addEventListener( 'click', function () {
			input.click();
		} );
		input.addEventListener( 'change', function () {
			var file = input.files && input.files[ 0 ];
			input.value = '';
			if ( file ) {
				pick( slotName, file );
			}
		} );
	}

	var pencil = document.querySelector( '[data-ink-profiel-foto-trigger]' );
	var pencilInput = document.querySelector( '[data-ink-profiel-foto-input]' );
	if ( pencil && pencilInput ) {
		wire( pencil, pencilInput, 'foto' );
	}

	Array.prototype.forEach.call( document.querySelectorAll( '[data-ink-foto-veld]' ), function ( row ) {
		var trigger = row.querySelector( '[data-ink-foto-verander]' );
		var input = row.querySelector( '[data-ink-foto-invoer]' );
		var slotName = row.getAttribute( 'data-ink-foto-veld' );
		if ( trigger && input && slots[ slotName ] ) {
			wire( trigger, input, slotName );
		}
	} );
}() );
