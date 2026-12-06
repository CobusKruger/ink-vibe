<?php
/**
 * The member's renewal actions: cancel, revoke the cancellation, switch term (boards
 * ProfielLidmaatskapKanselleer / KanselleerBevestig / Gekanselleer).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * Three `admin-post` actions for a logged-in member with automatic renewal, each nonce-checked
 * and acting only on the member's own record:
 *
 *  - {@see ACTION_CANCEL} "Kanselleer lidmaatskap": pauses the Payfast subscription (the
 *    charge at the end of the term is skipped) and marks the record cancelled with the
 *    optional reasons. Access runs to the end of the paid term; at the end the subscription
 *    is cancelled at Payfast for good ({@see RecurringBilling::closeIfOver()}).
 *    Pause-then-cancel, rather than cancelling at once, is what lets the member take it back:
 *    Payfast cannot revive a cancelled subscription. (Confirmed by the owner, ruling D29,
 *    2026-12-05: Kanselleer pauses; the real cancel happens at term end.)
 *  - {@see ACTION_REVOKE} "Herroep kansellasie": unpauses it; renews again as before. Only
 *    while the membership is still active.
 *  - {@see ACTION_SWITCH} "Skakel oor na …": changes the amount and frequency of later
 *    charges at Payfast; the next renewal buys the new term. A member holds ONE membership
 *    at a time (ruling D34): the switch takes effect only at the end of the current term,
 *    when {@see RecurringBilling} moves that same membership onto the new term's plan and
 *    sends the single "Jou lidmaatskap het verander" letter ({@see RenewalEmails::CHANGED_KEY}).
 *
 * Each sends the member back to My profiel's Lidmaatskap tab. If Payfast refuses a call,
 * nothing changes on INK's side and the member sees an error notice.
 *
 * @package Ink\Core
 */
class RenewalActions {

	/** Cancel. */
	public const ACTION_CANCEL = 'ink_lid_kanselleer';

	/** Revoke the cancellation. */
	public const ACTION_REVOKE = 'ink_lid_herroep';

	/** Switch term. */
	public const ACTION_SWITCH = 'ink_lid_skakel';

	/** The nonce action. */
	public const NONCE = 'ink_lid_hernuwing';

	/** Query arg: the cancel step shown in the Lidmaatskap tab (`kanselleer` / `bevestig`). */
	public const STEP_ARG = 'ink-lid';

	/** Query arg: the notice after an action. */
	public const NOTICE_ARG = 'ink-lid-kennis';

	/** The cancel reasons (board ProfielLidmaatskapKanselleerBevestig), key => label. */
	public const REASONS = array( 'te-duur', 'skryf-min', 'voordele', 'ander' );

	/** The longest cancel note kept. */
	private const NOTE_MAX = 1000;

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
	 * Build with its collaborators.
	 *
	 * @param RenewalStore|null         $store   The renewal records.
	 * @param PayfastSubscriptions|null $payfast The Payfast API.
	 */
	public function __construct( ?RenewalStore $store = null, ?PayfastSubscriptions $payfast = null ) {
		$this->store   = $store ?? new RenewalStore();
		$this->payfast = $payfast ?? new PayfastSubscriptions();
	}

	/**
	 * Wire the three actions (logged-in only).
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::ACTION_CANCEL, array( $this, 'handleCancel' ) );
		add_action( 'admin_post_' . self::ACTION_REVOKE, array( $this, 'handleRevoke' ) );
		add_action( 'admin_post_' . self::ACTION_SWITCH, array( $this, 'handleSwitch' ) );
	}

	/**
	 * The reason labels, in board order. Board copy.
	 *
	 * @return array<string, string>
	 */
	public static function reasonLabels(): array {
		return array(
			'te-duur'   => __( 'Dit is te duur', 'ink-core' ),
			'skryf-min' => __( 'Ek skryf nie genoeg om dit te regverdig nie', 'ink-core' ),
			'voordele'  => __( 'Ek het nie die voordele gebruik nie', 'ink-core' ),
			'ander'     => __( 'Iets anders', 'ink-core' ),
		);
	}

	/**
	 * Keep only known reasons. Pure.
	 *
	 * @param mixed $raw The posted reasons.
	 * @return list<string>
	 */
	public static function cleanReasons( mixed $raw ): array {
		if ( ! is_array( $raw ) ) {
			return array();
		}

		return array_values( array_intersect( self::REASONS, array_map( static fn ( $v ): string => is_scalar( $v ) ? (string) $v : '', $raw ) ) );
	}

	/**
	 * Cancel: pause at Payfast, then mark cancelled.
	 */
	public function handleCancel(): void {
		$user_id = $this->verify();
		$record  = $this->store->get( $user_id );

		if ( null === $record || ! $record->isActive() ) {
			$this->back( 'fout' );
		}

		if ( ! $this->payfast->pause( $record->token ) ) {
			$this->back( 'fout' );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in verify().
		$reasons = self::cleanReasons( isset( $_POST['rede'] ) ? wp_unslash( $_POST['rede'] ) : array() ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned to the closed set by cleanReasons().
		$note    = isset( $_POST['nota'] ) && is_scalar( $_POST['nota'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( (string) $_POST['nota'] ) ), 0, self::NOTE_MAX ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		$this->store->save( $user_id, $record->cancel( $reasons, $note, time() ) );
		$this->back( 'gekanselleer' );
	}

	/**
	 * Revoke the cancellation: unpause at Payfast while the membership is still active.
	 */
	public function handleRevoke(): void {
		$user_id = $this->verify();
		$record  = $this->store->get( $user_id );

		if ( null === $record || ! $record->isCancelled() || ! $record->payfastOpen || ! $this->hasActiveMembership( $user_id ) ) {
			$this->back( 'fout' );
		}

		if ( ! $this->payfast->unpause( $record->token ) ) {
			$this->back( 'fout' );
		}

		$this->store->save( $user_id, $record->revoke() );
		$this->back( 'herroep' );
	}

	/**
	 * Switch term from the next renewal on.
	 */
	public function handleSwitch(): void {
		$user_id = $this->verify();
		$record  = $this->store->get( $user_id );

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in verify().
		$term  = LidmaatskapTerm::tryFrom( isset( $_POST['duur'] ) && is_scalar( $_POST['duur'] ) ? absint( wp_unslash( $_POST['duur'] ) ) : 0 );
		$price = null !== $term ? Api::priceFor( $term ) : null;

		if ( null === $record || ! $record->isActive() || null === $term || null === $price || $term->months() === $record->months ) {
			$this->back( 'fout' );
		}

		$amount = (int) round( (float) $price * 100 );

		if ( ! $this->payfast->update( $record->token, $amount, $term ) ) {
			$this->back( 'fout' );
		}

		$this->store->save( $user_id, $record->switchTo( $term->months(), $amount ) );
		$this->back( 'geskakel' );
	}

	/**
	 * The hidden fields every renewal form posts. Pure-ish (nonce).
	 *
	 * @param string $action One of the ACTION_* constants.
	 * @return string
	 */
	public static function hiddenFields( string $action ): string {
		return '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">'
			. '<input type="hidden" name="_wpnonce" value="' . esc_attr( wp_create_nonce( self::NONCE ) ) . '">';
	}

	/**
	 * My profiel's Lidmaatskap tab, optionally with a step or notice arg.
	 *
	 * @param array<string, string> $args Query args.
	 * @return string
	 */
	public static function profileUrl( array $args = array() ): string {
		return add_query_arg( $args, home_url( '/my-profiel/' ) ) . '#lidmaatskap';
	}

	/**
	 * The logged-in member, after the nonce check (dies otherwise). Seam.
	 *
	 * @return int
	 */
	protected function verify(): int {
		$user_id = get_current_user_id();

		if ( $user_id <= 0 || ! check_admin_referer( self::NONCE ) ) {
			wp_die( '', '', array( 'response' => 403 ) );
		}

		return $user_id;
	}

	/**
	 * Whether the member still holds an active INK membership. Seam.
	 *
	 * @param int $user_id The member.
	 * @return bool
	 */
	protected function hasActiveMembership( int $user_id ): bool {
		return null !== ( new MembershipDates() )->activeTimestampsFor( $user_id );
	}

	/**
	 * Back to the Lidmaatskap tab with a notice, and stop. Seam.
	 *
	 * @param string $notice The notice key.
	 * @return never
	 */
	protected function back( string $notice ): never {
		wp_safe_redirect( self::profileUrl( array( self::NOTICE_ARG => $notice ) ) );
		exit;
	}
}
