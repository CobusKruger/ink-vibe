<?php
/**
 * Home featured-bydraes stream ("Die redakteur se keuse") — Story 19.4 (§6).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Discovery;

use Ink\Content\PostTypes;
use Ink\Content\Taxonomies;
use Ink\Content\WorkCard;
use Ink\Engagement\Api as EngagementApi;
use Ink\I18n\Terms;
use Ink\Kernel\QaFixture;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the `ink/uitgesoekte-bydraes` block: the Tuisblad "Die redakteur se keuse"
 * featured-works stream (§6).
 *
 * The home page surfaces a small, curated stream of published bydraes
 * (`gedig`/`storie`/`artikel`) in an asymmetric grid — the first (featured) card spans
 * two columns, the rest fill a 2-column grid. Each card carries its category (genre)
 * pill, a **read-time computed from word count in `ink-core`** ({@see ReadingTime}),
 * an excerpt, the author (name + avatar with alt) and two engagement counts sourced
 * from the existing surfaces via the Engagement `Api` facade — Heart = hartjie count,
 * MessageCircle = Gemeenskapsreaksie count. All computation lives HERE (three-layer
 * separation); the theme styles the block's own `.ink-uitgesoekte-bydraes*` markup.
 *
 * House style mirrors {@see \Ink\Challenges\CurrentChallenge}/{@see \Ink\Sponsors\HomepageStrip}:
 * a thin impure {@see render()} over a pure {@see toHtml()}, a data seam
 * ({@see DATA_FILTER}) with a live default ({@see stream()}), and **graceful full
 * collapse** — an empty feed yields the empty string, so the WHOLE section (header
 * included) disappears rather than showing an orphan heading (owner decision: empty
 * feed hides entirely, no empty-state copy). No existing per-bydrae "featured" feed
 * exists (the Challenges featured feed is winner-announcements only), so ordering
 * defaults to newest-published; editorial curation can override the order + selection
 * through {@see DATA_FILTER} without touching the theme. Conflation-clean: references
 * only `Ink\Content` (CPT + taxonomy slugs), the Engagement `Api` facade and the
 * `Terms` registry — zero `Ink\Tiers`/`Ink\Entitlement` (surfacing published work is
 * open).
 *
 * @package Ink\Core
 */
final class FeaturedStream {

	/**
	 * The block name — single source for the renderer + the theme pattern embed.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/uitgesoekte-bydraes';

	/**
	 * Overridable data seam: a filter may supply (or re-order/curate) the featured
	 * stream directly. Returns null by default, so {@see render()} falls through to
	 * the live {@see stream()} newest-first default.
	 *
	 * @var string
	 */
	public const DATA_FILTER = 'ink_home_featured_stream';

	/**
	 * How many bydraes the stream shows: eight cards in two columns (owner, 2026-11-06).
	 * DIVERGENCE (accepted): the design shows four, the first spanning both columns.
	 *
	 * @var int
	 */
	public const MAX_ITEMS = 8;

	/**
	 * How many of the newest published bydraes to scan for the first {@see MAX_ITEMS}
	 * REAL (non-QA-fixture) ones. Over-fetches beyond {@see MAX_ITEMS} so seeded QA
	 * fixture content (see {@see QaFixture}) never crowds out real editorial work in
	 * the displayed stream — mirrors {@see \Ink\Challenges\CurrentChallenge::SCAN_LIMIT}.
	 *
	 * @var int
	 */
	private const SCAN_LIMIT = 20;

	/**
	 * Per-request memo so repeat embeds share one query.
	 *
	 * @var list<array<string, mixed>>|null
	 */
	private static ?array $memo = null;

	// --- Lucide inner-SVG paths (§0.9 — emitted inline by the block PHP). ---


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
	 * Register the `ink/uitgesoekte-bydraes` dynamic block.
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
	 * Build the `WP_Query` args for the newest published bydraes. Pure.
	 *
	 * Reuses the single-source reader-facing type list ({@see PostTypes::readableTypes()}
	 * — the `skryfwerk` migration bucket is never reader-facing), newest-first, bounded
	 * to the stream size.
	 *
	 * @param int $limit How many works to fetch.
	 * @return array<string, mixed>
	 */
	public static function queryArgs( int $limit ): array {
		return array(
			'post_type'           => PostTypes::readableTypes(),
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, $limit ),
			'orderby'             => 'date',
			'order'               => 'DESC',
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		);
	}

	/**
	 * The featured stream, memoised per request. Impure (WP_Query + meta reads).
	 *
	 * @return list<array<string, mixed>>
	 */
	public static function stream(): array {
		if ( null !== self::$memo ) {
			return self::$memo;
		}

		self::$memo = self::resolveStream();

		return self::$memo;
	}

	/**
	 * Resolve the newest published bydraes into fully-computed card rows. Impure.
	 *
	 * Scans up to {@see SCAN_LIMIT} newest bydraes, skipping any post whose title
	 * carries the {@see QaFixture} `QA FIXTURE — ` convention, and stops once
	 * {@see MAX_ITEMS} real rows are collected (Epic-19 theme-fidelity rework
	 * finding: seeded QA fixture bydraes were crowding out real work in the
	 * Tuisblad's "Uitgesoekte bydraes" stream).
	 *
	 * @return list<array<string, mixed>>
	 */
	private static function resolveStream(): array {
		$query = new \WP_Query( self::queryArgs( self::SCAN_LIMIT ) );
		$items = array();

		foreach ( $query->posts as $post ) {
			if ( count( $items ) >= self::MAX_ITEMS ) {
				break;
			}

			if ( ! $post instanceof \WP_Post ) {
				continue;
			}

			if ( QaFixture::isFixtureTitle( get_the_title( $post ) ) ) {
				continue;
			}

			$post_id   = (int) $post->ID;
			$author_id = (int) $post->post_author;

			$items[] = array(
				'title'          => get_the_title( $post ),
				'url'            => (string) get_permalink( $post ),
				'category'       => self::categoryLabel( $post ),
				'category_slug'  => (string) $post->post_type,
				'read_minutes'   => ReadingTime::minutesFromText( wp_strip_all_tags( (string) $post->post_content ) ),
				'excerpt'        => self::excerptFor( $post ),
				'author'         => (string) get_the_author_meta( 'display_name', $author_id ),
				'author_url'     => (string) get_author_posts_url( $author_id ),
				'date_iso'       => (string) get_post_time( 'Y-m-d', false, $post ),
				'date_label'     => (string) get_the_date( 'j M Y', $post ),
				'avatar_url'     => (string) get_avatar_url( $author_id, array( 'size' => 64 ) ),
				'hart_count'     => EngagementApi::hartjieCountForPost( $post_id ),
				'response_count' => EngagementApi::responseCountForPost( $post_id ),
			);
		}

		return $items;
	}

	/**
	 * The category pill label — the first `genre` term name, else the CPT type label.
	 * Impure (term + Terms registry reads).
	 *
	 * @param \WP_Post $post The bydrae.
	 * @return string
	 */
	private static function categoryLabel( \WP_Post $post ): string {
		$terms = get_the_terms( $post, Taxonomies::GENRE );

		if ( is_array( $terms ) ) {
			foreach ( $terms as $term ) {
				if ( $term instanceof \WP_Term && '' !== $term->name ) {
					return $term->name;
				}
			}
		}

		return Terms::label( $post->post_type );
	}

	/**
	 * A trimmed excerpt for the card body. Impure (WP excerpt helpers).
	 *
	 * @param \WP_Post $post The bydrae.
	 * @return string
	 */
	private static function excerptFor( \WP_Post $post ): string {
		if ( has_excerpt( $post ) ) {
			return (string) get_the_excerpt( $post );
		}

		return (string) wp_trim_words( wp_strip_all_tags( (string) $post->post_content ), 32, '…' );
	}

	/**
	 * Block render callback. Reads the (seam or live) stream, composes. Thin impure
	 * shell over the pure {@see toHtml()}.
	 *
	 * @return string
	 */
	public static function render(): string {
		$data = apply_filters( self::DATA_FILTER, null );

		if ( is_array( $data ) ) {
			return self::toHtml( $data );
		}

		return self::toHtml( self::stream() );
	}

	/**
	 * Build the featured-section HTML for the given items. Pure — read-time /
	 * count formatters + Terms + escaping only.
	 *
	 * Defensive by contract: the item list may come from the {@see DATA_FILTER} seam
	 * (arbitrary input), so each row is guarded to be an array with a non-empty title.
	 * Collapses to '' when nothing survives — the WHOLE section (header included)
	 * disappears (owner decision: empty feed hides entirely; brownfield data means it
	 * is never seen). Otherwise: the UPPERCASE eyebrow + serif title + focusable
	 * "Sien alle skrywes" link, then the asymmetric grid with the first card featured
	 * (spans two columns).
	 *
	 * @param array<array-key, mixed> $items The card rows (list of associative rows).
	 * @return string
	 */
	public static function toHtml( array $items ): string {
		$rows = array();

		foreach ( $items as $item ) {
			if ( is_array( $item ) && '' !== trim( (string) ( $item['title'] ?? '' ) ) ) {
				$rows[] = $item;
			}
		}

		if ( array() === $rows ) {
			return '';
		}

		$base     = 'ink-uitgesoekte-bydraes';
		$title_id = $base . '__titel';

		// Heading copy: "In die kollig" replaces "Hierdie week se uitgesoektes" on a
		// direct product-owner instruction (2026-09-05). The eyebrow above it ("Die
		// redakteur se keuse") was explicitly left unchanged in the same instruction.
		// The "Sien alle skrywes" link now reads through the {@see Terms} registry
		// instead of duplicating the literal — the house single-source convention;
		// the same string is already served from there to the reading-page author
		// card ({@see \Ink\Social\ReadingAuthorCard}), and the two had drifted apart
		// as independent literals.
		$header = '<div class="' . esc_attr( $base . '__kop' ) . '" data-audit-id="featured-head">'
			. '<div class="' . esc_attr( $base . '__kop-teks' ) . '" data-audit-id="featured-head-text">'
			. '<span class="' . esc_attr( $base . '__boskrif ink-eyebrow' ) . '" data-audit-id="featured-eyebrow">' . esc_html__( 'Die redakteur se keuse', 'ink-core' ) . '</span>'
			. '<h2 id="' . esc_attr( $title_id ) . '" class="' . esc_attr( $base . '__titel ink-heading-h2-section' ) . '" data-audit-id="featured-h2">'
			. esc_html__( 'In die kollig', 'ink-core' ) . '</h2>'
			. '</div>'
			. '<a class="' . esc_attr( $base . '__alles ink-link ink-link--slide' ) . '" data-audit-id="featured-all-link" href="' . esc_url( self::allWorksUrl() ) . '">'
			. esc_html( Terms::label( 'sien_alle_werke' ) ) . '</a>'
			. '</div>';

		$cards = '';

		// Fidelity-audit join keys: the featured (spanning) card and the first standard
		// card only, mirroring the design (maps/tuisblad.csv).
		$audit_prefixes = array( 'featured-lead', 'featured-card' ); // Both are standard cards now; see MAX_ITEMS.

		foreach ( $rows as $index => $item ) {
			$cards .= self::cardHtml( $item, $audit_prefixes[ $index ] ?? '' );
		}

		return '<section class="' . esc_attr( $base . ' alignfull ink-band' ) . '" data-audit-id="featured" aria-labelledby="' . esc_attr( $title_id ) . '">'
			. '<div class="' . esc_attr( $base . '__houer ink-container' ) . '" data-audit-id="featured-container">'
			. $header
			. '<ul class="' . esc_attr( $base . '__rooster' ) . '" data-audit-id="featured-grid">' . $cards . '</ul>'
			. '<a class="' . esc_attr( $base . '__alles-mobiel ink-link' ) . '" data-audit-id="featured-all-link-mobile" href="' . esc_url( self::allWorksUrl() ) . '">'
			. esc_html( Terms::label( 'sien_alle_werke' ) ) . ' →</a>'
			. '<div class="' . esc_attr( $base . '__verder' ) . '">'
			. '<a class="ink-link ink-link--slide" href="' . esc_url( self::trainingUrl() ) . '">' . esc_html__( 'Leer verder', 'ink-core' ) . ' →</a>'
			. '</div>'
			. '</div></section>';
	}

	/**
	 * One featured-work card: the shared work card ({@see WorkCard}), with the first genre term
	 * (else the type label) as the pill and the post type for its tone. Pure.
	 *
	 * @param array<array-key, mixed> $item The card row.
	 * @param string                  $aid  The fidelity-audit id prefix, or '' for none.
	 * @return string
	 */
	private static function cardHtml( array $item, string $aid = '' ): string {
		return WorkCard::html(
			array(
				'title'           => (string) ( $item['title'] ?? '' ),
				'permalink'       => (string) ( $item['url'] ?? '' ),
				'genre'           => (string) ( $item['category'] ?? '' ),
				'type'            => (string) ( $item['category_slug'] ?? '' ),
				'read_minutes'    => (int) ( $item['read_minutes'] ?? 0 ),
				'excerpt'         => (string) ( $item['excerpt'] ?? '' ),
				'author'          => (string) ( $item['author'] ?? '' ),
				'author_url'      => (string) ( $item['author_url'] ?? '' ),
				'author_date'     => (string) ( $item['date_label'] ?? '' ),
				'author_date_iso' => (string) ( $item['date_iso'] ?? '' ),
				'avatar_url'      => (string) ( $item['avatar_url'] ?? '' ),
				'audit'           => $aid,
			)
		);
	}

	/**
	 * The "Sien alle skrywes" target — the Ontdek browse hub. Impure (URL builder).
	 *
	 * @return string
	 */
	private static function allWorksUrl(): string {
		return home_url( '/ontdek' );
	}

	/**
	 * The "Leer verder" target: the Opleiding hub. Impure (URL builder).
	 *
	 * @return string
	 */
	private static function trainingUrl(): string {
		return home_url( '/opleiding/' );
	}
}
