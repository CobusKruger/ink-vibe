<?php
/**
 * Optional featured-image upload policy for the Skryf form — Story 6.4.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Submission;

defined( 'ABSPATH' ) || exit;

/**
 * Decides whether a Skryf `$_FILES` entry is an optional featured image to attach (FR-20).
 *
 * The featured image is OPTIONAL — omitting it never blocks submission. These thin
 * predicates delegate the shared "usable upload?" / "client MIME?" logic to
 * {@see Upload} (the single source reused by {@see MediaAttachment}) and only pin
 * the image-specific MIME prefix here. The authoritative MIME validation remains
 * `media_handle_upload()`'s; {@see isImage()} is a UX pre-gate.
 *
 * Conflation-clean — no `Ink\Tiers`.
 *
 * @package Ink\Core
 */
final class FeaturedImage {

	/**
	 * The Skryf featured-image file-input name (single source for handler + theme).
	 */
	public const FIELD = 'ink_submission_featured_image';

	/**
	 * The accepted client-MIME prefix (the UX pre-gate).
	 */
	public const ALLOWED_MIME_PREFIX = 'image/';

	/**
	 * The alt-text ("Beskrywing van die prent") text-input name and the post meta key it is saved under.
	 */
	public const FIELD_ALT = 'ink_submission_featured_image_alt';

	/**
	 * Post meta key holding the featured image's alt text (same name as the form field).
	 */
	public const META_ALT = 'ink_submission_featured_image_alt';

	/**
	 * Maximum alt-text length, in characters.
	 */
	public const ALT_MAX = 200;

	/**
	 * Stored image size (3:2): the upload is cropped to this ratio and scaled down to at most this size.
	 */
	public const TARGET_WIDTH  = 1200;
	public const TARGET_HEIGHT = 800;

	/**
	 * Recommended minimum size shown in the form hint. NOT enforced: the minimum is an open owner
	 * decision. To enforce it, reject in SubmissionForm::attachFeaturedImage() when
	 * {@see meetsMinimum()} is false (before the attachment is kept) and surface a notice.
	 */
	public const MIN_WIDTH  = 1200;
	public const MIN_HEIGHT = 800;

	/**
	 * Centre crop rectangle for a 3:2 target, plus the output size.
	 *
	 * Crops the largest centred 3:2 region out of the source; scales down to 1200x800 when the
	 * region is at least that big, and never scales up (a smaller image keeps its cropped size).
	 *
	 * @param int $src_w Source width in px.
	 * @param int $src_h Source height in px.
	 * @return array{x:int,y:int,w:int,h:int,out_w:int,out_h:int}|null Null for an unusable source.
	 */
	public static function cropRect( int $src_w, int $src_h ): ?array {
		if ( $src_w < 1 || $src_h < 1 ) {
			return null;
		}

		// Compare ratios with integers: src_w/src_h vs 3/2.
		if ( $src_w * 2 >= $src_h * 3 ) {
			// Wider than (or exactly) 3:2: trim the sides.
			$h = $src_h;
			$w = intdiv( $src_h * 3, 2 );
		} else {
			// Taller than 3:2: trim top and bottom.
			$w = $src_w;
			$h = intdiv( $src_w * 2, 3 );
		}

		$w = max( 1, $w );
		$h = max( 1, $h );

		$scale_down = $w > self::TARGET_WIDTH;
		$out_w      = $scale_down ? self::TARGET_WIDTH : $w;
		$out_h      = $scale_down ? self::TARGET_HEIGHT : $h;

		return array(
			'x'     => intdiv( $src_w - $w, 2 ),
			'y'     => intdiv( $src_h - $h, 2 ),
			'w'     => $w,
			'h'     => $h,
			'out_w' => $out_w,
			'out_h' => $out_h,
		);
	}

	/**
	 * Whether an image meets the recommended minimum size (not enforced anywhere yet).
	 *
	 * @param int $width  Width in px.
	 * @param int $height Height in px.
	 * @return bool
	 */
	public static function meetsMinimum( int $width, int $height ): bool {
		return $width >= self::MIN_WIDTH && $height >= self::MIN_HEIGHT;
	}

	/**
	 * Normalise submitted alt text: strip tags, collapse whitespace, trim, cap at 200 characters.
	 *
	 * @param string $raw Unslashed raw input.
	 * @return string Plain alt text; '' when blank (rendered as alt="").
	 */
	public static function sanitizeAlt( string $raw ): string {
		$text = trim( (string) preg_replace( '/\s+/u', ' ', strip_tags( $raw ) ) );

		if ( function_exists( 'mb_substr' ) ) {
			return trim( mb_substr( $text, 0, self::ALT_MAX ) );
		}

		return trim( substr( $text, 0, self::ALT_MAX ) );
	}

	/**
	 * Whether a `$_FILES` entry is a present, error-free, non-empty upload.
	 *
	 * @param array<string, mixed> $file A single `$_FILES` entry.
	 * @return bool True when a file was actually uploaded without error.
	 */
	public static function isPresent( array $file ): bool {
		return Upload::isPresent( $file );
	}

	/**
	 * Whether the upload's client MIME looks like an image (UX pre-gate only).
	 *
	 * @param array<string, mixed> $file A single `$_FILES` entry.
	 * @return bool True when the client MIME starts with `image/`.
	 */
	public static function isImage( array $file ): bool {
		return Upload::mimeStartsWith( $file, self::ALLOWED_MIME_PREFIX );
	}
}
