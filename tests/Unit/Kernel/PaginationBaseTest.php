<?php
/**
 * Unit tests for the Afrikaans pagination base (owner ruling D52).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

use Ink\Kernel\PaginationBase;

test( 'an old /page/N/ address goes to /bladsy/N/', function (): void {
	expect( PaginationBase::target( '/ontdek/page/3/' ) )->toBe( '/ontdek/bladsy/3/' )
		->and( PaginationBase::target( '/page/2' ) )->toBe( '/bladsy/2/' )
		->and( PaginationBase::target( '/ontdek/bladsy/3/' ) )->toBeNull()
		->and( PaginationBase::target( '/ontdek/' ) )->toBeNull()
		->and( PaginationBase::target( '/page/abc/' ) )->toBeNull();
} );
