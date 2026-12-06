<?php
/**
 * Unit tests for the auth-flow redirect glue (Epic 19 auth fidelity pass).
 *
 * Target: {@see \Ink\Accounts\AuthRedirects}. Confirms each hook redirects to
 * the theme's own page with the right notice slug (or is a clean no-op on the
 * WordPress-native happy path), and that {@see AuthRedirects::registerSubmission()}
 * pre-empts BuddyPress's `login_form_register` handler correctly: it still
 * calls WordPress core's OWN `register_new_user()` — auth stays used, never
 * reimplemented — but decides the redirect itself.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Accounts;

use Ink\Accounts\AuthRedirects;
use Brain\Monkey;
use Brain\Monkey\Functions;
use WP_Error;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( 'home_url' )->alias( static fn ( string $path = '' ): string => 'https://ink.test' . $path );
	Functions\when( 'add_query_arg' )->alias(
		static function ( string $key, string $value, string $url ): string {
			$separator = false === strpos( $url, '?' ) ? '?' : '&';
			return $url . $separator . $key . '=' . $value;
		}
	);
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->alias( static fn ( string $v ): string => trim( strip_tags( $v ) ) );
	Functions\when( 'sanitize_user' )->alias( static fn ( string $v ): string => trim( strip_tags( $v ) ) );
	Functions\when( 'sanitize_email' )->alias( static fn ( string $v ): string => trim( strip_tags( $v ) ) );
	Functions\when( 'esc_url_raw' )->returnArg( 1 );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * A halt-overridden subclass so a redirect doesn't actually `exit` the test
 * process — mirrors the seam-override testing shape used elsewhere for
 * redirect/halt collaborators in this codebase.
 */
function ink_auth_redirects_testable(): AuthRedirects {
	return new class() extends AuthRedirects {
		public bool $halted = false;

		protected function halt(): void {
			$this->halted = true;
		}
	};
}

// --- loginFailed() ---

test( 'loginFailed redirects to meld-aan with the failed notice and preserves the username', function (): void {
	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/meld-aan/?meld_aan=fout&gebruikersnaam=toets%40ink.test' );

	$sut = ink_auth_redirects_testable();
	$sut->loginFailed( 'toets@ink.test' );

	expect( $sut->halted )->toBeTrue();
} );

test( 'loginFailed keeps the way back of a sign-in started from Betaal', function (): void {
	Functions\when( 'wp_validate_redirect' )->returnArg( 1 );
	$_POST['redirect_to'] = 'https://ink.test/betaal/bestelling-betaal/12/?key=wc_order_x';

	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/meld-aan/?meld_aan=fout&gebruikersnaam=toets&terug=https%3A%2F%2Fink.test%2Fbetaal%2Fbestelling-betaal%2F12%2F%3Fkey%3Dwc_order_x' );

	ink_auth_redirects_testable()->loginFailed( 'toets' );

	unset( $_POST['redirect_to'] );
} );

test( 'loginFailed sends a pending-approval login to the wag notice', function (): void {
	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/meld-aan/?meld_aan=wag&gebruikersnaam=toets' );

	$sut = ink_auth_redirects_testable();
	$sut->loginFailed( 'toets', new WP_Error( \Ink\Accounts\Approval::ERROR_CODE, 'x' ) );
} );

test( 'loginFailed sends a rejected login to the afgekeur notice', function (): void {
	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/meld-aan/?meld_aan=afgekeur&gebruikersnaam=toets' );

	$sut = ink_auth_redirects_testable();
	$sut->loginFailed( 'toets', new WP_Error( \Ink\Accounts\Approval::ERROR_CODE_REJECTED, 'x' ) );
} );

test( 'loginFailed sends an unverified-e-mail login to the onbevestig notice', function (): void {
	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/meld-aan/?meld_aan=onbevestig&gebruikersnaam=toets' );

	$sut = ink_auth_redirects_testable();
	$sut->loginFailed( 'toets', new WP_Error( \Ink\Accounts\EmailVerification::ERROR_CODE, '' ) );
} );

test( 'loginFailed keeps the generic notice for a wrong password', function (): void {
	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/meld-aan/?meld_aan=fout&gebruikersnaam=toets' );

	$sut = ink_auth_redirects_testable();
	$sut->loginFailed( 'toets', new WP_Error( 'incorrect_password', 'x' ) );
} );

// --- registrationUrl() ---

test( 'registrationUrl replaces any earlier registration URL (BuddyPress /register/) with /registreer/', function (): void {
	$sut = ink_auth_redirects_testable();

	expect( $sut->registrationUrl( 'https://ink.test/register/' ) )->toBe( 'https://ink.test/registreer/' );
} );

test( 'register hooks registrationUrl onto register_url after BuddyPress (priority 20)', function (): void {
	// A named instance: Brain Monkey cannot stringify an anonymous-class callback.
	$sut = new AuthRedirects();
	$sut->register();

	expect( has_filter( 'register_url', array( $sut, 'registrationUrl' ) ) )->toBe( 20 );
} );

test( 'releaseWpSignup unhooks BuddyPress\'s wp-signup redirect from bp_init', function (): void {
	add_action( 'bp_init', 'bp_core_wpsignup_redirect', 10 );

	( new AuthRedirects() )->releaseWpSignup();

	expect( has_action( 'bp_init', 'bp_core_wpsignup_redirect' ) )->toBeFalse();
} );

// --- lostPasswordFailed() ---

test( 'lostPasswordFailed tells an unknown profile so (owner ruling D6, 2026-12-05)', function (): void {
	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/herstel-wagwoord/?wagwoord=onbekend' );

	$sut = ink_auth_redirects_testable();
	$sut->lostPasswordFailed( new WP_Error( 'invalid_email', 'Unknown email address.' ) );

	expect( $sut->halted )->toBeTrue();
} );

test( 'lostPasswordFailed keeps the failed notice for an empty field', function (): void {
	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/herstel-wagwoord/?wagwoord=fout' );

	$sut = ink_auth_redirects_testable();
	$sut->lostPasswordFailed( new WP_Error( 'empty_username', 'Enter a username or email address.' ) );
} );

test( 'loginTarget maps each core wp-login.php screen to an INK page or state', function (): void {
	expect( AuthRedirects::loginTarget( array() ) )->toBe( '/meld-aan/' )
		->and( AuthRedirects::loginTarget( array( 'checkemail' => 'confirm' ) ) )->toBe( '/herstel-wagwoord/?wagwoord=gestuur' )
		->and( AuthRedirects::loginTarget( array( 'checkemail' => 'registered' ) ) )->toBe( '/registreer/?registreer=voltooi' )
		->and( AuthRedirects::loginTarget( array( 'loggedout' => 'true' ) ) )->toBe( '/meld-aan/?meld_aan=uit' )
		->and( AuthRedirects::loginTarget( array( 'password' => 'changed' ) ) )->toBe( '/meld-aan/?meld_aan=nuut' );
} );

test( 'the lost-password address is /herstel-wagwoord/ and the old one is kept as the legacy path', function (): void {
	expect( AuthRedirects::LOST_URL_PATH )->toBe( '/herstel-wagwoord/' )
		->and( AuthRedirects::LOST_LEGACY_PATH )->toBe( 'wagwoord-herstel' );
} );

test( 'forwardLostPassword sends a dead reset link to the ongeldig state', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$_GET['error']             = 'expiredkey';

	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/herstel-wagwoord/?wagwoord=ongeldig' );

	$sut = ink_auth_redirects_testable();
	$sut->forwardLostPassword();

	expect( $sut->halted )->toBeTrue();
	unset( $_GET['error'] );
} );

test( 'forwardRegister and forwardLogin leave a POST to core', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'POST';

	Functions\expect( 'wp_safe_redirect' )->never();

	$sut = ink_auth_redirects_testable();
	$sut->forwardRegister();
	$sut->forwardLogin();

	expect( $sut->halted )->toBeFalse();
} );

test( 'forwardLogin sends a GET on wp-login.php to Meld aan, keeping redirect_to', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'GET';
	$_GET['redirect_to']       = 'https://ink.test/my-profiel/';

	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/meld-aan/?terug=' . rawurlencode( 'https://ink.test/my-profiel/' ) );

	$sut = ink_auth_redirects_testable();
	$sut->forwardLogin();

	expect( $sut->halted )->toBeTrue();
	unset( $_GET['redirect_to'] );
} );

test( 'lostPasswordFailed is a no-op (no redirect) when the WP_Error carries no actual errors', function (): void {
	Functions\expect( 'wp_safe_redirect' )->never();

	$sut = ink_auth_redirects_testable();
	$sut->lostPasswordFailed( new WP_Error() );

	expect( $sut->halted )->toBeFalse();
} );

// --- registerSubmission() ---

test( 'registerSubmission is a no-op on a GET request (BuddyPress/WP handle page rendering normally)', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'GET';

	Functions\expect( 'register_new_user' )->never();
	Functions\expect( 'wp_safe_redirect' )->never();

	$sut = ink_auth_redirects_testable();
	$sut->registerSubmission();

	expect( $sut->halted )->toBeFalse();
} );

test( 'registerSubmission redirects to registreer with the failed notice when register_new_user() errors', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST['user_login']       = 'nuwelid';
	$_POST['user_email']       = 'nuwelid@ink.test';

	Functions\expect( 'register_new_user' )
		->once()
		->with( 'nuwelid', 'nuwelid@ink.test' )
		->andReturn( new WP_Error( 'username_exists','Sorry, that username already exists!' ) );

	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/registreer/?registreer=fout&velde=gebruiker-gebruik&gebruiker=nuwelid' );

	$sut = ink_auth_redirects_testable();
	$sut->registerSubmission();

	expect( $sut->halted )->toBeTrue();

	unset( $_POST['user_login'], $_POST['user_email'] );
} );

test( 'registerSubmission flags an already-registered e-mail on its field (owner choice, 2026-12)', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST['user_login']       = 'nuwelid';
	$_POST['user_email']       = 'nuwelid@ink.test';

	Functions\expect( 'register_new_user' )->once()->andReturn( new WP_Error( 'email_exists', 'Sorry, that email address is already used!' ) );
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/registreer/?registreer=fout&velde=epos-gebruik&gebruiker=nuwelid' );

	$sut = ink_auth_redirects_testable();
	$sut->registerSubmission();

	expect( $sut->halted )->toBeTrue();

	unset( $_POST['user_login'], $_POST['user_email'] );
} );

test( 'registrationFieldErrors maps WordPress error codes to field codes in form order', function (): void {
	$errors = new WP_Error();
	$errors->add( 'invalid_email', 'x' );
	$errors->add( 'username_exists', 'x' );
	$errors->add( 'invalid_email', 'again' );

	expect( AuthRedirects::registrationFieldErrors( $errors ) )->toBe( array( 'gebruiker-gebruik', 'epos-ongeldig' ) );
} );

test( 'registrationFieldErrors maps e-mail-exists to its field code', function (): void {
	$errors = new WP_Error();
	$errors->add( 'email_exists', 'x' );
	$errors->add( 'username_exists', 'x' );

	expect( AuthRedirects::registrationFieldErrors( $errors ) )->toBe( array( 'gebruiker-gebruik', 'epos-gebruik' ) );
} );

test( 'registrationFieldErrors ignores guard block reasons', function (): void {
	$errors = new WP_Error();
	$errors->add( 'ink_reg_honeypot', 'x' );

	expect( AuthRedirects::registrationFieldErrors( $errors ) )->toBe( array() );
	expect( AuthRedirects::registrationFieldErrors( new WP_Error() ) )->toBe( array() );
} );

test( 'registerSubmission redirects to registreer with the complete notice on success, when no redirect_to was posted', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST['user_login']       = 'nuwelid';
	$_POST['user_email']       = 'nuwelid@ink.test';

	Functions\expect( 'register_new_user' )->once()->andReturn( 42 );

	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/registreer/?registreer=voltooi' );

	$sut = ink_auth_redirects_testable();
	$sut->registerSubmission();

	expect( $sut->halted )->toBeTrue();

	unset( $_POST['user_login'], $_POST['user_email'] );
} );

test( 'registerSubmission honours a posted redirect_to on success (non-vacuous — differs from the default)', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST['user_login']       = 'nuwelid';
	$_POST['user_email']       = 'nuwelid@ink.test';
	$_POST['redirect_to']      = 'https://ink.test/welkom/';

	Functions\expect( 'register_new_user' )->once()->andReturn( 42 );

	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( 'https://ink.test/welkom/' );

	$sut = ink_auth_redirects_testable();
	$sut->registerSubmission();

	expect( $sut->halted )->toBeTrue();

	unset( $_POST['user_login'], $_POST['user_email'], $_POST['redirect_to'] );
} );

test( 'registerSubmission sanitises posted credentials before handing them to register_new_user()', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST['user_login']       = '  <b>nuwelid</b> ';
	$_POST['user_email']       = ' nuwelid@ink.test<script>';

	Functions\expect( 'register_new_user' )
		->once()
		->with( 'nuwelid', 'nuwelid@ink.test' )
		->andReturn( 42 );
	Functions\expect( 'wp_safe_redirect' )->once();

	$sut = ink_auth_redirects_testable();
	$sut->registerSubmission();

	expect( $sut->halted )->toBeTrue();

	unset( $_POST['user_login'], $_POST['user_email'] );
} );

// --- password (owner ruling D1, 2026-12-05) ---

test( 'registerSubmission gives the new account the chosen password through core, and keeps it out of the URL', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST['user_login']       = 'nuwelid';
	$_POST['user_email']       = 'nuwelid@ink.test';
	$_POST['user_pass']        = 'Geheim12345';

	Functions\expect( 'register_new_user' )->once()->andReturn( 42 );
	Functions\expect( 'wp_set_password' )->once()->with( 'Geheim12345', 42 );
	Functions\expect( 'delete_user_meta' )->once()->with( 42, 'default_password_nag' );
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/registreer/?registreer=voltooi' );

	$sut = ink_auth_redirects_testable();
	$sut->registerSubmission();

	unset( $_POST['user_login'], $_POST['user_email'], $_POST['user_pass'] );
} );

test( 'registerSubmission sets no password and keeps it out of the URL when registration fails', function (): void {
	$_SERVER['REQUEST_METHOD'] = 'POST';
	$_POST['user_login']       = 'nuwelid';
	$_POST['user_email']       = 'nuwelid@ink.test';
	$_POST['user_pass']        = 'kort';

	Functions\expect( 'register_new_user' )->once()->andReturn( new WP_Error( \Ink\Accounts\PasswordPolicy::ERROR_WEAK, '' ) );
	Functions\expect( 'wp_set_password' )->never();
	Functions\expect( 'wp_safe_redirect' )
		->once()
		->with( \Mockery::on( static fn ( string $url ): bool => str_contains( $url, 'velde=wagwoord-swak' ) && ! str_contains( $url, 'kort' ) && ! str_contains( $url, 'nuwelid%40' ) && ! str_contains( $url, 'nuwelid@' ) ) );

	$sut = ink_auth_redirects_testable();
	$sut->registerSubmission();

	unset( $_POST['user_login'], $_POST['user_email'], $_POST['user_pass'] );
} );

test( 'passwordErrors adds the policy code only while a Registreer submission runs', function (): void {
	$sut = new class() extends AuthRedirects {
		public function with( ?string $password ): void {
			$this->setPendingPassword( $password );
		}
	};

	expect( $sut->passwordErrors( new WP_Error() )->has_errors() )->toBeFalse();

	$sut->with( '' );
	expect( $sut->passwordErrors( new WP_Error() )->get_error_codes() )->toBe( array( \Ink\Accounts\PasswordPolicy::ERROR_EMPTY ) );

	$sut->with( 'kortkort1' );
	expect( $sut->passwordErrors( new WP_Error() )->get_error_codes() )->toBe( array( \Ink\Accounts\PasswordPolicy::ERROR_WEAK ) );

	$sut->with( 'langgenoeg1' );
	expect( $sut->passwordErrors( new WP_Error() )->has_errors() )->toBeFalse();
} );

test( 'registrationFieldErrors puts the password codes after the username and e-mail', function (): void {
	$errors = new WP_Error();
	$errors->add( \Ink\Accounts\PasswordPolicy::ERROR_WEAK, '' );
	$errors->add( 'email_exists', 'x' );

	expect( AuthRedirects::registrationFieldErrors( $errors ) )->toBe( array( 'epos-gebruik', 'wagwoord-swak' ) );

	$empty = new WP_Error();
	$empty->add( \Ink\Accounts\PasswordPolicy::ERROR_EMPTY, '' );
	expect( AuthRedirects::registrationFieldErrors( $empty ) )->toBe( array( 'wagwoord-leeg' ) );
} );

test( 'a good privacy-request link is confirmed here and lands on the INK page', function (): void {
	$_GET['request_id']  = '77';
	$_GET['confirm_key'] = 'sleutel';
	Functions\when( 'absint' )->alias( static fn ( $v ): int => abs( (int) $v ) );
	Functions\when( 'wp_validate_user_request_key' )->justReturn( (object) array( 'ID' => 77 ) );
	Functions\when( 'is_wp_error' )->justReturn( false );
	Functions\expect( 'do_action' )->once()->with( 'user_request_action_confirmed', 77 );
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/privaatheid-bevestig/' );

	$sut = ink_auth_redirects_testable();
	$sut->forwardConfirmAction();

	expect( $sut->halted )->toBeTrue();
	unset( $_GET['request_id'], $_GET['confirm_key'] );
} );

test( 'a dead privacy-request link lands on the ongeldig state and confirms nothing', function (): void {
	$_GET['request_id']  = '77';
	$_GET['confirm_key'] = 'sleutel';
	Functions\when( 'absint' )->alias( static fn ( $v ): int => abs( (int) $v ) );
	Functions\when( 'wp_validate_user_request_key' )->justReturn( new WP_Error( 'x' ) );
	Functions\when( 'is_wp_error' )->justReturn( true );
	Functions\expect( 'do_action' )->never();
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/privaatheid-bevestig/?status=ongeldig' );

	$sut = ink_auth_redirects_testable();
	$sut->forwardConfirmAction();
	unset( $_GET['request_id'], $_GET['confirm_key'] );
} );

test( 'a privacy-request link without its request goes home', function (): void {
	Functions\when( 'absint' )->alias( static fn ( $v ): int => abs( (int) $v ) );
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/' );

	ink_auth_redirects_testable()->forwardConfirmAction();
} );

// --- logout() (owner ruling D51) ---

test( 'logout with a valid token signs out and lands on Meld aan', function (): void {
	$_GET['_wpnonce'] = 'goeie';

	Functions\expect( 'wp_verify_nonce' )->once()->with( 'goeie', 'log-out' )->andReturn( 1 );
	Functions\when( 'is_user_logged_in' )->justReturn( true );
	Functions\expect( 'wp_logout' )->once();
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/meld-aan/?meld_aan=uit' );

	$sut = ink_auth_redirects_testable();
	$sut->logout();

	expect( $sut->halted )->toBeTrue();

	unset( $_GET['_wpnonce'] );
} );

test( 'logout without a token does not sign out and goes home, not to core\'s confirmation screen', function (): void {
	Functions\when( 'is_user_logged_in' )->justReturn( true );
	Functions\when( 'wp_get_referer' )->justReturn( false );
	Functions\expect( 'wp_logout' )->never();
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/' );

	$sut = ink_auth_redirects_testable();
	$sut->logout();

	expect( $sut->halted )->toBeTrue();
} );

test( 'logout with a forged token does not sign out and returns to the page it came from', function (): void {
	$_GET['_wpnonce'] = 'vals';

	Functions\when( 'wp_verify_nonce' )->justReturn( false );
	Functions\when( 'is_user_logged_in' )->justReturn( true );
	Functions\when( 'wp_get_referer' )->justReturn( 'https://ink.test/ontdek/' );
	Functions\expect( 'wp_logout' )->never();
	Functions\expect( 'wp_safe_redirect' )->once()->with( 'https://ink.test/ontdek/' );

	ink_auth_redirects_testable()->logout();

	unset( $_GET['_wpnonce'] );
} );
