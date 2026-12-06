<?php
/**
 * The daily publishing limit: a member publishes at most three works a day.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Submission;

use Ink\Content\PostTypes;
use Ink\Kernel\Sast;

defined( 'ABSPATH' ) || exit;

/**
 * The site's general INK rule (`docs/site-structure-audit.md`): a paid member publishes at most
 * {@see self::MAX_PER_DAY} works per day. Owner ruling 2026-12-06: only NON-competition works count.
 * A competition entry (a work placed in the basket / linked to a competition) never counts and is
 * never blocked, and neither is editing a work or saving a konsep. A konsep counts only once it is
 * published. A moderator (`edit_others_posts`) is exempt.
 *
 * The day is the SAST calendar day ({@see Sast}), read from the post's publish date. Challenge
 * entries are ordinary works here: the challenge cap ({@see ChallengeLinking}) is a different rule.
 *
 * @package Ink\Core
 */
final class DailyLimit {

	/**
	 * The most non-competition works one member may publish per SAST day.
	 *
	 * @var int
	 */
	public const MAX_PER_DAY = 3;

	/**
	 * The taxonomy `Ink\Competitions\EntryLinking::TAXONOMY` files an entry under. Submission may not
	 * depend on Competitions, so the literal is repeated here; a test pins that the two match.
	 *
	 * @var string
	 */
	public const COMPETITION_TAXONOMY = 'kompetisie_inskrywing';

	/**
	 * The `ink_skryf` notice shown above the form when the limit blocked a publish.
	 *
	 * @var string
	 */
	public const NOTICE = 'daglimiet';

	/**
	 * Whether another work may be published, given how many were published today. Pure.
	 *
	 * @param int $published_today Non-competition works the member published today.
	 * @return bool
	 */
	public static function allows( int $published_today ): bool {
		return $published_today < self::MAX_PER_DAY;
	}

	/**
	 * The UTC bounds (`Y-m-d H:i:s`, inclusive) of the SAST calendar day containing `$now`, for a
	 * query on `post_date_gmt`. Pure.
	 *
	 * @param \DateTimeInterface $now Any instant; only its SAST day matters.
	 * @return array{start:string, end:string}
	 */
	public static function dayWindowGmt( \DateTimeInterface $now ): array {
		$utc = new \DateTimeZone( 'UTC' );

		return array(
			'start' => Sast::startOfDay( $now )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
			'end'   => Sast::endOfDay( $now )->setTimezone( $utc )->format( 'Y-m-d H:i:s' ),
		);
	}

	/**
	 * Whether a publish date (GMT, `Y-m-d H:i:s`) falls on the SAST day of `$now`. Pure.
	 *
	 * @param string             $post_date_gmt The post's `post_date_gmt`.
	 * @param \DateTimeInterface $now           The reference instant.
	 * @return bool
	 */
	public static function isOnSastDay( string $post_date_gmt, \DateTimeInterface $now ): bool {
		$window = self::dayWindowGmt( $now );

		return $post_date_gmt >= $window['start'] && $post_date_gmt <= $window['end'];
	}

	/**
	 * Whether the member is at the limit right now: they already published {@see self::MAX_PER_DAY}
	 * non-competition works on today's SAST day. A moderator is never at it.
	 *
	 * @param int                     $user_id The member.
	 * @param \DateTimeInterface|null $now     Pinned "now" (tests).
	 * @return bool
	 */
	public static function reached( int $user_id, ?\DateTimeInterface $now = null ): bool {
		if ( $user_id <= 0 || user_can( $user_id, 'edit_others_posts' ) ) {
			return false;
		}

		return ! self::allows( self::publishedToday( $user_id, $now ?? Sast::now() ) );
	}

	/**
	 * The member's published non-competition works dated today (SAST). One bounded query: it never
	 * needs more than the limit to know the answer.
	 *
	 * @param int                $user_id The member.
	 * @param \DateTimeInterface $now     The reference instant.
	 * @return int
	 */
	public static function publishedToday( int $user_id, \DateTimeInterface $now ): int {
		$window = self::dayWindowGmt( $now );
		$ids    = get_posts(
			array(
				'post_type'        => PostTypes::bydraeTypes(),
				'author'           => $user_id,
				'post_status'      => 'publish',
				'fields'           => 'ids',
				'numberposts'      => self::MAX_PER_DAY,
				'suppress_filters' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- a single bounded "not in any competition" facet for the daily limit; not a listing query.
				'tax_query'        => array(
					array(
						'taxonomy' => self::COMPETITION_TAXONOMY,
						'operator' => 'NOT EXISTS',
					),
				),
				'date_query'       => array(
					array(
						'column'    => 'post_date_gmt',
						'after'     => $window['start'],
						'before'    => $window['end'],
						'inclusive' => true,
					),
				),
			)
		);

		return is_array( $ids ) ? count( $ids ) : 0;
	}
}
