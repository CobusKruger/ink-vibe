<?php
/**
 * The header's link list: the single source for the desktop nav, the mobile panel
 * and the audit-id filter (build spec 06-chrome §2, §4), so they cannot drift.
 *
 * Presentation only. Order is the spec's; InkPols stays out (D1). Opleiding has no
 * design counterpart on the desktop row (D1). My profiel is off the desktop row,
 * because the avatar menu has it (owner, 2026-11-02). It stays in the mobile panel:
 * the avatar menu sits in `.ink-header-actions`, hidden with the row below 1024, so
 * the panel is the only way to it at those widths.
 *
 * @package Ink\Foundation
 */

declare(strict_types=1);

/**
 * The header links, in display order.
 *
 * @param bool $logged_in Whether to include the logged-in-only links.
 * @return list<array{id: string, label: string, url: string}>
 */
function ink_foundation_header_links( bool $logged_in ): array {
	$links = array(
		array(
			'id'    => 'home',
			'label' => 'Tuis',
			'url'   => '/',
		),
		array(
			'id'    => 'browse',
			'label' => 'Ontdek',
			'url'   => '/ontdek/',
		),
		array(
			'id'    => 'library',
			'label' => 'Biblioteek',
			'url'   => '/biblioteek/',
		),
		array(
			'id'    => 'training',
			'label' => 'Opleiding',
			'url'   => '/opleiding/',
		),
		array(
			'id'    => 'challenges',
			'label' => 'Uitdagings',
			'url'   => '/uitdaging/',
		),
		array(
			'id'    => 'competitions',
			'label' => 'Kompetisies',
			'url'   => '/kompetisies/',
		),
		array(
			'id'    => 'community',
			'label' => 'Gemeenskap',
			'url'   => '/gemeenskap/',
		),
	);

	if ( $logged_in ) {
		$links[] = array(
			'id'    => 'profile',
			'label' => 'My profiel',
			'url'   => '/my-profiel/',
		);
	}

	return $links;
}

/**
 * The panel's links: the desktop row's order (worklist s9, "Mobile menu order"), so the two
 * cannot differ. Kept as its own function so the panel has one place to diverge if ever needed.
 *
 * @param bool $logged_in Whether to include the logged-in-only links.
 * @return list<array{id: string, label: string, url: string}>
 */
function ink_foundation_header_mobile_links( bool $logged_in ): array {
	return ink_foundation_header_links( $logged_in );
}

/**
 * The desktop audit id for an authored link URL. Desktop links only.
 *
 * @param string $url The link's authored URL.
 * @return string|null Null when the URL is not a header link.
 */
function ink_foundation_header_nav_audit_id( string $url ): ?string {
	foreach ( ink_foundation_header_links( false ) as $link ) {
		if ( $link['url'] === $url ) {
			return 'header-nav-' . $link['id'];
		}
	}

	return null;
}

/**
 * The inner blocks of the desktop core/navigation block: the same for every visitor.
 */
function ink_foundation_header_nav_blocks(): string {
	$blocks = '';

	foreach ( ink_foundation_header_links( false ) as $link ) {
		$blocks .= sprintf( '<!-- wp:navigation-link {"label":"%s","url":"%s"} /-->', $link['label'], $link['url'] ) . "\n";
	}

	return $blocks;
}

/**
 * The mandjie text: "Mandjie · 7" on the pill (board Mandjie), "Mandjie · 3 inskrywings" in the
 * mobile panel (board MenuMobielIn; "1 inskrywing" for one).
 *
 * @param int  $count     Unpaid entries waiting in the mandjie.
 * @param bool $with_noun Whether to name the entries (the mobile panel does, the pill does not).
 */
function ink_foundation_header_mandjie_label( int $count, bool $with_noun = false ): string {
	if ( $with_noun ) {
		/* translators: %d: how many entries wait in the mandjie. */
		return sprintf( _n( 'Mandjie · %d inskrywing', 'Mandjie · %d inskrywings', $count, 'ink-foundation' ), $count );
	}

	/* translators: %d: how many entries wait in the mandjie. */
	return sprintf( __( 'Mandjie · %d', 'ink-foundation' ), $count );
}

/**
 * The avatar menu's links (board MenuGebruiker, D44), in order. Each target is a tab of My profiel
 * (`#<tab>`, read by `assets/js/profiel-tabs.js`). Teken uit is not here: it needs the logout token
 * and sits after a separator.
 *
 * @return list<array{id: string, label: string, url: string}>
 */
function ink_foundation_user_menu_links(): array {
	return array(
		array(
			'id'    => 'profile',
			'label' => __( 'My profiel', 'ink-foundation' ),
			'url'   => '/my-profiel/',
		),
		array(
			'id'    => 'contributions',
			'label' => __( 'My bydraes', 'ink-foundation' ),
			'url'   => '/my-profiel/#bydraes',
		),
		array(
			'id'    => 'reading-list',
			'label' => __( 'Leeslys', 'ink-foundation' ),
			'url'   => '/my-profiel/#leeslys',
		),
		array(
			'id'    => 'notifications',
			'label' => __( 'Kennisgewings', 'ink-foundation' ),
			'url'   => '/my-profiel/#kennisgewings',
		),
		array(
			'id'    => 'membership',
			'label' => __( 'Lidmaatskap', 'ink-foundation' ),
			'url'   => '/my-profiel/#lidmaatskap',
		),
	);
}

/**
 * The avatar menu's link rows: the links above, then a separator and Teken uit. Kennisgewings
 * carries the unread count as a chip (none at 0).
 *
 * @param int    $unread     Unread kennisgewings.
 * @param string $logout_url Logout URL with its token (`wp_logout_url()`); escaped here.
 */
function ink_foundation_user_menu_items( int $unread, string $logout_url ): string {
	$html = '';

	foreach ( ink_foundation_user_menu_links() as $link ) {
		$chip  = '';
		$class = 'ink-user-menu__item';

		if ( 'notifications' === $link['id'] && $unread > 0 ) {
			/* translators: %d: unread kennisgewings. */
			$aria  = sprintf( __( '%d ongelees', 'ink-foundation' ), $unread );
			$chip  = '<span class="ink-pill ink-pill--count" aria-label="' . esc_attr( $aria ) . '">' . esc_html( (string) $unread ) . '</span>';
			$class = 'ink-user-menu__item ink-user-menu__item--teller';
		}

		$html .= '<a class="' . $class . '" role="menuitem" href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . $chip . '</a>';
	}

	return $html
		. '<div class="ink-user-menu__separator" role="separator"></div>'
		. '<a class="ink-user-menu__item" role="menuitem" href="' . esc_url( $logout_url ) . '">' . esc_html__( 'Teken uit', 'ink-foundation' ) . '</a>';
}

/**
 * The header's mandjie pill (D16, owner 2026-12-05; board class `.ink-header-mandjie`): a link to
 * `/mandjie/` that reminds a signed-in writer of entries captured but not paid. '' for no entries,
 * so the pill shows only while some wait. The count is the caller's: the filter
 * `ink_header_mandjie_count`, answered by ink-core's Basket.
 *
 * @param int $count Unpaid entries waiting in the mandjie.
 */
function ink_foundation_header_mandjie_pill( int $count ): string {
	if ( $count <= 0 ) {
		return '';
	}

	/* translators: %d: how many entries wait in the mandjie. */
	$aria = sprintf( _n( 'Inskrywingsmandjie: %d inskrywing nog nie ingedien nie', 'Inskrywingsmandjie: %d inskrywings nog nie ingedien nie', $count, 'ink-foundation' ), $count );

	return '<a class="ink-header-mandjie" href="' . esc_url( '/mandjie/' ) . '" aria-label="' . esc_attr( $aria ) . '" data-audit-id="header-mandjie">'
		. '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ink-icon" aria-hidden="true" focusable="false"><path d="m15 11-1 9"/><path d="m19 11-4-7"/><path d="M2 11h20"/><path d="m3.5 11 1.6 7.4a2 2 0 0 0 2 1.6h9.8a2 2 0 0 0 2-1.6l1.7-7.4"/><path d="M4.5 15.5h15"/><path d="m5 11 4-7"/><path d="m9 11 1 9"/></svg>'
		. '<span>' . esc_html( ink_foundation_header_mandjie_label( $count ) ) . '</span></a>';
}

/**
 * The inline mobile panel (RG-CH-01; the design). It ships `hidden`;
 * `assets/js/header-menu.js` toggles it. The action row sits inside the nav, as in
 * the design. The design's logged-in buttons carry no audit id, so neither do these.
 *
 * @param bool   $logged_in     Which action row this is.
 * @param string $ghost_label   Escaped here. Meld aan / Teken uit.
 * @param string $ghost_url     Escaped here.
 * @param string $primary_label Escaped here. Sluit aan / Begin skryf.
 * @param string $primary_url   Escaped here.
 * @param int    $mandjie       Unpaid competition entries; above 0 adds the mandjie link (D16).
 */
function ink_foundation_header_mobile_menu( bool $logged_in, string $ghost_label, string $ghost_url, string $primary_label, string $primary_url, int $mandjie = 0 ): string {
	$links = '';

	foreach ( ink_foundation_header_mobile_links( $logged_in ) as $link ) {
		$links .= '<a data-audit-id="header-mobile-nav-' . esc_attr( $link['id'] ) . '" class="ink-nav-link--mobile" href="' . esc_url( $link['url'] ) . '">' . esc_html( $link['label'] ) . '</a>';
	}

	if ( $mandjie > 0 ) {
		$links .= '<a data-audit-id="header-mobile-nav-mandjie" class="ink-nav-link--mobile" href="' . esc_url( '/mandjie/' ) . '">' . esc_html( ink_foundation_header_mandjie_label( $mandjie, true ) ) . '</a>';
	}

	$ghost_id   = $logged_in ? '' : ' data-audit-id="header-mobile-btn-signin"';
	$primary_id = $logged_in ? '' : ' data-audit-id="header-mobile-btn-join"';

	return '<div id="ink-mobile-menu" data-audit-id="header-mobile-panel" class="ink-mobile-menu alignwide" hidden data-ink-mobile-menu>'
		. '<nav data-audit-id="header-mobile-nav" class="ink-mobile-menu__nav">'
		. $links
		. '<div data-audit-id="header-mobile-actions" class="ink-mobile-menu__actions">'
		. '<a' . $ghost_id . ' class="ink-btn ink-btn--ghost" href="' . esc_url( $ghost_url ) . '">' . esc_html( $ghost_label ) . '</a>'
		. '<a' . $primary_id . ' class="ink-btn ink-btn--primary" href="' . esc_url( $primary_url ) . '">' . esc_html( $primary_label ) . '</a>'
		. '</div></nav></div>';
}
