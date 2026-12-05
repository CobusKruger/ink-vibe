<?php
/**
 * Unit tests for whole-rand price display (owner ruling 2026-12-05).
 *
 * Target: {@see \Ink\Entitlement\PriceFormat} — `rand()` (INK's own price_display)
 * and the `wc_price_args` filter (every WooCommerce-rendered price).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Entitlement;

use Ink\Entitlement\PriceFormat;
use Brain\Monkey;

beforeEach( function (): void {
	Monkey\setUp();
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

test( 'rand shows whole rands with no cents', function (): void {
	expect( PriceFormat::rand( '600' ) )->toBe( 'R600' )
		->and( PriceFormat::rand( '600.00' ) )->toBe( 'R600' )
		->and( PriceFormat::rand( '60.0' ) )->toBe( 'R60' )
		->and( PriceFormat::rand( '299.6' ) )->toBe( 'R300' );
} );

test( 'rand is null for a missing or non-numeric price', function (): void {
	expect( PriceFormat::rand( null ) )->toBeNull()
		->and( PriceFormat::rand( '' ) )->toBeNull()
		->and( PriceFormat::rand( 'gratis' ) )->toBeNull();
} );

test( 'the wc_price_args filter forces zero decimals and keeps the other args', function (): void {
	$args = PriceFormat::filterPriceArgs(
		array(
			'currency'           => 'ZAR',
			'decimal_separator'  => ',',
			'thousand_separator' => ' ',
			'decimals'           => 2,
			'price_format'       => '%1$s%2$s',
		)
	);

	expect( $args['decimals'] )->toBe( 0 )
		->and( $args['currency'] )->toBe( 'ZAR' )
		->and( $args['thousand_separator'] )->toBe( ' ' )
		->and( $args['price_format'] )->toBe( '%1$s%2$s' );
} );

test( 'the wc_price_args filter passes a non-array through untouched', function (): void {
	expect( PriceFormat::filterPriceArgs( null ) )->toBeNull();
} );

test( 'register hooks the WooCommerce display filter only', function (): void {
	( new PriceFormat() )->register();

	expect( has_filter( 'wc_price_args', array( PriceFormat::class, 'filterPriceArgs' ) ) )->not->toBeFalse();
} );
