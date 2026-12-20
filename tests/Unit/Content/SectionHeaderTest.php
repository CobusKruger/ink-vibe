<?php
/**
 * Unit tests for the shared section header.
 *
 * Target: {@see \Ink\Content\SectionHeader}. Pure markup; escaping is mocked.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Content;

use Ink\Content\SectionHeader;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

it( 'renders the eyebrow, title and slide link', function (): void {
	$html = SectionHeader::html( array( 'eyebrow' => 'E', 'title' => 'T', 'link_label' => 'Meer', 'link_url' => '/x/' ) );

	expect( $html )->toContain( '<p class="ink-eyebrow">E</p>' )
		->and( $html )->toContain( 'ink-heading-h2-section' )
		->and( $html )->toContain( 'ink-link ink-link--slide' )
		->and( $html )->not->toContain( 'ink-section-header__sub' );
} );

it( 'adds a muted subtitle and marks the header', function (): void {
	$html = SectionHeader::html( array( 'title' => 'T', 'sub' => 'Onder' ) );

	expect( $html )->toContain( 'ink-section-header--sub' )
		->and( $html )->toContain( '<p class="ink-section-header__sub has-muted-text-color">Onder</p>' );
} );

it( 'turns the eyebrow into the kicker row with an icon, gold when asked', function (): void {
	$html = SectionHeader::html( array( 'eyebrow' => 'E', 'title' => 'T', 'icon' => '<svg></svg>', 'tone' => 'gold' ) );

	expect( $html )->toContain( '<p class="ink-eyebrow ink-eyebrow--kicker ink-eyebrow--gold"><svg></svg><span>E</span></p>' );
} );

it( 'drops the link when centred', function (): void {
	$html = SectionHeader::html( array( 'title' => 'T', 'align' => 'center', 'link_label' => 'Meer', 'link_url' => '/x/' ) );

	expect( $html )->toContain( 'ink-section-header--middel' )->and( $html )->not->toContain( '<a ' );
} );

it( 'leaves out an empty title instead of printing an empty heading', function (): void {
	expect( SectionHeader::html( array( 'eyebrow' => 'E', 'title' => '' ) ) )->not->toContain( '<h2' );
} );

it( 'sets the card-style eyebrow, the roomy variant and safe lengths', function (): void {
	$html = SectionHeader::html(
		array(
			'eyebrow'       => 'E',
			'title'         => 'T',
			'icon'          => '<svg></svg>',
			'tone'          => 'gold',
			'eyebrow_style' => 'card',
			'roomy'         => true,
			'gap'           => '24px',
			'max'           => '42rem',
		)
	);

	expect( $html )->toContain( '<div class="ink-section-header__kop"><svg></svg><span class="ink-eyebrow ink-eyebrow--card ink-eyebrow--gold">E</span></div>' )
		->and( $html )->toContain( 'ink-section-header--ruim' )
		->and( $html )->toContain( 'style="--ink-section-header-gap:24px;--ink-section-header-max:42rem;"' );
} );

it( 'ignores a length that is not a plain length', function (): void {
	expect( SectionHeader::html( array( 'title' => 'T', 'gap' => '1px;color:red' ) ) )->not->toContain( 'style=' );
} );

it( 'sets several subtitle paragraphs as separate paragraphs', function (): void {
	$html = SectionHeader::html( array( 'title' => 'T', 'sub' => array( 'Een.', ' ', 'Twee.' ) ) );

	expect( substr_count( $html, 'class="ink-section-header__sub' ) )->toBe( 2 )
		->and( $html )->toContain( '>Een.</p>' )
		->and( $html )->toContain( '>Twee.</p>' );
} );
