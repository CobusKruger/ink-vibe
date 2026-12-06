<?php
/**
 * Unit tests for the daily publishing limit (owner ruling 2026-12-06).
 *
 * Target: {@see \Ink\Submission\DailyLimit}: three non-competition works per member per SAST day,
 * competition entries excluded, moderators exempt.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Submission;

use Ink\Competitions\EntryLinking;
use Ink\Submission\DailyLimit;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

/**
 * An instant given in SAST wall-clock time.
 */
function dl_sast( string $when ): \DateTimeImmutable {
	return new \DateTimeImmutable( $when, new \DateTimeZone( 'Africa/Johannesburg' ) );
}

test( 'the limit is one constant: three a day', function (): void {
	expect( DailyLimit::MAX_PER_DAY )->toBe( 3 )
		->and( DailyLimit::allows( 0 ) )->toBeTrue()
		->and( DailyLimit::allows( 2 ) )->toBeTrue()
		->and( DailyLimit::allows( 3 ) )->toBeFalse()
		->and( DailyLimit::allows( 4 ) )->toBeFalse();
} );

test( 'the competition taxonomy literal matches the Competitions module', function (): void {
	expect( DailyLimit::COMPETITION_TAXONOMY )->toBe( EntryLinking::TAXONOMY );
} );

test( 'the day is the SAST day: 23:59 and 00:01 SAST fall on different days', function (): void {
	// 2026-12-06 SAST runs 2026-12-05 22:00:00 UTC to 2026-12-06 21:59:59 UTC.
	expect( DailyLimit::dayWindowGmt( dl_sast( '2026-12-06 12:00:00' ) ) )->toBe( array( 'start' => '2026-12-05 22:00:00', 'end' => '2026-12-06 21:59:59' ) );

	$late  = dl_sast( '2026-12-06 23:59:00' );
	$early = dl_sast( '2026-12-07 00:01:00' );

	// A work published at 23:59 SAST (21:59 UTC) counts on 6 Dec, not on 7 Dec.
	expect( DailyLimit::isOnSastDay( '2026-12-06 21:59:00', $late ) )->toBeTrue()
		->and( DailyLimit::isOnSastDay( '2026-12-06 21:59:00', $early ) )->toBeFalse()
		// A work published at 00:01 SAST on 7 Dec (22:01 UTC on 6 Dec) is the next day.
		->and( DailyLimit::isOnSastDay( '2026-12-06 22:01:00', $early ) )->toBeTrue()
		->and( DailyLimit::isOnSastDay( '2026-12-06 22:01:00', $late ) )->toBeFalse()
		// The UTC date is not the SAST date: 22:00 UTC is already midnight SAST.
		->and( DailyLimit::isOnSastDay( '2026-12-06 22:00:00', $early ) )->toBeTrue()
		->and( DailyLimit::isOnSastDay( '2026-12-06 21:59:59', $early ) )->toBeFalse();
} );

test( 'the count query reads today\'s SAST window, published non-competition works only', function (): void {
	$seen = null;

	Functions\when( 'get_posts' )->alias(
		static function ( array $args ) use ( &$seen ): array {
			$seen = $args;

			return array( 1, 2 );
		}
	);

	expect( DailyLimit::publishedToday( 7, dl_sast( '2026-12-06 23:59:00' ) ) )->toBe( 2 )
		->and( $seen['post_status'] )->toBe( 'publish' )
		->and( $seen['author'] )->toBe( 7 )
		->and( $seen['post_type'] )->toBe( array( 'gedig', 'storie', 'artikel' ) )
		->and( $seen['tax_query'][0] )->toBe( array( 'taxonomy' => EntryLinking::TAXONOMY, 'operator' => 'NOT EXISTS' ) )
		->and( $seen['date_query'][0]['column'] )->toBe( 'post_date_gmt' )
		->and( $seen['date_query'][0]['after'] )->toBe( '2026-12-05 22:00:00' )
		->and( $seen['date_query'][0]['before'] )->toBe( '2026-12-06 21:59:59' );
} );

test( 'reached is true at three, false below, and never for a moderator', function (): void {
	Functions\when( 'user_can' )->alias( static fn ( int $id, string $cap ): bool => 99 === $id && 'edit_others_posts' === $cap );

	Functions\when( 'get_posts' )->justReturn( array( 1, 2, 3 ) );
	expect( DailyLimit::reached( 7, dl_sast( '2026-12-06 12:00:00' ) ) )->toBeTrue()
		->and( DailyLimit::reached( 99, dl_sast( '2026-12-06 12:00:00' ) ) )->toBeFalse()
		->and( DailyLimit::reached( 0, dl_sast( '2026-12-06 12:00:00' ) ) )->toBeFalse();

	Functions\when( 'get_posts' )->justReturn( array( 1, 2 ) );
	expect( DailyLimit::reached( 7, dl_sast( '2026-12-06 12:00:00' ) ) )->toBeFalse();
} );
