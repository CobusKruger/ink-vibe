<?php
/**
 * The one INK password rule.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Accounts;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * What a new password must look like (owner ruling D1, 2026-12-05: follow the board's
 * hint). Canvas board Registreer: "Minstens 10 karakters, met ’n mengsel van letters en
 * syfers." Hashing and storage stay WordPress's own.
 *
 * Owner ruling D27 (2026-12-05): one rule, everywhere a password is set, with the same
 * copy: Registreer ({@see AuthRedirects::passwordErrors()}), the reset new-password step
 * (`validate_password_reset`), wp-admin profile / user-edit (`user_profile_update_errors`)
 * and WooCommerce's account-details form (`woocommerce_save_account_details_errors`).
 *
 * Owner ruling D28: the live check on Registreer and the new-password page runs the same
 * rule in the browser; {@see clientRules()} hands it over, so it is written only here.
 */
final class PasswordPolicy {

	/** Minimum length, in characters (board hint). */
	public const MIN_LENGTH = 10;

	/** Must contain one of these (a letter, any script). PCRE and JS (`u` flag) alike. */
	public const LETTER_PATTERN = '\p{L}';

	/** Must contain one of these (an ASCII digit). PCRE and JS (`u` flag) alike. */
	public const DIGIT_PATTERN = '[0-9]';

	/** WP_Error codes. */
	public const ERROR_EMPTY = 'ink_password_empty';
	public const ERROR_WEAK  = 'ink_password_weak';

	/**
	 * Wire the rule into WordPress's own password-setting paths.
	 */
	public function register(): void {
		add_action( 'validate_password_reset', array( $this, 'resetErrors' ), 10, 2 );
		add_action( 'user_profile_update_errors', array( $this, 'profileErrors' ), 10, 3 );
		add_action( 'woocommerce_save_account_details_errors', array( $this, 'accountDetailsErrors' ), 10, 2 );
	}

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
		$has_letter  = 1 === preg_match( '/' . self::LETTER_PATTERN . '/u', $password );
		$has_digit   = 1 === preg_match( '/' . self::DIGIT_PATTERN . '/u', $password );

		return $long_enough && $has_letter && $has_digit ? null : self::ERROR_WEAK;
	}

	/**
	 * The message for an ERROR_* code (owner rulings D22 / D27: the same copy everywhere).
	 *
	 * @param string $code An ERROR_* code.
	 */
	public static function message( string $code ): string {
		if ( self::ERROR_EMPTY === $code ) {
			return __( 'Spesifiseer asseblief ’n wagwoord.', 'ink-core' );
		}

		return __( 'Hierdie wagwoord is te swak. Maak dit langer en meng letters en syfers.', 'ink-core' );
	}

	/**
	 * The rule for the browser check (D28). Patterns are JS `RegExp` sources (`u` flag).
	 *
	 * @return array{minLength: int, letterPattern: string, digitPattern: string}
	 */
	public static function clientRules(): array {
		return array(
			'minLength'     => self::MIN_LENGTH,
			'letterPattern' => self::LETTER_PATTERN,
			'digitPattern'  => self::DIGIT_PATTERN,
		);
	}

	/**
	 * Add the rule's error (with its message) to a WP_Error when the password breaks it.
	 *
	 * @param WP_Error $errors   The accumulating errors.
	 * @param string   $password The password.
	 * @param string   $field    The form field, for core's admin error display.
	 */
	public static function addError( WP_Error $errors, string $password, string $field = 'pass1' ): void {
		$code = self::check( $password );

		if ( null !== $code ) {
			$errors->add( $code, self::message( $code ), array( 'form-field' => $field ) );
		}
	}

	/**
	 * `validate_password_reset`: the new password on the reset step (WagwoordNuut). Core
	 * also fires this on the GET that shows the form, when no `pass1` is posted: no-op.
	 *
	 * @param mixed $errors The WP_Error.
	 * @param mixed $user   The user (unused).
	 */
	public function resetErrors( $errors, $user = null ): void {
		unset( $user );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- read-only check; the caller (core or AuthRedirects) authorises the reset.
		if ( ! $errors instanceof WP_Error || ! isset( $_POST['pass1'] ) || ! is_string( $_POST['pass1'] ) ) {
			return;
		}

		self::addError( $errors, wp_unslash( $_POST['pass1'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- as above; passwords must not be altered.
	}

	/**
	 * `user_profile_update_errors`: wp-admin profile / user-edit / new user. Core sets
	 * `user_pass` on the user object only when a new password was typed.
	 *
	 * @param mixed $errors The WP_Error.
	 * @param mixed $update Whether an existing user is updated (unused).
	 * @param mixed $user   The user object being saved.
	 */
	public function profileErrors( $errors, $update = false, $user = null ): void {
		unset( $update );
		self::checkUserObject( $errors, $user, 'pass1' );
	}

	/**
	 * `woocommerce_save_account_details_errors`: the My Account password change.
	 *
	 * @param mixed $errors The WP_Error.
	 * @param mixed $user   The user object being saved.
	 */
	public function accountDetailsErrors( $errors, $user = null ): void {
		self::checkUserObject( $errors, $user, 'password_1' );
	}

	/**
	 * Check `$user->user_pass` when a new password is being set.
	 *
	 * @param mixed  $errors The WP_Error.
	 * @param mixed  $user   The user object being saved.
	 * @param string $field  The form field.
	 */
	private static function checkUserObject( $errors, $user, string $field ): void {
		if ( ! $errors instanceof WP_Error || ! is_object( $user ) || ! isset( $user->user_pass ) || ! is_string( $user->user_pass ) || '' === $user->user_pass ) {
			return;
		}

		self::addError( $errors, $user->user_pass, $field );
	}
}
