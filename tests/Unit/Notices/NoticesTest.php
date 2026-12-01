<?php
/**
 * Unit tests for the notices module (worklist 2026-12, section 4).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Notices;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Notices\Banner;
use Ink\Notices\Module;
use Ink\Notices\NoticePage;
use Ink\Notices\Notices;
use Ink\Notices\ResultsNotice;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\stubs(
		array(
			'esc_html'     => static fn ( $s ) => htmlspecialchars( (string) $s ),
			'esc_attr'     => static fn ( $s ) => htmlspecialchars( (string) $s ),
			'esc_url'      => static fn ( $s ) => (string) $s,
			'esc_html__'   => static fn ( $s ) => (string) $s,
			'__'           => static fn ( $s ) => (string) $s,
		)
	);
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

test( 'shortDate gives the short Afrikaans form', function (): void {
	expect( Notices::shortDate( '2026-11-14 09:30:00' ) )->toBe( '14 Nov 2026' );
	expect( Notices::shortDate( '2026-03-02' ) )->toBe( '2 Mrt 2026' );
	expect( Notices::shortDate( '2026-12-31 00:00:00' ) )->toBe( '31 Des 2026' );
	expect( Notices::shortDate( 'nonsense' ) )->toBe( '' );
	expect( Notices::shortDate( '0000-00-00 00:00:00' ) )->toBe( '' );
} );

test( 'a notice with a destination leads there, one without opens its own page', function (): void {
	expect( Notices::linkFor( 'https://ink.test/uitslae/', 'https://ink.test/kennisgewing/x/' ) )->toBe( 'https://ink.test/uitslae/' );
	expect( Notices::linkFor( '  ', 'https://ink.test/kennisgewing/x/' ) )->toBe( 'https://ink.test/kennisgewing/x/' );

	$view = Notices::view( 5, 'Titel', 'Opsomming', '', 'https://ink.test/kennisgewing/x/', '2026-11-14 10:00:00' );
	expect( $view['url'] )->toBe( 'https://ink.test/kennisgewing/x/' );
	expect( $view['date_short'] )->toBe( '14 Nov 2026' );
} );

test( 'the banner shows the eyebrow with the date, the title and the link text', function (): void {
	$html = Banner::toHtml( 'https://ink.test/x/', 'Nuwe reëls', '14 Nov 2026' );

	expect( $html )->toContain( 'Kennisgewing · 14 Nov 2026' );
	expect( $html )->toContain( 'Nuwe reëls' );
	expect( $html )->toContain( 'Lees die kennisgewing' );
	expect( $html )->toContain( 'href="https://ink.test/x/"' );
} );

test( 'the banner is hidden when there are no notices', function (): void {
	Functions\when( 'get_posts' )->justReturn( array() );

	expect( Banner::render() )->toBe( '' );
} );

test( 'the banner shows the newest notice, linking to its destination', function (): void {
	$post            = new \stdClass();
	$post->ID        = 9;
	$post->post_date = '2026-11-14 08:00:00';

	Functions\when( 'get_posts' )->justReturn( array( $post ) );
	Functions\when( 'get_the_title' )->justReturn( 'Uitslae' );
	Functions\when( 'get_permalink' )->justReturn( 'https://ink.test/kennisgewing/uitslae/' );
	Functions\when( 'get_post_meta' )->alias(
		static fn ( int $id, string $key ) => 'ink_kennisgewing_skakel' === $key ? 'https://ink.test/uitdaging/x/uitslae/' : ''
	);

	$html = Banner::render();

	expect( $html )->toContain( 'href="https://ink.test/uitdaging/x/uitslae/"' );
	expect( $html )->toContain( 'Kennisgewing · 14 Nov 2026' );
} );

test( 'the notice page has the hero, the body and the earlier notices', function (): void {
	$html = NoticePage::toHtml(
		array( 'title' => 'Titel', 'summary' => 'Kort', 'date_short' => '14 Nov 2026' ),
		'<p>Liggaam</p>',
		array( array( 'title' => 'Ouer', 'url' => 'https://ink.test/ouer/', 'date_short' => '1 Okt 2026' ) )
	);

	expect( $html )->toContain( 'Kennisgewing · 14 Nov 2026' );
	expect( $html )->toContain( '<h1' );
	expect( $html )->toContain( 'Kort' );
	expect( $html )->toContain( '<p>Liggaam</p>' );
	expect( $html )->toContain( 'Vorige kennisgewings' );
	expect( $html )->toContain( 'href="https://ink.test/ouer/"' );
	expect( $html )->toContain( '1 Okt 2026' );
} );

test( 'the notice page leaves the list out when there are no earlier notices', function (): void {
	$html = NoticePage::toHtml( array( 'title' => 'Titel', 'summary' => '', 'date_short' => '' ), '', array() );

	expect( $html )->not->toContain( 'Vorige kennisgewings' );
	expect( $html )->not->toContain( 'kennisgewing-lede' );
} );

test( 'a results announcement creates a notice pointing at the results page, once per round', function (): void {
	Functions\when( 'get_permalink' )->justReturn( 'https://ink.test/uitdaging/okt/' );
	Functions\when( 'is_wp_error' )->justReturn( false );
	Functions\when( 'get_posts' )->justReturn( array() );
	$meta = array();
	Functions\when( 'update_post_meta' )->alias(
		static function ( int $id, string $key, $value ) use ( &$meta ): bool {
			$meta[ $key ] = $value;
			return true;
		}
	);
	$inserted = null;
	Functions\when( 'wp_insert_post' )->alias(
		static function ( array $args ) use ( &$inserted ): int {
			$inserted = $args;
			return 77;
		}
	);

	$id = ( new ResultsNotice() )->onAnnounced( 12, 3, 'Wenners: Oktober 2026 — Reën' );

	expect( $id )->toBe( 77 );
	expect( $inserted['post_type'] )->toBe( 'kennisgewing' );
	expect( $inserted['post_status'] )->toBe( 'publish' );
	expect( $meta['ink_kennisgewing_skakel'] )->toBe( 'https://ink.test/uitdaging/okt/uitslae/' );
	expect( $meta['ink_kennisgewing_uitdaging'] )->toBe( 3 );
} );

test( 'a round that already has a notice gets no second one', function (): void {
	Functions\when( 'get_posts' )->justReturn( array( 40 ) );
	Functions\expect( 'wp_insert_post' )->never();

	expect( ( new ResultsNotice() )->onAnnounced( 12, 3, 'Wenners' ) )->toBe( 0 );
} );

test( 'the module registers the banner block, the page block and the results hook', function (): void {
	$registered = array();
	$hooks      = array();

	Functions\when( 'register_block_type' )->alias(
		static function ( string $name ) use ( &$registered ): bool {
			$registered[] = $name;
			return true;
		}
	);
	Functions\when( 'add_action' )->alias(
		static function ( string $hook ) use ( &$hooks ): bool {
			$hooks[] = $hook;
			return true;
		}
	);

	( new Module() )->register();

	expect( $registered )->toContain( Banner::BLOCK );
	expect( $registered )->toContain( NoticePage::BLOCK );
	expect( $hooks )->toContain( ResultsNotice::HOOK );
	expect( $hooks )->toContain( 'template_redirect' );
} );
