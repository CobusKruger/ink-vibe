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
	 * `align` (`left` default, or `center`), `audit` (fidelity-audit prefix).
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

		$aid = static fn ( string $suffix ): string => '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . $suffix ) . '"' : '';

		$link = ( ! $centre && '' !== $link_label && '' !== $link_url )
			? '<a class="ink-section-header__skakel ink-link" href="' . esc_url( $link_url ) . '"' . $aid( '-link' ) . '>' . esc_html( $link_label ) . '</a>'
			: '';

		return '<div class="ink-section-header' . ( $centre ? ' ink-section-header--middel' : '' ) . '"' . $aid( '' ) . '>'
			. '<div class="ink-section-header__teks">'
			. ( '' !== $eyebrow ? '<p class="ink-eyebrow"' . $aid( '-eyebrow' ) . '>' . esc_html( $eyebrow ) . '</p>' : '' )
			. '<h2 class="ink-section-header__titel ink-heading-h2-section"' . $aid( '-h2' ) . '>' . esc_html( $title ) . '</h2>'
			. '</div>'
			. $link
			. '</div>';
	}
}
