<?php
/**
 * Unit tests for the non-live guards: login gate, payments gate, mail log.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Security;

use Ink\Kernel\PaymentsGate;
use Ink\Security\LoginGate;
use Brain\Monkey\Functions;
use Ink\Security\MailLog;

test( 'only testers and administrators may use a non-live site', function (): void {
	expect( LoginGate::allowed( array( 'ink_tester' ) ) )->toBeTrue();
	expect( LoginGate::allowed( array( 'subscriber', 'administrator' ) ) )->toBeTrue();
	expect( LoginGate::allowed( array( 'subscriber' ) ) )->toBeFalse();
	expect( LoginGate::allowed( array() ) )->toBeFalse();
} );

test( 'an e-mail listed in INK_TESTER_EMAILS is allowed, ignoring case and spaces', function (): void {
	$listed = 'a@x.test, Tester@X.test';

	expect( LoginGate::allowed( array( 'subscriber' ), 'tester@x.test', $listed ) )->toBeTrue();
	expect( LoginGate::allowed( array( 'subscriber' ), 'other@x.test', $listed ) )->toBeFalse();
	expect( LoginGate::allowed( array( 'subscriber' ), '', $listed ) )->toBeFalse();
	expect( LoginGate::allowed( array( 'subscriber' ), 'a@x.test', '' ) )->toBeFalse();
} );

test( 'a pay button is untouched when payments are on', function (): void {
	$button = '<button type="submit" class="ink-btn">Betaal R60</button>';

	expect( PaymentsGate::gate( $button, false ) )->toBe( $button );
} );

test( 'a pay button is disabled, with a notice, when payments are off', function (): void {
	Functions\when( 'esc_html__' )->returnArg();
	$out = PaymentsGate::gate( '<button type="submit" class="ink-btn">Betaal R60</button>', true );

	expect( $out )->toContain( '<button disabled aria-disabled="true" type="submit"' );
	expect( $out )->toContain( 'role="status"' );
} );

test( 'the mail log keeps the newest first and is capped', function (): void {
	$log = array();
	for ( $i = 0; $i < MailLog::MAX + 5; $i++ ) {
		$log = MailLog::add( $log, array( 'to' => array( 'a@x.test', 'b@x.test' ), 'subject' => "s$i", 'message' => 'm' ), '2026-12-26 10:00:00', 'not sent' );
	}

	expect( $log )->toHaveCount( MailLog::MAX );
	expect( $log[0]['subject'] )->toBe( 's' . ( MailLog::MAX + 4 ) );
	expect( $log[0]['to'] )->toBe( 'a@x.test, b@x.test' );
} );
