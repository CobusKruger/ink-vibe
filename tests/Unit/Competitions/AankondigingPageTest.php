<?php
/**
 * Unit tests for the announcement route `/kompetisies/<jaar>/` (K8, `05-kompetisies` §14.8).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Competitions;

use Ink\Competitions\AankondigingPage;
use Ink\Competitions\Data;
use Ink\Competitions\Edition;
use Ink\Competitions\EditionState;
use Ink\Competitions\GalaPage;
use Ink\Competitions\UitslaePage;
use Ink\Kernel\SystemPages;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
	// Another file may have defined wp_date process-wide; pin it to the plain-date fallback.
	Functions\when( 'wp_date' )->justReturn( false );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * An edition of a year.
 *
 * @param int                   $year   The year.
 * @param array<string, string> $values Extra field values.
 * @param int                   $post   Post id seed.
 * @return Edition
 */
function ink_aankondiging_edition( int $year, array $values = array(), int $post = 1 ): Edition {
	return new Edition( $post, 'Ink Kompetisie ' . $year, array_merge( array( 'jaar' => (string) $year ), $values ) );
}

test( 'the route is registered for the template guard, and the template and pattern exist', function (): void {
	expect( SystemPages::routeOf( AankondigingPage::TEMPLATE, array() ) )->toBe( 'endpoint' );
	expect( AankondigingPage::QUERY_VAR )->toBe( 'ink_aankondiging_jaar' );
	expect( AankondigingPage::QUERY_VAR )->not->toBe( UitslaePage::QUERY_VAR );
	expect( AankondigingPage::QUERY_VAR )->not->toBe( GalaPage::QUERY_VAR );
	expect( is_file( dirname( __DIR__, 3 ) . '/wp-content/themes/ink-foundation/templates/' . AankondigingPage::TEMPLATE . '.html' ) )->toBeTrue();
	expect( is_file( dirname( __DIR__, 3 ) . '/wp-content/themes/ink-foundation/patterns/' . AankondigingPage::TEMPLATE . '.php' ) )->toBeTrue();
	expect( AankondigingPage::path( 2026 ) )->toBe( '/kompetisies/2026/' );
} );

test( 'only a real edition with a description has an announcement page', function (): void {
	$new      = ink_aankondiging_edition( 2026, array( 'beskrywing' => 'Skryf in.' ), 3 );
	$imported = ink_aankondiging_edition( 2025, array(), 2 );
	$default  = ink_aankondiging_edition( 2026, array( 'beskrywing' => 'Binnekort.', 'standaard' => 'ja' ), 1 );
	$all      = array( $new, $imported, $default );

	expect( Data::pickAnnouncementEdition( $all, 2026 ) )->toBe( $new );
	expect( Data::pickAnnouncementEdition( $all, 2025 ) )->toBeNull();
	expect( Data::pickAnnouncementEdition( $all, 1999 ) )->toBeNull();
} );

test( 'the page: heading, description, dates, categories, gala and tickets; blank parts do not render', function (): void {
	$edition = ink_aankondiging_edition(
		2026,
		array(
			'uitgawe'         => '10de',
			'beskrywing'      => 'Skryf in vir die groot kompetisie.',
			'sluitingsdatum'  => '2026-08-31',
			'kat1_naam'       => 'Gedigte',
			'kat1_riglyne'    => "Maksimum 40 reëls\nGeen titel nodig",
			'gala_naam'       => 'Ink se Gala',
			'gala_plek'       => 'Pretoria',
			'gala_program'    => "Verwelkoming\nPrysuitreiking",
			'kaartjie1_etiket' => 'Gewone kaartjie',
			'kaartjie1_prys'  => 'R150',
		)
	);
	$html    = AankondigingPage::toHtml( $edition, '/kompetisies/' );

	expect( $html )->toContain( '<h1' )->toContain( 'Ink Kompetisie 2026' )
		->toContain( 'Skryf in vir die groot kompetisie.' )
		->toContain( '<dt>Sluit</dt>' )
		->toContain( 'Gedigte' )->toContain( 'Maksimum 40 reëls' )
		->toContain( 'Ink se Gala' )->toContain( '<dt>Plek</dt><dd>Pretoria</dd>' )->toContain( 'Prysuitreiking' )
		->toContain( 'Gewone kaartjie R150' )
		->toContain( '10de' )
		->not->toContain( 'data-audit-id' )
		->not->toContain( 'Uitslae 2026' )
		->not->toContain( 'Gala-foto’s 2026' )
		->not->toContain( 'gesluit' );

	$plain = AankondigingPage::toHtml( ink_aankondiging_edition( 2026, array( 'beskrywing' => 'Net teks.' ) ), '/kompetisies/' );

	// Blank sections stay out: no category grid, no rules or text cards; only the previous-years card follows.
	expect( $plain )->not->toContain( '<ul' )->not->toContain( 'Kategorieë' )->not->toContain( 'Oor die kompetisie' )->not->toContain( 'Oorsig' )->toContain( 'Net teks.' );
} );

test( 'the page links to the results and the gala photos only when they exist', function (): void {
	$edition = ink_aankondiging_edition( 2026, array( 'beskrywing' => 'Teks.' ) );
	$html    = AankondigingPage::toHtml( $edition, '/kompetisies/', '/kompetisies/2026/uitslae/', '/kompetisies/gala/2026/', EditionState::Results );

	expect( substr_count( $html, '/kompetisies/2026/uitslae/' ) )->toBe( 2 );
	expect( substr_count( $html, '/kompetisies/gala/2026/' ) )->toBe( 1 );
	expect( $html )->toContain( 'Gala-foto’s 2026' );
} );

test( 'closed (board KompetisieAankondiging): gesluit badge, closed note, dates lede, results in the hero and the overview', function (): void {
	$edition = ink_aankondiging_edition(
		2025,
		array(
			'beskrywing'     => 'Kom gee vlerke.',
			'oopdatum'       => '2025-02-01',
			'sluitingsdatum' => '2025-05-31',
			'gala_datum'     => '2025-11-15',
			'oor'            => "Eerste paragraaf.\n\nTweede paragraaf.",
			'wie'            => 'Almal van enige ouderdom.',
			'reels'          => "Net oorspronklike werk.\n\nGeen KI nie.",
		)
	);
	$html    = AankondigingPage::toHtml( $edition, '/kompetisies/', '/kompetisies/2025/uitslae/', '/kompetisies/gala/2025/', EditionState::Archive, '/skryf/' );

	expect( $html )->toContain( 'Kompetisie · 2025 · gesluit' )
		->toContain( 'Inskrywings het gesluit op' )->toContain( 'die wenners is by die gala op' )
		->toContain( '<p class="ink-notice">Hierdie kompetisie het gesluit.' )
		->toContain( '<a class="ink-link--ink" href="/kompetisies/">' )
		->toContain( '<h2 class="ink-heading-h3">Oor die kompetisie</h2><p>Eerste paragraaf.</p><p>Tweede paragraaf.</p>' )
		->toContain( '<h2 class="ink-heading-h3">Wie kan deelneem</h2><p>Almal van enige ouderdom.</p>' )
		->toContain( '<ol class="ink-komp-lys"><li>Net oorspronklike werk.</li><li>Geen KI nie.</li></ol>' )
		->toContain( '<dt>Gesluit</dt>' )->toContain( '<dt>Prysuitdeling</dt>' )
		->not->toContain( 'Skryf nou in' )
		->not->toContain( 'Kom gee vlerke.' );
	expect( substr_count( $html, '/kompetisies/2025/uitslae/' ) )->toBe( 2 );
} );

test( 'open: the description and Skryf nou in; no closed note; blank sections stay out', function (): void {
	$edition = ink_aankondiging_edition( 2027, array( 'beskrywing' => 'Skryf in.', 'sluitingsdatum' => '2027-05-31' ) );
	$html    = AankondigingPage::toHtml( $edition, '/kompetisies/', '', '', EditionState::Open, '/skryf/' );

	expect( $html )->toContain( 'Skryf in.' )->toContain( 'href="/skryf/"' )->toContain( '<dt>Sluit</dt>' )
		->not->toContain( 'ink-notice' )->not->toContain( 'Oor die kompetisie' )->not->toContain( 'Reëls' );
	expect( AankondigingPage::toHtml( $edition, '/kompetisies/', '', '', EditionState::Announced, '/skryf/' ) )->not->toContain( 'href="/skryf/"' );
} );

test( 'the closed lede follows the dates it has', function (): void {
	expect( AankondigingPage::closedLede( '', 'x' ) )->toBe( '' );
	expect( AankondigingPage::closedLede( '31 Mei 2025', '' ) )->toStartWith( 'Inskrywings het gesluit op 31 Mei 2025. Lees' );
	expect( AankondigingPage::closedLede( '31 Mei 2025', '15 Nov 2025' ) )->toStartWith( 'Inskrywings het gesluit op 31 Mei 2025 en die wenners is by die gala op 15 Nov 2025 aangekondig. Lees' );
} );
