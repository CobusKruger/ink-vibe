<?php
/**
 * Keeps the login / registration / lost-password round-trip on INK's own
 * styled pages instead of WordPress core's raw admin-styled `wp-login.php`
 * screens (Epic 19 auth fidelity pass).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Accounts;

use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * `patterns/auth-login.php` / `auth-register.php` / `auth-forgot-password.php`
 * (`ink-foundation`) POST straight to `wp-login.php` — "auth is USED, never
 * reimplemented" — which is correct for the HAPPY path (WordPress's own
 * `redirect_to` field already lands a successful login/reset back wherever
 * the theme points it). The GAP this class closes is what WordPress core does
 * on its OWN, without a hook: a FAILED login/lost-password submission falls
 * through to `login_header()` — core's raw, un-translated, unbranded admin
 * login-screen chrome — and a registration POST (success OR failure) is
 * additionally intercepted earlier still by BuddyPress's `login_form_register`
 * handler (`bp_core_screen_signup()`, live whenever the `members` component is
 * scoped on — see {@see \Ink\Social\BuddyPress::SCOPED_ON}), which renders its
 * own separate un-translated screen rather than ever reaching WordPress
 * core's own `register_new_user()` call.
 *
 * Each method here hooks the earliest point WordPress (or BuddyPress) offers
 * for exactly this purpose and redirects back to the theme's own page with a
 * notice-slug query arg — the same `?slug=notice` + fixed-message convention
 * already established by `Ink\Forms\ContactForm`. No credential/session logic
 * is touched: {@see registerFailure()} still calls WordPress's OWN
 * `register_new_user()`; it only runs EARLIER (priority 1 on the same action
 * BuddyPress hooks) so it — not BuddyPress's screen — decides where the
 * visitor lands.
 */
class AuthRedirects {

	public const LOGIN_URL_PATH    = '/teken-in/';
	public const REGISTER_URL_PATH = '/registreer/';
	public const LOST_URL_PATH     = '/wagwoord-herstel/';

	public const LOGIN_NOTICE_ARG    = 'meld_aan';
	public const REGISTER_NOTICE_ARG = 'registreer';
	public const LOST_NOTICE_ARG     = 'wagwoord';

	public const NOTICE_FAILED   = 'fout';
	public const NOTICE_COMPLETE = 'voltooi';
	public const NOTICE_PENDING  = 'wag';
	public const NOTICE_REJECTED = 'afgekeur';

	/**
	 * Register the redirect hooks. Invoked from {@see Module::register()}.
	 */
	public function register(): void {
		add_action( 'wp_login_failed', array( $this, 'loginFailed' ), 10, 2 );
		add_action( 'lost_password', array( $this, 'lostPasswordFailed' ), 10, 1 );
		// Priority 1: must run before BuddyPress's own `login_form_register`
		// handler (default priority 10) so ITS screen never gets a chance to
		// render for a POST — see the class docblock.
		add_action( 'login_form_register', array( $this, 'registerSubmission' ), 1 );
		// Priority 20: after BuddyPress's own `register_url` filter (default 10),
		// which points at its `/register/` signup page — a page INK never
		// publishes ("Page not found"). See {@see registrationUrl()}.
		add_filter( 'register_url', array( $this, 'registrationUrl' ), 20 );
		add_filter( 'gettext', array( $this, 'signInLabel' ), 10, 3 );
	}

	/**
	 * Stop BuddyPress hijacking `wp-login.php?action=register`.
	 *
	 * `bp_core_wpsignup_redirect()` (hooked on `bp_init`, priority 10) sends the
	 * request to `bp_get_signup_page()` — the legacy BuddyPress Register post —
	 * so INK's form submit landed on an unstyled English page. Removing it lets
	 * core's own `register_new_user()` run via {@see registerSubmission()}.
	 *
	 * MUST run before `bp_init` fires. BuddyPress hooks `bp_init` on `init`
	 * priority 10 and loads before ink-core, so Module::register() (also `init`
	 * 10, queued later) is too late. `ink-core.php` therefore wires this on `init`
	 * priority 9 at `plugins_loaded` time.
	 */
	public function releaseWpSignup(): void {
		remove_action( 'bp_init', 'bp_core_wpsignup_redirect', 10 );
	}

	/**
	 * Core `wp-login.php` screens translate "Log In" / "Log in" as "Meld aan",
	 * the label retired sitewide for `teken_in` ({@see \Ink\I18n\Terms}). Swap
	 * the two core msgids on those screens only (button + nav link).
	 *
	 * @param string $translation Translated text so far.
	 * @param string $text        Original (English) msgid.
	 * @param string $domain      Text domain.
	 */
	public function signInLabel( string $translation, string $text, string $domain ): string {
		global $pagenow;

		if ( 'default' !== $domain || 'wp-login.php' !== $pagenow ) {
			return $translation;
		}

		if ( 'Log In' === $text || 'Log in' === $text ) {
			return \Ink\I18n\Terms::label( 'teken_in' );
		}

		return $translation;
	}

	/**
	 * `wp_registration_url()` — used by core's own `wp-login.php` screens for
	 * their "Registreer" link — resolves to INK's own `/registreer/` page
	 * (Fidelity remediation Stage 4, row 11 live bug: it pointed at
	 * BuddyPress's unpublished `/register/`).
	 *
	 * @param string $url The registration URL as filtered so far (ignored).
	 */
	public function registrationUrl( string $url ): string {
		unset( $url );

		return home_url( self::REGISTER_URL_PATH );
	}

	/**
	 * A failed login attempt (`wp_login_failed`) — redirect back to
	 * `/teken-in/` with a notice, preserving the attempted username so the
	 * visitor does not have to retype it (WordPress core's own raw screen does
	 * the same).
	 *
	 * A login blocked by {@see Approval::blockPendingLogin()} gets its own notice
	 * (`wag` / `afgekeur`) instead of the generic `fout`, so the member sees why.
	 *
	 * @param string        $username The attempted (unsanitised) username/e-mail.
	 * @param WP_Error|null $error    The error that failed the login (WP 5.4+).
	 */
	public function loginFailed( string $username, $error = null ): void {
		$notice = self::NOTICE_FAILED;
		if ( $error instanceof WP_Error ) {
			if ( $error->get_error_code() === Approval::ERROR_CODE ) {
				$notice = self::NOTICE_PENDING;
			} elseif ( $error->get_error_code() === Approval::ERROR_CODE_REJECTED ) {
				$notice = self::NOTICE_REJECTED;
			}
		}

		$url = add_query_arg( self::LOGIN_NOTICE_ARG, $notice, home_url( self::LOGIN_URL_PATH ) );
		$url = add_query_arg( 'log', rawurlencode( $username ), $url );

		$this->redirect( $url );
	}

	/**
	 * A failed lost-password submission (`lost_password` fires with the
	 * resulting `WP_Error`, empty when the submission was valid — see
	 * `wp-login.php`'s own `lostpassword`/`retrievepassword` case). The
	 * SUCCESS path needs no hook here: the theme's own hidden `redirect_to`
	 * field already lands it back on `/wagwoord-herstel/` via WordPress
	 * core's own `redirect_to`-respecting behaviour.
	 *
	 * @param WP_Error $errors The lost-password errors (possibly empty).
	 */
	public function lostPasswordFailed( WP_Error $errors ): void {
		if ( ! $errors->has_errors() ) {
			return;
		}

		$this->redirect(
			add_query_arg( self::LOST_NOTICE_ARG, self::NOTICE_FAILED, home_url( self::LOST_URL_PATH ) )
		);
	}

	/**
	 * Pre-empt BuddyPress's `login_form_register` handler on a POST: call
	 * WordPress core's OWN `register_new_user()` (still "auth is used, never
	 * reimplemented" — {@see \Ink\Accounts\RegistrationGuard}'s
	 * `registration_errors` filter still runs, since that filter fires INSIDE
	 * `register_new_user()` regardless of the caller) and redirect to
	 * `/registreer/` with a notice either way. A GET request (the page simply
	 * loading) is left alone — BuddyPress's own directory-page hijack for
	 * THAT case is already closed at the routing level, see
	 * `Ink\Social\AuthPageRelease`.
	 */
	public function registerSubmission(): void {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) )
			: '';

		if ( 'POST' !== $method ) {
			return;
		}

		// No nonce, by design: this is the anonymous registration form that core's own
		// `wp-login.php?action=register` also accepts without one (a visitor has no
		// session to bind a nonce to, and a cached page would serve a stale one).
		// Abuse is gated inside `register_new_user()` by `RegistrationGuard`.
		$user_login = isset( $_POST['user_login'] ) && is_string( $_POST['user_login'] ) ? sanitize_user( wp_unslash( $_POST['user_login'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- anonymous core register form, no nonce by design (see above).
		$user_email = isset( $_POST['user_email'] ) && is_string( $_POST['user_email'] ) ? sanitize_email( wp_unslash( $_POST['user_email'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- anonymous core register form, no nonce by design (see above).

		$errors = register_new_user( $user_login, $user_email );

		if ( is_wp_error( $errors ) ) {
			$this->redirect(
				add_query_arg( self::REGISTER_NOTICE_ARG, self::NOTICE_FAILED, home_url( self::REGISTER_URL_PATH ) )
			);
			return;
		}

		// Validated by `wp_safe_redirect()` in redirect(): off-site hosts are rejected.
		$posted_to   = isset( $_POST['redirect_to'] ) && is_string( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- anonymous core register form, no nonce by design (see above).
		$redirect_to = '' !== $posted_to
			? $posted_to
			: add_query_arg( self::REGISTER_NOTICE_ARG, self::NOTICE_COMPLETE, home_url( self::REGISTER_URL_PATH ) );

		$this->redirect( $redirect_to );
	}

	/**
	 * Redirect to a local URL and end the request. Seam: tests override
	 * {@see halt()} (mirrors `Ink\Forms\ContactForm`'s own redirect/halt seam).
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
