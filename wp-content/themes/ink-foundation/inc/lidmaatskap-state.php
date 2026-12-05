<?php
/**
 * Lidmaatskap view states: shared render parts for the standalone /lidmaatskap/ page
 * (canvas boards LidmaatskapUit / In / Aktief / Verval) and the My profiel Lidmaatskap
 * tab (ProfielLidmaatskapGeen / Aktief / Binnekort / Verval).
 *
 * Presentation only. The state (uit / in / aktief / binnekort / verval), the dates and
 * the term span come from `ink-core` (`Ink\Entitlement\Api::membershipSummary()`,
 * pure selection in `Ink\Entitlement\MembershipView`); the plan rows (WooCommerce
 * prices, purchase URLs) from `Api::planRows()` / `Api::renewalRows()`. Nothing here
 * hardcodes a price.
 *
 * Fixed-term, manual memberships: the boards' auto-renew wording ("Hernuwing:
 * Outomaties", the default-on "Hernieu my lidmaatskap outomaties" checkbox, "Jy kan
 * enige tyd kanselleer", the "Outomatiese hernuwing" card and "Kanselleer
 * lidmaatskap") is deliberately NOT rendered: it would promise recurring billing the
 * site does not have. Cancel / undo-cancel / switch-plan wait for the owner's
 * recurring-billing decision.
 *
 * @package Ink\Foundation
 */

if ( ! function_exists( 'ink_foundation_membership_summary' ) ) {
	/**
	 * The current viewer's lidmaatskap summary (state + dates), via ink-core.
	 *
	 * Degrades to `uit` (logged out) / `in` (logged in) when ink-core is inactive.
	 *
	 * @return array{state:string, months:int|null, start:string|null, end:string|null, lapsed_on:string|null}
	 */
	function ink_foundation_membership_summary(): array {
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( class_exists( 'Ink\\Entitlement\\Api' ) ) {
			return \Ink\Entitlement\Api::membershipSummary( $user_id );
		}

		return array(
			'state'     => $user_id > 0 ? 'in' : 'uit',
			'months'    => null,
			'start'     => null,
			'end'       => null,
			'lapsed_on' => null,
		);
	}
}

if ( ! function_exists( 'ink_foundation_lid_voordele' ) ) {
	/**
	 * A benefit list as the boards draw it (check icon + text).
	 *
	 * `gratis` = what a free profile gives (primary-coloured checks); `lid` = what a
	 * membership adds (gold checks, `ink-lid__lys--plus`). Copy from the boards.
	 *
	 * @param string $kind `gratis` or `lid`.
	 * @return string The `<ul>` markup.
	 */
	function ink_foundation_lid_voordele( string $kind ): string {
		$items = 'lid' === $kind
			? array(
				__( 'Plasing van tot drie stukke per dag', 'ink-foundation' ),
				__( 'Toegang tot maandelikse uitdagings, met kanse om te wen en terugvoer van die beoordelaarspaneel te ontvang', 'ink-foundation' ),
				__( '’n Versorgde openbare profiel wat jy kan gebruik om jou werk te bevorder', 'ink-foundation' ),
				__( 'Verskeie statistieke oor jou skryfwerk en hoe dit op die werf vaar', 'ink-foundation' ),
			)
			: array(
				__( '’n Persoonlike leeslys', 'ink-foundation' ),
				__( 'Toegang tot al die skryfwerk, die biblioteek en die opleidingsmateriaal', 'ink-foundation' ),
				__( 'Ondersteuning van Afrikaanse letterkunde', 'ink-foundation' ),
			);

		$html = '<ul class="ink-lid__lys' . ( 'lid' === $kind ? ' ink-lid__lys--plus' : '' ) . '">';

		foreach ( $items as $item ) {
			$html .= '<li><svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg><span>' . esc_html( $item ) . '</span></li>';
		}

		return $html . '</ul>';
	}
}

if ( ! function_exists( 'ink_foundation_lid_kieser' ) ) {
	/**
	 * The term picker (board `ink-lid__duur`): one selectable card per plan, then one
	 * action button.
	 *
	 * With `$buy` true it is a plain GET form to the WooCommerce checkout: each radio
	 * carries the plan's `add-to-cart` product id, read from the purchase URL ink-core
	 * built (no JS, no hardcoded product). A plan that is not sellable is disabled; with
	 * no sellable plan the button degrades to "Binnekort beskikbaar". With `$buy` false
	 * (logged out) the cards only show the prices and the button links to `$href`.
	 *
	 * Price note: the boards show a per-month figure under each price; it is never
	 * rendered (owner, 2026-12-05: members could read it as a monthly payment option
	 * that does not exist; it also reads as savings framing, house rule FR-4). The plan
	 * description takes its slot. Prices are whole rands (`R600`), shaped in ink-core.
	 *
	 * @param array<int, array<string, mixed>> $plans  Plan rows from ink-core.
	 * @param string                           $label  The button label.
	 * @param bool                             $buy    Whether the picker submits a purchase.
	 * @param string                           $href   The button link when `$buy` is false.
	 * @param string                           $prefix A unique id prefix for the radios.
	 * @return string The picker markup.
	 */
	function ink_foundation_lid_kieser( array $plans, string $label, bool $buy, string $href = '', string $prefix = 'ink-duur' ): string {
		$descriptions = array(
			1  => __( 'Volle toegang vir ’n maand.', 'ink-foundation' ),
			6  => __( 'Volle toegang vir ses maande.', 'ink-foundation' ),
			12 => __( 'Volle toegang vir ’n jaar.', 'ink-foundation' ),
		);

		$action  = '';
		$cards   = '';
		$checked = false;
		$any     = false;

		// Default to the 6-month card as the boards do, else the first sellable one.
		$default_months = 0;
		foreach ( $plans as $plan ) {
			if ( ! empty( $plan['is_available'] ) && 6 === (int) ( $plan['months'] ?? 0 ) ) {
				$default_months = 6;
			}
		}

		foreach ( $plans as $i => $plan ) {
			$months     = (int) ( $plan['months'] ?? 0 );
			$price      = isset( $plan['price_display'] ) && '' !== (string) $plan['price_display'] ? (string) $plan['price_display'] : __( 'Prys binnekort beskikbaar', 'ink-foundation' );
			$product_id = 0;
			$url        = isset( $plan['purchase_url'] ) ? (string) $plan['purchase_url'] : '';

			if ( ! empty( $plan['is_available'] ) && '' !== $url ) {
				$query = array();
				parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
				$product_id = isset( $query['add-to-cart'] ) ? (int) $query['add-to-cart'] : 0;

				if ( '' === $action ) {
					$action = strtok( $url, '?' );
				}
			}

			$sellable = $product_id > 0;
			$any      = $any || $sellable;
			$check    = $sellable && ! $checked && ( 0 === $default_months || $months === $default_months );
			$checked  = $checked || $check;
			$id       = $prefix . '-' . $i;

			$cards .= '<label class="ink-card--selectable" for="' . esc_attr( $id ) . '">';
			if ( $buy ) {
				$cards .= '<input type="radio" id="' . esc_attr( $id ) . '" name="add-to-cart" value="' . esc_attr( (string) $product_id ) . '"' . ( $check ? ' checked' : '' ) . ( $sellable ? '' : ' disabled' ) . '>';
			}
			$cards .= '<span class="ink-lid__duur-naam">' . esc_html( (string) ( $plan['term_label'] ?? '' ) ) . '</span>';
			$cards .= '<span class="ink-lid__duur-prys">' . esc_html( $price ) . '</span>';
			$cards .= '<span class="ink-lid__duur-nota">' . esc_html( $descriptions[ $months ] ?? '' ) . '</span>';
			$cards .= '</label>';
		}

		if ( ! $buy ) {
			return '<div class="ink-lid__duur">' . $cards . '</div>'
				. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--primary ink-btn--lg" href="' . esc_url( $href ) . '">' . esc_html( $label ) . '</a></div>';
		}

		if ( ! $any ) {
			return '<div class="ink-lid__duur">' . $cards . '</div>'
				. '<div class="ink-lid__aksies"><span class="ink-btn ink-btn--subtle ink-btn--lg" aria-disabled="true">' . esc_html__( 'Binnekort beskikbaar', 'ink-foundation' ) . '</span></div>';
		}

		return '<form class="ink-lid__vorm" method="get" action="' . esc_url( (string) $action ) . '">'
			. '<div class="ink-lid__duur" role="radiogroup" aria-label="' . esc_attr( $label ) . '">' . $cards . '</div>'
			. '<div class="ink-lid__aksies"><button type="submit" class="ink-btn ink-btn--primary ink-btn--lg">' . esc_html( $label ) . '</button></div>'
			. '</form>';
	}
}

if ( ! function_exists( 'ink_foundation_lid_status_kaart' ) ) {
	/**
	 * The status card (boards ProfielLidmaatskapAktief / Binnekort, LidmaatskapAktief):
	 * eyebrow "INK-lid", "Aktiewe lidmaatskap", then Status / Duur / Hernuwing /
	 * Verstryk / Lid sedert. "Hernuwing: Handmatig" and "Verstryk" are the Binnekort
	 * board's fixed-term wording, used for both states (the Aktief board's
	 * "Outomaties" / "Volgende hernuwing" would be untrue). No cancel button.
	 *
	 * @param array<string, mixed> $summary From {@see ink_foundation_membership_summary()}.
	 * @return string The card markup.
	 */
	function ink_foundation_lid_status_kaart( array $summary ): string {
		$rows = array( array( __( 'Status', 'ink-foundation' ), __( 'Aktief', 'ink-foundation' ) ) );

		if ( ! empty( $summary['months'] ) ) {
			$months = (int) $summary['months'];
			/* translators: %d: number of months. */
			$rows[] = array( __( 'Duur', 'ink-foundation' ), sprintf( _n( '%d maand', '%d maande', $months, 'ink-foundation' ), $months ) );
		}

		$rows[] = array( __( 'Hernuwing', 'ink-foundation' ), __( 'Handmatig', 'ink-foundation' ) );

		if ( ! empty( $summary['end'] ) ) {
			$rows[] = array( __( 'Verstryk', 'ink-foundation' ), (string) $summary['end'] );
		}

		if ( ! empty( $summary['start'] ) ) {
			$rows[] = array( __( 'Lid sedert', 'ink-foundation' ), (string) $summary['start'] );
		}

		$html  = '<div class="ink-card ink-lidmaatskap-status ink-lid__kaart" data-audit-id="profiel-membership-status-card">';
		$html .= '<div><p class="ink-eyebrow ink-lidmaatskap-status__etiket">' . esc_html__( 'INK-lid', 'ink-foundation' ) . '</p>';
		$html .= '<h3 class="ink-heading-h3 ink-heading--regular">' . esc_html__( 'Aktiewe lidmaatskap', 'ink-foundation' ) . '</h3></div>';
		$html .= '<dl class="ink-lidmaatskap-status__lys">';

		foreach ( $rows as $row ) {
			$html .= '<div class="ink-lidmaatskap-status__ry"><dt>' . esc_html( $row[0] ) . '</dt><dd>' . esc_html( $row[1] ) . '</dd></div>';
		}

		return $html . '</dl></div>';
	}
}

if ( ! function_exists( 'ink_foundation_lid_state_body' ) ) {
	/**
	 * The state body shared by /lidmaatskap/ and the My profiel tab (the board's
	 * `.ink-lid` grid): free-profile / member benefit cards, status card, expiry
	 * notices, and the join / renew picker.
	 *
	 * @param array<string, mixed> $summary From {@see ink_foundation_membership_summary()}.
	 * @param string               $where   `bladsy` (/lidmaatskap/) or `profiel` (My profiel tab).
	 * @return string The markup.
	 */
	function ink_foundation_lid_state_body( array $summary, string $where ): string {
		$state   = (string) ( $summary['state'] ?? 'uit' );
		$plans   = function_exists( 'ink_foundation_membership_plans' ) ? ink_foundation_membership_plans() : array();
		$renew   = function_exists( 'ink_foundation_renewal_plans' ) ? ink_foundation_renewal_plans() : array();
		$prefix  = 'ink-duur-' . $where;
		$kaart   = static fn( string $inner ): string => '<div class="ink-card ink-lid__kaart">' . $inner . '</div>';
		$h3      = static fn( string $text ): string => '<h3 class="ink-heading-h3">' . esc_html( $text ) . '</h3>';
		$p       = static fn( string $text, string $class = '' ): string => '<p' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . esc_html( $text ) . '</p>';
		$renew_h = $h3( __( 'Hernieu lidmaatskap', 'ink-foundation' ) );

		switch ( $state ) {
			case 'uit':
				$a = $kaart(
					$h3( __( 'Begin met ’n gratis profiel', 'ink-foundation' ) )
					. $p( __( 'Dit kos niks om aan te sluit. Jy kry:', 'ink-foundation' ) )
					. ink_foundation_lid_voordele( 'gratis' )
					. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--primary ink-btn--lg" href="' . esc_url( home_url( '/registreer' ) ) . '">' . esc_html__( 'Registreer gratis', 'ink-foundation' ) . '</a>'
					. '<a class="ink-btn ink-btn--outline ink-btn--lg" href="' . esc_url( home_url( '/teken-in' ) ) . '">' . esc_html( function_exists( 'ink_foundation_term' ) ? ink_foundation_term( 'teken_in', 'Meld aan' ) : 'Meld aan' ) . '</a></div>'
				);
				// Board help line, minus its auto-renew sentence ("Jou lidmaatskap hernieu by verstek outomaties, en jy kan enige tyd kanselleer.").
				$b = $kaart(
					$h3( __( 'Lidmaatskap', 'ink-foundation' ) )
					. $p( __( 'Met ’n gratis profiel kan jy daarna lid word om ook die volgende te geniet:', 'ink-foundation' ) )
					. ink_foundation_lid_voordele( 'lid' )
					. ink_foundation_lid_kieser( $plans, __( 'Registreer om aan te sluit', 'ink-foundation' ), false, home_url( '/registreer' ), $prefix )
					. $p( __( 'Kies hoe lank jy wil aansluit; jy betaal eers nadat jy geregistreer het.', 'ink-foundation' ), 'ink-lid__hulp' )
				);
				return '<div class="ink-lid ink-lid--een"><div class="ink-lid__kol">' . $a . $b . '</div></div>';

			case 'aktief':
			case 'binnekort':
				$left  = ink_foundation_lid_status_kaart( $summary );
				$right = '';

				if ( 'binnekort' === $state ) {
					$right .= '<div class="ink-notice ink-notice--waarskuwing" role="status">' . esc_html__( 'Jou lidmaatskap verstryk binnekort. Hernieu nou om al jou voordele te behou.', 'ink-foundation' ) . '</div>';
				}

				// The Aktief boards' "Outomatiese hernuwing" card is replaced by the
				// manual renew picker (Binnekort board copy); the boards' benefits card stays.
				$right .= $kaart(
					$renew_h
					. $p( __( 'Kies hoe lank jy jou INK-lidmaatskap wil hernieu. Jou nuwe tydperk begin nadat die huidige een eindig.', 'ink-foundation' ), 'has-muted-text-color' )
					. ink_foundation_lid_kieser( $renew, __( 'Hernieu nou', 'ink-foundation' ), true, '', $prefix )
				);

				if ( 'aktief' === $state ) {
					$right .= $kaart( $h3( __( 'Jou voordele', 'ink-foundation' ) ) . ink_foundation_lid_voordele( 'lid' ) );
				}

				return '<div class="ink-lid"><div class="ink-lid__kol">' . $left . '</div><div class="ink-lid__kol">' . $right . '</div></div>';

			case 'verval':
				$notice = '';

				if ( ! empty( $summary['lapsed_on'] ) ) {
					$notice = '<div class="ink-notice ink-notice--waarskuwing" role="status">' . esc_html(
						sprintf(
							/* translators: %s: the date the membership ended. */
							__( 'Jou lidmaatskap het op %s verstryk.', 'ink-foundation' ),
							(string) $summary['lapsed_on']
						)
					) . '</div>';
				}

				// The board's default-on auto-renew checkbox is not rendered.
				$a = $kaart(
					$h3( __( 'Jou voordele', 'ink-foundation' ) )
					. $p( __( 'Jy het tans toegang tot:', 'ink-foundation' ) )
					. ink_foundation_lid_voordele( 'gratis' )
					. $p( __( 'Hernieu nou jou lidmaatskap om weer die volgende bykomende voordele te geniet:', 'ink-foundation' ) )
					. ink_foundation_lid_voordele( 'lid' )
				);
				$b = $kaart(
					$renew_h
					. $p( __( 'Kies hoe lank jy jou INK-lidmaatskap wil hernieu.', 'ink-foundation' ), 'has-muted-text-color' )
					. ink_foundation_lid_kieser( $renew, __( 'Hernieu nou', 'ink-foundation' ), true, '', $prefix )
				);
				return '<div class="ink-lid ink-lid--een"><div class="ink-lid__kol">' . $notice . $a . $b . '</div></div>';

			default: // 'in' — logged in, no membership (LidmaatskapIn / ProfielLidmaatskapGeen).
				$a = $kaart(
					$h3( __( 'Jou gratis profiel', 'ink-foundation' ) )
					. $p( __( 'Jy het tans toegang tot:', 'ink-foundation' ) )
					. ink_foundation_lid_voordele( 'gratis' )
				);
				$b = $kaart(
					$h3( __( 'Lidmaatskap', 'ink-foundation' ) )
					. $p( __( 'Sluit aan as lid en geniet ook:', 'ink-foundation' ) )
					. ink_foundation_lid_voordele( 'lid' )
				);
				// The board's default-on auto-renew checkbox is not rendered.
				$c = $kaart(
					$h3( __( 'Sluit nou aan', 'ink-foundation' ) )
					. $p( __( 'Kies hoe lank jy wil aansluit.', 'ink-foundation' ), 'has-muted-text-color' )
					. ink_foundation_lid_kieser( $plans, __( 'Sluit nou aan', 'ink-foundation' ), true, '', $prefix )
				);
				return '<div class="ink-lid ink-lid--een"><div class="ink-lid__kol">' . $a . $b . $c . '</div></div>';
		}
	}
}
