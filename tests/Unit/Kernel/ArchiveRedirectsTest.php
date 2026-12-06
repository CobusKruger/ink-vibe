<?php
/**
 * Unit tests for the automatic-archive redirects (worklist section 8).
 *
 * Target: {@see \Ink\Kernel\ArchiveRedirects::target()} (the pure decision).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Kernel;

use Ink\Kernel\ArchiveRedirects;

test( 'the three work-type archives redirect to Ontdek filtered by type', function (): void {
	foreach ( array( 'gedig', 'storie', 'artikel' ) as $type ) {
		expect( ArchiveRedirects::target( $type, '', false, '', false, $type ) )->toBe( '/ontdek/?werke_tipe=' . $type );
	}
} );

test( 'a search redirects to Ontdek with the terms passed through, url-encoded', function (): void {
	expect( ArchiveRedirects::target( '', '', true, 'ou huis', false, '' ) )->toBe( '/ontdek/?soek=ou%20huis' )
		->and( ArchiveRedirects::target( '', '', true, '  ', false, '' ) )->toBe( '/ontdek/' );
} );

test( 'taxonomy archives redirect to their surface', function (): void {
	expect( ArchiveRedirects::target( '', 'genre', false, '', false, 'genre/poesie' ) )->toBe( '/ontdek/' )
		->and( ArchiveRedirects::target( '', 'uitdagingsrondte', false, '', false, '' ) )->toBe( '/uitdaging/' )
		->and( ArchiveRedirects::target( '', 'vaardigheid', false, '', false, '' ) )->toBe( '/opleiding/' );
} );

test( 'the bare taxonomy bases redirect only when they would 404', function (): void {
	expect( ArchiveRedirects::target( '', '', false, '', true, 'genre' ) )->toBe( '/ontdek/' )
		->and( ArchiveRedirects::target( '', '', false, '', true, 'vaardigheid' ) )->toBe( '/opleiding/' )
		->and( ArchiveRedirects::target( '', '', false, '', true, 'uitdagingsrondte' ) )->toBe( '/uitdaging/' )
		->and( ArchiveRedirects::target( '', '', false, '', false, 'genre' ) )->toBeNull();
} );

test( 'anything else is left alone', function (): void {
	expect( ArchiveRedirects::target( 'uitdaging', '', false, '', false, 'uitdaging' ) )->toBeNull()
		->and( ArchiveRedirects::target( '', '', false, '', true, 'iets-anders' ) )->toBeNull();
} );

test( 'an attachment page goes to the work it belongs to, else home', function (): void {
	expect( ArchiveRedirects::attachmentTarget( 'https://ink.test/gedig/lente/', 'https://ink.test/' ) )->toBe( 'https://ink.test/gedig/lente/' )
		->and( ArchiveRedirects::attachmentTarget( '', 'https://ink.test/' ) )->toBe( 'https://ink.test/' );
} );
