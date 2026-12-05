<?php
/**
 * Unit tests for the Registreer as-you-type availability check (board RegistreerFout).
 *
 * Target: {@see \Ink\Accounts\AvailabilityController} — the pure username / e-mail
 * classification (mirroring `register_new_user()`), the nonce gate and the per-IP rate
 * limit via overridable seams. Brain Monkey, no WordPress.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Accounts;

use Ink\Accounts\AvailabilityController;
use Brain\Monkey;
use Brain\Monkey\Functions;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( 'sanitize_user' )->alias( static fn ( string $v ): string => trim( (string) preg_replace( '/[^a-z0-9 _.\-@]/i', '', $v ) ) );
	Functions\when( 'validate_username' )->alias( static fn ( string $v ): bool => '' !== $v && $v === trim( (string) preg_replace( '/[^a-z0-9 _.\-@]/i', '', $v ) ) );
	Functions\when( 'sanitize_email' )->alias( static fn ( string $v ): string => trim( $v ) );
	Functions\when( 'is_email' )->alias( static fn ( string $v ) => false !== filter_var( $v, FILTER_VALIDATE_EMAIL ) ? $v : false );
	Functions\when( 'apply_filters' )->returnArg( 2 );
	Functions\when( 'username_exists' )->alias( static fn ( string $v ) => 'annerle' === $v ? 7 : false );
	Functions\when( 'email_exists' )->alias( static fn ( string $v ) => 'annerle@voorbeeld.co.za' === $v ? 7 : false );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * A controller with the nonce, IP and rate-limit seams pinned.
 *
 * @param bool $nonce_ok Whether the nonce verifies.
 * @param int  $count    The checks already made in this window.
 */
function ink_availability_testable( bool $nonce_ok = true, int $count = 0 ): AvailabilityController {
	return new class( $nonce_ok, $count ) extends AvailabilityController {
		public int $recorded = 0;

		public function __construct( private bool $nonceOk, private int $count ) {
		}

		protected function nonceValid( WP_REST_Request $request ): bool {
			return $this->nonceOk;
		}

		protected function checkCount(): int {
			return $this->count;
		}

		protected function recordCheck(): void {
			++$this->recorded;
		}
	};
}

// --- usernameStatus() ---

test( 'usernameStatus: a free username is available', function (): void {
	expect( AvailabilityController::usernameStatus( 'nuwelid' ) )->toBe( AvailabilityController::STATUS_AVAILABLE );
} );

test( 'usernameStatus: an existing username is taken', function (): void {
	expect( AvailabilityController::usernameStatus( 'annerle' ) )->toBe( AvailabilityController::STATUS_TAKEN );
} );

test( 'usernameStatus: empty, malformed or over-long usernames are invalid', function (): void {
	expect( AvailabilityController::usernameStatus( '' ) )->toBe( AvailabilityController::STATUS_INVALID );
	expect( AvailabilityController::usernameStatus( '!!!' ) )->toBe( AvailabilityController::STATUS_INVALID );
	expect( AvailabilityController::usernameStatus( 'anne#rle' ) )->toBe( AvailabilityController::STATUS_INVALID );
	expect( AvailabilityController::usernameStatus( str_repeat( 'a', 61 ) ) )->toBe( AvailabilityController::STATUS_INVALID );
} );

test( 'usernameStatus: an illegal login (filter) is invalid, case-insensitively', function (): void {
	Functions\when( 'apply_filters' )->justReturn( array( 'Admin' ) );

	expect( AvailabilityController::usernameStatus( 'admin' ) )->toBe( AvailabilityController::STATUS_INVALID );
} );

test( 'usernameStatus: invalid wins over taken (core order)', function (): void {
	Functions\when( 'username_exists' )->justReturn( 7 );

	expect( AvailabilityController::usernameStatus( '' ) )->toBe( AvailabilityController::STATUS_INVALID );
} );

// --- emailStatus() ---

test( 'emailStatus: a free e-mail is available, a registered one is taken', function (): void {
	expect( AvailabilityController::emailStatus( 'nuut@voorbeeld.co.za' ) )->toBe( AvailabilityController::STATUS_AVAILABLE );
	expect( AvailabilityController::emailStatus( 'annerle@voorbeeld.co.za' ) )->toBe( AvailabilityController::STATUS_TAKEN );
} );

test( 'emailStatus: empty or malformed e-mails are invalid', function (): void {
	expect( AvailabilityController::emailStatus( '' ) )->toBe( AvailabilityController::STATUS_INVALID );
	expect( AvailabilityController::emailStatus( 'annerle@' ) )->toBe( AvailabilityController::STATUS_INVALID );
} );

// --- permission() ---

test( 'permission refuses a request without a valid nonce (403)', function (): void {
	$result = ink_availability_testable( false )->permission( new WP_REST_Request() );

	expect( $result )->toBeInstanceOf( WP_Error::class );
	expect( $result->get_error_code() )->toBe( 'ink_beskikbaar_nonce' );
} );

test( 'permission allows a request with a valid nonce', function (): void {
	expect( ink_availability_testable( true )->permission( new WP_REST_Request() ) )->toBeTrue();
} );

// --- handle() ---

test( 'handle answers only the status for each field, and counts the check', function (): void {
	$sut = ink_availability_testable();

	$user = $sut->handle( new WP_REST_Request( array( 'veld' => 'gebruiker', 'waarde' => 'annerle' ) ) );
	$mail = $sut->handle( new WP_REST_Request( array( 'veld' => 'epos', 'waarde' => 'nuut@voorbeeld.co.za' ) ) );

	expect( $user )->toBeInstanceOf( WP_REST_Response::class );
	expect( $user->get_data() )->toBe( array( 'status' => 'taken' ) );
	expect( $mail->get_data() )->toBe( array( 'status' => 'available' ) );
	expect( $sut->recorded )->toBe( 2 );
} );

test( 'handle refuses once the per-IP limit is reached (429), without checking', function (): void {
	Functions\expect( 'username_exists' )->never();

	$sut    = ink_availability_testable( true, AvailabilityController::MAX_CHECKS );
	$result = $sut->handle( new WP_REST_Request( array( 'veld' => 'gebruiker', 'waarde' => 'annerle' ) ) );

	expect( $result )->toBeInstanceOf( WP_Error::class );
	expect( $result->get_error_code() )->toBe( 'ink_beskikbaar_rate' );
	expect( $sut->recorded )->toBe( 0 );
} );

test( 'handle allows the last check below the limit (boundary)', function (): void {
	$sut = ink_availability_testable( true, AvailabilityController::MAX_CHECKS - 1 );

	expect( $sut->handle( new WP_REST_Request( array( 'veld' => 'gebruiker', 'waarde' => 'nuwelid' ) ) )->get_data() )
		->toBe( array( 'status' => 'available' ) );
} );

// --- rate-limit storage ---

test( 'checkCount never shares one bucket when no IP resolves', function (): void {
	Functions\expect( 'get_transient' )->never();
	Functions\expect( 'set_transient' )->never();

	$sut = new class() extends AvailabilityController {
		protected function requesterIp(): string {
			return '';
		}

		public function probe(): int {
			$this->recordCheck();
			return $this->checkCount();
		}
	};

	expect( $sut->probe() )->toBe( 0 );
} );

test( 'recordCheck increments the per-IP transient for the window', function (): void {
	Functions\when( 'get_transient' )->justReturn( '3' );
	Functions\expect( 'set_transient' )
		->once()
		->with( 'ink_reg_beskikbaar_' . md5( '203.0.113.7' ), 4, AvailabilityController::WINDOW_SECONDS );

	$sut = new class() extends AvailabilityController {
		protected function requesterIp(): string {
			return '203.0.113.7';
		}

		public function probe(): void {
			$this->recordCheck();
		}
	};

	$sut->probe();
} );
