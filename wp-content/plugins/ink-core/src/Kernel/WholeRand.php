<?php
/**
 * Whole-rand amounts: the one parser for admin-typed prices (owner ruling D10, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Prices are whole rands (owner, 2026-12-05: "R600", never cents). The WooCommerce product
 * screen (membership prices) and the competition fee fields both refuse an amount with cents;
 * this pure helper is the one rule they share. Accepts the ways staff type money: `R40`,
 * `40`, `40,00`, `40.00`, `1 200` (spaces and a non-breaking space are ignored). A fraction
 * of zero (`,00`) is still a whole rand.
 *
 * @package Ink\Core
 */
final class WholeRand {

	/**
	 * The amount in whole rands; null when it is not money or carries cents. Pure.
	 *
	 * @param mixed $amount The typed amount.
	 * @return int|null
	 */
	public static function rands( mixed $amount ): ?int {
		$parts = self::parts( $amount );

		if ( null === $parts || 0 !== (int) $parts[1] ) {
			return null;
		}

		return (int) $parts[0];
	}

	/**
	 * Whether a valid amount carries cents (`40,50`). Junk and empty are not "cents". Pure.
	 *
	 * @param mixed $amount The typed amount.
	 * @return bool
	 */
	public static function hasCents( mixed $amount ): bool {
		$parts = self::parts( $amount );

		return null !== $parts && 0 !== (int) $parts[1];
	}

	/**
	 * The amount split into whole and fraction digits, or null for junk / empty.
	 *
	 * @param mixed $amount The typed amount.
	 * @return array{0:string, 1:string}|null
	 */
	private static function parts( mixed $amount ): ?array {
		if ( ! is_scalar( $amount ) || is_bool( $amount ) ) {
			return null;
		}

		$clean = str_replace( array( 'R', 'r', ' ', "\u{00A0}" ), '', trim( (string) $amount ) );
		$clean = str_replace( ',', '.', $clean );

		if ( 1 !== preg_match( '/^(\d{1,9})(?:\.(\d{1,2}))?$/', $clean, $m ) ) {
			return null;
		}

		return array( $m[1], $m[2] ?? '0' );
	}
}
