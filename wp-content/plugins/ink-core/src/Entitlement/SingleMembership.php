<?php
/**
 * One membership in the cart (owner ruling D54, 2026-12-06).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * A member holds ONE membership, so the cart and the order hold one membership line with quantity 1:
 *
 *  - the products mapped to INK's plans ({@see MembershipPlans}) are sold individually (no quantity field);
 *  - adding a membership while one is in the cart REPLACES it, so choosing another term at /lidmaatskap/
 *    just switches the term: no error screen and no WooCommerce notice (the "cannot add another" notice
 *    is switched off for these products);
 *  - quantity never exceeds 1: not through the add request, the cart's quantity field or a direct
 *    request ({@see validateUpdate()}), and the cart is normalised again before the checkout runs
 *    ({@see normalise()}: one membership line, the newest, with quantity 1).
 *
 * Competition-entry products are not mapped to a plan, so they are untouched.
 *
 * @package Ink\Core
 */
class SingleMembership {

	/**
	 * The plans (the product map).
	 *
	 * @var MembershipPlans
	 */
	private MembershipPlans $plans;

	/**
	 * Constructor.
	 *
	 * @param MembershipPlans|null $plans The plan registry (a stub in tests).
	 */
	public function __construct( ?MembershipPlans $plans = null ) {
		$this->plans = $plans ?? new MembershipPlans();
	}

	/**
	 * Wire the WooCommerce hooks.
	 */
	public function register(): void {
		add_filter( 'woocommerce_is_sold_individually', array( $this, 'soldIndividually' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_sold_individually_found_in_cart', array( $this, 'foundInCart' ), 10, 2 );
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validateAdd' ), 5, 2 );
		add_filter( 'woocommerce_update_cart_validation', array( $this, 'validateUpdate' ), 10, 4 );
		add_action( 'woocommerce_check_cart_items', array( $this, 'normalise' ), 1 );
		add_action( 'woocommerce_before_checkout_process', array( $this, 'normalise' ), 1 );
	}

	/**
	 * Whether a product is one of INK's membership products.
	 *
	 * @param int $product_id A product id.
	 */
	public function isMembershipProduct( int $product_id ): bool {
		return null !== $this->plans->termForProduct( $product_id );
	}

	/**
	 * `woocommerce_is_sold_individually`: a membership product has no quantity.
	 *
	 * @param mixed $sold    WooCommerce's answer.
	 * @param mixed $product The product.
	 * @return mixed
	 */
	public function soldIndividually( mixed $sold, mixed $product ): mixed {
		if ( is_object( $product ) && method_exists( $product, 'get_id' ) && $this->isMembershipProduct( (int) $product->get_id() ) ) {
			return true;
		}

		return $sold;
	}

	/**
	 * `woocommerce_add_to_cart_sold_individually_found_in_cart`: re-adding a membership is not an error
	 * (WooCommerce would print "you cannot add another"); the one in the cart is replaced instead.
	 *
	 * @param mixed $found      Whether WooCommerce found the product in the cart.
	 * @param mixed $product_id The product being added.
	 * @return mixed
	 */
	public function foundInCart( mixed $found, mixed $product_id ): mixed {
		if ( ! $this->isMembershipProduct( (int) ( is_scalar( $product_id ) ? $product_id : 0 ) ) ) {
			return $found;
		}

		$this->removeMembershipLines();

		return false;
	}

	/**
	 * `woocommerce_add_to_cart_validation`: adding a membership empties the cart of any membership first.
	 *
	 * @param mixed $passed     Whether validation has passed so far.
	 * @param mixed $product_id The product being added.
	 * @return mixed
	 */
	public function validateAdd( mixed $passed, mixed $product_id ): mixed {
		if ( $passed && $this->isMembershipProduct( (int) ( is_scalar( $product_id ) ? $product_id : 0 ) ) ) {
			$this->removeMembershipLines();
		}

		return $passed;
	}

	/**
	 * `woocommerce_update_cart_validation`: the cart's quantity field (or a posted request) cannot take a
	 * membership above 1. Silent: the update is refused and the line keeps quantity 1.
	 *
	 * @param mixed $passed   Whether validation has passed so far.
	 * @param mixed $key      The cart item key.
	 * @param mixed $values   The cart item.
	 * @param mixed $quantity The requested quantity.
	 * @return mixed
	 */
	public function validateUpdate( mixed $passed, mixed $key, mixed $values, mixed $quantity ): mixed {
		unset( $key );

		if ( ! $passed || ! is_array( $values ) || ! is_numeric( $quantity ) || (float) $quantity <= 1.0 ) {
			return $passed;
		}

		return $this->isMembershipProduct( (int) ( is_scalar( $values['product_id'] ?? null ) ? $values['product_id'] : 0 ) ) ? false : $passed;
	}

	/**
	 * Keep at most one membership line, the newest, at quantity 1. Runs before the cart is checked and
	 * before the checkout is processed, so a quantity or a second line that got in any other way never
	 * reaches the order.
	 */
	public function normalise(): void {
		$keys = array();

		foreach ( $this->cartItems() as $key => $item ) {
			if ( $this->isMembershipProduct( (int) ( is_scalar( $item['product_id'] ?? null ) ? $item['product_id'] : 0 ) ) ) {
				$keys[ (string) $key ] = (int) ( is_scalar( $item['quantity'] ?? null ) ? $item['quantity'] : 1 );
			}
		}

		if ( array() === $keys ) {
			return;
		}

		$keep = array_key_last( $keys );

		foreach ( $keys as $key => $quantity ) {
			if ( $key !== $keep ) {
				$this->removeItem( $key );
			} elseif ( 1 !== $quantity ) {
				$this->setQuantityOne( $key );
			}
		}
	}

	/**
	 * Remove every membership line from the cart.
	 */
	private function removeMembershipLines(): void {
		foreach ( $this->cartItems() as $key => $item ) {
			if ( $this->isMembershipProduct( (int) ( is_scalar( $item['product_id'] ?? null ) ? $item['product_id'] : 0 ) ) ) {
				$this->removeItem( (string) $key );
			}
		}
	}

	/**
	 * The cart's lines (empty when WooCommerce or its cart is not loaded).
	 *
	 * @return array<int|string, array<string, mixed>>
	 */
	protected function cartItems(): array {
		if ( ! function_exists( 'WC' ) || ! is_object( WC()->cart ) ) {
			return array();
		}

		return (array) WC()->cart->get_cart();
	}

	/**
	 * Remove one cart line.
	 *
	 * @param string $key The cart item key.
	 */
	protected function removeItem( string $key ): void {
		if ( function_exists( 'WC' ) && is_object( WC()->cart ) ) {
			WC()->cart->remove_cart_item( $key );
		}
	}

	/**
	 * Set one cart line's quantity to 1.
	 *
	 * @param string $key The cart item key.
	 */
	protected function setQuantityOne( string $key ): void {
		if ( function_exists( 'WC' ) && is_object( WC()->cart ) ) {
			WC()->cart->set_quantity( $key, 1 );
		}
	}
}
