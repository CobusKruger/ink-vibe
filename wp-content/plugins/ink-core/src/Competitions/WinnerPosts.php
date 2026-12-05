<?php
/**
 * The results page's "Op die webwerf": winners whose work is on the site (owner, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Content\PostTypes;
use Ink\Migration\TextKey;

defined( 'ABSPATH' ) || exit;

/**
 * Every winner of a competition is entered on its edition (the winner records). "Op die webwerf"
 * lists the winners the editor marked as having won with a post on the website (the record's
 * `op_webwerf`), in record order under their award. For each, the post is looked up and the
 * entry linked to it; a winner whose post is not found is still listed, unlinked.
 *
 * A winner matches a post when the post is by the winner (the linked user, or, for a record with
 * only a typed name, a user whose display name is that name) and its title is the record's
 * entry title. Typed titles and names are compared only through {@see TextKey} (CLAUDE.md): it
 * folds dropped accents, every spelling of 'n and the grades writers add to titles. A post is
 * claimed once.
 *
 * @phpstan-type Candidate array{id:int, title:string, author:int, url:string}
 * @phpstan-type Row array{rank:int, title:string, url:string, name:string, author_url:string}
 *
 * @package Ink\Core
 */
final class WinnerPosts {

	/**
	 * The most posts read to match against.
	 *
	 * @var int
	 */
	public const MAX_POSTS = 2000;

	/**
	 * The award groups with only their winners marked `op_webwerf`, each with its post when one is
	 * found (`url` '' otherwise). Rank is the winner's place in the award's record order. Awards
	 * with no marked winner are dropped. Pure.
	 *
	 * @param list<array{award:string, winners:list<Winner>}> $groups      {@see Edition::winnersByAward()}.
	 * @param list<Candidate>                                 $posts       Published bydraes by the candidate writers, preferred first.
	 * @param array<int, string>                              $names       Display name by user id, for the writers of `$posts`.
	 * @param array<int, string>                              $authorUrls  Profile URL by user id.
	 * @return list<array{award:string, rows:list<Row>}>
	 */
	public static function match( array $groups, array $posts, array $names, array $authorUrls = array() ): array {
		$by_name = array();

		foreach ( $names as $user_id => $name ) {
			$key = TextKey::name( $name );

			if ( '' !== $key ) {
				$by_name[ $key ][] = (int) $user_id;
			}
		}

		$claimed = array();
		$out     = array();

		foreach ( $groups as $group ) {
			$rows = array();

			foreach ( $group['winners'] as $i => $winner ) {
				if ( ! $winner->onSite ) {
					continue;
				}

				$title   = '' === trim( $winner->entryTitle ) ? '' : TextKey::title( $winner->entryTitle );
				$authors = $winner->hasUser() ? array( $winner->userId ) : ( $by_name[ TextKey::name( $winner->name ) ] ?? array() );
				$found   = null;

				foreach ( '' === $title ? array() : $posts as $post ) {
					if ( ! isset( $claimed[ $post['id'] ] ) && in_array( $post['author'], $authors, true ) && TextKey::title( $post['title'] ) === $title ) {
						$found                  = $post;
						$claimed[ $post['id'] ] = true;
						break;
					}
				}

				$author = null !== $found ? $found['author'] : ( $winner->hasUser() ? $winner->userId : 0 );
				$name   = UitslaePage::displayName( $names[ $author ] ?? '', $winner->name );

				if ( '' === $name ) {
					continue;
				}

				$rows[] = array(
					'rank'       => $i + 1,
					'title'      => null !== $found ? $found['title'] : $winner->entryTitle,
					'url'        => null !== $found ? $found['url'] : '',
					'name'       => $name,
					'author_url' => $authorUrls[ $author ] ?? '',
				);
			}

			if ( array() !== $rows ) {
				$out[] = array(
					'award' => $group['award'],
					'rows'  => $rows,
				);
			}
		}

		return $out;
	}

	/**
	 * The edition's winners found on the site, read from WordPress.
	 *
	 * @param Edition $edition The edition.
	 * @return list<array{award:string, rows:list<Row>}>
	 */
	public static function forEdition( Edition $edition ): array {
		$groups = $edition->winnersByAward();
		$users  = array();

		foreach ( $edition->winners() as $winner ) {
			if ( ! $winner->onSite ) {
				continue;
			}

			if ( $winner->hasUser() ) {
				$users[] = $winner->userId;
				continue;
			}

			$users = array_merge( $users, self::usersNamed( $winner->name ) );
		}

		$users = array_values( array_unique( array_filter( $users ) ) );

		$names = array();
		$urls  = array();

		foreach ( $users as $user_id ) {
			$user = get_userdata( $user_id );

			if ( $user instanceof \WP_User ) {
				$names[ $user_id ] = (string) $user->display_name;
				$urls[ $user_id ]  = (string) get_author_posts_url( $user_id );
			}
		}

		$posts = array() === $names ? array() : get_posts(
			array(
				'post_type'        => PostTypes::bydraeTypes(),
				'post_status'      => 'publish',
				'author__in'       => array_keys( $names ),
				'posts_per_page'   => self::MAX_POSTS,
				'orderby'          => 'date',
				'order'            => 'ASC',
				'no_found_rows'    => true,
				'suppress_filters' => false,
			)
		);

		$candidates = array();

		foreach ( is_array( $posts ) ? $posts : array() as $post ) {
			if ( $post instanceof \WP_Post ) {
				$candidates[] = array(
					'id'     => (int) $post->ID,
					'title'  => (string) get_the_title( $post ),
					'author' => (int) $post->post_author,
					'url'    => (string) get_permalink( $post ),
				);
			}
		}

		return self::match( $groups, $candidates, $names, $urls );
	}

	/**
	 * Users whose display name is this typed name, through {@see TextKey::name()}. The database is
	 * searched on the longest word, then every hit is compared by key.
	 *
	 * @param string $name The typed name.
	 * @return list<int>
	 */
	private static function usersNamed( string $name ): array {
		$key   = TextKey::name( $name );
		$words = preg_split( '/\s+/u', trim( (string) preg_replace( '/\(.*?\)/u', '', $name ) ) );
		$words = is_array( $words ) ? $words : array();

		usort( $words, static fn ( string $a, string $b ): int => mb_strlen( $b ) <=> mb_strlen( $a ) );

		if ( '' === $key || ! isset( $words[0] ) || mb_strlen( $words[0] ) < 3 ) {
			return array();
		}

		$found = get_users(
			array(
				'search'         => '*' . $words[0] . '*',
				'search_columns' => array( 'display_name' ),
				'number'         => 50,
				'fields'         => array( 'ID', 'display_name' ),
			)
		);
		$out   = array();

		foreach ( is_array( $found ) ? $found : array() as $user ) {
			if ( is_object( $user ) && isset( $user->ID, $user->display_name ) && TextKey::name( (string) $user->display_name ) === $key ) {
				$out[] = (int) $user->ID;
			}
		}

		return $out;
	}
}
