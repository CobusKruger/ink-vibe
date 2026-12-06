<?php
/**
 * Unit tests for the shared work card.
 *
 * Target: {@see \Ink\Content\WorkCard}: the text-only card (pill, reading time, title, excerpt,
 * author footer), its optional parts and the reading-time helper. Brain-Monkey-mocked.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Content;

use Ink\Content\WorkCard;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
	Functions\when( '_n' )->alias( static fn ( string $s, string $p, int $n ): string => 1 === $n ? $s : $p );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

test( 'a card shows the genre pill in its tone, reading time, linked title, excerpt, linked author and Lees', function (): void {
	$html = WorkCard::html(
		array(
			'title'        => 'Reën',
			'permalink'    => '/gedig/reen/',
			'genre'        => 'Gedig',
			'type'         => 'gedig',
			'read_minutes' => 3,
			'excerpt'      => 'Kort.',
			'author'       => 'Anna',
			'author_url'   => '/skrywer/anna/',
		)
	);

	expect( $html )->toContain( 'ink-work-card__genre ink-pill ink-tone-gedigte' )
		->and( $html )->toContain( '3 min' )
		->and( $html )->toContain( '<a class="ink-work-card__titel ink-heading-h3-card" href="/gedig/reen/">Reën</a>' )
		->and( $html )->toContain( 'Kort.' )
		->and( $html )->toContain( '<a class="ink-work-card__outeur" href="/skrywer/anna/">Anna</a>' )
		->and( $html )->toContain( 'ink-work-card__lees' )
		->and( $html )->not->toContain( '<img' );
} );

test( 'a tone overrides the type tone; no genre, minutes, date or excerpt renders none of those parts', function (): void {
	$tone = WorkCard::html( array( 'title' => 'A', 'permalink' => '/a/', 'genre' => 'Poësie', 'type' => 'gedig', 'tone' => 'ink-tone-accent' ) );
	expect( $tone )->toContain( 'ink-pill ink-tone-accent' )->and( $tone )->not->toContain( 'ink-tone-gedigte' );

	$bare = WorkCard::html( array( 'title' => 'A', 'permalink' => '/a/' ) );
	expect( $bare )->not->toContain( 'ink-work-card__meta' )
		->and( $bare )->not->toContain( 'ink-work-card__uittreksel' )
		->and( $bare )->not->toContain( 'min' );
} );

test( 'without a permalink the title is plain text and there is no Lees link', function (): void {
	$html = WorkCard::html( array( 'title' => 'Wenner', 'author' => 'Piet' ) );

	expect( $html )->toContain( '<span class="ink-work-card__titel ink-heading-h3-card">Wenner</span>' )
		->and( $html )->not->toContain( 'ink-work-card__lees' )
		->and( $html )->toContain( '<span class="ink-work-card__outeur">Piet</span>' );
} );

test( 'the writer\'s own actions go in a row under the footer, and the date shows in the meta row', function (): void {
	$html = WorkCard::html( array( 'title' => 'A', 'permalink' => '/a/', 'date' => '3 Sep 2026', 'actions_html' => '<button>Pin</button>' ) );

	expect( $html )->toContain( 'ink-work-card__datum ink-meta' )
		->and( $html )->toContain( '<div class="ink-work-card__aksies"><button>Pin</button></div>' );
} );

test( 'reading time is words at 200 a minute, rounded up, 0 for an empty body', function (): void {
	expect( WorkCard::minutesFromText( '' ) )->toBe( 0 )
		->and( WorkCard::minutesFromText( 'een twee' ) )->toBe( 1 )
		->and( WorkCard::minutesFromText( implode( ' ', array_fill( 0, 201, 'woord' ) ) ) )->toBe( 2 );
} );

test( 'author_date stacks a time under the author name; without an author it shows nothing', function (): void {
	$html = WorkCard::html(
		array(
			'title'           => 'Reën',
			'author'          => 'Anna',
			'author_date'     => '6 Feb 2021',
			'author_date_iso' => '2021-02-06',
		)
	);

	expect( $html )->toContain( '<span class="ink-datum-stapel"><span class="ink-work-card__outeur">Anna</span><time datetime="2021-02-06">6 Feb 2021</time></span>' );
	expect( WorkCard::html( array( 'title' => 'Reën', 'author_date' => '6 Feb 2021' ) ) )->not->toContain( 'ink-datum-stapel' );
	expect( WorkCard::html( array( 'title' => 'Reën', 'author' => 'Anna' ) ) )->not->toContain( '<time' );
} );
