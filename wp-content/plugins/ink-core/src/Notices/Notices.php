<?php
/**
 * The notice read-model: which notices exist and how they read.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Notices;

use Ink\Content\FieldSets;
use Ink\Content\PostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the `kennisgewing` posts (worklist 2026-12, section 4). A notice is anything the owner wants
 * the community to know: no categories, no types, no expiry. The newest published notice is the
 * Tuis banner; the others are the "Vorige kennisgewings" list.
 *
 * A notice with a destination link goes straight there (banner, list and its own address); one
 * without opens the notice page.
 *
 * @package Ink\Core
 */
final class Notices {

	/**
	 * Afrikaans short month names, indexed by month number.
	 *
	 * @var array<int, string>
	 */
	private const MONTHS = array(
		1  => 'Jan',
		2  => 'Feb',
		3  => 'Mrt',
		4  => 'Apr',
		5  => 'Mei',
		6  => 'Jun',
		7  => 'Jul',
		8  => 'Aug',
		9  => 'Sep',
		10 => 'Okt',
		11 => 'Nov',
		12 => 'Des',
	);

	/**
	 * A date in the short form, "14 Nov 2026". Pure.
	 *
	 * @param string $mysql_date A `Y-m-d H:i:s` (or `Y-m-d`) date.
	 * @return string '' when the date does not parse.
	 */
	public static function shortDate( string $mysql_date ): string {
		if ( 1 !== preg_match( '/^(\d{4})-(\d{2})-(\d{2})/', $mysql_date, $m ) ) {
			return '';
		}

		$month = (int) $m[2];

		if ( ! isset( self::MONTHS[ $month ] ) ) {
			return '';
		}

		return (int) $m[3] . ' ' . self::MONTHS[ $month ] . ' ' . $m[1];
	}

	/**
	 * Where a notice leads: its destination, else its own page. Pure.
	 *
	 * @param string $destination The destination link, or ''.
	 * @param string $permalink   The notice's own address.
	 * @return string
	 */
	public static function linkFor( string $destination, string $permalink ): string {
		return '' !== trim( $destination ) ? trim( $destination ) : $permalink;
	}

	/**
	 * The shape a notice is rendered from. Pure over the given values.
	 *
	 * @param int    $id          The post id.
	 * @param string $title       The title.
	 * @param string $summary     The short summary.
	 * @param string $destination The destination link, or ''.
	 * @param string $permalink   The notice's own address.
	 * @param string $date        The publish date, `Y-m-d H:i:s`.
	 * @return array{id:int, title:string, summary:string, destination:string, url:string, date:string, date_short:string}
	 */
	public static function view( int $id, string $title, string $summary, string $destination, string $permalink, string $date ): array {
		return array(
			'id'          => $id,
			'title'       => $title,
			'summary'     => $summary,
			'destination' => trim( $destination ),
			'url'         => self::linkFor( $destination, $permalink ),
			'date'        => $date,
			'date_short'  => self::shortDate( $date ),
		);
	}

	/**
	 * The newest published notice, or null with none.
	 *
	 * @return array{id:int, title:string, summary:string, destination:string, url:string, date:string, date_short:string}|null
	 */
	public static function latest(): ?array {
		$all = self::published( 1, 0 );

		return $all[0] ?? null;
	}

	/**
	 * The published notices other than one, newest first.
	 *
	 * @param int $exclude A notice to leave out (the one being read).
	 * @param int $limit   How many at most.
	 * @return list<array{id:int, title:string, summary:string, destination:string, url:string, date:string, date_short:string}>
	 */
	public static function previous( int $exclude, int $limit = 20 ): array {
		return self::published( $limit, $exclude );
	}

	/**
	 * Published notices, newest first.
	 *
	 * @param int $limit   How many at most.
	 * @param int $exclude A post id to leave out; 0 for none.
	 * @return list<array{id:int, title:string, summary:string, destination:string, url:string, date:string, date_short:string}>
	 */
	private static function published( int $limit, int $exclude ): array {
		$args = array(
			'post_type'        => PostTypes::KENNISGEWING,
			'post_status'      => 'publish',
			'numberposts'      => $limit,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'suppress_filters' => false,
		);

		if ( $exclude > 0 ) {
			$args['post__not_in'] = array( $exclude );
		}

		$posts = get_posts( $args );
		$out   = array();

		foreach ( is_array( $posts ) ? $posts : array() as $post ) {
			$out[] = self::viewOf( $post );
		}

		return $out;
	}

	/**
	 * A notice post as a view.
	 *
	 * @param \WP_Post $post The notice.
	 * @return array{id:int, title:string, summary:string, destination:string, url:string, date:string, date_short:string}
	 */
	public static function viewOf( $post ): array {
		$id = (int) $post->ID;

		return self::view(
			$id,
			(string) get_the_title( $id ),
			(string) get_post_meta( $id, FieldSets::KENNISGEWING_OPSOMMING, true ),
			(string) get_post_meta( $id, FieldSets::KENNISGEWING_SKAKEL, true ),
			(string) get_permalink( $id ),
			(string) $post->post_date
		);
	}
}
