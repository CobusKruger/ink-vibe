<?php
/**
 * Unit tests for the Skryf gating state (boards SkryfUit / SkryfIn / SkryfVerval / SkryfAktief).
 *
 * Target: {@see \Ink\Submission\AccessState}. Pure PHP, no WordPress.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Submission;

use Ink\Submission\AccessState;

test( 'a logged-out viewer is uit, whatever the other flags say', function (): void {
	expect( AccessState::resolve( false, false, false ) )->toBe( AccessState::UIT );
	expect( AccessState::resolve( false, true, true ) )->toBe( AccessState::UIT );
} );

test( 'a signed-in viewer who may publish is aktief, even with an older lapsed membership', function (): void {
	expect( AccessState::resolve( true, true, false ) )->toBe( AccessState::AKTIEF );
	expect( AccessState::resolve( true, true, true ) )->toBe( AccessState::AKTIEF );
} );

test( 'a signed-in viewer without access is verval when lapsed, else geen', function (): void {
	expect( AccessState::resolve( true, false, true ) )->toBe( AccessState::VERVAL );
	expect( AccessState::resolve( true, false, false ) )->toBe( AccessState::GEEN );
} );
