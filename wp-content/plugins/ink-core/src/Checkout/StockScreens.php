<?php
/**
 * No stock WordPress, WooCommerce or BuddyPress screen is ever shown to a visitor (owner ruling
 * D30, 2026-12-05): their addresses go to the INK page that does the job.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Checkout;

defined( 'ABSPATH' ) || exit;

/**
 * The address table ({@see self::target()}) and the WooCommerce URL filters that keep generated links
 * (e-mails, "view order", lost password) on INK pages. wp-login.php screens are
 * `Ink\Accounts\AuthRedirects`; wp-admin is exempt.
 *
 * @package Ink\Core
 */
final class StockScreens {

	/**
	 * Root-level WooCommerce "My account" endpoints (WooCommerce answers them on any page).
	 *
	 * @var list<string>
	 */
	private const ACCOUNT_ENDPOINTS = array( 'orders', 'view-order', 'edit-account', 'edit-address', 'downloads', 'payment-methods', 'add-payment-method', 'set-default-payment-method', 'delete-payment-method', 'customer-logout', 'members-area', 'my-account' );

	/**
	 * WooCommerce's English checkout endpoints and their Afrikaans addresses (owner ruling D52,
	 * 2026-12-06). {@see Module} applies the slugs to WooCommerce's endpoint options; the old
	 * addresses redirect to the new ones ({@see self::target()}).
	 *
	 * @var array<string, string>
	 */
	public const ENDPOINTS = array(
		'order-pay'      => 'bestelling-betaal',
		'order-received' => 'bestelling-ontvang',
	);

	/**
	 * The part of a Betaal address after `/betaal/`, with an English endpoint renamed. Pure.
	 *
	 * @param string $rest The remainder, e.g. `order-pay/12`.
	 * @return string Empty, or the remainder with a trailing slash.
	 */
	private static function betaalRest( string $rest ): string {
		if ( '' === $rest ) {
			return '';
		}

		$parts = explode( '/', $rest, 2 );

		if ( isset( self::ENDPOINTS[ $parts[0] ] ) ) {
			$parts[0] = self::ENDPOINTS[ $parts[0] ];
		}

		return implode( '/', $parts ) . '/';
	}

	/**
	 * Where a request path belongs, or null when it is not a stock address. Pure.
	 *
	 * @param string $path The path relative to the site, e.g. `my-account/orders`.
	 * @return string|null A site path (leading and trailing slash, may carry the remainder), or null.
	 */
	public static function target( string $path ): ?string {
		$parts = explode( '/', trim( rawurldecode( $path ), '/' ), 2 );
		$first = $parts[0];
		$rest  = $parts[1] ?? '';

		if ( '' === $first ) {
			return null;
		}

		if ( 'lost-password' === $first || ( 'my-account' === $first && 0 === strpos( $rest, 'lost-password' ) ) ) {
			return '/herstel-wagwoord/';
		}

		if ( in_array( $first, array( 'cart', 'checkout' ), true ) ) {
			return '/betaal/' . self::betaalRest( $rest );
		}

		// WooCommerce's English endpoints (owner ruling D52): at the root, or under Betaal.
		if ( isset( self::ENDPOINTS[ $first ] ) ) {
			return '/betaal/' . self::ENDPOINTS[ $first ] . '/' . ( '' === $rest ? '' : $rest . '/' );
		}

		if ( 'betaal' === $first && '' !== $rest ) {
			$under = self::betaalRest( $rest );

			return $under === $rest . '/' ? null : '/betaal/' . $under;
		}

		if ( in_array( $first, self::ACCOUNT_ENDPOINTS, true ) ) {
			return '/my-profiel/';
		}

		if ( in_array( $first, array( 'register', 'activate' ), true ) ) {
			return '/registreer/';
		}

		if ( 'members' === $first ) {
			return '/ontdek/';
		}

		if ( in_array( $first, array( 'activity', 'groups', 'messages', 'friends', 'notifications' ), true ) && '' === $rest ) {
			return '/gemeenskap/';
		}

		return null;
	}

	/**
	 * Wire the redirect.
	 */
	public function register(): void {
		add_filter( 'request', array( $this, 'route' ), 0 );
	}

	/**
	 * Redirect a stock address before WordPress or BuddyPress routes it.
	 *
	 * @param mixed $query_vars The parsed query vars.
	 * @return mixed
	 */
	public function route( mixed $query_vars ): mixed {
		global $wp;

		$method = isset( $_SERVER['REQUEST_METHOD'] ) && is_string( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		if ( ( 'GET' !== $method && 'HEAD' !== $method ) || ! is_object( $wp ) || ! isset( $wp->request ) || ( function_exists( 'is_admin' ) && is_admin() ) ) {
			return $query_vars;
		}

		$target = self::target( (string) $wp->request );

		if ( null === $target ) {
			return $query_vars;
		}

		$query = isset( $_SERVER['QUERY_STRING'] ) && is_string( $_SERVER['QUERY_STRING'] ) ? (string) $_SERVER['QUERY_STRING'] : '';

		wp_safe_redirect( home_url( $target ) . ( '' !== $query ? '?' . $query : '' ), 301 );
		exit;
	}

	/**
	 * "My account" is My profiel.
	 *
	 * @param mixed $url WooCommerce's My-account URL.
	 * @return string
	 */
	public static function profileUrl( mixed $url ): string {
		unset( $url );

		return (string) home_url( '/my-profiel/' );
	}

	/**
	 * "View order" (e-mails): a paid order opens its thank-you page, an unpaid one its pay page.
	 *
	 * @param mixed $url   WooCommerce's view-order URL.
	 * @param mixed $order The order.
	 * @return string
	 */
	public static function viewOrderUrl( mixed $url, mixed $order ): string {
		if ( is_object( $order ) && method_exists( $order, 'needs_payment' ) && method_exists( $order, 'get_checkout_payment_url' ) && method_exists( $order, 'get_checkout_order_received_url' ) ) {
			return (string) ( $order->needs_payment() ? $order->get_checkout_payment_url( true ) : $order->get_checkout_order_received_url() );
		}

		return self::profileUrl( $url );
	}

	/**
	 * Herstel wagwoord, not WooCommerce's lost-password endpoint.
	 *
	 * @param mixed $url The lost-password URL so far.
	 * @return string
	 */
	public static function lostPasswordUrl( mixed $url ): string {
		unset( $url );

		return (string) home_url( '/herstel-wagwoord/' );
	}
}
