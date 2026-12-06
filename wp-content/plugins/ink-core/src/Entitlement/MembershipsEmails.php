<?php
/**
 * Switches off WooCommerce Memberships' own member e-mails (owner ruling D32, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * WooCommerce Memberships mails members in English on its own schedule. INK sends its own
 * Afrikaans letters for the same moments (through Notifications, switched on by staff once
 * the copy is in), so the plugin's copies are turned off in code, on any install, with no
 * admin setting to remember:
 *
 *  - "membership activated"  -> {@see PurchaseActivation::ACTIVATED_TEMPLATE_KEY}
 *  - "membership ended"      -> {@see PurchaseActivation::DEACTIVATED_TEMPLATE_KEY}
 *  - "ending soon"           -> {@see LifecycleEmails} (7 / 14 days before)
 *  - "renewal reminder"      -> {@see RenewalEmails::UPCOMING_KEY}
 *  - "membership note"       -> off, and no INK letter replaces it (owner ruling D49: staff send manual e-mails)
 *
 * The mechanism is WooCommerce's own `woocommerce_email_enabled_{id}` filter (the id of a
 * WC Memberships e-mail is its class name), applied by `WC_Email::is_enabled()`.
 *
 * WooCommerce's customer order e-mails are replaced the same way by `Ink\Checkout\OrderEmails`.
 *
 * @package Ink\Core
 */
final class MembershipsEmails {

	/**
	 * The WC Memberships e-mail ids INK replaces.
	 *
	 * @var list<string>
	 */
	public const DISABLED_IDS = array(
		'WC_Memberships_User_Membership_Activated_Email',
		'WC_Memberships_User_Membership_Ended_Email',
		'WC_Memberships_User_Membership_Ending_Soon_Email',
		'WC_Memberships_User_Membership_Renewal_Reminder_Email',
		'WC_Memberships_User_Membership_Note_Email',
	);

	/**
	 * Wire one filter per e-mail id.
	 */
	public function register(): void {
		foreach ( self::DISABLED_IDS as $id ) {
			add_filter( 'woocommerce_email_enabled_' . $id, array( self::class, 'off' ) );
		}
	}

	/**
	 * The filter callback: the e-mail is not enabled.
	 *
	 * @return bool
	 */
	public static function off(): bool {
		return false;
	}
}
