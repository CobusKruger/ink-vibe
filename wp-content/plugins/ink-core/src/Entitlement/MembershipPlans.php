<?php
/**
 * Lidmaatskap plan registry (Story 4.1, FR-4).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

use Ink\Kernel\Scalar;

defined( 'ABSPATH' ) || exit;

/**
 * The config-driven, single-source registry of the three launch lidmaatskap
 * plan slots (FR-4 / Story 4.1) — the `ink-core` business SEAM over the
 * WooCommerce / WooCommerce Memberships store.
 *
 * WooCommerce + WooCommerce Memberships own the sellable products and the price
 * (admin-editable); this class does NOT reimplement them (project-context.md:
 * "do not reimplement"). It DESCRIBES the three plan slots — one per fixed
 * {@see LidmaatskapTerm} (1/6/12 months) — and resolves the price from the
 * WooCommerce product at RUNTIME. The consumers (the 4.3 entitlement gate, the
 * 4.4 Lidmaatskap page, the 4.5 renewal UI) reach this only through
 * {@see Api}, the module's facade.
 *
 * The anti-hardcode rule (AC-2 / FR-4 "configurable price & term"):
 *  - The term LENGTHS are the fixed value set ({@see LidmaatskapTerm}); the AC
 *    says they stay 1/6/12, so they are INK-held.
 *  - The PRICE is read from the WooCommerce product via `wc_get_product()` (a
 *    `function_exists()`-guarded runtime lookup) — there is NO `60`/`300`/`600`
 *    literal in this class. A redakteur changing a price/term in WooCommerce
 *    admin needs no `ink-core` edit.
 *  - The product MAPPING is derived, not configured (owner, 2026-12-26): each
 *    WooCommerce Memberships plan knows its access length (1 month, 6 months,
 *    1 year) and the product(s) that grant it, so a term's product is the one
 *    linked to the plan of that length ({@see derivedMap()}). A redakteur links a
 *    product to a plan in WooCommerce and nothing else needs setting.
 *
 * Every plan can be bought with automatic renewal (owner ruling 2026-12-05, Story 4.9:
 * Payfast recurring billing, {@see RecurringBilling}); there is still no discount/savings
 * field (Story 4.11 stays post-launch, AC-3).
 *
 * THE conflation rule (AD-1): this seam is lidmaatskap-only — zero reference to
 * writer Gradering (`Ink\Tiers`).
 *
 * @package Ink\Core
 */
class MembershipPlans {

	/**
	 * The `ink_`-prefixed filter that layers over the plan-derived map.
	 *
	 * The map is derived from the WooCommerce Memberships plans ({@see derivedMap()}).
	 * This filter is the override seam for code that must pin a term to a specific
	 * product; the derived (key-normalised) map is its default value and a hook may
	 * add or replace rows. Single-source const so the filter name is never an inline
	 * bare literal.
	 */
	public const FILTER_PRODUCTS = 'ink_membership_plan_products';

	/**
	 * The three launch plan slots — one per fixed term, in ascending term order.
	 *
	 * The term set is the single source ({@see LidmaatskapTerm}); each slot binds
	 * its term to the mapped WooCommerce product id (nullable when unmapped). No
	 * price is stored on the slot — see {@see priceFor()}.
	 *
	 * @return list<MembershipPlan>
	 */
	public function plans(): array {
		$plans = array();

		foreach ( LidmaatskapTerm::cases() as $term ) {
			$plans[] = new MembershipPlan( $term, $this->productIdFor( $term ) );
		}

		return $plans;
	}

	/**
	 * The fixed set of terms the registry offers (the closed enum set).
	 *
	 * @return list<LidmaatskapTerm>
	 */
	public static function terms(): array {
		return LidmaatskapTerm::cases();
	}

	/**
	 * The WooCommerce product id mapped to a term, or null when unmapped.
	 *
	 * Reads the plan-derived map fail-safe: a missing or zero row yields null.
	 * Never hardcodes a product id.
	 *
	 * @param LidmaatskapTerm $term The fixed term.
	 * @return int|null The mapped product id, or null when unmapped.
	 */
	public function productIdFor( LidmaatskapTerm $term ): ?int {
		$map = $this->productMap();

		$product_id = $map[ $term->months() ] ?? null;

		$product_id = Scalar::asInt( $product_id );

		return $product_id > 0 ? $product_id : null;
	}

	/**
	 * The term whose mapped product is `$product_id`, or null for any other product.
	 *
	 * @param int $product_id A WooCommerce product id.
	 * @return LidmaatskapTerm|null
	 */
	public function termForProduct( int $product_id ): ?LidmaatskapTerm {
		if ( $product_id <= 0 ) {
			return null;
		}

		foreach ( self::terms() as $term ) {
			if ( $this->productIdFor( $term ) === $product_id ) {
				return $term;
			}
		}

		return null;
	}

	/**
	 * The LAST TERM PURCHASED for a WooCommerce Memberships user-membership (owner ruling D9,
	 * 2026-12-05): WooCommerce Memberships records the product of the latest purchase that
	 * granted or renewed the membership (`get_product_id()`), so a renewed 1-month member reads
	 * as 1 month even when the membership now spans longer. Falls back to the plan's products
	 * (a membership granted by hand has no product); null when neither maps to an INK term.
	 *
	 * @param object $membership The WC Memberships user-membership object.
	 * @return LidmaatskapTerm|null
	 */
	public function termForMembership( object $membership ): ?LidmaatskapTerm {
		if ( method_exists( $membership, 'get_product_id' ) ) {
			$term = $this->termForProduct( (int) $membership->get_product_id() );

			if ( null !== $term ) {
				return $term;
			}
		}

		if ( ! method_exists( $membership, 'get_plan' ) ) {
			return null;
		}

		$plan = $membership->get_plan();

		if ( ! is_object( $plan ) || ! method_exists( $plan, 'get_product_ids' ) ) {
			return null;
		}

		$plan_product_ids = array_map( 'intval', (array) $plan->get_product_ids() );

		foreach ( self::terms() as $term ) {
			$product_id = $this->productIdFor( $term );

			if ( null !== $product_id && in_array( $product_id, $plan_product_ids, true ) ) {
				return $term;
			}
		}

		return null;
	}

	/**
	 * The resolved `term-months => product_id` map (plan-derived + filter, int-keyed).
	 *
	 * Starts from {@see derivedMap()} (the products linked to the Memberships plans),
	 * layers the {@see FILTER_PRODUCTS} filter over it, and normalises the keys to
	 * `int` so a filter returning string keys, or a non-array, is fail-safe.
	 *
	 * @return array<int, mixed> The int-keyed product map (possibly empty).
	 */
	private function productMap(): array {
		$map = apply_filters( self::FILTER_PRODUCTS, $this->derivedMap() );

		return $this->normaliseKeys( $map );
	}

	/**
	 * The `term-months => product_id` map read off the WooCommerce Memberships plans.
	 *
	 * A plan belongs to a term when its access length is exactly 1 month, 6 months
	 * or 1 year ({@see monthsOfPlan()}); its product is the first linked product that
	 * still exists. A plan with no live product, or with any other length, adds no row.
	 * Not cached: the provisioning step links products mid-request and every later
	 * read in that request must see them.
	 *
	 * @return array<int, int> Term months to product id.
	 */
	private function derivedMap(): array {
		$map = array();

		foreach ( $this->membershipPlans() as $plan ) {
			$months = $this->monthsOfPlan( $plan );

			if ( null === $months || isset( $map[ $months ] ) ) {
				continue;
			}

			$product_id = $this->linkedProductId( $plan );

			if ( null !== $product_id ) {
				$map[ $months ] = $product_id;
			}
		}

		return $map;
	}

	/**
	 * The WooCommerce Memberships plan whose access length is the term, or null.
	 *
	 * Lets the provisioning step find the plan to link a new product to; the plan
	 * is the single place a term is tied to its product.
	 *
	 * @param LidmaatskapTerm $term The fixed term.
	 * @return object|null The Memberships plan object.
	 */
	public function planFor( LidmaatskapTerm $term ): ?object {
		foreach ( $this->membershipPlans() as $plan ) {
			if ( $this->monthsOfPlan( $plan ) === $term->months() ) {
				return $plan;
			}
		}

		return null;
	}

	/**
	 * The first product linked to a plan that still exists, or null.
	 *
	 * @param object $plan A Memberships plan.
	 * @return int|null The product id.
	 */
	public function linkedProductId( object $plan ): ?int {
		if ( ! method_exists( $plan, 'get_product_ids' ) ) {
			return null;
		}

		foreach ( (array) $plan->get_product_ids() as $product_id ) {
			$product_id = Scalar::asInt( $product_id );

			if ( $product_id > 0 && is_object( wc_get_product( $product_id ) ) ) {
				return $product_id;
			}
		}

		return null;
	}

	/**
	 * A plan's access length in whole months, or null when it is not a month/year length.
	 *
	 * "1 months" is 1, "6 months" is 6, "1 years" is 12; days and weeks never map.
	 *
	 * @param object $plan A Memberships plan.
	 * @return int|null The length in months.
	 */
	private function monthsOfPlan( object $plan ): ?int {
		if ( ! method_exists( $plan, 'get_access_length_amount' ) || ! method_exists( $plan, 'get_access_length_period' ) ) {
			return null;
		}

		$amount = Scalar::asInt( $plan->get_access_length_amount() );
		$period = (string) $plan->get_access_length_period();

		if ( $amount <= 0 ) {
			return null;
		}

		return match ( $period ) {
			'months' => $amount,
			'years'  => $amount * 12,
			default  => null,
		};
	}

	/**
	 * Every WooCommerce Memberships plan, or none when WooCommerce Memberships is absent.
	 *
	 * A `protected` seam so the derivation is unit-testable without WooCommerce.
	 *
	 * @return list<object>
	 */
	protected function membershipPlans(): array {
		if ( ! function_exists( 'wc_memberships_get_membership_plans' ) || ! $this->isWooCommerceAvailable() ) {
			return array();
		}

		return array_values( array_filter( (array) wc_memberships_get_membership_plans(), 'is_object' ) );
	}

	/**
	 * Rebuild a map with each key cast to a trimmed `int` (fail-safe for non-arrays).
	 *
	 * A non-array input yields an empty map (the fail-safe-empty discipline). Each
	 * key is `(int) trim( (string) $key )` so a string-keyed write (`'1'`/`' 1'`)
	 * resolves to the same int key the term lookup uses ({@see LidmaatskapTerm::months()}).
	 *
	 * @param mixed $map The raw option/filter value.
	 * @return array<int, mixed> The int-keyed map.
	 */
	private function normaliseKeys( mixed $map ): array {
		if ( ! is_array( $map ) ) {
			return array();
		}

		$normalised = array();

		foreach ( $map as $key => $value ) {
			$normalised[ (int) trim( (string) $key ) ] = $value;
		}

		return $normalised;
	}

	/**
	 * The price of a term's plan, resolved from the WooCommerce product at RUNTIME.
	 *
	 * The anti-hardcode boundary (AC-2): the amount is read from the live
	 * WooCommerce product (`wc_get_product()->get_price()`), behind a
	 * `function_exists()` guard so the seam degrades gracefully when WooCommerce
	 * is absent. Returns null when WooCommerce is unavailable, the term is
	 * unmapped, or the product is missing — `ink-core` holds NO fallback price
	 * literal.
	 *
	 * @param LidmaatskapTerm $term The fixed term.
	 * @return string|null The WooCommerce-configured price as a string, or null.
	 */
	public function priceFor( LidmaatskapTerm $term ): ?string {
		if ( ! $this->isWooCommerceAvailable() ) {
			return null;
		}

		$product_id = $this->productIdFor( $term );

		if ( null === $product_id ) {
			return null;
		}

		$product = wc_get_product( $product_id );

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_price' ) ) {
			return null;
		}

		// A retired plan stays sellable-looking unless we check status (FIX-B): a
		// trashed/draft/private product is still a truthy object, so a price read
		// would surface it. AC-2 explicitly lets a redakteur RETIRE a plan — treat
		// any non-`publish` product as unavailable. Guard `get_status()`' presence
		// so the seam stays mock-friendly (a bare price stub need not define it).
		if ( method_exists( $product, 'get_status' ) && 'publish' !== $product->get_status() ) {
			return null;
		}

		$price = $product->get_price();

		// A lidmaatskap price must be a POSITIVE number (FIX-A): a misconfigured /
		// free product can return '' (unset), null, a non-numeric value ('abc'), 0,
		// or a negative amount — none is a valid paid price, so all collapse to
		// "unknown/unavailable" (null), the same fail-safe discipline
		// `productIdFor()` applies to ids. ink-core holds NO fallback price literal.
		if ( ! is_numeric( $price ) || (float) $price <= 0.0 ) {
			return null;
		}

		return (string) $price;
	}

	/**
	 * Whether a term's plan is SELLABLE right now — a public availability signal.
	 *
	 * The downstream-inference gap (FIX-B): a consumer (the 4.4 Lidmaatskap page,
	 * the 4.5 renewal UI) should NOT have to infer "is this slot sellable?" from a
	 * null price (which conflates "WooCommerce absent", "unmapped", "retired" and
	 * "misconfigured"). This is the explicit seam: true IFF the term is mapped to a
	 * PUBLISHED WooCommerce product with a valid POSITIVE price. It reuses
	 * {@see priceFor()} (which already enforces published-status + positive-price),
	 * so the availability rule lives in one place.
	 *
	 * @param LidmaatskapTerm $term The fixed term.
	 * @return bool True when the plan can be sold (published product, valid price).
	 */
	public function isAvailable( LidmaatskapTerm $term ): bool {
		return null !== $this->priceFor( $term );
	}

	/**
	 * Whether WooCommerce's product API is available in this request.
	 *
	 * The "do not reimplement" boundary (project-context.md): when WooCommerce is
	 * inactive the seam degrades gracefully (price resolution returns null) rather
	 * than fatalling on a missing `wc_get_product()`. A `protected` seam (not an
	 * inline `function_exists()`) so the unavailable branch is deterministically
	 * unit-testable without mocking a PHP internal — Brain Monkey-defined function
	 * symbols persist within a process, making an inline `function_exists` guard
	 * untestable for the "absent" case.
	 *
	 * @return bool True when `wc_get_product()` can be called.
	 */
	protected function isWooCommerceAvailable(): bool {
		return function_exists( 'wc_get_product' );
	}
}
