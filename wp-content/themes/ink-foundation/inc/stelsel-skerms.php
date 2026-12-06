<?php
/**
 * The themed version of the screen WooCommerce Memberships would otherwise print itself (board "Net vir lede";
 * "Privaatheidsversoek · bevestig" is the page pattern `privaatheid-bevestig`). Password-protected posts do not
 * exist on INK, so there is no password form.
 *
 * Presentation only: the same centred card as Meld aan (`.ink-auth`, `.ink-card`, primitives from
 * primitives.css, `auth.css`). Memberships still decides who may read what.
 *
 * @package Ink\Foundation
 */

if ( ! function_exists( 'ink_foundation_auth_card_assets' ) ) {
	/**
	 * Make sure the auth stylesheet is on the page (these screens render inside a post, not on an auth page).
	 */
	function ink_foundation_auth_card_assets(): void {
		if ( ! function_exists( 'wp_enqueue_style' ) ) {
			return;
		}

		wp_enqueue_style(
			'ink-foundation-auth',
			get_theme_file_uri( 'assets/css/auth.css' ),
			array(),
			(string) wp_get_theme()->get( 'Version' )
		);
	}
}

if ( ! function_exists( 'ink_foundation_geen_post_wagwoord' ) ) {
	/**
	 * INK does not use WordPress's per-post passwords (owner, 2026-12-06), so no post can carry one and
	 * core's password form is never shown. WooCommerce's own records (`wc_*`, `shop_*`) are left alone:
	 * Memberships stores an internal key in `post_password` of every user membership.
	 *
	 * @param array<string, mixed> $data The post data about to be saved.
	 * @return array<string, mixed>
	 */
	function ink_foundation_geen_post_wagwoord( $data ) {
		if ( is_array( $data ) && 0 !== strpos( (string) ( $data['post_type'] ?? '' ), 'wc_' ) && 0 !== strpos( (string) ( $data['post_type'] ?? '' ), 'shop_' ) ) {
			$data['post_password'] = '';
		}

		return $data;
	}
	add_filter( 'wp_insert_post_data', 'ink_foundation_geen_post_wagwoord', 10, 1 );
}

if ( ! function_exists( 'ink_foundation_slegs_lede_html' ) ) {
	/**
	 * Board "Net vir lede": the card that replaces Memberships' "This content is only available to members".
	 * "Meld aan" is offered to a visitor who is not signed in only.
	 *
	 * @param bool   $signed_in Whether the visitor is signed in.
	 * @param string $return_to Where Meld aan returns to ('' for the default).
	 * @return string
	 */
	function ink_foundation_slegs_lede_html( bool $signed_in, string $return_to = '' ): string {
		$login = home_url( '/meld-aan/' );

		if ( '' !== $return_to ) {
			$login = add_query_arg( 'redirect_to', rawurlencode( $return_to ), $login );
		}

		return '<section data-audit-id="slegs-lede" class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">'
			. '<div data-audit-id="auth-card" class="wp-block-group ink-card ink-card--lg ink-auth-card">'
			. '<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block">' . esc_html__( 'Hierdie inhoud is net vir lede', 'ink-foundation' ) . '</h1>'
			. '<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size">' . esc_html__( 'Word ’n INK-lid om dit te lees.', 'ink-foundation' ) . '</p>'
			. '<a class="ink-btn ink-btn--primary ink-btn--block" href="' . esc_url( home_url( '/lidmaatskap/' ) ) . '">' . esc_html__( 'Kyk na lidmaatskap', 'ink-foundation' ) . '</a>'
			. ( $signed_in ? '' : '<a class="ink-btn ink-btn--outline ink-btn--block" href="' . esc_url( $login ) . '">' . esc_html( function_exists( 'ink_foundation_term' ) ? ink_foundation_term( 'teken_in', 'Meld aan' ) : 'Meld aan' ) . '</a>' )
			. '</div></section>';
	}

	/**
	 * WooCommerce Memberships' restricted-content message (`wc_memberships_restricted_message_html`), replaced
	 * by the board's card. Only the "content restricted" messages: a restricted category, a product or a delayed
	 * item keep the plugin's own wording (none of them is a page on this site).
	 *
	 * @param mixed $html The plugin's message HTML.
	 * @param mixed $post The restricted post.
	 * @param mixed $code The message code, e.g. `post_content_restricted_message_no_products`.
	 * @return mixed
	 */
	function ink_foundation_slegs_lede_filter( $html, $post = null, $code = '' ) {
		if ( ! is_string( $code ) || ( 0 !== strpos( $code, 'content_restricted' ) && false === strpos( $code, '_content_restricted' ) ) ) {
			return $html;
		}

		if ( false !== strpos( $code, 'category' ) ) {
			return $html;
		}

		ink_foundation_auth_card_assets();

		return ink_foundation_slegs_lede_html( is_user_logged_in(), $post instanceof WP_Post ? (string) get_permalink( $post ) : '' );
	}
	add_filter( 'wc_memberships_restricted_message_html', 'ink_foundation_slegs_lede_filter', 20, 3 );
}
