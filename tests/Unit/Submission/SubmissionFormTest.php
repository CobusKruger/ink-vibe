<?php
/**
 * Unit tests for the custom Skryf submission-form handler (Story 6.1, FR-16).
 *
 * Target: {@see \Ink\Submission\SubmissionForm} — the logged-in `admin-post` write
 * path that validates a chosen bydrae type + title + body and creates a draft
 * (konsep) bydrae. These pin the type allowlist (gedig/storie/artikel ONLY —
 * `skryfwerk`, the migration bucket, and any tampered value are rejected), the
 * required-field validation, and the fail-safe handler (a logged-out request or a
 * bad nonce performs NO `wp_insert_post`).
 *
 * Brain Monkey, no WordPress/DB. The pure validation core ({@see buildDraft()}) is
 * tested directly; the effectful {@see handlePost()} mocks the WP globals and uses
 * a test subclass that neuters the redirect's `exit` while still letting flow
 * return — the SubmissionGate precedent.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Submission;

use Ink\Submission\FeaturedImage;
use Ink\Submission\SubmissionForm;
use Ink\Submission\TypedText;
use Brain\Monkey;
use Brain\Monkey\Functions;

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
 * A SubmissionForm whose redirect does not terminate the test process.
 */
function ink_skryf_form(): SubmissionForm {
	return new class() extends SubmissionForm {
		/** @var list<string> */
		public array $redirected = array();

		public bool $canPublishReturn = true;

		public bool $atLimit = false;

		protected function atDailyLimit( int $user_id ): bool {
			return $this->atLimit;
		}

		protected function canPublish( int $user_id ): bool {
			return $this->canPublishReturn;
		}

		protected function formUrl( string $notice = '' ): string {
			return '' === $notice ? '/skryf/' : '/skryf/?ink_skryf=' . $notice;
		}

		protected function successUrl( int $post_id ): string {
			return '/skryf/?ink_skryf=geplaas&id=' . $post_id;
		}

		protected function redirect( string $url ): void {
			$this->redirected[] = $url;
			// No wp_safe_redirect / exit — record the target and let flow return.
		}
	};
}

/**
 * The submittable types are exactly the three user-facing bydrae CPTs — the
 * `skryfwerk` migration bucket is NOT submittable.
 */
test( 'submittableTypes is gedig/storie/artikel and excludes skryfwerk', function (): void {
	expect( SubmissionForm::submittableTypes() )->toBe( array( 'gedig', 'storie', 'artikel' ) );
	expect( SubmissionForm::submittableTypes() )->not->toContain( 'skryfwerk' );
} );

/**
 * The template/test accessors expose the single-source constants.
 */
test( 'accessors expose the nonce + post-action single source', function (): void {
	expect( SubmissionForm::nonceAction() )->toBe( SubmissionForm::NONCE_ACTION );
	expect( SubmissionForm::nonceName() )->toBe( SubmissionForm::NONCE_NAME );
	expect( SubmissionForm::postAction() )->toBe( SubmissionForm::POST_ACTION );
} );

/**
 * A valid submission of each type builds a draft bydrae of the chosen CPT.
 */
test( 'buildPost builds a draft post array for each valid type', function (): void {
	$form = new SubmissionForm();

	foreach ( array( 'gedig', 'storie', 'artikel' ) as $type ) {
		$arr = $form->buildPost( $type, 'My titel', 'Reël een', 7 );

		expect( $arr )->toBeArray();
		expect( $arr['post_type'] )->toBe( $type );
		expect( $arr['post_title'] )->toBe( 'My titel' );
		expect( $arr['post_content'] )->toBe( 'Reël een' );
		expect( $arr['post_status'] )->toBe( 'draft' );
		expect( $arr['post_author'] )->toBe( 7 );
	}
} );

/**
 * buildPost honours an explicit status (Story 6.7 publish path).
 */
test( 'buildPost honours an explicit publish status', function (): void {
	$arr = ( new SubmissionForm() )->buildPost( 'gedig', 'T', 'B', 7, 'publish' );

	expect( $arr )->toBeArray();
	expect( $arr['post_status'] )->toBe( 'publish' );
} );

/**
 * The optional dedication (owner-approved 2026-11-02) travels as meta_input, for a gedig only.
 */
test( 'buildPost keeps a gedig dedication as meta_input and drops it for other types', function (): void {
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );

	$form = new SubmissionForm();

	$gedig = $form->buildPost( 'gedig', 'T', 'B', 7, 'draft', '  vir my ma  ' );
	expect( $gedig['meta_input'] )->toBe( array( 'ink_gedig_toewyding' => 'vir my ma' ) );

	expect( $form->buildPost( 'gedig', 'T', 'B', 7, 'draft', '   ' ) )->not->toHaveKey( 'meta_input' );
	expect( $form->buildPost( 'gedig', 'T', 'B', 7 ) )->not->toHaveKey( 'meta_input' );
	expect( $form->buildPost( 'storie', 'T', 'B', 7, 'draft', 'vir my ma' ) )->not->toHaveKey( 'meta_input' );
	expect( $form->buildPost( 'artikel', 'T', 'B', 7, 'draft', 'vir my ma' ) )->not->toHaveKey( 'meta_input' );
} );

/**
 * statusForIntent maps plaas to publish; anything else is the ungated draft.
 */
test( 'statusForIntent maps plaas to publish and else to draft', function (): void {
	expect( SubmissionForm::statusForIntent( 'plaas' ) )->toBe( 'publish' );
	expect( SubmissionForm::statusForIntent( 'konsep' ) )->toBe( 'draft' );
	expect( SubmissionForm::statusForIntent( '' ) )->toBe( 'draft' );
	expect( SubmissionForm::statusForIntent( 'tamper' ) )->toBe( 'draft' );
} );

/**
 * The migration bucket and any unknown type are rejected — no post array.
 */
test( 'buildPost rejects skryfwerk and unknown types', function (): void {
	$form = new SubmissionForm();

	expect( $form->buildPost( 'skryfwerk', 'T', 'B', 7 ) )->toBeInstanceOf( \WP_Error::class );
	expect( $form->buildPost( 'gibberish', 'T', 'B', 7 ) )->toBeInstanceOf( \WP_Error::class );
	expect( $form->buildPost( '', 'T', 'B', 7 ) )->toBeInstanceOf( \WP_Error::class );
} );

/**
 * Title and body are required — whitespace-only counts as empty.
 */
test( 'buildPost requires a non-empty title and body', function (): void {
	$form = new SubmissionForm();

	expect( $form->buildPost( 'gedig', '', 'B', 7 ) )->toBeInstanceOf( \WP_Error::class );
	expect( $form->buildPost( 'gedig', '   ', 'B', 7 ) )->toBeInstanceOf( \WP_Error::class );
	expect( $form->buildPost( 'gedig', 'T', '', 7 ) )->toBeInstanceOf( \WP_Error::class );
	expect( $form->buildPost( 'gedig', 'T', "  \n ", 7 ) )->toBeInstanceOf( \WP_Error::class );
} );

/**
 * Happy path: a logged-in, nonce-valid submission inserts the draft bydrae.
 */
test( 'handlePost inserts a draft bydrae on a valid submission', function (): void {
	$_POST = array(
		SubmissionForm::NONCE_NAME  => 'nonce123',
		SubmissionForm::FIELD_TYPE  => 'gedig',
		SubmissionForm::FIELD_TITLE => 'My Gedig',
		SubmissionForm::FIELD_BODY  => 'Reël een',
	);

	Functions\when( 'get_current_user_id' )->justReturn( 7 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );
	Functions\when( 'sanitize_key' )->returnArg( 1 );
	Functions\when( 'wp_kses' )->returnArg( 1 );
	Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
	Functions\when( 'is_wp_error' )->alias( static fn( $thing ): bool => $thing instanceof \WP_Error );

	Functions\expect( 'wp_insert_post' )
		->once()
		->with(
			\Mockery::on(
				static fn( $arr ): bool => is_array( $arr )
					&& 'gedig' === $arr['post_type']
					&& 'draft' === $arr['post_status']
					&& 7 === $arr['post_author']
					&& 'My Gedig' === $arr['post_title']
			),
			true
		)
		->andReturn( 123 );

	$form = ink_skryf_form();
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/?ink_skryf=konsep-gestoor' ) );
} );

/**
 * On a `plaas` intent the bydrae is published and the success screen is shown.
 */
test( 'handlePost publishes and redirects to the success screen on plaas', function (): void {
	$_POST = array(
		SubmissionForm::NONCE_NAME    => 'nonce123',
		SubmissionForm::FIELD_TYPE    => 'gedig',
		SubmissionForm::FIELD_TITLE   => 'My Gedig',
		SubmissionForm::FIELD_BODY    => 'Reël een',
		SubmissionForm::INTENT_FIELD  => 'plaas',
	);

	Functions\when( 'get_current_user_id' )->justReturn( 7 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );
	Functions\when( 'sanitize_key' )->returnArg( 1 );
	Functions\when( 'wp_kses' )->returnArg( 1 );
	Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
	Functions\when( 'is_wp_error' )->alias( static fn( $thing ): bool => $thing instanceof \WP_Error );

	Functions\expect( 'wp_insert_post' )
		->once()
		->with(
			\Mockery::on(
				static fn( $arr ): bool => is_array( $arr ) && 'publish' === $arr['post_status'] && 'gedig' === $arr['post_type']
			),
			true
		)
		->andReturn( 123 );

	$form = ink_skryf_form();
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/?ink_skryf=geplaas&id=123' ) );
} );

/**
 * THE conflation rule (Story 6.8): a non-entitled plaas is DENIED — the bydrae is
 * preserved as a konsep (draft, NOT published) and the writer is sent to the
 * denial state. The gate keys on entitlement only; the writer Gradering is never
 * consulted, so a lapsed Goud writer (canPublish=false) is denied just the same.
 */
test( 'handlePost denies a non-entitled plaas, preserving the bydrae as a draft', function (): void {
	$_POST = array(
		SubmissionForm::NONCE_NAME              => 'nonce123',
		SubmissionForm::FIELD_TYPE              => 'gedig',
		SubmissionForm::FIELD_TITLE             => 'My Gedig',
		SubmissionForm::FIELD_BODY              => 'Reël een',
		SubmissionForm::INTENT_FIELD            => 'plaas',
		// A ticked challenge: the denied path must NOT link it (if linkChallenges
		// ran it would hit unmocked get_post_type and fail — so a clean pass proves
		// the round entry is skipped on denial, the review-fix behaviour).
		\Ink\Submission\ChallengeLinking::FIELD => array( 5 ),
	);

	Functions\when( 'get_current_user_id' )->justReturn( 7 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );
	Functions\when( 'sanitize_key' )->returnArg( 1 );
	Functions\when( 'wp_kses' )->returnArg( 1 );
	Functions\when( 'absint' )->alias( static fn( $value ): int => (int) $value );
	Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
	Functions\when( 'is_wp_error' )->alias( static fn( $thing ): bool => $thing instanceof \WP_Error );

	// Despite the plaas intent, the insert must be a DRAFT (text preserved).
	Functions\expect( 'wp_insert_post' )
		->once()
		->with(
			\Mockery::on(
				static fn( $arr ): bool => is_array( $arr ) && 'draft' === $arr['post_status']
			),
			true
		)
		->andReturn( 123 );

	$form                   = ink_skryf_form();
	$form->canPublishReturn = false; // no active lidmaatskap (e.g. lapsed Goud)
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/?ink_skryf=geen-toegang' ) );
} );

/**
 * Fail-safe: a logged-out request never inserts a post.
 */
test( 'handlePost does not insert when logged out', function (): void {
	$_POST = array( SubmissionForm::NONCE_NAME => 'nonce123' );

	Functions\when( 'get_current_user_id' )->justReturn( 0 );
	Functions\expect( 'wp_insert_post' )->never();

	$form = ink_skryf_form();
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/' ) );
} );

/**
 * Fail-safe: a bad nonce never inserts a post.
 */
test( 'handlePost does not insert on a bad nonce', function (): void {
	$_POST = array(
		SubmissionForm::NONCE_NAME  => 'bad',
		SubmissionForm::FIELD_TYPE  => 'gedig',
		SubmissionForm::FIELD_TITLE => 'T',
		SubmissionForm::FIELD_BODY  => 'B',
	);

	Functions\when( 'get_current_user_id' )->justReturn( 7 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );
	Functions\when( 'wp_verify_nonce' )->justReturn( false );
	Functions\expect( 'wp_insert_post' )->never();

	$form = ink_skryf_form();
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/' ) );
} );

/**
 * Edit mode (owner ruling D12, 2026-12-05).
 */
function ink_skryf_edit_form( ?array $state, bool $nonceOk = true ): SubmissionForm {
	return new class( $state, $nonceOk ) extends SubmissionForm {
		/** @var list<string> */
		public array $redirected = array();

		/** @var list<array<string, mixed>> */
		public array $updated = array();

		public bool $canPublishReturn = true;

		public bool $atLimit = false;

		public bool $failUpdate = false;

		protected function atDailyLimit( int $user_id ): bool {
			return $this->atLimit;
		}

		public function __construct( private ?array $state, private bool $nonceOk ) {}

		protected function canPublish( int $user_id ): bool {
			return $this->canPublishReturn;
		}

		protected function editNonceValid( int $post_id ): bool {
			return $this->nonceOk;
		}

		protected function editState( int $post_id ): ?array {
			return $this->state;
		}

		protected function updatePost( array $postarr ) {
			$this->updated[] = $postarr;

			return $this->failUpdate ? new \WP_Error( 'x' ) : (int) $postarr['ID'];
		}

		protected function saveDedication( int $post_id, string $type, string $dedication ): void {}

		protected function syncImageAlt( int $post_id ): void {}

		protected function syncChallenges( int $post_id ): void {}

		protected function formUrl( string $notice = '' ): string {
			return '' === $notice ? '/skryf/' : '/skryf/?ink_skryf=' . $notice;
		}

		protected function successUrl( int $post_id ): string {
			return '/skryf/?ink_skryf=geplaas&id=' . $post_id;
		}

		protected function permalink( int $post_id ): string {
			return '/werk/' . $post_id;
		}

		protected function basketUrl(): string {
			return '/mandjie/';
		}

		protected function keepAsDraft( int $post_id ): void {}

		protected function redirect( string $url ): void {
			$this->redirected[] = $url;
		}
	};
}

/**
 * @return array{author:int, type:string, status:string, entry:bool, paid:bool}
 */
function ink_skryf_state( string $status = 'publish', bool $entry = false, bool $paid = false, int $author = 7, string $type = 'gedig' ): array {
	return array(
		'author' => $author,
		'type'   => $type,
		'status' => $status,
		'entry'  => $entry,
		'paid'   => $paid,
	);
}

function ink_skryf_edit_stub( array $extra = array() ): void {
	$_POST = $extra + array(
		SubmissionForm::NONCE_NAME  => 'nonce123',
		SubmissionForm::FIELD_EDIT  => '55',
		SubmissionForm::FIELD_TYPE  => 'gedig',
		SubmissionForm::FIELD_TITLE => 'Nuwe titel',
		SubmissionForm::FIELD_BODY  => 'Nuwe reël',
	);

	Functions\when( 'get_current_user_id' )->justReturn( 7 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );
	Functions\when( 'sanitize_key' )->returnArg( 1 );
	Functions\when( 'wp_kses' )->returnArg( 1 );
	Functions\when( 'absint' )->alias( static fn( $value ): int => abs( (int) $value ) );
	Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
	Functions\when( 'is_wp_error' )->alias( static fn( $thing ): bool => $thing instanceof \WP_Error );
	Functions\when( 'home_url' )->alias( static fn ( $path = '' ) => 'https://ink.test' . $path );
	Functions\when( 'add_query_arg' )->alias( static fn ( $args, $url ) => $url . '?' . http_build_query( $args ) );
	Functions\expect( 'wp_insert_post' )->never();
}

test( 'mayEdit allows only the writer\'s own gedig, storie or artikel that is published, a konsep or an unpaid entry', function (): void {
	expect( SubmissionForm::mayEdit( ink_skryf_state( 'publish' ), 7 ) )->toBeTrue()
		->and( SubmissionForm::mayEdit( ink_skryf_state( 'draft' ), 7 ) )->toBeTrue()
		->and( SubmissionForm::mayEdit( ink_skryf_state( 'pending', true ), 7 ) )->toBeTrue()
		->and( SubmissionForm::mayEdit( ink_skryf_state( 'pending', true, true ), 7 ) )->toBeFalse()
		->and( SubmissionForm::mayEdit( ink_skryf_state( 'pending', false ), 7 ) )->toBeFalse()
		->and( SubmissionForm::mayEdit( ink_skryf_state( 'publish', false, false, 8 ), 7 ) )->toBeFalse()
		->and( SubmissionForm::mayEdit( ink_skryf_state( 'publish', false, false, 7, 'skryfwerk' ), 7 ) )->toBeFalse()
		->and( SubmissionForm::mayEdit( ink_skryf_state( 'trash' ), 7 ) )->toBeFalse()
		->and( SubmissionForm::mayEdit( ink_skryf_state( 'publish' ), 0 ) )->toBeFalse()
		->and( SubmissionForm::mayEdit( null, 7 ) )->toBeFalse();
} );

test( 'statusAfterEdit keeps a published work published and an entry in the basket; a konsep publishes only on plaas when allowed', function (): void {
	expect( SubmissionForm::statusAfterEdit( 'publish', 'konsep', true ) )->toBe( 'publish' )
		->and( SubmissionForm::statusAfterEdit( 'pending', 'plaas', true ) )->toBe( 'pending' )
		->and( SubmissionForm::statusAfterEdit( 'draft', 'konsep', true ) )->toBe( 'draft' )
		->and( SubmissionForm::statusAfterEdit( 'draft', 'plaas', true ) )->toBe( 'publish' )
		->and( SubmissionForm::statusAfterEdit( 'draft', 'plaas', false ) )->toBe( 'draft' );
} );

test( 'editing a published work updates it in place, keeps it published and sends the writer to it', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'konsep' ) );

	$form = ink_skryf_edit_form( ink_skryf_state( 'publish' ) );
	$form->handlePost();

	expect( $form->updated )->toHaveCount( 1 )
		->and( $form->updated[0]['ID'] )->toBe( 55 )
		->and( $form->updated[0]['post_status'] )->toBe( 'publish' )
		->and( $form->updated[0]['post_title'] )->toBe( 'Nuwe titel' )
		->and( $form->updated[0] )->not->toHaveKey( 'post_author' )
		->and( $form->redirected )->toBe( array( '/werk/55' ) );
} );

test( 'editing a konsep keeps it a konsep and returns to the edit form', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'konsep' ) );

	$form = ink_skryf_edit_form( ink_skryf_state( 'draft' ) );
	$form->handlePost();

	expect( $form->updated[0]['post_status'] )->toBe( 'draft' )
		->and( $form->redirected )->toBe( array( 'https://ink.test/skryf/?wysig=55&ink_skryf=gewysig' ) );
} );

test( 'plaas on a konsep publishes it when allowed and is denied (kept as konsep) when not', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'plaas' ) );
	$form = ink_skryf_edit_form( ink_skryf_state( 'draft' ) );
	$form->handlePost();

	expect( $form->updated[0]['post_status'] )->toBe( 'publish' )
		->and( $form->redirected )->toBe( array( '/skryf/?ink_skryf=geplaas&id=55' ) );

	$denied                   = ink_skryf_edit_form( ink_skryf_state( 'draft' ) );
	$denied->canPublishReturn = false;
	$denied->handlePost();

	expect( $denied->updated[0]['post_status'] )->toBe( 'draft' )
		->and( $denied->redirected )->toBe( array( 'https://ink.test/skryf/?wysig=55&ink_skryf=geen-toegang' ) );
} );

test( 'editing an entry in the basket keeps it pending, keeps its type and returns to the basket', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'plaas', SubmissionForm::FIELD_TYPE => 'artikel' ) );

	$form = ink_skryf_edit_form( ink_skryf_state( 'pending', true ) );
	$form->handlePost();

	expect( $form->updated[0]['post_status'] )->toBe( 'pending' )
		->and( $form->updated[0]['post_type'] )->toBe( 'gedig' )
		->and( $form->redirected )->toBe( array( '/mandjie/' ) );
} );

test( 'an edit of someone else\'s work, a paid entry or without the per-work nonce writes nothing', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'konsep' ) );

	foreach (
		array(
			ink_skryf_edit_form( ink_skryf_state( 'publish', false, false, 8 ) ),
			ink_skryf_edit_form( ink_skryf_state( 'pending', true, true ) ),
			ink_skryf_edit_form( null ),
		) as $form
	) {
		$form->handlePost();

		expect( $form->updated )->toBe( array() )
			->and( $form->redirected )->toBe( array( '/skryf/?ink_skryf=wysig-geen-toegang' ) );
	}

	$no_nonce = ink_skryf_edit_form( ink_skryf_state( 'publish' ), false );
	$no_nonce->handlePost();

	expect( $no_nonce->updated )->toBe( array() )
		->and( $no_nonce->redirected )->toBe( array( '/skryf/' ) );
} );

test( 'an edit never changes the work\'s type (boards SkryfWysig: "Die tipe kan nie verander word nie")', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'konsep', SubmissionForm::FIELD_TYPE => 'storie' ) );

	$form = ink_skryf_edit_form( ink_skryf_state( 'publish' ) );
	$form->handlePost();

	expect( $form->updated[0]['post_type'] )->toBe( 'gedig' );
} );

test( '"Sit in mandjie" on a konsep without a competition saves the konsep and never publishes it', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => SubmissionForm::INTENT_BASKET ) );

	$form = ink_skryf_edit_form( ink_skryf_state( 'draft' ) );
	$form->handlePost();

	expect( SubmissionForm::INTENT_BASKET )->toBe( 'mandjie' )
		->and( $form->updated[0]['post_status'] )->toBe( 'draft' )
		->and( $form->redirected )->toBe( array( 'https://ink.test/skryf/?wysig=55&ink_skryf=gewysig' ) );
} );

function ink_skryf_new_stub( string $intent ): void {
	$_POST = array(
		SubmissionForm::NONCE_NAME   => 'nonce123',
		SubmissionForm::FIELD_TYPE   => 'gedig',
		SubmissionForm::FIELD_TITLE  => 'My Gedig',
		SubmissionForm::FIELD_BODY   => 'Reël een',
		SubmissionForm::INTENT_FIELD => $intent,
	);

	Functions\when( 'get_current_user_id' )->justReturn( 7 );
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );
	Functions\when( 'sanitize_key' )->returnArg( 1 );
	Functions\when( 'wp_kses' )->returnArg( 1 );
	Functions\when( 'wp_verify_nonce' )->justReturn( 1 );
	Functions\when( 'is_wp_error' )->alias( static fn( $thing ): bool => $thing instanceof \WP_Error );
}

test( 'at the daily limit a plaas is kept as a konsep with its text, and the writer sees the daglimiet notice', function (): void {
	ink_skryf_new_stub( 'plaas' );
	Functions\when( 'home_url' )->alias( static fn ( $path = '' ) => 'https://ink.test' . $path );
	Functions\when( 'add_query_arg' )->alias( static fn ( $args, $url ) => $url . '?' . http_build_query( $args ) );

	Functions\expect( 'wp_insert_post' )
		->once()
		->with( \Mockery::on( static fn( $arr ): bool => 'draft' === $arr['post_status'] && 'Reël een' === $arr['post_content'] ), true )
		->andReturn( 123 );

	$form          = ink_skryf_form();
	$form->atLimit = true;
	$form->handlePost();

	expect( $form->redirected )->toBe( array( 'https://ink.test/skryf/?wysig=123&ink_skryf=daglimiet' ) );
} );

test( 'a konsep save is never blocked by the daily limit', function (): void {
	ink_skryf_new_stub( 'konsep' );
	Functions\when( 'wp_insert_post' )->justReturn( 124 );

	$form          = ink_skryf_form();
	$form->atLimit = true;
	$form->handlePost();

	expect( $form->redirected )->toBe( array( '/skryf/?ink_skryf=konsep-gestoor' ) );
} );

test( 'at the daily limit an edit does not publish a konsep, but a published work stays published', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'plaas' ) );
	$form          = ink_skryf_edit_form( ink_skryf_state( 'draft' ) );
	$form->atLimit = true;
	$form->handlePost();

	expect( $form->updated[0]['post_status'] )->toBe( 'draft' )
		->and( $form->updated[0]['post_content'] )->toBe( 'Nuwe reël' )
		->and( $form->redirected )->toBe( array( 'https://ink.test/skryf/?wysig=55&ink_skryf=daglimiet' ) );

	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'konsep' ) );
	$published          = ink_skryf_edit_form( ink_skryf_state( 'publish' ) );
	$published->atLimit = true;
	$published->handlePost();

	expect( $published->updated[0]['post_status'] )->toBe( 'publish' )
		->and( $published->redirected )->toBe( array( '/werk/55' ) );
} );

// --- D61: a refused save keeps what the member typed ---

/**
 * Capture what the handler stashes (the per-user transient) instead of touching WordPress.
 *
 * @return \ArrayObject<string, mixed>
 */
function ink_skryf_stash_spy(): \ArrayObject {
	$store = new \ArrayObject();

	Functions\when( 'set_transient' )->alias(
		static function ( string $key, $value ) use ( $store ): bool {
			$store[ $key ] = $value;

			return true;
		}
	);

	return $store;
}

test( 'a failed edit-save stashes the typed text for the form it returns to, never in the URL', function (): void {
	ink_skryf_edit_stub(
		array(
			SubmissionForm::INTENT_FIELD => 'konsep',
			FeaturedImage::FIELD_ALT     => 'ʼN prent',
			\Ink\Submission\ChallengeLinking::FIELD => array( '5', '0', '9' ),
			SubmissionForm::FIELD_COMPETITIONS         => array( '10:1' ),
		)
	);
	$store = ink_skryf_stash_spy();

	$form             = ink_skryf_edit_form( ink_skryf_state( 'draft' ) );
	$form->failUpdate = true;
	$form->handlePost();

	$typed = $store[ TypedText::key( 7 ) ] ?? array();

	expect( $form->redirected )->toBe( array( 'https://ink.test/skryf/?wysig=55&ink_skryf=fout' ) )
		->and( $typed['edit'] )->toBe( 55 )
		->and( $typed['title'] )->toBe( 'Nuwe titel' )
		->and( $typed['body'] )->toBe( 'Nuwe reël' )
		->and( $typed['image_alt'] )->toBe( 'ʼN prent' )
		->and( $typed['challenges'] )->toBe( array( 5, 9 ) )
		->and( $typed['choice'] )->toBe( '10:1' );
} );

test( 'the daily-limit refusal of an edit keeps the typed text', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'plaas' ) );
	$store         = ink_skryf_stash_spy();
	$form          = ink_skryf_edit_form( ink_skryf_state( 'draft' ) );
	$form->atLimit = true;
	$form->handlePost();

	expect( $store[ TypedText::key( 7 ) ]['body'] )->toBe( 'Nuwe reël' )
		->and( $store[ TypedText::key( 7 ) ]['edit'] )->toBe( 55 );
} );

test( 'the daily-limit refusal of a new work sends the writer to the saved konsep and stashes nothing', function (): void {
	ink_skryf_new_stub( 'plaas' );
	Functions\when( 'home_url' )->alias( static fn ( $path = '' ) => 'https://ink.test' . $path );
	Functions\when( 'add_query_arg' )->alias( static fn ( $args, $url ) => $url . '?' . http_build_query( $args ) );
	Functions\when( 'wp_insert_post' )->justReturn( 123 );
	$store         = ink_skryf_stash_spy();
	$form          = ink_skryf_form();
	$form->atLimit = true;
	$form->handlePost();

	expect( $form->redirected )->toBe( array( 'https://ink.test/skryf/?wysig=123&ink_skryf=daglimiet' ) )
		->and( $store->count() )->toBe( 0 );
} );

test( 'a successful save stashes nothing', function (): void {
	ink_skryf_edit_stub( array( SubmissionForm::INTENT_FIELD => 'konsep' ) );
	$store = ink_skryf_stash_spy();
	$form  = ink_skryf_edit_form( ink_skryf_state( 'draft' ) );
	$form->handlePost();

	expect( $store->count() )->toBe( 0 );
} );

test( 'the stash is taken once, only by the form it belongs to', function (): void {
	$kept    = array();
	$deleted = array();

	Functions\when( 'get_transient' )->alias(
		static function ( string $key ) use ( &$kept ) {
			return $kept[ $key ] ?? false;
		}
	);
	Functions\when( 'delete_transient' )->alias(
		static function ( string $key ) use ( &$deleted ): bool {
			$deleted[] = $key;

			return true;
		}
	);

	$kept[ TypedText::key( 7 ) ] = array(
		'edit'       => 55,
		'type'       => 'gedig',
		'title'      => 'Nuut',
		'body'       => 'Nuwe reël',
		'dedication' => '',
		'image_alt'  => '',
		'challenges' => array( '5', 'x', 0 ),
		'choice'     => '10:1',
	);

	expect( TypedText::take( 7, 0 ) )->toBeNull()
		->and( $deleted )->toBe( array() )
		->and( TypedText::take( 8, 55 ) )->toBeNull();

	$typed = TypedText::take( 7, 55 );

	expect( $typed['body'] )->toBe( 'Nuwe reël' )
		->and( $typed['challenges'] )->toBe( array( 5 ) )
		->and( $deleted )->toBe( array( TypedText::key( 7 ) ) )
		->and( TypedText::normalise( 'rommel' ) )->toBeNull();
} );
