<?php
/**
 * Paying for competition entries through Payfast (owner, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Kernel\Sast;

defined( 'ABSPATH' ) || exit;

/**
 * The payment half of the basket (boards Mandjie, "Write and pay"; worklist ruling "the author pays
 * once, through Betaal (Payfast) or Bestelling").
 *
 * It reuses the payment stack the memberships already use, and builds no Payfast client of its
 * own: WooCommerce plus the WooCommerce Payfast gateway own the hand-off, the card capture and the
 * ITN (see `Ink\Entitlement\PurchaseActivation`). This class only
 *
 *  1. turns a writer's unpaid entries into one WooCommerce order (a fee line per entry, at the
 *     edition's fee; the entries listed in {@see ORDER_META}) and hands the writer to that order's
 *     pay page, WooCommerce's "Bestelling betaal", where Payfast is the gateway; and
 *  2. listens for `woocommerce_payment_complete`, which the Payfast gateway fires from its ITN
 *     handler once Payfast confirms the payment, and only then marks the order's entries paid.
 *     An order completed by hand, or by any other gateway, pays for nothing here.
 *
 * Not `final`: the WooCommerce calls are overridable seams, so the logic is unit-testable.
 *
 * @package Ink\Core
 */
class EntryPayment {

	/**
	 * Order meta: the entry ids the order pays for, comma-separated.
	 *
	 * @var string
	 */
	public const ORDER_META = '_ink_kompetisie_inskrywings';

	/**
	 * Order meta: the `kompetisie` post the order is for.
	 *
	 * @var string
	 */
	public const ORDER_EDITION_META = '_ink_kompetisie';

	/**
	 * The WooCommerce Payfast gateway's id; only its ITN pays for an entry.
	 *
	 * @var string
	 */
	public const GATEWAY = 'payfast';

	/**
	 * The order's `created_via`.
	 *
	 * @var string
	 */
	public const CREATED_VIA = 'ink-kompetisie';

	/**
	 * Wire the ITN listener.
	 */
	public function register(): void {
		add_action( 'woocommerce_payment_complete', array( $this, 'onPaymentComplete' ) );
	}

	/**
	 * The entries an order pays for, given how it was paid. Only a Payfast payment counts. Pure.
	 *
	 * @param string $method The order's payment method.
	 * @param string $ids    The {@see ORDER_META} value.
	 * @return list<int>
	 */
	public static function paidEntryIds( string $method, string $ids ): array {
		if ( self::GATEWAY !== $method ) {
			return array();
		}

		return array_values( array_unique( array_filter( array_map( 'intval', explode( ',', $ids ) ), static fn ( int $id ): bool => $id > 0 ) ) );
	}

	/**
	 * What the thank-you page lists for an order of entries (board BestellingKompetisie): the
	 * competition with its closing date, and each entry with its type, category and fee. Null when
	 * the order is not ours or its competition is gone.
	 *
	 * @param string $ids     The order's {@see ORDER_META}.
	 * @param int    $edition The order's {@see ORDER_EDITION_META}.
	 * @return array{competition:string, rows:list<array{name:string, qty:int, total:string, detail:string}>}|null
	 */
	public static function receivedSummary( string $ids, int $edition ): ?array {
		$wanted = self::paidEntryIds( self::GATEWAY, $ids );

		if ( array() === $wanted || $edition <= 0 ) {
			return null;
		}

		$found = null;

		foreach ( Data::editions() as $candidate ) {
			if ( $candidate->postId === $edition ) {
				$found = $candidate;
			}
		}

		$rows = array();

		foreach ( $wanted as $id ) {
			$row = Entries::find( $id );

			if ( null !== $row ) {
				$rows[] = $row;
			}
		}

		return null === $found ? null : self::receivedView( $found, $rows );
	}

	/**
	 * The thank-you list from an edition and its entries. Pure.
	 *
	 * @param Edition                    $edition The competition.
	 * @param list<array<string, mixed>> $rows    Its entries ({@see Entries::find()}).
	 * @return array{competition:string, rows:list<array{name:string, qty:int, total:string, detail:string}>}
	 */
	public static function receivedView( Edition $edition, array $rows ): array {
		$close = $edition->field( 'sluitingsdatum' );
		$words = array(
			'gedig'   => __( 'gedig', 'ink-core' ),
			'storie'  => __( 'storie', 'ink-core' ),
			'artikel' => __( 'artikel', 'ink-core' ),
		);
		$out   = array();

		foreach ( $rows as $row ) {
			$slot     = (int) $row['slot'];
			$category = $slot > 0 ? $edition->category( $slot ) : null;
			$name     = null === $category ? '' : trim( (string) preg_replace( '/^.*:\s*/u', '', (string) $category['naam'] ) );
			$type     = (string) $row['type'];
			$out[]    = array(
				'name'   => (string) $row['title'],
				'qty'    => 1,
				'total'  => Edition::rand( $slot > 0 ? $edition->feeFor( $slot ) : $edition->entryFee() ),
				'detail' => ( $words[ $type ] ?? $type ) . ( '' === $name ? '' : ' · ' . $name ),
			);
		}

		return array(
			/* translators: %s: the closing date. */
			'competition' => $edition->title . ( '' === $close ? '' : ' · ' . sprintf( __( 'sluit %s', 'ink-core' ), Markup::date( $close ) ) ),
			'rows'        => $out,
		);
	}

	/**
	 * The order's fee lines: one per entry, "Titel (Kategorie)" at its fee in rand. Pure.
	 *
	 * @param list<array{heading:string, rows:list<array<string, mixed>>}> $groups {@see Entries::grouped()}.
	 * @return list<array{entry:int, name:string, amount:float}>
	 */
	public static function lines( array $groups ): array {
		$out = array();

		foreach ( $groups as $group ) {
			foreach ( $group['rows'] as $row ) {
				$out[] = array(
					'entry'  => (int) $row['id'],
					'name'   => sprintf( '%1$s (%2$s)', (string) $row['title'], $group['heading'] ),
					'amount' => round( (int) $row['fee'] / 100, 2 ),
				);
			}
		}

		return $out;
	}

	/**
	 * Make the order for a writer's unpaid entries in one open edition and return its pay URL;
	 * null when there is nothing to pay, the edition is not open, or WooCommerce is missing.
	 *
	 * @param int                        $user_id The writer.
	 * @param Edition                    $edition The edition.
	 * @param list<array<string, mixed>> $rows The writer's unpaid entries in it.
	 * @return string|null
	 */
	public function checkout( int $user_id, Edition $edition, array $rows ): ?string {
		$lines = self::lines( Entries::grouped( $edition, $rows ) );

		if ( $user_id <= 0 || array() === $lines || ! $this->wooCommerceAvailable() || ! $this->paymentsOn() ) {
			return null;
		}

		$total = array_sum( array_column( $lines, 'amount' ) );

		if ( $total <= 0 ) {
			return null;
		}

		$order_id = $this->createOrder( $user_id, $edition->postId, $lines );

		if ( $order_id <= 0 ) {
			return null;
		}

		foreach ( $lines as $line ) {
			$this->noteOrder( $line['entry'], $order_id );
		}

		return $this->payUrl( $order_id );
	}

	/**
	 * `woocommerce_payment_complete`: mark the order's entries paid when Payfast paid it.
	 *
	 * @param mixed $order_id The order.
	 */
	public function onPaymentComplete( mixed $order_id ): void {
		$order_id = (int) $order_id;
		$paid     = self::paidEntryIds( $this->orderMethod( $order_id ), $this->orderEntries( $order_id ) );

		foreach ( $paid as $entry_id ) {
			$this->markPaid( $entry_id, $order_id );
		}
	}

	/**
	 * Whether payments are on for this site. Overridable seam.
	 *
	 * @return bool
	 */
	protected function paymentsOn(): bool {
		return ! \Ink\Kernel\PaymentsGate::off();
	}

	/**
	 * Whether WooCommerce is loaded. Overridable seam.
	 */
	protected function wooCommerceAvailable(): bool {
		return function_exists( 'wc_create_order' ) && class_exists( '\WC_Order_Item_Fee' );
	}

	/**
	 * Create the pending order. Overridable seam.
	 *
	 * @param int                                               $user_id    The writer.
	 * @param int                                               $edition_id The `kompetisie` post.
	 * @param list<array{entry:int, name:string, amount:float}> $lines      The fee lines.
	 * @return int The order id, or 0.
	 */
	protected function createOrder( int $user_id, int $edition_id, array $lines ): int {
		$order = wc_create_order(
			array(
				'customer_id' => $user_id,
				'created_via' => self::CREATED_VIA,
			)
		);

		if ( ! is_object( $order ) || is_wp_error( $order ) ) {
			return 0;
		}

		foreach ( $lines as $line ) {
			$item = new \WC_Order_Item_Fee();
			$item->set_name( $line['name'] );
			$item->set_amount( (string) $line['amount'] );
			$item->set_total( (string) $line['amount'] );
			$item->set_tax_status( 'none' );
			$order->add_item( $item );
		}

		$user = get_userdata( $user_id );

		if ( $user instanceof \WP_User ) {
			$order->set_billing_email( (string) $user->user_email );
			$order->set_billing_first_name( (string) $user->first_name );
			$order->set_billing_last_name( (string) $user->last_name );
		}

		$order->update_meta_data( self::ORDER_META, implode( ',', array_column( $lines, 'entry' ) ) );
		$order->update_meta_data( self::ORDER_EDITION_META, $edition_id );
		$order->calculate_totals( false );
		$order->set_status( 'pending' );

		return (int) $order->save();
	}

	/**
	 * The order's pay page ("Bestelling betaal"). Overridable seam.
	 *
	 * @param int $order_id The order.
	 * @return string|null
	 */
	protected function payUrl( int $order_id ): ?string {
		$order = wc_get_order( $order_id );

		return is_object( $order ) && method_exists( $order, 'get_checkout_payment_url' ) ? (string) $order->get_checkout_payment_url() : null;
	}

	/**
	 * Record the order on an entry. Overridable seam.
	 *
	 * @param int $entry_id The entry.
	 * @param int $order_id The order.
	 */
	protected function noteOrder( int $entry_id, int $order_id ): void {
		update_post_meta( $entry_id, Entries::META_BESTELLING, $order_id );
	}

	/**
	 * The order's payment method, '' without one. Overridable seam.
	 *
	 * @param int $order_id The order.
	 * @return string
	 */
	protected function orderMethod( int $order_id ): string {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;

		return is_object( $order ) && method_exists( $order, 'get_payment_method' ) ? (string) $order->get_payment_method() : '';
	}

	/**
	 * The order's {@see ORDER_META}, '' for an order that is not ours. Overridable seam.
	 *
	 * @param int $order_id The order.
	 * @return string
	 */
	protected function orderEntries( int $order_id ): string {
		$order = function_exists( 'wc_get_order' ) ? wc_get_order( $order_id ) : false;

		return is_object( $order ) && method_exists( $order, 'get_meta' ) ? (string) $order->get_meta( self::ORDER_META ) : '';
	}

	/**
	 * Mark one entry paid by an order. Overridable seam.
	 *
	 * @param int $entry_id The entry.
	 * @param int $order_id The order.
	 */
	protected function markPaid( int $entry_id, int $order_id ): void {
		if ( (int) get_post_meta( $entry_id, Entries::META_KOMPETISIE, true ) <= 0 ) {
			return;
		}

		update_post_meta( $entry_id, Entries::META_BETAAL, 'ja' );
		update_post_meta( $entry_id, Entries::META_BESTELLING, $order_id );
		update_post_meta( $entry_id, Entries::META_BETAAL_OP, Sast::now()->format( 'Y-m-d H:i:s' ) );

		// The basket reminders stop once nothing is left to pay (D13).
		do_action( Entries::EVENT_PAID, $entry_id, (int) get_post_meta( $entry_id, Entries::META_KOMPETISIE, true ) ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD-6).
	}
}
