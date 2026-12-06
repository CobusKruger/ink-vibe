<?php
/**
 * Checkout module: INK's own payment pages and the redirects for stock screens (owner ruling D30).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Checkout;

use Ink\Kernel\Module as ModuleContract;

defined( 'ABSPATH' ) || exit;

/**
 * Makes the `betaal` Page WooCommerce's checkout page (so `/betaal/`, `/betaal/order-pay/<id>/` and
 * `/betaal/order-received/<id>/` are INK's pages), registers the block that renders them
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

		add_filter( 'woocommerce_get_checkout_page_id', array( self::class, 'checkoutPageId' ) );
		// An empty cart on Betaal is INK's own empty state, not a redirect to the (absent) cart page.
		add_filter( 'woocommerce_checkout_redirect_empty_cart', '__return_false' );
		add_filter( 'woocommerce_get_cart_url', array( self::class, 'cartUrl' ) );
		add_filter( 'woocommerce_checkout_fields', array( self::class, 'checkoutFields' ) );
		add_filter( 'woocommerce_get_myaccount_page_permalink', array( StockScreens::class, 'profileUrl' ) );
		add_filter( 'woocommerce_get_view_order_url', array( StockScreens::class, 'viewOrderUrl' ), 10, 2 );
		add_filter( 'lostpassword_url', array( StockScreens::class, 'lostPasswordUrl' ), 99 );
		add_action( 'template_redirect', array( self::class, 'cleanAddToCart' ), 5 );
		add_filter( 'page_template_hierarchy', array( self::class, 'templateHierarchy' ), 99 );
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
