<?php
/**
 * Lidmaatskap plan-slot value object (Story 4.1, FR-4).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * One launch lidmaatskap plan slot (FR-4 / Story 4.1) — an immutable description
 * of a sellable lidmaatskap, NOT the sellable product itself.
 *
 * A slot binds a fixed {@see LidmaatskapTerm} (1/6/12 months) to its WooCommerce
 * product id (nullable when unmapped). It deliberately carries:
 *  - the term LENGTH (the INK-held fixed value);
 *  - the WooCommerce product id (the mapping, admin/config-driven);
 *  - NO price field — the price is owned by the WooCommerce product and resolved
 *    at runtime by {@see MembershipPlans::priceFor()} (AC-2: no hardcoded value);
 *  - NO discount/savings field — a genuine recurring discount is post-launch
 *    (Story 4.11), and there is no surface for any "%-off"/"save R…"/"best value"
 *    vanity framing (AC-3). Every plan can be bought with automatic renewal
 *    ({@see isRecurring()}; owner ruling 2026-12-05, Story 4.9).
 *
 * THE conflation rule (AD-1): a plan describes lidmaatskap access only — zero
 * reference to writer Gradering (`Ink\Tiers`).
 *
 * @package Ink\Core
 */
final class MembershipPlan {

	/**
	 * Describe one launch plan slot (a fixed term + its WooCommerce product id).
	 *
	 * @param LidmaatskapTerm $term      The fixed term length (1/6/12 months).
	 * @param int|null        $productId The mapped WooCommerce product id, or null when unmapped.
	 */
	public function __construct(
		public readonly LidmaatskapTerm $term,
		public readonly ?int $productId = null,
	) {}

	/**
	 * Whether this plan can be bought with automatic renewal: Payfast recurring billing
	 * every term (owner ruling 2026-12-05 supersedes Story 4.1 AC-1 "no auto-renew at
	 * launch"; {@see RecurringBilling}). The member chooses per purchase ("Hernieu my
	 * lidmaatskap outomaties", ticked by default).
	 */
	public function isRecurring(): bool {
		return true;
	}
}
