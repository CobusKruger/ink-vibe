<?php
/**
 * The archive page header: eyebrow, h1 and subtitle.
 *
 * One header for the archive and index pages (Biblioteek, Opleiding, Ontdek, Uitdagings,
 * Ledegids, ...), built from the shared band, eyebrow and index-heading primitives. The
 * design system's SectionHeader covers the headers inside a page; this one opens it.
 *
 * @package Ink\Content
 */

declare(strict_types=1);

namespace Ink\Content;

defined( 'ABSPATH' ) || exit;

/**
 * Renders the archive header. Pure: escaping only.
 */
final class ArchiveHeader {

	/**
	 * The header.
	 *
	 * Keys: `title` (required); `eyebrow`, `subtitle`, `after` (trusted HTML under the subtitle,
	 * e.g. a search form), `eyebrow_class` (extra eyebrow modifier, e.g. `ink-eyebrow--kicker`),
	 * `eyebrow_html` (trusted HTML inside the eyebrow, e.g. an icon and a span; replaces `eyebrow`),
	 * `icon` (inner SVG paths of a 16px Lucide icon: the eyebrow becomes the kicker, icon then `eyebrow` in a span),
	 * `audit` (fidelity-audit prefix).
	 *
	 * @param array<string, string> $args The header parts.
	 * @return string
	 */
	public static function html( array $args ): string {
		$title    = (string) ( $args['title'] ?? '' );
		$eyebrow  = (string) ( $args['eyebrow'] ?? '' );
		$subtitle = (string) ( $args['subtitle'] ?? '' );
		$after    = (string) ( $args['after'] ?? '' );
		$audit    = (string) ( $args['audit'] ?? '' );
		$eb_class = (string) ( $args['eyebrow_class'] ?? '' );
		$eb_html  = (string) ( $args['eyebrow_html'] ?? '' );
		$compact  = '' !== (string) ( $args['compact'] ?? '' );
		$icon     = (string) ( $args['icon'] ?? '' );

		if ( '' !== $icon && '' === $eb_html && '' !== $eyebrow ) {
			$eb_class = trim( 'ink-eyebrow--kicker ' . $eb_class );
			$eb_html  = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ink-icon" aria-hidden="true" focusable="false"'
				. ( '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . '-eyebrow-icon' ) . '"' : '' ) . '>' . $icon . '</svg>'
				. '<span' . ( '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . '-eyebrow-text' ) . '"' : '' ) . '>' . esc_html( $eyebrow ) . '</span>';
		}

		$aid = static fn ( string $suffix ): string => '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . $suffix ) . '"' : '';

		// The intro band carries the tint and the bottom border; the vertical space is the band's
		// (step) or, for the compact header, the container's.
		return '<header class="ink-archive-header ink-band ink-band--intro ' . ( $compact ? 'ink-band--flush ink-archive-header--kompak' : 'ink-band--step' ) . '"' . $aid( '' ) . '>'
			. '<div class="ink-container"' . $aid( '-container' ) . '>'
			. ( '' !== $eyebrow || '' !== $eb_html ? '<p class="ink-eyebrow' . ( '' !== $eb_class ? ' ' . esc_attr( $eb_class ) : '' ) . '"' . $aid( '-eyebrow' ) . '>' . ( '' !== $eb_html ? $eb_html : esc_html( $eyebrow ) ) . '</p>' : '' )
			. '<h1 class="ink-heading-h1-index"' . $aid( '-h1' ) . '>' . esc_html( $title ) . '</h1>'
			. ( '' !== $subtitle ? '<p class="ink-archive-header__ondertitel"' . $aid( '-subtitle' ) . '>' . esc_html( $subtitle ) . '</p>' : '' )
			. $after
			. '</div></header>';
	}
}
