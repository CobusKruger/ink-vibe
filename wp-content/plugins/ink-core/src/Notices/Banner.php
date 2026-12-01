<?php
/**
 * The Tuis notice banner.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Notices;

defined( 'ABSPATH' ) || exit;

/**
 * The `ink/kennisgewing-banier` block: the band under the Tuis hero showing the newest notice,
 * "Kennisgewing · 14 Nov 2026", its title, and "Lees die kennisgewing". It replaces the results
 * banner on Tuis: a results announcement is just the most common notice. The same look for every
 * notice; hidden with none.
 *
 * The markup and audit ids are the results banner's (`results-banner*`), so the join to the design
 * is unchanged and the shared primitives style it.
 *
 * @package Ink\Core
 */
final class Banner {

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/kennisgewing-banier';

	private const ICON_CROWN = '<path d="M11.562 3.266a.5.5 0 0 1 .876 0L15.39 8.87a1 1 0 0 0 1.516.294L21.183 5.5a.5.5 0 0 1 .798.519l-2.834 10.246a1 1 0 0 1-.956.734H5.81a1 1 0 0 1-.957-.734L2.02 6.02a.5.5 0 0 1 .798-.519l4.276 3.664a1 1 0 0 0 1.516-.294z"/><path d="M5 21h14"/>';
	private const ICON_ARROW = '<path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>';

	/**
	 * Register the block. Runs inside the module's `init` dispatch.
	 */
	public function register(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		register_block_type( self::BLOCK, array( 'render_callback' => array( self::class, 'render' ) ) );
	}

	/**
	 * Block render callback.
	 *
	 * @return string
	 */
	public static function render(): string {
		$notice = Notices::latest();

		return null === $notice ? '' : self::toHtml( $notice['url'], $notice['title'], $notice['date_short'] );
	}

	/**
	 * The banner. Pure.
	 *
	 * @param string $url   Where the banner leads.
	 * @param string $title The notice title.
	 * @param string $date  The short date, "14 Nov 2026".
	 * @return string
	 */
	public static function toHtml( string $url, string $title, string $date ): string {
		$eyebrow = __( 'Kennisgewing', 'ink-core' ) . ( '' !== $date ? ' · ' . $date : '' );

		return '<section class="ink-band ink-band--banner alignfull" data-audit-id="results-banner">'
			. '<div class="ink-container" data-audit-id="results-banner-container">'
			. '<a class="ink-card--banner" data-audit-id="results-banner-link" href="' . esc_url( $url ) . '">'
			. '<span class="ink-icon-tile--circle-md ink-icon-tile--gold" data-audit-id="results-banner-icon">' . self::icon( self::ICON_CROWN, 'results-banner-icon-svg' ) . '</span>'
			. '<div class="ink-card--banner__body" data-audit-id="results-banner-body">'
			. '<p class="ink-eyebrow ink-eyebrow--caps ink-eyebrow--gold" data-audit-id="results-banner-eyebrow">' . esc_html( $eyebrow ) . '</p>'
			. '<p class="ink-heading-banner" data-audit-id="results-banner-title">' . esc_html( $title ) . '</p>'
			. '</div>'
			. '<span class="ink-link--ink" data-audit-id="results-banner-cta">' . esc_html__( 'Lees die kennisgewing', 'ink-core' ) . ' ' . self::icon( self::ICON_ARROW, 'results-banner-cta-icon' ) . '</span>'
			. '</a></div></section>';
	}

	/**
	 * A decorative inline Lucide icon. `$paths` is a class-internal SVG literal. Pure.
	 *
	 * @param string $paths The inner SVG markup.
	 * @param string $id    The audit id.
	 * @return string
	 */
	private static function icon( string $paths, string $id ): string {
		return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" '
			. 'class="ink-icon" data-audit-id="' . esc_attr( $id ) . '" aria-hidden="true" focusable="false">' . $paths . '</svg>';
	}
}
