<?php
/**
 * Unit tests for placing a work in a competition from Skryf (owner, 2026-12-05): "Plaas" with a
 * competition ticked saves an unpublished entry, for a free profile too, and hands it to the
 * Competitions module through a filter.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Submission;

use Brain\Monkey;
use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Ink\Competitions\EntryLinking;
use Ink\Submission\Api;
use Ink\Submission\SubmissionForm;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'set_transient' )->justReturn( true );
} );

afterEach( function (): void {
	$_POST = array();
	Monkey\tearDown();
} );

/**
 * A form that records redirects and drafts instead of touching WordPress.
 */
function ce_form(): SubmissionForm {
	return new class() extends SubmissionForm {
		/** @var list<string> */
		public array $redirected = array();
		/** @var list<int> */
		public array $drafted = array();

		public bool $canPublishReturn = false;

		protected function atDailyLimit( int $user_id ): bool {
			throw new \RuntimeException( 'A competition entry is never counted against the daily limit.' );
		}

		protected function canPublish( int $user_id ): bool {
			return $this->canPublishReturn;
		}

		protected function formUrl( string $notice = '' ): string {
			return '' === $notice ? '/skryf/' : '/skryf/?ink_skryf=' . $notice;
		}

		protected function redirect( string $url ): void {
			$this->redirected[] = $url;
		}

		protected function keepAsDraft( int $post_id ): void {
			$this->drafted[] = $post_id;
		}

		protected function linkChallenges( int $post_id ): void {
			throw new \RuntimeException( 'A competition entry must not link challenges.' );
		}
	};
}

/**
 * The shared request stubs.
 *
 * @param string $choice The posted competition choice.
 */
function ce_request( string $choice ): void {
	$_POST = array(
		SubmissionForm::NONCE_NAME          => 'nonce',
		SubmissionForm::FIELD_TYPE          => 'gedig',
		SubmissionForm::FIELD_TITLE         => 'Wolke oor die Karoo',
		SubmissionForm::FIELD_BODY          => 'Die wind lees die Karoo',
		SubmissionForm::INTENT_FIELD        => 'plaas',
		SubmissionForm::FIELD_COMPETITIONS  => array( $choice ),
		\Ink\Submission\ChallengeLinking::FIELD => array( 5 ),
	);

	Functions\when( 'get_current_user_id' )->justReturn( 7 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );
	Functions\when( 'sanitize_key' )->returnArg( 1 );
	Functions\when( 'wp_kses' )->returnArg( 1 );
	Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
	Functions\when( 'is_wp_error' )->alias( static fn ( $thing ): bool => $thing instanceof \WP_Error );
	Functions\when( 'home_url' )->alias( static fn ( string $path = '' ): string => $path );
	Functions\when( 'add_query_arg' )->alias( static fn ( array $args, string $url ): string => $url . '?' . http_build_query( $args ) );
	Filters\expectApplied( 'ink/skryf_open_competitions' )->andReturn(
		array(
			array( 'id' => 10, 'title' => 'INK 2027', 'waarde' => '10:1', 'naam' => 'Gedigte', 'tipe' => 'gedig' ),
			array( 'id' => 10, 'title' => 'INK 2027', 'waarde' => '10:3', 'naam' => 'Kortverhale', 'tipe' => 'storie' ),
		)
	);
}

test( 'the field and filter names are the ones Competitions owns', function (): void {
	expect( SubmissionForm::FIELD_COMPETITIONS )->toBe( EntryLinking::FIELD )
		->and( SubmissionForm::ENTER_FILTER )->toBe( EntryLinking::ENTER_FILTER );
} );

test( 'a choice is cleaned to digits and a colon, and must be offered for the type', function (): void {
	$offered = array( array( 'waarde' => '10:1', 'tipe' => 'gedig' ), array( 'waarde' => '11:0', 'tipe' => '' ) );

	expect( SubmissionForm::cleanChoice( ' 10:1 ' ) )->toBe( '10:1' )
		->and( SubmissionForm::cleanChoice( '10;drop' ) )->toBe( '' )
		->and( SubmissionForm::isOfferedChoice( '10:1', 'gedig', $offered ) )->toBeTrue()
		->and( SubmissionForm::isOfferedChoice( '10:1', 'storie', $offered ) )->toBeFalse()
		->and( SubmissionForm::isOfferedChoice( '11', 'storie', $offered ) )->toBeTrue()
		->and( SubmissionForm::isOfferedChoice( '12:1', 'gedig', $offered ) )->toBeFalse();
} );

test( 'the offer keeps well-formed choices with their display strings', function (): void {
	$rows = Api::cleanChoices(
		array(
			array( 'id' => 10, 'title' => 'INK', 'waarde' => '10:1', 'naam' => 'Gedigte', 'tipe' => 'gedig', 'fooi_teks' => 'R40', 'sluit_teks' => '31 Mei 2027' ),
			array( 'id' => 11, 'title' => 'Ou vorm' ),
			array( 'id' => 0, 'title' => 'Stukkend' ),
			'rommel',
		)
	);

	expect( $rows )->toHaveCount( 2 )
		->and( $rows[0]['fooi_teks'] )->toBe( 'R40' )
		->and( $rows[1]['waarde'] )->toBe( '11:0' )
		->and( $rows[1]['naam'] )->toBe( 'Ou vorm' );
} );

test( 'Plaas with a competition saves an unpublished entry for a non-member and goes to the basket confirmation', function (): void {
	ce_request( '10:1' );

	Functions\expect( 'wp_insert_post' )
		->once()
		->with( \Mockery::on( static fn ( $arr ): bool => SubmissionForm::ENTRY_STATUS === $arr['post_status'] ), true )
		->andReturn( 123 );
	Filters\expectApplied( SubmissionForm::ENTER_FILTER )->once()->with( false, 123, '10:1' )->andReturn( true );

	$form = ce_form();
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/?ink_skryf=mandjie&id=123' ) )
		->and( $form->drafted )->toBe( array() );
} );

test( 'a refused entry is kept as a konsep and the writer is told', function (): void {
	ce_request( '10:1' );

	Functions\when( 'wp_insert_post' )->justReturn( 124 );
	Filters\expectApplied( SubmissionForm::ENTER_FILTER )->once()->andReturn( false );

	$form = ce_form();
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/?ink_skryf=' . SubmissionForm::NOTICE_ENTRY_FAILED ) )
		->and( $form->drafted )->toBe( array( 124 ) );
} );

test( 'a refused entry carries the reason key and the competition to the form', function (): void {
	ce_request( '10:1' );

	Functions\when( 'wp_insert_post' )->justReturn( 126 );
	Functions\when( 'sanitize_key' )->alias( static fn ( $v ): string => strtolower( (string) $v ) );
	Functions\when( 'add_query_arg' )->alias( static fn ( array $args, string $url ): string => $url . '&' . http_build_query( $args ) );
	Filters\expectApplied( SubmissionForm::ENTER_FILTER )->once()->andReturn( false );
	Filters\expectApplied( SubmissionForm::REFUSAL_FILTER )->once()->with( array(), 126, '10:1' )->andReturn( array( 'rede' => 'gesluit', 'kompetisie' => 10 ) );

	$form = ce_form();
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/?ink_skryf=kompetisie-fout&ink_rede=gesluit&ink_komp=10' ) )
		->and( $form->drafted )->toBe( array( 126 ) );
} );

test( 'a choice that does not fit the type is not an entry: a non-member plaas is still denied', function (): void {
	ce_request( '10:3' ); // Kortverhale, but the work is a gedig.

	Functions\expect( 'wp_insert_post' )
		->once()
		->with( \Mockery::on( static fn ( $arr ): bool => 'draft' === $arr['post_status'] ), true )
		->andReturn( 125 );

	$form = ce_form();
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/?ink_skryf=geen-toegang' ) );
} );

test( 'a refused entry keeps the typed text and the choice for the form it returns to (D61)', function (): void {
	ce_request( '10:1' );

	$store = new \ArrayObject();
	Functions\when( 'set_transient' )->alias(
		static function ( string $key, $value ) use ( $store ): bool {
			$store[ $key ] = $value;

			return true;
		}
	);
	Functions\when( 'wp_insert_post' )->justReturn( 127 );
	Filters\expectApplied( SubmissionForm::ENTER_FILTER )->once()->andReturn( false );

	$form = ce_form();
	$form->handlePost();
	$typed = $store[ \Ink\Submission\TypedText::key( 7 ) ] ?? array();

	expect( $typed['title'] )->toBe( 'Wolke oor die Karoo' )
		->and( $typed['body'] )->toBe( 'Die wind lees die Karoo' )
		->and( $typed['choice'] )->toBe( '10:1' )
		->and( $typed['challenges'] )->toBe( array( 5 ) )
		->and( $typed['edit'] )->toBe( 0 );
} );
