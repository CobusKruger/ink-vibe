<?php
/**
 * Unit tests for {@see \Ink\Entitlement\SingleMembership} (owner ruling D54, 2026-12-06).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Entitlement;

use Ink\Entitlement\MembershipPlans;
use Ink\Entitlement\SingleMembership;
use Brain\Monkey;

beforeEach( function (): void {
	Monkey\setUp();
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * A plan registry stub: products 101 / 106 / 112 are the 1 / 6 / 12 month memberships.
 */
function ink_sm_plans(): MembershipPlans {
	return new class() extends MembershipPlans {
		public function termForProduct( int $product_id ): ?\Ink\Entitlement\LidmaatskapTerm {
			return match ( $product_id ) {
				101 => \Ink\Entitlement\LidmaatskapTerm::cases()[0],
				106 => \Ink\Entitlement\LidmaatskapTerm::cases()[1],
				112 => \Ink\Entitlement\LidmaatskapTerm::cases()[2],
				default => null,
			};
		}
	};
}

/**
 * A SingleMembership over an in-memory cart (the `$cart` array is the cart, by reference).
 *
 * @param array<string, array<string, int>> $cart Cart lines: key => product_id + quantity.
 */
function ink_sm( array &$cart ): SingleMembership {
	return new class( ink_sm_plans(), $cart ) extends SingleMembership {
		/** @param array<string, array<string, int>> $cart */
		public function __construct( MembershipPlans $plans, private array &$cart ) {
			parent::__construct( $plans );
		}
		protected function cartItems(): array {
			return $this->cart;
		}
		protected function removeItem( string $key ): void {
			unset( $this->cart[ $key ] );
		}
		protected function setQuantityOne( string $key ): void {
			$this->cart[ $key ]['quantity'] = 1;
		}
	};
}

test( 'the hooks are wired', function (): void {
	( new SingleMembership() )->register();

	foreach ( array( 'woocommerce_is_sold_individually', 'woocommerce_add_to_cart_sold_individually_found_in_cart', 'woocommerce_add_to_cart_validation', 'woocommerce_update_cart_validation' ) as $hook ) {
		expect( has_filter( $hook ) )->not->toBeFalse();
	}

	foreach ( array( 'woocommerce_check_cart_items', 'woocommerce_before_checkout_process' ) as $hook ) {
		expect( has_action( $hook ) )->not->toBeFalse();
	}
} );

test( 'membership products are sold individually; other products keep WooCommerce\'s answer', function (): void {
	$cart    = array();
	$single  = ink_sm( $cart );
	$product = static fn ( int $id ): object => new class( $id ) {
		public function __construct( private int $id ) {}
		public function get_id(): int {
			return $this->id;
		}
	};

	expect( $single->soldIndividually( false, $product( 106 ) ) )->toBeTrue()
		->and( $single->soldIndividually( false, $product( 999 ) ) )->toBeFalse()
		->and( $single->soldIndividually( true, $product( 999 ) ) )->toBeTrue()
		->and( $single->soldIndividually( false, 'not a product' ) )->toBeFalse();
} );

test( 'adding a membership replaces the membership in the cart, whichever term', function (): void {
	$cart   = array( 'a' => array( 'product_id' => 106, 'quantity' => 1 ), 'c' => array( 'product_id' => 555, 'quantity' => 2 ) );
	$single = ink_sm( $cart );

	expect( $single->validateAdd( true, 112 ) )->toBeTrue()
		->and( $cart )->toBe( array( 'c' => array( 'product_id' => 555, 'quantity' => 2 ) ) );
} );

test( 'adding the same membership again replaces it too, with no "found in cart" error', function (): void {
	$cart   = array( 'a' => array( 'product_id' => 106, 'quantity' => 1 ) );
	$single = ink_sm( $cart );

	expect( $single->foundInCart( true, 106 ) )->toBeFalse()
		->and( $cart )->toBe( array() );
} );

test( 'a competition entry (not a membership product) leaves the cart alone', function (): void {
	$cart   = array( 'a' => array( 'product_id' => 106, 'quantity' => 1 ) );
	$single = ink_sm( $cart );

	expect( $single->validateAdd( true, 555 ) )->toBeTrue()
		->and( $single->foundInCart( true, 555 ) )->toBeTrue()
		->and( $cart )->toHaveCount( 1 );
} );

test( 'a failed validation does not touch the cart', function (): void {
	$cart   = array( 'a' => array( 'product_id' => 106, 'quantity' => 1 ) );
	$single = ink_sm( $cart );

	expect( $single->validateAdd( false, 112 ) )->toBeFalse()
		->and( $cart )->toHaveCount( 1 );
} );

test( 'the cart quantity of a membership cannot go above 1, other products can', function (): void {
	$cart   = array();
	$single = ink_sm( $cart );

	expect( $single->validateUpdate( true, 'a', array( 'product_id' => 106 ), 2 ) )->toBeFalse()
		->and( $single->validateUpdate( true, 'a', array( 'product_id' => 106 ), '3' ) )->toBeFalse()
		->and( $single->validateUpdate( true, 'a', array( 'product_id' => 106 ), 1 ) )->toBeTrue()
		->and( $single->validateUpdate( true, 'a', array( 'product_id' => 555 ), 4 ) )->toBeTrue();
} );

test( 'normalise (cart check and checkout) keeps one membership line, the newest, at quantity 1', function (): void {
	$cart   = array(
		'a' => array( 'product_id' => 101, 'quantity' => 1 ),
		'b' => array( 'product_id' => 555, 'quantity' => 3 ),
		'c' => array( 'product_id' => 112, 'quantity' => 4 ),
	);
	$single = ink_sm( $cart );

	$single->normalise();

	expect( $cart )->toBe(
		array(
			'b' => array( 'product_id' => 555, 'quantity' => 3 ),
			'c' => array( 'product_id' => 112, 'quantity' => 1 ),
		)
	);
} );

test( 'normalise leaves a cart without a membership alone', function (): void {
	$cart   = array( 'b' => array( 'product_id' => 555, 'quantity' => 3 ) );
	$single = ink_sm( $cart );

	$single->normalise();

	expect( $cart )->toBe( array( 'b' => array( 'product_id' => 555, 'quantity' => 3 ) ) );
} );
