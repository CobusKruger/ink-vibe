<?php
/**
 * Competition entries at submission — K2 (`05-kompetisies` §14.3).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Content\PostTypes;
use Ink\Kernel\Sast;

defined( 'ABSPATH' ) || exit;

/**
 * Lets a writer enter an open competition from Skryf.
 *
 * Modelled on `Ink\Submission\ChallengeLinking`, but a competition is not a challenge (owner,
 * 2026-11-09): this class has its OWN taxonomy ({@see self::TAXONOMY}) and term meta, and uses
 * nothing from `CadenceType`, `ChallengeRound` or `WinRecords`. Every challenge count (Gradering,
 * challenge pages, profiles) reads `uitdagingsrondte` by name, so an entry filed here is never
 * one of them.
 *
 * Skryf (module Submission) does not depend on Competitions, so the two meet through two hooks:
 * the filter {@see self::OFFER_FILTER} supplies the choices for the form, and the action
 * {@see self::LINK_ACTION} hands over the ids the writer ticked once the bydrae is saved.
 *
 * Which competitions are offered, and whether one still accepts an entry, is decided by
 * {@see Data::stateOf()} and nothing else: state `open`. The form is never trusted; {@see self::link()}
 * re-checks the window on every submission. A closed competition is not offered, and an entry
 * already linked stays linked (nothing here unlinks).
 *
 * Not `final`: `editions`, `now`, `resolveEntryTerm` and `assign` are overridable
 * seams, as in `ChallengeLinking`, so the orchestration is unit-testable without WordPress.
 *
 * @package Ink\Core
 */
class EntryLinking {

	/**
	 * The Skryf field naming the chosen competition and category, `<id>:<slot>` ({@see self::choices()}).
	 *
	 * Skryf reads the same literal (it may not depend on this module); a test pins that they match.
	 *
	 * @var string
	 */
	public const FIELD = 'ink_submission_kompetisies';

	/**
	 * The taxonomy holding one term per competition. Not `uitdagingsrondte`.
	 *
	 * @var string
	 */
	public const TAXONOMY = 'kompetisie_inskrywing';

	/**
	 * The term meta holding the `kompetisie` post id the term belongs to.
	 *
	 * @var string
	 */
	public const TERM_META = 'ink_kompetisie_post';

	/**
	 * The term-slug prefix; the `kompetisie` post id follows.
	 *
	 * @var string
	 */
	public const SLUG_PREFIX = 'kompetisie-';

	/**
	 * Filter: the open competitions Skryf offers, one row per category ({@see self::offer()}).
	 *
	 * @var string
	 */
	public const OFFER_FILTER = 'ink/skryf_open_competitions';

	/**
	 * Action: `( int $post_id, list<int> $kompetisie_ids )`, fired by Skryf after a bydrae is saved.
	 *
	 * @var string
	 */
	public const LINK_ACTION = 'ink/skryf_link_competitions';

	/**
	 * Filter: `( bool $entered, int $post_id, string $choice )`, applied by Skryf when a writer places
	 * a work in a competition (owner, 2026-12-05). The choice is `<kompetisie id>:<category slot>`
	 * ({@see self::choices()}); the answer says whether the entry is now in the writer's basket.
	 *
	 * @var string
	 */
	public const ENTER_FILTER = 'ink/skryf_enter_competition';

	/**
	 * Filter: `( array{rede:string, kompetisie:int} $reason, int $post_id, string $choice )`, applied by
	 * Skryf after {@see self::ENTER_FILTER} refused an entry: why (board SkryfKompetisieFout). The
	 * reason is a key, never text, so it can travel in the redirect.
	 *
	 * @var string
	 */
	public const REFUSAL_FILTER = 'ink/skryf_enter_refusal';

	/**
	 * Filter: `( string $text, string $rede, int $kompetisie )`: the sentence for a reason key, shown
	 * after "Hierdie inskrywing kon nie gestoor word nie."
	 *
	 * @var string
	 */
	public const REFUSAL_TEXT_FILTER = 'ink/skryf_enter_refusal_text';

	/**
	 * Register the taxonomy and the hooks.
	 */
	public function register(): void {
		add_filter( self::REFUSAL_FILTER, array( $this, 'onRefusal' ), 10, 3 );
		add_filter( self::REFUSAL_TEXT_FILTER, array( $this, 'onRefusalText' ), 10, 3 );
		add_action( 'init', array( $this, 'registerTaxonomy' ), 20 );
		add_filter( self::OFFER_FILTER, array( $this, 'offer' ) );
		add_action( self::LINK_ACTION, array( $this, 'onLink' ), 10, 2 );
		add_filter( self::ENTER_FILTER, array( $this, 'onEnter' ), 10, 3 );
	}

	/**
	 * The Skryf URL that enters a competition (owner, 2026-12-05: entries happen on the site): the
	 * edition and, when given, its category and type are chosen on the form. Plain `/skryf/` for
	 * no edition (the default announcement).
	 *
	 * @param int    $kompetisie_id The `kompetisie` post id; 0 = none.
	 * @param int    $slot          The category slot; 0 = none.
	 * @param string $type          The category's bydrae type; '' = any.
	 * @return string
	 */
	public static function enterUrl( int $kompetisie_id, int $slot = 0, string $type = '' ): string {
		$base = (string) home_url( '/skryf/' );

		if ( $kompetisie_id <= 0 ) {
			return $base;
		}

		$args = array( 'kompetisie' => $kompetisie_id );

		if ( $slot > 0 ) {
			$args['kategorie'] = $slot;
		}

		if ( '' !== $type ) {
			$args['tipe'] = $type;
		}

		return (string) add_query_arg( $args, $base );
	}

	/**
	 * A choice's value: `<kompetisie id>:<slot>`. Pure.
	 *
	 * @param int $kompetisie_id The `kompetisie` post id.
	 * @param int $slot          The category slot; 0 for an edition without categories.
	 * @return string
	 */
	public static function choiceValue( int $kompetisie_id, int $slot ): string {
		return $kompetisie_id . ':' . $slot;
	}

	/**
	 * A posted choice as its parts, or null when it is not one. A bare id is slot 0. Pure.
	 *
	 * @param mixed $value The posted value.
	 * @return array{id:int, slot:int}|null
	 */
	public static function parseChoice( mixed $value ): ?array {
		if ( ! is_scalar( $value ) || 1 !== preg_match( '/^\s*(\d+)(?::(\d+))?\s*$/', (string) $value, $m ) || (int) $m[1] <= 0 ) {
			return null;
		}

		return array(
			'id'   => (int) $m[1],
			'slot' => isset( $m[2] ) ? (int) $m[2] : 0,
		);
	}

	/**
	 * What Skryf offers (board SkryfInKompetisie): one choice per category of each open
	 * competition, with its type, closing date and fee; an open competition without categories is
	 * one choice (slot 0). Rows keep `id` and `title` so the older offer shape still reads. Pure.
	 *
	 * @param list<Edition>      $editions Every published edition.
	 * @param \DateTimeImmutable $now      Now, in the site's timezone.
	 * @return list<array{id:int, title:string, waarde:string, kategorie:int, naam:string, tipe:string, fooi:int, sluit:string, woordlimiet:string}>
	 */
	public static function choices( array $editions, \DateTimeImmutable $now ): array {
		$by_id = array();

		foreach ( $editions as $edition ) {
			$by_id[ $edition->postId ] = $edition;
		}

		$out = array();

		foreach ( self::offerable( $editions, $now ) as $offer ) {
			$edition    = $by_id[ $offer['id'] ];
			$categories = $edition->categories();
			$common     = array(
				'id'    => $edition->postId,
				'title' => $edition->title,
				'sluit' => $edition->field( 'sluitingsdatum' ),
			);

			if ( array() === $categories ) {
				$out[] = $common + array(
					'waarde'      => self::choiceValue( $edition->postId, 0 ),
					'kategorie'   => 0,
					'naam'        => $edition->title,
					'tipe'        => '',
					'fooi'        => $edition->entryFee(),
					'woordlimiet' => '',
				);
				continue;
			}

			foreach ( $categories as $category ) {
				$out[] = $common + array(
					'waarde'      => self::choiceValue( $edition->postId, $category['slot'] ),
					'kategorie'   => $category['slot'],
					'naam'        => $category['naam'],
					'tipe'        => $category['tipe'],
					'fooi'        => $category['fooi'],
					'woordlimiet' => $category['woordlimiet'],
				);
			}
		}

		return $out;
	}

	/**
	 * The offered choice a posted value names, when the work's type fits it; null otherwise. Pure.
	 *
	 * @param list<array{waarde:string, tipe:string}> $choices {@see self::choices()}.
	 * @param mixed                                   $value   The posted choice.
	 * @param string                                  $type    The work's bydrae type.
	 * @return array<string, mixed>|null
	 */
	public static function acceptableChoice( array $choices, mixed $value, string $type ): ?array {
		$parsed = self::parseChoice( $value );

		if ( null === $parsed ) {
			return null;
		}

		$want = self::choiceValue( $parsed['id'], $parsed['slot'] );

		foreach ( $choices as $choice ) {
			if ( $want === $choice['waarde'] ) {
				return '' === $choice['tipe'] || $type === $choice['tipe'] ? $choice : null;
			}
		}

		return null;
	}

	/**
	 * Register the entry taxonomy: a code-managed join key, so no UI, no URLs, no REST.
	 */
	public function registerTaxonomy(): void {
		register_taxonomy(
			self::TAXONOMY,
			PostTypes::bydraeTypes(),
			array(
				'labels'            => array( 'name' => __( 'Kompetisie', 'ink-core' ) ),
				'public'            => false,
				'hierarchical'      => false,
				'show_ui'           => false,
				'show_in_rest'      => false,
				'show_admin_column' => false,
				'rewrite'           => false,
				'query_var'         => false,
			)
		);
	}

	/**
	 * The term slug for a competition. Pure.
	 *
	 * @param int $kompetisie_id The `kompetisie` post id.
	 * @return string
	 */
	public static function slugFor( int $kompetisie_id ): string {
		return self::SLUG_PREFIX . $kompetisie_id;
	}

	/**
	 * The competitions to offer among these editions. Pure.
	 *
	 * Every published real edition whose derived state is `open`, partner competitions included;
	 * the default announcement is never offered (its state is `closed`, and it is skipped
	 * explicitly as well). Newest year first.
	 *
	 * @param list<Edition>      $editions Every published edition.
	 * @param \DateTimeImmutable $now      Now, in the site's timezone.
	 * @return list<array{id:int, title:string}>
	 */
	public static function offerable( array $editions, \DateTimeImmutable $now ): array {
		$open = array();

		foreach ( $editions as $edition ) {
			if ( $edition->postId > 0 && ! $edition->isDefault() && EditionState::Open === Data::stateOf( $edition, $editions, $now ) ) {
				$open[] = $edition;
			}
		}

		usort( $open, static fn ( Edition $a, Edition $b ): int => $b->year() <=> $a->year() );

		return array_map(
			static fn ( Edition $edition ): array => array(
				'id'    => $edition->postId,
				'title' => $edition->title,
			),
			$open
		);
	}

	/**
	 * The ids among the ticked ones that may be linked now, in the order ticked. Pure.
	 *
	 * Drops anything that is not a positive id, duplicates, and anything not offerable (closed,
	 * announced, archive, the default, not a competition at all).
	 *
	 * @param list<int>                         $ticked   The ids from the form.
	 * @param list<array{id:int, title:string}> $offerable {@see self::offerable()}.
	 * @return list<int>
	 */
	public static function acceptable( array $ticked, array $offerable ): array {
		$allowed = array_column( $offerable, 'id' );
		$out     = array();

		foreach ( $ticked as $raw ) {
			$id = (int) $raw;

			if ( $id > 0 && in_array( $id, $allowed, true ) && ! in_array( $id, $out, true ) ) {
				$out[] = $id;
			}
		}

		return $out;
	}

	/**
	 * Filter callback: the open competitions for the Skryf form.
	 *
	 * @param mixed $current The value so far; ignored (this module is the only source).
	 * @return list<array<string, mixed>> {@see self::choices()}, with display strings `fooi_teks` and `sluit_teks`.
	 */
	public function offer( mixed $current = array() ): array {
		unset( $current );

		return array_map(
			static fn ( array $choice ): array => $choice + array(
				'fooi_teks'  => $choice['fooi'] > 0 ? Edition::rand( $choice['fooi'] ) : '',
				'sluit_teks' => '' === $choice['sluit'] ? '' : Markup::date( $choice['sluit'] ),
			),
			self::choices( $this->editions(), $this->now() )
		);
	}

	/**
	 * A refusal reason. Pure.
	 *
	 * @param string $rede       The key, or ''.
	 * @param int    $kompetisie The competition it is about, 0 for none.
	 * @return array{rede:string, kompetisie:int}
	 */
	private static function reason( string $rede, int $kompetisie ): array {
		return array(
			'rede'       => $rede,
			'kompetisie' => $kompetisie,
		);
	}

	/**
	 * Why a choice was refused. Pure.
	 *
	 * @param list<Edition>      $editions Every published edition.
	 * @param mixed              $choice   The posted choice.
	 * @param \DateTimeImmutable $now      Now, in the site's timezone.
	 * @return array{rede:string, kompetisie:int} `gesluit` (the competition has closed), `nog_nie_oop` (it is announced, not open yet) or '' when there is no reason to give. There is no cap on entries (owner, 2026-12-06), and a type mismatch only comes from a tampered request, so it gets no reason.
	 */
	public static function refusalReason( array $editions, mixed $choice, \DateTimeImmutable $now ): array {
		$parsed = self::parseChoice( $choice );

		if ( null === $parsed ) {
			return self::reason( '', 0 );
		}

		foreach ( $editions as $edition ) {
			if ( $edition->postId !== $parsed['id'] ) {
				continue;
			}

			$state = Data::stateOf( $edition, $editions, $now );

			// Entries open on `oopdatum`: an announced edition takes none yet (the form never offers it).
			if ( EditionState::Announced === $state ) {
				return self::reason( 'nog_nie_oop', $edition->postId );
			}

			if ( EditionState::Open !== $state ) {
				return self::reason( 'gesluit', $edition->postId );
			}

			return self::reason( '', 0 );
		}

		return self::reason( '', 0 );
	}

	/**
	 * The sentence for a reason key. Pure.
	 *
	 * @param string $rede      The key of {@see self::refusalReason()}.
	 * @param string $closeDate The competition's closing date, formatted, or ''.
	 * @param string $openDate  The competition's opening date, formatted, or ''.
	 * @return string '' when there is nothing to say.
	 */
	public static function refusalText( string $rede, string $closeDate, string $openDate = '' ): string {
		return match ( $rede ) {
			/* translators: %s: the closing date. */
			'gesluit' => '' === $closeDate ? '' : sprintf( __( 'Die kompetisie het op %s gesluit.', 'ink-core' ), $closeDate ),
			default   => '',
		};
	}

	/**
	 * Filter callback for {@see self::REFUSAL_FILTER}.
	 *
	 * @param mixed $reason  The value so far; ignored.
	 * @param mixed $post_id The saved bydrae.
	 * @param mixed $choice  The posted choice.
	 * @return array{rede:string, kompetisie:int}
	 */
	public function onRefusal( mixed $reason, mixed $post_id = 0, mixed $choice = '' ): array {
		unset( $reason );

		$post_id = (int) $post_id;
		$parsed  = self::parseChoice( $choice );

		if ( $post_id <= 0 || null === $parsed ) {
			return self::reason( '', 0 );
		}

		return self::refusalReason( $this->editions(), $choice, $this->now() );
	}

	/**
	 * Filter callback for {@see self::REFUSAL_TEXT_FILTER}.
	 *
	 * @param mixed $text       The text so far; ignored.
	 * @param mixed $rede       The reason key.
	 * @param mixed $kompetisie The competition.
	 * @return string
	 */
	public function onRefusalText( mixed $text, mixed $rede = '', mixed $kompetisie = 0 ): string {
		unset( $text );

		$close = '';
		$open  = '';

		foreach ( $this->editions() as $edition ) {
			if ( $edition->postId === (int) $kompetisie ) {
				$date  = $edition->field( 'sluitingsdatum' );
				$close = '' === $date ? '' : Markup::date( $date );
				$from  = $edition->field( 'oopdatum' );
				$open  = '' === $from ? '' : Markup::date( $from );
			}
		}

		return self::refusalText( is_scalar( $rede ) ? (string) $rede : '', $close, $open );
	}

	/**
	 * Filter callback for {@see self::ENTER_FILTER}.
	 *
	 * @param mixed $entered The value so far; ignored (this module is the only source).
	 * @param mixed $post_id The saved bydrae.
	 * @param mixed $choice  The posted choice.
	 * @return bool
	 */
	public function onEnter( mixed $entered, mixed $post_id = 0, mixed $choice = '' ): bool {
		unset( $entered );

		return $this->enter( (int) $post_id, $choice );
	}

	/**
	 * Put a bydrae in a competition: the choice must be offered right now (re-read here, never
	 * taken from the form), fit the work's type. There is no cap on entries (owner, 2026-12-06). On success the entry is
	 * linked to the competition's term and carries its edition and category, unpaid
	 * ({@see Entries}). Nothing is linked otherwise.
	 *
	 * @param int                     $post_id The bydrae.
	 * @param mixed                   $choice  The posted choice.
	 * @param \DateTimeImmutable|null $now     Pinned "now" (tests).
	 * @return bool Whether the bydrae is now an entry.
	 */
	public function enter( int $post_id, mixed $choice, ?\DateTimeImmutable $now = null ): bool {
		if ( $post_id <= 0 ) {
			return false;
		}

		$offer = self::acceptableChoice( self::choices( $this->editions(), $now ?? $this->now() ), $choice, $this->typeOf( $post_id ) );

		if ( null === $offer ) {
			return false;
		}

		$term_id = $this->resolveEntryTerm( (int) $offer['id'] );

		if ( $term_id <= 0 ) {
			return false;
		}

		$this->assign( $post_id, $term_id );
		$this->recordEntry( $post_id, (int) $offer['id'], (int) $offer['kategorie'] );

		// The basket reminders start from here (D13).
		do_action( Entries::EVENT_RECORDED, $post_id, (int) $offer['id'] ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD-6).

		return true;
	}

	/**
	 * A bydrae's post type. Overridable seam for tests.
	 *
	 * @param int $post_id The bydrae.
	 * @return string
	 */
	protected function typeOf( int $post_id ): string {
		return (string) get_post_type( $post_id );
	}

	/**
	 * Store which edition and category the entry is in. Overridable seam for tests.
	 *
	 * @param int $post_id       The bydrae.
	 * @param int $kompetisie_id The `kompetisie` post.
	 * @param int $slot          The category slot.
	 */
	protected function recordEntry( int $post_id, int $kompetisie_id, int $slot ): void {
		update_post_meta( $post_id, Entries::META_KOMPETISIE, $kompetisie_id );
		update_post_meta( $post_id, Entries::META_KATEGORIE, $slot );
		delete_post_meta( $post_id, Entries::META_GESLUIT_OP );
	}

	/**
	 * Action callback for {@see self::LINK_ACTION}.
	 *
	 * @param int          $post_id The saved bydrae.
	 * @param array<mixed> $ids     The ticked ids.
	 */
	public function onLink( int $post_id, array $ids ): void {
		$this->link( $post_id, array_map( 'intval', array_values( $ids ) ) );
	}

	/**
	 * Link a bydrae to each ticked competition that is open right now, creating the competition's
	 * term at the first entry. The window is re-read here, not taken from the form.
	 *
	 * @param int                     $post_id The bydrae id.
	 * @param list<int>               $ids     The ticked competition ids.
	 * @param \DateTimeImmutable|null $now     Pinned "now" (tests).
	 * @return list<int> The competition ids actually linked.
	 */
	public function link( int $post_id, array $ids, ?\DateTimeImmutable $now = null ): array {
		if ( $post_id <= 0 || array() === $ids ) {
			return array();
		}

		$accepted = self::acceptable( $ids, self::offerable( $this->editions(), $now ?? $this->now() ) );
		$linked   = array();

		foreach ( $accepted as $kompetisie_id ) {
			$term_id = $this->resolveEntryTerm( $kompetisie_id );

			if ( $term_id > 0 ) {
				$this->assign( $post_id, $term_id );
				$linked[] = $kompetisie_id;
			}
		}

		return $linked;
	}

	/**
	 * Every published edition. Overridable seam for tests.
	 *
	 * @return list<Edition>
	 */
	protected function editions(): array {
		return Data::editions();
	}

	/**
	 * Now in the site's timezone. Overridable seam for tests.
	 *
	 * @return \DateTimeImmutable
	 */
	protected function now(): \DateTimeImmutable {
		return Sast::now();
	}

	/**
	 * Get-or-create the entry term for a competition, keyed to the `kompetisie` post by its slug
	 * and by term meta. Called at the first submission, never on publish.
	 *
	 * @param int $kompetisie_id The competition.
	 * @return int The term id, or 0 on failure.
	 */
	protected function resolveEntryTerm( int $kompetisie_id ): int {
		$slug     = self::slugFor( $kompetisie_id );
		$existing = get_term_by( 'slug', $slug, self::TAXONOMY );

		if ( $existing instanceof \WP_Term ) {
			return (int) $existing->term_id;
		}

		$created = wp_insert_term( (string) get_the_title( $kompetisie_id ), self::TAXONOMY, array( 'slug' => $slug ) );

		if ( is_wp_error( $created ) ) {
			// Two first entries at once: the other request made it, so use that one.
			$raced = $created->get_error_data( 'term_exists' );

			return is_numeric( $raced ) ? (int) $raced : 0;
		}

		if ( ! isset( $created['term_id'] ) ) {
			return 0;
		}

		add_term_meta( (int) $created['term_id'], self::TERM_META, $kompetisie_id, true );

		return (int) $created['term_id'];
	}

	/**
	 * Append the entry term to the bydrae (never clobbers its other terms).
	 *
	 * @param int $post_id The bydrae id.
	 * @param int $term_id The entry term id.
	 */
	protected function assign( int $post_id, int $term_id ): void {
		wp_set_object_terms( $post_id, array( $term_id ), self::TAXONOMY, true );
	}
}
