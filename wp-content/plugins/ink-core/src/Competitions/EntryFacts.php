<?php
/**
 * What the Skryf edit screen shows about an entry in the mandjie (board SkryfWysigInskrywing).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

defined( 'ABSPATH' ) || exit;

/**
 * Answers Skryf's `ink/skryf_entry_facts` filter: the competition, the category and the fee of one
 * unpaid entry, as text. Skryf cannot ask Competitions directly (module boundary), so it asks by
 * filter, as it does for the offered competitions.
 *
 * @package Ink\Core
 */
final class EntryFacts {

	/**
	 * Register the filter.
	 */
	public function register(): void {
		add_filter( 'ink/skryf_entry_facts', array( $this, 'onFacts' ), 10, 2 ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD).
	}

	/**
	 * The facts of an entry.
	 *
	 * @param mixed $facts   The filter's value (replaced).
	 * @param mixed $post_id The entry.
	 * @return array{kompetisie:string, afdeling:string, fooi:string}|mixed
	 */
	public function onFacts( mixed $facts, mixed $post_id = 0 ): mixed {
		$row = is_numeric( $post_id ) ? Entries::find( (int) $post_id ) : null;

		if ( null === $row ) {
			return $facts;
		}

		foreach ( Data::editions() as $edition ) {
			if ( $edition->postId === (int) $row['kompetisie'] ) {
				return self::of( $edition, (int) $row['slot'] );
			}
		}

		return $facts;
	}

	/**
	 * The facts of an entry in one edition and category slot. Pure.
	 *
	 * @param Edition $edition The competition.
	 * @param int     $slot    The category slot; 0 = none.
	 * @return array{kompetisie:string, afdeling:string, fooi:string}
	 */
	public static function of( Edition $edition, int $slot ): array {
		$category = $slot > 0 ? $edition->category( $slot ) : null;

		return array(
			'kompetisie' => $edition->title,
			'afdeling'   => null === $category ? '' : $category['naam'],
			'fooi'       => Edition::rand( null === $category ? $edition->entryFee() : $category['fooi'] ),
		);
	}
}
