<?php
/**
 * Unit tests for the owner's 2026-12-05 rulings D13 (mandjie reminder e-mails), D16 (header pill),
 * D17 (unpaid entries become konsep at closing) and D19 (the open announcement page).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Competitions;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Competitions\AankondigingPage;
use Ink\Competitions\Basket;
use Ink\Competitions\BasketReminders;
use Ink\Competitions\Edition;
use Ink\Competitions\EditionState;
use Ink\Competitions\Entries;
use Ink\Competitions\EntryClosing;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
	Functions\when( '_n' )->alias( static fn ( string $one, string $many, int $n ): string => 1 === $n ? $one : $many );
	Functions\when( 'home_url' )->alias( static fn ( string $path = '' ): string => 'https://ink.test' . $path );
	Functions\when( 'wp_date' )->alias( static fn ( string $format, int $ts ): string => gmdate( 'j M Y', $ts ) );
	Functions\when( 'add_query_arg' )->alias(
		static function ( $args, $value = null, $url = null ): string {
			$url = is_array( $args ) ? $value : $url;

			return $url . ( str_contains( (string) $url, '?' ) ? '&' : '?' ) . http_build_query( is_array( $args ) ? $args : array( $args => $value ) );
		}
	);
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * An open edition with three categories.
 *
 * @param array<string, string> $extra Extra field values.
 * @param int                   $post  Post id.
 * @return Edition
 */
function mandjie_edition( array $extra = array(), int $post = 10 ): Edition {
	return new Edition(
		$post,
		'INK Dig- en Skryfkompetisie 2027',
		array_merge(
			array(
				'jaar'            => '2027',
				'beskrywing'      => 'Kom gee vlerke aan jou woorde.',
				'oopdatum'        => '2027-01-01',
				'sluitingsdatum'  => '2027-05-31',
				'inskrywingsfooi' => '40',
				'reels'           => "Net oorspronklike werk.\nGeen KI nie.",
				'kat1_naam'       => 'Gedigte: Volwassenes',
				'kat1_tipe'       => 'gedig',
				'kat1_tema'       => 'Oop tema',
				'kat1_woordlimiet' => 'Tot 24 versreëls per gedig',
				'kat2_naam'       => 'Gedigte: Skoliere',
				'kat2_tipe'       => 'gedig',
				'kat3_naam'       => 'Kortverhale',
				'kat3_tipe'       => 'storie',
				'kat3_ikoon'      => 'book',
			),
			$extra
		)
	);
}

// --- D19: the open announcement follows the board KompetisieAankondigingNuut ---

test( 'open announcement: nou-oop pill, closing pill, entry buttons, category grid and overview', function (): void {
	$html = AankondigingPage::toHtml( mandjie_edition(), '/kompetisies/', '', '', EditionState::Open, '/skryf/?kompetisie=10' );

	expect( $html )->toContain( 'Inskrywings nou oop' )
		->and( $html )->toContain( '<span class="ink-pill ink-pill--caps-silwer">Sluit 31 May 2027</span>' )
		->and( $html )->toContain( 'class="ink-btn ink-btn--lg ink-btn--outline" href="#riglyne">Lees die reëls' )
		->and( $html )->toContain( 'id="riglyne"' )
		->and( $html )->toContain( '<p class="ink-eyebrow">Kategorieë</p><h2 class="ink-section-header__titel ink-heading-h2-section">Drie geleenthede</h2>' )
		->and( substr_count( $html, 'ink-komp-kategorie"' ) )->toBe( 3 )
		->and( $html )->toContain( '<p class="ink-eyebrow ink-eyebrow--muted">Oop tema</p>' )
		->and( $html )->toContain( '<p class="has-sm-font-size"><strong>Tot 24 versreëls per gedig</strong></p>' )
		->and( $html )->toContain( 'href="/skryf/?kompetisie=10&kategorie=3&tipe=storie"' )
		->and( $html )->toContain( '<dt>Fooi</dt><dd>R40 per inskrywing</dd>' )
		->and( $html )->toContain( '<dt>Afdelings</dt><dd>Gedigte: Volwassenes, Gedigte: Skoliere, Kortverhale</dd>' )
		->and( $html )->toContain( 'Vorige kompetisies' )
		->and( $html )->not->toContain( 'Onbeperk' );
} );

test( 'announced announcement: no entry buttons, the year badge and the opening date', function (): void {
	$html = AankondigingPage::toHtml( mandjie_edition(), '/kompetisies/', '', '', EditionState::Announced, '/skryf/?kompetisie=10' );

	expect( $html )->toContain( 'Kompetisie · 2027' )
		->and( $html )->not->toContain( 'Inskrywings nou oop' )
		->and( $html )->not->toContain( 'Skryf in' )
		->and( $html )->toContain( '<dt>Open</dt>' );
} );

test( 'the grid heading counts the categories, and the previous card links to the last results', function (): void {
	expect( AankondigingPage::categoryHeading( 1 ) )->toBe( 'Een geleentheid' )
		->and( AankondigingPage::categoryHeading( 2 ) )->toBe( 'Twee geleenthede' )
		->and( AankondigingPage::categoryHeading( 3 ) )->toBe( 'Drie geleenthede' );

	$html = AankondigingPage::toHtml( mandjie_edition(), '/kompetisies/', '', '', EditionState::Open, '/skryf/', array( 'year' => 2026, 'results' => '/kompetisies/2026/uitslae/', 'gala' => '/kompetisies/gala/2026/' ) );

	expect( $html )->toContain( 'href="/kompetisies/2026/uitslae/">Uitslae 2026' )
		->and( $html )->toContain( 'href="/kompetisies/gala/2026/">Gala-foto’s 2026' )
		->and( $html )->toContain( 'href="/kompetisies/">Al die jare' );
} );

test( 'the previous year is the newest earlier edition with published results', function (): void {
	$old    = new Edition( 1, 'Oud', array( 'jaar' => '2025', 'uitslae_gepubliseer' => 'ja' ) );
	$older  = new Edition( 2, 'Ouer', array( 'jaar' => '2024', 'uitslae_gepubliseer' => 'ja' ) );
	$noRes  = new Edition( 3, 'Geen', array( 'jaar' => '2026' ) );
	$future = new Edition( 4, 'Toekoms', array( 'jaar' => '2028', 'uitslae_gepubliseer' => 'ja' ) );

	// The gala lookup reads published posts: none here.
	Functions\when( 'get_posts' )->justReturn( array() );
	Functions\when( 'get_the_title' )->justReturn( '' );
	Functions\when( 'get_post_meta' )->justReturn( '' );

	expect( AankondigingPage::previousYear( array( $older, $noRes, $future, $old ), 2027 )['year'] ?? 0 )->toBe( 2025 )
		->and( AankondigingPage::previousYear( array( $noRes, $future ), 2027 ) )->toBeNull();
} );

// --- D13: reminders ---

test( 'the last-day reminder goes at 08:00 on the day before closing', function (): void {
	$at = BasketReminders::lastDayAt( '2027-05-31' );

	expect( $at?->format( 'Y-m-d H:i' ) )->toBe( '2027-05-30 08:00' )
		->and( BasketReminders::lastDayAt( '' ) )->toBeNull()
		->and( BasketReminders::lastDayAt( 'nie ’n datum' ) )->toBeNull();
} );

test( 'unpaid entries are also reminded a week and two weeks before closing (owner, 2026-12-06)', function (): void {
	$tz = new \DateTimeZone( 'Africa/Johannesburg' );

	expect( BasketReminders::DAYS_BEFORE )->toBe( array( 'twee_weke' => 14, 'week' => 7, 'laaste' => 1 ) )
		->and( BasketReminders::beforeClosingAt( '2027-05-31', 7 )?->format( 'Y-m-d H:i' ) )->toBe( '2027-05-24 08:00' )
		->and( BasketReminders::beforeClosingAt( '2027-05-31', 14 )?->format( 'Y-m-d H:i' ) )->toBe( '2027-05-17 08:00' )
		->and( BasketReminders::keyFor( 'week' ) )->toBe( BasketReminders::KEY_WEEK )
		->and( BasketReminders::keyFor( 'twee_weke' ) )->toBe( BasketReminders::KEY_TWO_WEEKS )
		->and( BasketReminders::due( 'week', true, 2, '', '2027-05-31', new \DateTimeImmutable( '2027-05-24 09:00:00', $tz ) ) )->toBeTrue()
		->and( BasketReminders::due( 'week', true, 2, '', '2027-05-31', new \DateTimeImmutable( '2027-05-25 09:00:00', $tz ) ) )->toBeFalse()
		->and( BasketReminders::due( 'twee_weke', true, 2, '', '2027-05-31', new \DateTimeImmutable( '2027-05-17 09:00:00', $tz ) ) )->toBeTrue()
		->and( BasketReminders::due( 'twee_weke', true, 0, '', '2027-05-31', new \DateTimeImmutable( '2027-05-17 09:00:00', $tz ) ) )->toBeFalse();
} );

test( 'a reminder is due only while the edition is open and entries wait', function (): void {
	$tz  = new \DateTimeZone( 'Africa/Johannesburg' );
	$now = new \DateTimeImmutable( '2027-05-02 10:00:00', $tz );

	// A day after the last entry.
	expect( BasketReminders::due( 'na', true, 2, '2027-05-01 09:30:00', '2027-05-31', $now ) )->toBeTrue()
		->and( BasketReminders::due( 'na', true, 2, '2027-05-01 11:30:00', '2027-05-31', $now ) )->toBeFalse() // A newer entry: not a day yet.
		->and( BasketReminders::due( 'na', true, 0, '2027-05-01 09:30:00', '2027-05-31', $now ) )->toBeFalse() // Paid or removed.
		->and( BasketReminders::due( 'na', false, 2, '2027-05-01 09:30:00', '2027-05-31', $now ) )->toBeFalse(); // Closed.

	// The day before closing.
	$eve = new \DateTimeImmutable( '2027-05-30 08:05:00', $tz );

	expect( BasketReminders::due( 'laaste', true, 1, '2027-05-01 09:30:00', '2027-05-31', $eve ) )->toBeTrue()
		->and( BasketReminders::due( 'laaste', true, 1, '2027-05-01 09:30:00', '2027-05-31', $now ) )->toBeFalse()
		->and( BasketReminders::due( 'laaste', true, 0, '', '2027-05-31', $eve ) )->toBeFalse()
		->and( BasketReminders::due( 'laaste', true, 1, '', '', $eve ) )->toBeFalse();
} );

test( 'the reminder carries the writer, the edition, the count, the works, the date and the mandjie link', function (): void {
	$context = BasketReminders::context(
		'Fidelity',
		mandjie_edition(),
		array(
			array( 'title' => 'Wolke oor die Karoo', 'type' => 'gedig' ),
			array( 'title' => 'Wat die rivier onthou', 'type' => 'storie' ),
		),
		'https://ink.test/mandjie/'
	);

	expect( $context )->toBe(
		array(
			'skrywer'         => 'Fidelity',
			'kompetisie'      => 'INK Dig- en Skryfkompetisie 2027',
			'aantal'          => 2,
			'inskrywings'     => '2 inskrywings',
			'woord'           => 'inskrywings',
			'inskrywings_los' => 'inskrywings',
			'hulle'           => 'hulle',
			'hulle_hoof'      => 'Hulle',
			'werke'           => 'Wolke oor die Karoo (gedig); Wat die rivier onthou (storie)',
			'sluitdatum'      => '31 May 2027',
			'skakel'          => 'https://ink.test/mandjie/',
		)
	);
	expect( BasketReminders::keyFor( 'na' ) )->toBe( BasketReminders::KEY_AFTER )
		->and( BasketReminders::keyFor( 'laaste' ) )->toBe( BasketReminders::KEY_LAST_DAY )
		->and( BasketReminders::identity( 7, 10, 'na' ) )->toBe( array( 7, 10, 'na' ) );
} );

test( 'both reminder templates register with the send toggle off', function (): void {
	$seen = array();

	Functions\when( '__' )->returnArg( 1 );
	// The Notifications store reads options; hand it an empty one and capture what registers.
	Functions\when( 'get_option' )->justReturn( array() );

	BasketReminders::registerTemplates();

	$store = \Ink\Notifications\Api::sharedStore();

	foreach ( array( BasketReminders::KEY_AFTER, BasketReminders::KEY_LAST_DAY ) as $key ) {
		$template = $store->get( $key );
		$seen[]   = $template;

		expect( $template )->toBeInstanceOf( \Ink\Notifications\Template::class )
			->and( $template->defaultEnabled )->toBeTrue()
			->and( $template->defaultBody )->toContain( '{skakel}' )->toContain( '{werke}' );
	}

	expect( $seen )->toHaveCount( 2 );
} );

// --- D17: closing ---

test( 'only real editions that are neither announced nor open count as closed', function (): void {
	$now      = new \DateTimeImmutable( '2027-06-15 10:00:00', new \DateTimeZone( 'Africa/Johannesburg' ) );
	$closed   = mandjie_edition( array(), 10 );
	$open     = mandjie_edition( array( 'sluitingsdatum' => '2027-12-31' ), 11 );
	$default  = mandjie_edition( array( 'standaard' => 'ja' ), 12 );
	$editions = array( $open, $closed, $default );

	// $open is newer in the list, so $closed also has a newer sibling: archived. Either way not open.
	expect( EntryClosing::closedIds( $editions, $now ) )->toContain( 10 )
		->and( EntryClosing::closedIds( $editions, $now ) )->not->toContain( 12 );
	expect( EntryClosing::closedIds( array( $closed ), new \DateTimeImmutable( '2027-05-31 12:00:00', new \DateTimeZone( 'Africa/Johannesburg' ) ) ) )->toBe( array() );
} );

test( 'the status an unpaid entry takes at closing is konsep', function (): void {
	expect( Entries::CLOSED_STATUS )->toBe( 'draft' )->and( Entries::STATUS )->toBe( 'pending' );
} );

// --- D16: header ---

test( 'the header count is zero for a visitor and filters through the basket', function (): void {
	Functions\when( 'get_current_user_id' )->justReturn( 0 );

	expect( Basket::headerCount() )->toBe( 0 )
		->and( Basket::HEADER_FILTER )->toBe( 'ink_header_mandjie_count' );
} );

test( 'the header pill shows only with entries waiting, and links to the mandjie', function (): void {
	require_once dirname( __DIR__, 3 ) . '/wp-content/themes/ink-foundation/inc/header-nav.php';

	expect( ink_foundation_header_mandjie_pill( 0 ) )->toBe( '' );

	$one = ink_foundation_header_mandjie_pill( 1 );
	$many = ink_foundation_header_mandjie_pill( 7 );

	expect( $many )->toContain( 'class="ink-header-mandjie"' )->toContain( 'href="/mandjie/"' )
		->toContain( '<span>Mandjie · 7</span>' )
		->toContain( 'aria-label="Inskrywingsmandjie: 7 inskrywings nog nie ingedien nie"' );
	expect( $one )->toContain( 'Inskrywingsmandjie: 1 inskrywing nog nie ingedien nie' );

	expect( ink_foundation_header_mobile_menu( true, 'Teken uit', '/uit', 'Begin skryf', '/skryf', 3 ) )->toContain( 'header-mobile-nav-mandjie' )
		->and( ink_foundation_header_mobile_menu( true, 'Teken uit', '/uit', 'Begin skryf', '/skryf' ) )->not->toContain( 'mandjie' );
} );

// --- D64: Verwyder and closing release the work to a draft; singular wording ---

/**
 * Stubs for one entry post, recording what releaseToDraft() writes.
 *
 * @param bool $paid Whether the entry is paid.
 * @return \ArrayObject<string, mixed>
 */
function mandjie_release_stubs( bool $paid = false ): \ArrayObject {
	$log  = new \ArrayObject( array( 'updated' => array(), 'terms' => null, 'deleted' => array() ) );
	$post = new \WP_Post();

	$post->ID           = 77;
	$post->post_author  = 7;
	$post->post_type    = 'gedig';
	$post->post_status  = 'pending';
	$post->post_content = 'Reël een';
	$post->post_date    = '2027-05-01 10:00:00';

	Functions\when( 'get_post' )->justReturn( $post );
	Functions\when( 'get_the_title' )->justReturn( 'Wolke' );
	Functions\when( 'get_post_meta' )->alias(
		static fn ( int $id, string $key ) => match ( $key ) {
			Entries::META_KOMPETISIE => 10,
			Entries::META_KATEGORIE  => 1,
			Entries::META_BETAAL     => $paid ? 'ja' : '',
			default                  => '',
		}
	);
	Functions\when( 'is_wp_error' )->justReturn( false );
	Functions\when( 'wp_update_post' )->alias(
		static function ( array $arr ) use ( $log ): int {
			$log['updated'][] = $arr;

			return (int) $arr['ID'];
		}
	);
	Functions\when( 'wp_set_object_terms' )->alias(
		static function ( int $id, $terms, string $taxonomy ) use ( $log ): array {
			$log['terms'] = array( $terms, $taxonomy );

			return array();
		}
	);
	Functions\when( 'delete_post_meta' )->alias(
		static function ( int $id, string $key ) use ( $log ): bool {
			$log['deleted'] = array_merge( $log['deleted'], array( $key ) );

			return true;
		}
	);

	return $log;
}

test( 'releasing an unpaid entry makes it a draft and unlinks it from the competition, keeping the work', function (): void {
	$log = mandjie_release_stubs();

	expect( Entries::releaseToDraft( 77 ) )->toBeTrue()
		->and( $log['updated'] )->toBe( array( array( 'ID' => 77, 'post_status' => 'draft' ) ) )
		->and( $log['terms'] )->toBe( array( array(), \Ink\Competitions\EntryLinking::TAXONOMY ) )
		->and( $log['deleted'] )->toContain( Entries::META_KOMPETISIE )
		->and( $log['deleted'] )->toContain( Entries::META_KATEGORIE )
		->and( $log['deleted'] )->toContain( Entries::META_BESTELLING )
		->and( $log['deleted'] )->toContain( Entries::META_GESLUIT_OP );
} );

test( 'a paid entry is never released', function (): void {
	$log = mandjie_release_stubs( true );

	expect( Entries::releaseToDraft( 77 ) )->toBeFalse()
		->and( $log['updated'] )->toBe( array() )
		->and( $log['deleted'] )->toBe( array() );
} );

test( 'the mandjie remove action no longer trashes and the sweep uses the same release', function (): void {
	$basket  = (string) file_get_contents( dirname( __DIR__, 3 ) . '/wp-content/plugins/ink-core/src/Competitions/Basket.php' );
	$closing = (string) file_get_contents( dirname( __DIR__, 3 ) . '/wp-content/plugins/ink-core/src/Competitions/EntryClosing.php' );

	expect( $basket )->not->toContain( 'wp_trash_post' )
		->and( $basket )->toContain( 'Entries::releaseToDraft(' )
		->and( $closing )->toContain( 'Entries::releaseToDraft(' );
} );

test( 'the reminder counts in the singular for one entry', function (): void {
	expect( BasketReminders::countPhrase( 1 ) )->toBe( '1 inskrywing' )
		->and( BasketReminders::countPhrase( 3 ) )->toBe( '3 inskrywings' );

	$context = BasketReminders::context( 'Fidelity', mandjie_edition(), array( array( 'title' => 'Wolke' ) ), 'https://ink.test/mandjie/' );

	expect( $context['inskrywings'] )->toBe( '1 inskrywing' )
		->and( $context['woord'] )->toBe( 'inskrywing' )
		->and( $context['inskrywings_los'] )->toBe( '’n inskrywing' )
		->and( $context['hulle'] )->toBe( 'dit' )
		->and( $context['hulle_hoof'] )->toBe( 'Dit' );

	Functions\when( 'get_option' )->justReturn( array() );
	BasketReminders::registerTemplates();
	$store = \Ink\Notifications\Api::sharedStore();

	expect( $store->get( BasketReminders::KEY_AFTER )->defaultBody )->toContain( 'Jy het {inskrywings} wat nog nie ingedien is nie' )
		->and( $store->get( BasketReminders::KEY_LAST_DAY )->defaultBody )->toContain( 'Jou {inskrywings} is nog nie ingedien nie' )
		->toContain( 'sodat {hulle} vir die kompetisie' )
		->toContain( '{hulle_hoof} tel eers nadat' );

	foreach ( array( BasketReminders::KEY_AFTER, BasketReminders::KEY_LAST_DAY, BasketReminders::KEY_WEEK, BasketReminders::KEY_TWO_WEEKS ) as $key ) {
		$template = $store->get( $key );

		expect( $template->defaultBody )->not->toContain( 'jy inskrywings in' )->not->toContain( 'Hulle ' )
			->and( $template->defaultSubject )->toContain( '{woord}' )->not->toContain( 'inskrywings' );
	}
} );
