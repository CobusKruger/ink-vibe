<?php
/**
 * Where a member's automatic-renewal record lives (user meta).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * Persists {@see Renewal} records, one per member, in user meta. A member holds at most one
 * INK lidmaatskap, so one record each; a new subscription replaces the old record (after the
 * old Payfast subscription is cancelled, see {@see RecurringBilling::onFirstPayment()}).
 *
 * @package Ink\Core
 */
class RenewalStore {

	/** The user meta key. */
	public const META = 'ink_lidmaatskap_hernuwing';

	/**
	 * The member's record, or null.
	 *
	 * @param int $user_id The member.
	 * @return Renewal|null
	 */
	public function get( int $user_id ): ?Renewal {
		return $user_id > 0 ? Renewal::fromArray( get_user_meta( $user_id, self::META, true ) ) : null;
	}

	/**
	 * Save the member's record.
	 *
	 * @param int     $user_id The member.
	 * @param Renewal $renewal The record.
	 */
	public function save( int $user_id, Renewal $renewal ): void {
		if ( $user_id > 0 ) {
			update_user_meta( $user_id, self::META, $renewal->toArray() );
		}
	}

	/**
	 * Every member with a record (for the daily sweep and the admin list).
	 *
	 * @return list<int>
	 */
	public function userIds(): array {
		$ids = get_users(
			array(
				'meta_key' => self::META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a handful of members, daily cron.
				'fields'   => 'ID',
				'number'   => -1,
			)
		);

		return array_values( array_map( 'intval', (array) $ids ) );
	}
}
