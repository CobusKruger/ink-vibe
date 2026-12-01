<?php
/**
 * Shared store for a member's own cropped image (profile photo, cover image).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Social;

use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

/**
 * Receives the cropped image from the shared ImageCrop dialog, re-checks it
 * ({@see ImageCrop::validate()}), normalises it to the frame ratio and size,
 * stores it as a Media Library attachment and swaps the user-meta id.
 *
 * Always acts on the current user; the caller's `permission_callback` has
 * already required a logged-in member and the REST nonce.
 *
 * @package Ink\Core
 */
final class UserImageUpload {

	/**
	 * Store the `foto` file of the request as `$meta_key` for `$user_id`.
	 *
	 * @param int             $user_id  The current member.
	 * @param WP_REST_Request $request  Multipart request, field `foto`.
	 * @param string          $meta_key User-meta key holding the attachment id.
	 * @param string          $kind     ImageCrop::KIND_*.
	 * @param string          $title    Attachment title prefix.
	 * @return int|WP_Error The new attachment id.
	 */
	public static function store( int $user_id, WP_REST_Request $request, string $meta_key, string $kind, string $title ) {
		$files = $request->get_file_params();
		$file  = $files['foto'] ?? null;

		if ( ! is_array( $file ) || empty( $file['tmp_name'] ) || ! empty( $file['error'] ) ) {
			return new WP_Error( 'ink_foto_leeg', 'Kies asseblief ’n prent.', array( 'status' => 400 ) );
		}

		if ( ImageCrop::MAX_BYTES < (int) $file['size'] ) {
			return new WP_Error( 'ink_foto_groot', 'Die prent is te groot (maks. 5 MB).', array( 'status' => 413 ) );
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$moved = wp_handle_upload(
			$file,
			array(
				'test_form' => false,
				'mimes'     => array(
					'jpg|jpeg|jpe' => 'image/jpeg',
					'png'          => 'image/png',
					'gif'          => 'image/gif',
					'webp'         => 'image/webp',
				),
			)
		);

		if ( ! is_array( $moved ) || isset( $moved['error'] ) || 'tipe' === ImageCrop::validate( 1, (string) $moved['type'] ) ) {
			return new WP_Error( 'ink_foto_tipe', 'Slegs JPG-, PNG-, GIF- of WebP-prente word aanvaar.', array( 'status' => 415 ) );
		}

		self::normalise( (string) $moved['file'], $kind );

		$attachment_id = wp_insert_attachment(
			array(
				'post_mime_type' => (string) $moved['type'],
				'post_title'     => $title . ' ' . $user_id,
				'post_status'    => 'inherit',
				'post_author'    => $user_id,
			),
			(string) $moved['file']
		);

		if ( is_wp_error( $attachment_id ) || $attachment_id <= 0 ) {
			return new WP_Error( 'ink_foto_stoor', 'Dit het nie gewerk nie. Probeer weer.', array( 'status' => 500 ) );
		}

		wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, (string) $moved['file'] ) );

		$previous = (int) get_user_meta( $user_id, $meta_key, true );
		update_user_meta( $user_id, $meta_key, $attachment_id );
		self::deleteOwn( $user_id, $previous, (int) $attachment_id );

		return (int) $attachment_id;
	}

	/**
	 * Remove the member's image for `$meta_key` (deletes the attachment when it is theirs).
	 *
	 * @param int    $user_id  The current member.
	 * @param string $meta_key User-meta key.
	 */
	public static function remove( int $user_id, string $meta_key ): void {
		$previous = (int) get_user_meta( $user_id, $meta_key, true );
		delete_user_meta( $user_id, $meta_key );
		self::deleteOwn( $user_id, $previous, 0 );
	}

	/**
	 * Delete an attachment only when the member authored it (never an arbitrary id).
	 *
	 * @param int $user_id The member.
	 * @param int $id      Attachment to drop (0 = none).
	 * @param int $keep    Attachment id that must survive.
	 */
	private static function deleteOwn( int $user_id, int $id, int $keep ): void {
		if ( $id > 0 && $id !== $keep && (int) get_post_field( 'post_author', $id ) === $user_id ) {
			wp_delete_attachment( $id, true );
		}
	}

	/**
	 * Centre-crop an off-ratio file to the frame and cap it at the stored size.
	 *
	 * @param string $path Absolute file path (overwritten in place).
	 * @param string $kind ImageCrop::KIND_*.
	 */
	private static function normalise( string $path, string $kind ): void {
		$ratio  = ImageCrop::ratio( $kind );
		$target = ImageCrop::targetSize( $kind );
		$editor = wp_get_image_editor( $path );

		if ( null === $ratio || null === $target || is_wp_error( $editor ) ) {
			return;
		}

		$size = $editor->get_size();
		$w    = (int) ( $size['width'] ?? 0 );
		$h    = (int) ( $size['height'] ?? 0 );

		if ( $w <= 0 || $h <= 0 ) {
			return;
		}

		if ( ! ImageCrop::matchesRatio( $w, $h, $ratio ) ) {
			$rect = ImageCrop::centerRect( $w, $h, $ratio );
			$editor->crop( $rect['x'], $rect['y'], $rect['w'], $rect['h'] );
		}

		$editor->resize( $target[0], $target[1], false );
		$editor->save( $path );
	}
}
