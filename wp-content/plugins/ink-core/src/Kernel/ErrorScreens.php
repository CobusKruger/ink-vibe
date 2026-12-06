<?php
/**
 * INK's own "no access" and "link expired" screens (boards FoutGeenToegang and FoutSkakelVerval).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * A visitor never meets WordPress's stock "The link you followed has expired" or bare 403 screen:
 * a form posted to `admin-post.php` (Mandjie, a membership renewal, a notification setting) whose
 * nonce has gone stale lands on the Skakel het verval page, and one WordPress refuses outright
 * lands on Jy het nie toegang nie. Both are system Pages ({@see SystemPages}); wp-admin is exempt.
 *
 * @package Ink\Core
 */
final class ErrorScreens {

	/**
	 * The Page a stale link lands on.
	 *
	 * @var string
	 */
	public const EXPIRED_SLUG = 'skakel-verval';

	/**
	 * The Page a refused request lands on.
	 *
	 * @var string
	 */
	public const DENIED_SLUG = 'geen-toegang';

	/**
	 * Wire the screens.
	 */
	public static function register(): void {
		add_action( 'check_admin_referer', self::onNonce( ... ), 10, 2 );
		add_filter( 'wp_die_handler', self::dieHandler( ... ), 20 );
		add_action( 'template_redirect', self::statusHeader( ... ), 1 );
	}

	/**
	 * The path of a screen. Pure.
	 *
	 * @param string $slug One of the slugs above.
	 * @return string
	 */
	public static function path( string $slug ): string {
		return '/' . $slug . '/';
	}

	/**
	 * The HTTP status a screen answers with. Pure.
	 *
	 * @param string $slug A page slug.
	 * @return int 0 for a page that is not one of these screens.
	 */
	public static function statusFor( string $slug ): int {
		return match ( $slug ) {
			self::EXPIRED_SLUG => 410,
			self::DENIED_SLUG  => 403,
			default            => 0,
		};
	}

	/**
	 * Whether a request is a form posted to the front end's `admin-post.php`, not something done in
	 * wp-admin or by script. Pure.
	 *
	 * @param string $script  The request's script name.
	 * @param string $referer The referring URL.
	 * @param string $admin   The wp-admin URL.
	 * @param bool   $ajax    Whether it is an AJAX, REST or CLI request.
	 * @return bool
	 */
	public static function isVisitorForm( string $script, string $referer, string $admin, bool $ajax ): bool {
		return ! $ajax && str_ends_with( $script, 'admin-post.php' ) && ! ( '' !== $referer && '' !== $admin && str_starts_with( $referer, $admin ) );
	}

	/**
	 * `check_admin_referer`: a failed nonce on a visitor's form goes to Skakel het verval, not
	 * WordPress's own screen.
	 *
	 * @param mixed $action The nonce action.
	 * @param mixed $result false, or 1/2 for a valid nonce.
	 */
	public static function onNonce( mixed $action, mixed $result ): void {
		unset( $action );

		if ( false !== $result || ! self::visitorForm() ) {
			return;
		}

		wp_safe_redirect( home_url( self::path( self::EXPIRED_SLUG ) ) );
		exit;
	}

	/**
	 * `wp_die_handler`: a refusal (401/403) of a visitor's form goes to Jy het nie toegang nie.
	 * Anything else keeps WordPress's handler.
	 *
	 * @param mixed $handler The handler so far.
	 * @return mixed
	 */
	public static function dieHandler( mixed $handler ): mixed {
		if ( ! self::visitorForm() ) {
			return $handler;
		}

		return static function ( mixed $message, mixed $title = '', mixed $args = array() ) use ( $handler ): void {
			$response = is_int( $args ) ? $args : ( is_array( $args ) && isset( $args['response'] ) && is_scalar( $args['response'] ) ? (int) $args['response'] : 0 );

			if ( in_array( $response, array( 401, 403 ), true ) ) {
				wp_safe_redirect( home_url( self::path( self::DENIED_SLUG ) ) );
				exit;
			}

			if ( is_callable( $handler ) ) {
				$handler( $message, $title, $args );
			}
		};
	}

	/**
	 * The status line of the two screens.
	 */
	public static function statusHeader(): void {
		foreach ( array( self::EXPIRED_SLUG, self::DENIED_SLUG ) as $slug ) {
			if ( function_exists( 'is_page' ) && is_page( $slug ) ) {
				status_header( self::statusFor( $slug ) );
				nocache_headers();
				return;
			}
		}
	}

	/**
	 * Whether the current request is a visitor's form posted to `admin-post.php`.
	 *
	 * @return bool
	 */
	private static function visitorForm(): bool {
		$script = isset( $_SERVER['SCRIPT_NAME'] ) && is_string( $_SERVER['SCRIPT_NAME'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) : '';
		$ajax   = ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI );
		$ref    = function_exists( 'wp_get_referer' ) ? wp_get_referer() : false;

		return self::isVisitorForm( $script, is_string( $ref ) ? $ref : '', (string) admin_url(), $ajax );
	}
}
