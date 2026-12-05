/**
 * INK Foundation — "Skakel oor na …" follows the picked term (board
 * ProfielLidmaatskapKanselleerBevestig, "Kies eerder ’n korter duur").
 *
 * The server renders the button for the term that starts picked; this only keeps the
 * label in step when the member picks another one. Without it the form still posts the
 * picked term; only the label lags.
 */
( function () {
	'use strict';

	document.addEventListener( 'change', function ( event ) {
		var radio = event.target;
		if ( ! radio || ! radio.matches || ! radio.matches( 'form[data-ink-skakel] input[data-ink-skakel-term]' ) ) {
			return;
		}

		var button = radio.form.querySelector( '[data-ink-skakel-knoppie]' );
		var template = button ? button.getAttribute( 'data-ink-skakel-sjabloon' ) : '';
		if ( ! button || ! template ) {
			return;
		}

		button.textContent = template.replace( '%s', radio.getAttribute( 'data-ink-skakel-term' ) || '' );
	} );
}() );
