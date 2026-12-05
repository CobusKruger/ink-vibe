<?php
/**
 * Unit tests for whole-rand amount parsing (owner ruling D10, 2026-12-05).
 *
 * Target: {@see \Ink\Kernel\WholeRand}, plus its two consumers: the competition fee fields
 * ({@see \Ink\Content\FieldSets::sanitizeWholeRand()}) and the WooCommerce product screen
 * ({@see \Ink\Entitlement\WholeRandPrices}).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Kernel;

use Ink\Content\FieldSets;
use Ink\Entitlement\WholeRandPrices;
use Ink\Kernel\WholeRand;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

test( 'whole rands are read the way staff type them', function (): void {
	expect( WholeRand::rands( '40' ) )->toBe( 40 )
		->and( WholeRand::rands( 'R40' ) )->toBe( 40 )
		->and( WholeRand::rands( '40,00' ) )->toBe( 40 )
		->and( WholeRand::rands( '600.0' ) )->toBe( 600 )
		->and( WholeRand::rands( '1 200' ) )->toBe( 1200 )
		->and( WholeRand::rands( 600 ) )->toBe( 600 );
} );

test( 'an amount with cents is not whole rands', function (): void {
	expect( WholeRand::rands( '40,50' ) )->toBeNull()
		->and( WholeRand::rands( '599.99' ) )->toBeNull()
		->and( WholeRand::hasCents( '40,50' ) )->toBeTrue()
		->and( WholeRand::hasCents( '0.01' ) )->toBeTrue()
		->and( WholeRand::hasCents( '40,00' ) )->toBeFalse()
		->and( WholeRand::hasCents( '40' ) )->toBeFalse();
} );

test( 'junk and empty are neither money nor cents', function (): void {
	expect( WholeRand::rands( '' ) )->toBeNull()
		->and( WholeRand::rands( 'veertig' ) )->toBeNull()
		->and( WholeRand::rands( array( '40' ) ) )->toBeNull()
		->and( WholeRand::rands( true ) )->toBeNull()
		->and( WholeRand::hasCents( '' ) )->toBeFalse()
		->and( WholeRand::hasCents( 'abc' ) )->toBeFalse()
		->and( WholeRand::hasCents( '1.234' ) )->toBeFalse();
} );

test( 'the competition fee sanitiser stores whole rands and refuses cents', function (): void {
	expect( FieldSets::sanitizeWholeRand( 'R40,00' ) )->toBe( '40' )
		->and( FieldSets::sanitizeWholeRand( '40.5' ) )->toBe( '' )
		->and( FieldSets::sanitizeWholeRand( 'veertig' ) )->toBe( '' )
		->and( FieldSets::sanitizeWholeRand( '' ) )->toBe( '' );
} );

test( 'the competition fee fields are whole-rand fields', function (): void {
	$fields = array();

	$definitions = ( new \ReflectionMethod( FieldSets::class, 'definitions' ) )->invoke( null );

	foreach ( $definitions as $def ) {
		foreach ( $def['fields'] as $field ) {
			$fields[ $field['key'] ] = $field;
		}
	}

	foreach ( array( 'inskrywingsfooi', 'kat1_fooi' ) as $suffix ) {
		$field = $fields[ FieldSets::kompetisieKey( $suffix ) ];

		expect( $field['whole_rand'] ?? false )->toBeTrue()
			->and( $field['sanitize'] )->toBe( array( FieldSets::class, 'sanitizeWholeRand' ) );
	}
} );

test( 'the product screen refuses the prices that carry cents', function (): void {
	expect( WholeRandPrices::refused( array( 'regular_price' => '600', 'sale_price' => '' ) ) )->toBe( array() )
		->and( WholeRandPrices::refused( array( 'regular_price' => '599,99', 'sale_price' => '500.50' ) ) )->toBe( array( 'regular_price', 'sale_price' ) )
		->and( WholeRandPrices::refused( array( 'regular_price' => '600.00' ) ) )->toBe( array() );
} );

test( 'a product saved with a cents price keeps its stored price and shows an error', function (): void {
	$product = new class() {
		public string $regular = '599.99';
		public string $sale    = '';
		public function get_id(): int {
			return 12;
		}
		public function get_regular_price( string $context = 'view' ): string {
			return $this->regular;
		}
		public function get_sale_price( string $context = 'view' ): string {
			return $this->sale;
		}
		public function set_regular_price( string $price ): void {
			$this->regular = $price;
		}
		public function set_sale_price( string $price ): void {
			$this->sale = $price;
		}
	};

	$guard = new class() extends WholeRandPrices {
		/** @var list<string> */
		public array $errors = array();
		protected function storedPrice( int $product_id, string $meta_key ): string {
			return '_regular_price' === $meta_key ? '600' : '';
		}
		protected function addError( string $message ): void {
			$this->errors[] = $message;
		}
	};

	$guard->onProcessProduct( $product );

	expect( $product->regular )->toBe( '600' )
		->and( $guard->errors )->toHaveCount( 1 )
		->and( $guard->errors[0] )->toContain( '[NEEDS HUMAN AFRIKAANS]' );
} );

test( 'a whole-rand product price saves untouched with no error', function (): void {
	$product = new class() {
		public string $regular = '600,00';
		public function get_id(): int {
			return 12;
		}
		public function get_regular_price( string $context = 'view' ): string {
			return $this->regular;
		}
		public function set_regular_price( string $price ): void {
			$this->regular = $price;
		}
	};

	$guard = new class() extends WholeRandPrices {
		public int $errors = 0;
		protected function addError( string $message ): void {
			++$this->errors;
		}
	};

	$guard->onProcessProduct( $product );

	expect( $product->regular )->toBe( '600,00' )->and( $guard->errors )->toBe( 0 );
} );
