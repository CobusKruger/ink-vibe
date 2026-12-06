<?php
/**
 * The Skryf edit-mode URL (owner ruling D12, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * The one place that knows how a member's own work is opened for editing on `/skryf/`.
 *
 * A writer edits a work on the Skryf form (`/skryf/?wysig=<id>`), never in the WordPress editor.
 * The profile's Bydraes tab (Social), the entry basket (Competitions) and the Skryf handler
 * itself (Submission) all link to it, and none of them may depend on another, so the URL lives
 * in the Kernel.
 *
 * @package Ink\Core
 */
final class SkryfEdit {

	/**
	 * The query arg (and the form's hidden field) carrying the id of the work being edited.
	 *
	 * @var string
	 */
	public const FIELD = 'wysig';

	/**
	 * The URL that opens a work on the Skryf form for editing, optionally with a notice marker.
	 *
	 * @param int    $post_id The work.
	 * @param string $notice  An `ink_skryf` notice slug, or ''.
	 * @return string
	 */
	public static function url( int $post_id, string $notice = '' ): string {
		$args = array( self::FIELD => $post_id );

		if ( '' !== $notice ) {
			$args['ink_skryf'] = $notice;
		}

		return (string) add_query_arg( $args, home_url( '/skryf/' ) );
	}
}
