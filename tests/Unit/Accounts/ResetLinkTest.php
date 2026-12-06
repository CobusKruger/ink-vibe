<?php
/**
 * Unit tests for {@see \Ink\Accounts\ResetLink} and the Afrikaans reset / welcome mail (owner ruling D50, 2026-12-06).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Accounts;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Accounts\Registration;
use Ink\Accounts\ResetLink;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'home_url' )->alias( static fn ( string $p = '' ): string => 'https://ink.test' . $p );
	Functions\when( 'add_query_arg' )->alias(
		static fn ( array $args, string $url ): string => $url . '?' . http_build_query( $args )
	);
	Functions\when( 'wp_parse_url' )->alias( static fn ( string $url, int $component = -1 ): mixed => parse_url( $url, $component ) );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

test( 'a core reset link becomes the INK Herstel wagwoord address', function (): void {
	$url = ResetLink::fromCoreUrl( 'https://ink.test/wp-login.php?login=jan&action=rp&key=abC123' );

	expect( $url )->toBe( 'https://ink.test/herstel-wagwoord/?key=abC123&login=jan' )
		->and( $url )->not->toContain( 'wp-login' )
		->and( ResetLink::fromCoreUrl( 'https://ink.test/iets-anders/' ) )->toBe( '' )
		->and( ResetLink::cookieValue( 'jan', 'abC123' ) )->toBe( 'jan:abC123' );
} );

test( 'the mailed reset body is Afrikaans and never carries a wp-login.php address', function (): void {
	$body = ( new Registration() )->passwordResetMessage( "To reset your password visit:\r\n<https://ink.test/wp-login.php?login=jan&action=rp&key=abC123&wp_lang=en_US>\r\n" );

	expect( $body )->toContain( 'https://ink.test/herstel-wagwoord/?key=abC123&login=jan' )
		->and( $body )->not->toContain( 'wp-login' )
		->and( $body )->not->toContain( 'my-account' )
		->and( $body )->toContain( 'wagwoord' );
} );

test( 'register() hooks the WooCommerce new-customer event and the welcome letter is ON by default', function (): void {
	Functions\when( 'update_option' )->justReturn( true );
	Functions\when( 'get_option' )->justReturn( array() );

	$store  = new \Ink\Notifications\TemplateStore();
	$facade = new \ReflectionClass( \Ink\Notifications\Api::class );

	foreach ( array( 'store', 'notifier' ) as $prop ) {
		$facade->getProperty( $prop )->setValue( null, null );
	}

	\Ink\Notifications\Api::bootstrap( $store, new \Ink\Notifications\Notifier( $store ) );

	( new Registration() )->register();

	expect( has_action( 'woocommerce_created_customer', 'Ink\Accounts\Registration->onCustomerCreated()' ) )->not->toBeFalse()
		->and( $store->isEnabled( Registration::WELCOME_TEMPLATE_KEY ) )->toBeTrue()
		->and( $store->body( Registration::WELCOME_TEMPLATE_KEY ) )->toContain( '{skakel}' )->toContain( '{wagwoord}' );
} );

test( 'the welcome letter context carries the profile link and, when WooCommerce made the password, the set-password link', function (): void {
	$own = Registration::welcomeContext( 'Jan', 'https://ink.test/my-profiel/', '' );
	$gen = Registration::welcomeContext( 'Jan', 'https://ink.test/my-profiel/', 'https://ink.test/herstel-wagwoord/?key=k&login=jan' );

	expect( $own['wagwoord'] )->toBe( '' )
		->and( $own['skakel'] )->toBe( 'https://ink.test/my-profiel/' )
		->and( $gen['wagwoord'] )->toContain( '/herstel-wagwoord/?key=k' )->not->toContain( 'wp-login' );
} );
