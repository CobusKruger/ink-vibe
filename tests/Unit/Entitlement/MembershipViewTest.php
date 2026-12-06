<?php
/**
 * Unit tests for the lidmaatskap view-state selection (Lidmaatskap page states and
 * My profiel Lidmaatskap tab states, incl. the expiring-soon window).
 *
 * Target: {@see \Ink\Entitlement\MembershipView} (pure: no WordPress, no clock) and
 * the timestamp readers added to {@see \Ink\Entitlement\MembershipDates}.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Entitlement;

use Ink\Entitlement\MembershipDates;
use Ink\Entitlement\MembershipView;

const INK_VIEW_NOW = 1_800_000_000;
const INK_VIEW_DAY = 86400;

test( 'a logged-out visitor is uit, whatever else is passed', function (): void {
	expect( MembershipView::state( false, true, true, INK_VIEW_NOW + 10, 6, INK_VIEW_NOW ) )->toBe( 'uit' );
} );

test( 'a logged-in non-member is in', function (): void {
	expect( MembershipView::state( true, false, false, null, null, INK_VIEW_NOW ) )->toBe( 'in' );
} );

test( 'a lapsed member is verval, even when WooCommerce still says active', function (): void {
	expect( MembershipView::state( true, false, true, null, null, INK_VIEW_NOW ) )->toBe( 'verval' )
		->and( MembershipView::state( true, true, true, INK_VIEW_NOW - INK_VIEW_DAY, 6, INK_VIEW_NOW ) )->toBe( 'verval' );
} );

test( 'an active member far from the end is aktief', function (): void {
	expect( MembershipView::state( true, true, false, INK_VIEW_NOW + 90 * INK_VIEW_DAY, 12, INK_VIEW_NOW ) )->toBe( 'aktief' );
} );

test( 'an active member with no known end date is aktief, never binnekort', function (): void {
	expect( MembershipView::state( true, true, false, null, null, INK_VIEW_NOW ) )->toBe( 'aktief' );
} );

test( 'the soon window is 14 days for 6- and 12-month terms (owner, 2026-12-05)', function (): void {
	expect( MembershipView::isSoon( INK_VIEW_NOW + 14 * INK_VIEW_DAY, 6, INK_VIEW_NOW ) )->toBeTrue()
		->and( MembershipView::isSoon( INK_VIEW_NOW + 15 * INK_VIEW_DAY, 6, INK_VIEW_NOW ) )->toBeFalse()
		->and( MembershipView::isSoon( INK_VIEW_NOW + 14 * INK_VIEW_DAY, 12, INK_VIEW_NOW ) )->toBeTrue()
		->and( MembershipView::isSoon( INK_VIEW_NOW + 15 * INK_VIEW_DAY, 12, INK_VIEW_NOW ) )->toBeFalse()
		->and( MembershipView::isSoon( INK_VIEW_NOW + 30 * INK_VIEW_DAY, 6, INK_VIEW_NOW ) )->toBeFalse();
} );

test( 'a multi-month member 20 days from the end is aktief, 10 days out binnekort', function (): void {
	expect( MembershipView::state( true, true, false, INK_VIEW_NOW + 20 * INK_VIEW_DAY, 6, INK_VIEW_NOW ) )->toBe( 'aktief' )
		->and( MembershipView::state( true, true, false, INK_VIEW_NOW + 10 * INK_VIEW_DAY, 12, INK_VIEW_NOW ) )->toBe( 'binnekort' );
} );

test( 'the soon window is 7 days for a 1-month term', function (): void {
	expect( MembershipView::isSoon( INK_VIEW_NOW + 7 * INK_VIEW_DAY, 1, INK_VIEW_NOW ) )->toBeTrue()
		->and( MembershipView::isSoon( INK_VIEW_NOW + 8 * INK_VIEW_DAY, 1, INK_VIEW_NOW ) )->toBeFalse();
} );

test( 'an unknown term length uses the longer window', function (): void {
	expect( MembershipView::soonDays( null ) )->toBe( 14 )
		->and( MembershipView::soonDays( 1 ) )->toBe( 7 )
		->and( MembershipView::soonDays( 6 ) )->toBe( 14 )
		->and( MembershipView::soonDays( 12 ) )->toBe( 14 );
} );

test( 'a missing or zero end date is never soon', function (): void {
	expect( MembershipView::isSoon( null, 6, INK_VIEW_NOW ) )->toBeFalse()
		->and( MembershipView::isSoon( 0, 6, INK_VIEW_NOW ) )->toBeFalse();
} );

test( 'an active member inside the window is binnekort', function (): void {
	expect( MembershipView::state( true, true, false, INK_VIEW_NOW + 5 * INK_VIEW_DAY, 6, INK_VIEW_NOW ) )->toBe( 'binnekort' );
} );

test( 'monthsBetween rounds the start-to-end span to whole months', function (): void {
	$start = INK_VIEW_NOW;

	expect( MembershipView::monthsBetween( $start, $start + 31 * INK_VIEW_DAY ) )->toBe( 1 )
		->and( MembershipView::monthsBetween( $start, $start + 183 * INK_VIEW_DAY ) )->toBe( 6 )
		->and( MembershipView::monthsBetween( $start, $start + 365 * INK_VIEW_DAY ) )->toBe( 12 )
		->and( MembershipView::monthsBetween( $start, $start + 3 * INK_VIEW_DAY ) )->toBe( 1 );
} );

test( 'monthsBetween is null for missing or reversed dates', function (): void {
	expect( MembershipView::monthsBetween( null, INK_VIEW_NOW ) )->toBeNull()
		->and( MembershipView::monthsBetween( INK_VIEW_NOW, null ) )->toBeNull()
		->and( MembershipView::monthsBetween( INK_VIEW_NOW, INK_VIEW_NOW ) )->toBeNull()
		->and( MembershipView::monthsBetween( INK_VIEW_NOW + 5, INK_VIEW_NOW ) )->toBeNull();
} );

/**
 * A MembershipDates double with the memberships and INK product ids supplied directly.
 */
function ink_view_dates( array $memberships ): MembershipDates {
	return new class( $memberships ) extends MembershipDates {
		public function __construct( private array $memberships ) {}

		protected function isMembershipsAvailable(): bool {
			return true;
		}

		protected function userMemberships( int $user_id ): array {
			return $this->memberships;
		}

		protected function inkProductIds(): array {
			return array( 101 );
		}

		protected function termMonths( object $membership ): ?int {
			// Product 101 stands for the 1-month product; get_product_id() is the last purchase.
			return method_exists( $membership, 'get_product_id' ) && 106 === $membership->get_product_id() ? 6 : ( method_exists( $membership, 'get_product_id' ) ? 1 : null );
		}
	};
}

function ink_view_membership( string $status, ?int $start, ?int $end, array $products = array( 101 ) ): object {
	return new class( $status, $start, $end, $products ) {
		public function __construct( private string $status, private ?int $start, private ?int $end, private array $products ) {}

		public function get_status(): string {
			return $this->status;
		}

		public function get_start_date( string $format = 'mysql' ): mixed {
			return $this->start ?? '';
		}

		public function get_end_date( string $format = 'mysql' ): mixed {
			return $this->end ?? '';
		}

		public function get_plan(): object {
			return new class( $this->products ) {
				public function __construct( private array $products ) {}

				public function get_product_ids(): array {
					return $this->products;
				}
			};
		}
	};
}

test( 'activeTimestampsFor returns the raw start and end of the active INK membership', function (): void {
	$dates = ink_view_dates( array( ink_view_membership( 'active', 100, 200 ) ) );

	expect( $dates->activeTimestampsFor( 7 ) )->toBe( array( 'start' => 100, 'end' => 200, 'term' => null ) );
} );

test( 'activeTimestampsFor is null without an active INK membership', function (): void {
	expect( ink_view_dates( array( ink_view_membership( 'expired', 100, 200 ) ) )->activeTimestampsFor( 7 ) )->toBeNull()
		->and( ink_view_dates( array( ink_view_membership( 'active', 100, 200, array( 999 ) ) ) )->activeTimestampsFor( 7 ) )->toBeNull()
		->and( ink_view_dates( array() )->activeTimestampsFor( 7 ) )->toBeNull();
} );

test( 'activeTimestampsFor keeps a missing date as null', function (): void {
	expect( ink_view_dates( array( ink_view_membership( 'active', 100, null ) ) )->activeTimestampsFor( 7 ) )->toBe( array( 'start' => 100, 'end' => null, 'term' => null ) );
} );

test( 'lastEndedTimestampFor is the latest end among non-active INK memberships', function (): void {
	$dates = ink_view_dates(
		array(
			ink_view_membership( 'expired', 10, 300 ),
			ink_view_membership( 'expired', 10, 500 ),
			ink_view_membership( 'active', 10, 900 ),
			ink_view_membership( 'expired', 10, 700, array( 999 ) ),
		)
	);

	expect( $dates->lastEndedTimestampFor( 7 ) )->toBe( 500 );
} );

test( 'lastEndedTimestampFor is null with nothing ended, a bad user, or no end date', function (): void {
	expect( ink_view_dates( array( ink_view_membership( 'active', 10, 900 ) ) )->lastEndedTimestampFor( 7 ) )->toBeNull()
		->and( ink_view_dates( array( ink_view_membership( 'expired', 10, 500 ) ) )->lastEndedTimestampFor( 0 ) )->toBeNull()
		->and( ink_view_dates( array( ink_view_membership( 'expired', 10, null ) ) )->lastEndedTimestampFor( 7 ) )->toBeNull();
} );

/**
 * Ruling D9 (2026-12-05): the window follows the LAST TERM PURCHASED. A member who bought
 * 6 months and then renewed for 1 month spans 7 months, but is a 1-month member: 7 days.
 */
test( 'the binnekort window follows the last purchased term, not the span (ruling D9)', function (): void {
	$end = INK_VIEW_NOW + 10 * INK_VIEW_DAY;

	expect( MembershipView::state( true, true, false, $end, 1, INK_VIEW_NOW ) )->toBe( 'aktief' )
		->and( MembershipView::state( true, true, false, $end, 6, INK_VIEW_NOW ) )->toBe( 'binnekort' );
} );

test( 'activeTimestampsFor carries the last purchased term', function (): void {
	$renewed = new class() {
		public function get_status(): string {
			return 'active';
		}
		public function get_start_date( string $format = 'mysql' ): int {
			return 100;
		}
		public function get_end_date( string $format = 'mysql' ): int {
			return 200;
		}
		public function get_product_id(): int {
			return 101; // The 1-month product bought last.
		}
		public function get_plan(): object {
			return new class() {
				public function get_product_ids(): array {
					return array( 101 );
				}
			};
		}
	};

	expect( ink_view_dates( array( $renewed ) )->activeTimestampsFor( 7 ) )->toBe( array( 'start' => 100, 'end' => 200, 'term' => 1 ) );
} );

test( 'a membership on automatic renewal is never binnekort', function (): void {
	expect( MembershipView::state( true, true, false, INK_VIEW_NOW + 2 * INK_VIEW_DAY, 1, INK_VIEW_NOW, true ) )->toBe( 'aktief' )
		->and( MembershipView::state( true, true, false, INK_VIEW_NOW + 2 * INK_VIEW_DAY, 1, INK_VIEW_NOW, false ) )->toBe( 'binnekort' );
} );

test( 'the reminder lead is the window in days', function (): void {
	expect( MembershipView::leadModifier( MembershipView::SOON_DAYS_SHORT ) )->toBe( '-7 days' )
		->and( MembershipView::leadModifier( MembershipView::SOON_DAYS_LONG ) )->toBe( '-14 days' );
} );

// Owner ruling D48: renewal is offered only within the 3-day grace after the end date.
test( 'renewableAfterLapse is true inside the grace and false after it or without an end date', function (): void {
	$end = 1_000_000;

	expect( \Ink\Entitlement\RecurringBilling::GRACE_SECONDS )->toBe( 3 * 86400 )
		->and( MembershipView::renewableAfterLapse( $end, $end + 86400 ) )->toBeTrue()
		->and( MembershipView::renewableAfterLapse( $end, $end + 3 * 86400 - 1 ) )->toBeTrue()
		->and( MembershipView::renewableAfterLapse( $end, $end + 3 * 86400 ) )->toBeFalse()
		->and( MembershipView::renewableAfterLapse( $end, $end + 30 * 86400 ) )->toBeFalse()
		->and( MembershipView::renewableAfterLapse( null, $end ) )->toBeFalse();
} );

test( 'a lapsed member is Verval (renew) inside the grace and an ordinary non-member (in) after it', function (): void {
	expect( MembershipView::state( true, false, true, null, null, 10, false, true ) )->toBe( MembershipView::STATE_VERVAL )
		->and( MembershipView::state( true, false, true, null, null, 10, false, false ) )->toBe( MembershipView::STATE_IN )
		// A stale "active" flag does not bring back the renewal after the grace either.
		->and( MembershipView::state( true, true, true, null, null, 10, false, false ) )->toBe( MembershipView::STATE_IN );
} );
