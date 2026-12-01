<?php
/**
 * Ontdek skrywers-tab server block — Story 8.3 (FR-34, AD-7).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Discovery;

use Ink\I18n\Terms;
use Ink\Social\Api as SocialApi;
use Ink\Social\FollowToggle;
use Ink\Tiers\Api as TiersApi;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the `ink/ontdek-skrywers` block: the Ontdek skrywers tab.
 *
 * A SERVER-RENDERED `WP_User_Query` (AD-7 — core Query Loop cannot query users)
 * over the writers (members with a first-publication), filterable by genre
 * (Gedigte/Stories/Artikels — the FORM of their published work, via the
 * {@see SkrywerIndex} denormalized flags) and sortable by Meeste gelees (read
 * total) / Nuwe stemme (first-publish recency) / Onlangs aktief (last-publish recency). Each card shows the writer's
 * Gradering (read via the {@see TiersApi} facade — display only).
 *
 * Conflation-clean: reads the Tiers Api for DISPLAY, never gates discovery on a
 * tier, and carries zero `Ink\Entitlement`. Not entitlement-gated.
 *
 * @package Ink\Core
 */
final class SkrywersTab {

	public const BLOCK = 'ink/ontdek-skrywers';

	public const PER_PAGE = 12;

	/**
	 * How many of the most recent submissions "Onlangs aktief" looks at.
	 *
	 * @var int
	 */
	public const AKTIEF_WINDOW = 60;

	public const GENRE_VAR = 'skrywer_genre';
	public const SORT_VAR  = 'skrywer_sorteer';
	public const PAGED_VAR = 'skrywer_bladsy';

	/**
	 * Sort: most-read writers (denormalized read total, descending).
	 *
	 * @var string
	 */
	public const SORT_GELEES = 'meeste_gelees';

	/**
	 * Sort: new voices (most-recent first publication, descending).
	 *
	 * @var string
	 */
	public const SORT_NUWE = 'nuwe_stemme';

	/**
	 * Sort: recently active — the writers behind the most recent submissions, in the
	 * order those submissions were made (each writer once).
	 *
	 * @var string
	 */
	public const SORT_AKTIEF = 'onlangs_aktief';

	/**
	 * Register the server-rendered block.
	 *
	 * Invoked from {@see Module::register()}, which the Kernel already dispatches
	 * on `init` — so `registerBlock()` is called DIRECTLY here rather than nesting
	 * a second `add_action( 'init', … )` from within the running `init` hook.
	 */
	public function register(): void {
		self::registerBlock();
	}

	/**
	 * Register the `ink/ontdek-skrywers` dynamic block.
	 */
	public static function registerBlock(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type(
			self::BLOCK,
			array(
				'render_callback' => array( self::class, 'render' ),
			)
		);
	}

	/**
	 * The valid genre filters (anything else → unfiltered).
	 *
	 * @return list<string>
	 */
	public static function allowedGenres(): array {
		return array( 'digkuns', 'prosa', 'artikels' );
	}

	/**
	 * The valid sort keys (anything else → {@see self::SORT_NUWE}).
	 *
	 * @return list<string>
	 */
	public static function allowedSorts(): array {
		return array( self::SORT_NUWE, self::SORT_AKTIEF, self::SORT_GELEES );
	}

	/**
	 * Build the `WP_User_Query` args. Pure — unit-testable without WordPress.
	 *
	 * Always carries a `writer` clause (EXISTS on the first-publication meta) so
	 * only writers appear; a genre filter adds the form-flag clause; the sort is a
	 * named NUMERIC clause ordered DESC (Nuwe stemme = first-publish recency,
	 * Meeste gelees = read total).
	 *
	 * @param string|null $genre    A genre filter, or null for all writers.
	 * @param string      $sort     One of {@see self::allowedSorts()}.
	 * @param int         $paged    The page (clamped to >= 1).
	 * @param int         $per_page Writers per page.
	 * @param list<int>   $recent_ids For SORT_AKTIEF: the writers behind the most recent submissions, most recent first.
	 * @param list<int>|null $only_ids Search mode: restrict to these writers (empty = none); null = no restriction.
	 * @return array<string, mixed>
	 */
	public static function queryArgs( ?string $genre, string $sort, int $paged, int $per_page, array $recent_ids = array(), ?array $only_ids = null ): array {
		$sort = in_array( $sort, self::allowedSorts(), true ) ? $sort : self::SORT_NUWE;

		$meta_query = array(
			'relation' => 'AND',
			'writer'   => array(
				'key'     => SkrywerIndex::FIRST_PUBLISH_META,
				'compare' => 'EXISTS',
			),
		);

		$type = ( null !== $genre ) ? SkrywerIndex::genreToType( $genre ) : null;

		if ( null !== $type ) {
			$meta_query['vorm'] = array(
				'key'   => SkrywerIndex::formFlagKey( $type ),
				'value' => '1',
			);
		}

		if ( null !== $only_ids && self::SORT_AKTIEF === $sort ) {
			$recent_ids = array_values( array_intersect( $recent_ids, $only_ids ) );
		}

		if ( self::SORT_AKTIEF === $sort ) {
			// Only the writers behind the latest submissions, in submission order (none ⇒ id 0 matches nobody).
			return array(
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- discovery-scoped, paged WP_User_Query on indexed denorm meta (AD-7).
				'meta_query' => $meta_query,
				'include'    => array() === $recent_ids ? array( 0 ) : array_values( $recent_ids ),
				'orderby'    => 'include',
				'number'     => $per_page,
				'paged'      => max( 1, $paged ),
				'fields'     => 'ID',
			);
		}

		$sort_key = ( self::SORT_GELEES === $sort )
			? SkrywerIndex::READ_TOTAL_META
			: SkrywerIndex::FIRST_PUBLISH_META;

		$meta_query['sorteer'] = array(
			'key'     => $sort_key,
			'type'    => 'NUMERIC',
			'compare' => 'EXISTS',
		);

		$args = array(
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- discovery-scoped, paged WP_User_Query on indexed denorm meta (AD-7).
			'meta_query' => $meta_query,
			'orderby'    => array( 'sorteer' => 'DESC' ),
			'number'     => $per_page,
			'paged'      => max( 1, $paged ),
			'fields'     => 'ID',
		);

		if ( null !== $only_ids ) {
			$args['include'] = array() === $only_ids ? array( 0 ) : array_values( $only_ids );
		}

		return $args;
	}

	/**
	 * Block render callback.
	 *
	 * @return string
	 */
	public static function render(): string {
		$genre_raw = self::requestKey( self::GENRE_VAR );
		$sort_raw  = self::requestKey( self::SORT_VAR );
		$paged     = self::requestInt( self::PAGED_VAR, 1 );

		$active_genre = in_array( $genre_raw, self::allowedGenres(), true ) ? $genre_raw : null;
		$active_sort  = in_array( $sort_raw, self::allowedSorts(), true ) ? $sort_raw : self::SORT_NUWE;

		// Search mode: only the matching writers, with no filter bar.
		$found = Search::isActive() ? Search::matchingSkrywerIds() : null;

		$recent = ( self::SORT_AKTIEF === $active_sort ) ? self::recentSubmissionAuthors( $active_genre ) : array();
		$query  = new \WP_User_Query( self::queryArgs( $active_genre, $active_sort, $paged, self::PER_PAGE, $recent, $found ) );

		$cards = array();

		foreach ( array_map( 'intval', (array) $query->get_results() ) as $uid ) {
			if ( $uid <= 0 ) {
				continue;
			}

			$cards[] = self::cardFor( $uid );
		}

		$total     = (int) $query->get_total();
		$max_pages = (int) ceil( $total / self::PER_PAGE );

		return self::toHtml(
			$cards,
			array(
				'paged'     => max( 1, $paged ),
				'max_pages' => $max_pages,
				'genre'     => $active_genre,
				'sort'      => $active_sort,
				'search'    => null !== $found,
			)
		);
	}

	/**
	 * The card row for one writer, as seen by the current viewer. Impure (DB).
	 *
	 * The single source of the writer-card data: the Ontdek tab, the search results
	 * and My Profiel's "Wie ek volg" all build their cards from this and render them
	 * with {@see self::cardHtml()}.
	 *
	 * @param int $uid The writer.
	 * @return array<string, mixed>
	 */
	public static function cardFor( int $uid ): array {
		$viewer = get_current_user_id();

		return array(
			'id'          => $uid,
			'name'        => (string) get_the_author_meta( 'display_name', $uid ),
			'profile_url' => (string) get_author_posts_url( $uid ),
			'gradering'   => Terms::label( TiersApi::forUser( $uid )->value ),
			'tier'        => TiersApi::forUser( $uid )->value,
			// The profile's bio source (description, else the prod BuddyPress "Biografie").
			'bio'         => SocialApi::bioFor( $uid ),
			'avatar_url'  => (string) get_avatar_url( $uid, array( 'size' => 128 ) ),
			'genres'      => self::genreLabelsFor( $uid ),
			'stats'       => array(
				'works'     => SocialApi::workCountFor( $uid ),
				'followers' => SocialApi::followerCount( $uid ),
				'hartjies'  => SocialApi::hartjieTotalFor( $uid ),
			),
			// null = no Follow action (the viewer is this writer); false/true = viewer follows.
			'following'   => ( $viewer === $uid ) ? null : ( $viewer > 0 && SocialApi::isFollowing( $viewer, $uid ) ),
			'logged_in'   => $viewer > 0,
		);
	}

	/**
	 * The writers behind the most recent submissions (published bydraes, optionally of
	 * one genre's form), most recent first, each writer once. Impure (DB).
	 *
	 * @param string|null $genre A genre filter, or null for every form.
	 * @return list<int>
	 */
	private static function recentSubmissionAuthors( ?string $genre ): array {
		$type  = ( null !== $genre ) ? SkrywerIndex::genreToType( $genre ) : null;
		$posts = get_posts(
			array(
				'post_type'      => null !== $type ? $type : SkrywerIndex::readableTypes(),
				'post_status'    => 'publish',
				'orderby'        => 'date',
				'order'          => 'DESC',
				'posts_per_page' => self::AKTIEF_WINDOW,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);

		$authors = array();

		foreach ( $posts as $post_id ) {
			$author = (int) get_post_field( 'post_author', (int) $post_id );

			if ( $author > 0 ) {
				$authors[ $author ] = $author;
			}
		}

		return array_values( $authors );
	}

	/**
	 * Read an absint browse input (query var, falling back to GET).
	 *
	 * @param string $key      The key.
	 * @param int    $fallback Returned when absent.
	 * @return int
	 */
	private static function requestInt( string $key, int $fallback ): int {
		$value = get_query_var( $key, '' );

		if ( '' === $value || null === $value ) {
			$value = filter_input( INPUT_GET, $key, FILTER_SANITIZE_NUMBER_INT );
		}

		return ( null === $value || false === $value || '' === $value ) ? $fallback : absint( $value );
	}

	/**
	 * Read a sanitised key-style browse input (query var, falling back to GET).
	 *
	 * @param string $key The key.
	 * @return string
	 */
	private static function requestKey( string $key ): string {
		$value = get_query_var( $key, '' );

		if ( '' === $value || null === $value ) {
			$value = filter_input( INPUT_GET, $key );
		}

		return ( is_string( $value ) && '' !== $value ) ? sanitize_key( $value ) : '';
	}

	/**
	 * Build the skrywers HTML. Pure — Terms + escaping only.
	 *
	 * @param list<array{name:string, profile_url:string, gradering:string, tier?:string, bio:string, avatar_url:string, genres:array<int|string, string>}> $cards The writers.
	 * @param array{paged:int, max_pages:int, genre?:string|null, sort?:string, search?:bool}                                                                $nav   Render context.
	 * @return string
	 */
	public static function toHtml( array $cards, array $nav ): string {
		// Fidelity Stage 4 (rows 03/18, spine S10): Lovable's writers panel has no
		// visible heading (Browse.tsx:514-516); the name stays for assistive tech.
		$heading  = '<h2 class="ink-ontdek-skrywers__heading ink-heading-h2-block screen-reader-text" data-audit-id="writers-heading">' . esc_html( Terms::label( 'skrywer_plural' ) ) . '</h2>';
		$controls = ! empty( $nav['search'] ) ? '' : self::controlsHtml(
			$nav['genre'] ?? null,
			isset( $nav['sort'] ) ? (string) $nav['sort'] : self::SORT_NUWE
		);

		if ( array() === $cards ) {
			/* translators: %s: the plural skrywers label (e.g. Skrywers). */
			$empty = sprintf( __( 'Geen %s gevind nie.', 'ink-core' ), Terms::label( 'skrywer_plural' ) );

			return '<section class="ink-ontdek-skrywers" data-audit-id="writers-archive">' . $heading . $controls
				. '<p class="ink-ontdek-skrywers__leeg">' . esc_html( $empty ) . '</p></section>';
		}

		$html = '<section class="ink-ontdek-skrywers" data-audit-id="writers-archive">' . $heading . $controls . '<ul class="ink-ontdek-skrywers__list" data-audit-id="writers-grid">';

		$first = true;

		foreach ( $cards as $card ) {
			$html .= self::cardHtml( $card, $first );
			$first = false;
		}

		$html .= '</ul>' . self::paginationHtml( $nav ) . '</section>';

		return $html;
	}

	/**
	 * A writer's genre labels — the Afrikaans labels of their published forms.
	 * Impure (user-meta reads). Uses the type→genre reverse-map.
	 *
	 * @param int $user_id The writer.
	 * @return array<string, string> Genre slug → label.
	 */
	private static function genreLabelsFor( int $user_id ): array {
		$type_to_genre = array(
			\Ink\Content\PostTypes::GEDIG   => 'digkuns',
			\Ink\Content\PostTypes::STORIE  => 'prosa',
			\Ink\Content\PostTypes::ARTIKEL => 'artikels',
		);

		$labels = array();

		foreach ( $type_to_genre as $type => $genre ) {
			if ( '1' === (string) get_user_meta( $user_id, SkrywerIndex::formFlagKey( $type ), true ) ) {
				$labels[ $genre ] = Terms::label( 'skrywer_genre_' . $genre );
			}
		}

		return $labels;
	}

	/**
	 * One skrywer card (the shared writer card: Ontdek, search, My Profiel "Wie ek volg"). Pure — escaping only.
	 *
	 * @param array{name:string, profile_url:string, gradering:string, tier?:string, bio:string, avatar_url?:string, genres?:array<int|string, string>} $card  The card row.
	 * @param bool                                                                                                                         $audit Stamp the fidelity-audit join keys (first card only).
	 * @return string
	 */
	public static function cardHtml( array $card, bool $audit = false ): string {
		$avatar = (string) ( $card['avatar_url'] ?? '' );
		$genres = isset( $card['genres'] ) && is_array( $card['genres'] ) ? $card['genres'] : array();
		$aid    = static fn ( string $id, bool $on = true ): string => ( $audit && $on ) ? ' data-audit-id="' . esc_attr( $id ) . '"' : '';

		$html = '<li class="ink-ontdek-skrywers__item ink-card"' . $aid( 'writers-card' ) . '>'
			. '<div class="ink-ontdek-skrywers__kop"' . $aid( 'writers-card-head' ) . '>';

		if ( '' !== $avatar ) {
			$html .= '<img class="ink-ontdek-skrywers__foto ink-avatar ink-avatar--64 ink-avatar--bordered"' . $aid( 'writers-card-avatar' ) . ' src="' . esc_url( $avatar ) . '" '
				. 'alt="' . esc_attr( $card['name'] ) . '" width="56" height="56" loading="lazy" decoding="async" />';
		}

		// Fidelity Stage 4 (row 03, spine S21): the name is Lovable's `font-serif
		// text-lg` (18/28, regular — Browse.tsx:724) and the genre badges sit inside
		// the head text column under the name (Browse.tsx:723-738), not below the head.
		$html .= '<div class="ink-ontdek-skrywers__kop-teks"' . $aid( 'writers-card-head-text' ) . '>'
			. '<a class="ink-ontdek-skrywers__naam ink-heading-h4 ink-heading-h4-regular"' . $aid( 'writers-card-name' ) . ' href="' . esc_url( $card['profile_url'] ) . '">' . esc_html( $card['name'] ) . '</a>';

		if ( array() !== $genres ) {
			$html .= '<div class="ink-ontdek-skrywers__genres"' . $aid( 'writers-card-genres' ) . '>';

			$first_genre = true;

			foreach ( $genres as $genre_key => $genre_label ) {
				// The Gedigte pill carries the writer's Gradering (winner-card colours);
				// a writer who writes no poetry has no Gedigte pill, so no Gradering shows.
				// Every other pill is the filled pill in its genre tone.
				$tier_class = 'digkuns' === $genre_key ? self::gradingPillClasses( (string) ( $card['tier'] ?? '' ) ) : '';
				$pill_class = 'ink-ontdek-skrywers__genre-pil ink-pill ' . ( '' !== $tier_class ? $tier_class : \Ink\Content\GenreTone::forGenreKey( (string) $genre_key ) );
				$html      .= '<span class="' . esc_attr( $pill_class ) . '"' . $aid( 'writers-card-genre', $first_genre ) . '>' . esc_html( $genre_label ) . '</span>';
				$first_genre = false;
			}

			$html .= '</div>';
		}

		$html .= '</div></div>';

		if ( '' !== $card['bio'] ) {
			$html .= '<p class="ink-ontdek-skrywers__bio"' . $aid( 'writers-card-bio' ) . '>' . esc_html( $card['bio'] ) . '</p>';
		} else {
			// Keep the stats row and Follow button bottom-aligned across a row of cards.
			$html .= '<span class="ink-ontdek-skrywers__bio-spasie" aria-hidden="true"></span>';
		}

		return $html . self::statsHtml( $card, $aid ) . self::followHtml( $card, $aid, $audit ) . '</li>';
	}

	/**
	 * The pill classes for a Gradering: the winner-card colours (gold/silwer/brons;
	 * Meester counts as Goud) on the filled pill, so it matches the Prosa/Artikels pills beside
	 * it. Pure. An unknown or empty tier returns '' (the caller uses the genre tone).
	 *
	 * @param string $tier The Gradering value.
	 * @return string
	 */
	private static function gradingPillClasses( string $tier ): string {
		$tier = 'meester' === $tier ? 'goud' : $tier;
		$map  = array(
			'goud'   => 'gold',
			'silwer' => 'silwer',
			'brons'  => 'brons',
		);

		return isset( $map[ $tier ] ) ? 'ink-pill--tier-' . $map[ $tier ] : '';
	}

	/**
	 * The Werke / Volgelinge / Hartjies strip (Lovable Browse.tsx:743-747). Pure.
	 *
	 * @param array<string, mixed> $card The card row.
	 * @param callable             $aid  The audit-id stamper.
	 * @return string
	 */
	private static function statsHtml( array $card, callable $aid ): string {
		if ( ! isset( $card['stats'] ) || ! is_array( $card['stats'] ) ) {
			return '';
		}

		$stats = array(
			array( __( 'Werke', 'ink-core' ), (int) ( $card['stats']['works'] ?? 0 ) ),
			array( __( 'Volgelinge', 'ink-core' ), (int) ( $card['stats']['followers'] ?? 0 ) ),
			array( __( 'Hartjies', 'ink-core' ), (int) ( $card['stats']['hartjies'] ?? 0 ) ),
		);

		$html = '<div class="ink-ontdek-skrywers__stats"' . $aid( 'writers-card-stats' ) . '>';

		foreach ( $stats as $stat ) {
			$html .= '<div class="ink-ontdek-skrywers__stat">'
				. '<div class="ink-ontdek-skrywers__stat-waarde ink-heading-h4 ink-heading-h4-regular">' . esc_html( number_format_i18n( $stat[1] ) ) . '</div>'
				. '<div class="ink-stat-label">' . esc_html( $stat[0] ) . '</div>'
				. '</div>';
		}

		return $html . '</div>';
	}

	/**
	 * The Sien Profiel + Volg / Volg tans button row (Volg: Lovable Browse.tsx:748-755). Pure.
	 *
	 * Logged-in viewers get the shared follow toggle (flipped by volg.js); a logged-out
	 * reader gets the same-looking Volg link to sign in. Nothing on the viewer's own card but Sien Profiel.
	 *
	 * @param array<string, mixed> $card The card row.
	 * @param callable             $aid  The audit-id stamper.
	 * @return string
	 */
	private static function followHtml( array $card, callable $aid, bool $audit ): string {
		$profile = '<a class="ink-ontdek-skrywers__profiel ink-btn ink-btn--sm ink-btn--outline" href="' . esc_url( (string) $card['profile_url'] ) . '">'
			. esc_html__( 'Sien Profiel', 'ink-core' ) . '</a>';

		if ( ! array_key_exists( 'following', $card ) || null === $card['following'] || empty( $card['id'] ) ) {
			return '<div class="ink-ontdek-skrywers__aksies">' . $profile . '</div>';
		}

		if ( empty( $card['logged_in'] ) ) {
			$volg = '<a class="ink-ontdek-skrywers__volg ink-btn ink-btn--sm ink-btn--block ink-btn--primary"' . $aid( 'writers-card-btn' )
				. ' href="' . esc_url( home_url( '/teken-in/' ) ) . '">' . esc_html( Terms::label( 'volg' ) ) . '</a>';
		} else {
			$volg = '<div class="ink-ontdek-skrywers__volg">'
				. FollowToggle::toHtml( (int) $card['id'], (bool) $card['following'], 'sm', $audit ? 'writers-card-btn' : '' )
				. '</div>';
		}

		return '<div class="ink-ontdek-skrywers__aksies">' . $profile . $volg . '</div>';
	}

	/**
	 * The shared tier-label classes (primitives.css `ink-tier-label`, NR-1) for a
	 * Gradering value — `ink-tier-label ink-tier-label--{tier}`. Pure. A value outside
	 * the known tiers (or '') gets the bare base label. Shared by the Ontdek writer
	 * card, the search results and the discovery surfaces.
	 *
	 * @param string $tier The Gradering value (`brons`/`silwer`/`goud`/`meester`), or ''.
	 * @return string
	 */
	public static function tierLabelClasses( string $tier ): string {
		$tier = (string) preg_replace( '/[^a-z0-9_-]/', '', strtolower( $tier ) );

		return 'ink-tier-label' . ( '' !== $tier ? ' ink-tier-label--' . $tier : '' );
	}

	/**
	 * The genre pills + sort control. Pure — escaping + URL builders only.
	 *
	 * @param string|null $active_genre The active genre, or null for "Almal".
	 * @param string      $active_sort  The active sort key.
	 * @return string
	 */
	public static function controlsHtml( ?string $active_genre, string $active_sort ): string {
		$html = '<div class="ink-ontdek-skrywers__kontroles" data-audit-id="writers-controls"><div class="ink-ontdek-skrywers__filter" data-audit-id="writers-filters">';

		// Fidelity join keys by position (maps/ontdek.csv): pill 0 (active in the
		// default unfiltered state) and pill 1 (first inactive).
		$html .= self::pill(
			esc_url( remove_query_arg( array( self::GENRE_VAR, self::PAGED_VAR ) ) ),
			__( 'Almal', 'ink-core' ),
			( null === $active_genre ),
			'ink-ontdek-skrywers__filter-knoppie ink-chip',
			'writers-filter-active'
		);

		$genre_index = 0;

		foreach ( self::allowedGenres() as $genre ) {
			$url   = esc_url( add_query_arg( self::GENRE_VAR, $genre, remove_query_arg( self::PAGED_VAR ) ) );
			$html .= self::pill(
				$url,
				Terms::label( 'skrywer_genre_' . $genre ),
				$genre === $active_genre,
				'ink-ontdek-skrywers__filter-knoppie ink-chip',
				0 === $genre_index++ ? 'writers-filter' : ''
			);
		}

		$html .= '</div><div class="ink-ontdek-skrywers__sorteer" data-audit-id="writers-sort">';

		$sort_ids = array( 'writers-sort-active', 'writers-sort-pill' );

		foreach ( self::allowedSorts() as $sort_index => $sort ) {
			$url   = esc_url( add_query_arg( self::SORT_VAR, $sort, remove_query_arg( self::PAGED_VAR ) ) );
			$html .= self::pill(
				$url,
				self::sortLabel( $sort ),
				$sort === $active_sort,
				'ink-ontdek-skrywers__sorteer-knoppie ink-chip ink-chip--sort',
				$sort_ids[ $sort_index ] ?? ''
			);
		}

		$html .= '</div></div>';

		return $html;
	}

	/**
	 * One control link, marked active when selected. Pure.
	 *
	 * @param string $url       The escaped href.
	 * @param string $label     The (unescaped) label.
	 * @param bool   $is_active Whether this is the active option.
	 * @param string $base      The base CSS class.
	 * @param string $audit_id  Optional fidelity-audit join key ('' = none).
	 * @return string
	 */
	private static function pill( string $url, string $label, bool $is_active, string $base, string $audit_id = '' ): string {
		$class = $base . ( $is_active ? ' is-active' : '' );

		return '<a class="' . esc_attr( $class ) . '"'
			. ( '' !== $audit_id ? ' data-audit-id="' . esc_attr( $audit_id ) . '"' : '' )
			. ( $is_active ? ' aria-current="true"' : '' )
			. ' href="' . $url . '">' . esc_html( $label ) . '</a>';
	}

	/**
	 * The Afrikaans label for a sort key (authored source copy — copy-debt to ratify).
	 *
	 * @param string $sort A sort key.
	 * @return string
	 */
	private static function sortLabel( string $sort ): string {
		switch ( $sort ) {
			case self::SORT_GELEES:
				return __( 'Meeste gelees', 'ink-core' );
			case self::SORT_AKTIEF:
				return __( 'Onlangs aktief', 'ink-core' );
			default:
				return __( 'Nuwe stemme', 'ink-core' );
		}
	}

	/**
	 * Prev/next pagination — only when more than one page. Pure.
	 *
	 * @param array{paged:int, max_pages:int} $nav Pagination context.
	 * @return string
	 */
	private static function paginationHtml( array $nav ): string {
		$max   = isset( $nav['max_pages'] ) ? (int) $nav['max_pages'] : 0;
		$paged = isset( $nav['paged'] ) ? max( 1, (int) $nav['paged'] ) : 1;

		if ( $max <= 1 ) {
			return '';
		}

		$html = '<nav class="ink-ontdek-skrywers__blaai ink-pager">';

		if ( $paged > 1 ) {
			$html .= '<a class="ink-ontdek-skrywers__vorige ink-pager__link" href="' . esc_url( add_query_arg( self::PAGED_VAR, $paged - 1 ) ) . '">'
				. esc_html__( 'Vorige', 'ink-core' ) . '</a>';
		}

		if ( $paged < $max ) {
			$html .= '<a class="ink-ontdek-skrywers__volgende ink-pager__link" href="' . esc_url( add_query_arg( self::PAGED_VAR, $paged + 1 ) ) . '">'
				. esc_html__( 'Volgende', 'ink-core' ) . '</a>';
		}

		$html .= '</nav>';

		return $html;
	}
}
