<?php
/**
 * REST: is a gebruikersnaam / e-pos still free? — `ink/v1/registreer/beskikbaar`.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Accounts;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * The Registreer page's as-you-type field check (canvas board RegistreerFout): the
 * username or e-mail field shows "already in use" before the visitor clicks Registreer.
 *
 * `POST` (the e-mail stays out of URLs and access logs) with `veld` (`gebruiker`|`epos`)
 * and `waarde`; answers only `{ "status": "available"|"taken"|"invalid" }`. The checks
 * mirror WordPress core's own `register_new_user()`, which still decides on submit (the
 * no-JS fallback is {@see AuthRedirects::registrationFieldErrors()}).
 *
 * Abuse: the request must carry the page's `wp_rest` nonce (checked here, since core
 * only checks it for signed-in cookies), and each IP gets {@see MAX_CHECKS} checks per
 * {@see WINDOW_SECONDS}. Reporting a taken e-mail is the owner's choice (2026-12).
 *
 * @package Ink\Core
 */
class AvailabilityController {

	private const NAMESPACE = 'ink/v1';
	private const ROUTE     = '/registreer/beskikbaar';

	public const FIELD_USERNAME = 'gebruiker';
	public const FIELD_EMAIL    = 'epos';

	public const STATUS_AVAILABLE = 'available';
	public const STATUS_TAKEN     = 'taken';
	public const STATUS_INVALID   = 'invalid';

	/** Checks per IP per window (debounced typing on two fields stays well under it). */
	public const MAX_CHECKS = 40;

	/** The rate-limit window, in seconds (10 minutes). */
	public const WINDOW_SECONDS = 600;

	/** WordPress's own user_login column limit. */
	private const USERNAME_MAX = 60;

	/**
	 * Register the route on `rest_api_init`.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'registerRoutes' ) );
	}

	/**
	 * Register `POST ink/v1/registreer/beskikbaar`.
	 */
	public function registerRoutes(): void {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'handle' ),
				'permission_callback' => array( $this, 'permission' ),
				'args'                => array(
					'veld'   => array(
						'type'     => 'string',
						'enum'     => array( self::FIELD_USERNAME, self::FIELD_EMAIL ),
						'required' => true,
					),
					'waarde' => array(
						'type'     => 'string',
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * Anyone with the page's nonce (the form is anonymous).
	 *
	 * @param WP_REST_Request $request The request.
	 * @return true|WP_Error
	 */
	public function permission( WP_REST_Request $request ) {
		if ( ! $this->nonceValid( $request ) ) {
			return new WP_Error( 'ink_beskikbaar_nonce', 'Ongeldige versoek.', array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * Rate-limit, then classify the value.
	 *
	 * @param WP_REST_Request $request The request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function handle( WP_REST_Request $request ) {
		if ( $this->checkCount() >= self::MAX_CHECKS ) {
			return new WP_Error( 'ink_beskikbaar_rate', 'Te veel versoeke.', array( 'status' => 429 ) );
		}

		$this->recordCheck();

		$field = (string) $request->get_param( 'veld' );
		$value = (string) $request->get_param( 'waarde' );

		$status = self::FIELD_EMAIL === $field ? self::emailStatus( $value ) : self::usernameStatus( $value );

		return new WP_REST_Response( array( 'status' => $status ) );
	}

	/**
	 * A username's status, in `register_new_user()`'s order: empty or invalid, then taken.
	 *
	 * @param string $raw The typed username.
	 */
	public static function usernameStatus( string $raw ): string {
		$login = sanitize_user( $raw );

		if ( '' === $login || ! validate_username( $raw ) || mb_strlen( $login ) > self::USERNAME_MAX ) {
			return self::STATUS_INVALID;
		}

		$illegal = array_map( 'strtolower', (array) apply_filters( 'illegal_user_logins', array() ) );
		if ( in_array( strtolower( $login ), $illegal, true ) ) {
			return self::STATUS_INVALID;
		}

		return username_exists( $login ) ? self::STATUS_TAKEN : self::STATUS_AVAILABLE;
	}

	/**
	 * An e-mail's status, in `register_new_user()`'s order: empty or invalid, then taken.
	 *
	 * @param string $raw The typed e-mail.
	 */
	public static function emailStatus( string $raw ): string {
		$email = sanitize_email( $raw );

		if ( '' === $email || ! is_email( $email ) ) {
			return self::STATUS_INVALID;
		}

		return email_exists( $email ) ? self::STATUS_TAKEN : self::STATUS_AVAILABLE;
	}

	/**
	 * Whether the request carries a valid `wp_rest` nonce. Overridable seam.
	 *
	 * @param WP_REST_Request $request The request.
	 */
	protected function nonceValid( WP_REST_Request $request ): bool {
		$nonce = (string) $request->get_header( 'X-WP-Nonce' );

		return '' !== $nonce && false !== wp_verify_nonce( $nonce, 'wp_rest' );
	}

	/**
	 * This IP's checks in the current window. Overridable seam (transient).
	 */
	protected function checkCount(): int {
		$ip = $this->requesterIp();
		if ( '' === $ip ) {
			return 0; // No IP: never one shared bucket for everyone.
		}

		$count = get_transient( self::rateKey( $ip ) );

		return is_numeric( $count ) ? (int) $count : 0;
	}

	/**
	 * Count this check. Overridable seam (transient).
	 */
	protected function recordCheck(): void {
		$ip = $this->requesterIp();
		if ( '' === $ip ) {
			return;
		}

		set_transient( self::rateKey( $ip ), $this->checkCount() + 1, self::WINDOW_SECONDS );
	}

	/**
	 * The requester IP (the rate-limit key). Overridable seam.
	 */
	protected function requesterIp(): string {
		return RegistrationGuard::clientIp();
	}

	/**
	 * The transient key for an IP's window.
	 *
	 * @param string $ip The requester IP.
	 */
	private static function rateKey( string $ip ): string {
		return 'ink_reg_beskikbaar_' . md5( $ip );
	}
}
