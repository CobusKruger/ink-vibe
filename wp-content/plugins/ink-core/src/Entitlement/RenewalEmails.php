<?php
/**
 * Automatic-renewal e-mails (Stories 4.9 / 4.10, owner ruling 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

use Ink\Notifications\Api as Notifications;
use Ink\Notifications\Template;

defined( 'ABSPATH' ) || exit;

/**
 * The lifecycle e-mails recurring billing adds (plus the "changed" letter of a term switch, D34), as Notifications form letters (the 1.12
 * store: basic HTML, `{skrywer}` greeting, staff edit the copy and switch each on):
 *
 *  - **renewal upcoming** (Story 4.10, the "recurring-renewal warning variant"): sent INSTEAD
 *    of the expiry warning to a member whose membership renews automatically, on the same
 *    schedule ({@see LifecycleEmails::sendWarning()});
 *  - **renewed**: a renewal payment went through and the term was extended;
 *  - **payment failed**: Payfast could not collect a renewal; the membership runs to the end
 *    of the paid term.
 *
 * The copy is the board "Lidmaatskap · e-posse (hernuwing)" (owner-reviewed Afrikaans, used as written). Every toggle
 * starts ON (owner ruling D70, 2026-12-06; a value staff saved in the Notifications screen still wins, and they can edit the copy there).
 *
 * @package Ink\Core
 */
final class RenewalEmails {

	/** Renewal coming up (Story 4.10). */
	public const UPCOMING_KEY = 'ink_membership_renewal_upcoming_email';

	/** Renewed. */
	public const RENEWED_KEY = 'ink_membership_renewed_email';

	/** The renew picker on the Lidmaatskap tab (shown to a member whose renewal payment failed). */
	public const PAY_ANCHOR = 'ink-hernieu-nou';

	/** Renewal payment failed. */
	public const FAILED_KEY = 'ink_membership_payment_failed_email';

	/** The new term has started after "Skakel oor" (ruling D34); sent instead of "renewed". */
	public const CHANGED_KEY = 'ink_membership_changed_email';

	/** The small print every letter ends with (board "Lidmaatskap · e-posse (hernuwing)"). */
	private static function footer(): string {
		return '<p>' . __( 'Jy kry hierdie e-pos omdat jy ’n INK-lid is. Jy kan jou lidmaatskap enige tyd onder My profiel, Lidmaatskap bestuur.', 'ink-core' ) . '</p>';
	}

	/**
	 * A letter body in the boards' order: heading line, greeting, paragraphs, the button link, the small print.
	 *
	 * Basic HTML only (the Notifications editor's tag set): the heading is a bold paragraph and the
	 * button a plain link. `{skakel}` is the member's Lidmaatskap tab.
	 *
	 * @param string       $heading    The heading (may hold tokens).
	 * @param list<string> $paragraphs The body paragraphs (may hold tokens and `<strong>`).
	 * @param string       $button     The link text.
	 */
	public static function letterBody( string $heading, array $paragraphs, string $button ): string {
		$html = '<p><strong>' . $heading . '</strong></p><p>' . __( 'Hallo {skrywer},', 'ink-core' ) . '</p>';

		foreach ( $paragraphs as $paragraph ) {
			$html .= '<p>' . $paragraph . '</p>';
		}

		return $html . '<p><a href="{skakel}">' . $button . '</a></p>' . self::footer();
	}

	/**
	 * Register the four templates (toggles ON by default, D70).
	 *
	 * Copy: the board "Lidmaatskap · e-posse (hernuwing)" (letters 1, 2, 3 and 5; letter 4 is
	 * {@see LifecycleEmails}). The seven days of letter 1 are a board placeholder: the real lead
	 * is the expiry-warning schedule, so the heading takes `{dae}`.
	 */
	public static function registerTemplates(): void {
		$tokens = array( 'skrywer', 'datum', 'bedrag', 'duur', 'dae', 'skakel' );

		Notifications::registerTemplate(
			new Template(
				self::UPCOMING_KEY,
				__( 'Jou lidmaatskap word binnekort hernieu', 'ink-core' ),
				self::letterBody(
					__( 'Jou lidmaatskap word oor {dae} dae hernieu', 'ink-core' ),
					array(
						__( 'Jou {duur}-lidmaatskap word op <strong>{datum}</strong> outomaties hernieu vir <strong>{bedrag}</strong>. Jy hoef niks te doen nie.', 'ink-core' ),
						__( 'Wil jy nie hernieu nie? Kanselleer voor daardie datum.', 'ink-core' ),
					),
					__( 'Bestuur my lidmaatskap', 'ink-core' )
				),
				true,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( 'Voor ’n outomatiese hernieuwing', 'ink-core' ),
				tokens: $tokens
			)
		);

		Notifications::registerTemplate(
			new Template(
				self::RENEWED_KEY,
				__( 'Jou lidmaatskap is hernieu', 'ink-core' ),
				self::letterBody(
					__( 'Dankie, jou lidmaatskap is hernieu', 'ink-core' ),
					array(
						__( 'Ons het jou betaling van <strong>{bedrag}</strong> ontvang. Jou lidmaatskap is aktief tot <strong>{datum}</strong>.', 'ink-core' ),
					),
					__( 'Sien my lidmaatskap', 'ink-core' )
				),
				true,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( 'Hernieuwingsbetaling ontvang', 'ink-core' ),
				tokens: $tokens
			)
		);

		// Ruling D34: sent after "Skakel oor" instead of "renewed". The board names the new term only; `{datum}`
		// is the next renewal and `{bedrag}` stays available for staff who edit the copy.
		Notifications::registerTemplate(
			new Template(
				self::CHANGED_KEY,
				__( 'Jou lidmaatskap het verander', 'ink-core' ),
				self::letterBody(
					__( 'Jou lidmaatskap is verander', 'ink-core' ),
					array(
						__( 'Jou lidmaatskap is verander na <strong>{duur}</strong>. Jou volgende hernieuwing is op <strong>{datum}</strong>.', 'ink-core' ),
					),
					__( 'Sien my lidmaatskap', 'ink-core' )
				),
				true,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( 'Lidmaatskap verander', 'ink-core' ),
				tokens: $tokens
			)
		);

		// `{skakel}` here leads to the renew picker the Lidmaatskap tab shows to a member whose payment failed.
		Notifications::registerTemplate(
			new Template(
				self::FAILED_KEY,
				__( 'Ons kon nie jou lidmaatskap hernieu nie', 'ink-core' ),
				self::letterBody(
					__( 'Jou hernieuwingsbetaling het nie deurgegaan nie', 'ink-core' ),
					array(
						__( 'Die hernieuwingsbetaling van <strong>{bedrag}</strong> het nie deurgegaan nie. Betaal asseblief self sodat jou lidmaatskap aktief bly.', 'ink-core' ),
					),
					__( 'Betaal nou', 'ink-core' )
				),
				true,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( 'Hernieuwingsbetaling het nie deurgegaan nie', 'ink-core' ),
				tokens: $tokens
			)
		);
	}

	/**
	 * The member's Lidmaatskap tab (the `{skakel}` of every letter).
	 *
	 * @param string $fragment The page anchor (no `#`); the tab itself when empty.
	 */
	public static function membershipUrl( string $fragment = '' ): string {
		return home_url( '/my-profiel/' ) . '#' . ( '' !== $fragment ? $fragment : 'lidmaatskap' );
	}

	/**
	 * A term as a word ("12 maande"). Pure.
	 *
	 * @param int $months The term in months.
	 */
	public static function termLabel( int $months ): string {
		/* translators: %d: number of months. */
		return sprintf( _n( '%d maand', '%d maande', $months, 'ink-core' ), $months );
	}

	/**
	 * Send one of the letters to a member.
	 *
	 * @param string   $key     One of the *_KEY constants.
	 * @param int      $user_id The member.
	 * @param int|null $date    The renewal / end date (UNIX), if any.
	 * @param int      $amount  The amount in cents (0 when not relevant).
	 */
	public static function send( string $key, int $user_id, ?int $date, int $amount ): void {
		$user = get_userdata( $user_id );

		if ( ! ( $user instanceof \WP_User ) || '' === (string) $user->user_email ) {
			return;
		}

		$skrywer = '' !== (string) $user->display_name ? (string) $user->display_name : (string) $user->user_login;
		$record  = ( new RenewalStore() )->get( $user_id );
		$months  = null !== $record ? $record->months : 0;
		$days    = null !== $date ? max( 1, (int) ceil( ( $date - time() ) / 86400 ) ) : 0;

		Notifications::send(
			$key,
			(string) $user->user_email,
			array(
				'skrywer' => $skrywer,
				'datum'   => null !== $date ? date_i18n( (string) get_option( 'date_format' ), $date ) : '',
				'bedrag'  => $amount > 0 ? (string) PriceFormat::rand( (string) ( $amount / 100 ) ) : '',
				'duur'    => $months > 0 ? self::termLabel( $months ) : '',
				'dae'     => (string) $days,
				'skakel'  => self::membershipUrl( self::FAILED_KEY === $key ? self::PAY_ANCHOR : '' ),
			)
		);
	}
}
