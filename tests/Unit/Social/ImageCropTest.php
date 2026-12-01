<?php
/**
 * Unit tests for the pure crop maths + upload rules of the shared ImageCrop.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Social;

use Ink\Social\ImageCrop;

test( 'ratio and target size per frame kind', function (): void {
	expect( ImageCrop::ratio( 'rond' ) )->toBe( 1.0 );
	expect( ImageCrop::ratio( 'breed' ) )->toBe( 3.0 );
	expect( ImageCrop::ratio( 'x' ) )->toBeNull();
	expect( ImageCrop::targetSize( 'rond' ) )->toBe( array( 512, 512 ) );
	expect( ImageCrop::targetSize( 'breed' ) )->toBe( array( 1500, 500 ) );
	expect( ImageCrop::targetSize( 'x' ) )->toBeNull();
} );

test( 'clampZoom keeps 100% to 300%', function (): void {
	expect( ImageCrop::clampZoom( 0.2 ) )->toBe( 1.0 );
	expect( ImageCrop::clampZoom( 1.6 ) )->toBe( 1.6 );
	expect( ImageCrop::clampZoom( 9.0 ) )->toBe( 3.0 );
} );

test( 'validate refuses empty, oversized and wrong-type uploads', function (): void {
	expect( ImageCrop::validate( 0, 'image/png' ) )->toBe( 'leeg' );
	expect( ImageCrop::validate( ImageCrop::MAX_BYTES + 1, 'image/png' ) )->toBe( 'groot' );
	expect( ImageCrop::validate( 1000, 'application/pdf' ) )->toBe( 'tipe' );
	expect( ImageCrop::validate( 1000, 'image/svg+xml' ) )->toBe( 'tipe' );
	expect( ImageCrop::validate( 1000, 'IMAGE/WEBP' ) )->toBeNull();
	expect( ImageCrop::validate( ImageCrop::MAX_BYTES, 'image/jpeg' ) )->toBeNull();
} );

test( 'matchesRatio allows a small tolerance only', function (): void {
	expect( ImageCrop::matchesRatio( 1500, 500, 3.0 ) )->toBeTrue();
	expect( ImageCrop::matchesRatio( 1501, 500, 3.0 ) )->toBeTrue();
	expect( ImageCrop::matchesRatio( 1200, 800, 3.0 ) )->toBeFalse();
	expect( ImageCrop::matchesRatio( 0, 800, 1.0 ) )->toBeFalse();
} );

test( 'centerRect gives the largest centred frame', function (): void {
	expect( ImageCrop::centerRect( 1000, 600, 1.0 ) )->toBe( array( 'x' => 200, 'y' => 0, 'w' => 600, 'h' => 600 ) );
	expect( ImageCrop::centerRect( 600, 1000, 1.0 ) )->toBe( array( 'x' => 0, 'y' => 200, 'w' => 600, 'h' => 600 ) );
	expect( ImageCrop::centerRect( 1200, 800, 3.0 ) )->toBe( array( 'x' => 0, 'y' => 200, 'w' => 1200, 'h' => 400 ) );
	expect( ImageCrop::centerRect( 3000, 500, 3.0 ) )->toBe( array( 'x' => 750, 'y' => 0, 'w' => 1500, 'h' => 500 ) );
} );

test( 'viewRect shrinks with zoom, pans inside the image and never leaves it', function (): void {
	// Zoom 1, centred = the centre rect.
	expect( ImageCrop::viewRect( 1000, 600, 1.0 ) )->toBe( array( 'x' => 200, 'y' => 0, 'w' => 600, 'h' => 600 ) );

	// Zoom 2 halves the window; pan 0 / 1 hit the image edges.
	expect( ImageCrop::viewRect( 1000, 600, 1.0, 2.0, 0.0, 0.0 ) )->toBe( array( 'x' => 0, 'y' => 0, 'w' => 300, 'h' => 300 ) );
	expect( ImageCrop::viewRect( 1000, 600, 1.0, 2.0, 1.0, 1.0 ) )->toBe( array( 'x' => 700, 'y' => 300, 'w' => 300, 'h' => 300 ) );

	// Out-of-range zoom and pan are clamped.
	$r = ImageCrop::viewRect( 1000, 600, 1.0, 50.0, 9.0, -4.0 );
	expect( $r['w'] )->toBe( 200 );
	expect( $r['x'] + $r['w'] )->toBeLessThanOrEqual( 1000 );
	expect( $r['y'] )->toBe( 0 );

	// 3:1 cover keeps its ratio at any zoom.
	$c = ImageCrop::viewRect( 1200, 800, 3.0, 1.5 );
	expect( $c['w'] / $c['h'] )->toEqualWithDelta( 3.0, 0.02 );
} );
