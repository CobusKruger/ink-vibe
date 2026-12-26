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
 * Automatic renewal (owner ruling 2026-12-05, ink-core `RecurringBilling`): every buy
 * picker carries the board's default-on "Hernieu my lidmaatskap outomaties" box; an
 * automatically renewing member gets the Aktief boards ("Hernuwing: Outomaties",
 * "Volgende hernuwing", the "Outomatiese hernuwing" card, "Kanselleer lidmaatskap");
 * the My profiel tab then walks the cancel boards (ProfielLidmaatskapKanselleer, then
 * KanselleerBevestig with "Kies eerder ’n korter duur" and the reasons) and shows
 * ProfielLidmaatskapGekanselleer with "Herroep kansellasie". A member who renews by hand
 * keeps the Binnekort board's wording ("Handmatig", "Verstryk") and the renew picker.
 * The forms post to ink-core's `admin-post` actions (`Api::renewalFormFields()`).
 *
 * @package Ink\Foundation
 */

if ( ! function_exists( 'ink_foundation_membership_summary' ) ) {
	/**
	 * The current viewer's lidmaatskap summary (state + dates), via ink-core.
	 *
	 * Degrades to `uit` (logged out) / `in` (logged in) when ink-core is inactive.
	 *
	 * @return array{state:string, months:int|null, start:string|null, end:string|null, lapsed_on:string|null, renewal:string, renewal_amount:string|null, renewal_failed?:bool, renewal_off?:bool}
	 */
	function ink_foundation_membership_summary(): array {
		$user_id = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;

		if ( class_exists( 'Ink\\Entitlement\\Api' ) ) {
			return \Ink\Entitlement\Api::membershipSummary( $user_id );
		}

		return array(
			'state'          => $user_id > 0 ? 'in' : 'uit',
			'months'         => null,
			'start'          => null,
			'end'            => null,
			'lapsed_on'      => null,
			'renewal'        => 'handmatig',
			'renewal_amount' => null,
			'renewal_failed' => false,
			'renewal_off'    => false,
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
				__( 'Ondersteun Afrikaanse letterkunde', 'ink-foundation' ),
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

		// The board's default-on "Hernieu my lidmaatskap outomaties" box (ink-core carries the
		// choice from the add-to-cart onto the order and the Payfast hand-off).
		$outo = class_exists( 'Ink\\Entitlement\\Api' ) ? \Ink\Entitlement\Api::autoRenewPickerField() : '';

		return '<form class="ink-lid__vorm" method="get" action="' . esc_url( (string) $action ) . '">'
			. '<div class="ink-lid__duur" role="radiogroup" aria-label="' . esc_attr( $label ) . '">' . $cards . '</div>'
			. $outo
			. '<div class="ink-lid__aksies">' . ( class_exists( 'Ink\\Kernel\\PaymentsGate' ) ? \Ink\Kernel\PaymentsGate::button( '<button type="submit" class="ink-btn ink-btn--primary ink-btn--lg">' . esc_html( $label ) . '</button>' ) : '<button type="submit" class="ink-btn ink-btn--primary ink-btn--lg">' . esc_html( $label ) . '</button>' ) . '</div>'
			. '</form>';
	}
}

if ( ! function_exists( 'ink_foundation_lid_status_kaart' ) ) {
	/**
	 * The status card, by renewal kind:
	 *  - `outomaties` (boards ProfielLidmaatskapAktief / LidmaatskapAktief): Status / Duur /
	 *    Hernuwing "Outomaties" / Volgende hernuwing / Lid sedert, and the ghost
	 *    "Kanselleer lidmaatskap" button when `$cancel_url` is given (the cancel boards
	 *    leave it off);
	 *  - `gekanselleer` (board ProfielLidmaatskapGekanselleer): "Gekanselleerde
	 *    lidmaatskap", Status "Gekanselleer" / Toegang tot / Hernuwing "Geen" / Lid sedert;
	 *  - `handmatig` (board ProfielLidmaatskapBinnekort): Hernuwing "Handmatig" / Verstryk.
	 * "Duur" is the last purchased term (ruling D9).
	 *
	 * @param array<string, mixed> $summary    From {@see ink_foundation_membership_summary()}.
	 * @param string               $cancel_url The cancel step's URL, or '' for no button.
	 * @return string The card markup.
	 */
	function ink_foundation_lid_status_kaart( array $summary, string $cancel_url = '' ): string {
		$renewal   = (string) ( $summary['renewal'] ?? 'handmatig' );
		$cancelled = 'gekanselleer' === $renewal;
		$duur      = null;

		if ( ! empty( $summary['months'] ) ) {
			$months = (int) $summary['months'];
			/* translators: %d: number of months. */
			$duur = array( __( 'Duur', 'ink-foundation' ), sprintf( _n( '%d maand', '%d maande', $months, 'ink-foundation' ), $months ) );
		}

		$end   = ! empty( $summary['end'] ) ? (string) $summary['end'] : '';
		$next  = ! empty( $summary['renewal_date'] ) ? (string) $summary['renewal_date'] : $end;
		$start = ! empty( $summary['start'] ) ? array( __( 'Lid sedert', 'ink-foundation' ), (string) $summary['start'] ) : null;

		if ( $cancelled ) {
			$rows = array(
				array( __( 'Status', 'ink-foundation' ), __( 'Gekanselleer', 'ink-foundation' ) ),
				'' !== $end ? array( __( 'Toegang tot', 'ink-foundation' ), $end ) : null,
				array( __( 'Hernieuwing', 'ink-foundation' ), __( 'Geen', 'ink-foundation' ) ),
				$start,
			);
		} elseif ( 'outomaties' === $renewal ) {
			$rows = array(
				array( __( 'Status', 'ink-foundation' ), __( 'Aktief', 'ink-foundation' ) ),
				$duur,
				array( __( 'Hernieuwing', 'ink-foundation' ), __( 'Outomaties', 'ink-foundation' ) ),
				'' !== $next ? array( __( 'Volgende hernieuwing', 'ink-foundation' ), $next ) : null,
				$start,
			);
		} else {
			$rows = array(
				array( __( 'Status', 'ink-foundation' ), __( 'Aktief', 'ink-foundation' ) ),
				$duur,
				array( __( 'Hernieuwing', 'ink-foundation' ), __( 'Handmatig', 'ink-foundation' ) ),
				'' !== $end ? array( __( 'Verstryk', 'ink-foundation' ), $end ) : null,
				$start,
			);
		}

		$html  = '<div class="ink-card ink-lidmaatskap-status ink-lid__kaart" data-audit-id="profiel-membership-status-card">';
		$html .= '<div><p class="ink-eyebrow ink-lidmaatskap-status__etiket">' . esc_html__( 'INK-lid', 'ink-foundation' ) . '</p>';
		$html .= '<h3 class="ink-heading-h3 ink-heading--regular">' . esc_html( $cancelled ? __( 'Gekanselleerde lidmaatskap', 'ink-foundation' ) : __( 'Aktiewe lidmaatskap', 'ink-foundation' ) ) . '</h3></div>';
		$html .= '<dl class="ink-lidmaatskap-status__lys">';

		foreach ( array_filter( $rows ) as $row ) {
			$html .= '<div class="ink-lidmaatskap-status__ry"><dt>' . esc_html( $row[0] ) . '</dt><dd>' . esc_html( $row[1] ) . '</dd></div>';
		}

		$html .= '</dl>';

		if ( 'outomaties' === $renewal && '' !== $cancel_url ) {
			$html .= '<div><a class="ink-btn ink-btn--ghost ink-btn--sm" href="' . esc_url( $cancel_url ) . '">' . esc_html__( 'Kanselleer lidmaatskap', 'ink-foundation' ) . '</a></div>';
		}

		return $html . '</div>';
	}
}

if ( ! function_exists( 'ink_foundation_lid_renewal_body' ) ) {
	/**
	 * The active-member body for a membership on automatic renewal, or cancelled out of it
	 * (boards ProfielLidmaatskapAktief, Kanselleer, KanselleerBevestig, Gekanselleer and
	 * LidmaatskapAktief). The cancel steps live in the My profiel tab only: /lidmaatskap/'s
	 * cancel button leads there. Forms post to ink-core (`Api::renewalFormFields()`).
	 *
	 * @param array<string, mixed> $summary From {@see ink_foundation_membership_summary()}.
	 * @param string               $where   `bladsy` or `profiel`.
	 * @return string The markup.
	 */
	function ink_foundation_lid_renewal_body( array $summary, string $where ): string {
		$api     = 'Ink\\Entitlement\\Api';
		$renewal = (string) ( $summary['renewal'] ?? '' );
		$end     = (string) ( $summary['end'] ?? '' );
		$profiel = home_url( '/my-profiel/' );
		$tab     = $profiel . '#lidmaatskap';
		$kaart   = static fn( string $inner ): string => '<div class="ink-card ink-lid__kaart">' . $inner . '</div>';
		$h3      = static fn( string $text ): string => '<h3 class="ink-heading-h3">' . esc_html( $text ) . '</h3>';
		$p       = static fn( string $text, string $class = '' ): string => '<p' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . esc_html( $text ) . '</p>';
		$post    = esc_url( admin_url( 'admin-post.php' ) );
		$fields  = static fn( string $action ): string => class_exists( $api ) ? $api::renewalFormFields( $action ) : '';
		$keep    = '<a class="ink-btn ink-btn--primary ink-btn--lg" href="' . esc_url( $tab ) . '">' . esc_html__( 'Hou my lidmaatskap', 'ink-foundation' ) . '</a>';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which board step to show; nothing changes on a GET.
		$step     = 'profiel' === $where && isset( $_GET['ink-lid'] ) && is_scalar( $_GET['ink-lid'] ) ? sanitize_key( wp_unslash( (string) $_GET['ink-lid'] ) ) : '';
		$step_url = static fn( string $value ): string => add_query_arg( 'ink-lid', $value, $profiel ) . '#lidmaatskap';
		$notice   = ''; // The renewal notices sit above the grid ({@see ink_foundation_lid_renewal_notice()}).

		if ( 'gekanselleer' === $renewal ) {
			$left  = ink_foundation_lid_status_kaart( $summary );
			$right = $notice
				. '<div class="ink-notice ink-notice--ok" role="status">' . esc_html(
					/* translators: %s: the date access ends. */
					sprintf( __( 'Jou lidmaatskap is gekanselleer. Dit bly aktief tot %s en sal nie weer outomaties hernieu word nie.', 'ink-foundation' ), $end )
				) . '</div>'
				. '<form class="ink-card ink-lid__kaart" method="post" action="' . $post . '">' . $fields( 'herroep' )
				. $h3( __( 'Het jy van plan verander?', 'ink-foundation' ) )
				/* translators: %s: the date access ends. */
				. $p( sprintf( __( 'Herroep die kansellasie voor %s en jou lidmaatskap hernieu weer outomaties soos voorheen.', 'ink-foundation' ), $end ) )
				. '<div class="ink-lid__aksies"><button type="submit" class="ink-btn ink-btn--primary ink-btn--lg">' . esc_html__( 'Herroep kansellasie', 'ink-foundation' ) . '</button></div>'
				. '</form>'
				. $kaart(
					/* translators: %s: the date access ends. */
					$h3( sprintf( __( 'Jy behou tot %s', 'ink-foundation' ), $end ) )
					. ink_foundation_lid_voordele( 'lid' )
					. $p( __( 'Daarna bly jou gratis profiel aktief.', 'ink-foundation' ), 'ink-lid__hulp' )
				);

			return '<div class="ink-lid"><div class="ink-lid__kol">' . $left . '</div><div class="ink-lid__kol">' . $right . '</div></div>';
		}

		if ( 'kanselleer' === $step ) {
			$count = class_exists( $api ) ? $api::piecesSinceMembership( (int) get_current_user_id() ) : 0;
			// The board's progress sentence reads for several pieces; with fewer it is left out (no invented singular).
			$progress = $count >= 2
				/* translators: %d: pieces published since joining (2 or more). */
				? $p( sprintf( __( 'Sedert jy lid geword het, het jy %d stukke op INK gepubliseer. Dit is goeie vordering; skryf nog ’n bietjie langer saam met ons.', 'ink-foundation' ), $count ) )
				: '';
			$right = $kaart(
				$h3( __( 'Jou skryfreis op INK is nog maar aan die begin', 'ink-foundation' ) )
				. $progress
				/* translators: %s: the date access ends. */
				. $p( sprintf( __( 'As jy kanselleer, verloor jy ná %s hierdie voordele:', 'ink-foundation' ), $end ) )
				. ink_foundation_lid_voordele( 'lid' )
				. '<div class="ink-lid__aksies">' . $keep . '<a class="ink-btn ink-btn--outline ink-btn--lg" href="' . esc_url( $step_url( 'bevestig' ) ) . '">' . esc_html__( 'Gaan voort om te kanselleer', 'ink-foundation' ) . '</a></div>'
			);

			return '<div class="ink-lid"><div class="ink-lid__kol">' . ink_foundation_lid_status_kaart( $summary ) . '</div><div class="ink-lid__kol">' . $right . '</div></div>';
		}

		if ( 'bevestig' === $step ) {
			$right = ink_foundation_lid_switch_card( $summary, $post, $fields( 'skakel' ) );
			$redes = '';

			foreach ( ( class_exists( $api ) ? $api::cancelReasons() : array() ) as $key => $label ) {
				$redes .= '<label><input class="ink-checkbox" type="checkbox" name="rede[]" value="' . esc_attr( (string) $key ) . '"> ' . esc_html( (string) $label ) . '</label>';
			}

			$right .= '<form class="ink-card ink-lid__kaart" method="post" action="' . $post . '">' . $fields( 'kanselleer' )
				. $h3( __( 'Kanselleer lidmaatskap', 'ink-foundation' ) )
				/* translators: %s: the date access ends. */
				. $p( sprintf( __( 'Jou lidmaatskap bly aktief tot %s en word nie weer outomaties hernieu nie. Jy kan die kansellasie tot dan herroep.', 'ink-foundation' ), $end ) )
				. '<div class="ink-lid__redes">' . $p( __( 'Wat is jou rede? (opsioneel)', 'ink-foundation' ), 'ink-lid__hulp' ) . $redes
				. '<textarea name="nota" maxlength="1000" placeholder="' . esc_attr__( 'Vertel ons gerus meer', 'ink-foundation' ) . '" aria-label="' . esc_attr__( 'Vertel ons gerus meer', 'ink-foundation' ) . '"></textarea></div>'
				. '<div class="ink-lid__aksies">' . $keep . '<button type="submit" class="ink-btn ink-btn--outline ink-btn--lg">' . esc_html__( 'Kanselleer lidmaatskap', 'ink-foundation' ) . '</button></div>'
				. '</form>';

			return '<div class="ink-lid"><div class="ink-lid__kol">' . ink_foundation_lid_status_kaart( $summary ) . '</div><div class="ink-lid__kol">' . $right . '</div></div>';
		}

		// Aktief (automatic renewal): status card with the cancel button, the "Outomatiese hernuwing" card, benefits.
		$months = (int) ( $summary['renewal_months'] ?? $summary['months'] ?? 0 );
		$duur   = $months > 0 ? sprintf( /* translators: %d: number of months. */ _n( '%d maand', '%d maande', $months, 'ink-foundation' ), $months ) : '';
		$amount = (string) ( $summary['renewal_amount'] ?? '' );
		$next   = ! empty( $summary['renewal_date'] ) ? (string) $summary['renewal_date'] : $end;
		$right  = $notice . $kaart(
			$h3( __( 'Outomatiese hernieuwing', 'ink-foundation' ) )
			/* translators: 1: renewal date, 2: amount, 3: term ("12 maande"). */
			. $p( sprintf( __( 'Jou lidmaatskap word outomaties hernieu op %1$s vir %2$s (%3$s). Jy hoef niks te doen nie.', 'ink-foundation' ), $next, $amount, $duur ) )
			. $p( __( 'Jy kan enige tyd kanselleer. Jou lidmaatskap bly aktief tot die volgende hernieuwingsdatum.', 'ink-foundation' ), 'ink-lid__hulp' )
		) . $kaart( $h3( __( 'Jou voordele', 'ink-foundation' ) ) . ink_foundation_lid_voordele( 'lid' ) );

		if ( ! empty( $summary['renewal_failed'] ) && function_exists( 'ink_foundation_renewal_plans' ) ) {
			// The failed payment's "Betaal nou" lands here: the same renew picker the manual state shows.
			$right .= '<div class="ink-card ink-lid__kaart" id="ink-hernieu-nou">'
				. $h3( __( 'Hernieu lidmaatskap', 'ink-foundation' ) )
				. ink_foundation_lid_kieser( ink_foundation_renewal_plans(), __( 'Hernieu nou', 'ink-foundation' ), true, '', 'ink-duur-' . $where . '-betaal' )
				. '</div>';
		}

		return '<div class="ink-lid"><div class="ink-lid__kol">' . ink_foundation_lid_status_kaart( $summary, $step_url( 'kanselleer' ) ) . '</div><div class="ink-lid__kol">' . $right . '</div></div>';
	}
}

if ( ! function_exists( 'ink_foundation_lid_switch_card' ) ) {
	/**
	 * "Kies eerder ’n korter duur" (board ProfielLidmaatskapKanselleerBevestig): every
	 * sellable term (the member's own is shown but disabled), the shortest other term picked, and "Skakel oor na …" (the label follows the pick,
	 * `lidmaatskap.js`). '' when no other term is on sale.
	 *
	 * @param array<string, mixed> $summary From {@see ink_foundation_membership_summary()}.
	 * @param string               $post    The escaped `admin-post.php` URL.
	 * @param string               $fields  The hidden action + nonce fields.
	 * @return string
	 */
	function ink_foundation_lid_switch_card( array $summary, string $post, string $fields ): string {
		$current = (int) ( $summary['months'] ?? 0 );
		$plans   = function_exists( 'ink_foundation_renewal_plans' ) ? ink_foundation_renewal_plans() : array();
		$cards   = '';
		$first   = '';

		foreach ( $plans as $i => $plan ) {
			$months = (int) ( $plan['months'] ?? 0 );

			if ( empty( $plan['is_available'] ) || $months <= 0 ) {
				continue;
			}

			// The board draws every term, the member's own included (owner D74). Switching to the
			// term they are already on does nothing, so that one is shown but cannot be picked.
			$label   = (string) ( $plan['term_label'] ?? '' );
			$is_now  = $current > 0 && $months === $current;
			$first   = '' === $first && ! $is_now ? $label : $first;
			$id     = 'ink-skakel-' . $i;
			$cards .= '<label class="ink-card--selectable" for="' . esc_attr( $id ) . '"><input type="radio" id="' . esc_attr( $id ) . '" name="duur" value="' . esc_attr( (string) $months ) . '" data-ink-skakel-term="' . esc_attr( $label ) . '"' . ( $is_now ? ' disabled' : ( $label === $first ? ' checked' : '' ) ) . '>'
				. '<span class="ink-lid__duur-naam">' . esc_html( $label ) . '</span>'
				. '<span class="ink-lid__duur-prys">' . esc_html( (string) ( $plan['price_display'] ?? '' ) ) . '</span></label>';
		}

		if ( '' === $cards ) {
			return '';
		}

		/* translators: %s: a term ("1 maand"). */
		$template = __( 'Skakel oor na %s', 'ink-foundation' );

		return '<form class="ink-card ink-lid__kaart" method="post" action="' . $post . '" data-ink-skakel>' . $fields
			. '<h3 class="ink-heading-h3">' . esc_html__( 'Kies eerder ’n korter duur', 'ink-foundation' ) . '</h3>'
			. '<p>' . esc_html__( 'Wil jy graag aanhou skryf, maar met minder verbintenis? Skakel oor na ’n kort duur en hernieu net so lank as wat jy wil.', 'ink-foundation' ) . '</p>'
			. '<div class="ink-lid__duur" role="radiogroup">' . $cards . '</div>'
			. '<div class="ink-lid__aksies"><button type="submit" class="ink-btn ink-btn--outline ink-btn--lg" data-ink-skakel-knoppie data-ink-skakel-sjabloon="' . esc_attr( $template ) . '">' . esc_html( sprintf( $template, $first ) ) . '</button></div>'
			. '</form>';
	}
}

if ( ! function_exists( 'ink_foundation_lid_renewal_notice' ) ) {
	/**
	 * The notices above the Lidmaatskap state (boards ProfielLidmaatskapHernuwingMislukt, -Verskuif and
	 * -Af; the board puts them above the grid, `margin-bottom: s-24`):
	 *
	 *  - the member's last automatic renewal payment failed (`renewal_failed`): red, with "Betaal nou"
	 *    leading to the renew picker the failed state shows;
	 *  - `?ink-lid-kennis=geskakel` after "Skakel oor": green, with the next renewal date;
	 *  - `?ink-lid-kennis=fout` after a renewal action that did not go through at Payfast: red
	 *    (wording from the owner, D59);
	 *  - automatic renewal is off while the membership is still active (`renewal_off`: Payfast ended the
	 *    subscription): warning, with the date the membership ends.
	 *
	 * @param array<string, mixed> $summary From {@see ink_foundation_membership_summary()}.
	 * @return string The markup ('' when there is nothing to say).
	 */
	function ink_foundation_lid_renewal_notice( array $summary = array() ): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice key.
		$key   = isset( $_GET['ink-lid-kennis'] ) && is_scalar( $_GET['ink-lid-kennis'] ) ? sanitize_key( wp_unslash( (string) $_GET['ink-lid-kennis'] ) ) : '';
		$style = ' style="margin-bottom:var(--wp--preset--spacing--s-24)"';
		$html  = '';

		if ( 'fout' === $key ) {
			$html .= '<div class="ink-notice ink-notice--fout" role="alert"' . $style . '>' . esc_html__( 'Dit het nie gewerk nie. Jou lidmaatskap het nie verander nie. Probeer asseblief weer of kontak ons indien dit weer gebeur.', 'ink-foundation' ) . '</div>';
		} elseif ( 'geskakel' === $key ) {
			$next = (string) ( $summary['renewal_date'] ?? $summary['end'] ?? '' );
			$text = __( 'Jou hernieuwing is na jou nuwe termyn verskuif.', 'ink-foundation' );

			if ( '' !== $next ) {
				/* translators: %s: the date of the next renewal. */
				$text .= ' ' . sprintf( __( 'Die volgende hernieuwing is op %s.', 'ink-foundation' ), $next );
			}

			$html .= '<div class="ink-notice ink-notice--ok" role="status"' . $style . '>' . esc_html( $text ) . '</div>';
		}

		if ( ! empty( $summary['renewal_failed'] ) ) {
			$html .= '<div class="ink-notice ink-notice--fout" role="alert"' . $style . '>' . esc_html__( 'Die hernieuwingsbetaling het nie deurgegaan nie.', 'ink-foundation' )
				. ' <a href="#ink-hernieu-nou">' . esc_html__( 'Betaal nou', 'ink-foundation' ) . '</a> ' . esc_html__( 'om jou lidmaatskap aktief te hou.', 'ink-foundation' ) . '</div>';
		} elseif ( ! empty( $summary['renewal_off'] ) && ! empty( $summary['end'] ) ) {
			$html .= '<div class="ink-notice ink-notice--waarskuwing" role="status"' . $style . '>' . esc_html(
				/* translators: %s: the date the membership ends. */
				sprintf( __( 'Outomatiese hernieuwing is afgeskakel. Jou lidmaatskap verval op %s.', 'ink-foundation' ), (string) $summary['end'] )
			) . '</div>';
		}

		return $html;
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
					. '<a class="ink-btn ink-btn--outline ink-btn--lg" href="' . esc_url( home_url( '/meld-aan' ) ) . '">' . esc_html( function_exists( 'ink_foundation_term' ) ? ink_foundation_term( 'teken_in', 'Meld aan' ) : 'Meld aan' ) . '</a></div>'
				);
				$b = $kaart(
					$h3( __( 'Lidmaatskap', 'ink-foundation' ) )
					. $p( __( 'Met ’n gratis profiel kan jy daarna lid word om ook die volgende te geniet:', 'ink-foundation' ) )
					. ink_foundation_lid_voordele( 'lid' )
					. ink_foundation_lid_kieser( $plans, __( 'Registreer om aan te sluit', 'ink-foundation' ), false, home_url( '/registreer' ), $prefix )
					. $p( __( 'Kies hoe lank jy wil aansluit; jy betaal eers nadat jy geregistreer het. Jou lidmaatskap hernieu by verstek outomaties, en jy kan enige tyd kanselleer.', 'ink-foundation' ), 'ink-lid__hulp' )
				);
				return '<div class="ink-lid ink-lid--een"><div class="ink-lid__kol">' . $a . $b . '</div></div>';

			case 'aktief':
			case 'binnekort':
				// The notices above the grid (renewal payment failed / switched / automatic renewal off).
				$top = ink_foundation_lid_renewal_notice( $summary );

				// Automatic renewal (or cancelled out of it): the Aktief / cancel boards.
				if ( 'handmatig' !== (string) ( $summary['renewal'] ?? 'handmatig' ) ) {
					return $top . ink_foundation_lid_renewal_body( $summary, $where );
				}

				$left  = ink_foundation_lid_status_kaart( $summary );
				$right = '';

				if ( 'binnekort' === $state ) {
					$right .= '<div class="ink-notice ink-notice--waarskuwing" role="status">' . esc_html__( 'Jou lidmaatskap verstryk binnekort. Hernieu nou om al jou voordele te behou.', 'ink-foundation' ) . '</div>';
				}

				// Renewed by hand: the Binnekort board's renew picker (with the auto-renew box,
				// so the member can switch to automatic renewal), plus the benefits card.
				$right .= $kaart(
					$renew_h
					. $p( __( 'Kies hoe lank jy jou INK-lidmaatskap wil hernieu. Jou nuwe tydperk begin nadat die huidige een eindig.', 'ink-foundation' ), 'has-muted-text-color' )
					. ink_foundation_lid_kieser( $renew, __( 'Hernieu nou', 'ink-foundation' ), true, '', $prefix )
				);

				if ( 'aktief' === $state ) {
					$right .= $kaart( $h3( __( 'Jou voordele', 'ink-foundation' ) ) . ink_foundation_lid_voordele( 'lid' ) );
				}

				return $top . '<div class="ink-lid"><div class="ink-lid__kol">' . $left . '</div><div class="ink-lid__kol">' . $right . '</div></div>';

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
				$c = $kaart(
					$h3( __( 'Sluit nou aan', 'ink-foundation' ) )
					. $p( __( 'Kies hoe lank jy wil aansluit.', 'ink-foundation' ), 'has-muted-text-color' )
					. ink_foundation_lid_kieser( $plans, __( 'Sluit nou aan', 'ink-foundation' ), true, '', $prefix )
				);
				return '<div class="ink-lid ink-lid--een"><div class="ink-lid__kol">' . $a . $b . $c . '</div></div>';
		}
	}
}
