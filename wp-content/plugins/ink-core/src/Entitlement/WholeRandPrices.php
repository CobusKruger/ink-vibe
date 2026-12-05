<?php
/**
 * WooCommerce product prices in whole rands only (owner ruling D10, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

use Ink\Kernel\WholeRand;

defined( 'ABSPATH' ) || exit;

/**
 * The WooCommerce product screen refuses a price with cents. The store only sells the
 * lidmaatskap products, so the rule covers every product (and variation): a regular or sale
 * price typed with cents is put back to the stored price and the editor gets an error notice
 * on the product screen. Whole rands with a zero fraction ("600,00") are accepted.
 *
 * Not `final`: {@see storedPrice()} and {@see addError()} are WooCommerce seams.
 *
 * @package Ink\Core
 */
class WholeRandPrices {

	/** The price props checked, with their stored meta key. */
	private const PROPS = array(
		'regular_price' => '_regular_price',
		'sale_price'    => '_sale_price',
	);

	/**
	 * Wire the product-save checks (WooCommerce admin only).
	 */
	public function register(): void {
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'onProcessProduct' ) );
		add_action( 'woocommerce_admin_process_variation_object', array( $this, 'onProcessProduct' ) );
	}

	/**
	 * Which of the given prices carry cents. Pure.
	 *
	 * @param array<string, mixed> $prices Prop => typed price.
	 * @return list<string> The props to refuse.
	 */
	public static function refused( array $prices ): array {
		$out = array();

		foreach ( $prices as $prop => $price ) {
			if ( WholeRand::hasCents( $price ) ) {
				$out[] = (string) $prop;
			}
		}

		return $out;
	}

	/**
	 * Put back any price typed with cents, before WooCommerce saves the product.
	 *
	 * @param mixed $product The WC_Product being saved.
	 */
	public function onProcessProduct( mixed $product ): void {
		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return;
		}

		$prices = array();

		foreach ( array_keys( self::PROPS ) as $prop ) {
			$getter = 'get_' . $prop;
			if ( method_exists( $product, $getter ) ) {
				$prices[ $prop ] = $product->{$getter}( 'edit' );
			}
		}

		$refused = self::refused( $prices );

		if ( array() === $refused ) {
			return;
		}

		foreach ( $refused as $prop ) {
			$setter = 'set_' . $prop;
			if ( method_exists( $product, $setter ) ) {
				$product->{$setter}( $this->storedPrice( (int) $product->get_id(), self::PROPS[ $prop ] ) );
			}
		}

		// Copy-debt: no human Afrikaans yet for "prices are whole rands; the old price was kept".
		$this->addError( __( '[NEEDS HUMAN AFRIKAANS] ADMIN-PRYS-HEEL-RAND', 'ink-core' ) );
	}

	/**
	 * The price stored before this save ('' for a new product). Seam.
	 *
	 * @param int    $product_id The product.
	 * @param string $meta_key   `_regular_price` or `_sale_price`.
	 * @return string
	 */
	protected function storedPrice( int $product_id, string $meta_key ): string {
		return $product_id > 0 ? (string) get_post_meta( $product_id, $meta_key, true ) : '';
	}

	/**
	 * Show an error on the product screen after the save. Seam.
	 *
	 * @param string $message The message.
	 */
	protected function addError( string $message ): void {
		if ( class_exists( '\WC_Admin_Meta_Boxes' ) ) {
			\WC_Admin_Meta_Boxes::add_error( $message );
		}
	}
}
