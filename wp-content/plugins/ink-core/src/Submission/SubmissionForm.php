<?php
/**
 * The custom front-end submission form handler (the Skryf flow) — Story 6.1.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Submission;

use Ink\Content\FieldSets;
use Ink\Content\PostTypes;
use Ink\Entitlement\Api as EntitlementApi;
use Ink\Kernel\SkryfEdit;
use WP_Error;

defined( 'ABSPATH' ) || exit;

/**
 * Owns the custom Skryf submission write path (FR-16), replacing the legacy
 * Youzify front-end editor.
 *
 * A logged-in skrywer picks a bydrae type (gedig / storie / artikel), enters a
 * title and body, and submits; this collaborator validates the input and creates
 * the bydrae of the chosen CPT, authored by that user. Per the Epic-6 build-order
 * the bydrae is saved as a **konsep (draft)** here — saving a draft is never
 * entitlement-gated (FR-23); the *plaas* (publish) path and the lidmaatskap
 * entitlement gate land in Stories 6.7 and 6.8.
 *
 * Authorisation is INK's own, not WordPress's editor caps: the `ink_content`
 * capability family is granted only to administrator / editor (Story 3.3), so a
 * skrywer (gratis or paid lid) holds none of it — front-end submission is
 * authorised by "logged in + nonce" for a draft, and (from 6.8) by active
 * lidmaatskap for a publish. The handler therefore creates the post directly via
 * {@see wp_insert_post()} after its OWN checks, rather than relying on
 * `current_user_can( 'create_ink_contents' )`.
 *
 * THE conflation rule (AD-1): this carries ZERO reference to `Ink\Tiers` — the
 * writer Gradering (`ink_writer_tier`) never gates submission. The write seam is
 * the sanctioned logged-in `admin-post` path, mirroring {@see \Ink\Accounts\Onboarding}:
 * nonce-verified, raw `$_POST` guarded inline with `is_scalar()` before any
 * sanitiser, then a safe redirect.
 *
 * @package Ink\Core
 */
class SubmissionForm {

	/**
	 * What the member typed in the request being handled (D61); empty until {@see handlePost()} reads it.
	 *
	 * @var array<string, mixed>
	 */
	private array $typed = array();

	/**
	 * Nonce action + field name for the Skryf write round-trip.
	 */
	public const NONCE_ACTION = 'ink_submission_plaas';
	public const NONCE_NAME   = 'ink_submission_nonce';

	/**
	 * The logged-in `admin-post` action the Skryf form posts to.
	 */
	public const POST_ACTION = 'ink_submission_plaas';

	/**
	 * Form field names (single source for handler + theme bridge).
	 */
	public const FIELD_TYPE  = 'ink_submission_type';
	public const FIELD_TITLE = 'ink_submission_title';
	public const FIELD_BODY  = 'ink_submission_body';

	/**
	 * The optional gedig dedication field (ignored for storie and artikel).
	 */
	public const FIELD_DEDICATION = 'ink_submission_toewyding';

	/**
	 * The intent field + its two values: save a konsep vs plaas (publish).
	 */
	public const INTENT_FIELD   = 'ink_submission_intent';
	public const INTENT_DRAFT   = 'konsep';
	public const INTENT_PUBLISH = 'plaas';
	public const INTENT_BASKET  = 'mandjie';

	/**
	 * The Skryf field naming the competition (and category) a work is entered in: one choice,
	 * `<kompetisie id>:<slot>` (board SkryfInKompetisie). The same literal as
	 * `Ink\Competitions\EntryLinking::FIELD`, which owns it: Submission may not depend on
	 * Competitions, so the entry is handed over through {@see self::ENTER_FILTER}.
	 */
	public const FIELD_COMPETITIONS = 'ink_submission_kompetisies';

	/**
	 * The filter that puts a placed work in a competition's basket; Competitions answers it
	 * (`Ink\Competitions\EntryLinking::ENTER_FILTER`, the same literal).
	 */
	public const ENTER_FILTER = 'ink/skryf_enter_competition';

	/**
	 * Why an entry was refused, and the sentence for it (the same literals as
	 * `Ink\Competitions\EntryLinking::REFUSAL_FILTER` and `::REFUSAL_TEXT_FILTER`; board SkryfKompetisieFout).
	 * The redirect carries only the reason key and the competition id.
	 */
	public const REFUSAL_FILTER      = 'ink/skryf_enter_refusal';
	public const REFUSAL_TEXT_FILTER = 'ink/skryf_enter_refusal_text';
	public const REFUSAL_ARG         = 'ink_rede';
	public const REFUSAL_COMP_ARG    = 'ink_komp';

	/**
	 * The status of a competition entry (owner, 2026-12-05): never published, since the rules
	 * ask for unpublished work judged anonymously. `Ink\Competitions\Entries::STATUS`.
	 */
	public const ENTRY_STATUS = 'pending';

	/**
	 * Edit mode (owner ruling D12, 2026-12-05): the hidden field naming the work being edited, its
	 * per-work nonce, and the notices of an edit.
	 */
	public const FIELD_EDIT         = 'ink_submission_wysig';
	public const EDIT_NONCE_NAME    = 'ink_submission_wysig_nonce';
	public const EDIT_NONCE_ACTION  = 'ink_submission_wysig';
	public const NOTICE_EDIT_SAVED  = 'gewysig';
	public const NOTICE_EDIT_DENIED = 'wysig-geen-toegang';

	/**
	 * The post meta that marks a competition entry, and the one that marks it paid
	 * (`Ink\Competitions\Entries::META_KOMPETISIE` / `META_BETAAL`, the same literals; Submission
	 * may not depend on Competitions, a test pins that they match).
	 */
	public const ENTRY_META      = 'ink_inskrywing_kompetisie';
	public const ENTRY_PAID_META = 'ink_inskrywing_betaal';

	/**
	 * The Skryf notice after a competition entry could not be placed; the work is kept as a konsep.
	 */
	public const NOTICE_ENTRY_FAILED = 'kompetisie-fout';

	/**
	 * The Skryf state after a work went into the basket (board SkryfBevestig).
	 */
	public const NOTICE_IN_BASKET = 'mandjie';

	/**
	 * Register the Skryf hooks. Invoked once from {@see Module::register()}.
	 *
	 * Logged-in `admin-post` only (no `nopriv`) — an anonymous visitor cannot
	 * reach the write path (AD-7 sanctions `admin-post` for a write of this size).
	 */
	public function register(): void {
		add_action( 'admin_post_' . self::POST_ACTION, array( $this, 'handlePost' ) );
	}

	/**
	 * The bydrae CPTs a skrywer may submit through the Skryf form.
	 *
	 * The three user-facing bydrae types. `skryfwerk` is deliberately EXCLUDED —
	 * it is the migration holding bucket (afrikaans-terms.md / project-context §3),
	 * not a type a member chooses; a tampered `skryfwerk` (or any other) value is
	 * rejected by {@see buildPost()}.
	 *
	 * @return list<string>
	 */
	public static function submittableTypes(): array {
		return array( PostTypes::GEDIG, PostTypes::STORIE, PostTypes::ARTIKEL );
	}

	/**
	 * The nonce action (test/template surface).
	 */
	public static function nonceAction(): string {
		return self::NONCE_ACTION;
	}

	/**
	 * The nonce field name (test/template surface).
	 */
	public static function nonceName(): string {
		return self::NONCE_NAME;
	}

	/**
	 * The `admin-post` action the Skryf form targets (test/template surface).
	 */
	public static function postAction(): string {
		return self::POST_ACTION;
	}

	/**
	 * Map a submit intent to a post status (Story 6.7).
	 *
	 * `plaas` publishes; anything else (incl. the missing/`konsep` case) is the
	 * fail-safe ungated draft.
	 *
	 * @param string $intent The submitted intent value.
	 * @return string `publish` or `draft`.
	 */
	public static function statusForIntent( string $intent ): string {
		return self::INTENT_PUBLISH === $intent ? 'publish' : 'draft';
	}

	/**
	 * Validate the submitted fields and build the bydrae `wp_insert_post` array.
	 *
	 * Pure, fail-safe, type-aware validation (no WordPress state): the type must be
	 * one of {@see submittableTypes()} (an unknown / tampered type — including the
	 * non-submittable `skryfwerk` bucket — is rejected), and both title and body
	 * must be non-empty after trimming. On any failure a {@see WP_Error} is
	 * returned and NO post is created (the caller returns the skrywer to the form
	 * rather than silently dropping their work).
	 *
	 * @param string $type      The chosen bydrae CPT slug (already sanitised).
	 * @param string $title     The bydrae title (already sanitised).
	 * @param string $body      The bydrae body (already sanitised).
	 * @param int    $author_id The submitting skrywer's user id.
	 * @param string $status    The post status (`draft` for a konsep, `publish` for plaas).
	 * @param string $dedication The optional dedication; kept only for a gedig, as `meta_input`.
	 * @return array<string, mixed>|WP_Error The `wp_insert_post` args, or an error.
	 */
	public function buildPost( string $type, string $title, string $body, int $author_id, string $status = 'draft', string $dedication = '' ) {
		if ( ! in_array( $type, self::submittableTypes(), true ) ) {
			return new WP_Error( 'ink_submission_invalid_type', 'Onbekende bydrae-tipe.' );
		}

		if ( '' === trim( $title ) ) {
			return new WP_Error( 'ink_submission_missing_title', 'Titel ontbreek.' );
		}

		if ( '' === trim( $body ) ) {
			return new WP_Error( 'ink_submission_missing_body', 'Inhoud ontbreek.' );
		}

		$postarr = array(
			'post_type'    => $type,
			'post_title'   => $title,
			'post_content' => $body,
			'post_status'  => $status,
			'post_author'  => $author_id,
		);

		if ( PostTypes::GEDIG === $type && '' !== trim( $dedication ) ) {
			$dedication = FieldSets::sanitizeToewyding( $dedication );

			if ( '' !== $dedication ) {
				$postarr['meta_input'] = array( FieldSets::GEDIG_TOEWYDING => $dedication );
			}
		}

		return $postarr;
	}

	/**
	 * Handle the nonce-protected Skryf POST (logged-in only).
	 *
	 * Sanctioned path: logged-in guard → nonce verify → inline `is_scalar` guards +
	 * `wp_unslash` + sanitise → {@see buildDraft()} → {@see wp_insert_post()} →
	 * safe redirect. Every failure degrades gracefully (returns the skrywer to the
	 * form); no raw superglobal reaches a sanitiser un-guarded.
	 */
	public function handlePost(): void {
		$user_id = get_current_user_id();

		if ( 0 === $user_id ) {
			$this->redirect( $this->formUrl() );
			return;
		}

		if ( ! isset( $_POST[ self::NONCE_NAME ] ) || ! is_scalar( $_POST[ self::NONCE_NAME ] ) ) {
			$this->redirect( $this->formUrl() );
			return;
		}

		$nonce = sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) );

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			$this->redirect( $this->formUrl() );
			return;
		}

		$type = isset( $_POST[ self::FIELD_TYPE ] ) && is_scalar( $_POST[ self::FIELD_TYPE ] )
			? sanitize_key( wp_unslash( $_POST[ self::FIELD_TYPE ] ) )
			: '';

		$title = isset( $_POST[ self::FIELD_TITLE ] ) && is_scalar( $_POST[ self::FIELD_TITLE ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::FIELD_TITLE ] ) )
			: '';

		$body = '';

		if ( isset( $_POST[ self::FIELD_BODY ] ) && is_scalar( $_POST[ self::FIELD_BODY ] ) ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- ProseSanitizer::sanitize() wraps wp_kses() (Story 6.3 strict allowlist); the sniff cannot see through the wrapper.
			$body = ProseSanitizer::sanitize( (string) wp_unslash( $_POST[ self::FIELD_BODY ] ) );
		}

		$dedication = isset( $_POST[ self::FIELD_DEDICATION ] ) && is_scalar( $_POST[ self::FIELD_DEDICATION ] )
			? sanitize_text_field( wp_unslash( $_POST[ self::FIELD_DEDICATION ] ) )
			: '';

		$intent = isset( $_POST[ self::INTENT_FIELD ] ) && is_scalar( $_POST[ self::INTENT_FIELD ] )
			? sanitize_key( wp_unslash( $_POST[ self::INTENT_FIELD ] ) )
			: self::INTENT_DRAFT;

		// Edit mode (owner ruling D12, 2026-12-05): the form carries the id of the work being edited.
		$edit_id = $this->postedEditId();

		// What the member typed, kept for the form they come back to if the save is refused (D61).
		$this->typed = array(
			'edit'       => $edit_id,
			'type'       => $type,
			'title'      => $title,
			'body'       => $body,
			'dedication' => $dedication,
			'image_alt'  => $this->postedImageAlt(),
			'challenges' => $this->postedChallengeIds(),
			'choice'     => $this->competitionChoice(),
		);

		if ( $edit_id > 0 ) {
			$this->handleEdit( $user_id, $edit_id, $type, $title, $body, $dedication, $intent );
			return;
		}

		$status = self::statusForIntent( $intent );

		// A competition entry (owner, 2026-12-05): "Plaas" with a competition chosen puts the work in
		// the writer's basket. It needs only a free profile (worklist ruling), is never published
		// and is never also a challenge entry (board SkryfAktiefKompetisie).
		$choice   = $this->competitionChoice();
		$entering = 'publish' === $status && '' !== $choice && self::isOfferedChoice( $choice, $type, Api::competitionChoices() );

		if ( $entering ) {
			$status = self::ENTRY_STATUS;
		}

		// THE conflation rule (Story 6.8, FR-19): publishing tracks lidmaatskap.
		// A plaas is gated on active entitlement AT THIS MOMENT — never on the
		// writer Gradering. A non-entitled plaas is downgraded to a konsep so the
		// writer's text is preserved, and the denial is shown.
		$denied = false;

		if ( 'publish' === $status && ! $this->canPublish( $user_id ) ) {
			$status = 'draft';
			$denied = true;
		}

		// The daily limit (owner, 2026-12-06): a member publishes at most DailyLimit::MAX_PER_DAY
		// non-competition works per SAST day. Past it the work is kept as a konsep, never lost.
		$limited = false;

		if ( 'publish' === $status && $this->atDailyLimit( $user_id ) ) {
			$status  = 'draft';
			$limited = true;
		}

		$postarr = $this->buildPost( $type, $title, $body, $user_id, $status, $dedication );

		if ( is_wp_error( $postarr ) ) {
			$this->redirectKeepingTyped( $user_id, $this->formUrl( 'fout' ) );
			return;
		}

		$post_id = wp_insert_post( $postarr, true );

		if ( is_wp_error( $post_id ) || 0 === (int) $post_id ) {
			$this->redirectKeepingTyped( $user_id, $this->formUrl( 'fout' ) );
			return;
		}

		$this->attachFeaturedImage( (int) $post_id );
		$this->attachMedia( (int) $post_id );

		if ( $entering ) {
			$this->finishEntry( (int) $post_id, $choice );
			return;
		}

		if ( $denied ) {
			// A denied plaas is NOT a round entry. The text + the writer's own
			// uploaded media are preserved as a konsep, but we do NOT register
			// `uitdagingsrondte` entries for a submission the member is not
			// entitled to publish — challenge linking is reserved for a save the
			// member actually chose (konsep) or a successful publish.
			$this->redirectKeepingTyped( $user_id, $this->formUrl( 'geen-toegang' ) );
			return;
		}

		$this->linkChallenges( (int) $post_id );

		if ( $limited ) {
			$this->redirectKeepingTyped( $user_id, $this->formUrl( DailyLimit::NOTICE ) );
			return;
		}

		if ( 'publish' === $status ) {
			$this->redirect( $this->successUrl( (int) $post_id ) );
			return;
		}

		$this->redirect( $this->formUrl( 'konsep-gestoor' ) );
	}

	/**
	 * The id of the work an edit form posts, or 0 for a new work. Nonce already verified by
	 * {@see handlePost()}.
	 *
	 * @return int
	 */
	protected function postedEditId(): int {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below. the id is absint()-ed and re-checked (own work, own nonce) in handleEdit().
		return isset( $_POST[ self::FIELD_EDIT ] ) && is_scalar( $_POST[ self::FIELD_EDIT ] ) ? absint( wp_unslash( $_POST[ self::FIELD_EDIT ] ) ) : 0;
	}

	/**
	 * Whether the posted per-work edit nonce is valid. Overridable seam for tests.
	 *
	 * @param int $post_id The work being edited.
	 * @return bool
	 */
	protected function editNonceValid( int $post_id ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- this IS the verification.
		if ( ! isset( $_POST[ self::EDIT_NONCE_NAME ] ) || ! is_scalar( $_POST[ self::EDIT_NONCE_NAME ] ) ) {
			return false;
		}

		return false !== wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST[ self::EDIT_NONCE_NAME ] ) ), self::editNonceAction( $post_id ) );
	}

	/**
	 * The per-work nonce action of an edit.
	 *
	 * @param int $post_id The work.
	 * @return string
	 */
	public static function editNonceAction( int $post_id ): string {
		return self::EDIT_NONCE_ACTION . '_' . $post_id;
	}

	/**
	 * What an edit needs to know about a work: its author, type, status and whether it is an
	 * unpaid competition entry. Null when the post is not a bydrae. Overridable seam for tests.
	 *
	 * @param int $post_id The work.
	 * @return array{author:int, type:string, status:string, entry:bool, paid:bool}|null
	 */
	protected function editState( int $post_id ): ?array {
		$post = get_post( $post_id );

		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		return array(
			'author' => (int) $post->post_author,
			'type'   => (string) $post->post_type,
			'status' => (string) $post->post_status,
			'entry'  => (int) get_post_meta( $post_id, self::ENTRY_META, true ) > 0,
			'paid'   => 'ja' === get_post_meta( $post_id, self::ENTRY_PAID_META, true ),
		);
	}

	/**
	 * Whether a writer may edit a work (owner ruling D12): their own, a gedig, storie or artikel,
	 * and a published work, a konsep or an unpaid entry in the competition basket. Never someone
	 * else's work, never a trashed or private one, never an entry that has been paid for. Pure.
	 *
	 * @param array{author:int, type:string, status:string, entry:bool, paid:bool}|null $state   {@see self::editState()}.
	 * @param int                                                                       $user_id The writer.
	 * @return bool
	 */
	public static function mayEdit( ?array $state, int $user_id ): bool {
		if ( null === $state || $user_id <= 0 || $state['author'] !== $user_id ) {
			return false;
		}

		if ( ! in_array( $state['type'], self::submittableTypes(), true ) ) {
			return false;
		}

		if ( 'pending' === $state['status'] ) {
			return $state['entry'] && ! $state['paid'];
		}

		return in_array( $state['status'], array( 'publish', 'draft' ), true );
	}

	/**
	 * The status a work has after an edit. A published work stays published and an unpaid entry stays
	 * in the basket (pending); a konsep stays a konsep unless the writer chose "plaas" and may publish
	 * (the existing gate). Pure.
	 *
	 * @param string $current    The work's status before the edit.
	 * @param string $intent     The submitted intent.
	 * @param bool   $can_publish Whether the writer may publish right now.
	 * @return string
	 */
	public static function statusAfterEdit( string $current, string $intent, bool $can_publish ): string {
		if ( 'publish' === $current || self::ENTRY_STATUS === $current ) {
			return $current;
		}

		return self::INTENT_PUBLISH === $intent && $can_publish ? 'publish' : 'draft';
	}

	/**
	 * Save an edit of one of the writer's own works (owner ruling D12). Own nonce, own work, then the
	 * same fields as a new work. The work's status follows {@see self::statusAfterEdit()}: a published
	 * work stays published (the site has no moderation of edits; the author keeps editing a living
	 * work), an entry stays in the basket, a konsep stays a konsep.
	 *
	 * @param int    $user_id    The writer.
	 * @param int    $post_id    The work.
	 * @param string $type       The posted type.
	 * @param string $title      The posted title.
	 * @param string $body       The posted body (sanitised).
	 * @param string $dedication The posted dedication.
	 * @param string $intent     The posted intent.
	 */
	protected function handleEdit( int $user_id, int $post_id, string $type, string $title, string $body, string $dedication, string $intent ): void {
		if ( ! $this->editNonceValid( $post_id ) ) {
			$this->redirect( $this->formUrl() );
			return;
		}

		$state = $this->editState( $post_id );

		if ( ! self::mayEdit( $state, $user_id ) || null === $state ) {
			$this->redirect( $this->formUrl( self::NOTICE_EDIT_DENIED ) );
			return;
		}

		$was_entry = 'pending' === $state['status'];

		// A work keeps its type (boards SkryfWysig*: "Die tipe kan nie verander word nie"); an entry's
		// competition category was chosen for it.
		$type = $state['type'];

		// "Sit in mandjie" (board SkryfWysigKonsep) only ever enters a competition: without a valid
		// choice it saves the konsep and publishes nothing.
		$basket  = self::INTENT_BASKET === $intent;
		$placing = ( self::INTENT_PUBLISH === $intent || $basket ) && 'draft' === $state['status'];

		// A konsep placed with a competition chosen goes into the basket, as a new work would: a free
		// profile is enough, and it is never published.
		$choice   = $placing ? $this->competitionChoice() : '';
		$entering = $placing && '' !== $choice && self::isOfferedChoice( $choice, $type, Api::competitionChoices() );

		$status = $entering ? self::ENTRY_STATUS : self::statusAfterEdit( $state['status'], $basket ? self::INTENT_DRAFT : $intent, $placing && ! $basket && $this->canPublish( $user_id ) );
		$denied = $placing && ! $basket && ! $entering && 'draft' === $status;

		// The daily limit applies when a konsep is being published for the first time; an edit of a
		// published work, a konsep save and an entry are never blocked or counted.
		$limited = false;

		if ( 'publish' === $status && 'publish' !== $state['status'] && $this->atDailyLimit( $user_id ) ) {
			$status  = 'draft';
			$limited = true;
		}

		$postarr = $this->buildPost( $type, $title, $body, $user_id, $status, '' );

		if ( is_wp_error( $postarr ) ) {
			$this->redirectKeepingTyped( $user_id, SkryfEdit::url( $post_id, 'fout' ) );
			return;
		}

		unset( $postarr['meta_input'], $postarr['post_author'] );
		$postarr['ID'] = $post_id;

		$updated = $this->updatePost( $postarr );

		if ( is_wp_error( $updated ) || 0 === (int) $updated ) {
			$this->redirectKeepingTyped( $user_id, SkryfEdit::url( $post_id, 'fout' ) );
			return;
		}

		$this->saveDedication( $post_id, $type, $dedication );
		$this->attachFeaturedImage( $post_id );
		$this->syncImageAlt( $post_id );
		$this->attachMedia( $post_id );

		if ( ! $was_entry ) {
			$this->syncChallenges( $post_id );
		}

		if ( $entering ) {
			$this->finishEntry( $post_id, $choice );
			return;
		}

		if ( $was_entry ) {
			$this->redirect( $this->basketUrl() );
			return;
		}

		if ( $denied ) {
			$this->redirectKeepingTyped( $user_id, SkryfEdit::url( $post_id, 'geen-toegang' ) );
			return;
		}

		if ( $limited ) {
			$this->redirectKeepingTyped( $user_id, SkryfEdit::url( $post_id, DailyLimit::NOTICE ) );
			return;
		}

		if ( 'publish' === $status && 'publish' !== $state['status'] ) {
			$this->redirect( $this->successUrl( $post_id ) );
			return;
		}

		$this->redirect( 'publish' === $status ? $this->permalink( $post_id ) : SkryfEdit::url( $post_id, self::NOTICE_EDIT_SAVED ) );
	}

	/**
	 * Update the post. Overridable seam for tests.
	 *
	 * @param array<string, mixed> $postarr The `wp_update_post` args.
	 * @return int|WP_Error
	 */
	protected function updatePost( array $postarr ) {
		return wp_update_post( $postarr, true );
	}

	/**
	 * Store or clear the dedication of an edited work: only a gedig keeps one.
	 *
	 * @param int    $post_id    The work.
	 * @param string $type       Its type.
	 * @param string $dedication The posted text.
	 */
	protected function saveDedication( int $post_id, string $type, string $dedication ): void {
		$clean = PostTypes::GEDIG === $type ? FieldSets::sanitizeToewyding( $dedication ) : '';

		if ( '' === $clean ) {
			delete_post_meta( $post_id, FieldSets::GEDIG_TOEWYDING );
			return;
		}

		update_post_meta( $post_id, FieldSets::GEDIG_TOEWYDING, $clean );
	}

	/**
	 * Keep the image's description when the writer edits it without choosing a new image.
	 *
	 * @param int $post_id The work.
	 */
	protected function syncImageAlt( int $post_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below.
		if ( ! isset( $_POST[ FeaturedImage::FIELD_ALT ] ) || ! is_scalar( $_POST[ FeaturedImage::FIELD_ALT ] ) ) {
			return;
		}

		$thumb = (int) get_post_thumbnail_id( $post_id );

		if ( $thumb <= 0 ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- as above.
		$alt = FeaturedImage::sanitizeAlt( (string) wp_unslash( $_POST[ FeaturedImage::FIELD_ALT ] ) );

		update_post_meta( $post_id, FeaturedImage::META_ALT, $alt );
		update_post_meta( $thumb, '_wp_attachment_image_alt', $alt );
	}

	/**
	 * Make an edited work's open challenges match what the writer ticked: a tick that is not linked
	 * yet is linked, an open challenge no longer ticked is unlinked. A closed round stays as it was.
	 * Only when the form offered the ticks (they are disabled for a member who cannot enter one).
	 *
	 * @param int $post_id The work.
	 */
	protected function syncChallenges( int $post_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below.
		if ( ! isset( $_POST[ ChallengeLinking::SYNC_FIELD ] ) ) {
			return;
		}

		$ids = array();

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- each id is absint()-sanitised below; nonce verified in handlePost().
		$raw = isset( $_POST[ ChallengeLinking::FIELD ] ) && is_array( $_POST[ ChallengeLinking::FIELD ] ) ? wp_unslash( $_POST[ ChallengeLinking::FIELD ] ) : array();

		foreach ( (array) $raw as $value ) {
			$ids[] = absint( $value );
		}

		( new ChallengeLinking() )->sync( $post_id, $ids );
	}

	/**
	 * The entry basket's URL (Competitions owns the page; Submission may not depend on it).
	 *
	 * @return string
	 */
	protected function basketUrl(): string {
		return home_url( '/mandjie/' );
	}

	/**
	 * A work's permalink. Overridable seam for tests.
	 *
	 * @param int $post_id The work.
	 * @return string
	 */
	protected function permalink( int $post_id ): string {
		return (string) get_permalink( $post_id );
	}

	/**
	 * Whether the user may publish RIGHT NOW — THE conflation rule (Story 6.8).
	 *
	 * Delegates to the Entitlement facade: active lidmaatskap evaluated against the
	 * SAST end-of-date authority (AD-2), NOT a status flag. It NEVER reads the
	 * writer Gradering (`ink_writer_tier`) — a lapsed Goud writer is denied, because
	 * Gradering does not grant publishing. Overridable seam for tests.
	 *
	 * @param int $user_id The submitting skrywer.
	 * @return bool True only when the user has active lidmaatskap entitlement.
	 */
	protected function canPublish( int $user_id ): bool {
		return EntitlementApi::can_submit( $user_id );
	}

	/**
	 * Whether the writer has used today's publishing allowance ({@see DailyLimit}). Moderators are
	 * exempt. Overridable seam for tests.
	 *
	 * @param int $user_id The submitting skrywer.
	 * @return bool
	 */
	protected function atDailyLimit( int $user_id ): bool {
		return DailyLimit::reached( $user_id );
	}

	/**
	 * The Skryf success-screen URL for a freshly published bydrae (Story 6.7).
	 *
	 * @param int $post_id The published bydrae id.
	 * @return string The local success URL.
	 */
	protected function successUrl( int $post_id ): string {
		return add_query_arg(
			array(
				'ink_skryf' => 'geplaas',
				'id'        => $post_id,
			),
			home_url( '/skryf/' )
		);
	}

	/**
	 * Link the new bydrae to the OPEN uitdagings the skrywer ticked (Story 6.6).
	 *
	 * Reads the `ink_submission_uitdagings[]` checkbox array, coerces each entry to
	 * a positive id, and hands them to {@see ChallengeLinking::link()} (which links
	 * only the open ones). Nonce already verified by {@see handlePost()}.
	 *
	 * @param int $post_id The freshly created bydrae id.
	 */
	protected function linkChallenges( int $post_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below.before this runs.
		if ( ! isset( $_POST[ ChallengeLinking::FIELD ] ) || ! is_array( $_POST[ ChallengeLinking::FIELD ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- each ticked id is absint()-sanitised below; nonce verified in handlePost().
		$raw = wp_unslash( $_POST[ ChallengeLinking::FIELD ] );

		$ids = array();

		foreach ( (array) $raw as $value ) {
			$ids[] = absint( $value );
		}

		( new ChallengeLinking() )->link( $post_id, $ids );
	}

	/**
	 * The competition choice posted with the form, `<id>:<slot>`, or '' for none. Only digits and
	 * one colon survive; whether it is offered is checked separately. Nonce already verified by
	 * {@see handlePost()}.
	 *
	 * @return string
	 */
	protected function competitionChoice(): string {
		$raw = $_POST[ self::FIELD_COMPETITIONS ] ?? ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); reduced to digits and a colon on the next lines.
		$raw = is_array( $raw ) ? reset( $raw ) : $raw;

		return self::cleanChoice( is_scalar( $raw ) ? (string) wp_unslash( (string) $raw ) : '' );
	}

	/**
	 * A posted choice reduced to `<id>:<slot>` or `<id>`, else ''. Pure.
	 *
	 * @param string $raw The posted value.
	 * @return string
	 */
	public static function cleanChoice( string $raw ): string {
		$raw = trim( $raw );

		return 1 === preg_match( '/^[1-9]\d*(:\d+)?$/', $raw ) ? $raw : '';
	}

	/**
	 * Whether a choice is one Skryf offers right now and fits the work's type. Pure; the
	 * Competitions module checks it again when it takes the entry.
	 *
	 * @param string                                  $choice  The choice.
	 * @param string                                  $type    The work's bydrae type.
	 * @param list<array{waarde:string, tipe:string}> $offered {@see Api::competitionChoices()}.
	 * @return bool
	 */
	public static function isOfferedChoice( string $choice, string $type, array $offered ): bool {
		$want = str_contains( $choice, ':' ) ? $choice : $choice . ':0';

		foreach ( $offered as $row ) {
			if ( $want === $row['waarde'] ) {
				return '' === $row['tipe'] || $type === $row['tipe'];
			}
		}

		return false;
	}

	/**
	 * Hand a placed work to the Competitions module and send the writer on: to the basket
	 * confirmation, or, when the entry was refused (closed in the meantime, the cap reached), back to
	 * the form with the work kept as a konsep.
	 *
	 * @param int    $post_id The bydrae, saved as {@see self::ENTRY_STATUS}.
	 * @param string $choice  The choice.
	 */
	protected function finishEntry( int $post_id, string $choice ): void {
		$entered = (bool) apply_filters( self::ENTER_FILTER, false, $post_id, $choice ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD).

		if ( ! $entered ) {
			$this->keepAsDraft( $post_id );

			$reason = apply_filters( self::REFUSAL_FILTER, array(), $post_id, $choice ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD).
			$url    = $this->formUrl( self::NOTICE_ENTRY_FAILED );

			if ( is_array( $reason ) && isset( $reason['rede'], $reason['kompetisie'] ) && is_scalar( $reason['rede'] ) && '' !== (string) $reason['rede'] ) {
				$url = add_query_arg(
					array(
						self::REFUSAL_ARG      => sanitize_key( (string) $reason['rede'] ),
						self::REFUSAL_COMP_ARG => (int) $reason['kompetisie'],
					),
					$url
				);
			}

			$this->redirectKeepingTyped( $this->typedUser(), $url );
			return;
		}

		$this->redirect(
			add_query_arg(
				array(
					'ink_skryf' => self::NOTICE_IN_BASKET,
					'id'        => $post_id,
				),
				home_url( '/skryf/' )
			)
		);
	}

	/**
	 * Turn a refused entry back into a konsep. Overridable seam for tests.
	 *
	 * @param int $post_id The bydrae.
	 */
	protected function keepAsDraft( int $post_id ): void {
		wp_update_post(
			array(
				'ID'          => $post_id,
				'post_status' => 'draft',
			)
		);
	}

	/**
	 * Attach an OPTIONAL featured image to the new bydrae (Story 6.4).
	 *
	 * Bails silently when no usable image was uploaded. Any failure (non-image,
	 * upload error, media-stack error) is non-fatal — the bydrae keeps its text,
	 * just without a thumbnail. The real MIME validation is `media_handle_upload`'s;
	 * the {@see FeaturedImage} checks are a UX pre-gate so we only invoke the media
	 * stack for a plausible image. Nonce is already verified by {@see handlePost()}.
	 *
	 * @param int $post_id The freshly created bydrae id.
	 */
	protected function attachFeaturedImage( int $post_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below.before this runs.
		if ( ! isset( $_FILES[ FeaturedImage::FIELD ] ) || ! is_array( $_FILES[ FeaturedImage::FIELD ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- $_FILES metadata is read through FeaturedImage's is_scalar guards; media_handle_upload performs the authoritative MIME validation.
		$file = wp_unslash( $_FILES[ FeaturedImage::FIELD ] );

		if ( ! FeaturedImage::isPresent( $file ) || ! FeaturedImage::isImage( $file ) ) {
			return;
		}

		$this->ensureMediaStack();

		$attachment_id = $this->mediaHandleUpload( FeaturedImage::FIELD, $post_id );

		if ( is_wp_error( $attachment_id ) || 0 === (int) $attachment_id ) {
			return;
		}

		$this->cropAttachmentTo32( (int) $attachment_id );

		set_post_thumbnail( $post_id, (int) $attachment_id );

		// Alt text ("Beskrywing van die prent"): blank stays blank, rendered as alt="".
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below.before this runs.
		$alt = isset( $_POST[ FeaturedImage::FIELD_ALT ] ) && is_scalar( $_POST[ FeaturedImage::FIELD_ALT ] )
			// phpcs:ignore WordPress.Security.NonceVerification.Missing -- as above.
			? FeaturedImage::sanitizeAlt( (string) wp_unslash( $_POST[ FeaturedImage::FIELD_ALT ] ) )
			: '';

		if ( '' !== $alt ) {
			update_post_meta( $post_id, FeaturedImage::META_ALT, $alt );
			update_post_meta( (int) $attachment_id, '_wp_attachment_image_alt', $alt );
		}
	}

	/**
	 * Crop the uploaded image to 3:2 and scale it down to at most 1200 x 800, in place.
	 *
	 * Non-fatal: any failure leaves the original upload as is. The size check
	 * (1200 x 800 minimum) is deliberately NOT enforced here (open owner decision); to enforce
	 * it, read the size below and bail out with {@see FeaturedImage::meetsMinimum()}.
	 *
	 * @param int $attachment_id The freshly uploaded image attachment.
	 */
	protected function cropAttachmentTo32( int $attachment_id ): void {
		if ( ! function_exists( 'wp_get_image_editor' ) || ! function_exists( 'get_attached_file' ) ) {
			return;
		}

		$path = (string) get_attached_file( $attachment_id );

		if ( '' === $path || ! file_exists( $path ) ) {
			return;
		}

		$editor = wp_get_image_editor( $path );

		if ( is_wp_error( $editor ) ) {
			return;
		}

		$size = $editor->get_size();
		$rect = FeaturedImage::cropRect( (int) ( $size['width'] ?? 0 ), (int) ( $size['height'] ?? 0 ) );

		if ( null === $rect ) {
			return;
		}

		$cropped = $editor->crop( $rect['x'], $rect['y'], $rect['w'], $rect['h'], $rect['out_w'], $rect['out_h'] );

		if ( is_wp_error( $cropped ) ) {
			return;
		}

		$saved = $editor->save( $path );

		if ( is_wp_error( $saved ) ) {
			return;
		}

		if ( function_exists( 'wp_generate_attachment_metadata' ) && function_exists( 'wp_update_attachment_metadata' ) ) {
			wp_update_attachment_metadata( $attachment_id, wp_generate_attachment_metadata( $attachment_id, $path ) );
		}
	}

	/**
	 * Attach an OPTIONAL audio/video file to the new bydrae (Story 6.5).
	 *
	 * Mirrors {@see attachFeaturedImage()}: bails silently when no usable
	 * audio/video file was uploaded; any failure is non-fatal. On success the
	 * uploaded media's attachment id is stored on the bydrae as
	 * {@see MediaAttachment::META_KEY} (not a thumbnail). Nonce already verified.
	 *
	 * @param int $post_id The freshly created bydrae id.
	 */
	protected function attachMedia( int $post_id ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below.before this runs.
		if ( ! isset( $_FILES[ MediaAttachment::FIELD ] ) || ! is_array( $_FILES[ MediaAttachment::FIELD ] ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- $_FILES metadata is read through Upload's is_scalar guards; media_handle_upload performs the authoritative MIME validation.
		$file = wp_unslash( $_FILES[ MediaAttachment::FIELD ] );

		if ( ! Upload::isPresent( $file ) || ! MediaAttachment::isAudioVideo( $file ) ) {
			return;
		}

		$this->ensureMediaStack();

		$attachment_id = $this->mediaHandleUpload( MediaAttachment::FIELD, $post_id );

		if ( is_wp_error( $attachment_id ) || 0 === (int) $attachment_id ) {
			return;
		}

		update_post_meta( $post_id, MediaAttachment::META_KEY, (int) $attachment_id );
	}

	/**
	 * Load the WordPress media-handling includes. Overridable seam for tests.
	 */
	protected function ensureMediaStack(): void {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
	}

	/**
	 * Hand the uploaded file to WordPress media handling. Overridable seam for tests.
	 *
	 * @param string $field   The `$_FILES` field name.
	 * @param int    $post_id The post to attach to.
	 * @return int|\WP_Error The attachment id, or an error.
	 */
	protected function mediaHandleUpload( string $field, int $post_id ) {
		return media_handle_upload( $field, $post_id );
	}

	/**
	 * Redirect back to the form after a refused save, keeping what the member typed for it (D61).
	 * The text goes in a short-lived per-user transient ({@see TypedText}), never in the URL.
	 *
	 * @param int    $user_id The member.
	 * @param string $url     The form URL.
	 */
	protected function redirectKeepingTyped( int $user_id, string $url ): void {
		if ( array() !== $this->typed ) {
			$this->stashTyped( $user_id, $this->typed );
		}

		$this->redirect( $url );
	}

	/**
	 * Keep the typed fields. Overridable seam for tests.
	 *
	 * @param int                  $user_id The member.
	 * @param array<string, mixed> $typed   The fields.
	 */
	protected function stashTyped( int $user_id, array $typed ): void {
		TypedText::stash( $user_id, $typed );
	}

	/**
	 * The member whose request is being handled. Overridable seam for tests.
	 *
	 * @return int
	 */
	protected function typedUser(): int {
		return get_current_user_id();
	}

	/**
	 * The posted image description, sanitised. Nonce already verified by {@see handlePost()}.
	 *
	 * @return string
	 */
	protected function postedImageAlt(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below.
		$raw = $_POST[ FeaturedImage::FIELD_ALT ] ?? '';

		return is_scalar( $raw ) ? sanitize_text_field( wp_unslash( (string) $raw ) ) : '';
	}

	/**
	 * The posted challenge ids. Nonce already verified by {@see handlePost()}.
	 *
	 * @return list<int>
	 */
	protected function postedChallengeIds(): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- nonce verified in handlePost(); sanitised on the lines below.
		$raw = $_POST[ ChallengeLinking::FIELD ] ?? array();
		$ids = array();

		foreach ( is_array( $raw ) ? $raw : array() as $value ) {
			$id = is_scalar( $value ) ? absint( wp_unslash( (string) $value ) ) : 0;

			if ( $id > 0 ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	/**
	 * The Skryf page URL, with an optional notice marker.
	 *
	 * @param string $notice Optional `ink_skryf` notice slug.
	 * @return string The local Skryf URL.
	 */
	protected function formUrl( string $notice = '' ): string {
		$url = home_url( '/skryf/' );

		return '' === $notice ? $url : add_query_arg( 'ink_skryf', $notice, $url );
	}

	/**
	 * Redirect to a local URL and end the request.
	 *
	 * Wrapped as a seam: tests override {@see halt()} to avoid terminating the
	 * test process while still asserting the redirect target.
	 *
	 * @param string $url Target URL.
	 */
	protected function redirect( string $url ): void {
		wp_safe_redirect( $url );
		$this->halt();
	}

	/**
	 * End the request after a redirect. Overridable seam for tests.
	 */
	protected function halt(): void {
		exit;
	}
}
