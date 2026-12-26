<?php
/**
 * Payments off switch for non-live sites.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Keeps every Payfast path shut until the site is live or `INK_PAYMENTS_ENABLED` is set.
 *
 * Backstops: no payment gateway is offered, and the Payfast ITN endpoint answers 403. The visible
 * side is {@see self::button()}: INK's own pay buttons turn into a disabled button with a notice.
 *
 * @package Ink\Core
 */
final class PaymentsGate {

	/**
	 * Wire the backstops.
	 */
	public function register(): void {
		if ( ! self::off() ) {
			return;
		}

		add_filter( 'woocommerce_available_payment_gateways', '__return_empty_array', 99 );
		add_action( 'woocommerce_api_wc_gateway_payfast', array( $this, 'refuseItn' ), 0 );
	}

	/**
	 * Whether payments are off on this site.
	 */
	public static function off(): bool {
		return ! Environment::paymentsEnabled();
	}

	/**
	 * The "payments are off" notice.
	 */
	public static function notice(): string {
		return '<p class="ink-lid__hulp ink-betaal-af" role="status">' . esc_html__( 'Betalings is tans nie aktief nie. Jy kan nog nie betaal nie.', 'ink-core' ) . '</p>';
	}

	/**
	 * A pay button, or its disabled twin plus the notice when payments are off. Pure.
	 *
	 * @param string $button_html The button markup (a `<button …>`).
	 * @param bool   $off         Whether payments are off.
	 * @return string
	 */
	public static function gate( string $button_html, bool $off ): string {
		if ( ! $off ) {
			return $button_html;
		}

		$disabled = (string) preg_replace( '#^(\s*<button)\b#', '$1 disabled aria-disabled="true"', $button_html, 1 );

		return self::notice() . $disabled;
	}

	/**
	 * A pay button for the current environment.
	 *
	 * @param string $button_html The button markup.
	 * @return string
	 */
	public static function button( string $button_html ): string {
		return self::gate( $button_html, self::off() );
	}

	/**
	 * Refuse a Payfast ITN callback.
	 */
	public function refuseItn(): void {
		status_header( 403 );
		exit;
	}
}
