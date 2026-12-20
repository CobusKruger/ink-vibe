<?php
/**
 * Unit tests for the home featured-bydraes stream (Story 19.4, §6).
 *
 * Target: {@see \Ink\Discovery\FeaturedStream} — the `ink/uitgesoekte-bydraes` block.
 * We test the INK-owned OUTCOMES: the pure {@see FeaturedStream::queryArgs()} (the
 * newest-first bydrae args we build) and {@see FeaturedStream::toHtml()} (the section
 * markup we emit — asymmetric grid, cards, ink-core-owned read-time + counts, and its
 * graceful full-collapse). The thin impure render()/stream() touch WP_Query + meta and
 * are exercised by the integration suite. Brain-Monkey-mocked — no WordPress/DB.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Discovery;

use Ink\Discovery\FeaturedStream;
use Ink\Content\PostTypes;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
	ink_reset_guard_spies(); // seed `init` as fired so Terms::label() resolves quietly.
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'home_url' )->returnArg( 1 );
	Functions\when( '_n' )->alias(
		static fn ( string $single, string $plural, int $number ): string => 1 === $number ? $single : $plural
	);
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * A fully-computed card row (as resolveStream() would produce).
 *
 * @param array<string, mixed> $overrides Field overrides.
 * @return array<string, mixed>
 */
function ink_featured_item( array $overrides = array() ): array {
	return array_merge(
		array(
			'title'          => 'Fluister in die tuin',
			'url'            => 'https://ink.test/storie/fluister',
			'category'      => 'Kortverhaal',
			'read_minutes'   => 8,
			'excerpt'        => 'Sy het die briewe onder die rose gevind.',
			'author'         => 'Elena Vasquez',
			'avatar_url'     => 'https://ink.test/avatar/elena.jpg',
			'hart_count'     => 342,
			'response_count' => 12,
		),
		$overrides
	);
}

test( 'the block name + seam + size constants are the single-source values', function (): void {
	expect( FeaturedStream::BLOCK )->toBe( 'ink/uitgesoekte-bydraes' );
	expect( FeaturedStream::DATA_FILTER )->toBe( 'ink_home_featured_stream' );
	expect( FeaturedStream::MAX_ITEMS )->toBe( 8 );
} );

// --- queryArgs(): newest published bydraes, bounded ---

test( 'queryArgs targets published readable bydraes newest-first, bounded to the given limit', function (): void {
	$args = FeaturedStream::queryArgs( 4 );

	expect( $args['post_type'] )->toBe( PostTypes::readableTypes() );
	expect( $args['post_type'] )->toContain( PostTypes::GEDIG, PostTypes::STORIE, PostTypes::ARTIKEL );
	expect( $args['post_type'] )->not->toContain( PostTypes::SKRYFWERK );
	expect( $args['post_status'] )->toBe( 'publish' );
	expect( $args['posts_per_page'] )->toBe( 4 );
	expect( $args['orderby'] )->toBe( 'date' );
	expect( $args['order'] )->toBe( 'DESC' );
	expect( $args['no_found_rows'] )->toBeTrue();
} );

test( 'queryArgs never fetches an unbounded (-1) or zero-sized page', function (): void {
	expect( FeaturedStream::queryArgs( 0 )['posts_per_page'] )->toBe( 1 );
	expect( FeaturedStream::queryArgs( -5 )['posts_per_page'] )->toBe( 1 );
} );

// --- toHtml(): collapses entirely when the feed is empty ---

test( 'toHtml COLLAPSES the WHOLE section (header included) when the feed is empty', function (): void {
	expect( FeaturedStream::toHtml( array() ) )->toBe( '' );
} );

test( 'toHtml COLLAPSES when no item has a title (never an orphan header)', function (): void {
	$html = FeaturedStream::toHtml(
		array(
			array( 'title' => '   ' ),
			array( 'url' => 'https://ink.test/x' ),
		)
	);

	expect( $html )->toBe( '' );
} );

// --- toHtml(): the section header (§6) ---

test( 'toHtml renders the eyebrow + serif title + focusable "Sien alle skrywes" link', function (): void {
	$html = FeaturedStream::toHtml( array( ink_featured_item() ) );

	// UPPERCASE terracotta eyebrow (authored copy) + the serif h2 title.
	expect( $html )->toContain( 'Die redakteur se keuse' );
	expect( $html )->toContain( '<h2 class="ink-section-header__titel ink-heading-h2-section"' );
	expect( $html )->toContain( 'In die kollig' );

	// "Sien alle skrywes" link to the Ontdek hub, underline-slide, real href (no #).
	expect( $html )->toContain( 'Sien alle skrywes' );
	expect( $html )->toContain( 'href="/ontdek"' );
	expect( $html )->toContain( 'ink-section-header__skakel' );
	expect( $html )->not->toContain( 'href="#"' );

	// The section is labelled with its title (a11y).
	expect( $html )->toContain( 'aria-label="In die kollig"' );

	// No placeholder copy ever reaches output.
	expect( $html )->not->toContain( 'Titel van die werk' );
	expect( $html )->not->toContain( '[skrywer]' );
} );

// --- toHtml(): two columns throughout, no spanning card; "Leer verder" under the grid ---

test( 'toHtml has no spanning card: every card is standard, and the grid is followed by "Leer verder" to Opleiding', function (): void {
	$html = FeaturedStream::toHtml(
		array(
			ink_featured_item( array( 'title' => 'Eerste' ) ),
			ink_featured_item( array( 'title' => 'Tweede' ) ),
		)
	);

	expect( $html )->toContain( 'ink-uitgesoekte-bydraes__rooster' );
	expect( $html )->not->toContain( '--uitgesoek' );
	expect( substr_count( $html, '<li class="ink-card ink-work-card"' ) )->toBe( 2 );
	expect( $html )->toContain( 'Leer verder' )->toContain( 'href="/opleiding/"' );
	expect( strpos( $html, 'Leer verder' ) )->toBeGreaterThan( strpos( $html, 'Tweede' ) );
} );

// --- toHtml(): card content (§6) ---

test( 'toHtml renders the shared work card: pill, read-time, title link, excerpt, avatar (alt) + author', function (): void {
	$html = FeaturedStream::toHtml( array( ink_featured_item() ) );

	// Category pill.
	expect( $html )->toContain( 'ink-work-card__genre ink-pill' );
	expect( $html )->toContain( 'Kortverhaal' );

	// Read-time (ink-core-computed) — "8 min" with a Clock icon.
	expect( $html )->toContain( 'ink-work-card__leestyd' );
	expect( $html )->toContain( '8 min' );

	// The title is the work card's link to the work. The first card keeps the featured-lead
	// fidelity-audit join key.
	expect( $html )->toContain( '<a class="ink-work-card__titel ink-heading-h3-card" data-audit-id="featured-lead-title" href="https://ink.test/storie/fluister">Fluister in die tuin</a>' );

	// Excerpt.
	expect( $html )->toContain( 'Sy het die briewe' );

	// Avatar 32px with alt = author name (never empty a11y), + author name.
	expect( $html )->toContain( 'src="https://ink.test/avatar/elena.jpg"' );
	expect( $html )->toContain( 'alt="Elena Vasquez"' );
	expect( $html )->toContain( 'width="32" height="32"' );
	expect( $html )->toContain( 'Elena Vasquez' );
} );

test( 'the category pill carries the genre tone keyed on the POST TYPE, not the visible label', function (): void {
	// The visible pill text is a free-text genre term ("Kortverhaal"), so the
	// tone must come from `category_slug` (the post type): sage / slate blue / dusty plum.
	$tones = array(
		'gedig'   => 'ink-tone-gedigte',
		'storie'  => 'ink-tone-stories',
		'artikel' => 'ink-tone-artikels',
	);

	foreach ( $tones as $type => $tone ) {
		$html = FeaturedStream::toHtml( array( ink_featured_item( array( 'category_slug' => $type ) ) ) );

		expect( $html )->toContain( 'ink-work-card__genre ink-pill ' . $tone );
	}

	// An unknown / absent type degrades to the neutral muted tone, never a class built from unvalidated input.
	$unknown = FeaturedStream::toHtml( array( ink_featured_item( array( 'category_slug' => 'skryfwerk' ) ) ) );
	expect( $unknown )->toContain( 'ink-work-card__genre ink-pill ink-tone-muted' );

	$absent = FeaturedStream::toHtml( array( ink_featured_item() ) );
	expect( $absent )->toContain( 'ink-work-card__genre ink-pill ink-tone-muted' );
} );

// --- toHtml(): graceful sub-part omission (non-vacuous) ---

test( 'toHtml omits the read-time gracefully when a body is empty (0 min → no "0 min")', function (): void {
	$html = FeaturedStream::toHtml( array( ink_featured_item( array( 'read_minutes' => 0 ) ) ) );

	// Non-vacuous: the card still renders...
	expect( $html )->toContain( 'ink-work-card' );
	expect( $html )->toContain( 'Fluister in die tuin' );

	// ...but no read-time chip / "0 min" surfaces.
	expect( $html )->not->toContain( 'ink-work-card__leestyd' );
	expect( $html )->not->toContain( '0 min' );
} );

test( 'toHtml omits the avatar gracefully when there is none (no empty img)', function (): void {
	$html = FeaturedStream::toHtml( array( ink_featured_item( array( 'avatar_url' => '' ) ) ) );

	// Non-vacuous: the author name still renders...
	expect( $html )->toContain( 'Elena Vasquez' );

	// ...but no orphan <img> with an empty src.
	expect( $html )->not->toContain( 'ink-work-card__foto' );
	expect( $html )->not->toContain( 'src=""' );
} );

test( 'a card shows the post date under the author name (ink-datum-stapel), when the row has one', function (): void {
	$with = FeaturedStream::toHtml(
		array(
			ink_featured_item(
				array(
					'author_url' => 'https://ink.test/lede/elena/',
					'date_iso'   => '2026-11-14',
					'date_label' => '14 Nov 2026',
				)
			),
		)
	);

	expect( $with )->toContain( '<span class="ink-datum-stapel"><a class="ink-work-card__outeur"' )
		->toContain( '<time datetime="2026-11-14"' )
		->toContain( '>14 Nov 2026</time></span>' );

	expect( FeaturedStream::toHtml( array( ink_featured_item() ) ) )->not->toContain( 'ink-datum-stapel' );
} );
