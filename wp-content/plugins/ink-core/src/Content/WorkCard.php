<?php
/**
 * The work card: the one card for a piece of writing.
 *
 * Built on the archive card (Biblioteek, Opleiding, Uitdagings, the writer page): genre pill and
 * reading time on top, the title, a clamped excerpt, and a ruled footer with the author and a
 * "Lees" link. The design system's WorkCard component is the spec; the styles are `ink-work-card`
 * in the theme's primitives.css. New listings build their cards here instead of writing another
 * one-off card.
 *
 * @package Ink\Content
 */

declare(strict_types=1);

namespace Ink\Content;

defined( 'ABSPATH' ) || exit;

/**
 * Renders a work card as an `<li>`. Pure: escaping only.
 */
final class WorkCard {

	private const ICON_CLOCK = '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>';
	private const ICON_ARROW = '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>';

	/**
	 * One work card.
	 *
	 * Keys: `title` (required); `permalink` (without one the title is plain text and there is no
	 * "Lees" link); `genre` (the pill label), `type` (the bydrae post type, for the genre tone) or `tone` (a tone class that wins over it, e.g. `ink-tone-accent`),
	 * `read_minutes` (whole minutes, shown as "3 min"; 0 or absent shows none), `date` (a ready label),
	 * `excerpt`, `author`, `author_url`, `avatar_url`, `author_date` (a ready label shown under the author's name, in a
	 * `<time>`; with `author_date_iso` for its `datetime`; needs an author), `actions_html` (trusted markup for a row of
	 * actions under the footer, e.g. the writer's own pin and edit buttons), `extra_class`,
	 * `audit` (fidelity-audit prefix, first card only). The card is text only: it never shows an image.
	 *
	 * @param array<string, string|int> $card The card data.
	 * @return string
	 */
	public static function html( array $card ): string {
		$title       = (string) ( $card['title'] ?? '' );
		$permalink   = (string) ( $card['permalink'] ?? '' );
		$genre       = (string) ( $card['genre'] ?? '' );
		$tone        = '' !== (string) ( $card['tone'] ?? '' ) ? (string) $card['tone'] : GenreTone::forType( (string) ( $card['type'] ?? '' ) );
		$read        = self::readLabel( (int) ( $card['read_minutes'] ?? 0 ) );
		$date        = (string) ( $card['date'] ?? '' );
		$excerpt     = (string) ( $card['excerpt'] ?? '' );
		$author      = (string) ( $card['author'] ?? '' );
		$avatar      = (string) ( $card['avatar_url'] ?? '' );
		$author_url  = (string) ( $card['author_url'] ?? '' );
		$author_date = (string) ( $card['author_date'] ?? '' );
		$author_iso  = (string) ( $card['author_date_iso'] ?? '' );
		$actions     = (string) ( $card['actions_html'] ?? '' );
		$extra       = (string) ( $card['extra_class'] ?? '' );
		$audit       = (string) ( $card['audit'] ?? '' );

		$aid = static fn ( string $suffix ): string => '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . $suffix ) . '"' : '';

		$meta = '';

		if ( '' !== $genre || '' !== $read || '' !== $date ) {
			$meta = '<div class="ink-work-card__meta"' . $aid( '-meta' ) . '>';

			if ( '' !== $genre ) {
				$meta .= '<span class="ink-work-card__genre ink-pill' . ( '' !== $tone ? ' ' . esc_attr( $tone ) : ' ink-tone-muted' ) . '"' . $aid( '-badge' ) . '>' . esc_html( $genre ) . '</span>';
			}

			if ( '' !== $read ) {
				$meta .= '<span class="ink-work-card__leestyd ink-meta"' . $aid( '-time' ) . '>' . self::icon( self::ICON_CLOCK )
					. '<span>' . esc_html( $read ) . '</span></span>';
			}

			if ( '' !== $date ) {
				$meta .= '<span class="ink-work-card__datum ink-meta"' . $aid( '-date' ) . '>' . esc_html( $date ) . '</span>';
			}

			$meta .= '</div>';
		}

		$excerpt_html = '' !== $excerpt
			? '<p class="ink-work-card__uittreksel"' . $aid( '-excerpt' ) . '>' . esc_html( $excerpt ) . '</p>'
			: '';

		$author_html = '';

		if ( '' !== $avatar ) {
			$author_html .= '<img class="ink-work-card__foto ink-avatar ink-avatar--32"' . $aid( '-avatar' ) . ' src="' . esc_url( $avatar ) . '" alt="' . esc_attr( $author ) . '" width="32" height="32" loading="lazy" decoding="async" />';
		}

		if ( '' !== $author ) {
			$name_html = '' !== $author_url
				? '<a class="ink-work-card__outeur"' . $aid( '-author' ) . ' href="' . esc_url( $author_url ) . '">' . esc_html( $author ) . '</a>'
				: '<span class="ink-work-card__outeur"' . $aid( '-author' ) . '>' . esc_html( $author ) . '</span>';

			// The board's `ink-datum-stapel`: the name with the publishing date stacked under it.
			$author_html .= '' === $author_date
				? $name_html
				: '<span class="ink-datum-stapel">' . $name_html
					. '<time' . ( '' === $author_iso ? '' : ' datetime="' . esc_attr( $author_iso ) . '"' ) . $aid( '-author-date' ) . '>' . esc_html( $author_date ) . '</time></span>';
		}

		$title_html = '' !== $permalink
			? '<a class="ink-work-card__titel ink-heading-h3-card"' . $aid( '-title' ) . ' href="' . esc_url( $permalink ) . '">' . esc_html( $title ) . '</a>'
			: '<span class="ink-work-card__titel ink-heading-h3-card"' . $aid( '-title' ) . '>' . esc_html( $title ) . '</span>';

		$lees_html = '' !== $permalink
			? '<a class="ink-work-card__lees"' . $aid( '-read' ) . ' href="' . esc_url( $permalink ) . '" tabindex="-1" aria-hidden="true">'
				. esc_html__( 'Lees', 'ink-core' ) . self::icon( self::ICON_ARROW ) . '</a>'
			: '';

		$actions_html = '' !== $actions ? '<div class="ink-work-card__aksies"' . $aid( '-actions' ) . '>' . $actions . '</div>' : '';

		return '<li class="ink-card ink-work-card' . ( '' !== $extra ? ' ' . esc_attr( $extra ) : '' ) . '"' . $aid( '' ) . '>'
			. '<div class="ink-work-card__inhoud"' . $aid( '-body' ) . '>'
			. $meta
			. $title_html
			. $excerpt_html
			. '<div class="ink-work-card__voet"' . $aid( '-footer' ) . '>'
			. '<span class="ink-work-card__skrywer">' . $author_html . '</span>'
			. $lees_html
			. '</div>'
			. $actions_html
			. '</div></li>';
	}

	/**
	 * Reading time in whole minutes for a body of text (words at 200 a minute, rounded up, at
	 * least 1; 0 for an empty body). The same rule as `Ink\Discovery\ReadingTime`, kept here so
	 * every module that builds a card can use it without a new module dependency. Pure.
	 *
	 * @param string $text The body text, markup already stripped.
	 * @return int
	 */
	public static function minutesFromText( string $text ): int {
		$words = (int) preg_match_all( '/\S+/u', $text );

		return $words > 0 ? max( 1, (int) ceil( $words / 200 ) ) : 0;
	}

	/**
	 * The reading-time label ("3 min"), or '' without minutes. Pure.
	 *
	 * @param int $minutes Whole minutes.
	 * @return string
	 */
	private static function readLabel( int $minutes ): string {
		/* translators: %d: the estimated reading time in whole minutes. */
		return $minutes > 0 ? sprintf( _n( '%d min', '%d min', $minutes, 'ink-core' ), $minutes ) : '';
	}

	/**
	 * A decorative inline icon.
	 *
	 * @param string $paths The SVG paths.
	 * @return string
	 */
	private static function icon( string $paths ): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ink-icon" aria-hidden="true" focusable="false">' . $paths . '</svg>';
	}
}
