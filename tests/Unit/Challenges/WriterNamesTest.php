<?php
/**
 * Unit tests for {@see \Ink\Challenges\WriterNames}.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Challenges;

use Ink\Challenges\WriterNames;

test( 'other names are split per line or semicolon, trimmed, and never repeated', function (): void {
	expect( WriterNames::parse( "Nicola Brown\n  nicola   brown \nNix; Charles Skeen (Teárlach)\n\n" ) )->toBe( array( 'Nicola Brown', 'Nix', 'Charles Skeen (Teárlach)' ) );
	expect( WriterNames::parse( '' ) )->toBe( array() );
} );
