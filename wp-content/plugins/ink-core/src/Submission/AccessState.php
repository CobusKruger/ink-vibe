<?php
/**
 * Which Skryf gating state a viewer sees (boards SkryfUit, SkryfIn, SkryfVerval, SkryfAktief).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Submission;

defined( 'ABSPATH' ) || exit;

/**
 * The Skryf page's display state, decided from three facts. Pure.
 *
 * This only chooses what the page SHOWS. The publish-time membership check in the
 * submission handler (Story 6.8) stays the gate that decides whether a plaas succeeds.
 */
final class AccessState {

	/** Logged out: the "Meld aan om te skryf" card and the two benefit cards (SkryfUit). */
	public const UIT = 'uit';

	/** Signed in with no membership: draft only, challenges disabled (SkryfIn). */
	public const GEEN = 'geen';

	/** Signed in, membership lapsed: draft only, renew note (SkryfVerval). */
	public const VERVAL = 'verval';

	/** Active member: the full form (SkryfAktief). */
	public const AKTIEF = 'aktief';

	/**
	 * The state for a viewer.
	 *
	 * @param bool $logged_in  Whether the viewer is signed in.
	 * @param bool $can_submit Whether the viewer may publish (active membership).
	 * @param bool $lapsed     Whether the viewer had a membership that has expired.
	 * @return string One of the class constants.
	 */
	public static function resolve( bool $logged_in, bool $can_submit, bool $lapsed ): string {
		if ( ! $logged_in ) {
			return self::UIT;
		}

		if ( $can_submit ) {
			return self::AKTIEF;
		}

		return $lapsed ? self::VERVAL : self::GEEN;
	}
}
