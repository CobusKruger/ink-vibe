<?php
/**
 * The Skryf edit-mode URL (owner ruling D12, 2026-12-05).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Kernel;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Kernel\SkryfEdit;
use Ink\Submission\SubmissionForm;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( 'home_url' )->alias( static fn ( $path = '' ) => 'https://ink.test' . $path );
	Functions\when( 'add_query_arg' )->alias( static fn ( $args, $url ) => $url . '?' . http_build_query( $args ) );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

test( 'the edit URL opens the work on /skryf/, never wp-admin', function (): void {
	expect( SkryfEdit::url( 42 ) )->toBe( 'https://ink.test/skryf/?wysig=42' )
		->and( SkryfEdit::url( 42, 'gewysig' ) )->toBe( 'https://ink.test/skryf/?wysig=42&ink_skryf=gewysig' );
} );

test( 'the entry meta keys Skryf reads match the ones Competitions owns', function (): void {
	expect( SubmissionForm::ENTRY_META )->toBe( \Ink\Competitions\Entries::META_KOMPETISIE )
		->and( SubmissionForm::ENTRY_PAID_META )->toBe( \Ink\Competitions\Entries::META_BETAAL );
} );
