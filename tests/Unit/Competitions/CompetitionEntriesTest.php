<?php
/**
 * Unit tests for the owner's 2026-12-05 competition rulings: the gala number (A), the
 * announcement sections (D), "Op die webwerf" (C), and entries paid through the basket (E).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Competitions;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Competitions\AankondigingPage;
use Ink\Competitions\Basket;
use Ink\Competitions\Edition;
use Ink\Competitions\EditionState;
use Ink\Competitions\Entries;
use Ink\Competitions\EntriesAdmin;
use Ink\Competitions\EntryLinking;
use Ink\Competitions\EntryPayment;
use Ink\Competitions\GalaPage;
use Ink\Competitions\UitslaePage;
use Ink\Competitions\Winner;
use Ink\Competitions\WinnerPosts;
use Ink\Content\FieldSets;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
	Functions\when( '_n' )->alias( static fn ( string $one, string $many, int $n ): string => 1 === $n ? $one : $many );
	Functions\when( 'wp_json_encode' )->alias( static fn ( $data, int $flags = 0 ) => json_encode( $data, $flags ) );
	Functions\when( 'sanitize_text_field' )->alias( static fn ( $v ): string => trim( (string) $v ) );
	Functions\when( 'sanitize_textarea_field' )->alias( static fn ( $v ): string => trim( (string) $v ) );
	Functions\when( 'home_url' )->alias( static fn ( string $path = '' ): string => 'https://ink.test' . $path );
	Functions\when( 'add_query_arg' )->alias(
		static function ( $args, $value = null, $url = null ): string {
			if ( ! is_array( $args ) ) {
				$args = array( $args => $value );
			} else {
				$url = $value;
			}

			return $url . ( str_contains( (string) $url, '?' ) ? '&' : '?' ) . http_build_query( $args );
		}
	);
	Functions\when( 'wp_date' )->alias( static fn ( string $format, int $ts ): string => gmdate( 'j M Y', $ts ) );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * An edition.
 *
 * @param int                   $id     Post id.
 * @param array<string, string> $values Field values.
 */
function e5_edition( int $id = 10, array $values = array() ): Edition {
	return new Edition( $id, 'INK Dig- en Skryfkompetisie 2027', $values + array( 'jaar' => '2027' ) );
}

/**
 * An open edition with two gedig categories and a storie one.
 *
 * @param int $id Post id.
 */
function e5_open( int $id = 10 ): Edition {
	return e5_edition(
		$id,
		array(
			'beskrywing'      => 'Kom gee vlerke.',
			'oopdatum'        => '2027-02-01',
			'sluitingsdatum'  => '2027-05-31',
			'inskrywingsfooi' => '40',
			'kat1_naam'       => 'Gedigte: Volwassenes',
			'kat1_tipe'       => 'gedig',
			'kat2_naam'       => 'Gedigte: Skoliere',
			'kat2_tipe'       => 'gedig',
			'kat3_naam'       => 'Kortverhale',
			'kat3_tipe'       => 'storie',
			'kat3_fooi'       => '60',
		)
	);
}

/**
 * Noon on a day, site-local.
 *
 * @param string $day Y-m-d.
 */
function e5_now( string $day = '2027-03-10' ): \DateTimeImmutable {
	return new \DateTimeImmutable( $day . ' 12:00:00', new \DateTimeZone( 'Africa/Johannesburg' ) );
}

// --- A: the gala number ---

test( 'Afrikaans ordinals: ste for 1, 8 and 20 up, de for the rest; none for 0', function (): void {
	$cases = array( 1 => '1ste', 2 => '2de', 7 => '7de', 8 => '8ste', 9 => '9de', 10 => '10de', 11 => '11de', 19 => '19de', 20 => '20ste', 21 => '21ste', 100 => '100ste', 101 => '101ste', 102 => '102de', 108 => '108ste' );

	foreach ( $cases as $n => $want ) {
		expect( Edition::ordinal( $n ) )->toBe( $want );
	}

	expect( Edition::ordinal( 0 ) )->toBe( '' )->and( Edition::ordinal( -3 ) )->toBe( '' );
} );

test( 'the gala page title names the gala by its number, and keeps the year without one', function (): void {
	expect( GalaPage::title( 2026, 11 ) )->toBe( 'Foto’s van die 11de Gala-aand' )
		->and( GalaPage::title( 2023, 8 ) )->toBe( 'Foto’s van die 8ste Gala-aand' )
		->and( GalaPage::title( 2026, 0 ) )->toBe( 'Ink se Prestige Gala-aand 2026' );

	expect( e5_edition( 1, array( 'gala_nommer' => '11' ) )->galaNumber() )->toBe( 11 )
		->and( e5_edition( 1 )->galaNumber() )->toBe( 0 );

	$html = GalaPage::toHtml( 2026, array(), '', '/kompetisies/', '', '', 0, 11 );
	expect( $html )->toContain( 'Foto’s van die 11de Gala-aand' );
} );

test( 'a closed announcement names the gala by its number when it has one', function (): void {
	expect( AankondigingPage::closedLede( '31 Mei 2025', '15 Nov 2025', 10 ) )
		->toStartWith( 'Inskrywings het gesluit op 31 Mei 2025 en die wenners is by die 10de gala op 15 Nov 2025 aangekondig.' )
		->and( AankondigingPage::closedLede( '31 Mei 2025', '15 Nov 2025' ) )
		->toStartWith( 'Inskrywings het gesluit op 31 Mei 2025 en die wenners is by die gala op 15 Nov 2025 aangekondig.' );
} );

// --- D: the announcement sections ---

test( 'announcement sections keep heading and body, default the form and join only after a card', function (): void {
	$stored = json_encode(
		array(
			array( 'opskrif' => 'Hoe', 'vorm' => 'genommer', 'inhoud' => "Een\nTwee", 'binne' => 'ja' ),
			array( 'opskrif' => 'Formaat', 'vorm' => 'kolpunte', 'inhoud' => 'Titel in vetdruk.', 'binne' => 'ja', 'nota' => 'Anoniem.' ),
			array( 'opskrif' => '', 'inhoud' => 'Geen opskrif' ),
			array( 'opskrif' => 'Pryse', 'vorm' => 'iets', 'inhoud' => 'Algehele wenners | R3 000' ),
		)
	);
	$sections = e5_edition( 1, array( 'afdelings' => (string) $stored ) )->sections();

	expect( $sections )->toHaveCount( 3 )
		->and( $sections[0]['binne'] )->toBeFalse() // Nothing before it to join.
		->and( $sections[1]['binne'] )->toBeTrue()
		->and( $sections[1]['nota'] )->toBe( 'Anoniem.' )
		->and( $sections[2]['vorm'] )->toBe( 'paragrawe' );
} );

test( 'section bodies render as paragraphs, lists or a two-column table', function (): void {
	expect( AankondigingPage::sectionBody( 'paragrawe', "Een.\n\nTwee." ) )->toBe( '<p>Een.</p><p>Twee.</p>' )
		->and( AankondigingPage::sectionBody( 'genommer', "A\n\nB" ) )->toBe( '<ol class="ink-komp-lys"><li>A</li><li>B</li></ol>' )
		->and( AankondigingPage::sectionBody( 'kolpunte', 'A' ) )->toBe( '<ul class="ink-komp-lys"><li>A</li></ul>' )
		->and( AankondigingPage::sectionBody( 'tabel', "Algehele wenners | R3 000 en ’n trofee\nNog iets" ) )
		->toBe( '<table class="ink-komp-tabel"><tbody><tr><th scope="row">Algehele wenners</th><td>R3 000 en ’n trofee</td></tr><tr><td colspan="2">Nog iets</td></tr></tbody></table>' );
} );

test( 'a joined section sits in the card before it under a smaller heading', function (): void {
	$html = AankondigingPage::sectionsHtml(
		array(
			array( 'opskrif' => 'Hoe', 'vorm' => 'paragrawe', 'inhoud' => 'Op die webwerf.', 'nota' => '', 'binne' => false ),
			array( 'opskrif' => 'Formaat', 'vorm' => 'kolpunte', 'inhoud' => 'Titel', 'nota' => 'Anoniem.', 'binne' => true ),
			array( 'opskrif' => 'Pryse', 'vorm' => 'paragrawe', 'inhoud' => 'R3 000', 'nota' => '', 'binne' => false ),
		)
	);

	expect( substr_count( $html, '<div class="ink-card ink-card--lg">' ) )->toBe( 2 )
		->and( $html )->toContain( '<h2 class="ink-heading-h3">Hoe</h2><p>Op die webwerf.</p><h3 class="ink-heading-h4">Formaat</h3>' )
		->and( $html )->toContain( '<p class="has-muted-text-color has-sm-font-size">Anoniem.</p>' );
} );

test( 'the sections field sanitises to rows with a heading and a body', function (): void {
	$json = FieldSets::sanitizeSections(
		array(
			'__present' => '1',
			array( 'opskrif' => ' Beoordeling ', 'vorm' => 'tabel', 'inhoud' => 'Paneel', 'nota' => '', 'binne' => 'ja' ),
			array( 'opskrif' => 'Leeg', 'vorm' => 'paragrawe', 'inhoud' => '', 'nota' => '', 'binne' => 'nee' ),
			array( 'opskrif' => 'Pryse', 'vorm' => 'kwaad', 'inhoud' => 'R1', 'nota' => '', 'binne' => 'miskien' ),
		)
	);
	$rows = json_decode( $json, true );

	expect( $rows )->toHaveCount( 2 )
		->and( $rows[0] )->toBe( array( 'opskrif' => 'Beoordeling', 'vorm' => 'tabel', 'inhoud' => 'Paneel', 'nota' => '', 'binne' => 'ja' ) )
		->and( $rows[1]['vorm'] )->toBe( 'paragrawe' )
		->and( $rows[1]['binne'] )->toBe( 'nee' );
} );

test( 'an open announcement sends each category to Skryf with itself chosen', function (): void {
	$html = AankondigingPage::toHtml( e5_open(), '/kompetisies/', '', '', EditionState::Open, 'https://ink.test/skryf/?kompetisie=10' );

	expect( $html )->toContain( 'href="https://ink.test/skryf/?kompetisie=10"' )
		->and( $html )->toContain( 'href="https://ink.test/skryf/?kompetisie=10&kategorie=3&tipe=storie"' )
		->and( substr_count( $html, 'ink-komp-kategorie__aksies' ) )->toBe( 3 );

	$closed = AankondigingPage::toHtml( e5_open(), '/kompetisies/', '', '', EditionState::Closed, 'https://ink.test/skryf/?kompetisie=10' );
	expect( $closed )->not->toContain( 'ink-komp-kategorie__aksies' );
} );

// --- E: fees, choices, entering ---

test( 'fees: stored rands become cents, a category may override the edition, display is whole rands', function (): void {
	$edition = e5_open();

	expect( Edition::cents( '40' ) )->toBe( 4000 )
		->and( Edition::cents( 'R 1 000,50' ) )->toBe( 100050 )
		->and( Edition::cents( 'gratis' ) )->toBe( 0 )
		->and( $edition->feeFor( 1 ) )->toBe( 4000 )
		->and( $edition->feeFor( 3 ) )->toBe( 6000 )
		->and( Edition::rand( 28000 ) )->toBe( 'R280' )
		->and( Edition::rand( 128000 ) )->toBe( 'R1 280' );

	expect( FieldSets::sanitizeMoney( 'R40,00' ) )->toBe( '40' )
		->and( FieldSets::sanitizeMoney( '40.5' ) )->toBe( '40.50' )
		->and( FieldSets::sanitizeMoney( 'veertig' ) )->toBe( '' )
		->and( FieldSets::sanitizeCategoryType( 'storie' ) )->toBe( 'storie' )
		->and( FieldSets::sanitizeCategoryType( 'skryfwerk' ) )->toBe( '' );
} );

test( 'Skryf is offered one choice per category of an open competition, with type and fee', function (): void {
	$choices = EntryLinking::choices( array( e5_open() ), e5_now() );

	expect( array_column( $choices, 'waarde' ) )->toBe( array( '10:1', '10:2', '10:3' ) )
		->and( $choices[2]['tipe'] )->toBe( 'storie' )
		->and( $choices[2]['fooi'] )->toBe( 6000 )
		->and( $choices[0]['naam'] )->toBe( 'Gedigte: Volwassenes' );

	$plain = EntryLinking::choices( array( e5_edition( 11, array( 'beskrywing' => 'x', 'sluitingsdatum' => '2027-05-31' ) ) ), e5_now() );
	expect( array_column( $plain, 'waarde' ) )->toBe( array( '11:0' ) );

	expect( EntryLinking::choices( array( e5_open() ), e5_now( '2027-06-01' ) ) )->toBe( array() ); // Closed.
} );

test( 'a posted choice must be offered and fit the work type', function (): void {
	$choices = EntryLinking::choices( array( e5_open() ), e5_now() );

	expect( EntryLinking::parseChoice( '10:3' ) )->toBe( array( 'id' => 10, 'slot' => 3 ) )
		->and( EntryLinking::parseChoice( '10' ) )->toBe( array( 'id' => 10, 'slot' => 0 ) )
		->and( EntryLinking::parseChoice( 'x:1' ) )->toBeNull()
		->and( EntryLinking::acceptableChoice( $choices, '10:3', 'storie' )['kategorie'] )->toBe( 3 )
		->and( EntryLinking::acceptableChoice( $choices, '10:3', 'gedig' ) )->toBeNull()
		->and( EntryLinking::acceptableChoice( $choices, '99:1', 'gedig' ) )->toBeNull();

	expect( EntryLinking::enterUrl( 10, 3, 'storie' ) )->toBe( 'https://ink.test/skryf/?kompetisie=10&kategorie=3&tipe=storie' )
		->and( EntryLinking::enterUrl( 0 ) )->toBe( 'https://ink.test/skryf/' );
} );

/**
 * A linker over fixed editions that records what it writes.
 *
 * @param list<Edition> $editions Editions.
 * @param string        $type     The work's type.
 * @param int           $count    Existing entries.
 */
function e5_linker( array $editions, string $type, int $count = 0 ): EntryLinking {
	return new class( $editions, $type, $count ) extends EntryLinking {
		/** @var list<array{0:int,1:int,2:int}> */
		public array $recorded = array();
		/** @var list<int> */
		public array $assigned = array();

		/**
		 * @param list<Edition> $eds  Editions.
		 * @param string        $type Type.
		 * @param int           $cnt  Count.
		 */
		public function __construct( private array $eds, private string $type, private int $cnt ) {
		}

		protected function editions(): array {
			return $this->eds;
		}

		protected function now(): \DateTimeImmutable {
			return e5_now();
		}

		protected function typeOf( int $post_id ): string {
			return $this->type;
		}

		protected function entryCountFor( int $post_id, int $kompetisie_id ): int {
			return $this->cnt;
		}

		protected function resolveEntryTerm( int $kompetisie_id ): int {
			return 500 + $kompetisie_id;
		}

		protected function assign( int $post_id, int $term_id ): void {
			$this->assigned[] = $term_id;
		}

		protected function recordEntry( int $post_id, int $kompetisie_id, int $slot ): void {
			$this->recorded[] = array( $post_id, $kompetisie_id, $slot );
		}
	};
}

test( 'entering links the work and records its edition and category; a misfit or a full cap is refused', function (): void {
	$linker = e5_linker( array( e5_open() ), 'storie' );

	expect( $linker->enter( 77, '10:3' ) )->toBeTrue()
		->and( $linker->recorded )->toBe( array( array( 77, 10, 3 ) ) )
		->and( $linker->assigned )->toBe( array( 510 ) );

	expect( e5_linker( array( e5_open() ), 'gedig' )->enter( 77, '10:3' ) )->toBeFalse()
		->and( e5_linker( array( e5_open() ), 'storie', EntryLinking::MAX_ENTRIES_PER_TYPE )->enter( 77, '10:3' ) )->toBeFalse()
		->and( e5_linker( array( e5_open() ), 'storie' )->enter( 0, '10:3' ) )->toBeFalse();
} );

test( 'an entry row shows lines and words for a gedig, words for the rest', function (): void {
	expect( Entries::facts( 'gedig', "<p>Die wind lees<br />die Karoo</p>\n<p>soos ’n ou man</p>" ) )->toBe( '3 reëls · 9 woorde' )
		->and( Entries::facts( 'storie', '<p>' . str_repeat( 'woord ', 1842 ) . '</p>' ) )->toBe( '1 842 woorde' )
		->and( Entries::facts( 'storie', 'een' ) )->toBe( '1 woord' );
} );

/**
 * An entry row.
 *
 * @param int  $id   Post id.
 * @param int  $slot Category.
 * @param bool $paid Paid.
 * @param int  $komp Edition.
 */
function e5_row( int $id, int $slot, bool $paid = false, int $komp = 10 ): array {
	return array(
		'id'         => $id,
		'title'      => 'Werk ' . $id,
		'type'       => 3 === $slot ? 'storie' : 'gedig',
		'kompetisie' => $komp,
		'slot'       => $slot,
		'paid'       => $paid,
		'order'      => 0,
		'author'     => 7,
		'date'       => '2027-03-01 10:00:00',
		'facts'      => '1 woord',
	);
}

test( 'the basket groups entries under their category, priced, and sums them per fee', function (): void {
	$groups = Entries::grouped( e5_open(), array( e5_row( 1, 3 ), e5_row( 2, 1 ), e5_row( 3, 1 ), e5_row( 4, 9 ) ) );

	expect( array_column( $groups, 'heading' ) )->toBe( array( 'INK Dig- en Skryfkompetisie 2027', 'Gedigte: Volwassenes', 'Kortverhale' ) )
		->and( $groups[1]['rows'][0]['fee'] )->toBe( 4000 )
		->and( $groups[2]['rows'][0]['fee'] )->toBe( 6000 );

	$summary = Entries::summary( array( array( 'fee' => 4000 ), array( 'fee' => 4000 ), array( 'fee' => 6000 ) ) );
	expect( $summary )->toBe(
		array(
			'lines' => array( array( 'count' => 1, 'fee' => 6000 ), array( 'count' => 2, 'fee' => 4000 ) ),
			'total' => 14000,
			'count' => 3,
		)
	);
} );

test( 'the basket holds open editions only', function (): void {
	$closed = e5_edition( 20, array( 'beskrywing' => 'x', 'sluitingsdatum' => '2027-01-31', 'jaar' => '2026' ) );
	$basket = Basket::build( array( e5_open(), $closed ), array( e5_row( 1, 1 ), e5_row( 2, 1, false, 20 ) ), e5_now() );

	expect( $basket )->toHaveCount( 1 )
		->and( $basket[0]['edition']->postId )->toBe( 10 )
		->and( $basket[0]['summary']['total'] )->toBe( 4000 );
} );

test( 'the basket page lists entries, a remove form per entry, the total and the pay form', function (): void {
	Functions\when( 'wp_date' )->justReturn( '31 Mei 2027' );
	$basket = Basket::build( array( e5_open() ), array( e5_row( 1, 1 ), e5_row( 2, 3 ) ), e5_now() );
	$html   = Basket::toHtml( $basket, '/wp-admin/admin-post.php', 'n0nce' );

	expect( $html )->toContain( 'Jou inskrywingsmandjie' )
		->and( $html )->toContain( 'Die kompetisie sluit op 31 Mei 2027.' )
		->and( substr_count( $html, 'value="' . Basket::ACTION_REMOVE . '"' ) )->toBe( 2 )
		->and( $html )->toContain( '<input type="hidden" name="kompetisie" value="10" />' )
		->and( $html )->toContain( 'Betaal R100' )
		->and( $html )->toContain( '1 inskrywing × R60' )
		->and( $html )->toContain( 'name="_wpnonce" value="n0nce"' )
		// Owner ruling D12: each row's Wysig opens the entry in Skryf's edit mode.
		->and( substr_count( $html, 'wysig=' ) )->toBe( 2 )
		->and( $html )->not->toContain( 'wp-admin/post.php' );

	$empty = Basket::toHtml( array(), '/p', 'n', '', '', 'INK Dig- en Skryfkompetisie 2027', '/kompetisies/2027/' );

	expect( $empty )->toContain( 'Jou mandjie is leeg' )
		->and( $empty )->toContain( 'Wanneer jy vir ’n kompetisie inskryf, wag jou inskrywings hier totdat jy betaal het.' )
		->and( $empty )->toContain( 'Skryf ’n inskrywing' )
		->and( $empty )->toContain( 'Meer oor die kompetisie' )
		->and( $empty )->toContain( 'INK Dig- en Skryfkompetisie 2027' )
		->and( $empty )->not->toContain( 'NEEDS HUMAN' );
} );

test( 'the mandjie states: signed out, entry removed (green, titled) and payment failed (red)', function (): void {
	$out = Basket::signedOutHtml( '/teken-in/', 'INK Dig- en Skryfkompetisie 2027', '/registreer/' );

	expect( $out )->toContain( 'Meld aan om jou mandjie te sien' )
		->and( $out )->toContain( 'Jou inskrywings word aan jou profiel gekoppel. Meld aan om te sien wat vir betaling wag.' )
		->and( $out )->toContain( 'Registreer gratis' )
		->and( $out )->not->toContain( 'NEEDS HUMAN' );

	$basket = Basket::build( array( e5_open() ), array( e5_row( 1, 1 ) ), e5_now() );
	$done   = Basket::toHtml( $basket, '/p', 'n', 'verwyder', 'Wolke oor die Karoo' );

	expect( $done )->toContain( 'ink-notice ink-notice--ok' )
		->and( $done )->toContain( '“Wolke oor die Karoo” is uit jou mandjie verwyder.' )
		->and( Basket::toHtml( $basket, '/p', 'n', 'verwyder', '' ) )->not->toContain( 'is uit jou mandjie verwyder' );

	$failed = Basket::toHtml( $basket, '/p', 'n', 'fout' );

	expect( $failed )->toContain( 'ink-notice ink-notice--fout' )
		->and( $failed )->toContain( 'Jou betaling het nie deurgegaan nie. Jou inskrywings is nog in die mandjie; probeer weer wanneer jy gereed is.' )
		->and( $failed )->not->toContain( 'NEEDS HUMAN' );
} );

test( 'the thank-you list names the competition with its closing date and each entry with type, category and fee', function (): void {
	Functions\when( 'wp_date' )->justReturn( '31 Mei 2027' );
	$view = EntryPayment::receivedView( e5_open(), array( e5_row( 1, 1 ), e5_row( 2, 3 ) ) );

	expect( $view['competition'] )->toBe( 'INK Dig- en Skryfkompetisie 2027 · sluit 31 Mei 2027' )
		->and( $view['rows'][0] )->toBe( array( 'name' => 'Werk 1', 'qty' => 1, 'total' => 'R40', 'detail' => 'gedig · Volwassenes' ) )
		->and( $view['rows'][1]['detail'] )->toBe( 'storie · Kortverhale' )
		->and( $view['rows'][1]['total'] )->toBe( 'R60' );
} );

test( 'why a competition entry was refused: closed, wrong type, over the cap', function (): void {
	$open   = e5_open();
	$closed = e5_edition( 20, array( 'beskrywing' => 'x', 'sluitingsdatum' => '2027-01-31', 'jaar' => '2026' ) );
	$all    = array( $open, $closed );

	expect( EntryLinking::refusalReason( $all, '20:0', 'gedig', 0, e5_now() ) )->toBe( array( 'rede' => 'gesluit', 'kompetisie' => 20 ) )
		->and( EntryLinking::refusalReason( $all, '10:3', 'gedig', 0, e5_now() ) )->toBe( array( 'rede' => 'tipe', 'kompetisie' => 10 ) )
		->and( EntryLinking::refusalReason( $all, '10:1', 'gedig', EntryLinking::MAX_ENTRIES_PER_TYPE, e5_now() ) )->toBe( array( 'rede' => 'limiet', 'kompetisie' => 10 ) )
		->and( EntryLinking::refusalReason( $all, '99:1', 'gedig', 0, e5_now() ) )->toBe( array( 'rede' => '', 'kompetisie' => 0 ) )
		->and( EntryLinking::refusalReason( $all, 'junk', 'gedig', 0, e5_now() ) )->toBe( array( 'rede' => '', 'kompetisie' => 0 ) );

	expect( EntryLinking::refusalText( 'gesluit', '31 Mei 2027' ) )->toBe( 'Die kompetisie het op 31 Mei 2027 gesluit.' )
		->and( EntryLinking::refusalText( 'gesluit', '' ) )->toBe( '' )
		->and( EntryLinking::refusalText( 'iets', '31 Mei 2027' ) )->toBe( '' );
} );

test( 'only the writer may remove an entry, and only before it is paid', function (): void {
	expect( Basket::mayRemove( e5_row( 1, 1 ), 7 ) )->toBeTrue()
		->and( Basket::mayRemove( e5_row( 1, 1 ), 8 ) )->toBeFalse()
		->and( Basket::mayRemove( e5_row( 1, 1, true ), 7 ) )->toBeFalse()
		->and( Basket::mayRemove( null, 7 ) )->toBeFalse();
} );

// --- E: payment ---

test( 'only a Payfast payment pays for the entries on an order', function (): void {
	expect( EntryPayment::paidEntryIds( 'payfast', '4,5,5,x,0' ) )->toBe( array( 4, 5 ) )
		->and( EntryPayment::paidEntryIds( 'bacs', '4,5' ) )->toBe( array() )
		->and( EntryPayment::paidEntryIds( '', '4,5' ) )->toBe( array() );
} );

/**
 * A payment seam that records instead of calling WooCommerce.
 *
 * @param string $method The order's payment method.
 * @param string $ids    The order's entries.
 */
function e5_payment( string $method = 'payfast', string $ids = '' ): EntryPayment {
	return new class( $method, $ids ) extends EntryPayment {
		/** @var list<array{0:int,1:int}> */
		public array $paid = array();
		/** @var list<array{0:int,1:int}> */
		public array $noted = array();
		/** @var list<array<string, mixed>> */
		public array $lines = array();

		/**
		 * @param string $method Method.
		 * @param string $ids    Ids.
		 */
		public function __construct( private string $method, private string $ids ) {
		}

		protected function wooCommerceAvailable(): bool {
			return true;
		}

		protected function createOrder( int $user_id, int $edition_id, array $lines ): int {
			$this->lines = $lines;

			return 900;
		}

		protected function payUrl( int $order_id ): ?string {
			return '/bestelling/betaal/' . $order_id;
		}

		protected function noteOrder( int $entry_id, int $order_id ): void {
			$this->noted[] = array( $entry_id, $order_id );
		}

		protected function orderMethod( int $order_id ): string {
			return $this->method;
		}

		protected function orderEntries( int $order_id ): string {
			return $this->ids;
		}

		protected function markPaid( int $entry_id, int $order_id ): void {
			$this->paid[] = array( $entry_id, $order_id );
		}
	};
}

test( 'checkout makes one order with a fee line per entry and returns its pay page', function (): void {
	$payment = e5_payment();
	$url     = $payment->checkout( 7, e5_open(), array( e5_row( 1, 1 ), e5_row( 2, 3 ) ) );

	expect( $url )->toBe( '/bestelling/betaal/900' )
		->and( $payment->lines )->toBe(
			array(
				array( 'entry' => 1, 'name' => 'Werk 1 (Gedigte: Volwassenes)', 'amount' => 40.0 ),
				array( 'entry' => 2, 'name' => 'Werk 2 (Kortverhale)', 'amount' => 60.0 ),
			)
		)
		->and( $payment->noted )->toBe( array( array( 1, 900 ), array( 2, 900 ) ) );

	expect( e5_payment()->checkout( 7, e5_open(), array() ) )->toBeNull()
		->and( e5_payment()->checkout( 0, e5_open(), array( e5_row( 1, 1 ) ) ) )->toBeNull()
		->and( e5_payment()->checkout( 7, e5_edition( 10, array( 'kat1_naam' => 'Gratis' ) ), array( e5_row( 1, 1 ) ) ) )->toBeNull(); // No fee.
} );

test( 'the ITN marks the order entries paid; another gateway pays nothing', function (): void {
	$payfast = e5_payment( 'payfast', '1,2' );
	$payfast->onPaymentComplete( 900 );

	$manual = e5_payment( 'cod', '1,2' );
	$manual->onPaymentComplete( 900 );

	expect( $payfast->paid )->toBe( array( array( 1, 900 ), array( 2, 900 ) ) )
		->and( $manual->paid )->toBe( array() );
} );

test( 'the admin table shows each entry with its category, fee and paid state', function (): void {
	$rows = EntriesAdmin::tableRows( e5_open(), array( e5_row( 1, 3, true ), e5_row( 2, 0 ) ), array( 7 => 'Fidelity' ) );

	expect( $rows[0] )->toMatchArray(
		array(
			'title'    => 'Werk 1',
			'author'   => 'Fidelity',
			'category' => 'Kortverhale',
			'fee'      => 'R60',
			'paid'     => true,
			'date'     => '2027-03-01',
		)
	)
		->and( $rows[1]['category'] )->toBe( '' )
		->and( $rows[1]['fee'] )->toBe( 'R40' )
		->and( $rows[1]['paid'] )->toBeFalse();
} );

// --- C: Op die webwerf ---

/**
 * A winner.
 *
 * @param string $award  Award.
 * @param int    $user   User.
 * @param string $name   Name.
 * @param string $entry  Entry title.
 * @param bool   $onSite Marked as won with a site post.
 */
function e5_winner( string $award, int $user, string $name, string $entry, bool $onSite = true ): Winner {
	return new Winner( $award, $user, $name, $entry, 0, '', '', $onSite );
}

test( 'Op die webwerf lists the marked winners, linked to their post when TextKey finds it', function (): void {
	$groups = array(
		array(
			'award'   => 'Prosa',
			'winners' => array(
				e5_winner( 'Prosa', 3, '', 'Wanneer die aarde sug' ),
				e5_winner( 'Prosa', 4, '', 'Toeka se ritueeltjies', false ), // Not marked.
				e5_winner( 'Prosa', 0, 'Susann Moolman (Ano)', '’n Hups' ),
				e5_winner( 'Prosa', 5, '', 'Blom waar jy geplant is' ), // Marked, no post: unlinked.
			),
		),
		array(
			'award'   => 'Gedigte',
			'winners' => array( e5_winner( 'Gedigte', 4, '', 'Uurglas', false ) ),
		),
	);
	$posts  = array(
		array( 'id' => 1, 'title' => 'Wanneer die Aarde Sug (Silwer gradering)', 'author' => 3, 'url' => '/p/1' ),
		array( 'id' => 2, 'title' => 'Toeka se ritueeltjies', 'author' => 4, 'url' => '/p/2' ),
		array( 'id' => 3, 'title' => 'Hups', 'author' => 6, 'url' => '/p/3' ),
		array( 'id' => 4, 'title' => 'Blom waar jy geplant is', 'author' => 9, 'url' => '/p/4' ), // Someone else's.
	);
	$names  = array( 3 => 'Marlene Erasmus', 4 => 'Pieter Mostert', 5 => 'Aniki Joseph', 6 => 'Susann Moolman', 9 => 'Iemand Anders' );
	$site   = WinnerPosts::match( $groups, $posts, $names, array( 3 => '/skrywer/3' ) );

	expect( $site )->toHaveCount( 1 )
		->and( $site[0]['award'] )->toBe( 'Prosa' )
		->and( array_column( $site[0]['rows'], 'rank' ) )->toBe( array( 1, 3, 4 ) )
		->and( $site[0]['rows'][0] )->toBe( array( 'rank' => 1, 'title' => 'Wanneer die Aarde Sug (Silwer gradering)', 'url' => '/p/1', 'name' => 'Marlene Erasmus', 'author_url' => '/skrywer/3' ) )
		->and( $site[0]['rows'][1]['url'] )->toBe( '/p/3' ) // Matched by the typed name.
		->and( $site[0]['rows'][2] )->toBe( array( 'rank' => 4, 'title' => 'Blom waar jy geplant is', 'url' => '', 'name' => 'Aniki Joseph', 'author_url' => '' ) );
} );

test( 'a post is claimed by one winner only', function (): void {
	$groups = array(
		array(
			'award'   => 'Gedigte',
			'winners' => array( e5_winner( 'Gedigte', 3, '', 'Uurglas' ), e5_winner( 'Gedigte', 3, '', 'Uurglas' ) ),
		),
	);
	$site   = WinnerPosts::match( $groups, array( array( 'id' => 1, 'title' => 'Uurglas', 'author' => 3, 'url' => '/p/1' ) ), array( 3 => 'R M' ) );

	expect( array_column( $site[0]['rows'], 'url' ) )->toBe( array( '/p/1', '' ) );
} );

test( 'the results page shows Op die webwerf, linking only the matched entries', function (): void {
	$html = UitslaePage::siteHtml(
		array(
			array(
				'award' => 'Prosa',
				'rows'  => array(
					array( 'rank' => 1, 'title' => 'Wanneer die aarde sug', 'url' => '/p/1', 'name' => 'Marlene Erasmus', 'author_url' => '/skrywer/3' ),
					array( 'rank' => 4, 'title' => 'Blom', 'url' => '', 'name' => 'Aniki Joseph', 'author_url' => '' ),
				),
			),
		)
	);

	expect( $html )->toContain( 'Op die webwerf' )
		->and( $html )->toContain( 'ink-rang-rooster--drie' )
		->and( $html )->toContain( '<a class="ink-rang__titel ink-link--ink" href="/p/1">Wanneer die aarde sug</a>' )
		->and( $html )->toContain( '<span class="ink-rang__titel">Blom</span>' )
		->and( $html )->toContain( '<a class="ink-link--ink" href="/skrywer/3">Marlene Erasmus</a>' )
		->and( UitslaePage::siteHtml( array() ) )->toBe( '' );
} );

test( 'the winner record carries the website flag', function (): void {
	$row = array( 'toekenning' => 'Prosa', 'wenner_gebruiker' => 3, 'op_webwerf' => 'ja' );

	expect( Winner::fromRow( $row )->onSite )->toBeTrue()
		->and( Winner::fromRow( array( 'toekenning' => 'Prosa', 'wenner_naam' => 'X' ) )->onSite )->toBeFalse()
		->and( Winner::fromRow( $row )->toRow()['op_webwerf'] )->toBe( 'ja' )
		->and( Winner::COLUMNS )->toContain( 'op_webwerf' );
} );

test( 'EntryFacts names the competition, the category and the whole-rand fee for the Skryf edit screen (board SkryfWysigInskrywing)', function (): void {
	$edition = e5_open();

	expect( \Ink\Competitions\EntryFacts::of( $edition, 1 ) )->toBe(
		array(
			'kompetisie' => 'INK Dig- en Skryfkompetisie 2027',
			'afdeling'   => 'Gedigte: Volwassenes',
			'fooi'       => 'R40',
		)
	)
		->and( \Ink\Competitions\EntryFacts::of( $edition, 3 )['fooi'] )->toBe( 'R60' )
		->and( \Ink\Competitions\EntryFacts::of( $edition, 0 ) )->toBe(
			array(
				'kompetisie' => 'INK Dig- en Skryfkompetisie 2027',
				'afdeling'   => '',
				'fooi'       => 'R40',
			)
		);
} );
