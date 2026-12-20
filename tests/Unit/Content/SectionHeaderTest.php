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
