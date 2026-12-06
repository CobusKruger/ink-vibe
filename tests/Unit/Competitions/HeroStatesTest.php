<?php
/**
 * Unit tests for board KompetisieHeldeStaat: the announced hero (state 1) and the partner hero (state 5).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Competitions;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Competitions\Categories;
use Ink\Competitions\Edition;
use Ink\Competitions\EditionState;
use Ink\Competitions\EntryLinking;
use Ink\Competitions\Hero;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
	Functions\when( 'wp_date' )->justReturn( '1 Februarie 2027' );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * A real edition with these fields.
 *
 * @param array<string, string> $values Field values.
 */
function hs_edition( array $values = array() ): Edition {
	return new Edition( 5, 'INK Dig- en Skryfkompetisie 2027', $values + array( 'beskrywing' => 'B', 'jaar' => '2027', 'uitgawe' => '12de uitgawe', 'sluitingsdatum' => '2027-05-31' ) );
}

test( 'state 1: an announced edition shows the Open op pill first and offers no entry', function (): void {
	$html = Hero::toHtml( hs_edition( array( 'oopdatum' => '2027-02-01' ) ), '/skryf/', '', 0, EditionState::Announced );

	expect( $html )->toContain( 'ink-pill ink-pill--caps-silwer" data-audit-id="competitions-hero-meta-open">Open op 1 Februarie 2027</span>' )
		->and( strpos( $html, 'competitions-hero-meta-open' ) )->toBeLessThan( strpos( $html, 'competitions-hero-meta-close' ) )
		->and( $html )->toContain( 'class="ink-komp-spelde"' )
		->and( $html )->not->toContain( 'Skryf nou in' )
		->and( $html )->not->toContain( 'competitions-hero-actions' )
		->and( $html )->not->toContain( 'href="/skryf/"' );
} );

test( 'state 2: an open edition (or no state) has no Open op pill and keeps Skryf nou in', function ( ?EditionState $state ): void {
	$html = Hero::toHtml( hs_edition( array( 'oopdatum' => '2027-02-01' ) ), '/skryf/', '', 0, $state );

	expect( $html )->not->toContain( 'Open op' )
		->and( $html )->toContain( 'Skryf nou in' );
} )->with( array( 'open' => array( EditionState::Open ), 'none' => array( null ) ) );

test( 'state 5: a partner edition names the partner in the badge and the title; no flagship line', function (): void {
	$html = Hero::toHtml( hs_edition( array( 'tipe' => 'vennoot', 'vennoot_naam' => 'Voorbeeld-vennoot' ) ), '/skryf/', '', 0, EditionState::Open );

	expect( $html )->toContain( 'Vennootkompetisie · in vennootskap met Voorbeeld-vennoot' )
		->and( $html )->toContain( '>Voorbeeld-vennoot Skryfkompetisie 2027</h1>' )
		->and( $html )->not->toContain( 'flagskip' )
		->and( $html )->not->toContain( '12de uitgawe' )
		->and( $html )->toContain( 'Skryf nou in' );
} );

test( 'a partner edition without a stored name, or a name on an annual edition, changes nothing', function ( array $values ): void {
	$edition = hs_edition( $values );
	$html    = Hero::toHtml( $edition, '/skryf/' );

	expect( $edition->heroTitle() )->toBe( 'INK Dig- en Skryfkompetisie 2027' )
		->and( $html )->toContain( '12de uitgawe · Ons flagskip-kompetisie' )
		->and( $html )->not->toContain( 'Vennootkompetisie' );
} )->with( array(
	'vennoot, no name' => array( array( 'tipe' => 'vennoot' ) ),
	'jaarliks, a name' => array( array( 'vennoot_naam' => 'Iemand' ) ),
) );

test( 'a partner title without a year drops the year', function (): void {
	$edition = new Edition( 5, 'X', array( 'tipe' => 'vennoot', 'vennoot_naam' => 'Dié Een' ) );

	expect( $edition->heroTitle() )->toBe( 'Dié Een Skryfkompetisie' )->and( $edition->partnerName() )->toBe( 'Dié Een' );
} );

test( 'categories: an announced edition shows no Skryf in buttons; an open one does', function (): void {
	$edition = hs_edition( array( 'kat1_naam' => 'Gedigte' ) );

	expect( Categories::toHtml( $edition, '/skryf/', EditionState::Announced ) )->toContain( 'Gedigte' )->and( Categories::toHtml( $edition, '/skryf/', EditionState::Announced ) )->not->toContain( 'href="/skryf/"' )
		->and( Categories::toHtml( $edition, '/skryf/', EditionState::Open ) )->toContain( 'href="/skryf/"' );
} );

test( 'skryf: an announced edition is refused until oopdatum; an open one is not', function (): void {
	$now       = new \DateTimeImmutable( '2027-01-15' );
	$announced = hs_edition( array( 'oopdatum' => '2027-02-01' ) );
	$open      = new Edition( 6, 'Oop', array( 'beskrywing' => 'B', 'jaar' => '2026', 'sluitingsdatum' => '2027-05-31' ) );

	expect( EntryLinking::refusalReason( array( $announced ), '5:0', $now ) )->toBe( array( 'rede' => 'nog_nie_oop', 'kompetisie' => 5 ) )
		->and( EntryLinking::refusalReason( array( $open ), '6:0', $now ) )->toBe( array( 'rede' => '', 'kompetisie' => 0 ) )
		->and( EntryLinking::offerable( array( $announced ), $now ) )->toBe( array() )
		->and( EntryLinking::refusalText( 'nog_nie_oop', '31 Mei 2027', '1 Februarie 2027' ) )->toBe( '' )
		->and( EntryLinking::refusalText( 'nog_nie_oop', '31 Mei 2027' ) )->toBe( '' );
} );
