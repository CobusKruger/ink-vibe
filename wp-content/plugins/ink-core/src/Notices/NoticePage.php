<?php
/**
 * The notice page.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Notices;

use Ink\Content\PostTypes;

defined( 'ABSPATH' ) || exit;

/**
 * The `ink/kennisgewing-bladsy` block, the body of the single notice template: a wide hero
 * (eyebrow "Kennisgewing · 14 Nov 2026", title, summary as the lede), then a grid with the body
 * on the left (48rem) and "Vorige kennisgewings" on the right (earlier notices, newest first,
 * without the current one). No separate archive page.
 *
 * A notice with a destination has no page of its own: asking for it redirects to the destination.
 *
 * @package Ink\Core
 */
final class NoticePage {

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/kennisgewing-bladsy';

	/**
	 * Register the block and the destination redirect. Runs inside the module's `init` dispatch.
	 */
	public function register(): void {
		add_action( 'template_redirect', array( $this, 'redirectToDestination' ) );

		if ( function_exists( 'register_block_type' ) ) {
			register_block_type( self::BLOCK, array( 'render_callback' => array( self::class, 'render' ) ) );
		}
	}

	/**
	 * A notice with a destination leads there, so its own address never shows a page.
	 */
	public function redirectToDestination(): void {
		if ( ! is_singular( PostTypes::KENNISGEWING ) ) {
			return;
		}

		$notice = Notices::viewOf( get_queried_object() );

		if ( '' === $notice['destination'] ) {
			return;
		}

		wp_redirect( esc_url_raw( $notice['destination'] ), 302 ); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- the destination is owner-entered and may be any address.
		exit;
	}

	/**
	 * Block render callback: the current notice.
	 *
	 * @return string
	 */
	public static function render(): string {
		$post = get_post( (int) get_queried_object_id() );

		if ( ! $post || PostTypes::KENNISGEWING !== $post->post_type ) {
			return '';
		}

		$notice = Notices::viewOf( $post );
		$body   = (string) apply_filters( 'the_content', (string) $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- core filter.

		return self::toHtml( $notice, $body, Notices::previous( $notice['id'] ) );
	}

	/**
	 * The page. Pure (escaping only); `$body` is already-filtered post content.
	 *
	 * @param array{title:string, summary:string, date_short:string}   $notice   The notice.
	 * @param string                                                   $body     The body HTML.
	 * @param list<array{title:string, url:string, date_short:string}> $previous Earlier notices, newest first.
	 * @return string
	 */
	public static function toHtml( array $notice, string $body, array $previous ): string {
		$eyebrow = __( 'Kennisgewing', 'ink-core' ) . ( '' !== $notice['date_short'] ? ' · ' . $notice['date_short'] : '' );

		$html = '<section class="ink-band ink-band--hero ink-band--intro alignfull" data-audit-id="kennisgewing-hero">'
			. '<div class="ink-container ink-kennisgewing__hero">'
			. '<p class="ink-eyebrow ink-eyebrow--caps ink-eyebrow--gold" data-audit-id="kennisgewing-eyebrow">' . esc_html( $eyebrow ) . '</p>'
			. '<h1 class="ink-heading-h1-index" data-audit-id="kennisgewing-h1">' . esc_html( $notice['title'] ) . '</h1>'
			. ( '' !== $notice['summary'] ? '<p class="ink-kennisgewing__lede" data-audit-id="kennisgewing-lede">' . esc_html( $notice['summary'] ) . '</p>' : '' )
			. '</div></section>';

		$html .= '<section class="ink-band alignfull" data-audit-id="kennisgewing-inhoud">'
			. '<div class="ink-container ink-kennisgewing__rooster">'
			. '<div class="ink-kennisgewing__body" data-audit-id="kennisgewing-body">' . $body . '</div>';

		if ( array() !== $previous ) {
			$html .= '<aside class="ink-kennisgewing__vorige" data-audit-id="kennisgewing-vorige" aria-labelledby="ink-kennisgewing-vorige-titel">'
				. '<h2 class="ink-kennisgewing__vorige-titel" id="ink-kennisgewing-vorige-titel">' . esc_html__( 'Vorige kennisgewings', 'ink-core' ) . '</h2>'
				. '<ul class="ink-kennisgewing__lys">';

			foreach ( $previous as $item ) {
				$html .= '<li><a class="ink-kennisgewing__skakel" href="' . esc_url( $item['url'] ) . '">'
					. '<span class="ink-kennisgewing__skakel-titel">' . esc_html( $item['title'] ) . '</span>'
					. '<span class="ink-kennisgewing__skakel-datum">' . esc_html( $item['date_short'] ) . '</span></a></li>';
			}

			$html .= '</ul></aside>';
		}

		return $html . '</div></section>';
	}
}
