<?php
/**
 * What happens to unpaid entries when a competition closes (owner ruling D17, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Kernel\Sast;

defined( 'ABSPATH' ) || exit;

/**
 * When a competition closes, the entries still unpaid in its mandjies become konsep (drafts) instead
 * of staying as unpublished pending posts. The writer's work is untouched: same post, title, body
 * and author, the competition link is cleared ({@see Entries::releaseToDraft()}), and it shows among the writer's konsepte, editable like any other. It
 * leaves the mandjie because the mandjie reads pending entries ({@see Entries::unpaidFor()}); and it
 * never counts for the competition, because an entry counts only once paid.
 *
 * A closing date is a derived state, never an event ({@see Edition::state()}), so an hourly WP-Cron
 * sweep, the pattern of {@see \Ink\Entitlement\RecurringBilling}, finds the editions that are no
 * longer open and converts whatever unpaid entries remain. Idempotent: a converted entry is no
 * longer pending, so the next sweep skips it. Paid entries are never touched.
 *
 * @package Ink\Core
 */
final class EntryClosing {

	/**
	 * The WP-Cron hook.
	 *
	 * @var string
	 */
	public const SWEEP_HOOK = 'ink_kompetisie_sluit_inskrywings';

	/**
	 * Action: an unpaid entry became a konsep at closing. `( int $post_id, int $kompetisie_id )`.
	 *
	 * @var string
	 */
	public const EVENT_CLOSED = 'ink/competitions/entry_closed';

	/**
	 * Wire the sweep and schedule it. Runs on `init`.
	 */
	public function register(): void {
		add_action( self::SWEEP_HOOK, array( self::class, 'sweep' ) );

		if ( function_exists( 'wp_next_scheduled' ) && ! wp_next_scheduled( self::SWEEP_HOOK ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::SWEEP_HOOK );
		}
	}

	/**
	 * The editions whose entries can no longer be paid: real editions that are neither announced nor
	 * open. The default announcement is no competition. Pure.
	 *
	 * @param list<Edition>      $editions The editions.
	 * @param \DateTimeImmutable $now      Now, site-local.
	 * @return list<int> The `kompetisie` post ids.
	 */
	public static function closedIds( array $editions, \DateTimeImmutable $now ): array {
		$ids = array();

		foreach ( $editions as $edition ) {
			if ( $edition->postId <= 0 || $edition->isDefault() || Data::stateOf( $edition, $editions, $now )->isAnnouncement() ) {
				continue;
			}

			$ids[] = $edition->postId;
		}

		return $ids;
	}

	/**
	 * Turn every unpaid entry of every closed edition into a konsep.
	 */
	public static function sweep(): void {
		$now = Sast::now();

		foreach ( self::closedIds( Data::editions(), $now ) as $kompetisie ) {
			foreach ( Entries::waitingOfEdition( $kompetisie ) as $row ) {
				if ( self::convert( (int) $row['id'], $now ) ) {
					do_action( self::EVENT_CLOSED, (int) $row['id'], $kompetisie ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD-6).
				}
			}
		}
	}

	/**
	 * One entry to a konsep through {@see Entries::releaseToDraft()} (D64); the closing is noted
	 * afterwards (the note is cleared again if the work is entered elsewhere).
	 *
	 * @param int                $post_id The entry.
	 * @param \DateTimeImmutable $now     Now.
	 * @return bool
	 */
	private static function convert( int $post_id, \DateTimeImmutable $now ): bool {
		if ( ! Entries::releaseToDraft( $post_id ) ) {
			return false;
		}

		update_post_meta( $post_id, Entries::META_GESLUIT_OP, $now->format( 'Y-m-d H:i:s' ) );

		return true;
	}
}
