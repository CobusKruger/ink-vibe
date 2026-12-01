<?php
/**
 * Member profile picture: upload endpoint + site-wide avatar override.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Social;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

/**
 * Lets a logged-in member upload their own profile picture from My Profiel.
 *
 * The picture is a Media Library attachment whose id lives in the
 * `ink_profielfoto_id` user meta. {@see self::overrideAvatar()} hooks
 * `pre_get_avatar_data`, so every `get_avatar()` / `get_avatar_url()` call on
 * the site (cards, comments, header menu, Skrywerprofiel) shows the uploaded
 * picture; members with no upload keep the Gravatar/default resolution.
 *
 * The route has no target-user parameter: it always writes to
 * `get_current_user_id()`, like {@see ProfileController}. Members do not hold
 * `upload_files`, so the file goes through `wp_handle_upload()` directly after
 * our own type and size checks.
 *
 * @package Ink\Core
 */
final class ProfilePhoto {

	public const META = 'ink_profielfoto_id';

	private const NAMESPACE = 'ink/v1';
	private const ROUTE     = '/profiel/foto';

	/**
	 * Register the meta, the avatar override and the REST route.
	 */
	public function register(): void {
		register_meta(
			'user',
			self::META,
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'sanitize_callback' => 'absint',
				'show_in_rest'      => false,
			)
		);

		add_filter( 'pre_get_avatar_data', array( self::class, 'overrideAvatar' ), 10, 2 );
		add_action( 'rest_api_init', array( $this, 'registerRoutes' ) );
	}

	/**
	 * Register `POST` on `ink/v1/profiel/foto`.
	 */
	public function registerRoutes(): void {
		register_rest_route(
			self::NAMESPACE,
			self::ROUTE,
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'handleUpload' ),
					'permission_callback' => static fn (): bool => is_user_logged_in(),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'handleRemove' ),
					'permission_callback' => static fn (): bool => is_user_logged_in(),
				),
			)
		);
	}

	/**
	 * `pre_get_avatar_data`: serve the uploaded picture when the member has one.
	 *
	 * @param array<string, mixed> $args        Avatar args.
	 * @param mixed                $id_or_email User id, email, WP_User, WP_Post or WP_Comment.
	 * @return array<string, mixed>
	 */
	public static function overrideAvatar( $args, $id_or_email ) {
		$user_id = self::userIdFrom( $id_or_email );

		if ( $user_id <= 0 ) {
			return $args;
		}

		$url = self::urlFor( $user_id, (int) ( $args['size'] ?? 96 ) );

		if ( '' === $url ) {
			return $args;
		}

		$args['url']          = $url;
		$args['found_avatar'] = true;

		return $args;
	}

	/**
	 * The uploaded picture's URL at (at least) `$size` px square, or ''.
	 *
	 * @param int $user_id The member.
	 * @param int $size    Requested edge in px.
	 * @return string
	 */
	public static function urlFor( int $user_id, int $size = 96 ): string {
		$attachment_id = (int) get_user_meta( $user_id, self::META, true );

		if ( $attachment_id <= 0 ) {
			return '';
		}

		// 2x for retina; WordPress picks the closest generated size.
		$url = wp_get_attachment_image_url( $attachment_id, array( $size * 2, $size * 2 ) );

		return is_string( $url ) ? $url : '';
	}

	/**
	 * Resolve the avatar subject to a user id (0 when it is not a known member).
	 *
	 * @param mixed $id_or_email As passed to `get_avatar_data()`.
	 */
	private static function userIdFrom( $id_or_email ): int {
		if ( is_numeric( $id_or_email ) ) {
			return (int) $id_or_email;
		}

		if ( $id_or_email instanceof \WP_User ) {
			return (int) $id_or_email->ID;
		}

		if ( $id_or_email instanceof \WP_Post ) {
			return (int) $id_or_email->post_author;
		}

		if ( $id_or_email instanceof \WP_Comment ) {
			return (int) $id_or_email->user_id;
		}

		if ( is_string( $id_or_email ) && false !== strpos( $id_or_email, '@' ) ) {
			$user = get_user_by( 'email', $id_or_email );

			return $user instanceof \WP_User ? (int) $user->ID : 0;
		}

		return 0;
	}

	/**
	 * POST: store the cropped `foto` file (from the shared ImageCrop dialog) as the member's picture.
	 *
	 * @param WP_REST_Request $request The REST request (multipart, field `foto`).
	 * @return WP_REST_Response|WP_Error
	 */
	public function handleUpload( WP_REST_Request $request ) {
		$user_id = get_current_user_id();
		$result  = UserImageUpload::store( $user_id, $request, self::META, ImageCrop::KIND_ROND, 'Profielfoto' );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return new WP_REST_Response( array( 'url' => self::urlFor( $user_id, 112 ) ) );
	}

	/**
	 * DELETE: remove the member's uploaded picture (avatar falls back to Gravatar/default).
	 *
	 * @return WP_REST_Response
	 */
	public function handleRemove() {
		$user_id = get_current_user_id();
		UserImageUpload::remove( $user_id, self::META );

		return new WP_REST_Response( array( 'url' => (string) get_avatar_url( $user_id, array( 'size' => 112 ) ) ) );
	}
}
