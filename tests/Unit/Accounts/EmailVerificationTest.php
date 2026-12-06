<?php
/**
 * Unit tests for e-mail verification of self-registered accounts (owner ruling D1, 2026-12-05).
 *
 * Target: {@see \Ink\Accounts\EmailVerification}.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Accounts;

use Ink\Accounts\EmailVerification;
use Brain\Monkey;
use Brain\Monkey\Functions;
use WP_Error;
use WP_User;

const INK_EV_NOW = 1_800_000_000;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\stubTranslationFunctions();
	Functions\stubEscapeFunctions();
	Functions\when( 'home_url' )->alias( static fn ( string $path = '' ): string => 'https://ink.test' . $path );
	Functions\when( 'add_query_arg' )->alias(
		static function ( string $key, string $value, string $url ): string {
			$separator = false === strpos( $url, '?' ) ? '?' : '&';
			return $url . $separator . $key . '=' . $value;
		}
	);
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->alias( static fn ( string $v ): string => trim( strip_tags( $v ) ) );
	Functions\when( 'absint' )->alias( static fn ( $v ): int => abs( (int) $v ) );
} );

afterEach( function (): void {
	unset( $_GET[ EmailVerification::ARG_KEY ], $_GET[ EmailVerification::ARG_USER ], $_POST['log'] );
	Monkey\tearDown();
} );

/**
 * A testable instance: no exit, a fixed clock, and sendLink() recorded instead of mailed.
 *
 * @param bool $real_send Whether sendLink() runs for real.
 */
function ink_ev_testable( bool $real_send = false ): EmailVerification {
	return new class( $real_send ) extends EmailVerification {
		public bool $halted = false;

		/** @var list<int> */
		public array $sent = array();

		public function __construct( private bool $realSend ) {}

		protected function halt(): void {
			$this->halted = true;
		}

		protected function now(): int {
			return INK_EV_NOW;
		}

		protected function sendLink( int $user_id ): bool {
			$this->sent[] = $user_id;
			return $this->realSend ? parent::sendLink( $user_id ) : true;
		}
	};
}

/**
 * Stub the unverified flag for given accounts.
 *
 * @param array<int, string> $token_by_user Stored token record per unverified account.
 */
function ink_ev_meta( array $token_by_user ): void {
	Functions\when( 'get_user_meta' )->alias(
		static function ( int $id, string $key ) use ( $token_by_user ) {
			if ( EmailVerification::META_UNVERIFIED === $key ) {
				return isset( $token_by_user[ $id ] ) ? '1' : '';
			}
			if ( EmailVerification::META_TOKEN === $key ) {
				return $token_by_user[ $id ] ?? '';
			}
			return '';
		}
	);
}

// --- token ---

test( 'a token record stores the expiry and a hash, never the key', function (): void {
	$record = EmailVerification::tokenRecord( 'geheimsleutel', 100 );

	expect( $record )->toStartWith( '100:' )
		->and( $record )->not->toContain( 'geheimsleutel' );
} );

test( 'a key matches its own record until it expires', function (): void {
	$record = EmailVerification::tokenRecord( 'sleutel', INK_EV_NOW + 10 );

	expect( EmailVerification::tokenMatches( $record, 'sleutel', INK_EV_NOW ) )->toBeTrue()
		->and( EmailVerification::tokenMatches( $record, 'ander', INK_EV_NOW ) )->toBeFalse()
		->and( EmailVerification::tokenMatches( $record, 'sleutel', INK_EV_NOW + 11 ) )->toBeFalse()
		->and( EmailVerification::tokenMatches( '', 'sleutel', INK_EV_NOW ) )->toBeFalse()
		->and( EmailVerification::tokenMatches( 'garbage:x', 'sleutel', INK_EV_NOW ) )->toBeFalse()
		->and( EmailVerification::tokenMatches( $record, '', INK_EV_NOW ) )->toBeFalse();
} );

test( 'the link lands on Meld aan with the key and account', function (): void {
	expect( EmailVerification::linkUrl( 7, 'abc' ) )->toBe( 'https://ink.test/teken-in/?bevestig=abc&lid=7' );
} );

// --- state ---

test( 'an account without the flag (every migrated user) counts as verified', function (): void {
	ink_ev_meta( array( 5 => 'x' ) );

	expect( EmailVerification::isUnverified( 5 ) )->toBeTrue()
		->and( EmailVerification::isUnverified( 6 ) )->toBeFalse()
		->and( EmailVerification::isUnverified( 0 ) )->toBeFalse();
} );

test( 'startVerification flags the new account and mails a link', function (): void {
	Functions\expect( 'update_user_meta' )->once()->with( 9, EmailVerification::META_UNVERIFIED, true );

	$sut = ink_ev_testable();
	$sut->startVerification( 9 );

	expect( $sut->sent )->toBe( array( 9 ) );
} );

test( 'sendLink stores a hashed, expiring key and mails the link to the account', function (): void {
	Functions\when( 'get_userdata' )->justReturn( new WP_User( 9, 'lid@ink.test' ) );
	Functions\when( 'wp_generate_password' )->justReturn( 'SLEUTEL' );

	$stored = null;
	Functions\when( 'update_user_meta' )->alias(
		static function ( int $id, string $key, $value ) use ( &$stored ): bool {
			$stored = $value;
			return true;
		}
	);
	Functions\expect( 'wp_mail' )
		->once()
		->with( 'lid@ink.test', \Mockery::type( 'string' ), \Mockery::on( static fn ( string $html ): bool => str_contains( $html, 'https://ink.test/teken-in/?bevestig=SLEUTEL&lid=9' ) ), \Mockery::type( 'array' ) )
		->andReturn( true );

	$sut = ink_ev_testable( true );
	$sut->startVerification( 9 );

	expect( EmailVerification::tokenMatches( (string) $stored, 'SLEUTEL', INK_EV_NOW + EmailVerification::TTL_SECONDS ) )->toBeTrue()
		->and( EmailVerification::tokenMatches( (string) $stored, 'SLEUTEL', INK_EV_NOW + EmailVerification::TTL_SECONDS + 1 ) )->toBeFalse();
} );

test( 'core\'s set-password mail is suppressed only for an unverified account', function (): void {
	ink_ev_meta( array( 5 => 'x' ) );
	$sut = ink_ev_testable();

	expect( $sut->suppressSetPasswordMail( true, new WP_User( 5 ) ) )->toBeFalse()
		->and( $sut->suppressSetPasswordMail( true, new WP_User( 6 ) ) )->toBeTrue();
} );

// --- login gate ---

test( 'a correct login by an unverified account is refused with its own code', function (): void {
	ink_ev_meta( array( 5 => 'x' ) );
	Functions\expect( 'wp_check_password' )->once()->andReturn( true );

	$result = ink_ev_testable()->blockUnverifiedLogin( new WP_User( 5 ), 'reg-wagwoord1' );

	expect( $result )->toBeInstanceOf( WP_Error::class )
		->and( $result->get_error_code() )->toBe( EmailVerification::ERROR_CODE );
} );

test( 'a wrong password reveals nothing: core\'s own failure follows', function (): void {
	ink_ev_meta( array( 5 => 'x' ) );
	Functions\expect( 'wp_check_password' )->once()->andReturn( false );

	$user = new WP_User( 5 );

	expect( ink_ev_testable()->blockUnverifiedLogin( $user, 'verkeerd' ) )->toBe( $user );
} );

test( 'a verified account and an upstream error pass through untouched', function (): void {
	ink_ev_meta( array() );
	Functions\expect( 'wp_check_password' )->never();

	$user  = new WP_User( 6 );
	$error = new WP_Error( 'incorrect_password', 'x' );

	expect( ink_ev_testable()->blockUnverifiedLogin( $user, 'x' ) )->toBe( $user )
		->and( ink_ev_testable()->blockUnverifiedLogin( $error, 'x' ) )->toBe( $error );
} );

test( 'the verification gate runs before the approval gate (Approval hooks at 10)', function (): void {
	$sut = new EmailVerification();
	$sut->register();

	expect( has_filter( 'wp_authenticate_user', array( $sut, 'blockUnverifiedLogin' ) ) )->toBe( 9 )
		->and( has_action( 'register_new_user', array( $sut, 'startVerification' ) ) )->toBe( 5 );
} );

// --- the link ---

test( 'a good link verifies the account once and lands on the success notice', function (): void {
	$_GET[ EmailVerification::ARG_KEY ]  = 'SLEUTEL';
	$_GET[ EmailVerification::ARG_USER ] = '5';

	ink_ev_meta( array( 5 => EmailVerification::tokenRecord( 'SLEUTEL', INK_EV_NOW + 60 ) ) );
	Functions\when( 'get_userdata' )->justReturn( new WP_User( 5 ) );
	Functions\expect( 'delete_user_meta' )->twice();
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/teken-in/?meld_aan=bevestig' );

	$sut = ink_ev_testable();
	$sut->handleLink();

	expect( $sut->halted )->toBeTrue();
} );

test( 'a wrong or expired key lands on the dead-link notice and verifies nothing', function (): void {
	$_GET[ EmailVerification::ARG_KEY ]  = 'SLEUTEL';
	$_GET[ EmailVerification::ARG_USER ] = '5';

	ink_ev_meta( array( 5 => EmailVerification::tokenRecord( 'SLEUTEL', INK_EV_NOW - 1 ) ) );
	Functions\when( 'get_userdata' )->justReturn( new WP_User( 5 ) );
	Functions\expect( 'delete_user_meta' )->never();
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/teken-in/?meld_aan=bevestig-ongeldig' );

	ink_ev_testable()->handleLink();
} );

test( 'a second click on a used link still shows success', function (): void {
	ink_ev_meta( array() );
	Functions\when( 'get_userdata' )->justReturn( new WP_User( 5 ) );

	expect( ink_ev_testable()->verify( 5, 'oud' ) )->toBeTrue();
} );

test( 'an unknown account or empty key is a dead link', function (): void {
	Functions\when( 'get_userdata' )->justReturn( false );

	expect( ink_ev_testable()->verify( 99, 'x' ) )->toBeFalse()
		->and( ink_ev_testable()->verify( 5, '' ) )->toBeFalse();
} );

test( 'handleLink ignores requests without the link args', function (): void {
	Functions\expect( 'wp_safe_redirect' )->never();

	ink_ev_testable()->handleLink();
} );

// --- resend + reset ---

test( 'resend mails a new link to an unverified account, throttled, and always lands on the same notice', function (): void {
	$_POST['log'] = 'nuwelid';

	ink_ev_meta( array( 5 => 'x' ) );
	Functions\when( 'get_user_by' )->justReturn( new WP_User( 5 ) );
	Functions\expect( 'get_transient' )->once()->andReturn( false );
	Functions\expect( 'set_transient' )->once();
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/teken-in/?meld_aan=herstuur' );

	$sut = ink_ev_testable();
	$sut->resendViaPost();

	expect( $sut->sent )->toBe( array( 5 ) );
} );

test( 'resend inside the throttle window sends nothing', function (): void {
	$_POST['log'] = 'nuwelid';

	ink_ev_meta( array( 5 => 'x' ) );
	Functions\when( 'get_user_by' )->justReturn( new WP_User( 5 ) );
	Functions\when( 'get_transient' )->justReturn( 1 );
	Functions\when( 'wp_safe_redirect' )->justReturn( true );

	$sut = ink_ev_testable();
	$sut->resendViaPost();

	expect( $sut->sent )->toBe( array() );
} );

test( 'resend for an unknown or verified account sends nothing but answers the same', function (): void {
	$_POST['log'] = 'niemand@ink.test';

	ink_ev_meta( array() );
	Functions\when( 'get_user_by' )->justReturn( false );
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/teken-in/?meld_aan=herstuur' );

	$sut = ink_ev_testable();
	$sut->resendViaPost();

	expect( $sut->sent )->toBe( array() );
} );

test( 'a completed password reset verifies the account', function (): void {
	Functions\expect( 'delete_user_meta' )->twice();

	ink_ev_testable()->verifyOnReset( new WP_User( 5 ) );
} );

test( 'the verification e-mail is the board letter: greeting, button and the 48-hour note', function (): void {
	$body = EmailVerification::linkBody( 'Fidelity', 'https://ink.test/teken-in/?bevestig=abc&lid=7' );

	expect( $body )->toContain( 'Welkom by INK, Fidelity' )
		->and( $body )->toContain( 'Dankie dat jy ’n gratis INK-profiel geskep het.' )
		->and( $body )->toContain( 'Klik op die knoppie om jou e-posadres te bevestig. Daarna kan jy aanmeld.' )
		->and( $body )->toContain( 'Bevestig my e-posadres' )
		->and( $body )->toContain( 'href="https://ink.test/teken-in/?bevestig=abc&lid=7"' )
		->and( $body )->toContain( 'Die skakel werk 48 uur lank en net een keer.' )
		->and( $body )->not->toContain( 'NEEDS HUMAN' );
} );
