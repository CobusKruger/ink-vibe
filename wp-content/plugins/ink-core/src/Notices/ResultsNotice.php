<?php
/**
 * A results announcement counts as a notice.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Notices;

use Ink\Challenges\ResultsRoute;
use Ink\Content\FieldSets;
use Ink\Content\PostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * Listens for `ink_results_announced` (fired by {@see \Ink\Challenges\WinnersPost::generate()} when a
 * round's results are published) and posts a notice whose destination is the round's results page.
 * Idempotent per round. Nothing to operate by hand: publishing results is the whole action.
 *
 * @package Ink\Core
 */
final class ResultsNotice {

	/**
	 * The hook the results publisher fires: announcement post id, round id, announcement title.
	 *
	 * @var string
	 */
	public const HOOK = 'ink_results_announced';

	/**
	 * Meta on the notice: the round whose results it announces (the idempotency key).
	 *
	 * @var string
	 */
	public const ROUND_META = 'ink_kennisgewing_uitdaging';

	/**
	 * Bind the listener.
	 */
	public function register(): void {
		add_action( self::HOOK, array( $this, 'onAnnounced' ), 10, 3 );
	}

	/**
	 * Create the round's notice unless it has one.
	 *
	 * @param int    $announcement_id The announcement post.
	 * @param int    $uitdaging_id    The round.
	 * @param string $title           The announcement title.
	 * @return int The notice id (0 when none was made).
	 */
	public function onAnnounced( int $announcement_id, int $uitdaging_id, string $title ): int {
		if ( $announcement_id <= 0 || $uitdaging_id <= 0 || '' === trim( $title ) || $this->existingFor( $uitdaging_id ) > 0 ) {
			return 0;
		}

		$id = wp_insert_post(
			array(
				'post_type'   => PostTypes::KENNISGEWING,
				'post_status' => 'publish',
				'post_title'  => $title,
			),
			true
		);

		if ( is_wp_error( $id ) || (int) $id <= 0 ) {
			return 0;
		}

		update_post_meta( (int) $id, FieldSets::KENNISGEWING_SKAKEL, ResultsRoute::urlFor( $uitdaging_id ) );
		update_post_meta( (int) $id, self::ROUND_META, $uitdaging_id );

		return (int) $id;
	}

	/**
	 * The round's existing notice id, or 0.
	 *
	 * @param int $uitdaging_id The round.
	 * @return int
	 */
	private function existingFor( int $uitdaging_id ): int {
		$ids = get_posts(
			array(
				'post_type'        => PostTypes::KENNISGEWING,
				'post_status'      => 'any',
				'numberposts'      => 1,
				'fields'           => 'ids',
				'meta_key'         => self::ROUND_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- low-volume editorial lookup (one notice per round).
				'meta_value'       => (string) $uitdaging_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				'suppress_filters' => false,
			)
		);

		return is_array( $ids ) && isset( $ids[0] ) ? (int) $ids[0] : 0;
	}
}
