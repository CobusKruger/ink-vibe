<?php
/**
 * Targets: {@see \Ink\Submission\FeaturedImage} pure logic: the 3:2 crop maths and the alt-text handling.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

use Ink\Submission\FeaturedImage;

test( 'cropRect trims the sides of a wide image and scales down to 1200x800', function (): void {
	$r = FeaturedImage::cropRect( 4000, 1500 );

	expect( $r )->toBe( array( 'x' => 875, 'y' => 0, 'w' => 2250, 'h' => 1500, 'out_w' => 1200, 'out_h' => 800 ) );
} );

test( 'cropRect trims top and bottom of a tall image', function (): void {
	$r = FeaturedImage::cropRect( 1500, 3000 );

	expect( $r['w'] )->toBe( 1500 )
		->and( $r['h'] )->toBe( 1000 )
		->and( $r['y'] )->toBe( 1000 )
		->and( $r['x'] )->toBe( 0 )
		->and( $r['out_w'] )->toBe( 1200 )
		->and( $r['out_h'] )->toBe( 800 );
} );

test( 'cropRect leaves an exact 3:2 image uncropped', function (): void {
	$r = FeaturedImage::cropRect( 1200, 800 );

	expect( $r )->toBe( array( 'x' => 0, 'y' => 0, 'w' => 1200, 'h' => 800, 'out_w' => 1200, 'out_h' => 800 ) );
} );

test( 'cropRect never scales a small image up', function (): void {
	$r = FeaturedImage::cropRect( 600, 600 );

	expect( $r['w'] )->toBe( 600 )
		->and( $r['h'] )->toBe( 400 )
		->and( $r['out_w'] )->toBe( 600 )
		->and( $r['out_h'] )->toBe( 400 )
		->and( $r['y'] )->toBe( 100 );
} );

test( 'cropRect rejects an unusable source', function (): void {
	expect( FeaturedImage::cropRect( 0, 100 ) )->toBeNull()
		->and( FeaturedImage::cropRect( 100, -1 ) )->toBeNull();
} );

test( 'meetsMinimum reports the 1200x800 recommendation without enforcing it', function (): void {
	expect( FeaturedImage::meetsMinimum( 1200, 800 ) )->toBeTrue()
		->and( FeaturedImage::meetsMinimum( 1199, 800 ) )->toBeFalse()
		->and( FeaturedImage::meetsMinimum( 1200, 799 ) )->toBeFalse();
} );

test( 'sanitizeAlt strips tags, collapses whitespace and trims', function (): void {
	expect( FeaturedImage::sanitizeAlt( "  'n <b>Kat</b>\n  op 'n   mat " ) )->toBe( "'n Kat op 'n mat" );
} );

test( 'sanitizeAlt returns an empty string for blank input (rendered as alt="")', function (): void {
	expect( FeaturedImage::sanitizeAlt( "   \n " ) )->toBe( '' )
		->and( FeaturedImage::sanitizeAlt( '<br>' ) )->toBe( '' );
} );

test( 'sanitizeAlt caps at 200 characters, multibyte safe', function (): void {
	$out = FeaturedImage::sanitizeAlt( str_repeat( 'ë', 250 ) );

	expect( mb_strlen( $out ) )->toBe( 200 );
} );
