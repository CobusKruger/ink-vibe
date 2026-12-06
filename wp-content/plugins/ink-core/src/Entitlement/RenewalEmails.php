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
 * store: plain text, `{skrywer}` greeting, staff edit the copy and switch each on):
 *
 *  - **renewal upcoming** (Story 4.10, the "recurring-renewal warning variant"): sent INSTEAD
 *    of the expiry warning to a member whose membership renews automatically, on the same
 *    schedule ({@see LifecycleEmails::sendWarning()});
 *  - **renewed**: a renewal payment went through and the term was extended;
 *  - **payment failed**: Payfast could not collect a renewal; the membership runs to the end
 *    of the paid term.
 *
 * No human Afrikaans exists yet for these letters, so the defaults are copy-debt markers
 * (house rule: never AI-translate) and every toggle starts OFF; staff fill the copy in the
 * Notifications screen and switch the letters on. The payment-failed letter is the
 * exception that has a human line to reuse, the status message "Jou betaling het misluk of
 * is gekanselleer." (afrikaans-terms.md Deel 3), so its body uses it; its subject is debt.
 *
 * @package Ink\Core
 */
final class RenewalEmails {

	/** Renewal coming up (Story 4.10). */
	public const UPCOMING_KEY = 'ink_membership_renewal_upcoming_email';

	/** Renewed. */
	public const RENEWED_KEY = 'ink_membership_renewed_email';

	/** Renewal payment failed. */
	public const FAILED_KEY = 'ink_membership_payment_failed_email';

	/** The new term has started after "Skakel oor" (ruling D34); sent instead of "renewed". */
	public const CHANGED_KEY = 'ink_membership_changed_email';

	/**
	 * Register the three templates (toggles OFF).
	 */
	public static function registerTemplates(): void {
		$tokens = array( 'skrywer', 'datum', 'bedrag' );

		Notifications::registerTemplate(
			new Template(
				self::UPCOMING_KEY,
				__( '[NEEDS HUMAN AFRIKAANS] EPOS-HERNUWING-BINNEKORT-ONDERWERP', 'ink-core' ),
				__( '[NEEDS HUMAN AFRIKAANS] EPOS-HERNUWING-BINNEKORT ({skrywer}, {datum}, {bedrag})', 'ink-core' ),
				false,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( '[NEEDS HUMAN AFRIKAANS] EPOS-HERNUWING-BINNEKORT-ETIKET', 'ink-core' ),
				tokens: $tokens
			)
		);

		Notifications::registerTemplate(
			new Template(
				self::RENEWED_KEY,
				__( '[NEEDS HUMAN AFRIKAANS] EPOS-HERNIEU-ONDERWERP', 'ink-core' ),
				__( '[NEEDS HUMAN AFRIKAANS] EPOS-HERNIEU ({skrywer}, {datum}, {bedrag})', 'ink-core' ),
				false,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( '[NEEDS HUMAN AFRIKAANS] EPOS-HERNIEU-ETIKET', 'ink-core' ),
				tokens: $tokens
			)
		);

		// Owner subject (ruling D34); body is copy-debt. Toggle OFF like the others.
		Notifications::registerTemplate(
			new Template(
				self::CHANGED_KEY,
				__( 'Jou lidmaatskap het verander', 'ink-core' ),
				__( '[NEEDS HUMAN AFRIKAANS] EPOS-LIDMAATSKAP-VERANDER ({skrywer}, {datum}, {bedrag})', 'ink-core' ),
				false,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( '[NEEDS HUMAN AFRIKAANS] EPOS-LIDMAATSKAP-VERANDER-ETIKET', 'ink-core' ),
				tokens: $tokens
			)
		);

		Notifications::registerTemplate(
			new Template(
				self::FAILED_KEY,
				__( '[NEEDS HUMAN AFRIKAANS] EPOS-BETALING-MISLUK-ONDERWERP', 'ink-core' ),
				__( 'Hallo {skrywer}. Jou betaling het misluk of is gekanselleer.', 'ink-core' ),
				false,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( 'Betaling misluk of gekanselleer', 'ink-core' ),
				tokens: $tokens
			)
		);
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

		Notifications::send(
			$key,
			(string) $user->user_email,
			array(
				'skrywer' => $skrywer,
				'datum'   => null !== $date ? date_i18n( (string) get_option( 'date_format' ), $date ) : '',
				'bedrag'  => $amount > 0 ? (string) PriceFormat::rand( (string) ( $amount / 100 ) ) : '',
			)
		);
	}
}
