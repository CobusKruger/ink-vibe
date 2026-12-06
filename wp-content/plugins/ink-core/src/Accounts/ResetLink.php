<?php
/**
 * The password-reset link, on INK's own address (owner ruling D50, 2026-12-06).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Accounts;

defined( 'ABSPATH' ) || exit;

/**
 * The reset e-mail mails the link WordPress built (`wp-login.php?action=rp&key=..&login=..`). INK
 * mails `/herstel-wagwoord/?key=..&login=..` instead, so no wp-login.php address is ever shown to a
 * member, and this class opens it: it checks the key with core's own `check_password_reset_key()`,
 * stores it in core's own reset cookie (exactly what `wp-login.php` does for the same link) and sends
 * the member to the new-password step of Herstel wagwoord ({@see AuthRedirects::resetPassword()}
 * takes it from there). A key that is not valid lands on Herstel wagwoord with the "invalid" notice.
 *
 * @package Ink\Core
 */
final class ResetLink {

	/**
	 * Wire the handler. Runs on `init`; the work happens on `template_redirect`.
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'open' ), 1 );
	}

	/**
	 * The INK reset address for a key. Pure apart from `home_url()`.
	 *
	 * @param string $key   The reset key.
	 * @param string $login The user login.
	 */
	public static function url( string $key, string $login ): string {
		return add_query_arg(
			array(
				'key'   => rawurlencode( $key ),
				'login' => rawurlencode( $login ),
			),
			home_url( AuthRedirects::LOST_URL_PATH )
		);
	}

	/**
	 * The INK reset address for a link WordPress built, or '' when it is not a reset link. Pure apart from `home_url()`.
	 *
	 * @param string $coreUrl The `wp-login.php?action=rp&key=..&login=..` link.
	 */
	public static function fromCoreUrl( string $coreUrl ): string {
		$query = (string) parse_url( html_entity_decode( $coreUrl ), PHP_URL_QUERY ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url -- a pure helper: no WordPress needed to read a query string.
		parse_str( $query, $args );

		$key   = isset( $args['key'] ) && is_string( $args['key'] ) ? $args['key'] : '';
		$login = isset( $args['login'] ) && is_string( $args['login'] ) ? $args['login'] : '';

		return '' !== $key && '' !== $login ? self::url( $key, $login ) : '';
	}

	/**
	 * The value of core's reset cookie for a key. Pure.
	 *
	 * @param string $login The user login.
	 * @param string $key   The reset key.
	 */
	public static function cookieValue( string $login, string $key ): string {
		return $login . ':' . $key;
	}

	/**
	 * Open a mailed reset link: `/herstel-wagwoord/?key=..&login=..`.
	 */
	public function open(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- the signed reset key is the authority; nothing is written.
		$key   = isset( $_GET['key'] ) && is_scalar( $_GET['key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['key'] ) ) : '';
		$login = isset( $_GET['login'] ) && is_scalar( $_GET['login'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['login'] ) ) : '';
		// phpcs:enable

		if ( '' === $key || '' === $login || ! is_page( 'herstel-wagwoord' ) ) {
			return;
		}

		$lost = home_url( AuthRedirects::LOST_URL_PATH );

		if ( ! ( check_password_reset_key( $key, $login ) instanceof \WP_User ) ) {
			wp_safe_redirect( add_query_arg( AuthRedirects::LOST_NOTICE_ARG, AuthRedirects::NOTICE_INVALID_KEY, $lost ) );
			exit;
		}

		// The same cookie core sets for `wp-login.php?action=rp`, on the same path (the form posts there).
		setcookie( // phpcs:ignore WordPress.WP.AlternativeFunctions -- mirrors core's own reset cookie.
			'wp-resetpass-' . COOKIEHASH,
			self::cookieValue( $login, $key ),
			array(
				'expires'  => 0,
				'path'     => (string) wp_parse_url( site_url( 'wp-login.php' ), PHP_URL_PATH ),
				'domain'   => COOKIE_DOMAIN,
				'secure'   => is_ssl(),
				'httponly' => true,
				'samesite' => 'Lax',
			)
		);

		wp_safe_redirect( add_query_arg( AuthRedirects::STEP_ARG, AuthRedirects::STEP_NEW_PASSWORD, $lost ) );
		exit;
	}
}
