<?php
/**
 * Unit tests for the configurable e-mail sender (owner ruling D13).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Notifications;

use Ink\Notifications\SenderSettings;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( 'is_email' )->alias( fn ( $e ) => false !== filter_var( $e, FILTER_VALIDATE_EMAIL ) ? $e : false );
	Functions\when( 'sanitize_text_field' )->alias( fn ( $v ) => trim( (string) $v ) );
	Functions\when( 'wp_specialchars_decode' )->returnArg();
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

function ink_sender_options( array $stored ): void {
	Functions\when( 'get_option' )->alias(
		fn ( $name, $default = false ) => match ( $name ) {
			'ink_mail_sender' => $stored,
			'admin_email'     => 'admin@ink.test',
			'blogname'        => 'INK',
			default           => $default,
		}
	);
}

test( 'falls back to admin_email and the site name', function (): void {
	ink_sender_options( array() );
	$s = new SenderSettings();

	expect( $s->filterFrom( 'wordpress@x' ) )->toBe( 'admin@ink.test' );
	expect( $s->filterFromName( 'WordPress' ) )->toBe( 'INK' );
} );

test( 'configured address and name win', function (): void {
	ink_sender_options( array( 'from' => 'no-reply@ink.org.za', 'name' => 'INK Afrikaans', 'reply_to' => '' ) );
	$s = new SenderSettings();

	expect( $s->filterFrom( 'x@y.z' ) )->toBe( 'no-reply@ink.org.za' );
	expect( $s->filterFromName( 'WordPress' ) )->toBe( 'INK Afrikaans' );
} );

test( 'an invalid stored address is ignored', function (): void {
	ink_sender_options( array( 'from' => 'not-an-email' ) );

	expect( ( new SenderSettings() )->fromAddress() )->toBe( 'admin@ink.test' );
} );

test( 'reply-to is added once and never overrides an existing one', function (): void {
	ink_sender_options( array( 'reply_to' => 'hulp@ink.org.za' ) );
	$s = new SenderSettings();

	$out = $s->filterMail( array( 'headers' => 'Content-Type: text/html' ) );
	expect( $out['headers'] )->toBe( array( 'Content-Type: text/html', 'Reply-To: hulp@ink.org.za' ) );

	$kept = $s->filterMail( array( 'headers' => array( 'reply-to: a@b.co' ) ) );
	expect( $kept['headers'] )->toBe( array( 'reply-to: a@b.co' ) );
} );

test( 'no reply-to configured leaves the mail untouched', function (): void {
	ink_sender_options( array() );
	$args = array( 'headers' => '' );

	expect( ( new SenderSettings() )->filterMail( $args ) )->toBe( $args );
} );

test( 'save rejects invalid addresses without writing', function (): void {
	Functions\when( '__' )->returnArg();
	Functions\expect( 'update_option' )->never();
	$s = new SenderSettings();

	expect( $s->save( array( 'from' => 'nope' ) ) )->not->toBe( '' );
	expect( $s->save( array( 'from' => 'a@b.co', 'reply_to' => 'bad' ) ) )->not->toBe( '' );
} );

test( 'save stores valid values', function (): void {
	Functions\expect( 'update_option' )->once()->with( 'ink_mail_sender', array( 'from' => 'a@b.co', 'name' => 'INK', 'reply_to' => '' ) );

	expect( ( new SenderSettings() )->save( array( 'from' => ' a@b.co ', 'name' => 'INK' ) ) )->toBe( '' );
} );

test( 'register hooks the three filters', function (): void {
	( new SenderSettings() )->register();

	expect( has_filter( 'wp_mail_from' ) )->not->toBeFalse();
	expect( has_filter( 'wp_mail_from_name' ) )->not->toBeFalse();
	expect( has_filter( 'wp_mail' ) )->not->toBeFalse();
} );
