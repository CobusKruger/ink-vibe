<?php
/**
 * E-mail verification for self-registered accounts (owner ruling D1, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Accounts;

use Ink\Notifications\Mailer;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * A new account from Registreer must confirm its e-mail before it can sign in.
 *
 * - `register_new_user` (fired only by core's `register_new_user()`, i.e. self-registration;
 *   never for an account a redakteur creates in wp-admin) marks the account unverified
 *   and mails a single-use, expiring link. Core's own "set your password" mail to the
 *   user is suppressed for these accounts (`wp_send_new_user_notification_to_user`):
 *   the person chose a password on Registreer.
 * - The link lands on Meld aan (`?meld_aan=bevestig`, or `bevestig-ongeldig` when it is
 *   unknown or expired). Only a hash of the key is stored; a used link is deleted.
 * - `wp_authenticate_user` refuses an unverified account, but only once the password is
 *   right (so a wrong guess never learns the account state). It runs before
 *   {@see Approval::blockPendingLogin()}: verification first, approval after.
 * - Meld aan offers a resend (`admin-post.php`, throttled per account; the answer is the
 *   same whether or not the account exists).
 * - A completed password reset also proves the mailbox, so it verifies the account.
 *
 * The flag is the PRESENCE of {@see META_UNVERIFIED}: every account that existed before
 * (all migrated users) has none and counts as verified. WordPress owns the mechanism
 * (users, hashing, sessions); this only gates it.
 */
class EmailVerification {

	/** User meta: present (true) while the account has not confirmed its e-mail. */
	public const META_UNVERIFIED = 'ink_email_unverified';

	/** User meta: `<expires>:<sha256 of the key>` for the outstanding link. */
	public const META_TOKEN = 'ink_email_verify_token';

	/** How long a link works, in seconds (two days). */
	public const TTL_SECONDS = 172800;

	/** Minimum gap between two resends for one account, in seconds. */
	public const RESEND_GAP_SECONDS = 120;

	/** The `WP_Error` code of a login refused for an unconfirmed e-mail. */
	public const ERROR_CODE = 'ink_email_unverified_login';

	/** Link query args. */
	public const ARG_KEY  = 'bevestig';
	public const ARG_USER = 'lid';

	/** The `admin_post` action of the resend form. */
	public const ACTION_RESEND = 'ink_herstuur_bevestiging';

	/** Meld aan notice slugs (`?meld_aan=`). */
	public const NOTICE_VERIFIED   = 'bevestig';
	public const NOTICE_BAD_LINK   = 'bevestig-ongeldig';
	public const NOTICE_UNVERIFIED = 'onbevestig';
	public const NOTICE_RESENT     = 'herstuur';

	/**
	 * Wire the hooks. Invoked from {@see Module::register()}.
	 */
	public function register(): void {
		// Before core's wp_send_new_user_notifications (10), so the flag is set when it asks.
		add_action( 'register_new_user', array( $this, 'startVerification' ), 5, 1 );
		add_filter( 'wp_send_new_user_notification_to_user', array( $this, 'suppressSetPasswordMail' ), 10, 2 );
		// Before Approval's gate (10): verification comes first.
		add_filter( 'wp_authenticate_user', array( $this, 'blockUnverifiedLogin' ), 9, 2 );
		add_action( 'template_redirect', array( $this, 'handleLink' ), 1 );
		add_action( 'admin_post_nopriv_' . self::ACTION_RESEND, array( $this, 'resendViaPost' ) );
		add_action( 'admin_post_' . self::ACTION_RESEND, array( $this, 'resendViaPost' ) );
		add_action( 'after_password_reset', array( $this, 'verifyOnReset' ), 10, 1 );
	}

	/**
	 * Whether an account still has to confirm its e-mail.
	 *
	 * @param int $user_id The account.
	 */
	public static function isUnverified( int $user_id ): bool {
		if ( $user_id <= 0 ) {
			return false;
		}

		$flag = get_user_meta( $user_id, self::META_UNVERIFIED, true );

		return '' !== $flag && false !== $flag && null !== $flag && '0' !== $flag && 0 !== $flag;
	}

	/**
	 * Mark a self-registered account unverified and mail its link.
	 *
	 * @param int $user_id The new account.
	 */
	public function startVerification( int $user_id ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		update_user_meta( $user_id, self::META_UNVERIFIED, true );
		$this->sendLink( $user_id );
	}

	/**
	 * Core's "set your password" mail is not sent to an account that verifies by link.
	 *
	 * @param mixed $send Whether core would send it.
	 * @param mixed $user The new user.
	 * @return mixed
	 */
	public function suppressSetPasswordMail( $send, $user ) {
		if ( $user instanceof \WP_User && self::isUnverified( (int) $user->ID ) ) {
			return false;
		}

		return $send;
	}

	/**
	 * Refuse a correct login for an unverified account.
	 *
	 * The filter runs before core checks the password, so the password is checked here
	 * first with core's own `wp_check_password()`: a wrong password falls through to
	 * core's ordinary failure and reveals nothing.
	 *
	 * @param mixed  $user     The resolved WP_User, or an upstream WP_Error.
	 * @param string $password The password typed.
	 * @return mixed The user unchanged, or a WP_Error.
	 */
	public function blockUnverifiedLogin( $user, $password = '' ) {
		if ( ! ( $user instanceof \WP_User ) || ! self::isUnverified( (int) $user->ID ) ) {
			return $user;
		}

		if ( ! wp_check_password( (string) $password, (string) $user->user_pass, (int) $user->ID ) ) {
			return $user;
		}

		return new WP_Error( self::ERROR_CODE, '' );
	}

	/**
	 * Handle a click on the link (`?bevestig=<key>&lid=<id>`), on any front-end URL.
	 */
	public function handleLink(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the signed key is the authorisation.
		if ( ! isset( $_GET[ self::ARG_KEY ], $_GET[ self::ARG_USER ] ) || ! is_scalar( $_GET[ self::ARG_KEY ] ) || ! is_scalar( $_GET[ self::ARG_USER ] ) ) {
			return;
		}

		$key     = sanitize_text_field( wp_unslash( (string) $_GET[ self::ARG_KEY ] ) );
		$user_id = absint( wp_unslash( (string) $_GET[ self::ARG_USER ] ) );
		// phpcs:enable

		$notice = $this->verify( $user_id, $key ) ? self::NOTICE_VERIFIED : self::NOTICE_BAD_LINK;

		$this->redirect( add_query_arg( AuthRedirects::LOGIN_NOTICE_ARG, $notice, home_url( AuthRedirects::LOGIN_URL_PATH ) ) );
	}

	/**
	 * Check a link and, when it is good, verify the account (the link is used up).
	 *
	 * An account that is already verified answers true, so a second click (or a mail
	 * scanner that opened the link first) still lands on the success notice.
	 *
	 * @param int    $user_id The account.
	 * @param string $key     The key from the link.
	 * @return bool Whether the account is now verified.
	 */
	public function verify( int $user_id, string $key ): bool {
		if ( $user_id <= 0 || '' === $key || ! get_userdata( $user_id ) ) {
			return false;
		}

		if ( ! self::isUnverified( $user_id ) ) {
			return true;
		}

		$record = (string) get_user_meta( $user_id, self::META_TOKEN, true );

		if ( ! self::tokenMatches( $record, $key, $this->now() ) ) {
			return false;
		}

		self::markVerified( $user_id );

		return true;
	}

	/**
	 * Clear the unverified flag and any outstanding link.
	 *
	 * @param int $user_id The account.
	 */
	public static function markVerified( int $user_id ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		delete_user_meta( $user_id, self::META_TOKEN );
		delete_user_meta( $user_id, self::META_UNVERIFIED );
	}

	/**
	 * A finished password reset came through the mailbox, so the e-mail is confirmed.
	 *
	 * @param mixed $user The user whose password was reset.
	 */
	public function verifyOnReset( $user ): void {
		if ( $user instanceof \WP_User ) {
			self::markVerified( (int) $user->ID );
		}
	}

	/**
	 * Meld aan's resend form. Always lands on the same notice (no account-existence leak).
	 */
	public function resendViaPost(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- anonymous form like core's own login; the only effect is a throttled mail to the account's own address.
		$login = isset( $_POST['log'] ) && is_scalar( $_POST['log'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['log'] ) ) : '';

		$user = '' !== $login ? $this->findUser( $login ) : null;

		if ( $user instanceof \WP_User && self::isUnverified( (int) $user->ID ) ) {
			$throttle = 'ink_bevestig_herstuur_' . (int) $user->ID;

			if ( false === get_transient( $throttle ) ) {
				set_transient( $throttle, 1, self::RESEND_GAP_SECONDS );
				$this->sendLink( (int) $user->ID );
			}
		}

		$this->redirect( add_query_arg( AuthRedirects::LOGIN_NOTICE_ARG, self::NOTICE_RESENT, home_url( AuthRedirects::LOGIN_URL_PATH ) ) );
	}

	/**
	 * Store a fresh key (replacing any earlier link) and mail it. Overridable seam.
	 *
	 * @param int $user_id The account.
	 * @return bool Whether the mail was handed to wp_mail.
	 */
	protected function sendLink( int $user_id ): bool {
		$user = get_userdata( $user_id );

		if ( ! ( $user instanceof \WP_User ) || '' === (string) $user->user_email ) {
			return false;
		}

		$key = wp_generate_password( 32, false );
		update_user_meta( $user_id, self::META_TOKEN, self::tokenRecord( $key, $this->now() + self::TTL_SECONDS ) );

		$url  = self::linkUrl( $user_id, $key );
		$name = '' !== (string) $user->display_name ? (string) $user->display_name : (string) $user->user_login;

		return (bool) wp_mail(
			(string) $user->user_email,
			__( 'Bevestig jou e-posadres', 'ink-core' ),
			Mailer::wrap( self::linkBody( $name, $url ) ),
			Mailer::HEADERS
		);
	}

	/**
	 * The body of the verification e-mail (board "Registreer · bevestigingse-pos"). Pure.
	 *
	 * @param string $name The greeting name.
	 * @param string $url  The confirmation link.
	 */
	public static function linkBody( string $name, string $url ): string {
		/* translators: %s: the new member's name. */
		$heading = sprintf( __( 'Welkom by INK, %s', 'ink-core' ), $name );

		return '<h1 style="font-size:24px;line-height:32px;margin:0 0 16px">' . esc_html( $heading ) . '</h1>'
			. '<p style="margin:0 0 16px">' . esc_html__( 'Dankie dat jy ’n gratis INK-profiel geskep het.', 'ink-core' ) . '</p>'
			. '<p style="margin:0 0 16px">' . esc_html__( 'Klik op die knoppie om jou e-posadres te bevestig. Daarna kan jy aanmeld.', 'ink-core' ) . '</p>'
			. '<p style="margin:8px 0 24px"><a href="' . esc_url( $url ) . '" style="display:inline-block;background:#1f3a5f;color:#ffffff;text-decoration:none;font-weight:600;padding:12px 24px;border-radius:9999px">' . esc_html__( 'Bevestig my e-posadres', 'ink-core' ) . '</a></p>'
			. '<p style="margin:0;font-size:13px;color:#666666">' . esc_html__( 'Die skakel werk 48 uur lank en net een keer. Het jy nie by INK geregistreer nie? Dan kan jy hierdie e-pos ignoreer.', 'ink-core' ) . '</p>';
	}

	/**
	 * The link for an account and key.
	 *
	 * @param int    $user_id The account.
	 * @param string $key     The plain key.
	 */
	public static function linkUrl( int $user_id, string $key ): string {
		$url = add_query_arg( self::ARG_KEY, rawurlencode( $key ), home_url( AuthRedirects::LOGIN_URL_PATH ) );

		return add_query_arg( self::ARG_USER, (string) $user_id, $url );
	}

	/**
	 * What is stored for a key: its expiry and a hash (never the key itself). Pure.
	 *
	 * @param string $key     The plain key.
	 * @param int    $expires Epoch seconds after which the link is dead.
	 */
	public static function tokenRecord( string $key, int $expires ): string {
		return $expires . ':' . hash( 'sha256', $key );
	}

	/**
	 * Whether a key matches a stored record that has not expired. Pure.
	 *
	 * @param string $record The stored `<expires>:<hash>`.
	 * @param string $key    The key from the link.
	 * @param int    $now    Epoch seconds.
	 */
	public static function tokenMatches( string $record, string $key, int $now ): bool {
		if ( '' === $key || false === strpos( $record, ':' ) ) {
			return false;
		}

		list( $expires, $hash ) = explode( ':', $record, 2 );

		if ( ! ctype_digit( $expires ) || (int) $expires < $now ) {
			return false;
		}

		return hash_equals( $hash, hash( 'sha256', $key ) );
	}

	/**
	 * The account for a typed username or e-mail.
	 *
	 * @param string $login Username or e-mail.
	 */
	protected function findUser( string $login ): ?\WP_User {
		$user = get_user_by( 'login', $login );

		if ( ! $user instanceof \WP_User && false !== strpos( $login, '@' ) ) {
			$user = get_user_by( 'email', $login );
		}

		return $user instanceof \WP_User ? $user : null;
	}

	/**
	 * The current epoch time. Overridable seam.
	 */
	protected function now(): int {
		return time();
	}

	/**
	 * Redirect to a local URL and end the request.
	 *
	 * @param string $url Target URL.
	 */
	protected function redirect( string $url ): void {
		wp_safe_redirect( $url );
		$this->halt();
	}

	/**
	 * End the request after a redirect. Overridable seam for tests.
	 */
	protected function halt(): void {
		exit;
	}
}
