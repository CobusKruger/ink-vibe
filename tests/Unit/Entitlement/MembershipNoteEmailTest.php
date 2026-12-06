<?php
/**
 * Unit tests for {@see \Ink\Entitlement\MembershipNoteEmail} (owner ruling D49, 2026-12-06).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Entitlement;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Entitlement\MembershipNoteEmail;
use Ink\Entitlement\MembershipsEmails;
use Ink\Notifications\Api;
use Ink\Notifications\Notifier;
use Ink\Notifications\TemplateStore;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'get_option' )->justReturn( array() );
	Functions\when( 'update_option' )->justReturn( true );
	Functions\when( 'wp_strip_all_tags' )->alias( static fn ( string $t ): string => strip_tags( $t ) );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

function ink_note_store(): TemplateStore {
	$store  = new TemplateStore();
	$facade = new \ReflectionClass( Api::class );

	foreach ( array( 'store', 'notifier' ) as $prop ) {
		$facade->getProperty( $prop )->setValue( null, null );
	}

	Api::bootstrap( $store, new Notifier( $store ) );

	return $store;
}

test( 'the letter registers Afrikaans and ON by default, and the English plugin e-mail is switched off', function (): void {
	$store = ink_note_store();

	( new MembershipNoteEmail() )->register();

	expect( $store->isEnabled( MembershipNoteEmail::KEY ) )->toBeTrue()
		->and( $store->get( MembershipNoteEmail::KEY )?->group )->toBe( 'Lidmaatskap' )
		->and( $store->subject( MembershipNoteEmail::KEY ) )->toBe( '’n Nota oor jou INK-lidmaatskap' )
		->and( $store->body( MembershipNoteEmail::KEY ) )->toContain( '{nota}' )->toContain( '{skrywer}' )
		->and( has_action( 'wc_memberships_new_user_membership_note', array( MembershipNoteEmail::class, 'onNote' ) ) )->not->toBeFalse()
		->and( MembershipsEmails::DISABLED_IDS )->toContain( 'WC_Memberships_User_Membership_Note_Email' );
} );

test( 'a note with notify ticked mails the member once; one without sends nothing', function (): void {
	ink_note_store();
	MembershipNoteEmail::registerTemplate();

	$plan       = new class() {
		public function get_name(): string {
			return 'Gewone lid';
		}
	};
	$membership = new class( $plan ) {
		public function __construct( private object $plan ) {}

		public function get_user_id(): int {
			return 5;
		}

		public function get_plan(): object {
			return $this->plan;
		}
	};
	$user       = new \WP_User();
	$user->user_email   = 'lid@ink.test';
	$user->display_name = 'Marie';

	Functions\when( 'wc_memberships_get_user_membership' )->justReturn( $membership );
	Functions\when( 'get_userdata' )->justReturn( $user );
	Functions\when( 'home_url' )->alias( static fn ( string $p = '' ): string => 'https://ink.test' . $p );

	$sent = array();
	Functions\when( 'wp_mail' )->alias(
		static function ( string $to, string $subject, string $html ) use ( &$sent ): bool {
			$sent[] = array( $to, $subject, $html );

			return true;
		}
	);

	MembershipNoteEmail::onNote( array( 'user_membership_id' => 9, 'membership_note' => "Jou foto\nis reg.", 'notify' => false ) );
	MembershipNoteEmail::onNote( array( 'user_membership_id' => 9, 'membership_note' => "Jou foto\nis reg.", 'notify' => true ) );

	expect( $sent )->toHaveCount( 1 )
		->and( $sent[0][0] )->toBe( 'lid@ink.test' )
		->and( $sent[0][2] )->toContain( 'Hallo Marie,' )->toContain( 'Gewone lid-lidmaatskap' )->toContain( 'Jou foto is reg.' )->toContain( 'https://ink.test/my-profiel/#lidmaatskap' )
		->and( $sent[0][2] )->not->toContain( '{' );
} );
