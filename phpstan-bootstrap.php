<?php
/**
 * PHPStan-only bootstrap.
 *
 * Declares the `ink-core` plugin constants that are defined at runtime in the
 * plugin's main file (`wp-content/plugins/ink-core/ink-core.php`) — which sits
 * OUTSIDE the analysed `src/` path. Without these declarations PHPStan reports
 * `INK_CORE_PATH` / `INK_CORE_FILE` / `INK_CORE_VERSION` / `INK_CORE_URL` as
 * undefined (`constant.notFound`) wherever `src/` references them.
 *
 * It also declares the signatures of OPTIONAL platform-plugin functions that
 * `ink-core` calls behind a `function_exists()` guard but that are NOT in the
 * WordPress-core stubs — currently WooCommerce's `wc_get_product()` (Story 4.1,
 * `Ink\Entitlement\MembershipPlans`) and `wc_get_checkout_url()` (Story 4.2,
 * `Ink\Entitlement\PurchaseActivation`). WooCommerce is a platform plugin assembled
 * at build time (AD-4) and is not a Composer stub dependency, so PHPStan reports
 * `function.notFound` for its symbols. Declaring the signature here (analysis-
 * only) resolves it without an `@phpstan-ignore` suppression; the runtime call
 * is `function_exists()`-guarded so it never fatals when WooCommerce is inactive.
 *
 * This file is loaded only via `bootstrapFiles` in `phpstan.neon`. It is never
 * shipped or loaded at runtime — WordPress loads `ink-core.php`, which defines
 * the real values. The values here exist purely so static analysis resolves the
 * symbols and their (string) types.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

defined( 'INK_CORE_VERSION' ) || define( 'INK_CORE_VERSION', '0.1.0' );
defined( 'INK_CORE_FILE' ) || define( 'INK_CORE_FILE', __DIR__ . '/wp-content/plugins/ink-core/ink-core.php' );
defined( 'INK_CORE_PATH' ) || define( 'INK_CORE_PATH', __DIR__ . '/wp-content/plugins/ink-core/' );
defined( 'INK_CORE_URL' ) || define( 'INK_CORE_URL', 'https://example.test/wp-content/plugins/ink-core/' );

if ( ! function_exists( 'wc_get_product' ) ) {
	/**
	 * Analysis-only signature for WooCommerce's product accessor (platform plugin).
	 *
	 * Real implementation ships with WooCommerce. `ink-core` calls it only behind a
	 * `function_exists()` guard ({@see \Ink\Entitlement\MembershipPlans}).
	 *
	 * @param int|\WP_Post|bool $the_product Product id / post / object.
	 * @return object|false The WooCommerce product object, or false when not found.
	 */
	function wc_get_product( $the_product = false ) { // phpcs:ignore
		return false;
	}
}

if ( ! function_exists( 'wc_get_checkout_url' ) ) {
	/**
	 * Analysis-only signature for WooCommerce's checkout-URL accessor (platform plugin).
	 *
	 * Real implementation ships with WooCommerce. `ink-core` calls it only behind a
	 * `function_exists()` guard ({@see \Ink\Entitlement\PurchaseActivation}) to hand
	 * the off-site PayFast purchase off to the WooCommerce checkout.
	 *
	 * @return string The WooCommerce checkout page URL.
	 */
	function wc_get_checkout_url() { // phpcs:ignore
		return '';
	}
}

// Analysis-only: core's cookie constants (defined by wp-settings.php at runtime).
defined( 'COOKIEHASH' ) || define( 'COOKIEHASH', '' );
defined( 'COOKIE_DOMAIN' ) || define( 'COOKIE_DOMAIN', '' );

if ( ! function_exists( 'wc_create_order' ) ) {
	/**
	 * Analysis-only signature for WooCommerce's order factory (platform plugin). `ink-core` calls it
	 * only after checking it exists ({@see \Ink\Competitions\EntryPayment}).
	 *
	 * @param array<string, mixed> $args Order args.
	 * @return \WC_Order|\WP_Error
	 */
	function wc_create_order( $args = array() ) { // phpcs:ignore
		return new \WC_Order();
	}
}

if ( ! function_exists( 'wc_get_order' ) ) {
	/**
	 * Analysis-only signature for WooCommerce's order accessor (platform plugin).
	 *
	 * @param mixed $the_order Order id or object.
	 * @return \WC_Order|false
	 */
	function wc_get_order( $the_order = false ) { // phpcs:ignore
		return false;
	}
}

if ( ! class_exists( 'WC_Order' ) ) {
	/**
	 * Analysis-only shape of the WooCommerce order the competition entries use.
	 */
	class WC_Order { // phpcs:ignore
		/** @param \WC_Order_Item_Fee $item The item. */
		public function add_item( $item ): void {} // phpcs:ignore
		/** @param string $email The e-mail. */
		public function set_billing_email( $email ): void {} // phpcs:ignore
		/** @param string $name The name. */
		public function set_billing_first_name( $name ): void {} // phpcs:ignore
		/** @param string $name The name. */
		public function set_billing_last_name( $name ): void {} // phpcs:ignore
		/**
		 * @param string $key   The key.
		 * @param mixed  $value The value.
		 */
		public function update_meta_data( $key, $value ): void {} // phpcs:ignore
		/** @param bool $and_taxes Whether to calculate taxes. */
		public function calculate_totals( $and_taxes = true ): float { return 0.0; } // phpcs:ignore
		/** @param string $status The status. */
		public function set_status( $status ): void {} // phpcs:ignore
		public function save(): int { return 0; } // phpcs:ignore
		public function get_checkout_payment_url(): string { return ''; } // phpcs:ignore
		public function get_payment_method(): string { return ''; } // phpcs:ignore
		/** @param string $key The key. */
		public function get_meta( $key ): mixed { return ''; } // phpcs:ignore
		public function get_id(): int { return 0; } // phpcs:ignore
		public function get_billing_email(): string { return ''; } // phpcs:ignore
		public function get_billing_first_name(): string { return ''; } // phpcs:ignore
		public function get_customer_id(): int { return 0; } // phpcs:ignore
		public function get_order_number(): string { return ''; } // phpcs:ignore
		public function get_total(): string { return ''; } // phpcs:ignore
		public function get_date_created(): ?\DateTimeImmutable { return null; } // phpcs:ignore
		/**
		 * @param string|array<int, string> $types The item types.
		 * @return array<int, \WC_Order_Item>
		 */
		public function get_items( $types = 'line_item' ): array { return array(); } // phpcs:ignore
		/**
		 * @param \WC_Order_Item $item   The item.
		 * @param bool           $inc_tax Whether to include tax.
		 */
		public function get_line_total( $item, $inc_tax = false ): float { return 0.0; } // phpcs:ignore
		/**
		 * @param object               $product  The product.
		 * @param int                  $quantity The quantity.
		 * @param array<string, mixed> $args     Line args.
		 */
		public function add_product( $product, $quantity = 1, $args = array() ): int { return 0; } // phpcs:ignore
		/** @param string $method The gateway id. */
		public function set_payment_method( $method ): void {} // phpcs:ignore
		/** @param string $title The gateway title. */
		public function set_payment_method_title( $title ): void {} // phpcs:ignore
		/** @param int $id The parent order. */
		public function set_parent_id( $id ): void {} // phpcs:ignore
		/** @param string $transaction_id The transaction id. */
		public function payment_complete( $transaction_id = '' ): bool { return true; } // phpcs:ignore
	}
}

if ( ! class_exists( 'WC_Order_Item' ) ) {
	/**
	 * Analysis-only shape of a WooCommerce order item (the fields order e-mails read).
	 */
	class WC_Order_Item { // phpcs:ignore
		public function get_name(): string { return ''; } // phpcs:ignore
		public function get_type(): string { return ''; } // phpcs:ignore
		public function get_quantity(): int { return 1; } // phpcs:ignore
	}
}

if ( ! class_exists( 'WC_Order_Item_Fee' ) ) {
	/**
	 * Analysis-only shape of WooCommerce's fee line item.
	 */
	class WC_Order_Item_Fee { // phpcs:ignore
		/** @param string $name The name. */
		public function set_name( $name ): void {} // phpcs:ignore
		/** @param string $amount The amount. */
		public function set_amount( $amount ): void {} // phpcs:ignore
		/** @param string $total The total. */
		public function set_total( $total ): void {} // phpcs:ignore
		/** @param string $status The tax status. */
		public function set_tax_status( $status ): void {} // phpcs:ignore
	}
}
