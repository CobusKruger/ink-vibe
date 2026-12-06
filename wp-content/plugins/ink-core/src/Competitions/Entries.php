<?php
/**
 * Competition entries and whether they are paid (owner, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Content\PostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * An entry is a bydrae a writer placed in a competition on Skryf ({@see EntryLinking::enter()}).
 * Board SkryfInKompetisie: it goes in the writer's basket, "nog nie ingedien nie", and counts only
 * once paid. So an entry is never published on the site (the rules ask for unpublished work and
 * anonymous judging): it is a `pending` bydrae with the meta below, and it is paid only when
 * Payfast's ITN confirms the order that carries it ({@see EntryPayment}).
 *
 * The read side is here: the meta keys, a writer's basket, an edition's entries for the admin
 * screen, and the pure shaping of rows. The one write is {@see self::releaseToDraft()}: how an unpaid
 * entry stops being an entry (owner, D64).
 *
 * @phpstan-type EntryRow array{id:int, title:string, type:string, kompetisie:int, slot:int, paid:bool, order:int, author:int, date:string, facts:string}
 *
 * @package Ink\Core
 */
final class Entries {

	/**
	 * Post meta: the `kompetisie` post the entry is in.
	 *
	 * @var string
	 */
	public const META_KOMPETISIE = 'ink_inskrywing_kompetisie';

	/**
	 * Post meta: the category slot (0 = the edition has no categories).
	 *
	 * @var string
	 */
	public const META_KATEGORIE = 'ink_inskrywing_kategorie';

	/**
	 * Post meta: `ja` once Payfast confirmed the payment.
	 *
	 * @var string
	 */
	public const META_BETAAL = 'ink_inskrywing_betaal';

	/**
	 * Post meta: the WooCommerce order that paid (or last tried to pay) for the entry.
	 *
	 * @var string
	 */
	public const META_BESTELLING = 'ink_inskrywing_bestelling';

	/**
	 * Post meta: when the payment was confirmed, site-local `Y-m-d H:i:s`.
	 *
	 * @var string
	 */
	public const META_BETAAL_OP = 'ink_inskrywing_betaal_op';

	/**
	 * Post meta: when the competition closed on an entry that was never paid and it became a
	 * konsep (D17), site-local `Y-m-d H:i:s`.
	 *
	 * @var string
	 */
	public const META_GESLUIT_OP = 'ink_inskrywing_gesluit_op';

	/**
	 * The status an entry is saved in: not public, not a draft.
	 *
	 * @var string
	 */
	public const STATUS = 'pending';

	/**
	 * The status an unpaid entry takes when its competition closes (D17): the writer's own konsep.
	 *
	 * @var string
	 */
	public const CLOSED_STATUS = 'draft';

	/**
	 * Action: a work became an entry. `( int $post_id, int $kompetisie_id )`.
	 *
	 * @var string
	 */
	public const EVENT_RECORDED = 'ink/competitions/entry_recorded';

	/**
	 * Action: an entry was marked paid. `( int $post_id, int $kompetisie_id )`.
	 *
	 * @var string
	 */
	public const EVENT_PAID = 'ink/competitions/entry_paid';

	/**
	 * Action: a writer removed an unpaid entry from the mandjie. `( int $post_id, int $kompetisie_id, int $user_id )`.
	 *
	 * @var string
	 */
	public const EVENT_REMOVED = 'ink/competitions/entry_removed';

	/**
	 * The most entries one listing reads.
	 *
	 * @var int
	 */
	public const MAX = 2000;

	/**
	 * A writer's unpaid entries, newest first.
	 *
	 * @param int $user_id The writer.
	 * @return list<EntryRow>
	 */
	public static function unpaidFor( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return array();
		}

		return array_values(
			array_filter(
				self::query(
					array(
						'author'     => $user_id,
						'meta_query' => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one writer's few entries.
							array(
								'key'     => self::META_KOMPETISIE,
								'compare' => 'EXISTS',
							),
						),
					)
				),
				static fn ( array $row ): bool => ! $row['paid']
			)
		);
	}

	/**
	 * Every entry of an edition, newest first (the admin screen).
	 *
	 * @param int $kompetisie_id The `kompetisie` post.
	 * @return list<EntryRow>
	 */
	public static function ofEdition( int $kompetisie_id ): array {
		if ( $kompetisie_id <= 0 ) {
			return array();
		}

		return self::query(
			array(
				'meta_key'   => self::META_KOMPETISIE, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin listing of one edition.
				'meta_value' => $kompetisie_id, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- admin listing of one edition.
			)
		);
	}

	/**
	 * An edition's entries still waiting for payment (the pending, unpaid ones): what becomes
	 * konsep when the competition closes (D17).
	 *
	 * @param int $kompetisie_id The `kompetisie` post.
	 * @return list<EntryRow>
	 */
	public static function waitingOfEdition( int $kompetisie_id ): array {
		return array_values( array_filter( self::ofEdition( $kompetisie_id ), static fn ( array $row ): bool => ! $row['paid'] ) );
	}

	/**
	 * One entry's row, or null when the post is not an entry.
	 *
	 * @param int $post_id The bydrae.
	 * @return EntryRow|null
	 */
	public static function find( int $post_id ): ?array {
		$post = $post_id > 0 ? get_post( $post_id ) : null;

		return $post instanceof \WP_Post && (int) get_post_meta( $post_id, self::META_KOMPETISIE, true ) > 0 ? self::rowOf( $post ) : null;
	}

	/**
	 * Entries by a query.
	 *
	 * @param array<string, mixed> $args Extra `WP_Query` args.
	 * @return list<EntryRow>
	 */
	private static function query( array $args ): array {
		$posts = get_posts(
			$args + array(
				'post_type'        => PostTypes::bydraeTypes(),
				'post_status'      => self::STATUS,
				'posts_per_page'   => self::MAX,
				'orderby'          => 'date',
				'order'            => 'DESC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);
		$out   = array();

		foreach ( is_array( $posts ) ? $posts : array() as $post ) {
			if ( $post instanceof \WP_Post ) {
				$out[] = self::rowOf( $post );
			}
		}

		return $out;
	}

	/**
	 * A post as an entry row.
	 *
	 * @param \WP_Post $post The bydrae.
	 * @return EntryRow
	 */
	private static function rowOf( \WP_Post $post ): array {
		$id = (int) $post->ID;

		return array(
			'id'         => $id,
			'title'      => (string) get_the_title( $post ),
			'type'       => (string) $post->post_type,
			'kompetisie' => (int) get_post_meta( $id, self::META_KOMPETISIE, true ),
			'slot'       => (int) get_post_meta( $id, self::META_KATEGORIE, true ),
			'paid'       => 'ja' === get_post_meta( $id, self::META_BETAAL, true ),
			'order'      => (int) get_post_meta( $id, self::META_BESTELLING, true ),
			'author'     => (int) $post->post_author,
			'date'       => (string) $post->post_date,
			'facts'      => self::facts( (string) $post->post_type, (string) $post->post_content ),
		);
	}

	/**
	 * The size line under an entry (board Mandjie): "6 reëls · 31 woorde" for a gedig, "1 842
	 * woorde" for the rest. Pure.
	 *
	 * @param string $type    The bydrae type.
	 * @param string $content The stored body.
	 * @return string
	 */
	public static function facts( string $type, string $content ): string {
		$text  = (string) preg_replace( '#<br\s*/?>|</p>|</div>|</li>#i', "\n", $content );
		$text  = html_entity_decode( (string) preg_replace( '/<[^>]+>/', '', $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		$words = preg_split( '/\s+/u', trim( $text ), -1, PREG_SPLIT_NO_EMPTY );
		$count = is_array( $words ) ? count( $words ) : 0;

		/* translators: %s: a word count. */
		$woorde = sprintf( _n( '%s woord', '%s woorde', $count, 'ink-core' ), number_format( $count, 0, '', ' ' ) );

		if ( PostTypes::GEDIG !== $type ) {
			return $woorde;
		}

		$lines = preg_split( '/\R/u', $text );
		$lines = is_array( $lines ) ? count( array_filter( array_map( 'trim', $lines ), static fn ( string $l ): bool => '' !== $l ) ) : 0;

		/* translators: %d: a line count. */
		return sprintf( _n( '%d reël', '%d reëls', $lines, 'ink-core' ), $lines ) . ' · ' . $woorde;
	}

	/**
	 * Entries of one edition grouped under its categories, in slot order (board Mandjie: "Gedigte:
	 * Volwassenes", "Kortverhale"). An entry whose category is gone sits under the edition's name.
	 * Each row gets its fee. Pure.
	 *
	 * @param Edition        $edition The edition.
	 * @param list<EntryRow> $rows    Its entries.
	 * @return list<array{heading:string, rows:list<array<string, mixed>>}>
	 */
	public static function grouped( Edition $edition, array $rows ): array {
		$groups = array();

		foreach ( $rows as $row ) {
			$category = $row['slot'] > 0 ? $edition->category( $row['slot'] ) : null;
			$key      = null === $category ? 0 : $category['slot'];

			$groups[ $key ]['heading'] = null === $category ? $edition->title : $category['naam'];
			$groups[ $key ]['rows'][]  = $row + array( 'fee' => null === $category ? $edition->entryFee() : $category['fooi'] );
		}

		ksort( $groups );

		return array_values( $groups );
	}

	/**
	 * Release an unpaid entry back to the writer's own draft (owner, D64, 2026-12-06): the one path
	 * for "Verwyder" in the mandjie and for the closing sweep ({@see EntryClosing}). The work stays:
	 * same post, title, body and author, now a konsep. It stops being an entry: the competition term
	 * and the entry meta are cleared, so it is not in the mandjie, never counts, and can be put in a
	 * competition again from Skryf. A paid entry is never released.
	 *
	 * @param int $post_id The entry.
	 * @return bool Whether the work is now a draft with no competition link.
	 */
	public static function releaseToDraft( int $post_id ): bool {
		$row = self::find( $post_id );

		if ( null === $row || $row['paid'] ) {
			return false;
		}

		$result = wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => self::CLOSED_STATUS,
			),
			true
		);

		if ( is_wp_error( $result ) || (int) $result <= 0 ) {
			return false;
		}

		wp_set_object_terms( $post_id, array(), EntryLinking::TAXONOMY );

		foreach ( array( self::META_KOMPETISIE, self::META_KATEGORIE, self::META_BESTELLING, self::META_BETAAL, self::META_BETAAL_OP, self::META_GESLUIT_OP ) as $key ) {
			delete_post_meta( $post_id, $key );
		}

		return true;
	}

	/**
	 * The basket's summary lines (board Mandjie: "7 inskrywings × R40"), one per fee, and the total
	 * in cents. Pure.
	 *
	 * @param list<array{fee:int}> $rows Rows with their fee.
	 * @return array{lines:list<array{count:int, fee:int}>, total:int, count:int}
	 */
	public static function summary( array $rows ): array {
		$by    = array();
		$total = 0;

		foreach ( $rows as $row ) {
			$fee        = (int) $row['fee'];
			$by[ $fee ] = ( $by[ $fee ] ?? 0 ) + 1;
			$total     += $fee;
		}

		krsort( $by );
		$lines = array();

		foreach ( $by as $fee => $count ) {
			$lines[] = array(
				'count' => $count,
				'fee'   => (int) $fee,
			);
		}

		return array(
			'lines' => $lines,
			'total' => $total,
			'count' => count( $rows ),
		);
	}
}
