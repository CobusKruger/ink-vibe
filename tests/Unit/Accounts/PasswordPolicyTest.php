<?php
/**
 * Unit tests for the Registreer password rule (owner ruling D1, 2026-12-05).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Accounts;

use Ink\Accounts\PasswordPolicy;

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
	)
);
