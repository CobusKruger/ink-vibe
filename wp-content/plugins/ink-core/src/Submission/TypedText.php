<?php
/**
 * What a member typed on Skryf, kept across a refused save (owner ruling D61, 2026-12-06).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Submission;

defined( 'ABSPATH' ) || exit;

/**
 * When a Skryf save is refused and the member is sent back to the form (a failed edit, the daily
 * limit, a competition that closed), the form must show the text they just typed, not the stored
 * text and not a blank form. The text never travels in the URL: the handler stashes the posted
 * fields in a short-lived per-user transient, and the form takes them once ({@see self::take()}),
 * which deletes the transient.
 *
 * Fields: `edit` (the id of the work being edited, 0 for a new work), `type`, `title`, `body`
 * (already sanitised), `dedication`, `image_alt`, `challenges` (ids), `choice` (the competition
 * choice `<id>:<slot>` or ''). Files are not kept.
 *
 * @phpstan-type Typed array{edit:int, type:string, title:string, body:string, dedication:string, image_alt:string, challenges:list<int>, choice:string}
 *
 * @package Ink\Core
 */
final class TypedText {

	/**
	 * The transient key prefix; the user id follows.
	 *
	 * @var string
	 */
	public const KEY_PREFIX = 'ink_skryf_getik_';

	/**
	 * How long the stash lives, in seconds. Long enough for the redirect and a slow reload.
	 *
	 * @var int
	 */
	public const TTL = 900;

	/**
	 * The transient key of a user. Pure.
	 *
	 * @param int $user_id The member.
	 * @return string
	 */
	public static function key( int $user_id ): string {
		return self::KEY_PREFIX . $user_id;
	}

	/**
	 * A stored value as a clean record, or null when it is not one. Pure.
	 *
	 * @param mixed $value What the transient held.
	 * @return Typed|null
	 */
	public static function normalise( mixed $value ): ?array {
		if ( ! is_array( $value ) ) {
			return null;
		}

		$ids = array();

		foreach ( is_array( $value['challenges'] ?? null ) ? $value['challenges'] : array() as $id ) {
			if ( is_scalar( $id ) && (int) $id > 0 ) {
				$ids[] = (int) $id;
			}
		}

		$text = static fn ( string $key ): string => is_scalar( $value[ $key ] ?? null ) ? (string) $value[ $key ] : '';

		return array(
			'edit'       => is_scalar( $value['edit'] ?? null ) ? max( 0, (int) $value['edit'] ) : 0,
			'type'       => $text( 'type' ),
			'title'      => $text( 'title' ),
			'body'       => $text( 'body' ),
			'dedication' => $text( 'dedication' ),
			'image_alt'  => $text( 'image_alt' ),
			'challenges' => $ids,
			'choice'     => $text( 'choice' ),
		);
	}

	/**
	 * Keep what a member typed for their next form load.
	 *
	 * @param int                  $user_id The member.
	 * @param array<string, mixed> $typed   The fields ({@see self::normalise()} cleans them).
	 */
	public static function stash( int $user_id, array $typed ): void {
		if ( $user_id <= 0 || ! function_exists( 'set_transient' ) ) {
			return;
		}

		$clean = self::normalise( $typed );

		if ( null !== $clean ) {
			set_transient( self::key( $user_id ), $clean, self::TTL );
		}
	}

	/**
	 * Take the stash once: it is deleted as it is read. Left alone (and still expiring) when it
	 * belongs to another form than the one being opened.
	 *
	 * @param int $user_id The member.
	 * @param int $edit    The id of the work the form is opened for, 0 for a new work.
	 * @return Typed|null
	 */
	public static function take( int $user_id, int $edit ): ?array {
		if ( $user_id <= 0 || ! function_exists( 'get_transient' ) ) {
			return null;
		}

		$typed = self::normalise( get_transient( self::key( $user_id ) ) );

		if ( null === $typed || $typed['edit'] !== $edit ) {
			return null;
		}

		delete_transient( self::key( $user_id ) );

		return $typed;
	}
}
