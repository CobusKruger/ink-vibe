<?php
/**
 * Submission module public facade (reserved).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Submission;

use Ink\Content\FieldSets;
use Ink\Entitlement\Api as EntitlementApi;
use Ink\Entitlement\MembershipStatus;
use Ink\I18n\Terms;
use Ink\Kernel\Scalar;

defined( 'ABSPATH' ) || exit;

/**
 * Submission module facade — the sole public cross-module surface (AD-1).
 *
 * Other code (notably the theme's `ink_foundation_*` bridges) reaches the Skryf
 * workflow ONLY through this facade — never into the handler internals. It hands
 * the theme a flat, escapable view-model so no submission logic lives in a
 * template (three-layer separation).
 *
 * @package Ink\Core
 */
final class Api {

	/**
	 * Filter: `( array $facts, int $post_id )`: what the edit screen of an unpaid competition entry
	 * shows read-only (board SkryfWysigInskrywing): `kompetisie` (name), `afdeling` (category) and
	 * `fooi` (e.g. "R40"). Answered by the Competitions module; empty when nobody answers.
	 *
	 * @var string
	 */
	public const ENTRY_FACTS_FILTER = 'ink/skryf_entry_facts';

	/**
	 * The Skryf form view-model for the page pattern (Story 6.1).
	 *
	 * Supplies only what is DYNAMIC: the submittable bydrae types (slug + the
	 * Afrikaans noun from the {@see Terms} registry) and the form wiring (the
	 * `admin-post` action, nonce action/name, field names). Presentation copy
	 * (headings, button labels, placeholders) stays in the theme pattern as
	 * `ink-foundation` strings — the model carries no markup and no logic.
	 *
	 * Each type carries its `counter_mode` (Story 6.2) so the browser counter can
	 * show lines+words for a gedig and words-only for prose without re-defining the
	 * rule — {@see Counters} / {@see ContentType} remain the single source.
	 *
	 * @return array{post_action:string, nonce_action:string, nonce_name:string, field_type:string, field_title:string, field_body:string, field_dedication:string, field_image:string, field_media:string, field_challenges:string, open_challenges:list<array{id:int, title:string}>, field_competitions:string, field_edit:string, open_competitions:list<array{id:int, title:string, waarde:string, naam:string, tipe:string, fooi_teks:string, sluit_teks:string, woordlimiet:string}>, intent_field:string, intent_draft:string, intent_publish:string, intent_basket:string, types:list<array{slug:string, label:string, counter_mode:string}>}
	 */
	public static function formModel(): array {
		$types = array();

		foreach ( SubmissionForm::submittableTypes() as $slug ) {
			$types[] = array(
				'slug'         => $slug,
				'label'        => Terms::label( $slug ),
				'counter_mode' => ContentType::counterMode( $slug ),
			);
		}

		return array(
			'post_action'        => SubmissionForm::postAction(),
			'nonce_action'       => SubmissionForm::nonceAction(),
			'nonce_name'         => SubmissionForm::nonceName(),
			'field_type'         => SubmissionForm::FIELD_TYPE,
			'field_title'        => SubmissionForm::FIELD_TITLE,
			'field_body'         => SubmissionForm::FIELD_BODY,
			'field_dedication'   => SubmissionForm::FIELD_DEDICATION,
			'field_image'        => FeaturedImage::FIELD,
			'field_image_alt'    => FeaturedImage::FIELD_ALT,
			'field_media'        => MediaAttachment::FIELD,
			'field_challenges'   => ChallengeLinking::FIELD,
			'open_challenges'    => ( new ChallengeLinking() )->openChallenges(),
			'field_competitions' => SubmissionForm::FIELD_COMPETITIONS,
			'field_edit'         => SubmissionForm::FIELD_EDIT,
			'open_competitions'  => self::openCompetitions(),
			'intent_field'       => SubmissionForm::INTENT_FIELD,
			'intent_draft'       => SubmissionForm::INTENT_DRAFT,
			'intent_publish'     => SubmissionForm::INTENT_PUBLISH,
			'intent_basket'      => SubmissionForm::INTENT_BASKET,
			'types'              => $types,
		);
	}

	/**
	 * The open competitions Skryf offers, from the Competitions module through a filter (Submission
	 * does not depend on Competitions): one choice per category (board SkryfInKompetisie), with
	 * `waarde` (`<id>:<slot>`), the category's `naam`, its bydrae `tipe` ('' = any) and the display
	 * strings `fooi_teks` and `sluit_teks`. Anything malformed from a listener is dropped.
	 *
	 * @return list<array{id:int, title:string, waarde:string, naam:string, tipe:string, fooi_teks:string, sluit_teks:string, woordlimiet:string}>
	 */
	public static function competitionChoices(): array {
		$offered = apply_filters( 'ink/skryf_open_competitions', array() ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD).

		return self::cleanChoices( is_array( $offered ) ? $offered : array() );
	}

	/**
	 * The well-formed rows of an offer. Pure.
	 *
	 * @param array<mixed> $offered The filter's value.
	 * @return list<array{id:int, title:string, waarde:string, naam:string, tipe:string, fooi_teks:string, sluit_teks:string, woordlimiet:string}>
	 */
	public static function cleanChoices( array $offered ): array {
		$out = array();

		foreach ( $offered as $row ) {
			if ( ! is_array( $row ) || ! isset( $row['id'], $row['title'] ) || (int) $row['id'] <= 0 ) {
				continue;
			}

			$waarde = SubmissionForm::cleanChoice( Scalar::asString( $row['waarde'] ?? (string) (int) $row['id'] ) );

			if ( '' === $waarde ) {
				continue;
			}

			$text  = static fn ( string $key ): string => isset( $row[ $key ] ) && is_scalar( $row[ $key ] ) ? Scalar::asString( $row[ $key ] ) : '';
			$out[] = array(
				'id'          => (int) $row['id'],
				'title'       => Scalar::asString( $row['title'] ),
				'waarde'      => str_contains( $waarde, ':' ) ? $waarde : $waarde . ':0',
				'naam'        => '' !== $text( 'naam' ) ? $text( 'naam' ) : Scalar::asString( $row['title'] ),
				'tipe'        => $text( 'tipe' ),
				'fooi_teks'   => $text( 'fooi_teks' ),
				'sluit_teks'  => $text( 'sluit_teks' ),
				'woordlimiet' => $text( 'woordlimiet' ),
			);
		}

		return $out;
	}

	/**
	 * The open competitions, for the form model.
	 *
	 * @return list<array{id:int, title:string, waarde:string, naam:string, tipe:string, fooi_teks:string, sluit_teks:string, woordlimiet:string}>
	 */
	private static function openCompetitions(): array {
		return self::competitionChoices();
	}

	/**
	 * The edit-mode view-model for one of the viewer's own works (owner ruling D12, 2026-12-05): what
	 * the Skryf form is prefilled with. Null when the work is not the viewer's, is not a bydrae they
	 * may edit ({@see SubmissionForm::mayEdit()}), or does not exist; the page then shows a notice and
	 * no form.
	 *
	 * @param int $post_id The work (from `/skryf/?wysig=<id>`).
	 * @return array{id:int, type:string, status:string, entry:bool, title:string, body:string, dedication:string, image_url:string, image_alt:string, media_name:string, challenges:list<int>, permalink:string, published_text:string, modified_text:string, entry_facts:array{kompetisie:string, afdeling:string, fooi:string}}|null
	 */
	public static function editModel( int $post_id ): ?array {
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$post    = $post_id > 0 ? get_post( $post_id ) : null;

		if ( ! $post instanceof \WP_Post ) {
			return null;
		}

		$state = array(
			'author' => (int) $post->post_author,
			'type'   => (string) $post->post_type,
			'status' => (string) $post->post_status,
			'entry'  => (int) get_post_meta( $post_id, SubmissionForm::ENTRY_META, true ) > 0,
			'paid'   => 'ja' === get_post_meta( $post_id, SubmissionForm::ENTRY_PAID_META, true ),
		);

		if ( ! SubmissionForm::mayEdit( $state, $user_id ) ) {
			return null;
		}

		$thumb = (int) get_post_thumbnail_id( $post_id );
		$media = (int) get_post_meta( $post_id, MediaAttachment::META_KEY, true );
		$facts = $state['entry'] ? apply_filters( self::ENTRY_FACTS_FILTER, array(), $post_id ) : array(); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD).
		$facts = is_array( $facts ) ? $facts : array();

		return array(
			'id'             => $post_id,
			'type'           => $state['type'],
			'status'         => $state['status'],
			'entry'          => $state['entry'],
			'title'          => (string) $post->post_title,
			'body'           => (string) $post->post_content,
			'dedication'     => Scalar::asString( get_post_meta( $post_id, FieldSets::GEDIG_TOEWYDING, true ) ),
			'image_url'      => $thumb > 0 ? (string) wp_get_attachment_image_url( $thumb, 'thumbnail' ) : '',
			'image_alt'      => Scalar::asString( get_post_meta( $post_id, FeaturedImage::META_ALT, true ) ),
			'media_name'     => $media > 0 ? wp_basename( (string) get_attached_file( $media ) ) : '',
			'challenges'     => ( new ChallengeLinking() )->linkedIds( $post_id ),
			'permalink'      => (string) get_permalink( $post_id ),
			'published_text' => self::dayText( (string) $post->post_date ),
			'modified_text'  => self::dayText( (string) $post->post_modified ),
			'entry_facts'    => array(
				'kompetisie' => Scalar::asString( $facts['kompetisie'] ?? '' ),
				'afdeling'   => Scalar::asString( $facts['afdeling'] ?? '' ),
				'fooi'       => Scalar::asString( $facts['fooi'] ?? '' ),
			),
		);
	}

	/**
	 * What the viewer typed on a Skryf save that was refused (D61), for the form to show again. Taken
	 * once: the stash is deleted as it is read. Empty when there is none for this form.
	 *
	 * @param int $edit The id of the work the form is opened for, 0 for a new work.
	 * @return array{edit:int, type:string, title:string, body:string, dedication:string, image_alt:string, challenges:list<int>, choice:string}|array{}
	 */
	public static function typedText( int $edit ): array {
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		return TypedText::take( $user_id, $edit ) ?? array();
	}

	/**
	 * The type of a work a writer was refused editing, but only when the work is public anyway (a
	 * published gedig, storie or artikel); '' otherwise, so the refusal never reveals what a draft,
	 * a private or a missing work is (board SkryfWysigGeenToegang: same message for "not yours" and
	 * "gone").
	 *
	 * @param int $post_id The work (from `/skryf/?wysig=<id>`).
	 * @return string The type slug, or ''.
	 */
	public static function deniedType( int $post_id ): string {
		$post = $post_id > 0 ? get_post( $post_id ) : null;

		if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status || ! in_array( (string) $post->post_type, SubmissionForm::submittableTypes(), true ) ) {
			return '';
		}

		return (string) $post->post_type;
	}

	/**
	 * A stored date-time as the day, e.g. "14 Nov 2026" (board SkryfWysig). Pure apart from `wp_date`.
	 *
	 * @param string $stored A `post_date` value.
	 * @return string '' when it is not a date.
	 */
	private static function dayText( string $stored ): string {
		$timestamp = strtotime( $stored );

		if ( false === $timestamp || $timestamp <= 0 ) {
			return '';
		}

		$text = function_exists( 'wp_date' ) ? wp_date( 'j M Y', $timestamp ) : false;

		return is_string( $text ) ? $text : gmdate( 'j M Y', $timestamp );
	}

	/**
	 * The success-screen view-model for a freshly published bydrae (Story 6.7).
	 *
	 * Returns the title + Afrikaans type label + permalink for a PUBLISHED bydrae,
	 * so the Skryf pattern can render "Jou [gedig/storie/artikel] is gepubliseer"
	 * with read-and-respond prompts. Returns null for a non-bydrae, a non-published
	 * post, or an invalid id (the pattern then just shows the form).
	 *
	 * @param int $post_id The published bydrae id (from the post-plaas redirect).
	 * @return array{title:string, type_label:string, permalink:string}|null
	 */
	public static function successModel( int $post_id ): ?array {
		if ( $post_id <= 0 ) {
			return null;
		}

		$type = (string) get_post_type( $post_id );

		if ( ! in_array( $type, SubmissionForm::submittableTypes(), true ) ) {
			return null;
		}

		if ( 'publish' !== get_post_status( $post_id ) ) {
			return null;
		}

		// Only the author sees "Jou ... is gepubliseer" — the screen must not be
		// spoofable by passing an arbitrary published bydrae id in the URL.
		if ( (int) get_post_field( 'post_author', $post_id ) !== get_current_user_id() ) {
			return null;
		}

		return array(
			'title'      => (string) get_the_title( $post_id ),
			'type_label' => Terms::label( $type ),
			'permalink'  => (string) get_permalink( $post_id ),
		);
	}

	/**
	 * The Afrikaans publish-denial message (Story 6.8, FR-19).
	 *
	 * Sourced from the Entitlement facade's 4.7 `status_access_denied` message
	 * ("Slegs betaalde lede kan werk plaas. Sien aansluitingsopsies.") — a single
	 * source, never re-authored here. Shown with a link to the lidmaatskap plans
	 * when a non-entitled plaas is denied (the bydrae is preserved as a konsep).
	 *
	 * @return string The access-denied message.
	 */
	public static function denialMessage(): string {
		return EntitlementApi::statusMessage( MembershipStatus::AccessDenied );
	}

	/**
	 * The Skryf gating state for the current viewer ({@see AccessState}): what the page
	 * shows. The publish-time check is unchanged and still decides a plaas.
	 *
	 * @return string One of the AccessState constants.
	 */
	public static function accessState(): string {
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( $user_id <= 0 ) {
			return AccessState::UIT;
		}

		$can_submit = EntitlementApi::can_submit( $user_id );

		return AccessState::resolve( true, $can_submit, ! $can_submit && EntitlementApi::is_renewable_lapse( $user_id ) );
	}
}
