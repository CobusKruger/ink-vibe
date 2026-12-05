<?php
/**
 * Whole-rand price display (owner ruling 2026-12-05: prices never show cents).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * The single source for how a price is SHOWN: whole rands, no decimals (`R600`,
 * never `R600,00` / `R600.00`). Owner ruling 2026-12-05.
 *
 * Two seams, one rule:
 *  - {@see rand()} shapes the `price_display` string INK's own read-models hand
 *    the theme (/lidmaatskap/, the My profiel tab, the renew section);
 *  - {@see register()} hooks WooCommerce's `wc_price_args` so every price
 *    WooCommerce itself renders through `wc_price()` (cart, checkout, the PayFast
 *    hand-off / order-pay and thank-you pages, order e-mails, My account orders)
 *    also shows whole rands.
 *
 * DISPLAY ONLY. `wc_price_args` feeds only `wc_price()` formatting; WooCommerce's
 * stored totals, its rounding (`woocommerce_price_num_decimals`) and the amount the
 * PayFast gateway posts to PayFast (its own `number_format( total, 2, '.', '' )`)
 * are untouched.
 *
 * @package Ink\Core
 */
final class PriceFormat {

	/** The WooCommerce price-format args filter (feeds `wc_price()` only). */
	public const HOOK_PRICE_ARGS = 'wc_price_args';

	/**
	 * Wire the WooCommerce display filter.
	 */
	public function register(): void {
		add_filter( self::HOOK_PRICE_ARGS, array( self::class, 'filterPriceArgs' ) );
	}

	/**
	 * Force zero decimals on every `wc_price()` display.
	 *
	 * @param mixed $args The `wc_price()` args.
	 * @return mixed The args with `decimals` set to 0 (non-arrays pass through).
	 */
	public static function filterPriceArgs( mixed $args ): mixed {
		if ( ! is_array( $args ) ) {
			return $args;
		}

		$args['decimals'] = 0;

		return $args;
	}

	/**
	 * Format a raw price as whole rands: `R600`.
	 *
	 * Rounds to the nearest rand (prices are whole rands; a stray fraction is never
	 * shown as cents). WooCommerce's thousands separator is honoured when present
	 * (`function_exists()`-guarded); the locale-free default is none (`R1200`).
	 * Returns a plain string (no HTML) for `esc_html()`. Null, empty or
	 * non-numeric in gives null out, so callers keep their "no price" degrade.
	 *
	 * @param string|null $price The raw price, or null.
	 * @return string|null The display string, or null when there is no price.
	 */
	public static function rand( ?string $price ): ?string {
		if ( null === $price || '' === $price || ! is_numeric( $price ) ) {
			return null;
		}

		$thousands = function_exists( 'wc_get_price_thousand_separator' ) ? (string) wc_get_price_thousand_separator() : '';

		return 'R' . number_format( round( (float) $price ), 0, '', $thousands );
	}
}
