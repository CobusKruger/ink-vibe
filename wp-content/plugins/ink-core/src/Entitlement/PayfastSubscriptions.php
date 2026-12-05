<?php
/**
 * The few Payfast subscription API calls INK makes (Story 4.9).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * A small client for Payfast's subscription API (`api.payfast.co.za/subscriptions/{token}/…`):
 * pause, unpause, cancel and update. It reads the merchant id, passphrase and sandbox switch
 * from the installed WooCommerce Payfast gateway's own settings (`woocommerce_payfast_settings`),
 * so there is no second place to configure Payfast and no credential in code. In sandbox mode
 * every call carries `?testing=true`, as the gateway's own client does.
 *
 * Why INK has its own client: the gateway's `api_request()` is built for WooCommerce
 * Subscriptions (ad-hoc tokens) and always overwrites the request headers, so a body-less
 * `unpause` cannot carry the `content-length: 0` Payfast needs. The signing rule is the
 * gateway's ({@see apiSignature()}: the headers and body with the passphrase, sorted by key,
 * empty values skipped, URL-encoded, MD5).
 *
 * The ITN signature rule ({@see itnSignature()}) lives here too, for the renewal ITNs INK
 * handles itself ({@see RecurringBilling::onItn()}).
 *
 * Not `final`: {@see settings()} and {@see send()} are seams.
 *
 * @package Ink\Core
 */
class PayfastSubscriptions {

	/** The API base. */
	public const API = 'https://api.payfast.co.za/subscriptions/';

	/** The gateway's settings option. */
	public const SETTINGS_OPTION = 'woocommerce_payfast_settings';

	/**
	 * Pause the subscription for one cycle: the next charge is skipped (used on cancel, so the
	 * member is not charged at the end of the term while they can still revoke).
	 *
	 * @param string $token The subscription token.
	 * @return bool Whether Payfast accepted it.
	 */
	public function pause( string $token ): bool {
		return $this->call( 'PUT', $token, 'pause', array( 'cycles' => 1 ) );
	}

	/**
	 * Resume a paused subscription ("Herroep kansellasie").
	 *
	 * @param string $token The subscription token.
	 * @return bool
	 */
	public function unpause( string $token ): bool {
		return $this->call( 'PUT', $token, 'unpause' );
	}

	/**
	 * Cancel the subscription for good.
	 *
	 * @param string $token The subscription token.
	 * @return bool
	 */
	public function cancel( string $token ): bool {
		return $this->call( 'PUT', $token, 'cancel' );
	}

	/**
	 * Change the amount and frequency of every later charge (switching term).
	 *
	 * @param string          $token  The subscription token.
	 * @param int             $amount The new amount in cents.
	 * @param LidmaatskapTerm $term   The new term (its billing frequency).
	 * @return bool
	 */
	public function update( string $token, int $amount, LidmaatskapTerm $term ): bool {
		return $this->call(
			'PATCH',
			$token,
			'update',
			array(
				'amount'    => $amount,
				'frequency' => $term->payfastFrequency(),
			)
		);
	}

	/**
	 * The API request signature. Pure.
	 *
	 * @param array<string, scalar> $vars       Headers (merchant-id, version, timestamp) and body.
	 * @param string                $passphrase The merchant passphrase ('' when none).
	 * @return string
	 */
	public static function apiSignature( array $vars, string $passphrase ): string {
		if ( '' !== $passphrase ) {
			$vars['passphrase'] = $passphrase;
		}

		ksort( $vars );

		$pairs = array();

		foreach ( $vars as $key => $value ) {
			if ( '' === (string) $value ) {
				continue;
			}

			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.urlencode_urlencode -- Payfast signs urlencode() output, as the gateway does.
			$pairs[] = $key . '=' . urlencode( (string) $value );
		}

		return md5( implode( '&', $pairs ) );
	}

	/**
	 * The ITN signature, over the posted fields in the order Payfast sent them. Pure.
	 *
	 * @param array<string, mixed> $data       The ITN post data.
	 * @param string               $passphrase The merchant passphrase ('' when none).
	 * @return string
	 */
	public static function itnSignature( array $data, string $passphrase ): string {
		$pairs = array();

		foreach ( $data as $key => $value ) {
			if ( 'signature' === $key || ! is_scalar( $value ) ) {
				continue;
			}

			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.urlencode_urlencode -- Payfast signs urlencode() output.
			$pairs[] = $key . '=' . urlencode( (string) $value );
		}

		if ( '' !== $passphrase ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.urlencode_urlencode -- Payfast signs urlencode() output.
			$pairs[] = 'passphrase=' . urlencode( $passphrase );
		}

		return md5( implode( '&', $pairs ) );
	}

	/**
	 * The merchant passphrase ('' when none), for ITN checks.
	 *
	 * @return string
	 */
	public function passphrase(): string {
		return (string) ( $this->settings()['pass_phrase'] ?? '' );
	}

	/**
	 * Whether the gateway runs against the Payfast sandbox.
	 *
	 * @return bool
	 */
	public function isSandbox(): bool {
		return 'yes' === ( $this->settings()['testmode'] ?? '' );
	}

	/**
	 * One signed API call; true on HTTP 200 with no "failed" status.
	 *
	 * @param string               $method  HTTP method.
	 * @param string               $token   The subscription token.
	 * @param string               $command `pause`, `unpause`, `cancel` or `update`.
	 * @param array<string, mixed> $body    Body fields.
	 * @return bool
	 */
	private function call( string $method, string $token, string $command, array $body = array() ): bool {
		$settings    = $this->settings();
		$merchant_id = (string) ( $settings['merchant_id'] ?? '' );

		if ( '' === $token || '' === $merchant_id || 1 !== preg_match( '/^[A-Za-z0-9-]+$/', $token ) ) {
			return false;
		}

		$headers = array(
			'merchant-id' => $merchant_id,
			'version'     => 'v1',
			'timestamp'   => gmdate( 'Y-m-d\TH:i:s' ) . '+00:00',
		);

		$headers['signature'] = self::apiSignature( array_merge( $headers, $body ), (string) ( $settings['pass_phrase'] ?? '' ) );

		if ( array() === $body ) {
			$headers['content-length'] = '0';
		}

		$url = self::API . $token . '/' . $command . ( $this->isSandbox() ? '?testing=true' : '' );

		$response = $this->send(
			$url,
			array(
				'method'  => $method,
				'headers' => $headers,
				'body'    => array() === $body ? null : $body,
				'timeout' => 45,
			)
		);

		if ( null === $response || 200 !== $response['code'] ) {
			return false;
		}

		$json = json_decode( $response['body'], true );

		return ! ( is_array( $json ) && isset( $json['status'] ) && 'failed' === $json['status'] );
	}

	/**
	 * The gateway's settings. Seam.
	 *
	 * @return array<string, mixed>
	 */
	protected function settings(): array {
		$settings = get_option( self::SETTINGS_OPTION, array() );

		return is_array( $settings ) ? $settings : array();
	}

	/**
	 * Send the HTTP request. Seam.
	 *
	 * @param string               $url  The URL.
	 * @param array<string, mixed> $args `wp_remote_request()` args.
	 * @return array{code:int, body:string}|null Null on a transport error.
	 */
	protected function send( string $url, array $args ): ?array {
		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			return null;
		}

		return array(
			'code' => (int) wp_remote_retrieve_response_code( $response ),
			'body' => (string) wp_remote_retrieve_body( $response ),
		);
	}
}
