<?php
/**
 * Entitlement module bootstrap.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

use Ink\Kernel\Module as ModuleContract;
use Ink\Kernel\Scalar;

defined( 'ABSPATH' ) || exit;

/**
 * Entitlement module — the WooCommerce Memberships seam (Epic 4).
 *
 * Story 4.1 populated the FIRST piece of this module: the config-driven
 * lidmaatskap PLAN REGISTRY ({@see MembershipPlans} / {@see LidmaatskapTerm} /
 * {@see MembershipPlan}), exposed to the rest of `ink-core` through {@see Api}
 * (the only cross-module surface). The three launch plan slots are fixed-term
 * (1/6/12 months — {@see LidmaatskapTerm}); the price is owned by the WooCommerce
 * product and resolved at runtime ({@see MembershipPlans::priceFor()}), never a
 * hardcoded value. Every plan can be bought with automatic renewal (owner ruling
 * 2026-12-05); no discount (Story 4.11 stays post-launch).
 *
 * Story 4.2 adds the front-end PayFast purchase SEAM ({@see PurchaseActivation}):
 * it initiates a purchase of a 4.1 plan by handing off to the WooCommerce checkout
 * / WC PayFast gateway, and REACTS to the WooCommerce Memberships activation
 * transition (`wc_memberships_user_membership_status_changed`, gated on `active`)
 * to self-activate the lidmaatskap with no manual EFT/admin step and fire the
 * thank-you/activation email trigger via the Notifications API (placeholder
 * template, send toggle OFF — Story 4.8 owns the copy). PayFast is off-site; this
 * module stores no card data and hardcodes no gateway credential (AD-4).
 *
 * Story 4.3 adds the submission-entitlement gate {@see SubmissionGate} (facaded by
 * {@see Api::can_submit()}, AD-2): "may this user plaas right now?", evaluated
 * against the WooCommerce Membership END DATE in SAST (NOT the cron-flipped status
 * flag), through end of day SAST on the expiry day, via the single reusable
 * {@see \Ink\Kernel\Sast} boundary helper. Auto-revoke is EMERGENT (a lapsed end
 * date simply returns false — no revoke routine, no write that deletes the account,
 * touches `ink_writer_tier`, or unpublishes a bydrae). It is a PURE RUNTIME
 * evaluation invoked on demand by its consumers (the publish point in Story 6.8 /
 * `Ink\Submission`, and AD-3 challenge entry), NOT a hook subscriber (AD-6: "`plaas`
 * eligibility is evaluated at runtime … not modeled as a capability"), so it adds no
 * `add_action` to {@see register()}.
 *
 * Story 4.6 adds the storefront-UI suppression seam {@see StorefrontSuppression}: it
 * hides the GENERAL WooCommerce storefront (shop/catalog page + product archives, the
 * cart page, generic add-to-cart affordances, inapplicable My-Account tabs) via
 * documented WooCommerce/WP hooks/filters so the site reads as a community, not a shop
 * (FR-10) — while CARVING OUT the lidmaatskap purchase flow (the checkout page + an
 * add-to-cart for a configured Story-4.1 lidmaatskap product, identified through the
 * SAME {@see MembershipPlans} product-id set {@see SubmissionGate::inkProductIds()}
 * uses). It reimplements no WooCommerce behaviour and edits no plugin file; when
 * WooCommerce is inactive it wires zero hooks (graceful no-op). It carries zero
 * `Ink\Tiers` coupling (store suppression is unrelated to writer Gradering).
 *
 * Story 4.7 adds the lid-family Afrikaans STATUS MESSAGES (FR-9): the four
 * access-state messages (active / expired / access-denied / payment-failed) are
 * projected as single-source, glossary-backed literals into {@see \Ink\I18n\Terms}
 * (from `docs/afrikaans-terms.md` Deel 3 — human-authored, never AI-translated), and
 * the state→message resolution lives in {@see MembershipStatus} (the closed access-
 * state enum, mirroring {@see LidmaatskapTerm}) + {@see StatusMessages} (the resolver),
 * exposed through {@see Api::statusMessage()} / {@see Api::statusMessageFor()}. Like
 * the 4.3 gate, the resolver is a PURE ON-DEMAND READ — it registers NO hook (so
 * {@see register()} is unchanged by Story 4.7) and renders nothing. The render
 * CONSUMERS are later stories: the publish-DENIAL point (Story 6.8, `Ink\Submission`)
 * and the My Profiel / Skrywerprofiel status SURFACE (Story 9.4).
 *
 * Story 4.8 adds the lidmaatskap LIFECYCLE EMAILS (FR-9a / R5): the expiry-warning
 * half lives in the {@see LifecycleEmails} collaborator — a 1-week-prior warning on
 * every term + a 1-month-prior warning on longer terms (6/12), scheduled off the
 * shared SAST expiry anchor ({@see \Ink\Kernel\Sast}, AD-2) via Action Scheduler
 * (bundled with WooCommerce; AD-6/AD-9), re-checked LIVE on send (a renewed/cancelled
 * lid is not warned, reusing the 4.3 end-of-day-SAST logic), each type toggleable
 * on/off PER TERM (the {type}×{term} matrix via the 1.12 `TemplateStore` per-term
 * toggle keys, fail-safe OFF). The activation thank-you stays the ONE
 * {@see PurchaseActivation} template (`ink_membership_activated_email`) — 4.8 only adds
 * its per-term toggle gate (not a second template). All copy is human-authored
 * Afrikaans (ui-copy-translations.md) with send toggles OFF until staff enable them
 * (NFR-1 / Gate D; never AI-translated). It routes through the Notifications form-letter store,
 * not the 4.7 status registry.
 *
 * Stories 4.9 / 4.10 (owner ruling 2026-12-05: recurring billing is in for launch) add
 * automatic renewal through Payfast recurring billing: {@see RecurringBilling} (checkout
 * choice, Payfast hand-off, renewal ITNs, end-of-term handling), {@see RenewalActions}
 * (cancel / revoke / switch term), {@see RenewalEmails} (renewal upcoming / renewed /
 * payment failed), {@see RenewalAdmin} (staff visibility). No recurring discount (4.11): confirmed by the owner, ruling D35, 2026-12-05.
 *
 * THE conflation rule (AD-1, FR-13): Entitlement controls submission entitlement
 * and is kept strictly independent of writer Gradering — `Ink\Entitlement` ⟂
 * `Ink\Tiers`. This module MUST NOT reference `Ink\Tiers\*`; the absence of that
 * edge is the conflation rule, enforced in CI by Deptrac/PHPArkitect (AD-1/AD-8).
 *
 * @package Ink\Core
 */
final class Module implements ModuleContract {

	/**
	 * Register this module's hooks.
	 *
	 * Dispatched once by the Kernel on `init` (via `Plugin::registerModules()`).
	 *
	 * Story 4.1 registers the PRODUCT-MAPPING SETTING — the `term-months =>
	 * product_id` map ({@see MembershipPlans::OPTION_PRODUCTS}) that drives which
	 * WooCommerce product each plan slot resolves its runtime price from. Without
	 * this, nothing could populate the mapping and the registry would always return
	 * null in practice (the "no producer" gap). `register_setting()` declares the
	 * option's existence, type, and a fail-safe `is_array`-guarded sanitiser so a
	 * later admin UI (the Lidmaatskap admin surface) — or `update_option()` /
	 * `wp i18n`-style scripting — has a documented, sanitised persisted store. The
	 * map can ALSO be supplied/overridden without persistence via the
	 * {@see MembershipPlans::FILTER_PRODUCTS} filter (the config seam), so site
	 * config needs no `ink-core` edit.
	 *
	 * The plan registry itself ({@see MembershipPlans}) stays a passive, config-
	 * driven ACCESSOR consumed on demand through {@see Api} — it owns no runtime
	 * hooks. The 4.3 {@see SubmissionGate} (`can_submit()`) is likewise a pure
	 * on-demand runtime evaluation — it registers NO hook (AD-6), so this method is
	 * unchanged by Story 4.3.
	 *
	 * Story 4.2 wires the {@see PurchaseActivation} collaborator (the one-
	 * collaborator-per-concern house style, mirroring `Accounts\Module →
	 * {Registration, Onboarding, Approval}`): it registers the WooCommerce
	 * Memberships activation listener + the activation email template. Its
	 * behaviour is self-gated (the `new_status === active` check + the send toggle),
	 * so wiring it unconditionally is safe.
	 *
	 * Story 4.6 wires the {@see StorefrontSuppression} collaborator (the same house
	 * style): it suppresses the general WooCommerce storefront via documented hooks,
	 * carving out the lidmaatskap purchase flow. It is self-gated — its own
	 * `register()` wires ZERO hooks when WooCommerce is inactive
	 * ({@see StorefrontSuppression::isWooCommerceActive()}) — so wiring it
	 * unconditionally here is safe and never fatals on a WC-absent install.
	 *
	 * Story 4.8 wires the {@see LifecycleEmails} collaborator (the same house style):
	 * it registers the two expiry-warning templates (Afrikaans-source, toggles OFF),
	 * the WC Memberships status-change listener at priority 20 (AFTER 4.2's priority-10
	 * thank-you trigger — one transition fires the thank-you then (re)schedules/cancels
	 * the warnings), and the Action Scheduler send callback. Self-gated by the `→ active`
	 * check + the Action-Scheduler/WC availability seams + the fail-safe-OFF per-term
	 * toggles, so wiring it unconditionally is safe on a WC / Action-Scheduler-absent
	 * install (graceful no-op, no fatal).
	 *
	 * `registerSettings()` is called DIRECTLY (not via a nested `add_action(
	 * 'init', … )`): this method is itself invoked from the Kernel's module
	 * dispatch, which already runs on `init`, so a second `add_action( 'init',
	 * … )` from within that running hook would never fire.
	 */
	public function register(): void {
		$this->registerSettings();

		( new PurchaseActivation() )->register();
		( new StorefrontSuppression() )->register();
		( new LifecycleEmails() )->register();
		// Whole-rand price display on WooCommerce surfaces (owner, 2026-12-05).
		( new PriceFormat() )->register();
		// Whole-rand prices on the product screen (ruling D10).
		// Automatic renewal (Stories 4.9 / 4.10, owner ruling 2026-12-05).
		( new RecurringBilling() )->register();
		( new RenewalActions() )->register();
		( new RenewalAdmin() )->register();
		// One membership in the cart, quantity 1; a second replaces the first (ruling D54).
		( new SingleMembership() )->register();
		// WC Memberships' own English member e-mails are off; INK sends its own (ruling D32).
		( new MembershipsEmails() )->register();
		// The staff note to a member, in Afrikaans (ruling D49).
		( new MembershipNoteEmail() )->register();
	}

	/**
	 * Register the `ink_membership_plan_products` option as a sanitised setting.
	 *
	 * The persisted store for the product mapping (FIX-D): a `term-months =>
	 * product_id` array, fail-safe empty. The `sanitize_callback` coerces any
	 * payload through {@see sanitizeProductMap()} so a non-array / non-scalar write
	 * can never reach the lookup (the Epic-2 "non-scalar to coercion" bug class).
	 * Mirrors {@see \Ink\Accounts\Approval::registerMeta()}' single-source-const +
	 * registered-default + guarded-sanitiser house style.
	 */
	public function registerSettings(): void {
		register_setting(
			'ink_entitlement',
			MembershipPlans::OPTION_PRODUCTS,
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => array( self::class, 'sanitizeProductMap' ),
				'show_in_rest'      => false,
			)
		);
	}

	/**
	 * Sanitise the product-mapping option to an `int term-months => int product_id` array.
	 *
	 * Fail-safe: a non-array payload collapses to an empty map; each row is kept
	 * only when both the key and the value coerce to a positive int (a term length
	 * and a product id are both positive ints). No raw value reaches persistence.
	 *
	 * @param mixed $value The submitted option value.
	 * @return array<int, int> The sanitised map.
	 */
	public static function sanitizeProductMap( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$clean = array();

		foreach ( $value as $key => $product_id ) {
			// Array keys are inherently int|string; only the value needs the guard
			// (the Epic-2 "non-scalar to coercion" bug class).
			if ( ! Scalar::safe( $product_id ) ) {
				continue;
			}

			$term_months = (int) trim( (string) $key );
			$product_id  = (int) $product_id;

			if ( $term_months > 0 && $product_id > 0 ) {
				$clean[ $term_months ] = $product_id;
			}
		}

		return $clean;
	}
}
