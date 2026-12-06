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
 * multi-month term (6 or 12 months) in its last 14 days. The term is the LAST TERM
 * PURCHASED (ruling D9: a renewed 1-month member still gets 7 days; with automatic
 * renewal the renewing term is the last purchased one), not the start-to-end span.
 * The same two day counts drive the expiry reminder e-mails ({@see LifecycleEmails}:
 * 7 days before for every term, 14 days before for the 6- and 12-month terms; ruling
 * D8), so the page window and the e-mails cannot drift.
 *
 * A member whose membership renews automatically (or whose renewal was cancelled and
 * who keeps access until the end) is never "binnekort": there is nothing to renew by
 * hand ({@see state()}'s `$recurring`).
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
	 * @param int|null $months    The last purchased term in months, if known (ruling D9).
	 * @param int      $now       The current UNIX timestamp.
	 * @param bool     $recurring Whether the membership is on (or cancelled out of) automatic renewal.
	 * @param bool     $renewable Whether a lapsed member is still inside the renewal grace ({@see self::renewableAfterLapse()}). After it the member is shown the ordinary offer (`in`), no renewal option (owner ruling D48).
	 * @return string One of the STATE_* constants.
	 */
	public static function state( bool $logged_in, bool $active, bool $lapsed, ?int $end_ts, ?int $months, int $now, bool $recurring = false, bool $renewable = true ): string {
		if ( ! $logged_in ) {
			return self::STATE_UIT;
		}

		if ( $lapsed ) {
			return $renewable ? self::STATE_VERVAL : self::STATE_IN;
		}

		if ( $active ) {
			return ! $recurring && self::isSoon( $end_ts, $months, $now ) ? self::STATE_BINNEKORT : self::STATE_AKTIEF;
		}

		return self::STATE_IN;
	}

	/**
	 * Whether a lapsed member may still be offered a renewal (owner ruling D48, 2026-12-06): only
	 * within the grace after the end date, the same {@see RecurringBilling::GRACE_SECONDS} (3 days)
	 * that keeps an automatically renewing membership alive for Payfast's charge. After it, no
	 * renewal option is shown anywhere: the member sees the ordinary membership offer. Pure.
	 *
	 * @param int|null $ended_ts When the membership ended (UNIX); null when unknown.
	 * @param int      $now      The current UNIX time.
	 * @return bool
	 */
	public static function renewableAfterLapse( ?int $ended_ts, int $now ): bool {
		return null !== $ended_ts && RecurringBilling::defersExpiry( $ended_ts, $now );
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
	 * The expiry-reminder lead for a term as a `DateTimeImmutable::modify()` string
	 * (`-7 days` / `-14 days`): the binnekort window, so e-mail and page share one source.
	 *
	 * @param int $days A window in days ({@see SOON_DAYS_SHORT} / {@see SOON_DAYS_LONG}).
	 * @return string
	 */
	public static function leadModifier( int $days ): string {
		return '-' . $days . ' days';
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
