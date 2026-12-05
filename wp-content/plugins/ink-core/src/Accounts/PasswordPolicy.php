<?php
/**
 * The Registreer password rule.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Accounts;

defined( 'ABSPATH' ) || exit;

/**
 * What a new password on Registreer must look like (owner ruling D1, 2026-12-05: follow
 * the board's hint). Canvas board Registreer: "Minstens 10 karakters, met ’n mengsel van
 * letters en syfers." Pure; hashing and storage stay WordPress's own.
 */
final class PasswordPolicy {

	/** Minimum length, in characters (board hint). */
	public const MIN_LENGTH = 10;

	/** WP_Error codes added to `registration_errors`. */
	public const ERROR_EMPTY = 'ink_password_empty';
	public const ERROR_WEAK  = 'ink_password_weak';

	/**
	 * Why a password is refused, or null when it passes.
	 *
	 * @param string $password The password as typed (never trimmed or altered).
	 * @return string|null An ERROR_* code, or null.
	 */
	public static function check( string $password ): ?string {
		if ( '' === $password ) {
			return self::ERROR_EMPTY;
		}

		$long_enough = mb_strlen( $password ) >= self::MIN_LENGTH;
		$has_letter  = 1 === preg_match( '/\p{L}/u', $password );
		$has_digit   = 1 === preg_match( '/\d/', $password );

		return $long_enough && $has_letter && $has_digit ? null : self::ERROR_WEAK;
	}
}
