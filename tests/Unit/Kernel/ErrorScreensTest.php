<?php
/**
 * Unit tests for INK's own "no access" and "link expired" screens (boards FoutGeenToegang, FoutSkakelVerval).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Kernel;

use Ink\Kernel\ErrorScreens;
use Ink\Kernel\SystemPages;

it( 'knows both screens as system pages with their own status line', function (): void {
	expect( SystemPages::PAGES )->toHaveKey( ErrorScreens::EXPIRED_SLUG )->toHaveKey( ErrorScreens::DENIED_SLUG )
		->and( ErrorScreens::path( ErrorScreens::EXPIRED_SLUG ) )->toBe( '/skakel-verval/' )
		->and( ErrorScreens::path( ErrorScreens::DENIED_SLUG ) )->toBe( '/geen-toegang/' )
		->and( ErrorScreens::statusFor( ErrorScreens::EXPIRED_SLUG ) )->toBe( 410 )
		->and( ErrorScreens::statusFor( ErrorScreens::DENIED_SLUG ) )->toBe( 403 )
		->and( ErrorScreens::statusFor( 'kontak' ) )->toBe( 0 );
} );

it( 'takes over only a visitor\'s form on admin-post.php, never wp-admin, AJAX or the CLI', function (): void {
	$admin = 'https://ink.test/wp-admin/';

	expect( ErrorScreens::isVisitorForm( '/wp-admin/admin-post.php', 'https://ink.test/mandjie/', $admin, false ) )->toBeTrue()
		->and( ErrorScreens::isVisitorForm( '/wp-admin/admin-post.php', '', $admin, false ) )->toBeTrue()
		->and( ErrorScreens::isVisitorForm( '/wp-admin/admin-post.php', 'https://ink.test/wp-admin/edit.php', $admin, false ) )->toBeFalse()
		->and( ErrorScreens::isVisitorForm( '/wp-admin/admin-ajax.php', '', $admin, false ) )->toBeFalse()
		->and( ErrorScreens::isVisitorForm( '/wp-admin/admin-post.php', '', $admin, true ) )->toBeFalse();
} );

it( 'has a template and a pattern for each screen, with the board copy', function (): void {
	$theme = dirname( __DIR__, 3 ) . '/wp-content/themes/ink-foundation';

	foreach ( array( 'geen-toegang' => 'Jy het nie toestemming om dit te sien nie, of dit bestaan nie meer nie.', 'skakel-verval' => 'Die skakel is ongeldig, reeds gebruik, of het verval. Vra asseblief ’n nuwe een.' ) as $slug => $notice ) {
		expect( $theme . '/templates/page-' . $slug . '.html' )->toBeFile();
		$pattern = (string) file_get_contents( $theme . '/patterns/fout-' . $slug . '.php' );
		expect( $pattern )->toContain( $notice )->toContain( 'ink-notice--fout' )->not->toContain( 'NEEDS HUMAN' );
	}
} );
