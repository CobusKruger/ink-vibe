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

	public const LOGIN_URL_PATH    = '/meld-aan/';
	public const REGISTER_URL_PATH = '/registreer/';
	public const LOST_URL_PATH     = '/herstel-wagwoord/';
	public const LOST_LEGACY_PATH  = 'wagwoord-herstel';
	public const LOGIN_LEGACY_PATH = 'teken-in';
	public const PROFILE_SLUG      = 'my-profiel';

	public const LOGIN_NOTICE_ARG    = 'meld_aan';
	public const REGISTER_NOTICE_ARG = 'registreer';
	public const LOST_NOTICE_ARG     = 'wagwoord';

	public const NOTICE_FAILED   = 'fout';
	/** Registreer: the per-field error codes (comma-separated) and the retyped username. */
	public const REGISTER_FIELDS_ARG   = 'velde';
	public const REGISTER_USERNAME_ARG = 'gebruiker';
	public const NOTICE_COMPLETE = 'voltooi';
	public const NOTICE_PENDING  = 'wag';
	public const NOTICE_REJECTED = 'afgekeur';
	public const NOTICE_LOGGED_OUT   = 'uit';
	public const NOTICE_NEW_PASSWORD = 'nuut';
	public const NOTICE_INVALID_KEY  = 'ongeldig';
	public const NOTICE_UNKNOWN      = 'onbekend'; // Herstel wagwoord: no such profile (owner ruling D6, 2026-12-05).
	public const STEP_ARG            = 'stap';
	public const STEP_NEW_PASSWORD   = 'nuut';

	/**
	 * The password posted with the Registreer form, only while {@see registerSubmission()}
	 * runs `register_new_user()` (read by {@see passwordErrors()}). Never stored or logged.
	 *
	 * @var string|null
	 */
	private ?string $pending_password = null;

	/**
	 * Register the redirect hooks. Invoked from {@see Module::register()}.
	 */
	public function register(): void {
		add_action( 'wp_login_failed', array( $this, 'loginFailed' ), 10, 2 );
		add_filter( 'registration_errors', array( $this, 'passwordErrors' ), 10, 1 );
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

		// Section 6: the core wp-login.php screens are replaced by INK pages. Each GET
		// is forwarded; POSTs still reach core (auth is used, never reimplemented).
		add_action( 'login_form_login', array( $this, 'forwardLogin' ), 1 );
		add_action( 'login_form_lostpassword', array( $this, 'forwardLostPassword' ), 1 );
		add_action( 'login_form_retrievepassword', array( $this, 'forwardLostPassword' ), 1 );
		add_action( 'login_form_register', array( $this, 'forwardRegister' ), 0 );
		add_action( 'login_form_rp', array( $this, 'resetPassword' ), 1 );
		add_action( 'login_form_resetpass', array( $this, 'resetPassword' ), 1 );
		add_filter( 'login_display_language_dropdown', '__return_false' );

		// D30 (2026-12-05): the remaining core screens (check-your-e-mail, log-out confirmation,
		// password-protected post, privacy confirmation) never show.
		add_action( 'login_form_checkemail', array( $this, 'forwardLogin' ), 1 );
		add_action( 'login_form_logout', array( $this, 'logout' ), 0 );
		add_action( 'login_form_postpass', array( $this, 'forwardHome' ), 0 );
		add_action( 'login_form_confirmaction', array( $this, 'forwardConfirmAction' ), 0 );

		// The old /wagwoord-herstel/ address and the signed-out My profiel.
		add_action( 'template_redirect', array( $this, 'redirectLegacyLost' ), 1 );
		add_action( 'template_redirect', array( $this, 'guardProfile' ), 1 );
	}

	/**
	 * Whether the current request is a GET (or HEAD).
	 */
	private function isGet(): bool {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] )
			? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) )
			: 'GET';

		return 'GET' === $method || 'HEAD' === $method;
	}

	/**
	 * One scalar GET value, sanitised; empty when absent.
	 *
	 * @param string $key The query arg.
	 */
	private function query( string $key ): string {
		return isset( $_GET[ $key ] ) && is_scalar( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_GET[ $key ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only, nothing is written.
	}

	/**
	 * Where a GET on `wp-login.php` (the default login action, incl. the
	 * `checkemail=`, `loggedout=` and `password=changed` screens) belongs. Pure.
	 *
	 * @param array<string, string> $q The relevant query args.
	 * @return string The INK URL path + query (relative to home).
	 */
	public static function loginTarget( array $q ): string {
		$check = $q['checkemail'] ?? '';

		if ( 'confirm' === $check ) {
			return self::LOST_URL_PATH . '?' . self::LOST_NOTICE_ARG . '=gestuur';
		}

		if ( 'registered' === $check ) {
			return self::REGISTER_URL_PATH . '?' . self::REGISTER_NOTICE_ARG . '=' . self::NOTICE_COMPLETE;
		}

		if ( ! empty( $q['loggedout'] ) ) {
			return self::LOGIN_URL_PATH . '?' . self::LOGIN_NOTICE_ARG . '=' . self::NOTICE_LOGGED_OUT;
		}

		if ( 'changed' === ( $q['password'] ?? '' ) ) {
			return self::LOGIN_URL_PATH . '?' . self::LOGIN_NOTICE_ARG . '=' . self::NOTICE_NEW_PASSWORD;
		}

		return self::LOGIN_URL_PATH;
	}

	/**
	 * Forward `wp-login.php` (login action, GET) to the INK Meld aan page or one of its states.
	 */
	public function forwardLogin(): void {
		if ( ! $this->isGet() || '' !== $this->query( 'interim-login' ) ) {
			return;
		}

		$target = self::loginTarget(
			array(
				'checkemail' => $this->query( 'checkemail' ),
				'loggedout'  => $this->query( 'loggedout' ),
				'password'   => $this->query( 'password' ),
			)
		);
		$url    = home_url( $target );

		$redirect_to = $this->query( 'redirect_to' );
		if ( '' !== $redirect_to && self::LOGIN_URL_PATH === $target ) {
			$url = add_query_arg( 'terug', rawurlencode( $redirect_to ), $url );
		}

		$this->redirect( $url );
	}

	/**
	 * `wp-login.php?action=logout`: with a valid token (`wp_logout_url()` carries it), sign out and
	 * land on Meld aan. Without one nothing happens: core would show its stock "do you really want
	 * to log out?" screen, which INK never shows, and signing out on a bare link would let a forged
	 * link (an image on another site) sign a member out (owner ruling D51). The visitor goes back
	 * to where they came from, or home.
	 */
	public function logout(): void {
		if ( ! $this->hasLogoutToken() ) {
			$back = function_exists( 'wp_get_referer' ) ? wp_get_referer() : false;

			$this->redirect( is_string( $back ) && '' !== $back ? $back : home_url( '/' ) );

			return;
		}

		if ( is_user_logged_in() ) {
			wp_logout();
		}

		$this->redirect( add_query_arg( self::LOGIN_NOTICE_ARG, self::NOTICE_LOGGED_OUT, home_url( self::LOGIN_URL_PATH ) ) );
	}

	/**
	 * Whether the request carries the logout nonce WordPress's `wp_logout_url()` adds.
	 */
	private function hasLogoutToken(): bool {
		$token = $this->query( '_wpnonce' );

		return '' !== $token && false !== wp_verify_nonce( $token, 'log-out' );
	}

	/**
	 * A password-protected post's form posts to `wp-login.php?action=postpass`; a plain GET there is
	 * meaningless and goes home. A POST is core's (it sets the cookie and goes back).
	 */
	public function forwardHome(): void {
		if ( $this->isGet() ) {
			$this->redirect( home_url( '/' ) );
		}
	}

	/** The page a privacy-request confirmation ends on (board "Privaatheidsversoek · bevestig"). */
	public const PRIVACY_CONFIRMED_PATH = '/privaatheid-bevestig/';

	/**
	 * A privacy-request confirmation link (`wp-login.php?action=confirmaction`): core would confirm it and
	 * print its own bare "User action confirmed." screen. The confirmation is done here, with core's own
	 * key check and its own `user_request_action_confirmed` action (which notifies the site admin), and the
	 * visitor lands on the INK page; a link that is dead lands on the same page's "ongeldig" state.
	 * A link without its request goes home.
	 */
	public function forwardConfirmAction(): void {
		$request_id = absint( $this->query( 'request_id' ) );
		$key        = $this->query( 'confirm_key' );

		if ( $request_id <= 0 || '' === $key ) {
			$this->redirect( home_url( '/' ) );
			return;
		}

		$page = home_url( self::PRIVACY_CONFIRMED_PATH );

		if ( ! function_exists( 'wp_validate_user_request_key' ) || is_wp_error( wp_validate_user_request_key( $request_id, $key ) ) ) {
			$this->redirect( add_query_arg( 'status', 'ongeldig', $page ) );
			return;
		}

		do_action( 'user_request_action_confirmed', $request_id );
		$this->redirect( $page );
	}

	/**
	 * Forward the core lost-password screen (GET) to Herstel wagwoord; an invalid or
	 * expired reset link (`error=invalidkey|expiredkey`) lands on its own state.
	 */
	public function forwardLostPassword(): void {
		if ( ! $this->isGet() ) {
			return;
		}

		$error = $this->query( 'error' );
		$url   = home_url( self::LOST_URL_PATH );

		if ( 'invalidkey' === $error || 'expiredkey' === $error ) {
			$url = add_query_arg( self::LOST_NOTICE_ARG, self::NOTICE_INVALID_KEY, $url );
		}

		$this->redirect( $url );
	}

	/**
	 * Forward the core register screen (GET) to Registreer. A POST is handled by
	 * {@see registerSubmission()}.
	 */
	public function forwardRegister(): void {
		if ( $this->isGet() ) {
			$this->redirect( home_url( self::REGISTER_URL_PATH ) );
		}
	}

	/**
	 * Set-new-password (`wp-login.php?action=rp`) as a state of Herstel wagwoord.
	 *
	 * The mailed link (`key` + `login`) is left to core, which stores the key in its
	 * cookie and redirects back without it. The key-less GET is then sent to
	 * `/herstel-wagwoord/?stap=nuut`; a POST is validated here with core's own
	 * `check_password_reset_key()` / `reset_password()` and lands on Meld aan.
	 */
	public function resetPassword(): void {
		$cookie  = 'wp-resetpass-' . COOKIEHASH;
		$invalid = add_query_arg( self::LOST_NOTICE_ARG, self::NOTICE_INVALID_KEY, home_url( self::LOST_URL_PATH ) );
		$back    = add_query_arg( self::STEP_ARG, self::STEP_NEW_PASSWORD, home_url( self::LOST_URL_PATH ) );

		if ( $this->isGet() && '' !== $this->query( 'key' ) && '' !== $this->query( 'login' ) ) {
			return; // Core stores the key cookie and redirects back here.
		}

		$user = $this->userFromResetCookie( $cookie );

		if ( ! $user instanceof \WP_User ) {
			$this->redirect( $invalid );
			return;
		}

		if ( $this->isGet() ) {
			$this->redirect( $back );
			return;
		}

		$pass1 = isset( $_POST['pass1'] ) && is_string( $_POST['pass1'] ) ? wp_unslash( $_POST['pass1'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- the signed reset-key cookie authorises this; passwords must not be altered.
		$pass2 = isset( $_POST['pass2'] ) && is_string( $_POST['pass2'] ) ? wp_unslash( $_POST['pass2'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- as above.

		if ( '' === $pass1 || $pass1 !== $pass2 ) {
			$this->redirect( add_query_arg( 'fout', '' === $pass1 ? 'leeg' : 'verskil', $back ) );
			return;
		}

		$errors = new WP_Error();
		do_action( 'validate_password_reset', $errors, $user );

		if ( $errors->has_errors() ) {
			$this->redirect( add_query_arg( 'fout', 'swak', $back ) );
			return;
		}

		reset_password( $user, $pass1 );
		setcookie( $cookie, ' ', time() - YEAR_IN_SECONDS, '/', COOKIE_DOMAIN, is_ssl(), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- mirrors core's own cookie removal.

		$this->redirect( add_query_arg( self::LOGIN_NOTICE_ARG, self::NOTICE_NEW_PASSWORD, home_url( self::LOGIN_URL_PATH ) ) );
	}

	/**
	 * The user a valid reset-key cookie belongs to, else null.
	 *
	 * @param string $cookie The cookie name.
	 */
	private function userFromResetCookie( string $cookie ): ?\WP_User {
		$value = isset( $_COOKIE[ $cookie ] ) && is_string( $_COOKIE[ $cookie ] ) ? wp_unslash( $_COOKIE[ $cookie ] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- split and checked by core below.

		if ( '' === $value || false === strpos( $value, ':' ) ) {
			return null;
		}

		list( $login, $key ) = explode( ':', $value, 2 );
		$user                = check_password_reset_key( $key, $login );

		return $user instanceof \WP_User ? $user : null;
	}

	/**
	 * The old addresses redirect permanently: `/wagwoord-herstel/` to `/herstel-wagwoord/`, `/teken-in/` to `/meld-aan/`.
	 */
	public function redirectLegacyLost(): void {
		$path = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] )
			? (string) wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH )
			: '';

		$target = array(
			self::LOST_LEGACY_PATH  => self::LOST_URL_PATH,
			self::LOGIN_LEGACY_PATH => self::LOGIN_URL_PATH,
			'onboarding'            => Onboarding::URL_PATH,
		)[ trim( $path, '/' ) ] ?? '';

		if ( '' === $target ) {
			return;
		}

		$query = isset( $_SERVER['QUERY_STRING'] ) && is_string( $_SERVER['QUERY_STRING'] ) ? (string) $_SERVER['QUERY_STRING'] : '';

		wp_safe_redirect( home_url( $target ) . ( '' !== $query ? '?' . $query : '' ), 301 );
		$this->halt();
	}

	/**
	 * A signed-out visitor cannot be on "my" profile: send them to Meld aan, and back
	 * to My profiel once signed in.
	 */
	public function guardProfile(): void {
		if ( ! function_exists( 'is_page' ) || ! is_page( self::PROFILE_SLUG ) || is_user_logged_in() ) {
			return;
		}

		$this->redirect( add_query_arg( 'terug', rawurlencode( home_url( '/' . self::PROFILE_SLUG . '/' ) ), home_url( self::LOGIN_URL_PATH ) ) );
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
	 * `/meld-aan/` with a notice, preserving the attempted username so the
	 * visitor does not have to retype it (WordPress core's own raw screen does
	 * the same).
	 *
	 * A login blocked by {@see Approval::blockPendingLogin()} gets its own notice
	 * (`wag` / `afgekeur`) instead of the generic `fout`, so the member sees why; one
	 * blocked by {@see EmailVerification} (e-mail not yet confirmed) gets `onbevestig`,
	 * where Meld aan offers to resend the link.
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
			} elseif ( $error->get_error_code() === EmailVerification::ERROR_CODE ) {
				$notice = EmailVerification::NOTICE_UNVERIFIED;
			}
		}

		$url = add_query_arg( self::LOGIN_NOTICE_ARG, $notice, home_url( self::LOGIN_URL_PATH ) );
		$url = add_query_arg( 'gebruikersnaam', rawurlencode( $username ), $url );

		// A sign-in started from Betaal or an order's pay page keeps its way back after a wrong password.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress core's own login POST; the value is validated as a local URL.
		$back = isset( $_POST['redirect_to'] ) && is_scalar( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( (string) $_POST['redirect_to'] ) ), '' ) : '';

		if ( '' !== $back ) {
			$url = add_query_arg( 'terug', rawurlencode( $back ), $url );
		}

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

		// Owner ruling D6 (2026-12-05): match Registreer, which already says when a username or
		// e-mail is taken. An unknown profile is told so (board WagwoordHerstelFout); an empty
		// field keeps the generic notice.
		$unknown = in_array( $errors->get_error_code(), array( 'invalid_email', 'invalidcombo' ), true );

		$this->redirect(
			add_query_arg( self::LOST_NOTICE_ARG, $unknown ? self::NOTICE_UNKNOWN : self::NOTICE_FAILED, home_url( self::LOST_URL_PATH ) )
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
		// The chosen password (owner ruling D1, 2026-12-05). Never sanitised (that would change it)
		// and never put in a URL; checked by passwordErrors() inside register_new_user().
		$password = isset( $_POST['user_pass'] ) && is_string( $_POST['user_pass'] ) ? wp_unslash( $_POST['user_pass'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- as above; passwords must not be altered.

		$this->pending_password = $password;
		$errors                 = register_new_user( $user_login, $user_email );
		$this->pending_password = null;

		if ( is_wp_error( $errors ) ) {
			$url    = add_query_arg( self::REGISTER_NOTICE_ARG, self::NOTICE_FAILED, home_url( self::REGISTER_URL_PATH ) );
			$fields = self::registrationFieldErrors( $errors );

			if ( array() !== $fields ) {
				$url = add_query_arg( self::REGISTER_FIELDS_ARG, implode( ',', $fields ), $url );

				if ( '' !== $user_login ) {
					$url = add_query_arg( self::REGISTER_USERNAME_ARG, rawurlencode( $user_login ), $url );
				}
			}

			$this->redirect( $url );
			return;
		}

		// Core made the account with a random password; give it the one the person chose,
		// through core's own hashing. The account still has to confirm its e-mail
		// ({@see EmailVerification}) before it can sign in.
		$user_id = (int) $errors;
		if ( $user_id > 0 && '' !== $password ) { // An empty password never gets here (PasswordPolicy).
			wp_set_password( $password, $user_id );
			delete_user_meta( $user_id, 'default_password_nag' );
		}

		// Validated by `wp_safe_redirect()` in redirect(): off-site hosts are rejected.
		$posted_to   = isset( $_POST['redirect_to'] ) && is_string( $_POST['redirect_to'] ) ? esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- anonymous core register form, no nonce by design (see above).
		$redirect_to = '' !== $posted_to
			? $posted_to
			: add_query_arg( self::REGISTER_NOTICE_ARG, self::NOTICE_COMPLETE, home_url( self::REGISTER_URL_PATH ) );

		$this->redirect( $redirect_to );
	}

	/**
	 * `registration_errors`: refuse a Registreer password that breaks {@see PasswordPolicy},
	 * alongside core's own username/e-mail errors. A no-op outside {@see registerSubmission()}.
	 *
	 * The message is never shown: {@see registrationFieldErrors()} maps the code and the
	 * theme owns the copy.
	 *
	 * @param WP_Error $errors The accumulating registration errors.
	 * @return WP_Error
	 */
	public function passwordErrors( WP_Error $errors ): WP_Error {
		if ( null === $this->pending_password ) {
			return $errors;
		}

		$code = PasswordPolicy::check( $this->pending_password );
		if ( null !== $code ) {
			$errors->add( $code, '' );
		}

		return $errors;
	}

	/**
	 * Expose the pending password to tests of {@see passwordErrors()}.
	 *
	 * @param string|null $password The password, or null outside a submission.
	 */
	protected function setPendingPassword( ?string $password ): void {
		$this->pending_password = $password;
	}

	/**
	 * Which Registreer fields a failed registration should flag, as stable codes. Pure.
	 *
	 * The username and the e-mail are reported per field, including an e-mail that is
	 * already registered (owner's choice, 2026-12: flag it, as the as-you-type check
	 * {@see AvailabilityController} does). The guard's block reasons fall back to the
	 * generic notice.
	 *
	 * @param WP_Error $errors The errors from `register_new_user()`.
	 * @return list<string> Codes, in form order, without duplicates.
	 */
	public static function registrationFieldErrors( WP_Error $errors ): array {
		$map = array(
			'empty_username'   => 'gebruiker-leeg',
			'invalid_username' => 'gebruiker-ongeldig',
			'username_exists'  => 'gebruiker-gebruik',
			'empty_email'      => 'epos-leeg',
			'invalid_email'    => 'epos-ongeldig',
			'email_exists'     => 'epos-gebruik',
		);
		// The password comes last on the form (owner ruling D1, 2026-12-05).
		$map[ PasswordPolicy::ERROR_EMPTY ] = 'wagwoord-leeg';
		$map[ PasswordPolicy::ERROR_WEAK ]  = 'wagwoord-swak';

		$found = array();

		foreach ( $errors->get_error_codes() as $code ) {
			if ( isset( $map[ $code ] ) ) {
				$found[ $map[ $code ] ] = true;
			}
		}

		return array_values( array_intersect( array_values( $map ), array_keys( $found ) ) );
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
