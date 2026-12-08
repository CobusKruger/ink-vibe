<?php
/**
 * Unit tests for the system-Pages registry (first migration rehearsal fix).
 *
 * Target: {@see \Ink\Kernel\SystemPages}. The theme's page templates only render
 * when a Page exists at their slug; these tests pin the registry, the idempotent
 * ensure step and the guards, and assert that no theme template ships without a
 * Page (or a documented reason).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Kernel;

use Ink\Challenges\ResultsRoute;
use Ink\Content\PostTypes;
use Ink\Kernel\SystemPages;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( 'delete_post_meta' )->justReturn( true );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

function ink_test_page( int $id, string $status = 'publish', string $content = '', string $slug = 'x' ): \WP_Post {
	$p               = new \WP_Post();
	$p->ID           = $id;
	$p->post_status  = $status;
	$p->post_content = $content;
	$p->post_name    = $slug;
	$p->post_type    = 'page';

	return $p;
}

test( 'every page template in the theme has a system Page or a documented exclusion', function (): void {
	$templates = glob( dirname( __DIR__, 3 ) . '/wp-content/themes/ink-foundation/templates/page-*.html' );
	expect( $templates )->not->toBeEmpty();

	$known = array_merge( array_keys( SystemPages::PAGES ), SystemPages::MANAGED_ELSEWHERE, array_keys( SystemPages::EXCLUDED ) );

	foreach ( $templates as $file ) {
		$slug = substr( basename( $file, '.html' ), strlen( 'page-' ) );
		expect( $known )->toContain( $slug );
	}
} );

test( 'every template in the theme is accounted for: Page, post type, endpoint, core or exclusion (README §3.4)', function (): void {
	$templates = glob( dirname( __DIR__, 3 ) . '/wp-content/themes/ink-foundation/templates/*.html' );
	expect( $templates )->not->toBeEmpty();

	foreach ( $templates as $file ) {
		$name = basename( $file, '.html' );

		expect( SystemPages::routeOf( $name, PostTypes::all() ) )->not->toBeNull( "Nothing routes to templates/{$name}.html" );
	}
} );

test( 'routeOf names each route, and fails a template nothing routes to', function (): void {
	$types = PostTypes::all();

	expect( SystemPages::routeOf( 'page-kompetisies', $types ) )->toBe( 'page' )
		->and( SystemPages::routeOf( 'page-registreer', $types ) )->toBe( 'managed' )
		->and( SystemPages::routeOf( 'page-qa-bloks', $types ) )->toBe( 'excluded' )
		->and( SystemPages::routeOf( 'single-uitdaging', $types ) )->toBe( 'post-type' )
		->and( SystemPages::routeOf( 'archive-inkpols_uitgawe', $types ) )->toBe( 'post-type' )
		->and( SystemPages::routeOf( 'single-uitdaging-uitslae', $types ) )->toBe( 'endpoint' )
		->and( SystemPages::routeOf( 'front-page', $types ) )->toBe( 'core' )
		->and( SystemPages::routeOf( 'page-niemand', $types ) )->toBeNull()
		->and( SystemPages::routeOf( 'single-bestaan-nie', $types ) )->toBeNull()
		->and( SystemPages::routeOf( 'archive-bestaan-nie', $types ) )->toBeNull()
		->and( SystemPages::routeOf( 'iets-anders', $types ) )->toBeNull();
} );

test( 'the registered endpoint view is the one the route class serves', function (): void {
	expect( SystemPages::ENDPOINT_TEMPLATES[ ResultsRoute::TEMPLATE ] )->toBe( ResultsRoute::ENDPOINT );
} );

test( 'the registry has no slug that is both a system Page and excluded', function (): void {
	expect( array_intersect( array_keys( SystemPages::PAGES ), array_keys( SystemPages::EXCLUDED ), SystemPages::MANAGED_ELSEWHERE ) )->toBe( array() );
} );

test( 'ensure creates a missing Page empty, published and flagged', function (): void {
	Functions\when( 'get_page_by_path' )->alias( fn ( string $slug ) => 'skryf' === $slug ? null : ink_test_page( 7, 'publish', '', $slug ) );
	Functions\when( 'get_post_meta' )->alias( fn ( int $id, string $key ) => SystemPages::META === $key ? '1' : '' );
	Functions\when( 'is_wp_error' )->justReturn( false );

	$inserted = array();
	Functions\when( 'wp_insert_post' )->alias(
		function ( array $a ) use ( &$inserted ): int {
			$inserted[] = $a;
			return 99;
		}
	);
	Functions\expect( 'wp_update_post' )->never();

	$r = SystemPages::ensure();

	expect( $r['created'] )->toBe( array( 'skryf' ) )
		->and( $r['failed'] )->toBe( array() )
		->and( $inserted )->toHaveCount( 1 )
		->and( $inserted[0]['post_name'] )->toBe( 'skryf' )
		->and( $inserted[0]['post_type'] )->toBe( 'page' )
		->and( $inserted[0]['post_status'] )->toBe( 'publish' )
		->and( $inserted[0]['post_content'] )->toBe( '' )
		->and( $inserted[0]['meta_input'] )->toBe( array( SystemPages::META => 1 ) );
} );

test( 'ensure is a no-op when every Page exists and is flagged', function (): void {
	Functions\when( 'get_page_by_path' )->alias( fn ( string $slug ) => ink_test_page( 7, 'publish', '', $slug ) );
	Functions\when( 'get_post_meta' )->alias( fn ( int $id, string $key ) => SystemPages::META === $key ? '1' : '' );
	Functions\expect( 'wp_insert_post' )->never();
	Functions\expect( 'wp_update_post' )->never();
	Functions\expect( 'update_post_meta' )->never();

	$r = SystemPages::ensure();

	expect( $r['created'] )->toBe( array() )
		->and( $r['repaired'] )->toBe( array() )
		->and( $r['existing'] )->toHaveCount( count( SystemPages::PAGES ) );
} );

test( 'ensure empties a legacy UPME login shortcode and republishes a trashed Page', function (): void {
	Functions\when( 'get_page_by_path' )->alias(
		function ( string $slug ) {
			return match ( $slug ) {
				'meld-aan' => ink_test_page( 510, 'publish', '[upme_login]', $slug ),
				'skryf'    => ink_test_page( 11, 'trash', '', $slug ),
				default    => ink_test_page( 7, 'publish', '', $slug ),
			};
		}
	);
	Functions\when( 'get_post_meta' )->alias( fn ( int $id, string $key ) => SystemPages::META === $key ? '1' : '' );

	$updates = array();
	Functions\when( 'wp_update_post' )->alias(
		function ( array $a ) use ( &$updates ): int {
			$updates[ $a['ID'] ] = $a;
			return $a['ID'];
		}
	);

	$r = SystemPages::ensure();

	expect( $r['repaired'] )->toBe( array( 'meld-aan', 'skryf' ) )
		->and( $updates[510] )->toBe( array( 'ID' => 510, 'post_content' => '' ) )
		->and( $updates[11] )->toBe( array( 'ID' => 11, 'post_status' => 'publish' ) );
} );

test( 'ensure leaves real content on an existing Page alone', function (): void {
	Functions\when( 'get_page_by_path' )->alias( fn ( string $slug ) => ink_test_page( 7, 'publish', 'kompetisies' === $slug ? '' : '<p>Hallo</p>', $slug ) );
	Functions\when( 'get_post_meta' )->alias( fn ( int $id, string $key ) => SystemPages::META === $key ? '1' : '' );
	Functions\expect( 'wp_update_post' )->never();

	expect( SystemPages::ensure()['repaired'] )->toBe( array() );
} );

test( 'ensure adopts Page 59192: empties its body and its Simple CSS meta, and is idempotent', function (): void {
	$legacy = '<p>LET WEL ...</p>';

	Functions\when( 'get_page_by_path' )->alias(
		function ( string $slug ) use ( &$legacy ) {
			return ink_test_page( 'kompetisies' === $slug ? 59192 : 7, 'publish', 'kompetisies' === $slug ? $legacy : '', $slug );
		}
	);

	$css = 'body{}';
	Functions\when( 'get_post_meta' )->alias(
		function ( int $id, string $key ) use ( &$css ) {
			return '_simple_css' === $key ? ( 59192 === $id ? $css : '' ) : '1';
		}
	);
	Functions\when( 'delete_post_meta' )->alias(
		function ( int $id, string $key ) use ( &$css ): bool {
			expect( $id )->toBe( 59192 );
			expect( $key )->toBe( '_simple_css' );
			$css = '';
			return true;
		}
	);

	$updates = array();
	Functions\when( 'wp_update_post' )->alias(
		function ( array $a ) use ( &$updates, &$legacy ): int {
			$updates[] = $a;
			$legacy    = '';
			return $a['ID'];
		}
	);

	expect( SystemPages::ensure()['repaired'] )->toBe( array( 'kompetisies' ) )
		->and( $updates )->toBe( array( array( 'ID' => 59192, 'post_content' => '' ) ) )
		->and( $css )->toBe( '' );

	// Second run: nothing left to do.
	$updates = array();
	expect( SystemPages::ensure()['repaired'] )->toBe( array() )
		->and( $updates )->toBe( array() );
} );

test( 'kompetisies is a system Page, so the template guard and the deletion guard cover it', function (): void {
	expect( SystemPages::PAGES )->toHaveKey( 'kompetisies' )
		->and( SystemPages::EMPTY_BODY )->toBe( array( 'kompetisies' ) );
} );

test( 'ensure reports a failed insert', function (): void {
	Functions\when( 'get_page_by_path' )->justReturn( null );
	Functions\when( 'is_wp_error' )->justReturn( true );
	Functions\when( 'wp_insert_post' )->justReturn( 0 );

	expect( SystemPages::ensure()['failed'] )->toHaveCount( count( SystemPages::PAGES ) );
} );

test( 'ensureIfStale skips once the registry version is applied', function (): void {
	Functions\when( 'get_option' )->justReturn( SystemPages::version() );
	Functions\expect( 'get_page_by_path' )->never();

	SystemPages::ensureIfStale();
} );

test( 'ensureIfStale records the version only when nothing failed', function (): void {
	Functions\when( 'get_option' )->justReturn( 'old' );
	Functions\when( 'get_page_by_path' )->alias( fn ( string $slug ) => ink_test_page( 7, 'publish', '', $slug ) );
	Functions\when( 'get_post_meta' )->alias( fn ( int $id, string $key ) => SystemPages::META === $key ? '1' : '' );
	Functions\expect( 'update_option' )->once()->with( SystemPages::VERSION_OPTION, SystemPages::version() );

	SystemPages::ensureIfStale();
} );

test( 'a system Page cannot be deleted, other posts can', function (): void {
	Functions\when( 'get_post_meta' )->alias( fn ( int $id ) => 5 === $id ? '1' : '' );

	expect( SystemPages::protectDeletion( array( 'delete_pages' ), 'delete_post', 1, array( 5 ) ) )->toBe( array( 'do_not_allow' ) )
		->and( SystemPages::protectDeletion( array( 'delete_pages' ), 'delete_post', 1, array( 6 ) ) )->toBe( array( 'delete_pages' ) )
		->and( SystemPages::protectDeletion( array( 'edit_pages' ), 'edit_post', 1, array( 5 ) ) )->toBe( array( 'edit_pages' ) );
} );

test( 'a system Page keeps its slug on edit', function (): void {
	Functions\when( 'get_post_meta' )->justReturn( '1' );
	Functions\when( 'get_post' )->justReturn( ink_test_page( 5, 'publish', '', 'skryf' ) );

	$out = SystemPages::keepSlug( array( 'post_type' => 'page', 'post_name' => 'iets-anders' ), array( 'ID' => 5 ) );

	expect( $out['post_name'] )->toBe( 'skryf' );
} );

test( 'keepSlug ignores new posts and unflagged Pages', function (): void {
	Functions\when( 'get_post_meta' )->justReturn( '' );
	$in = array( 'post_type' => 'page', 'post_name' => 'nuut' );

	expect( SystemPages::keepSlug( $in, array( 'ID' => 0 ) ) )->toBe( $in )
		->and( SystemPages::keepSlug( $in, array( 'ID' => 9 ) ) )->toBe( $in );
} );

test( 'Herstel wagwoord and Staak kennisgewings are system Pages, and the old lost-password slug is a rename', function (): void {
	expect( SystemPages::PAGES )->toHaveKey( 'herstel-wagwoord' )
		->and( SystemPages::PAGES )->toHaveKey( 'staak-kennisgewings' )
		->and( SystemPages::PAGES )->not->toHaveKey( 'wagwoord-herstel' )
		->and( SystemPages::RENAMED )->toBe( array( 'wagwoord-herstel' => 'herstel-wagwoord', 'teken-in' => 'meld-aan', 'onboarding' => 'welkom' ) );
} );
