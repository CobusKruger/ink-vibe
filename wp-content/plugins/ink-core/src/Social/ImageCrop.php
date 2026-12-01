<?php
/**
 * Pure crop maths + upload rules for the shared profile-image crop (photo and cover).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Social;

defined( 'ABSPATH' ) || exit;

/**
 * Server half of the shared ImageCrop component (`assets/js/image-crop.js`).
 *
 * The browser crops (drag + zoom) and uploads the cropped image; this class holds
 * the WordPress-free rules the server re-applies so a hand-made request cannot
 * store a wrong-shaped or oversized image: the two frames (round 1:1 for the
 * profile photo, wide 3:1 for the cover), the allowed types and size, the zoom
 * range, and the centre-crop that normalises an off-ratio upload.
 *
 * @package Ink\Core
 */
final class ImageCrop {

	public const KIND_ROND  = 'rond';
	public const KIND_BREED = 'breed';

	public const MAX_BYTES = 5242880; // 5 MB.
	public const ZOOM_MIN  = 1.0;
	public const ZOOM_MAX  = 3.0;

	/**
	 * Allowed upload MIME types.
	 *
	 * @var list<string>
	 */
	public const MIMES = array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' );

	/**
	 * Width / height of the frame for a kind, or null for an unknown kind.
	 *
	 * @param string $kind KIND_ROND or KIND_BREED.
	 */
	public static function ratio( string $kind ): ?float {
		if ( self::KIND_ROND === $kind ) {
			return 1.0;
		}

		return self::KIND_BREED === $kind ? 3.0 : null;
	}

	/**
	 * Stored size [width, height] for a kind (the largest the server keeps).
	 *
	 * @param string $kind KIND_ROND or KIND_BREED.
	 * @return array{0:int,1:int}|null
	 */
	public static function targetSize( string $kind ): ?array {
		if ( self::KIND_ROND === $kind ) {
			return array( 512, 512 );
		}

		return self::KIND_BREED === $kind ? array( 1500, 500 ) : null;
	}

	/**
	 * Clamp a zoom factor to the dialog's 100% to 300% range.
	 *
	 * @param float $zoom Requested zoom (1.0 = 100%).
	 */
	public static function clampZoom( float $zoom ): float {
		return max( self::ZOOM_MIN, min( self::ZOOM_MAX, $zoom ) );
	}

	/**
	 * Why an upload is refused, or null when it is acceptable.
	 *
	 * @param int    $bytes File size in bytes.
	 * @param string $mime  Detected MIME type.
	 * @return string|null 'leeg' | 'groot' | 'tipe' | null.
	 */
	public static function validate( int $bytes, string $mime ): ?string {
		if ( $bytes <= 0 ) {
			return 'leeg';
		}

		if ( $bytes > self::MAX_BYTES ) {
			return 'groot';
		}

		return in_array( strtolower( $mime ), self::MIMES, true ) ? null : 'tipe';
	}

	/**
	 * Whether an image already has the frame's ratio (within `$tolerance`, relative).
	 *
	 * @param int   $width     Image width.
	 * @param int   $height    Image height.
	 * @param float $ratio     Wanted width / height.
	 * @param float $tolerance Relative tolerance.
	 */
	public static function matchesRatio( int $width, int $height, float $ratio, float $tolerance = 0.02 ): bool {
		if ( $width <= 0 || $height <= 0 || $ratio <= 0 ) {
			return false;
		}

		return abs( ( $width / $height ) / $ratio - 1.0 ) <= $tolerance;
	}

	/**
	 * The largest centred rectangle of ratio `$ratio` inside a `$width` x `$height` image.
	 *
	 * @param int   $width  Image width.
	 * @param int   $height Image height.
	 * @param float $ratio  Wanted width / height.
	 * @return array{x:int,y:int,w:int,h:int}
	 */
	public static function centerRect( int $width, int $height, float $ratio ): array {
		if ( $width <= 0 || $height <= 0 || $ratio <= 0 ) {
			return array(
				'x' => 0,
				'y' => 0,
				'w' => max( 0, $width ),
				'h' => max( 0, $height ),
			);
		}

		if ( $width / $height > $ratio ) {
			$h = $height;
			$w = (int) round( $height * $ratio );
		} else {
			$w = $width;
			$h = (int) round( $width / $ratio );
		}

		return array(
			'x' => (int) floor( ( $width - $w ) / 2 ),
			'y' => (int) floor( ( $height - $h ) / 2 ),
			'w' => $w,
			'h' => $h,
		);
	}

	/**
	 * The source rectangle the dialog's frame shows at a zoom and a pan (the same
	 * maths as `image-crop.js`).
	 *
	 * `$panX` / `$panY` place the frame inside the free travel (0.5 = centred).
	 * The zoom-1 crop is the centred max rectangle; zoom divides its size, and the
	 * pan moves it inside the image without leaving it.
	 *
	 * @param int   $width  Image width.
	 * @param int   $height Image height.
	 * @param float $ratio  Frame width / height.
	 * @param float $zoom   1.0 to 3.0.
	 * @param float $panX   0..1.
	 * @param float $panY   0..1.
	 * @return array{x:int,y:int,w:int,h:int}
	 */
	public static function viewRect( int $width, int $height, float $ratio, float $zoom = 1.0, float $panX = 0.5, float $panY = 0.5 ): array {
		$base = self::centerRect( $width, $height, $ratio );
		$zoom = self::clampZoom( $zoom );
		$w    = max( 1, (int) round( $base['w'] / $zoom ) );
		$h    = max( 1, (int) round( $base['h'] / $zoom ) );
		$px   = max( 0.0, min( 1.0, $panX ) );
		$py   = max( 0.0, min( 1.0, $panY ) );

		return array(
			'x' => (int) round( ( $width - $w ) * $px ),
			'y' => (int) round( ( $height - $h ) * $py ),
			'w' => $w,
			'h' => $h,
		);
	}
}
