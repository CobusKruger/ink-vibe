<?php
/**
 * Once-off lidmaatskap product provisioning (owner, 2026-12-26).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Entitlement;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Entitlement\LidmaatskapTerm;
use Ink\Entitlement\MembershipPlans;
use Ink\Entitlement\PlanProvisioning;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'apply_filters' )->returnArg( 2 );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * A provisioning run over stand-in plans that records what it creates and links.
 *
 * @param list<object> $plans Plan doubles from {@see ink_prov_plan()}.
 */
function ink_prov( array $plans ): object {
	return new class( $plans ) extends PlanProvisioning {
		/** @var list<array{name:string, price:string}> */
		public array $created = array();

		/** @var list<array{plan:object, product:int}> */
		public array $linkedTo = array();

		private int $next = 900;

		/** @param list<object> $plans */
		public function __construct( private array $plans ) {}

		protected function plans(): MembershipPlans {
			return \ink_plans_registry( $this->plans );
		}

		protected function createProduct( string $name, string $price ): int {
			$this->created[] = array( 'name' => $name, 'price' => $price );

			return ++$this->next;
		}

		protected function linkToPlan( object $plan, int $product_id ): void {
			$this->linkedTo[] = array( 'plan' => $plan, 'product' => $product_id );
		}
	};
}

test( 'every plan without a live product gets one at the starting price, linked to that plan', function (): void {
	Functions\when( 'wc_get_product' )->justReturn( false ); // the old ids point nowhere.

	$one = \ink_plan_double( 1, 'months', array( 68956 ) );
	$six = \ink_plan_double( 6, 'months', array() );
	$yr  = \ink_plan_double( 1, 'years', array() );
	$run = ink_prov( array( $one, $six, $yr ) );

	$summary = $run->run();

	expect( $summary )->toBe( array( 'created' => 3, 'linked' => 0, 'problems' => array() ) )
		->and( array_column( $run->created, 'price' ) )->toBe( array( '70', '400', '700' ) )
		->and( array_column( $run->created, 'name' ) )->toBe(
			array(
				'INK-lidmaatskap: ' . LidmaatskapTerm::OneMonth->label(),
				'INK-lidmaatskap: ' . LidmaatskapTerm::SixMonths->label(),
				'INK-lidmaatskap: ' . LidmaatskapTerm::TwelveMonths->label(),
			)
		)
		->and( $run->linkedTo[0]['plan'] )->toBe( $one )
		->and( $run->linkedTo[2]['plan'] )->toBe( $yr )
		->and( array_column( $run->linkedTo, 'product' ) )->toBe( array( 901, 902, 903 ) );
} );

test( 'a re-run leaves linked plans alone, so a price a redakteur changed is never reset', function (): void {
	Functions\when( 'wc_get_product' )->justReturn( (object) array() ); // every linked product exists.

	$run = ink_prov(
		array(
			\ink_plan_double( 1, 'months', array( 201 ) ),
			\ink_plan_double( 6, 'months', array( 206 ) ),
			\ink_plan_double( 1, 'years', array( 212 ) ),
		)
	);

	expect( $run->run() )->toBe( array( 'created' => 0, 'linked' => 3, 'problems' => array() ) )
		->and( $run->created )->toBe( array() )
		->and( $run->linkedTo )->toBe( array() );
} );

test( 'a missing plan is a problem and no plan is invented for it', function (): void {
	Functions\when( 'wc_get_product' )->justReturn( false );

	$run     = ink_prov( array( \ink_plan_double( 1, 'months', array() ), \ink_plan_double( 1, 'years', array() ) ) );
	$summary = $run->run();

	expect( $summary['created'] )->toBe( 2 )
		->and( $summary['problems'] )->toHaveCount( 1 )
		->and( $summary['problems'][0] )->toContain( LidmaatskapTerm::SixMonths->label() );
} );

test( 'a failed product save is reported and the plan is left unlinked', function (): void {
	Functions\when( 'wc_get_product' )->justReturn( false );

	$run = new class( array( \ink_plan_double( 1, 'months', array() ) ) ) extends PlanProvisioning {
		/** @var list<object> */
		public array $linkedTo = array();

		/** @param list<object> $plans */
		public function __construct( private array $plans ) {}

		protected function plans(): MembershipPlans {
			return \ink_plans_registry( $this->plans );
		}

		protected function createProduct( string $name, string $price ): int {
			return 0;
		}

		protected function linkToPlan( object $plan, int $product_id ): void {
			$this->linkedTo[] = $plan;
		}
	};

	$summary = $run->run();

	expect( $summary['created'] )->toBe( 0 )
		->and( $run->linkedTo )->toBe( array() )
		->and( $summary['problems'][0] )->toContain( LidmaatskapTerm::OneMonth->label() );
} );

test( 'the summary line carries the counts the migrate-all verdict reads', function (): void {
	expect( PlanProvisioning::summaryLine( 3, 0 ) )->toBe( 'Lidmaatskapprodukte: 3 geskep, 0 reeds gekoppel.' )
		->and( \Ink\Migration\MigrateAll::verdict( 'lidmaatskap-produkte', PlanProvisioning::summaryLine( 0, 3 ) ) )->toBe( \Ink\Migration\MigrateAll::VERDICT_OK );
} );

test( 'the starting prices are the owner-confirmed R70, R400 and R700', function (): void {
	expect( PlanProvisioning::STARTING_PRICES )->toBe( array( 1 => '70', 6 => '400', 12 => '700' ) );
} );
