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
	 * e.g. a search form), `audit` (fidelity-audit prefix).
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

		$aid = static fn ( string $suffix ): string => '' !== $audit ? ' data-audit-id="' . esc_attr( $audit . $suffix ) . '"' : '';

		return '<header class="ink-archive-header ink-band ink-band--intro ink-band--flush"' . $aid( '' ) . '>'
			. '<div class="ink-container"' . $aid( '-container' ) . '>'
			. ( '' !== $eyebrow ? '<p class="ink-eyebrow"' . $aid( '-eyebrow' ) . '>' . esc_html( $eyebrow ) . '</p>' : '' )
			. '<h1 class="ink-heading-h1-index"' . $aid( '-h1' ) . '>' . esc_html( $title ) . '</h1>'
			. ( '' !== $subtitle ? '<p class="ink-archive-header__ondertitel"' . $aid( '-subtitle' ) . '>' . esc_html( $subtitle ) . '</p>' : '' )
			. $after
			. '</div></header>';
	}
}
