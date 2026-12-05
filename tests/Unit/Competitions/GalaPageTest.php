<?php
/**
 * Unit tests for every photo of a gala year: `/kompetisies/gala/<jaar>/` and the "Sien alles"
 * link (owner ruling 2026-11-02).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Competitions;

use Ink\Competitions\Data;
use Ink\Competitions\Edition;
use Ink\Competitions\Gala;
use Ink\Competitions\GalaPage;
use Ink\Competitions\GalaYear;
use Ink\Kernel\ArchiveRender;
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
	Functions\when( 'add_query_arg' )->alias( static fn ( string $key, int $value ): string => '?' . $key . '=' . $value );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * One photo as the page renders it.
 *
 * @param string $caption The caption.
 * @return array{url:string, width:int, height:int, caption:string}
 */
function ink_gala_photo( string $caption = '' ): array {
	return array(
		'url'     => '/f.jpg',
		'width'   => 768,
		'height'  => 512,
		'caption' => $caption,
	);
}

test( 'the route is registered for the template guard, and the template exists', function (): void {
	expect( SystemPages::routeOf( GalaPage::TEMPLATE, array() ) )->toBe( 'endpoint' );
	expect( GalaPage::QUERY_VAR )->toBe( 'ink_gala_jaar' );
	expect( is_file( dirname( __DIR__, 3 ) . '/wp-content/themes/ink-foundation/templates/' . GalaPage::TEMPLATE . '.html' ) )->toBeTrue();
	expect( GalaPage::path( 2025 ) )->toBe( '/kompetisies/gala/2025/' );
} );

test( 'batches: pages of 24 in gallery order, the last one short, at least one page', function (): void {
	$ids = range( 1, 656 );

	expect( GalaPage::pageCount( 656 ) )->toBe( 28 );
	expect( GalaPage::pageCount( 24 ) )->toBe( 1 );
	expect( GalaPage::pageCount( 0 ) )->toBe( 1 );
	expect( GalaPage::pageIds( $ids, 1 ) )->toBe( range( 1, 24 ) );
	expect( GalaPage::pageIds( $ids, 2 )[0] )->toBe( 25 );
	expect( GalaPage::pageIds( $ids, 28 ) )->toBe( range( 649, 656 ) );
	expect( GalaPage::pageIds( $ids, 29 ) )->toBe( array() );
} );

test( 'an unknown year, or a year without photos, has no gala page', function (): void {
	$galas = array( new GalaYear( 2025, 'H', array( 1, 2 ) ), new GalaYear( 2024, 'H', array() ) );

	expect( Data::pickGalaYear( $galas, 2025 ) )->toBe( $galas[0] );
	expect( Data::pickGalaYear( $galas, 2024 ) )->toBeNull();
	expect( Data::pickGalaYear( $galas, 1999 ) )->toBeNull();
} );

test( 'the page: dark hero, lazy images with a size, year heading, real paged links, lightbox data', function (): void {
	$pager = ArchiveRender::pagination( 2, 3, 'ink-komp-gala-fotos', GalaPage::PAGED_VAR );
	$html  = GalaPage::toHtml( 2025, array( ink_gala_photo( 'Onder' ), ink_gala_photo() ), $pager, '/kompetisies/' );

	expect( $html )->toContain( 'ink-band--dark' )->toContain( 'ink-heading-h1-index' );
	expect( $html )->toContain( 'Ink se Prestige Gala-aand 2025' );
	expect( $html )->toContain( 'ink-nav-link--footer" href="/kompetisies/"' );
	expect( substr_count( $html, 'class="ink-photo"' ) )->toBe( 2 );
	expect( substr_count( $html, 'loading="lazy"' ) )->toBe( 2 );
	expect( $html )->toContain( 'width="768" height="512"' );
	expect( $html )->toContain( 'alt="Onder"' );
	expect( $html )->toContain( 'data-ink-gala-fotos' )->toContain( 'data-ink-totaal="2"' )->toContain( 'Deel foto' );
	expect( $html )->not->toContain( '<h2' );
	expect( $html )->toContain( 'class="ink-komp-gala-fotos__vorige ink-pager__link" href="?bladsy=1"' );
	expect( $html )->toContain( 'class="ink-komp-gala-fotos__volgende ink-pager__link" href="?bladsy=3"' );
} );

test( 'a clip from an old Fotos Page stays reachable in the grid', function (): void {
	$html = GalaPage::toHtml( 2025, array( array( 'url' => '/v.mp4', 'width' => 0, 'height' => 0, 'caption' => '', 'video' => true ) ), '', '/kompetisies/' );

	expect( $html )->toContain( '<video class="ink-photo" src="/v.mp4" controls preload="none" playsinline></video>' );
	expect( $html )->not->toContain( 'data-ink-foto=' );
} );

test( 'sections (board KompetisieGala): headings over runs of photos; tiles carry their deep link and image URLs', function (): void {
	$photo  = static fn ( int $position, string $section ): array => ink_gala_photo() + array(
		'position' => $position,
		'section'  => $section,
		'link'     => GalaPage::photoUrl( '/kompetisies/gala/2025/', $position ),
		'large'    => '/groot.jpg',
		'full'     => '/vol.jpg',
	);
	$photos = array( $photo( 1, '' ), $photo( 2, 'Rooi tapyt' ), $photo( 3, 'Rooi tapyt' ), $photo( 4, 'Toesprake' ) );
	$html   = GalaPage::toHtml( 2025, $photos, '', '/kompetisies/', '', '14 November 2026', 30 );

	expect( substr_count( $html, 'class="ink-gala-afdeling"' ) )->toBe( 3 );
	expect( $html )->toContain( '<h2 class="ink-heading-h2-sub">Rooi tapyt</h2>' )->toContain( '<h2 class="ink-heading-h2-sub">Toesprake</h2>' );
	expect( $html )->toContain( 'id="foto-3" data-ink-foto="3" href="/groot.jpg"' );
	expect( $html )->toContain( 'data-ink-volledig="/vol.jpg"' )->toContain( 'data-ink-skakel="/kompetisies/gala/2025/#foto-3"' );
	expect( $html )->toContain( 'aria-label="Maak foto 3 groter"' );
	expect( $html )->toContain( '14 November 2026' )->toContain( 'data-ink-totaal="30"' );
} );

test( 'deep links point at the photo\'s own page; sections run from their first photo', function (): void {
	expect( GalaPage::photoUrl( '/g/', 1 ) )->toBe( '/g/#foto-1' );
	expect( GalaPage::photoUrl( '/g/', 24 ) )->toBe( '/g/#foto-24' );
	expect( GalaPage::photoUrl( '/g/', 25 ) )->toBe( '/g/?bladsy=2#foto-25' );

	$sections = array( array( 'naam' => 'Rooi tapyt', 'vanaf' => 2 ), array( 'naam' => 'Kuier', 'vanaf' => 5 ) );

	expect( Edition::sectionAt( $sections, 1 ) )->toBe( '' );
	expect( Edition::sectionAt( $sections, 2 ) )->toBe( 'Rooi tapyt' );
	expect( Edition::sectionAt( $sections, 4 ) )->toBe( 'Rooi tapyt' );
	expect( Edition::sectionAt( $sections, 99 ) )->toBe( 'Kuier' );
	expect( Edition::sectionAt( array(), 3 ) )->toBe( '' );

	$edition = new Edition(
		1,
		'x',
		array(
			'gala_fotos'     => '11,12,13,14,15',
			'gala_afdelings' => '[{"naam":"Kuier","vanaf":4},{"naam":"Rooi tapyt","vanaf":1},{"naam":"Te ver","vanaf":9},{"naam":"","vanaf":2},{"naam":"Dekor","vanaf":4}]',
		)
	);

	expect( $edition->galaSections() )->toBe( array( array( 'naam' => 'Rooi tapyt', 'vanaf' => 1 ), array( 'naam' => 'Dekor', 'vanaf' => 4 ) ) );
} );

test( 'tile sizes: the first of a long section is large, a portrait is tall', function (): void {
	expect( GalaPage::tileClass( 0, 5, 768, 512 ) )->toBe( 'ink-gala-foto--groot' );
	expect( GalaPage::tileClass( 0, 4, 768, 512 ) )->toBe( '' );
	expect( GalaPage::tileClass( 2, 5, 512, 768 ) )->toBe( 'ink-gala-foto--hoog' );
	expect( GalaPage::tileClass( 2, 5, 0, 0 ) )->toBe( '' );
	expect( array_column( GalaPage::groupBySection( array( array( 'section' => 'A' ), array( 'section' => 'A' ), array( 'section' => 'B' ), array( 'section' => 'A' ) ) ), 'section' ) )
		->toBe( array( 'A', 'B', 'A' ) );
} );

test( '/kompetisies/: five photos a year, then "Sien alles" only when there are more', function (): void {
	$six  = array_fill( 0, 6, array( 'url' => '/a.jpg', 'caption' => '' ) );
	$html = Gala::toHtml(
		null,
		array( new GalaYear( 2025, 'H', range( 1, 6 ) ), new GalaYear( 2024, 'H', range( 1, 5 ) ) ),
		array( 2025 => $six, 2024 => array_slice( $six, 0, 5 ) ),
		'https://x.test/'
	);

	expect( substr_count( $html, 'class="ink-photo"' ) )->toBe( 10 );
	expect( $html )->not->toContain( 'competitions-gala-past-photo-5' );
	expect( substr_count( $html, 'Sien alles' ) )->toBe( 1 );
	expect( $html )->toContain( 'class="ink-komp-gala__alles ink-link--ink" href="https://x.test/kompetisies/gala/2025/" data-audit-id="competitions-gala-past-all"' );
} );
