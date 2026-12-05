/**
 * The password rule, checked as the visitor types (owner ruling D28, 2026-12-05), on
 * Registreer and the Herstel wagwoord new-password step only (never on Meld aan).
 *
 * Runs entirely in the browser: the password is never sent anywhere but the form's own
 * submit. The rule (minimum length, letter and digit patterns) comes from ink-core's
 * PasswordPolicy via `window.inkWagwoordReel` (one source for PHP and JS); the copy comes
 * from the field's hint span (`data-wenk`, `data-fout-swak`), as in registreer-beskikbaar.js.
 *
 * Works on every `input[data-ink-wagwoord-reel]`. Nothing is judged until the visitor has
 * typed; "too weak" shows only once the field has been left, then updates as they type and
 * clears when fixed (`.ink-hint--fout` + `aria-invalid`). An empty field shows the hint:
 * the empty-password error stays the submit-time (server) check.
 */
( function () {
	'use strict';

	var cfg = window.inkWagwoordReel;
	if ( ! cfg || ! cfg.minLength ) {
		return;
	}

	var letter;
	var digit;
	try {
		letter = new RegExp( cfg.letterPattern, 'u' );
		digit = new RegExp( cfg.digitPattern, 'u' );
	} catch ( e ) {
		return; // No Unicode regex support: leave it to the server.
	}

	function weak( value ) {
		return Array.from( value ).length < cfg.minLength || ! letter.test( value ) || ! digit.test( value );
	}

	function setup( input ) {
		var hint = document.getElementById( input.getAttribute( 'aria-describedby' ) || '' );
		if ( ! hint || ! hint.hasAttribute( 'data-wenk' ) ) {
			return;
		}

		var typed = false;
		var touched = false;

		function show() {
			var value = input.value;
			var message = touched && '' !== value && weak( value ) ? hint.getAttribute( 'data-fout-swak' ) : '';

			hint.textContent = message || hint.getAttribute( 'data-wenk' );
			hint.classList.toggle( 'ink-hint--fout', !! message );
			if ( message ) {
				input.setAttribute( 'aria-invalid', 'true' );
			} else {
				input.removeAttribute( 'aria-invalid' );
			}
		}

		input.addEventListener( 'input', function () {
			typed = true;
			show();
		} );

		input.addEventListener( 'blur', function () {
			if ( typed ) {
				touched = true;
				show();
			}
		} );
	}

	function init() {
		Array.prototype.forEach.call( document.querySelectorAll( 'input[data-ink-wagwoord-reel]' ), setup );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
