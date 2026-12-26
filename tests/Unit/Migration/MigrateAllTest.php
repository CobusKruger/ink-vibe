<?php
/**
 * Unit tests for the migrate-all orchestrator.
 *
 * Target: {@see \Ink\Migration\MigrateAll}. Process execution and state stubbed; no WordPress.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Migration;

use Ink\Migration\MigrateAll;

/**
 * A MigrateAll whose commands are scripted.
 *
 * @param array<string, array{code:int, stdout:string, stderr:string}> $script  Per-command-prefix results.
 * @param array<string, array<string,string>>                          $state   Pre-existing state.
 */
function orchestrator( array $script, array $state = array() ): object {
	return new class( $script, $state ) extends MigrateAll {
		/** @var list<string> */
		public array $ran = array();
		/** @var array<string, array<string,string>> */
		public array $saved = array();

		public function __construct( private array $script, private array $stored ) {}

		protected function execute( string $command ): array {
			$this->ran[] = $command;
			foreach ( $this->script as $prefix => $result ) {
				if ( str_starts_with( $command, $prefix ) ) {
					return $result;
				}
			}
			return array( 'code' => 0, 'stdout' => "Success: 5 done.\n", 'stderr' => '' );
		}
		public array $data_problems = array();
		protected function dataProblems(): array {
			return $this->data_problems;
		}
		protected function loadState(): array {
			return $this->stored;
		}
		protected function saveState( array $state ): void {
			$this->saved = $state;
			$this->stored = $state;
		}
	};
}

test( 'the pipeline order puts posts before challenges and the redirects last-but-media', function (): void {
	$ids = array_map( static fn ( array $s ): string => $s[0], MigrateAll::steps() );

	expect( array_search( 'library-training', $ids, true ) )->toBeLessThan( array_search( 'posts', $ids, true ) );
	// Hand-sorted posts get their category before the reclassifier reads categories, and so
	// before winners, Gradering history, entry Gradering and counts see the post types.
	expect( array_search( 'link-categories', $ids, true ) )->toBeLessThan( array_search( 'posts', $ids, true ) );
	expect( array_search( 'posts', $ids, true ) )->toBeLessThan( array_search( 'winners', $ids, true ) );
	expect( array_search( 'posts', $ids, true ) )->toBeLessThan( array_search( 'challenges', $ids, true ) );
	expect( array_search( 'challenges', $ids, true ) )->toBeLessThan( array_search( 'challenge-entries', $ids, true ) );
	expect( array_search( 'recount', $ids, true ) )->toBeLessThan( array_search( 'generate-redirects', $ids, true ) );
	expect( end( $ids ) )->toBe( 'verify-media' );
} );

test( 'verdict flags silent and all-zero steps but accepts real work and already-done', function (): void {
	expect( MigrateAll::verdict( 'posts', '' ) )->toBe( MigrateAll::VERDICT_SILENT );
	expect( MigrateAll::verdict( 'challenges', 'Success: 0 geskep, 0 gekoppel.' ) )->toBe( MigrateAll::VERDICT_ALL_ZERO );
	expect( MigrateAll::verdict( 'posts', 'Success: 7 herklassifiseer, 0 oorgeslaan.' ) )->toBe( MigrateAll::VERDICT_OK );
	expect( MigrateAll::verdict( 'posts', 'Success: 0 herklassifiseer (oorgeslaan — reeds gedoen).' ) )->toBe( MigrateAll::VERDICT_OK );
	// Verification steps may legitimately print nothing / zeros.
	expect( MigrateAll::verdict( 'verify-media', '' ) )->toBe( MigrateAll::VERDICT_OK );
	// Counters that print no digits, or only existing pages, are not failures.
	expect( MigrateAll::verdict( 'recount', 'Success: Updated uitdagingsrondte term count.' ) )->toBe( MigrateAll::VERDICT_OK );
	expect( MigrateAll::verdict( 'pages', 'Success: Stelselbladsye: 0 geskep, 11 reeds daar, 0 herstel.' ) )->toBe( MigrateAll::VERDICT_OK );
} );

test( 'the lidmaatskap products exist before any step reads memberships', function (): void {
	$ids = array_map( static fn ( array $s ): string => $s[0], MigrateAll::steps() );

	expect( array_search( 'lidmaatskap-produkte', $ids, true ) )->toBeLessThan( array_search( 'users', $ids, true ) )
		->and( array_search( 'lidmaatskap-produkte', $ids, true ) )->toBeLessThan( array_search( 'verify-subscriptions', $ids, true ) );
} );

test( 'pending skips succeeded steps on resume, and --from restarts at a step', function (): void {
	$state = array( 'sanitise' => array( 'status' => 'ok' ), 'pages' => array( 'status' => 'ok' ), 'lidmaatskap-produkte' => array( 'status' => 'ok' ), 'users' => array( 'status' => 'ok' ), 'tiers' => array( 'status' => 'failed' ) );

	expect( MigrateAll::pending( $state )[0] )->toBe( 'tiers' );
	expect( MigrateAll::pending( $state, 'users' )[0] )->toBe( 'users' );
	expect( MigrateAll::pending( array() )[0] )->toBe( 'sanitise' );
} );

test( 'gradering is derived from the result posts', function (): void {
	$cmds = array_column( array_map( static fn ( array $s ): array => array( 'id' => $s[0], 'cmd' => $s[1] ), MigrateAll::steps() ), 'cmd', 'id' );

	expect( $cmds['tiers'] )->toBe( 'ink derive-tiers' );
} );

test( 'missing migration data stops the run before any step', function (): void {
	$o                = orchestrator( array() );
	$o->data_problems = array( 'Migrasiedata nie gevind nie: /data/writer-accounts.csv' );
	$report           = $o->run();

	expect( $report['failed'] )->toBeTrue();
	expect( $report['lines'] )->toBe( $o->data_problems );
	expect( $o->ran )->toBe( array() );
} );

test( 'a clean run executes every step in order and records them', function (): void {
	$o      = orchestrator( array() );
	$report = $o->run();

	expect( $report['failed'] )->toBeFalse();
	expect( count( $o->ran ) )->toBe( count( MigrateAll::steps() ) );
	expect( $o->ran[4] )->toBe( 'ink derive-tiers' );
	expect( $o->saved['verify-media']['status'] )->toBe( 'ok' );
} );

test( 'it stops at the first failing step and a re-run resumes there', function (): void {
	$o = orchestrator( array( 'ink migrate-posts' => array( 'code' => 1, 'stdout' => '', 'stderr' => 'boom' ) ) );

	$first = $o->run();
	expect( $first['failed'] )->toBeTrue();
	expect( end( $o->ran ) )->toBe( 'ink migrate-posts' );
	expect( $o->saved['posts']['status'] )->toBe( 'failed' );

	$o->ran = array();
	$o2     = orchestrator( array(), $o->saved );
	$o2->run();

	expect( $o2->ran[0] )->toBe( 'ink migrate-posts' ); // earlier steps skipped
} );

test( 'a silent step is flagged but does not stop the run', function (): void {
	$o      = orchestrator( array( 'ink migrate-challenges' => array( 'code' => 0, 'stdout' => '', 'stderr' => '' ) ) );
	$report = $o->run();

	expect( $report['failed'] )->toBeFalse();
	expect( $report['flagged'] )->toBe( 1 );
	expect( $o->saved['challenges']['verdict'] )->toBe( MigrateAll::VERDICT_SILENT );
} );
