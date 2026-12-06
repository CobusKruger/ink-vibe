<?php
/**
 * Checkout module: INK's own payment pages and the redirects for stock screens (owner ruling D30).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Checkout;

use Ink\Competitions\Basket;
use Ink\Competitions\EntryPayment;
use Ink\Kernel\Module as ModuleContract;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the `betaal` Page WooCommerce's checkout page (so `/betaal/`, `/betaal/bestelling-betaal/<id>/` and
 * `/betaal/bestelling-ontvang/<id>/` are INK's pages), registers the block that renders them
 * ({@see Page}), trims the checkout form to the board's four fields, and points every other
 * WooCommerce address at an INK page ({@see StockScreens}). A no-op without WooCommerce.
 *
 * @package Ink\Core
 */
final class Module implements ModuleContract {

	/**
	 * Register this module's hooks.
	 */
	public function register(): void {
		if ( function_exists( 'register_block_type' ) ) {
			register_block_type( Page::BLOCK, array( 'render_callback' => array( Page::class, 'render' ) ) );
		}

		( new StockScreens() )->register();

		// WooCommerce's English customer e-mails are replaced by INK's Afrikaans letters (owner ruling D50).
		( new OrderEmails() )->register();

		// Afrikaans addresses (owner ruling D52): applied by code, so a fresh install has them too.
		add_filter( 'pre_option_woocommerce_checkout_pay_endpoint', array( self::class, 'payEndpoint' ) );
		add_filter( 'pre_option_woocommerce_checkout_order_received_endpoint', array( self::class, 'receivedEndpoint' ) );
		add_action( 'init', array( self::class, 'flushIfEndpointsChanged' ), 99 );
		add_filter( 'woocommerce_get_checkout_page_id', array( self::class, 'checkoutPageId' ) );
		// An empty cart on Betaal is INK's own empty state, not a redirect to the (absent) cart page.
		add_filter( 'woocommerce_checkout_redirect_empty_cart', '__return_false' );
		add_filter( 'woocommerce_get_cart_url', array( self::class, 'cartUrl' ) );
		add_filter( 'woocommerce_checkout_fields', array( self::class, 'checkoutFields' ) );
		add_filter( 'woocommerce_get_myaccount_page_permalink', array( StockScreens::class, 'profileUrl' ) );
		add_filter( 'woocommerce_get_view_order_url', array( StockScreens::class, 'viewOrderUrl' ), 10, 2 );
		add_filter( 'lostpassword_url', array( StockScreens::class, 'lostPasswordUrl' ), 99 );
		// Pressing "cancel" at Payfast lands on INK's own cancelled screen; WooCommerce would cancel the order and show the cart.
		add_filter( 'woocommerce_get_cancel_order_url', array( self::class, 'cancelUrl' ) );
		add_action( 'template_redirect', array( self::class, 'cleanAddToCart' ), 5 );
		add_action( 'template_redirect', array( self::class, 'entriesBackToBasket' ), 6 );
		add_filter( 'page_template_hierarchy', array( self::class, 'templateHierarchy' ), 99 );
	}

	/**
	 * Option holding the endpoint slugs the rewrite rules were last flushed for.
	 */
	public const ENDPOINTS_OPTION = 'ink_checkout_endpoints';

	/**
	 * The pay endpoint's slug (WooCommerce option `woocommerce_checkout_pay_endpoint`).
	 *
	 * @return string
	 */
	public static function payEndpoint(): string {
		return StockScreens::ENDPOINTS['order-pay'];
	}

	/**
	 * The thank-you endpoint's slug (WooCommerce option `woocommerce_checkout_order_received_endpoint`).
	 *
	 * @return string
	 */
	public static function receivedEndpoint(): string {
		return StockScreens::ENDPOINTS['order-received'];
	}

	/**
	 * The endpoint slugs as one comparable string. Pure.
	 *
	 * @return string
	 */
	public static function endpointsVersion(): string {
		return implode( ',', StockScreens::ENDPOINTS );
	}

	/**
	 * Rewrite rules are cached: flush them once when the endpoint slugs changed (a fresh install,
	 * or the first load after the rename).
	 */
	public static function flushIfEndpointsChanged(): void {
		if ( get_option( self::ENDPOINTS_OPTION ) === self::endpointsVersion() ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( self::ENDPOINTS_OPTION, self::endpointsVersion(), false );
	}

	/**
	 * WooCommerce puts its own `checkout` block template first for the checkout page; INK's
	 * `page-betaal` template (which renders the block) goes ahead of it.
	 *
	 * @param mixed $templates The page template hierarchy.
	 * @return mixed
	 */
	public static function templateHierarchy( mixed $templates ): mixed {
		if ( is_array( $templates ) && function_exists( 'is_page' ) && is_page( Page::PAGE_SLUG ) ) {
			// Once only: core ranks a name by its LAST position, so the page's own entry must go.
			$own       = 'page-' . Page::PAGE_SLUG;
			$templates = array_values( array_filter( $templates, static fn ( $t ): bool => $own . '.php' !== $t && $own !== $t ) );
			array_unshift( $templates, $own );
		}

		return $templates;
	}

	/**
	 * The checkout page is the `betaal` system Page, whatever the stored WooCommerce setting says.
	 *
	 * @param mixed $id The stored page id.
	 * @return mixed
	 */
	public static function checkoutPageId( mixed $id ): mixed {
		$page = get_page_by_path( Page::PAGE_SLUG, OBJECT, 'page' );

		return $page instanceof \WP_Post ? (int) $page->ID : $id;
	}

	/**
	 * There is no cart page: "view cart" lands on Betaal.
	 *
	 * @param mixed $url The WooCommerce cart URL.
	 * @return string
	 */
	public static function cartUrl( mixed $url ): string {
		unset( $url );

		return Page::url();
	}

	/**
	 * The board's checkout asks for first name, last name, country and e-mail only: no address,
	 * phone, note or shipping fields. The country is optional ("Ander land" posts none).
	 *
	 * @param mixed $fields WooCommerce's checkout fields.
	 * @return mixed
	 */
	public static function checkoutFields( mixed $fields ): mixed {
		if ( ! is_array( $fields ) || ( function_exists( 'is_admin' ) && is_admin() && ! wp_doing_ajax() ) ) {
			return $fields;
		}

		$keep = self::keepFields();

		$fields['billing'] = array_intersect_key( (array) ( $fields['billing'] ?? array() ), array_flip( $keep ) );
		unset( $fields['shipping'], $fields['order'] );

		if ( isset( $fields['billing']['billing_country'] ) ) {
			$fields['billing']['billing_country']['required'] = false;
		}

		return $fields;
	}

	/**
	 * The billing fields that stay. Pure.
	 *
	 * @return list<string>
	 */
	public static function keepFields(): array {
		return array( 'billing_first_name', 'billing_last_name', 'billing_country', 'billing_email' );
	}

	/**
	 * Payfast's "cancel" link: the order's own pay page in its cancelled state (board BetaalGekanselleer).
	 * The order stays payable. Anything that is not a valid cancel link of an order is left alone.
	 *
	 * @param mixed $url WooCommerce's cancel-order URL.
	 * @return mixed
	 */
	public static function cancelUrl( mixed $url ): mixed {
		if ( ! is_string( $url ) || ! function_exists( 'wc_get_order' ) ) {
			return $url;
		}

		$id = self::cancelOrderId( $url );

		if ( $id <= 0 ) {
			return $url;
		}

		$order = wc_get_order( $id );

		if ( ! is_object( $order ) || ! method_exists( $order, 'get_checkout_payment_url' ) ) {
			return $url;
		}

		return (string) add_query_arg( 'gekanselleer', '1', $order->get_checkout_payment_url( true ) );
	}

	/**
	 * The order a WooCommerce cancel-order URL is for, 0 when it is not one. Pure.
	 *
	 * @param string $url The URL (may carry `&#038;`).
	 * @return int
	 */
	public static function cancelOrderId( string $url ): int {
		$query = (string) wp_parse_url( html_entity_decode( $url ), PHP_URL_QUERY );
		$args  = array();

		parse_str( $query, $args );

		return isset( $args['cancel_order'], $args['order_id'] ) && is_scalar( $args['order_id'] ) ? absint( $args['order_id'] ) : 0;
	}

	/**
	 * Whether a failed or cancelled payment sends the writer back to the mandjie (board Mandjie ·
	 * betaling misluk of gekanselleer): the order paid competition entries, which are still in the
	 * mandjie. Pure.
	 *
	 * @param string $state     {@see Page::payState()}, or `gekanselleer` for the cancelled return.
	 * @param bool   $entries   Whether the order is an order of competition entries.
	 * @param bool   $isOwner   Whether the viewer is the order's customer.
	 * @return bool
	 */
	public static function returnsToBasket( string $state, bool $entries, bool $isOwner ): bool {
		return $entries && $isOwner && in_array( $state, array( 'misluk', 'gekanselleer' ), true );
	}

	/**
	 * A failed or cancelled payment for competition entries goes back to the mandjie, which says so.
	 */
	public static function entriesBackToBasket(): void {
		if ( ! function_exists( 'is_page' ) || ! function_exists( 'wc_get_order' ) || ! is_page( Page::PAGE_SLUG ) ) {
			return;
		}

		$pay      = absint( get_query_var( 'order-pay' ) );
		$received = absint( get_query_var( 'order-received' ) );
		$order    = wc_get_order( $pay > 0 ? $pay : $received );

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- selects the view; nothing is changed.
		$state = $pay > 0 ? ( isset( $_GET['gekanselleer'] ) && $order->needs_payment() ? 'gekanselleer' : '' ) : Page::payState( (string) $order->get_status() );

		if ( self::returnsToBasket( $state, '' !== (string) $order->get_meta( EntryPayment::ORDER_META ), get_current_user_id() > 0 && (int) $order->get_customer_id() === get_current_user_id() ) ) {
			wp_safe_redirect( Basket::url( 'fout' ) );
			exit;
		}
	}

	/**
	 * After WooCommerce has added the product of `?add-to-cart=`, drop the argument so a refresh
	 * does not add it again. The picker's choice already rides on the cart item.
	 */
	public static function cleanAddToCart(): void {
		if ( ! function_exists( 'is_page' ) || ! is_page( Page::PAGE_SLUG ) || ! isset( $_GET['add-to-cart'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only strips the argument.
			return;
		}

		wp_safe_redirect( Page::url() );
		exit;
	}
}
