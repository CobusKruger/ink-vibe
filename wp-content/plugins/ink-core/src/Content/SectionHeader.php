<?php
/**
 * The section header: eyebrow, section title and an optional link on the right.
 *
 * Two alignments, both kept (design system deviation 1.7): left with a link ("Sien alles"),
 * and centred. Replaces the per-page section headers of different sizes; use `heading-small` or
 * a card heading only for a header inside a card.
 *
 * @package Ink\Content
 */

declare(strict_types=1);

namespace Ink\Content;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the section header. Pure: escaping only.
 */
final class SectionHeader {

	/**
	 * The header.
	 *
	 * Keys: `title` (required); `eyebrow`, `link_label` + `link_url` (left alignment only),
	 * `align` (`left` default, or `center`), `audit` (fidelity-audit prefix), `sub` (a muted line under the
	 * title), `icon` (trusted SVG markup from {@see Markup::icon()}; the eyebrow becomes the kicker row) and
	 * `tone` (`gold` colours the eyebrow).
	 *
	 * @param array<string, string> $args The header parts.
	 * @return string
	 */
	public static function html( array $args ): string {
		$title      = (string) ( $args['title'] ?? '' );
		$eyebrow    = (string) ( $args['eyebrow'] ?? '' );
		$link_label = (string) ( $args['link_label'] ?? '' );
		$link_url   = (string) ( $args['link_url'] ?? '' );
		$centre     = 'center' === ( $args['align'] ?? 'left' );
		$audit      = (string) ( $args['audit'] ?? '' );
		$sub        = (string) ( $args['sub'] ?? '' );
		$icon       = (string) ( $args['icon'] ?? '' );
		$gold       = 'gold' === ( $args['tone'] ?? '' );

		$aid = static fn ( string $suffix ): string => '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . $suffix ) . '"' : '';

		$link = ( ! $centre && '' !== $link_label && '' !== $link_url )
			? '<a class="ink-section-header__skakel ink-link ink-link--slide" href="' . esc_url( $link_url ) . '"' . $aid( '-link' ) . '>' . esc_html( $link_label ) . '</a>'
			: '';

		$eyebrow_class = 'ink-eyebrow' . ( '' !== $icon ? ' ink-eyebrow--kicker' : '' ) . ( $gold ? ' ink-eyebrow--gold' : '' );
		$eyebrow_html  = '' === $icon ? esc_html( $eyebrow ) : $icon . '<span>' . esc_html( $eyebrow ) . '</span>';

		return '<div class="ink-section-header' . ( $centre ? ' ink-section-header--middel' : '' ) . ( '' !== $sub ? ' ink-section-header--sub' : '' ) . '"' . $aid( '' ) . '>'
			. '<div class="ink-section-header__teks">'
			. ( '' !== $eyebrow ? '<p class="' . $eyebrow_class . '"' . $aid( '-eyebrow' ) . '>' . $eyebrow_html . '</p>' : '' )
			. ( '' !== $title ? '<h2 class="ink-section-header__titel ink-heading-h2-section"' . $aid( '-h2' ) . '>' . esc_html( $title ) . '</h2>' : '' )
			. ( '' !== $sub ? '<p class="ink-section-header__sub has-muted-text-color"' . $aid( '-sub' ) . '>' . esc_html( $sub ) . '</p>' : '' )
			. '</div>'
			. $link
			. '</div>';
	}
}
