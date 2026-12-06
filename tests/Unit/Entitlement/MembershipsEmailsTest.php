<?php
/**
 * Unit tests for {@see \Ink\Entitlement\MembershipsEmails} (owner ruling D32, 2026-12-05).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Entitlement;

use Ink\Entitlement\MembershipsEmails;
use Brain\Monkey;

beforeEach( function (): void {
	Monkey\setUp();
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

test( 'every WC Memberships member e-mail INK replaces is switched off through WooCommerce\'s own filter', function (): void {
	( new MembershipsEmails() )->register();

	foreach ( MembershipsEmails::DISABLED_IDS as $id ) {
		expect( has_filter( 'woocommerce_email_enabled_' . $id, array( MembershipsEmails::class, 'off' ) ) )->not->toBeFalse();
		expect( MembershipsEmails::off() )->toBeFalse();
	}

	expect( MembershipsEmails::DISABLED_IDS )->toBe(
		array(
			'WC_Memberships_User_Membership_Activated_Email',
			'WC_Memberships_User_Membership_Ended_Email',
			'WC_Memberships_User_Membership_Ending_Soon_Email',
			'WC_Memberships_User_Membership_Renewal_Reminder_Email',
		)
	);
} );

test( 'the staff note e-mail and WooCommerce order e-mails are left alone', function (): void {
	( new MembershipsEmails() )->register();

	expect( has_filter( 'woocommerce_email_enabled_WC_Memberships_User_Membership_Note_Email' ) )->toBeFalse()
		->and( has_filter( 'woocommerce_email_enabled_customer_processing_order' ) )->toBeFalse();
} );
