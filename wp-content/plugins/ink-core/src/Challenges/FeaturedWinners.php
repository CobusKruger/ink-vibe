<?php
/**
 * Home featured-slot winner spotlight + featured-feed ordering — Story 15.6 (FR-50-R2).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Challenges;

use Ink\I18n\Terms;
use Ink\Kernel\Scalar;

defined( 'ABSPATH' ) || exit;

/**
 * The `ink/wenner-kollig` block: the winners section of Tuis.
 *
 * Its payload comes from {@see self::FEATURED_FILTER}, which {@see WinnersPost::featured()}
 * hooks; a round with no placed winner collapses the section.
 *
 * DIVERGENCE (accepted, D10, handoff permitted #1): five cards in pairs, not the design's two:
 * Goud Gedig + Storie, Silwer Gedig + Artikel, then Brons Gedig and a "Lees vorige wenners" link
 * to the Ontdek Wenners view (owner, 2026-11-06). **Pair by type, not position:** the design's
 * `winner-card` is the prose card and `winner-gedig-card` the poem, and the design puts prose left
 * where D10 puts Gedig left, so horizontal position drift on those ids is expected. The second
 * pair repeats the recipes with no ids: the design has no node for it, and a repeated id stops the
 * diff.
 *
 * Copy: D10 labels, not "Best Story" (`03-tuis` §5). `Lees die volledige storie` is ratified for
 * the older "Read Full Story"; the current design says "Read Story", and README E1 gives
 * `Lees storie`.
 *
 * Conflation-clean: zero `Ink\Entitlement`; viewing published results is open.
 *
 * @package Ink\Core
 */
final class FeaturedWinners {

	/**
	 * The server block name (single source for the renderer + the theme embed).
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/wenner-kollig';

	/**
	 * The filter supplying the section's payload. Null or empty collapses the section.
	 *
	 * @var string
	 */
	public const FEATURED_FILTER = 'ink_home_featured_winner';

	private const ICON_CROWN   = '<path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/>';
	private const ICON_AWARD   = '<path d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"/><circle cx="12" cy="8" r="6"/>';
	private const ICON_FEATHER = '<path d="M12.67 19a2 2 0 0 0 1.416-.588l6.154-6.172a6 6 0 0 0-8.49-8.49L5.586 9.914A2 2 0 0 0 5 11.328V18a1 1 0 0 0 1 1z"/><path d="M16 8 2 22"/><path d="M17.5 15H9"/>';
	private const ICON_ARROW   = '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>';

	/**
	 * Register the server block.
	 *
	 * Invoked from {@see Module::register()}, which the Kernel already dispatches
	 * on `init` — so `registerBlock()` is called DIRECTLY here rather than nesting
	 * a second `add_action( 'init', … )` from within the running `init` hook.
	 */
	public function register(): void {
		self::registerBlock();
	}

	/**
	 * Register the `ink/wenner-kollig` dynamic block.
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
	 * Block render callback. Reads the payload and renders the section; collapses to nothing
	 * with no winner.
	 *
	 * @return string
	 */
	public static function render(): string {
		$featured = apply_filters( self::FEATURED_FILTER, null );

		return self::toHtml( is_array( $featured ) ? $featured : array() );
	}

	/**
	 * The slots in D10's order. Pure (Terms).
	 *
	 * @return array<string, array{prefix:string, poem:bool, icon:string, label:string, button:string}>
	 */
	private static function slots(): array {
		$lees_gedig  = __( 'Lees gedig', 'ink-core' );
		$lees_storie = __( 'Lees storie', 'ink-core' );

		return array(
			'goud-gedig'   => array(
				'prefix' => 'winner-gedig',
				'poem'   => true,
				'icon'   => self::ICON_CROWN,
				'label'  => Terms::label( 'gedig' ),
				'button' => $lees_gedig,
			),
			'storie'       => array(
				'prefix' => 'winner',
				'poem'   => false,
				'icon'   => self::ICON_CROWN,
				'label'  => Terms::label( 'storie' ),
				'button' => $lees_storie,
			),
			'silwer-gedig' => array(
				'prefix' => '',
				'poem'   => true,
				'icon'   => self::ICON_AWARD,
				'label'  => Terms::label( 'gedig' ),
				'button' => $lees_gedig,
				'tier'   => 'silwer',
				'small'  => true,
			),
			'artikel'      => array(
				'prefix' => '',
				'poem'   => false,
				'icon'   => self::ICON_CROWN,
				'label'  => Terms::label( 'artikel' ),
				'button' => __( 'Lees artikel', 'ink-core' ),
			),
			'brons-gedig'  => array(
				'prefix' => '',
				'poem'   => true,
				'icon'   => self::ICON_AWARD,
				'label'  => Terms::label( 'gedig' ),
				'button' => $lees_gedig,
				'tier'   => 'brons',
				'small'  => true,
			),
		);
	}

	/**
	 * The winner card for a placed work of any round (the Ontdek Wenners view). Impure (post reads).
	 * '' for a missing post or a type with no card.
	 *
	 * @param int $post_id The winning work.
	 * @return string
	 */
	public static function cardForPost( int $post_id ): string {
		$post = $post_id > 0 ? get_post( $post_id ) : null;

		if ( ! $post instanceof \WP_Post ) {
			return '';
		}

		$slot = self::slotFor( $post->post_type, Scalar::asString( get_post_meta( $post_id, Entry::GRADERING_META_KEY, true ) ) );

		if ( null === $slot ) {
			return '';
		}

		$user_id = (int) $post->post_author;

		return self::cardHtml(
			array(
				'title'      => (string) get_the_title( $post ),
				'url'        => (string) get_permalink( $post ),
				'author'     => (string) get_the_author_meta( 'display_name', $user_id ),
				'quote'      => RoundResults::excerptFor( $post ),
				'avatar_url' => (string) get_avatar_url( $user_id, array( 'size' => 96 ) ),
				'win_label'  => self::winLabel( WinRecords::countThroughRound( $user_id, WinRecords::roundOfWin( $post_id, $user_id ) ) ),
				'date_iso'   => self::publishedIso( $post ),
				'date_label' => self::publishedLabel( $post ),
			),
			$slot
		);
	}

	/**
	 * The card definition for a winning work of any round, for the Ontdek Wenners view. Pure (Terms).
	 * A Gedig carries its Gradering in the label (Meester counts as Goud, D11); anything else its type.
	 * No audit ids: those belong to the home cards.
	 *
	 * @param string $category The work's post type.
	 * @param string $tier     The entry-time Gradering, or ''.
	 * @return array{prefix:string, poem:bool, icon:string, label:string, button:string, tier?:string}|null Null for a type with no card.
	 */
	public static function slotFor( string $category, string $tier ): ?array {
		$tier = 'meester' === $tier ? 'goud' : $tier;

		switch ( $category ) {
			case 'gedig':
				return array(
					'prefix' => '',
					'poem'   => true,
					'icon'   => in_array( $tier, array( 'brons', 'silwer' ), true ) ? self::ICON_AWARD : ( 'goud' === $tier ? self::ICON_CROWN : self::ICON_FEATHER ),
					'label'  => Terms::label( 'gedig' ),
					'button' => __( 'Lees gedig', 'ink-core' ),
					'tier'   => in_array( $tier, array( 'brons', 'silwer' ), true ) ? $tier : 'goud',
				);
			case 'storie':
				return array(
					'prefix' => '',
					'poem'   => false,
					'icon'   => self::ICON_CROWN,
					'label'  => Terms::label( 'storie' ),
					'button' => __( 'Lees storie', 'ink-core' ),
				);
			case 'artikel':
				return array(
					'prefix' => '',
					'poem'   => false,
					'icon'   => self::ICON_CROWN,
					'label'  => Terms::label( 'artikel' ),
					'button' => __( 'Lees artikel', 'ink-core' ),
				);
			default:
				return null;
		}
	}

	/**
	 * The section. Collapses to '' with no winner: no empty band, no placeholder. Pure.
	 *
	 * @param array<string, mixed> $featured The payload ({@see WinnersPost::featuredPayload()}).
	 * @return string
	 */
	public static function toHtml( array $featured ): string {
		$slots = is_array( $featured['slots'] ?? null ) ? $featured['slots'] : array();
		$cards = '';

		foreach ( self::slots() as $key => $slot ) {
			if ( is_array( $slots[ $key ] ?? null ) ) {
				$cards .= self::cardHtml( $slots[ $key ], $slot );
			}
		}

		if ( '' === $cards ) {
			return '';
		}

		$month = (string) ( $featured['month'] ?? '' );
		$theme = (string) ( $featured['theme'] ?? '' );
		/* translators: %s: the round's month, e.g. "Oktober". */
		$eyebrow = ( '' !== $month ? sprintf( __( '%s-uitdaging', 'ink-core' ), $month ) . ' · ' : '' ) . '"' . $theme . '"';

		// The grid's last cell: previous winners are the Ontdek page's Wenners view.
		$vorige = '<div class="ink-wenners__vorige">'
			. '<a class="ink-link ink-link--slide" href="' . esc_url( self::previousWinnersUrl() ) . '">' . esc_html__( 'Lees vorige wenners', 'ink-core' ) . ' →</a>'
			. '</div>';

		return '<section class="ink-band alignfull" data-audit-id="challenge">'
			. '<div class="ink-container" data-audit-id="challenge-container">'
			. '<div class="ink-wenners__kop" data-audit-id="challenge-head">'
			. self::icon( self::ICON_CROWN, 'challenge-head-icon', 'ink-wenners__kop-ikoon' )
			. '<span class="ink-eyebrow ink-eyebrow--card ink-eyebrow--gold" data-audit-id="challenge-eyebrow">' . esc_html( $eyebrow ) . '</span>'
			. '</div>'
			. '<h2 class="ink-heading-h2-section ink-wenners__titel" data-audit-id="challenge-h2">' . esc_html__( 'Onlangse wenners', 'ink-core' ) . '</h2>'
			. '<div class="ink-wenners__rooster" data-audit-id="challenge-grid">' . $cards . $vorige . '</div>'
			. '</div></section>';
	}

	/**
	 * The work's publishing date for the card's `<time datetime>` (the date it was published,
	 * not the competition date; WinnerCard README). Impure (post read).
	 *
	 * @param \WP_Post $post The winning work.
	 * @return string `Y-m-d`.
	 */
	public static function publishedIso( \WP_Post $post ): string {
		return (string) get_post_time( 'Y-m-d', false, $post );
	}

	/**
	 * The same date as shown: "14 Nov 2026". Impure (post read).
	 *
	 * @param \WP_Post $post The winning work.
	 * @return string
	 */
	public static function publishedLabel( \WP_Post $post ): string {
		return (string) get_the_date( 'j M Y', $post );
	}

	/**
	 * The "Nth wen" label; '' for no count. `ui-copy-translations.md` gives "3de wen"; the
	 * ordinal follows Afrikaans spelling: 1ste, 8ste and 20ste on, -de otherwise. Pure.
	 *
	 * @param int $count The writer's win count as of this win ({@see WinRecords::countThroughRound()}).
	 * @return string
	 */
	public static function winLabel( int $count ): string {
		if ( $count <= 0 ) {
			return '';
		}

		$ordinal = $count . ( 1 === $count || 8 === $count || $count >= 20 ? 'ste' : 'de' );

		/* translators: %s: an ordinal, e.g. "3de". */
		return sprintf( __( '%s wen', 'ink-core' ), $ordinal );
	}

	/**
	 * One winner card. Only the two slots with a design counterpart carry audit ids. Pure.
	 *
	 * @param array<string, mixed>                                                                                 $winner The slot's view.
	 * @param array{prefix:string, poem:bool, icon:string, label:string, button:string, tier?:string, small?:bool} $slot   The slot's definition.
	 * @return string
	 */
	public static function cardHtml( array $winner, array $slot ): string {
		$prefix = $slot['prefix'];
		// The design's treatment per Gradering: Goud is the base recipe;
		// Silwer and Brons swap the surface and the pill, and the lower-tier home cards run smaller (`compact`).
		$tier    = (string) ( $slot['tier'] ?? 'goud' );
		$variant = in_array( $tier, array( 'silwer', 'brons' ), true ) ? $tier : '';
		$card_cl = 'ink-card--winner' . ( '' === $variant ? '' : ' ink-card--winner-' . $variant ) . ( empty( $slot['small'] ) ? '' : ' ink-card--winner-compact' );
		$pill_cl = 'ink-pill ' . ( '' === $variant ? 'ink-pill--tier-gold' : 'ink-pill--tier-' . $variant );
		$aid     = static fn ( string $suffix ): string => self::aid( '' === $prefix ? '' : $prefix . $suffix );
		$icon    = static fn ( string $suffix ): string => '' === $prefix ? '' : $prefix . $suffix;

		$url    = (string) ( $winner['url'] ?? '' );
		$author = (string) ( $winner['author'] ?? '' );
		$quote  = (string) ( $winner['quote'] ?? '' );
		$avatar = (string) ( $winner['avatar_url'] ?? '' );
		$wins   = (string) ( $winner['win_label'] ?? '' );
		$date   = (string) ( $winner['date_label'] ?? '' );
		$iso    = (string) ( $winner['date_iso'] ?? '' );
		// The board's second line: `<time>14 Nov 2026</time> · 169ste wen`; either part may be missing.
		$meta = array_filter(
			array(
				'' === $date ? '' : '<time' . ( '' === $iso ? '' : ' datetime="' . esc_attr( $iso ) . '"' ) . '>' . esc_html( $date ) . '</time>',
				'' === $wins ? '' : esc_html( $wins ),
			),
			static fn ( string $part ): bool => '' !== $part
		);

		$quote_html = $slot['poem']
			? '<p class="ink-accent-block ink-accent-block--poem ink-wenners__aanhaling"' . $aid( '-quote' ) . '>' . esc_html( $quote ) . '</p>'
			: '<p class="ink-wenners__aanhaling ink-wenners__aanhaling--prosa"' . $aid( '-quote' ) . '>' . esc_html( $quote ) . '</p>';

		$avatar_html = '' === $avatar ? '' : '<img class="ink-avatar ink-avatar--gold-ring"' . $aid( '-avatar' ) . ' src="' . esc_url( $avatar ) . '" alt="' . esc_attr( $author ) . '" width="48" height="48" loading="lazy" decoding="async" />';

		$button = '' === $url ? '' : '<a class="ink-btn ink-btn--gold"' . $aid( '-btn' ) . ' href="' . esc_url( $url ) . '">'
			. esc_html( $slot['button'] ) . self::icon( self::ICON_ARROW, $icon( '-btn-icon' ), 'ink-wenners__knoppie-ikoon' ) . '</a>';

		return '<article class="' . $card_cl . ' ink-wenners__kaart"' . $aid( '-card' ) . '>'
			. self::watermark( $variant, $icon( '-watermark' ) )
			. '<span class="' . $pill_cl . ' ink-wenners__kategorie"' . $aid( '-eyebrow' ) . '>'
			. self::icon( $slot['icon'], $icon( '-eyebrow-icon' ) ) . esc_html( $slot['label'] )
			. '</span>'
			. '<h3 class="ink-heading-h2-block ink-wenners__werk"' . $aid( '-title' ) . '>' . esc_html( (string) ( $winner['title'] ?? '' ) ) . '</h3>'
			. $quote_html
			. '<div class="ink-wenners__voet"' . $aid( '-footer' ) . '>'
			. '<div class="ink-wenners__skrywer"' . $aid( '-author' ) . '>'
			. $avatar_html
			. '<div' . $aid( '-author-details' ) . '>'
			. '<p class="ink-wenners__skrywer-naam"' . $aid( '-author-name' ) . '>' . esc_html( $author ) . '</p>'
			. ( array() === $meta ? '' : '<p class="ink-wenners__wenne"' . $aid( '-author-wins' ) . '>' . implode( ' · ', $meta ) . '</p>' )
			. '</div></div>'
			. $button
			. '</div></article>';
	}

	/**
	 * The card's top-right watermark, harmonised per Gradering (owner, 2026-11-07):
	 * a crown for every tier; only the tone differs, from the card variant's CSS. Pure.
	 * Shared with the results page podium cards.
	 *
	 * @param string $variant '' (Goud), 'silwer' or 'brons'.
	 * @param string $id      The audit id, or ''.
	 * @return string
	 */
	public static function watermark( string $variant, string $id = '' ): string {
		return self::icon( self::ICON_CROWN, $id, 'ink-wenners__watermerk' );
	}

	/**
	 * The Ontdek page with its Wenners view selected. Impure (URL builder).
	 *
	 * @return string
	 */
	private static function previousWinnersUrl(): string {
		$base = function_exists( 'home_url' ) ? (string) home_url( '/ontdek/' ) : '/ontdek/';

		return $base . '?werke_sorteer=wenners';
	}

	/**
	 * A ` data-audit-id="…"` attribute, or '' for an empty id. Pure.
	 *
	 * @param string $id The audit id.
	 * @return string
	 */
	private static function aid( string $id ): string {
		return '' === $id ? '' : ' data-audit-id="' . esc_attr( $id ) . '"';
	}

	/**
	 * A decorative inline Lucide icon. `$paths` is a class-internal SVG literal. Pure.
	 *
	 * @param string $paths The inner SVG markup.
	 * @param string $id    The audit id, or ''.
	 * @param string $extra An extra class.
	 * @return string
	 */
	private static function icon( string $paths, string $id = '', string $extra = '' ): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" '
			. 'class="ink-icon' . ( '' === $extra ? '' : ' ' . esc_attr( $extra ) ) . '"' . self::aid( $id ) . ' aria-hidden="true" focusable="false">' . $paths . '</svg>';
	}
}
