<?php
/**
 * Lidmaatskap view-state selection — which Lidmaatskap page / My profiel tab state to show.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * Pure state selection behind the standalone /lidmaatskap/ page (LidmaatskapUit /
 * In / Aktief / Verval) and the My profiel Lidmaatskap tab (Geen / Aktief /
 * Binnekort / Verval). No WordPress, WooCommerce or clock access: every input is
 * handed in, so the rules are unit-testable ({@see Api::membershipSummary()} does
 * the reading and hands the facts here).
 *
 * "Binnekort" (expiring soon) is derived from the membership END DATE (owner
 * ruling 2026-12-05): a 1-month membership is "soon" in its last 7 days, any
 * multi-month term (6 or 12 months) in its last 14 days. This window is the page
 * state only; the expiry reminder e-mails ({@see LifecycleEmails}) keep their own
 * schedule (1 week for every term, plus 1 month for the 6- and 12-month terms).
 * The memberships are fixed-term and renewed by hand, so this is only a nudge to
 * renew; nothing renews by itself.
 *
 * @package Ink\Core
 */
final class MembershipView {

	/** Logged out (or no identity): the register / login call to action. */
	public const STATE_UIT = 'uit';

	/** Logged in, never a member (or only revoked): free profile + join. */
	public const STATE_IN = 'in';

	/** Active membership, not yet near its end. */
	public const STATE_AKTIEF = 'aktief';

	/** Active membership inside the expiring-soon window. */
	public const STATE_BINNEKORT = 'binnekort';

	/** Had an INK membership that has run out. */
	public const STATE_VERVAL = 'verval';

	/** Expiring-soon window, in days, for a 1-month term (owner, 2026-12-05). */
	public const SOON_DAYS_SHORT = 7;

	/** Expiring-soon window, in days, for any multi-month term: 6 or 12 months (owner, 2026-12-05). */
	public const SOON_DAYS_LONG = 14;

	/**
	 * Select the view state.
	 *
	 * Lapsed wins over active: the gate's end-date authority can already call a
	 * membership lapsed while WooCommerce still carries the `active` status flag
	 * (cron lag).
	 *
	 * @param bool     $logged_in Whether a user is logged in.
	 * @param bool     $active    Whether the user has an active INK membership.
	 * @param bool     $lapsed    Whether the user is a lapsed member ({@see SubmissionGate::isLapsed()}).
	 * @param int|null $end_ts    The active membership's end (UNIX timestamp), if known.
	 * @param int|null $months    The active membership's term length in months, if known.
	 * @param int      $now       The current UNIX timestamp.
	 * @return string One of the STATE_* constants.
	 */
	public static function state( bool $logged_in, bool $active, bool $lapsed, ?int $end_ts, ?int $months, int $now ): string {
		if ( ! $logged_in ) {
			return self::STATE_UIT;
		}

		if ( $lapsed ) {
			return self::STATE_VERVAL;
		}

		if ( $active ) {
			return self::isSoon( $end_ts, $months, $now ) ? self::STATE_BINNEKORT : self::STATE_AKTIEF;
		}

		return self::STATE_IN;
	}

	/**
	 * Whether a membership ending at `$end_ts` is inside the expiring-soon window.
	 *
	 * A missing end date is never "soon" (never invent an expiry).
	 *
	 * @param int|null $end_ts The end timestamp, if known.
	 * @param int|null $months The term length in months, if known (unknown counts as a longer term).
	 * @param int      $now    The current UNIX timestamp.
	 * @return bool True when the end is at most the window away (an end already past counts too).
	 */
	public static function isSoon( ?int $end_ts, ?int $months, int $now ): bool {
		if ( null === $end_ts || $end_ts <= 0 ) {
			return false;
		}

		$remaining = $end_ts - $now;

		return $remaining <= self::soonDays( $months ) * 86400;
	}

	/**
	 * The expiring-soon window in days for a term length.
	 *
	 * @param int|null $months The term length in months, if known.
	 * @return int Days before the end date that count as "soon".
	 */
	public static function soonDays( ?int $months ): int {
		return ( null !== $months && $months <= 1 ) ? self::SOON_DAYS_SHORT : self::SOON_DAYS_LONG;
	}

	/**
	 * The whole-month span between a membership's start and end.
	 *
	 * A renewal extends the end date of the same membership, so this is the span
	 * the member now holds, not only the last term bought. Null when either date is
	 * missing or the span is not positive.
	 *
	 * @param int|null $start_ts The start timestamp.
	 * @param int|null $end_ts   The end timestamp.
	 * @return int|null Months (at least 1), or null.
	 */
	public static function monthsBetween( ?int $start_ts, ?int $end_ts ): ?int {
		if ( null === $start_ts || null === $end_ts || $start_ts <= 0 || $end_ts <= $start_ts ) {
			return null;
		}

		return max( 1, (int) round( ( $end_ts - $start_ts ) / ( 30.4375 * 86400 ) ) );
	}
}
