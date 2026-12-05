<?php
/**
 * Unit tests for the one INK password rule (owner rulings D1, D22, D27, D28; 2026-12-05).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Accounts;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Accounts\PasswordPolicy;
use WP_Error;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
} );

afterEach( function (): void {
	unset( $_POST['pass1'] );
	Monkey\tearDown();
} );

test( 'an empty password is refused as empty', function (): void {
	expect( PasswordPolicy::check( '' ) )->toBe( PasswordPolicy::ERROR_EMPTY );
} );

test( 'a password needs at least 10 characters with letters and digits (board hint)', function ( string $password, ?string $expected ): void {
	expect( PasswordPolicy::check( $password ) )->toBe( $expected );
} )->with(
	array(
		'nine characters'   => array( 'abcdefgh1', PasswordPolicy::ERROR_WEAK ),
		'letters only'      => array( 'abcdefghijkl', PasswordPolicy::ERROR_WEAK ),
		'digits only'       => array( '123456789012', PasswordPolicy::ERROR_WEAK ),
		'ten, mixed'        => array( 'abcdefghi1', null ),
		'accented letters'  => array( 'êëïôûé12345', null ),
		'spaces are kept'   => array( ' wagwoord 1 ', null ),
		'non-ASCII digits'  => array( 'abcdefghi١', PasswordPolicy::ERROR_WEAK ),
	)
);

test( 'the messages are the owner copy (D22 empty, RegistreerFout weak)', function (): void {
	expect( PasswordPolicy::message( PasswordPolicy::ERROR_EMPTY ) )->toBe( 'Spesifiseer asseblief ’n wagwoord.' )
		->and( PasswordPolicy::message( PasswordPolicy::ERROR_WEAK ) )->toBe( 'Hierdie wagwoord is te swak. Maak dit langer en meng letters en syfers.' );
} );

test( 'the browser gets the same rule the server checks (D28)', function (): void {
	expect( PasswordPolicy::clientRules() )->toBe(
		array(
			'minLength'     => PasswordPolicy::MIN_LENGTH,
			'letterPattern' => PasswordPolicy::LETTER_PATTERN,
			'digitPattern'  => PasswordPolicy::DIGIT_PATTERN,
		)
	);
} );

test( 'register hooks the reset step, wp-admin profiles and the account-details form (D27)', function (): void {
	$policy = new PasswordPolicy();
	$policy->register();

	expect( has_action( 'validate_password_reset', array( $policy, 'resetErrors' ) ) )->toBe( 10 )
		->and( has_action( 'user_profile_update_errors', array( $policy, 'profileErrors' ) ) )->toBe( 10 )
		->and( has_action( 'woocommerce_save_account_details_errors', array( $policy, 'accountDetailsErrors' ) ) )->toBe( 10 );
} );

test( 'resetErrors refuses a weak new password with the shared message', function (): void {
	$_POST['pass1'] = 'kort1';
	$errors         = new WP_Error();

	( new PasswordPolicy() )->resetErrors( $errors, null );

	expect( $errors->get_error_codes() )->toBe( array( PasswordPolicy::ERROR_WEAK ) )
		->and( $errors->get_error_message() )->toBe( PasswordPolicy::message( PasswordPolicy::ERROR_WEAK ) );
} );

test( 'resetErrors passes a good password and ignores the GET without pass1', function (): void {
	$errors = new WP_Error();
	( new PasswordPolicy() )->resetErrors( $errors, null );
	expect( $errors->has_errors() )->toBeFalse();

	$_POST['pass1'] = 'n-goeie-wagwoord-7';
	( new PasswordPolicy() )->resetErrors( $errors, null );
	expect( $errors->has_errors() )->toBeFalse();
} );

test( 'profileErrors checks only a newly typed password', function (): void {
	$policy = new PasswordPolicy();

	$unchanged = (object) array( 'ID' => 3 );
	$errors    = new WP_Error();
	$policy->profileErrors( $errors, true, $unchanged );
	expect( $errors->has_errors() )->toBeFalse();

	$weak   = (object) array(
		'ID'        => 3,
		'user_pass' => 'abcdefghij',
	);
	$errors = new WP_Error();
	$policy->profileErrors( $errors, true, $weak );
	expect( $errors->get_error_codes() )->toBe( array( PasswordPolicy::ERROR_WEAK ) );

	$good   = (object) array(
		'ID'        => 3,
		'user_pass' => 'abcdefghij9',
	);
	$errors = new WP_Error();
	$policy->profileErrors( $errors, false, $good );
	expect( $errors->has_errors() )->toBeFalse();
} );

test( 'accountDetailsErrors applies the same rule to the WooCommerce account form', function (): void {
	$errors = new WP_Error();
	( new PasswordPolicy() )->accountDetailsErrors(
		$errors,
		(object) array(
			'ID'        => 4,
			'user_pass' => '1234567890',
		)
	);

	expect( $errors->get_error_codes() )->toBe( array( PasswordPolicy::ERROR_WEAK ) );
} );
