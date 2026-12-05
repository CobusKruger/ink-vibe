<?php
/**
 * A member's automatic-renewal record (Story 4.9, owner ruling 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * One member's Payfast recurring-billing subscription, as INK tracks it. Immutable and pure:
 * every transition returns a new record; {@see RenewalStore} persists it in user meta.
 *
 * Statuses:
 *  - `aktief`       the membership renews automatically at the end of each term;
 *  - `gekanselleer` the member cancelled: access runs to the end of the paid term, renewal is
 *                   paused at Payfast and can be revoked ("Herroep kansellasie") until then;
 *  - `beeindig`     renewal is over (term ran out after a cancellation, Payfast cancelled or
 *                   failed the subscription, or a newer subscription replaced it).
 *
 * `payfastOpen` is true while the subscription still exists at Payfast (not yet cancelled
 * there); the daily sweep in {@see RecurringBilling} keeps retrying the cancel until it is
 * false, so a cancelled member is never charged again.
 *
 * Card data is never held: the token is Payfast's subscription reference, not a card.
 *
 * @package Ink\Core
 */
final class Renewal {

	/** Renews automatically. */
	public const STATUS_ACTIVE = 'aktief';

	/** Cancelled by the member; access to the end of the term; revocable until then. */
	public const STATUS_CANCELLED = 'gekanselleer';

	/** Renewal is over. */
	public const STATUS_ENDED = 'beeindig';

	/** How many processed Payfast payment ids are remembered (idempotency window). */
	private const PAYMENTS_KEPT = 36;

	/**
	 * Describe a record.
	 *
	 * @param string       $status      One of the STATUS_* constants.
	 * @param string       $token       Payfast's subscription token.
	 * @param int          $orderId     The order that started the subscription (its ITNs carry it).
	 * @param int          $months      The term each renewal buys (the last purchased term).
	 * @param int          $amount      The recurring amount in cents.
	 * @param list<string> $payments    Payfast payment ids already processed (newest last).
	 * @param bool         $payfastOpen Whether the subscription still exists at Payfast.
	 * @param bool         $paused      Whether INK paused it at Payfast (on cancel).
	 * @param int          $cancelledAt When the member cancelled (UNIX), 0 when not.
	 * @param list<string> $reasons     The cancel reasons the member ticked.
	 * @param string       $note        The member's own cancel note.
	 * @param int          $failedAt    When the last renewal payment failed (UNIX), 0 when not.
	 * @param int          $next        When Payfast charges next (UNIX), 0 when unknown.
	 */
	public function __construct(
		public readonly string $status,
		public readonly string $token,
		public readonly int $orderId,
		public readonly int $months,
		public readonly int $amount,
		public readonly array $payments = array(),
		public readonly bool $payfastOpen = true,
		public readonly bool $paused = false,
		public readonly int $cancelledAt = 0,
		public readonly array $reasons = array(),
		public readonly string $note = '',
		public readonly int $failedAt = 0,
		public readonly int $next = 0,
	) {}

	/**
	 * A new subscription, from the first (purchase) payment.
	 *
	 * @param string $token     Payfast's subscription token.
	 * @param int    $orderId   The purchase order.
	 * @param int    $months    The purchased term.
	 * @param int    $amount    The recurring amount in cents.
	 * @param string $paymentId The first Payfast payment id.
	 * @param int    $next      When Payfast charges next (UNIX).
	 * @return self
	 */
	public static function start( string $token, int $orderId, int $months, int $amount, string $paymentId, int $next = 0 ): self {
		return new self( self::STATUS_ACTIVE, $token, $orderId, $months, $amount, '' === $paymentId ? array() : array( $paymentId ), next: $next );
	}

	/**
	 * Read a stored record; null for anything that is not one. Pure.
	 *
	 * @param mixed $raw The stored value.
	 * @return self|null
	 */
	public static function fromArray( mixed $raw ): ?self {
		if ( ! is_array( $raw ) ) {
			return null;
		}

		$status = (string) ( $raw['status'] ?? '' );
		$token  = (string) ( $raw['token'] ?? '' );

		if ( '' === $token || ! in_array( $status, array( self::STATUS_ACTIVE, self::STATUS_CANCELLED, self::STATUS_ENDED ), true ) ) {
			return null;
		}

		$list = static fn ( mixed $v ): array => is_array( $v ) ? array_values( array_map( 'strval', array_filter( $v, 'is_scalar' ) ) ) : array();

		return new self(
			$status,
			$token,
			(int) ( $raw['order_id'] ?? 0 ),
			(int) ( $raw['months'] ?? 0 ),
			(int) ( $raw['amount'] ?? 0 ),
			$list( $raw['payments'] ?? array() ),
			(bool) ( $raw['payfast_open'] ?? true ),
			(bool) ( $raw['paused'] ?? false ),
			(int) ( $raw['cancelled_at'] ?? 0 ),
			$list( $raw['reasons'] ?? array() ),
			(string) ( $raw['note'] ?? '' ),
			(int) ( $raw['failed_at'] ?? 0 ),
			(int) ( $raw['next'] ?? 0 ),
		);
	}

	/**
	 * The record as stored. Pure.
	 *
	 * @return array<string, mixed>
	 */
	public function toArray(): array {
		return array(
			'status'       => $this->status,
			'token'        => $this->token,
			'order_id'     => $this->orderId,
			'months'       => $this->months,
			'amount'       => $this->amount,
			'payments'     => $this->payments,
			'payfast_open' => $this->payfastOpen,
			'paused'       => $this->paused,
			'cancelled_at' => $this->cancelledAt,
			'reasons'      => $this->reasons,
			'note'         => $this->note,
			'failed_at'    => $this->failedAt,
			'next'         => $this->next,
		);
	}

	/**
	 * The term each renewal buys, or null when unknown.
	 *
	 * @return LidmaatskapTerm|null
	 */
	public function term(): ?LidmaatskapTerm {
		return LidmaatskapTerm::tryFrom( $this->months );
	}

	/** Whether the membership renews automatically. */
	public function isActive(): bool {
		return self::STATUS_ACTIVE === $this->status;
	}

	/** Whether the member cancelled and may still revoke it. */
	public function isCancelled(): bool {
		return self::STATUS_CANCELLED === $this->status;
	}

	/** Whether renewal is over. */
	public function isEnded(): bool {
		return self::STATUS_ENDED === $this->status;
	}

	/**
	 * Whether a Payfast payment id was already processed.
	 *
	 * @param string $paymentId The Payfast payment id.
	 * @return bool
	 */
	public function hasPayment( string $paymentId ): bool {
		return '' !== $paymentId && in_array( $paymentId, $this->payments, true );
	}

	/**
	 * The member cancelled (Payfast is paused; access runs to the end of the term).
	 *
	 * @param list<string> $reasons The ticked reasons.
	 * @param string       $note    The member's note.
	 * @param int          $now     The current UNIX time.
	 * @return self
	 */
	public function cancel( array $reasons, string $note, int $now ): self {
		return $this->with(
			array(
				'status'       => self::STATUS_CANCELLED,
				'paused'       => true,
				'cancelled_at' => $now,
				'reasons'      => array_values( $reasons ),
				'note'         => $note,
			)
		);
	}

	/**
	 * The member revoked the cancellation ("Herroep kansellasie"): renews again as before.
	 *
	 * @return self
	 */
	public function revoke(): self {
		return $this->with(
			array(
				'status'       => self::STATUS_ACTIVE,
				'paused'       => false,
				'cancelled_at' => 0,
				'reasons'      => array(),
				'note'         => '',
			)
		);
	}

	/**
	 * Renewal is over.
	 *
	 * @return self
	 */
	public function end(): self {
		return $this->with( array( 'status' => self::STATUS_ENDED ) );
	}

	/**
	 * The subscription was cancelled at Payfast.
	 *
	 * @return self
	 */
	public function closedAtPayfast(): self {
		return $this->with( array( 'payfast_open' => false ) );
	}

	/**
	 * Renew with a different term from the next renewal on ("Skakel oor na 1 maand").
	 *
	 * @param int $months The new term.
	 * @param int $amount The new recurring amount in cents.
	 * @return self
	 */
	public function switchTo( int $months, int $amount ): self {
		return $this->with(
			array(
				'months' => $months,
				'amount' => $amount,
			)
		);
	}

	/**
	 * A renewal payment went through.
	 *
	 * @param string   $paymentId The Payfast payment id.
	 * @param int|null $next      When Payfast charges next (UNIX); null keeps the old value.
	 * @return self
	 */
	public function withPayment( string $paymentId, ?int $next = null ): self {
		return $this->with(
			array(
				'payments'  => $this->remember( $paymentId ),
				'failed_at' => 0,
				'next'      => $next ?? $this->next,
			)
		);
	}

	/**
	 * A renewal payment failed.
	 *
	 * @param string $paymentId The Payfast payment id.
	 * @param int    $now       The current UNIX time.
	 * @return self
	 */
	public function withFailure( string $paymentId, int $now ): self {
		return $this->with(
			array(
				'payments'  => $this->remember( $paymentId ),
				'failed_at' => $now,
			)
		);
	}

	/**
	 * The payment list with one more id, capped.
	 *
	 * @param string $paymentId The Payfast payment id.
	 * @return list<string>
	 */
	private function remember( string $paymentId ): array {
		if ( '' === $paymentId || $this->hasPayment( $paymentId ) ) {
			return $this->payments;
		}

		return array_slice( array_merge( $this->payments, array( $paymentId ) ), -self::PAYMENTS_KEPT );
	}

	/**
	 * A copy with some stored fields changed.
	 *
	 * @param array<string, mixed> $changes Stored-shape keys => values.
	 * @return self
	 */
	private function with( array $changes ): self {
		return self::fromArray( array_merge( $this->toArray(), $changes ) ) ?? $this;
	}
}
