<?php
/**
 * Automatic membership renewal through Payfast recurring billing (Story 4.9; owner ruling
 * 2026-12-05: recurring billing is in for launch, "Hernieu my lidmaatskap outomaties" ticked
 * by default).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * Recurring billing on top of the existing stack (WooCommerce + WooCommerce Memberships +
 * the free WooCommerce Payfast gateway), with no WooCommerce Subscriptions:
 *
 *  1. **The choice.** The term picker posts `ink_outo` with the add-to-cart (ticked by
 *     default); it rides the cart item onto the order line, and the classic checkout shows
 *     the board's "Hernieu my lidmaatskap outomaties" box, which wins. The order carries the
 *     decision in {@see ORDER_META} (`ja` / `nee`).
 *  2. **The hand-off.** For an order that is exactly one INK lidmaatskap and says `ja`, the
 *     gateway's documented `woocommerce_gateway_payfast_payment_data_to_send` filter adds
 *     Payfast's recurring-billing fields ({@see subscriptionFields()}: `subscription_type=1`,
 *     the term's `frequency`, `recurring_amount`, `cycles=0` = until cancelled). Payfast
 *     then charges the card every term by itself.
 *  3. **The first payment.** The gateway completes the order as before (WooCommerce
 *     Memberships grants the membership); its `woocommerce_payfast_handle_itn_payment_complete`
 *     action hands INK the subscription token, which starts the member's {@see Renewal}.
 *  4. **Each renewal.** Payfast posts an ITN for every later charge to the same notify URL,
 *     carrying the first order's fields. The gateway would treat it as a repeat of the first
 *     order (and on a failed charge would mark that paid order failed), so {@see onItn()}
 *     runs first: it recognises a renewal ITN by the stored token and an unseen payment id
 *     ({@see classifyItn()}), checks it is genuine (signature, Payfast's own validation
 *     call, source IP outside the sandbox), and then
 *     - COMPLETE: makes a paid renewal order for the term's product; WooCommerce
 *       Memberships extends the membership from its end date, exactly as a manual renewal;
 *     - FAILED: records the failure and sends the payment-failed letter; the membership
 *       runs to the end of the paid term;
 *     - CANCELLED (Payfast or the member's bank stopped it): renewal ends.
 *  5. **Cancel / revoke / switch** are member actions ({@see RenewalActions}).
 *  6. **The end of a term.** Payfast charges on the renewal day, which can land a few hours
 *     after WooCommerce Memberships' exact expiry instant, so a membership that is renewing
 *     automatically gets {@see GRACE_SECONDS} before it is expired ({@see filterExpire()}).
 *     When a membership does end with no INK membership left (cancelled term ran out, or a
 *     renewal failed), the Payfast subscription is cancelled for good; a daily sweep retries
 *     any cancel Payfast did not accept, so nobody is charged after the end.
 *
 * Not `final`: the WooCommerce / Payfast calls are protected seams for the unit suite.
 *
 * @package Ink\Core
 */
class RecurringBilling {

	/** Order meta: the member's choice, `ja` or `nee`. */
	public const ORDER_META = '_ink_outo_hernu';

	/** Cart item / order line key for the picker's choice. */
	public const ITEM_KEY = 'ink_outo';

	/** Order line meta carrying the picker's choice. */
	public const LINE_META = '_ink_outo';

	/** The request arg the term picker posts (hidden `0`, then the checkbox `1`). */
	public const PICKER_ARG = 'ink_outo';

	/** The classic-checkout checkbox. */
	public const CHECKOUT_FIELD = 'ink_outo_hernu';

	/** Posted with the classic-checkout box, so an unticked box reads as `nee`. */
	public const CHECKOUT_MARKER = 'ink_outo_hernu_vorm';

	/** Renewal orders' `created_via`. */
	public const CREATED_VIA = 'ink-hernuwing';

	/** Renewal order meta: the order whose subscription paid it. */
	public const RENEWAL_OF_META = '_ink_hernuwing_van';

	/** The daily sweep hook. */
	public const SWEEP_HOOK = 'ink_entitlement_renewal_sweep';

	/** How long an automatically renewing membership is kept past its end for the charge. */
	public const GRACE_SECONDS = 3 * 86400;

	/** The WooCommerce Memberships expiry action (rescheduled for the grace). */
	public const WCM_EXPIRY_HOOK = 'wc_memberships_user_membership_expiry';

	/**
	 * The plan registry.
	 *
	 * @var MembershipPlans
	 */
	protected MembershipPlans $plans;

	/**
	 * The renewal records.
	 *
	 * @var RenewalStore
	 */
	protected RenewalStore $store;

	/**
	 * The Payfast subscription API.
	 *
	 * @var PayfastSubscriptions
	 */
	protected PayfastSubscriptions $payfast;

	/**
	 * Build with its collaborators (defaults for production).
	 *
	 * @param MembershipPlans|null      $plans   The plan registry.
	 * @param RenewalStore|null         $store   The renewal records.
	 * @param PayfastSubscriptions|null $payfast The Payfast API.
	 */
	public function __construct( ?MembershipPlans $plans = null, ?RenewalStore $store = null, ?PayfastSubscriptions $payfast = null ) {
		$this->plans   = $plans ?? new MembershipPlans();
		$this->store   = $store ?? new RenewalStore();
		$this->payfast = $payfast ?? new PayfastSubscriptions();
	}

	/**
	 * Wire the hooks. Runs on `init`.
	 */
	public function register(): void {
		RenewalEmails::registerTemplates();

		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'onAddCartItemData' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'onCreateLineItem' ), 10, 3 );
		add_action( 'woocommerce_review_order_before_payment', array( $this, 'renderCheckoutChoice' ) );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'onCreateOrder' ) );
		add_action( 'woocommerce_store_api_checkout_update_order_from_request', array( $this, 'onCreateOrder' ) );
		add_filter( 'woocommerce_gateway_payfast_payment_data_to_send', array( $this, 'filterPayfastData' ), 10, 2 );
		add_action( 'woocommerce_payfast_handle_itn_payment_complete', array( $this, 'onFirstPayment' ), 10, 2 );
		add_action( 'woocommerce_api_wc_gateway_payfast', array( $this, 'onItn' ), 1 );
		add_filter( 'wc_memberships_expire_user_membership', array( $this, 'filterExpire' ), 10, 2 );
		add_action( PurchaseActivation::HOOK_STATUS_CHANGED, array( $this, 'onMembershipStatusChanged' ), 30, 3 );
		add_action( 'woocommerce_thankyou', array( $this, 'renderThankYouLine' ), 5 );
		add_action( self::SWEEP_HOOK, array( $this, 'sweep' ) );

		if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( self::SWEEP_HOOK ) ) {
			wp_schedule_event( time() + 3600, 'daily', self::SWEEP_HOOK );
		}
	}

	// ---------------------------------------------------------------------------------------
	// Pure rules.
	// ---------------------------------------------------------------------------------------

	/**
	 * The member's choice from a request value: only an explicit `0` / `nee` / `off` turns it
	 * off; absent means the default, on. Pure.
	 *
	 * @param mixed $raw The posted value, or null when absent.
	 * @return string `ja` or `nee`.
	 */
	public static function choiceFrom( mixed $raw ): string {
		if ( ! is_scalar( $raw ) ) {
			return 'ja';
		}

		return in_array( strtolower( trim( (string) $raw ) ), array( '0', 'nee', 'no', 'off' ), true ) ? 'nee' : 'ja';
	}

	/**
	 * The Payfast recurring-billing fields for a term, appended after the gateway's own fields
	 * (Payfast signs them in this documented order). Pure.
	 *
	 * @param LidmaatskapTerm $term   The term each charge buys.
	 * @param string          $amount The recurring amount, as the gateway formats `amount`.
	 * @return array<string, string>
	 */
	public static function subscriptionFields( LidmaatskapTerm $term, string $amount ): array {
		return array(
			'subscription_type' => '1',
			'recurring_amount'  => $amount,
			'frequency'         => (string) $term->payfastFrequency(),
			'cycles'            => '0',
		);
	}

	/**
	 * What a Payfast ITN is to INK. Pure.
	 *
	 *  - `skip`:      not a renewal of a subscription INK knows: the gateway handles it (the
	 *                 first payment, competition entries, anything else);
	 *  - `duplicate`: a repeat of a payment already handled: acknowledge, change nothing;
	 *  - `ignore`:    a renewal state INK does not act on (PENDING): acknowledge;
	 *  - `complete` / `failed` / `cancelled`: act on it.
	 *
	 * @param array<string, mixed> $data              The ITN post data.
	 * @param Renewal|null         $record            The order owner's renewal record.
	 * @param int                  $orderId           The order the ITN names (`custom_str3`).
	 * @param string               $originalPaymentId The first payment's id (the order's transaction id).
	 * @return string
	 */
	public static function classifyItn( array $data, ?Renewal $record, int $orderId, string $originalPaymentId ): string {
		if ( null === $record || $orderId <= 0 || $record->orderId !== $orderId ) {
			return 'skip';
		}

		$token = is_scalar( $data['token'] ?? null ) ? (string) $data['token'] : '';

		if ( '' === $token || ! hash_equals( $record->token, $token ) ) {
			return 'skip';
		}

		$status = is_scalar( $data['payment_status'] ?? null ) ? strtoupper( (string) $data['payment_status'] ) : '';

		if ( 'CANCELLED' === $status ) {
			return 'cancelled';
		}

		$payment_id = is_scalar( $data['pf_payment_id'] ?? null ) ? (string) $data['pf_payment_id'] : '';

		if ( '' === $payment_id || $payment_id === $originalPaymentId || $record->hasPayment( $payment_id ) ) {
			return 'duplicate';
		}

		return match ( $status ) {
			'COMPLETE' => 'complete',
			'FAILED'   => 'failed',
			default    => 'ignore',
		};
	}

	/**
	 * Whether an expiring membership that renews automatically is still inside the grace for
	 * Payfast's charge. Pure.
	 *
	 * @param int $end The membership end (UNIX).
	 * @param int $now The current UNIX time.
	 * @return bool
	 */
	public static function defersExpiry( int $end, int $now ): bool {
		return $end > 0 && $now < $end + self::GRACE_SECONDS;
	}

	/**
	 * Whether a charged amount (rands, as Payfast posts it) is the recurring amount. Pure.
	 *
	 * @param mixed $gross  `amount_gross`.
	 * @param int   $amount The expected amount in cents.
	 * @return bool
	 */
	public static function amountMatches( mixed $gross, int $amount ): bool {
		return is_numeric( $gross ) && $amount > 0 && abs( (int) round( (float) $gross * 100 ) - $amount ) < 1;
	}

	/**
	 * The renewal date after a purchase on `$paid`: one term later. Pure.
	 *
	 * @param int             $paid The payment time (UNIX).
	 * @param LidmaatskapTerm $term The term.
	 * @return int
	 */
	public static function nextRenewal( int $paid, LidmaatskapTerm $term ): int {
		return ( new \DateTimeImmutable( '@' . $paid ) )->modify( '+' . $term->months() . ' months' )->getTimestamp();
	}

	// ---------------------------------------------------------------------------------------
	// The choice.
	// ---------------------------------------------------------------------------------------

	/**
	 * `woocommerce_add_cart_item_data`: keep the picker's choice on an INK lidmaatskap item.
	 *
	 * @param mixed $data       The cart item data.
	 * @param mixed $product_id The product added.
	 * @return mixed
	 */
	public function onAddCartItemData( mixed $data, mixed $product_id ): mixed {
		if ( ! is_array( $data ) || null === $this->plans->termForProduct( (int) $product_id ) ) {
			return $data;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a display preference on WooCommerce's own add-to-cart request; it charges nothing by itself.
		$raw = isset( $_REQUEST[ self::PICKER_ARG ] ) && is_scalar( $_REQUEST[ self::PICKER_ARG ] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST[ self::PICKER_ARG ] ) ) : null;

		$data[ self::ITEM_KEY ] = self::choiceFrom( $raw );

		return $data;
	}

	/**
	 * `woocommerce_checkout_create_order_line_item`: carry the choice onto the order line.
	 *
	 * @param mixed  $item The order line.
	 * @param string $key  The cart item key.
	 * @param mixed  $values The cart item.
	 */
	public function onCreateLineItem( mixed $item, $key, mixed $values ): void {
		if ( is_object( $item ) && method_exists( $item, 'add_meta_data' ) && is_array( $values ) && isset( $values[ self::ITEM_KEY ] ) ) {
			$item->add_meta_data( self::LINE_META, self::choiceFrom( $values[ self::ITEM_KEY ] ), true );
		}
	}

	/**
	 * `woocommerce_review_order_before_payment`: the board's (Betaal) auto-renew box on the
	 * classic checkout, ticked unless the member unticked it in the picker.
	 */
	public function renderCheckoutChoice(): void {
		echo $this->checkoutChoiceHtml(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self-escaped.
	}

	/**
	 * The auto-renew box for the cart's INK lidmaatskap, '' when the cart holds none. Used by the
	 * classic checkout hook and by INK's own Betaal page (`Ink\Checkout`), so the field and the
	 * default (ticked) live in one place.
	 *
	 * @return string
	 */
	public function checkoutChoiceHtml(): string {
		$choice = $this->cartChoice();

		if ( null === $choice ) {
			return '';
		}

		return self::checkboxHtml( self::CHECKOUT_FIELD, '1', 'ja' === $choice, self::CHECKOUT_MARKER );
	}

	/**
	 * The board's auto-renew checkbox (`label.ink-lid__outo`, boards Betaal / Lidmaatskap*).
	 * Pure. With `$marker` a hidden field is posted beside it; with `$off` a hidden "off"
	 * value is posted before it (the GET picker: PHP keeps the last value, so a ticked box
	 * wins and an unticked one leaves the `0`).
	 *
	 * @param string $name    The checkbox name.
	 * @param string $value   The checkbox value.
	 * @param bool   $checked Whether it is ticked.
	 * @param string $marker  A hidden marker field name, or ''.
	 * @param string $off     A hidden "off" value under the same name, or ''.
	 * @return string
	 */
	public static function checkboxHtml( string $name, string $value, bool $checked, string $marker = '', string $off = '' ): string {
		return ( '' !== $marker ? '<input type="hidden" name="' . esc_attr( $marker ) . '" value="1">' : '' )
			. ( '' !== $off ? '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $off ) . '">' : '' )
			. '<label class="ink-lid__outo"><input class="ink-checkbox" type="checkbox" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( $checked ? ' checked' : '' ) . '>'
			. '<span>' . esc_html__( 'Hernieu my lidmaatskap outomaties', 'ink-core' ) . '<br><span class="ink-lid__hulp">'
			. esc_html__( 'Jy kan enige tyd kanselleer. Jou lidmaatskap bly aktief tot die volgende hernieuwingsdatum.', 'ink-core' )
			. '</span></span></label>';
	}

	/**
	 * `woocommerce_checkout_create_order` (classic) and
	 * `woocommerce_store_api_checkout_update_order_from_request` (blocks): record the choice
	 * on an order for an INK lidmaatskap. The classic box wins when it was on the form;
	 * otherwise the picker's choice on the line; otherwise the default, on.
	 *
	 * @param mixed $order The order.
	 */
	public function onCreateOrder( mixed $order ): void {
		if ( ! is_object( $order ) || ! method_exists( $order, 'update_meta_data' ) || null === $this->membershipLine( $order ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- WooCommerce verified its checkout nonce before this action.
		if ( isset( $_POST[ self::CHECKOUT_MARKER ] ) ) {
			$choice = isset( $_POST[ self::CHECKOUT_FIELD ] ) ? 'ja' : 'nee';
		} else {
			$choice = $this->lineChoice( $order ) ?? 'ja';
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$order->update_meta_data( self::ORDER_META, $choice );
	}

	// ---------------------------------------------------------------------------------------
	// The hand-off and the first payment.
	// ---------------------------------------------------------------------------------------

	/**
	 * The gateway's `woocommerce_gateway_payfast_payment_data_to_send`: add the recurring
	 * fields to an INK lidmaatskap order that asked for automatic renewal.
	 *
	 * @param mixed $data     The fields the gateway posts to Payfast.
	 * @param mixed $order_id The order.
	 * @return mixed
	 */
	public function filterPayfastData( mixed $data, mixed $order_id ): mixed {
		if ( ! is_array( $data ) || isset( $data['subscription_type'] ) ) {
			return $data;
		}

		$order = $this->order( (int) $order_id );
		$term  = null !== $order ? $this->renewableTerm( $order ) : null;

		if ( null === $term || 'ja' !== (string) $order->get_meta( self::ORDER_META ) ) {
			return $data;
		}

		return array_merge( $data, self::subscriptionFields( $term, (string) ( $data['amount'] ?? $order->get_total() ) ) );
	}

	/**
	 * The gateway's `woocommerce_payfast_handle_itn_payment_complete` (the first payment):
	 * start the member's renewal record with Payfast's subscription token. A member who had an
	 * older subscription still open at Payfast has it cancelled, so nobody pays twice.
	 *
	 * @param mixed $data  The ITN data.
	 * @param mixed $order The order.
	 */
	public function onFirstPayment( mixed $data, mixed $order ): void {
		if ( ! is_array( $data ) || ! is_object( $order ) || ! method_exists( $order, 'get_meta' ) || 'ja' !== (string) $order->get_meta( self::ORDER_META ) ) {
			return;
		}

		$token   = is_scalar( $data['token'] ?? null ) ? sanitize_text_field( (string) $data['token'] ) : '';
		$term    = $this->renewableTerm( $order );
		$user_id = (int) $order->get_customer_id();

		if ( '' === $token || null === $term || $user_id <= 0 ) {
			return;
		}

		$old = $this->store->get( $user_id );

		if ( null !== $old && $old->token !== $token && $old->payfastOpen ) {
			$this->payfast->cancel( $old->token );
		}

		$payment_id = is_scalar( $data['pf_payment_id'] ?? null ) ? sanitize_text_field( (string) $data['pf_payment_id'] ) : '';

		$this->store->save( $user_id, Renewal::start( $token, (int) $order->get_id(), $term->months(), (int) round( (float) $order->get_total() * 100 ), $payment_id, self::nextRenewal( time(), $term ) ) );
		$this->note( $order, 'INK: outomatiese hernieuwing aktief (Payfast).' );
	}

	// ---------------------------------------------------------------------------------------
	// Renewal ITNs.
	// ---------------------------------------------------------------------------------------

	/**
	 * `woocommerce_api_wc_gateway_payfast` at priority 1, before the gateway: handle a renewal
	 * ITN and stop, or let the gateway have anything else.
	 */
	public function onItn(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- a Payfast server post: verified by signature + Payfast's validation call below.
		$data = function_exists( 'stripslashes_deep' ) ? stripslashes_deep( $_POST ) : $_POST;

		if ( ! is_array( $data ) || array() === $data ) {
			return;
		}

		$this->handleItn( $data );
	}

	/**
	 * Handle one ITN's data; true when INK handled it (and the gateway must not).
	 *
	 * @param array<string, mixed> $data The ITN post data.
	 * @return bool
	 */
	public function handleItn( array $data ): bool {
		$order_id = is_scalar( $data['custom_str3'] ?? null ) ? (int) $data['custom_str3'] : 0;
		$order    = $this->order( $order_id );

		if ( null === $order ) {
			return false;
		}

		$user_id = (int) $order->get_customer_id();
		$record  = $this->store->get( $user_id );
		$kind    = self::classifyItn( $data, $record, $order_id, (string) $order->get_transaction_id() );

		if ( 'skip' === $kind || null === $record || ! $this->itnIsGenuine( $data ) ) {
			return false;
		}

		$payment_id = is_scalar( $data['pf_payment_id'] ?? null ) ? sanitize_text_field( (string) $data['pf_payment_id'] ) : '';

		switch ( $kind ) {
			case 'complete':
				$this->onRenewalPaid( $user_id, $record, $order, $payment_id, $data['amount_gross'] ?? null );
				break;

			case 'failed':
				$this->store->save( $user_id, $record->withFailure( $payment_id, time() ) );
				$this->note( $order, 'INK: hernieuwingsbetaling misluk (Payfast ' . $payment_id . ').' );
				$this->letter( RenewalEmails::FAILED_KEY, $user_id, $this->activeEnd( $user_id ), $record->amount );
				break;

			case 'cancelled':
				$this->store->save( $user_id, $record->end()->closedAtPayfast() );
				$this->note( $order, 'INK: Payfast het die hernieuwing gekanselleer.' );
				break;
		}

		$this->acknowledge();

		return true;
	}

	/**
	 * A renewal charge went through: a paid renewal order for the term's product, which
	 * WooCommerce Memberships turns into a longer membership.
	 *
	 * @param int     $user_id    The member.
	 * @param Renewal $record     The record.
	 * @param object  $order      The first order.
	 * @param string  $payment_id The Payfast payment id.
	 * @param mixed   $gross      The charged amount.
	 */
	private function onRenewalPaid( int $user_id, Renewal $record, object $order, string $payment_id, mixed $gross ): void {
		$term = $record->term();

		if ( null === $term || ! self::amountMatches( $gross, $record->amount ) ) {
			// Payfast charged something INK did not expect: remember the payment so it is not
			// re-processed, and leave it to staff (the note is on the first order).
			$this->store->save( $user_id, $record->withPayment( $payment_id ) );
			$this->note( $order, 'INK: hernieuwingsbetaling ' . $payment_id . ' se bedrag pas nie; lidmaatskap nie verleng nie.' );
			$this->alertAdmin(
				$user_id,
				$order,
				$payment_id,
				null === $term
					? 'Die lidmaatskaptermyn van die hernieuwing kon nie bepaal word nie.'
					: sprintf( 'Die bedrag wat Payfast gehef het (%s) stem nie ooreen met die verwagte bedrag (%s) nie.', is_scalar( $gross ) ? 'R' . (string) $gross : 'onbekend', self::rands( $record->amount ) )
			);
			return;
		}

		// Term switch (ruling D34): a member holds ONE membership. When the term being
		// renewed differs from the active membership's, that same membership is moved onto
		// the new term's plan BEFORE the renewal order is paid, so WooCommerce Memberships
		// extends it from its end (no second membership, no gap, and no status change, so
		// no "ended" / "activated" e-mail or kennisgewing).
		$membership = $this->activeMembership( $user_id );
		$current    = null !== $membership ? $this->plans->termForMembership( $membership ) : null;
		$switched   = null !== $membership && null !== $current && $current !== $term;

		if ( $switched && ! $this->moveMembershipToTerm( $membership, $term ) ) {
			// Never fall back to a second membership: remember the payment, leave it to staff.
			$this->store->save( $user_id, $record->withPayment( $payment_id ) );
			$this->note( $order, 'INK: hernieuwingsbetaling ' . $payment_id . ': lidmaatskap kon nie na die nuwe termyn geskuif word nie; nie verleng nie.' );
			$this->alertAdmin( $user_id, $order, $payment_id, 'Die lidmaatskap kon nie na die nuwe termyn geskuif word nie (termynwissel).' );
			return;
		}

		$renewal_id = $this->createRenewalOrder( $order, $term, $record->amount, $payment_id );
		$next       = self::nextRenewal( $record->next > 0 ? $record->next : time(), $term );
		$this->store->save( $user_id, $record->withPayment( $payment_id, $next ) );

		if ( $renewal_id <= 0 ) {
			$this->note( $order, 'INK: hernieuwingsbestelling vir ' . $payment_id . ' kon nie gemaak word nie.' );
			$this->alertAdmin( $user_id, $order, $payment_id, 'Die hernieuwingsbestelling kon nie gemaak word nie, so die lidmaatskap is nie verleng nie.' );
			return;
		}

		$this->note( $order, 'INK: hernieuwing betaal, bestelling ' . $renewal_id . '.' );
		// One letter: "changed" for a switch, "renewed" otherwise.
		$this->letter( $switched ? RenewalEmails::CHANGED_KEY : RenewalEmails::RENEWED_KEY, $user_id, $next, $record->amount );
	}

	/**
	 * Tell the site's admin address that a renewal payment landed but the membership was not
	 * extended (owner ruling D47). Called once per payment: the payment id is remembered on the
	 * record before this runs, so a repeated ITN is a duplicate ({@see self::classifyItn()}).
	 *
	 * @param int    $user_id    The member.
	 * @param object $order      The first order.
	 * @param string $payment_id The Payfast payment id.
	 * @param string $reason     What failed, in Afrikaans.
	 */
	private function alertAdmin( int $user_id, object $order, string $payment_id, string $reason ): void {
		$to = function_exists( 'get_option' ) ? (string) get_option( 'admin_email' ) : '';

		if ( '' === $to ) {
			return;
		}

		$user   = function_exists( 'get_userdata' ) ? get_userdata( $user_id ) : false;
		$member = is_object( $user ) && isset( $user->display_name, $user->user_email ) ? (string) $user->display_name . ' (' . (string) $user->user_email . ', gebruiker ' . $user_id . ')' : 'gebruiker ' . $user_id;
		$number = method_exists( $order, 'get_order_number' ) ? (string) $order->get_order_number() : ( method_exists( $order, 'get_id' ) ? (string) $order->get_id() : '' );
		$mail   = self::adminAlert( $number, $member, $payment_id, $reason );

		$this->sendMail( $to, $mail['subject'], $mail['body'] );
	}

	/**
	 * The admin alert's subject and body. Pure.
	 *
	 * @param string $number     The order number.
	 * @param string $member     The member, named.
	 * @param string $payment_id The Payfast payment id.
	 * @param string $reason     What failed.
	 * @return array{subject:string, body:string}
	 */
	public static function adminAlert( string $number, string $member, string $payment_id, string $reason ): array {
		return array(
			'subject' => 'INK: hernieuwingsbetaling ontvang, maar lidmaatskap nie verleng nie (bestelling ' . $number . ')',
			'body'    => "’n Lid se hernieuwingsbetaling het by Payfast deurgegaan, maar die lidmaatskap is nie verleng nie. Dit moet met die hand nagegaan word.\n\n"
				. 'Bestelling: ' . $number . "\n"
				. 'Lid: ' . $member . "\n"
				. 'Payfast-betaling: ' . $payment_id . "\n"
				. 'Wat het skeef geloop: ' . $reason . "\n\n"
				. "Die betaling is onthou en word nie weer verwerk nie. Maak asseblief die lidmaatskap reg, of betaal die geld terug.\n",
		);
	}

	/**
	 * Amount in cents as rands. Pure.
	 *
	 * @param int $cents The amount.
	 * @return string
	 */
	private static function rands( int $cents ): string {
		return 'R' . number_format( $cents / 100, 2, '.', '' );
	}

	/**
	 * Send a plain e-mail through `wp_mail` (the single sender setting applies through its filters). Seam.
	 *
	 * @param string $to      The address.
	 * @param string $subject The subject.
	 * @param string $body    The body.
	 */
	protected function sendMail( string $to, string $subject, string $body ): void {
		if ( function_exists( 'wp_mail' ) ) {
			wp_mail( $to, $subject, $body );
		}
	}

	/**
	 * Move the member's active membership onto the new term's WooCommerce Memberships plan,
	 * keeping its dates and status. Seam.
	 *
	 * @param object          $membership The active user-membership.
	 * @param LidmaatskapTerm $term       The term being switched to.
	 * @return bool Whether it now belongs to the new plan.
	 */
	protected function moveMembershipToTerm( object $membership, LidmaatskapTerm $term ): bool {
		$plan_id = $this->planIdFor( $term );

		if ( $plan_id <= 0 || ! method_exists( $membership, 'get_id' ) || ! function_exists( 'wp_update_post' ) ) {
			return false;
		}

		$id     = (int) $membership->get_id();
		$result = wp_update_post(
			array(
				'ID'          => $id,
				'post_parent' => $plan_id,
			),
			true
		);

		if ( is_wp_error( $result ) || (int) $result <= 0 ) {
			return false;
		}

		if ( function_exists( 'clean_post_cache' ) ) {
			clean_post_cache( $id );
		}

		return true;
	}

	/**
	 * The WooCommerce Memberships plan id whose products include the term's product, or 0. Seam.
	 *
	 * @param LidmaatskapTerm $term The term.
	 * @return int
	 */
	protected function planIdFor( LidmaatskapTerm $term ): int {
		$product_id = $this->plans->productIdFor( $term );

		if ( null === $product_id || ! function_exists( 'wc_memberships_get_membership_plans' ) ) {
			return 0;
		}

		foreach ( (array) wc_memberships_get_membership_plans() as $plan ) {
			if ( is_object( $plan ) && method_exists( $plan, 'get_product_ids' ) && method_exists( $plan, 'get_id' )
				&& in_array( $product_id, array_map( 'intval', (array) $plan->get_product_ids() ), true ) ) {
				return (int) $plan->get_id();
			}
		}

		return 0;
	}

	/**
	 * The member's active INK membership object, or null. Seam.
	 *
	 * @param int $user_id The member.
	 * @return object|null
	 */
	protected function activeMembership( int $user_id ): ?object {
		return ( new MembershipDates() )->activeMembershipFor( $user_id );
	}

	/**
	 * Send one of the renewal letters. Seam.
	 *
	 * @param string   $key     A RenewalEmails key.
	 * @param int      $user_id The member.
	 * @param int|null $date    The date for the letter.
	 * @param int      $amount  Cents.
	 */
	protected function letter( string $key, int $user_id, ?int $date, int $amount ): void {
		RenewalEmails::send( $key, $user_id, $date, $amount );
	}

	// ---------------------------------------------------------------------------------------
	// The end of a term.
	// ---------------------------------------------------------------------------------------

	/**
	 * `wc_memberships_expire_user_membership`: keep an automatically renewing membership for
	 * {@see GRACE_SECONDS} past its end so Payfast's charge on the renewal day can land, and
	 * look again at the end of the grace.
	 *
	 * @param mixed $expire     Whether to expire it.
	 * @param mixed $membership The WC Memberships user-membership.
	 * @return mixed
	 */
	public function filterExpire( mixed $expire, mixed $membership ): mixed {
		if ( true !== $expire || ! is_object( $membership ) || ! method_exists( $membership, 'get_user_id' ) || ! method_exists( $membership, 'get_end_date' ) ) {
			return $expire;
		}

		$record = $this->store->get( (int) $membership->get_user_id() );
		$term   = $this->plans->termForMembership( $membership );

		// Any INK membership of a member whose renewal is on. After "Skakel oor" the record
		// already names the NEW term while this membership is still the old one: it is the
		// one membership the member holds, and the charge moves it (ruling D34), so it must
		// wait for the charge too.
		if ( null === $record || ! $record->isActive() || null === $term ) {
			return $expire;
		}

		$end = (int) $membership->get_end_date( 'timestamp' );

		if ( ! self::defersExpiry( $end, time() ) ) {
			return $expire;
		}

		$this->scheduleExpiry( (int) $membership->get_id(), $end + self::GRACE_SECONDS );

		return false;
	}

	/**
	 * When an INK membership ends and the member has no active one left, stop the Payfast
	 * subscription for good (a cancelled term ran out, or renewal failed past the grace).
	 *
	 * @param mixed  $membership The WC Memberships user-membership.
	 * @param string $old_status The previous status.
	 * @param string $new_status The new status.
	 */
	public function onMembershipStatusChanged( mixed $membership, string $old_status, string $new_status ): void {
		if ( PurchaseActivation::STATUS_ACTIVE !== $old_status || ! in_array( $new_status, PurchaseActivation::ENDED_STATUSES, true ) ) {
			return;
		}

		if ( ! is_object( $membership ) || ! method_exists( $membership, 'get_user_id' ) || null === $this->plans->termForMembership( $membership ) ) {
			return;
		}

		$this->closeIfOver( (int) $membership->get_user_id() );
	}

	/**
	 * The daily sweep: retry every Payfast cancel that has not gone through yet.
	 */
	public function sweep(): void {
		foreach ( $this->store->userIds() as $user_id ) {
			$record = $this->store->get( $user_id );

			if ( null !== $record && $record->payfastOpen && ! $record->isActive() ) {
				$this->closeIfOver( $user_id );
			}
		}
	}

	/**
	 * End the member's renewal and cancel it at Payfast, unless they still hold an active INK
	 * membership (a cancelled member keeps access, and may revoke, until the end).
	 *
	 * @param int $user_id The member.
	 */
	protected function closeIfOver( int $user_id ): void {
		$record = $this->store->get( $user_id );

		if ( null === $record || ( $record->isEnded() && ! $record->payfastOpen ) || null !== $this->activeEnd( $user_id ) ) {
			return;
		}

		$record = $record->end();

		if ( $record->payfastOpen && $this->payfast->cancel( $record->token ) ) {
			$record = $record->closedAtPayfast();
		}

		$this->store->save( $user_id, $record );
	}

	/**
	 * `woocommerce_thankyou` (board BestellingOntvang): "Jou lidmaatskap word outomaties
	 * hernieu op …. Jy kan enige tyd kanselleer."
	 *
	 * @param mixed $order_id The order.
	 */
	public function renderThankYouLine( mixed $order_id ): void {
		echo $this->thankYouLine( (int) $order_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self-escaped.
	}

	/**
	 * The thank-you line for an order that renews automatically, '' for any other order. Also
	 * used by INK's own order-received page (`Ink\Checkout`).
	 *
	 * @param int $order_id The order.
	 * @return string
	 */
	public function thankYouLine( int $order_id ): string {
		$order = $this->order( $order_id );
		$term  = null !== $order ? $this->renewableTerm( $order ) : null;

		if ( null === $term || 'ja' !== (string) $order->get_meta( self::ORDER_META ) ) {
			return '';
		}

		$paid = method_exists( $order, 'get_date_created' ) && is_object( $order->get_date_created() ) ? (int) $order->get_date_created()->getTimestamp() : time();

		return sprintf(
			'<p class="ink-lid__hulp">%s</p>',
			esc_html(
				sprintf(
					/* translators: %s: the renewal date. */
					__( 'Jou lidmaatskap word outomaties hernieu op %s. Jy kan enige tyd kanselleer.', 'ink-core' ),
					date_i18n( (string) get_option( 'date_format' ), self::nextRenewal( $paid, $term ) )
				)
			)
		);
	}

	// ---------------------------------------------------------------------------------------
	// Reading orders and carts.
	// ---------------------------------------------------------------------------------------

	/**
	 * The term of an order that can be a subscription: exactly one line, an INK lidmaatskap,
	 * quantity 1, and no fees. Null otherwise.
	 *
	 * @param object $order The order.
	 * @return LidmaatskapTerm|null
	 */
	public function renewableTerm( object $order ): ?LidmaatskapTerm {
		if ( ! method_exists( $order, 'get_items' ) ) {
			return null;
		}

		$lines = array_values( (array) $order->get_items( 'line_item' ) );
		$fees  = (array) $order->get_items( 'fee' );

		if ( 1 !== count( $lines ) || array() !== $fees ) {
			return null;
		}

		$line = $this->membershipLine( $order );

		return null !== $line && 1 === (int) $line->get_quantity() ? $this->plans->termForProduct( (int) $line->get_product_id() ) : null;
	}

	/**
	 * The order's INK lidmaatskap line, or null.
	 *
	 * @param object $order The order.
	 * @return object|null
	 */
	protected function membershipLine( object $order ): ?object {
		if ( ! method_exists( $order, 'get_items' ) ) {
			return null;
		}

		foreach ( (array) $order->get_items( 'line_item' ) as $item ) {
			if ( is_object( $item ) && method_exists( $item, 'get_product_id' ) && null !== $this->plans->termForProduct( (int) $item->get_product_id() ) ) {
				return $item;
			}
		}

		return null;
	}

	/**
	 * The picker's choice on the order's lidmaatskap line, or null.
	 *
	 * @param object $order The order.
	 * @return string|null
	 */
	protected function lineChoice( object $order ): ?string {
		$line = $this->membershipLine( $order );

		if ( null === $line || ! method_exists( $line, 'get_meta' ) ) {
			return null;
		}

		$raw = $line->get_meta( self::LINE_META );

		return '' === $raw || null === $raw ? null : self::choiceFrom( $raw );
	}

	/**
	 * The cart's choice for its INK lidmaatskap item, or null when the cart holds none. Seam.
	 *
	 * @return string|null
	 */
	protected function cartChoice(): ?string {
		if ( ! function_exists( 'WC' ) || ! is_object( WC()->cart ) ) {
			return null;
		}

		foreach ( (array) WC()->cart->get_cart() as $item ) {
			if ( is_array( $item ) && null !== $this->plans->termForProduct( (int) ( $item['product_id'] ?? 0 ) ) ) {
				return isset( $item[ self::ITEM_KEY ] ) ? self::choiceFrom( $item[ self::ITEM_KEY ] ) : 'ja';
			}
		}

		return null;
	}

	// ---------------------------------------------------------------------------------------
	// Seams.
	// ---------------------------------------------------------------------------------------

	/**
	 * An order by id, or null. Seam.
	 *
	 * @param int $order_id The order.
	 * @return object|null
	 */
	protected function order( int $order_id ): ?object {
		if ( $order_id <= 0 || ! function_exists( 'wc_get_order' ) ) {
			return null;
		}

		$order = wc_get_order( $order_id );

		return is_object( $order ) ? $order : null;
	}

	/**
	 * The end (UNIX) of the member's active INK membership, or null. Seam.
	 *
	 * @param int $user_id The member.
	 * @return int|null
	 */
	protected function activeEnd( int $user_id ): ?int {
		$active = ( new MembershipDates() )->activeTimestampsFor( $user_id );

		return null === $active ? null : ( $active['end'] ?? null );
	}

	/**
	 * Whether a renewal ITN is genuine: its signature, Payfast's own validation call (the
	 * gateway's), and outside the sandbox the source IP (the gateway's list). Seam.
	 *
	 * @param array<string, mixed> $data The ITN post data.
	 * @return bool
	 */
	protected function itnIsGenuine( array $data ): bool {
		$signature = is_scalar( $data['signature'] ?? null ) ? (string) $data['signature'] : '';

		if ( '' === $signature || ! hash_equals( PayfastSubscriptions::itnSignature( $data, $this->payfast->passphrase() ), $signature ) ) {
			return false;
		}

		$gateway = $this->gateway();

		if ( null === $gateway || ! method_exists( $gateway, 'validate_response_data' ) ) {
			return false;
		}

		if ( ! $this->payfast->isSandbox() && method_exists( $gateway, 'is_valid_ip' ) ) {
			$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : '';

			if ( ! $gateway->is_valid_ip( $ip ) ) {
				return false;
			}
		}

		$check = $data;
		unset( $check['signature'] );

		return (bool) $gateway->validate_response_data( $check );
	}

	/**
	 * The installed WooCommerce Payfast gateway, or null. Seam.
	 *
	 * @return object|null
	 */
	protected function gateway(): ?object {
		if ( ! function_exists( 'WC' ) || ! is_object( WC()->payment_gateways() ) ) {
			return null;
		}

		$gateways = WC()->payment_gateways()->payment_gateways();

		return isset( $gateways['payfast'] ) && is_object( $gateways['payfast'] ) ? $gateways['payfast'] : null;
	}

	/**
	 * Make the paid renewal order. Seam.
	 *
	 * @param object          $order      The first order (customer, billing).
	 * @param LidmaatskapTerm $term       The term bought.
	 * @param int             $amount     The amount in cents.
	 * @param string          $payment_id The Payfast payment id.
	 * @return int The renewal order id, or 0.
	 */
	protected function createRenewalOrder( object $order, LidmaatskapTerm $term, int $amount, string $payment_id ): int {
		$product_id = $this->plans->productIdFor( $term );
		$product    = null !== $product_id && function_exists( 'wc_get_product' ) ? wc_get_product( $product_id ) : null;

		if ( ! is_object( $product ) || ! function_exists( 'wc_create_order' ) ) {
			return 0;
		}

		$renewal = wc_create_order(
			array(
				'customer_id' => (int) $order->get_customer_id(),
				'created_via' => self::CREATED_VIA,
			)
		);

		if ( ! is_object( $renewal ) || is_wp_error( $renewal ) ) {
			return 0;
		}

		$total = (string) ( $amount / 100 );

		$renewal->add_product(
			$product,
			1,
			array(
				'subtotal' => $total,
				'total'    => $total,
			)
		);
		$renewal->set_billing_first_name( (string) $order->get_billing_first_name() );
		$renewal->set_billing_last_name( (string) $order->get_billing_last_name() );
		$renewal->set_billing_email( (string) $order->get_billing_email() );
		$renewal->set_payment_method( (string) $order->get_payment_method() );
		$renewal->set_payment_method_title( (string) $order->get_payment_method_title() );
		$renewal->set_parent_id( (int) $order->get_id() );
		$renewal->update_meta_data( self::RENEWAL_OF_META, (int) $order->get_id() );
		$renewal->update_meta_data( self::ORDER_META, 'nee' );
		$renewal->calculate_totals( false );
		$renewal->save();

		// Paid: WooCommerce Memberships grants on processing/completed and extends the
		// membership from its end date (an early renewal).
		$renewal->payment_complete( $payment_id );

		return (int) $renewal->get_id();
	}

	/**
	 * Run the WooCommerce Memberships expiry again at `$when`. Seam.
	 *
	 * @param int $membership_id The user-membership.
	 * @param int $when          UNIX time.
	 */
	protected function scheduleExpiry( int $membership_id, int $when ): void {
		if ( $membership_id <= 0 || ! function_exists( 'as_schedule_single_action' ) || ! function_exists( 'as_next_scheduled_action' ) ) {
			return;
		}

		$args = array( 'user_membership_id' => $membership_id );
		$next = as_next_scheduled_action( self::WCM_EXPIRY_HOOK, $args, 'woocommerce-memberships' );

		if ( is_int( $next ) && $next > time() ) {
			return;
		}

		as_schedule_single_action( $when, self::WCM_EXPIRY_HOOK, $args, 'woocommerce-memberships' );
	}

	/**
	 * Add a private note to an order. Seam.
	 *
	 * @param object $order The order.
	 * @param string $note  The note.
	 */
	protected function note( object $order, string $note ): void {
		if ( method_exists( $order, 'add_order_note' ) ) {
			$order->add_order_note( $note );
		}
	}

	/**
	 * Answer Payfast 200 and stop, so the gateway does not treat the renewal as the first
	 * order. Seam.
	 */
	protected function acknowledge(): void {
		status_header( 200 );
		exit;
	}
}
