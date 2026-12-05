/**
 * Registreer: flag a gebruikersnaam or e-pos already in use while the visitor types
 * (canvas board RegistreerFout), before they click Registreer.
 *
 * Asks `ink/v1/registreer/beskikbaar` (ink-core AvailabilityController) after a pause
 * in typing and when the field is left. The answer goes in the field's own hint span
 * (`.ink-hint--fout` + `aria-invalid`), with the copy taken from the span's data-*
 * attributes (single-sourced in patterns/auth-register.php); a fixed value restores
 * the default hint. "Invalid" is only shown once the field has been left, so a
 * half-typed e-mail is not nagged. While a field is known taken, Registreer is
 * disabled. Any failure (network, stale nonce, rate limit) shows nothing: the
 * server-side per-field errors on submit stay the fallback.
 *
 * Config (REST URL, nonce) is provided via `window.inkRegistreerBeskikbaar`.
 */
( function () {
	'use strict';

	var cfg = window.inkRegistreerBeskikbaar;
	if ( ! cfg || ! cfg.restUrl || ! window.fetch ) {
		return;
	}

	var DELAY = 500;

	function init() {
		var form = document.querySelector( 'form[name="registerform"]' );
		if ( ! form ) {
			return;
		}

		var submit = form.querySelector( '[type="submit"]' );
		var fields = [
			setup( form.querySelector( '#user_login' ), 'gebruiker' ),
			setup( form.querySelector( '#user_email' ), 'epos' )
		].filter( Boolean );

		function syncSubmit() {
			if ( ! submit ) {
				return;
			}
			submit.disabled = fields.some( function ( f ) {
				return 'taken' === f.status;
			} );
		}

		function setup( input, veld ) {
			var hint = input && document.getElementById( input.getAttribute( 'aria-describedby' ) || '' );
			if ( ! hint || ! hint.hasAttribute( 'data-wenk' ) ) {
				return null;
			}

			var state = { status: '', value: '', touched: false, timer: 0, seq: 0 };

			function show( status ) {
				var message = '';
				if ( 'taken' === status ) {
					message = hint.getAttribute( 'data-fout-gebruik' );
				} else if ( 'invalid' === status && state.touched ) {
					message = hint.getAttribute( 'data-fout-ongeldig' );
				}

				state.status = status;
				hint.textContent = message || hint.getAttribute( 'data-wenk' );
				hint.classList.toggle( 'ink-hint--fout', !! message );
				if ( message ) {
					input.setAttribute( 'aria-invalid', 'true' );
				} else {
					input.removeAttribute( 'aria-invalid' );
				}
				syncSubmit();
			}

			function check() {
				window.clearTimeout( state.timer );

				var value = input.value.trim();
				var seq = ++state.seq;

				if ( '' === value ) {
					state.value = '';
					show( '' );
					return;
				}

				if ( value === state.value && state.status ) {
					show( state.status ); // Already known; just re-show (e.g. "invalid" once left).
					return;
				}

				window.fetch( cfg.restUrl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': cfg.nonce
					},
					body: JSON.stringify( { veld: veld, waarde: value } )
				} ).then( function ( res ) {
					return res.ok ? res.json() : Promise.reject( res );
				} ).then( function ( data ) {
					if ( seq === state.seq && data && data.status ) {
						state.value = value;
						show( data.status );
					}
				} ).catch( function () {
					/* Say nothing; the submit-time check is the fallback. */
				} );
			}

			input.addEventListener( 'input', function () {
				window.clearTimeout( state.timer );
				state.timer = window.setTimeout( check, DELAY );
			} );

			input.addEventListener( 'blur', function () {
				state.touched = true;
				check();
			} );

			return state;
		}
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
}() );
