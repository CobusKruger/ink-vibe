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
	 * Keys: `title`, `permalink` (required); `genre` (the pill label), `type` (the bydrae post type,
	 * for the genre tone), `read_label` (e.g. "3 min"), `excerpt`, `author`, `avatar_url`,
	 * `extra_class`, `audit` (fidelity-audit prefix, first card only).
	 *
	 * @param array<string, string> $card The card data.
	 * @return string
	 */
	public static function html( array $card ): string {
		$title     = (string) ( $card['title'] ?? '' );
		$permalink = (string) ( $card['permalink'] ?? '' );
		$genre     = (string) ( $card['genre'] ?? '' );
		$tone      = GenreTone::forType( (string) ( $card['type'] ?? '' ) );
		$read      = (string) ( $card['read_label'] ?? '' );
		$excerpt   = (string) ( $card['excerpt'] ?? '' );
		$author    = (string) ( $card['author'] ?? '' );
		$avatar    = (string) ( $card['avatar_url'] ?? '' );
		$extra     = (string) ( $card['extra_class'] ?? '' );
		$audit     = (string) ( $card['audit'] ?? '' );

		$aid = static fn ( string $suffix ): string => '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . $suffix ) . '"' : '';

		$meta = '';

		if ( '' !== $genre || '' !== $read ) {
			$meta = '<div class="ink-work-card__meta"' . $aid( '-meta' ) . '>';

			if ( '' !== $genre ) {
				$meta .= '<span class="ink-work-card__genre ink-pill' . ( '' !== $tone ? ' ' . esc_attr( $tone ) : ' ink-tone-muted' ) . '"' . $aid( '-badge' ) . '>' . esc_html( $genre ) . '</span>';
			}

			if ( '' !== $read ) {
				$meta .= '<span class="ink-work-card__leestyd ink-meta"' . $aid( '-time' ) . '>' . self::icon( self::ICON_CLOCK )
					. '<span>' . esc_html( $read ) . '</span></span>';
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
			$author_html .= '<span class="ink-work-card__outeur"' . $aid( '-author' ) . '>' . esc_html( $author ) . '</span>';
		}

		return '<li class="ink-card ink-work-card' . ( '' !== $extra ? ' ' . esc_attr( $extra ) : '' ) . '"' . $aid( '' ) . '>'
			. '<div class="ink-work-card__inhoud"' . $aid( '-body' ) . '>'
			. $meta
			. '<a class="ink-work-card__titel ink-heading-h3-card"' . $aid( '-title' ) . ' href="' . esc_url( $permalink ) . '">' . esc_html( $title ) . '</a>'
			. $excerpt_html
			. '<div class="ink-work-card__voet"' . $aid( '-footer' ) . '>'
			. '<span class="ink-work-card__skrywer">' . $author_html . '</span>'
			. '<a class="ink-work-card__lees"' . $aid( '-read' ) . ' href="' . esc_url( $permalink ) . '" tabindex="-1" aria-hidden="true">'
			. esc_html__( 'Lees', 'ink-core' ) . self::icon( self::ICON_ARROW ) . '</a>'
			. '</div></div></li>';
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
