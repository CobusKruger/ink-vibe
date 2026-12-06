/**
 * Skryf live counter + per-type placeholder (Story 6.2) — progressive enhancement.
 *
 * A thin client mirror of the ink-core counting rules (Ink\Submission\Counters):
 *   words = UTF-8 non-whitespace tokens; lines = non-blank lines.
 * The authoritative rules live in PHP and are unit-tested there; this only gives
 * live feedback as the skrywer types. With JS off, the form still works — the body
 * keeps its server-rendered placeholder and submits normally.
 *
 * Also toggles the Plaas button's `disabled` state (mirrors the design's
 * `disabled={!title.trim() || !content.trim()}`) — a real, previously
 * unfixed gap: the button rendered fully enabled regardless of empty fields
 * (Epic-19 third-pass re-audit finding, the same "button never disabled" bug
 * class first flagged on lees-gedig's publish control). With JS off the button
 * stays enabled and the server-side `required` attributes are still the actual
 * enforcement — this is a visual/UX affordance only, never the validation itself.
 */
( function () {
	'use strict';

	var form = document.querySelector( '.ink-skryf-form' );
	if ( ! form ) {
		return;
	}

	var title = form.querySelector( '#ink-skryf-title' );
	var body = form.querySelector( '#ink-skryf-body' );
	var counter = form.querySelector( '.ink-skryf-counter' );
	var typeInputs = form.querySelectorAll( 'input[type="radio"][data-counter-mode]' );
	var publishBtn = form.querySelector( '.ink-skryf-submit' );
	if ( ! body || ! counter || ! typeInputs.length ) {
		return;
	}

	var wordsLabel = counter.getAttribute( 'data-words-label' ) || 'woorde';
	var linesLabel = counter.getAttribute( 'data-lines-label' ) || 'reëls';

	function countWords( text ) {
		var matches = text.match( /\S+/gu );
		return matches ? matches.length : 0;
	}

	function countLines( text ) {
		var lines = text.split( /\r\n|\r|\n/ );
		var count = 0;
		for ( var i = 0; i < lines.length; i++ ) {
			if ( lines[ i ].trim() !== '' ) {
				count++;
			}
		}
		return count;
	}

	function selectedInput() {
		for ( var i = 0; i < typeInputs.length; i++ ) {
			if ( typeInputs[ i ].checked ) {
				return typeInputs[ i ];
			}
		}
		return typeInputs[ 0 ];
	}

	function render() {
		var input = selectedInput();
		var mode = input.getAttribute( 'data-counter-mode' );
		var words = countWords( body.value );
		var text = words + ' ' + wordsLabel;
		if ( mode === 'lines_words' ) {
			text = countLines( body.value ) + ' ' + linesLabel + ' · ' + text;
		}
		counter.textContent = text;
	}

	// The dedication is a gedig-only field: shown for a gedig, hidden (and not worth filling)
	// for the other types. The server ignores it for them either way.
	var dedication = form.querySelector( '.ink-skryf-field--toewyding' );

	function syncDedication() {
		if ( dedication ) {
			dedication.hidden = selectedInput().value !== 'gedig';
		}
	}

	// The body label, the title placeholder and the challenge hint name the selected type
	// ("Skryf jou storie", "Gee jou storie ’n titel...", "... hierdie storie wil inskryf.").
	// The words come from the data-* strings the server rendered on each type radio, never from here.
	var bodyLabel = form.querySelector( '.ink-skryf-field--body > label' );
	var challengeHint = form.querySelector( '.ink-skryf-challenges__hint[data-typed]' );

	function syncTypeWords( input ) {
		var text = input.getAttribute( 'data-body-label' );
		if ( bodyLabel && text ) {
			bodyLabel.textContent = text;
		}
		text = input.getAttribute( 'data-title-placeholder' );
		if ( title && text ) {
			title.setAttribute( 'placeholder', text );
		}
		text = input.getAttribute( 'data-challenge-hint' );
		if ( challengeHint && text ) {
			challengeHint.textContent = text;
		}
	}

	function onTypeChange() {
		var input = selectedInput();
		syncDedication();
		var placeholder = input.getAttribute( 'data-placeholder' );
		if ( placeholder !== null ) {
			body.setAttribute( 'placeholder', placeholder );
		}
		syncTypeWords( input );
		render();
	}

	function updatePublishState() {
		if ( ! publishBtn || ! title ) {
			return;
		}
		var ready = title.value.trim() !== '' && body.value.trim() !== '';
		publishBtn.disabled = ! ready;
	}

	// Competition entries (board SkryfInKompetisie): only the categories that take the chosen type
	// show; one category at most is ticked; a competition entry is never also a challenge entry
	// (board SkryfAktiefKompetisie), so the challenges are switched off while one is ticked.
	var kompInputs = form.querySelectorAll( '.ink-komp-opsie input[type="checkbox"]' );
	var challengeInputs = form.querySelectorAll( '.ink-skryf-challenges input[type="checkbox"]' );
	var challengeNote = form.querySelector( '.ink-skryf-challenges__komp' );

	for ( var c = 0; c < challengeInputs.length; c++ ) {
		challengeInputs[ c ].setAttribute( 'data-ink-af', challengeInputs[ c ].disabled ? '1' : '0' );
	}

	function syncCompetitions() {
		var type = selectedInput().value;
		var chosen = false;
		for ( var k = 0; k < kompInputs.length; k++ ) {
			var wants = kompInputs[ k ].getAttribute( 'data-tipe' ) || '';
			var fits = wants === '' || wants === type;
			var label = kompInputs[ k ].closest( '.ink-komp-opsie' );
			if ( label ) {
				label.hidden = ! fits;
			}
			if ( ! fits ) {
				kompInputs[ k ].checked = false;
			}
			chosen = chosen || kompInputs[ k ].checked;
		}
		for ( var h = 0; h < challengeInputs.length; h++ ) {
			if ( chosen ) {
				challengeInputs[ h ].checked = false;
			}
			challengeInputs[ h ].disabled = chosen || challengeInputs[ h ].getAttribute( 'data-ink-af' ) === '1';
		}
		if ( challengeNote ) {
			challengeNote.hidden = ! chosen;
		}
		// The hint under the picker and the note above the buttons follow the choice (boards
		// SkryfIn / SkryfInKompetisie); the mandjie note replaces the membership note.
		var hintPick = form.querySelector( '[data-komp-hint="kies"]' );
		var hintChosen = form.querySelector( '[data-komp-hint="gekies"]' );
		var mandjieNote = form.querySelector( '[data-komp-nota]' );
		var memberNote = form.querySelector( '.ink-skryf-lidmaatskap-nota' );
		if ( hintPick ) {
			hintPick.hidden = chosen;
		}
		if ( hintChosen ) {
			hintChosen.hidden = ! chosen;
		}
		if ( mandjieNote ) {
			mandjieNote.hidden = ! chosen;
		}
		if ( memberNote ) {
			memberNote.hidden = chosen;
		}
	}

	// A konsep's "Sit in mandjie (R40)" (board SkryfWysigKonsep): only live once a competition is
	// ticked, and it names that competition's fee.
	var basketBtn = form.querySelector( '.ink-skryf-mandjie' );

	function syncBasketButton() {
		if ( ! basketBtn ) {
			return;
		}
		var fee = '';
		var ticked = false;
		for ( var b = 0; b < kompInputs.length; b++ ) {
			if ( kompInputs[ b ].checked ) {
				ticked = true;
				fee = kompInputs[ b ].getAttribute( 'data-fooi' ) || '';
			}
		}
		var label = basketBtn.getAttribute( 'data-label' ) || basketBtn.textContent;
		basketBtn.textContent = fee !== '' ? label + ' (' + fee + ')' : label;
		basketBtn.disabled = ! ticked;
	}

	function onCompetitionChange( event ) {
		if ( event.target.checked ) {
			for ( var k = 0; k < kompInputs.length; k++ ) {
				if ( kompInputs[ k ] !== event.target ) {
					kompInputs[ k ].checked = false;
				}
			}
		}
		syncCompetitions();
		syncBasketButton();
	}

	for ( var k2 = 0; k2 < kompInputs.length; k2++ ) {
		kompInputs[ k2 ].addEventListener( 'change', onCompetitionChange );
	}

	for ( var i = 0; i < typeInputs.length; i++ ) {
		typeInputs[ i ].addEventListener( 'change', onTypeChange );
		typeInputs[ i ].addEventListener( 'change', syncCompetitions );
	}
	syncCompetitions();
	syncBasketButton();
	for ( var t2 = 0; t2 < typeInputs.length; t2++ ) {
		typeInputs[ t2 ].addEventListener( 'change', syncBasketButton );
	}
	body.addEventListener( 'input', render );
	body.addEventListener( 'input', updatePublishState );
	if ( title ) {
		title.addEventListener( 'input', updatePublishState );
	}

	syncDedication();
	render();
	updatePublishState();
}() );
