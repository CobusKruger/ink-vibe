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
	 * `tone` (`gold` colours the eyebrow), `eyebrow_style` (`card`: the upright sentence-case eyebrow with a
	 * 20px icon beside it, instead of the italic kicker), `roomy` (`1`: 16px gaps around the title and a
	 * 1.625 line-height subtitle), `gap` (the space below, a px, rem or ch length) and `max` (the widest the
	 * header gets, same units).
	 *
	 * @param array<string, string|bool|list<string>> $args The header parts.
	 * @return string
	 */
	public static function html( array $args ): string {
		$title      = (string) ( $args['title'] ?? '' );
		$eyebrow    = (string) ( $args['eyebrow'] ?? '' );
		$link_label = (string) ( $args['link_label'] ?? '' );
		$link_url   = (string) ( $args['link_url'] ?? '' );
		$centre     = 'center' === ( $args['align'] ?? 'left' );
		$audit      = (string) ( $args['audit'] ?? '' );
		$subs       = array_values( array_filter( array_map( 'trim', array_map( 'strval', (array) ( $args['sub'] ?? array() ) ) ), static fn ( string $p ): bool => '' !== $p ) );
		$sub        = implode( '', $subs );
		$icon       = (string) ( $args['icon'] ?? '' );
		$gold       = 'gold' === ( $args['tone'] ?? '' );
		$card       = 'card' === ( $args['eyebrow_style'] ?? '' );
		$roomy      = ! empty( $args['roomy'] );
		$style      = self::lengths(
			array(
				'gap' => (string) ( $args['gap'] ?? '' ),
				'max' => (string) ( $args['max'] ?? '' ),
			)
		);

		$aid = static fn ( string $suffix ): string => '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . $suffix ) . '"' : '';

		$link = ( ! $centre && '' !== $link_label && '' !== $link_url )
			? '<a class="ink-section-header__skakel ink-link ink-link--slide" href="' . esc_url( $link_url ) . '"' . $aid( '-link' ) . '>' . esc_html( $link_label ) . '</a>'
			: '';

		$eyebrow_class = 'ink-eyebrow' . ( '' !== $icon ? ' ink-eyebrow--kicker' : '' ) . ( $gold ? ' ink-eyebrow--gold' : '' );
		$eyebrow_html  = '' === $icon ? esc_html( $eyebrow ) : $icon . '<span>' . esc_html( $eyebrow ) . '</span>';
		$eyebrow_block = '' === $eyebrow ? '' : '<p class="' . $eyebrow_class . '"' . $aid( '-eyebrow' ) . '>' . $eyebrow_html . '</p>';

		if ( $card && '' !== $eyebrow ) {
			$eyebrow_block = '<div class="ink-section-header__kop">' . $icon
				. '<span class="ink-eyebrow ink-eyebrow--card' . ( $gold ? ' ink-eyebrow--gold' : '' ) . '"' . $aid( '-eyebrow' ) . '>' . esc_html( $eyebrow ) . '</span></div>';
		}

		$sub_html = '';

		foreach ( $subs as $i => $paragraph ) {
			$sub_html .= '<p class="ink-section-header__sub has-muted-text-color"' . $aid( 0 === $i ? '-sub' : '-sub-' . ( $i + 1 ) ) . '>' . esc_html( $paragraph ) . '</p>';
		}

		return '<div class="ink-section-header' . ( $centre ? ' ink-section-header--middel' : '' ) . ( '' !== $sub ? ' ink-section-header--sub' : '' ) . ( $roomy ? ' ink-section-header--ruim' : '' ) . '"' . ( '' !== $style ? ' style="' . esc_attr( $style ) . '"' : '' ) . $aid( '' ) . '>'
			. '<div class="ink-section-header__teks">'
			. $eyebrow_block
			. ( '' !== $title ? '<h2 class="ink-section-header__titel ink-heading-h2-section"' . $aid( '-h2' ) . '>' . esc_html( $title ) . '</h2>' : '' )
			. $sub_html
			. '</div>'
			. $link
			. '</div>';
	}

	/**
	 * The custom properties for a gap and a max width, only for plain lengths.
	 *
	 * @param array<string, string> $values Keys `gap` and `max`.
	 * @return string
	 */
	private static function lengths( array $values ): string {
		$css = '';

		foreach ( $values as $key => $value ) {
			if ( 1 === preg_match( '/^\d+(?:\.\d+)?(?:px|rem|ch)$/', $value ) ) {
				$css .= '--ink-section-header-' . $key . ':' . $value . ';';
			}
		}

		return $css;
	}
}
