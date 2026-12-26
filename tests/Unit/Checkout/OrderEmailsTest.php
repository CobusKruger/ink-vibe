<?php
/**
 * Unit tests for {@see \Ink\Checkout\OrderEmails} (owner ruling D50, 2026-12-06).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Checkout;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Checkout\OrderEmails;
use Ink\Notifications\Api;
use Ink\Notifications\Notifier;
use Ink\Notifications\TemplateStore;

/**
 * A fresh store behind the facade, so the registered letters can be read back.
 */
function ink_order_emails_store(): TemplateStore {
	$store    = new TemplateStore();
	$notifier = new Notifier( $store );
	$facade   = new \ReflectionClass( Api::class );

	foreach ( array( 'store', 'notifier' ) as $prop ) {
		$facade->getProperty( $prop )->setValue( null, null );
	}

	Api::bootstrap( $store, $notifier );

	return $store;
}

// A minimal WooCommerce order: every getter answers from the array it was built with.
if ( ! class_exists( 'WC_Order', false ) ) {
	eval( // phpcs:ignore Squiz.PHP.Eval.Discouraged -- WooCommerce is not loaded in the unit suite.
		<<<'PHP'
		class WC_Order {
			public function __construct( public array $d = array() ) {}
			public function __call( string $name, array $args ): mixed {
				$value = $this->d[ $name ] ?? '';
				return $value instanceof \Closure ? $value( ...$args ) : $value;
			}
			public function needs_payment() { return false; }
			public function get_checkout_payment_url( $on_checkout = false ) { return $this->d['pay'] ?? ''; }
			public function get_checkout_order_received_url() { return $this->d['received'] ?? ''; }
		}
		PHP
	);
}

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'get_option' )->justReturn( array() );
	Functions\when( 'update_option' )->justReturn( true );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

test( 'the five letters register in group Bestellings, Afrikaans, and ON by default', function (): void {
	$store = ink_order_emails_store();

	OrderEmails::registerTemplates();

	foreach ( array( OrderEmails::PROCESSING_KEY, OrderEmails::COMPLETED_KEY, OrderEmails::FAILED_KEY, OrderEmails::ON_HOLD_KEY, OrderEmails::NOTE_KEY ) as $key ) {
		$template = $store->get( $key );

		expect( $template )->not->toBeNull()
			->and( $template->group )->toBe( 'Bestellings' )
			->and( $store->isEnabled( $key ) )->toBeTrue()
			->and( $store->subject( $key ) )->not->toBe( '' )
			->and( $store->body( $key ) )->toContain( '{skrywer}' )->toContain( '{bestelnommer}' )->toContain( '{skakel}' );

		// No English left behind in the defaults.
		expect( strtolower( $store->subject( $key ) . $store->body( $key ) ) )->not->toMatch( '/\b(order|thank|your|payment|completed|failed)\b/' );
	}

	expect( $store->body( OrderEmails::PROCESSING_KEY ) )->toContain( '{reels}' )->toContain( '{totaal}' )->toContain( '{boodskap}' )
		->and( $store->body( OrderEmails::NOTE_KEY ) )->toContain( '{nota}' );
} );

test( 'staff can still switch a letter off', function (): void {
	$store = ink_order_emails_store();
	OrderEmails::registerTemplates();

	Functions\when( 'get_option' )->justReturn( array( OrderEmails::FAILED_KEY => array( 'enabled' => false ) ) );

	expect( $store->isEnabled( OrderEmails::FAILED_KEY ) )->toBeFalse()
		->and( $store->isEnabled( OrderEmails::COMPLETED_KEY ) )->toBeTrue();
} );

test( 'register() switches off exactly the English customer e-mails and hooks the WooCommerce events', function (): void {
	Functions\when( 'get_option' )->justReturn( array() );

	( new OrderEmails() )->register();

	foreach ( OrderEmails::DISABLED_IDS as $id ) {
		expect( has_filter( 'woocommerce_email_enabled_' . $id, '__return_false' ) )->not->toBeFalse();
	}

	expect( OrderEmails::DISABLED_IDS )->toContain( 'customer_processing_order', 'customer_completed_order', 'customer_failed_order', 'customer_on_hold_order', 'customer_note', 'customer_new_account', 'customer_reset_password' )
		->and( OrderEmails::DISABLED_IDS )->not->toContain( 'new_order' )
		->and( has_action( 'woocommerce_order_status_pending_to_processing', array( OrderEmails::class, 'onProcessing' ) ) )->not->toBeFalse()
		->and( has_action( 'woocommerce_order_status_failed_to_processing', array( OrderEmails::class, 'onProcessing' ) ) )->not->toBeFalse()
		->and( has_action( 'woocommerce_order_status_completed', array( OrderEmails::class, 'onCompleted' ) ) )->not->toBeFalse()
		->and( has_action( 'woocommerce_order_status_failed', array( OrderEmails::class, 'onFailed' ) ) )->not->toBeFalse()
		->and( has_action( 'woocommerce_order_status_pending_to_on-hold', array( OrderEmails::class, 'onOnHold' ) ) )->not->toBeFalse()
		->and( has_action( 'woocommerce_new_customer_note', array( OrderEmails::class, 'onNote' ) ) )->not->toBeFalse()
		->and( has_filter( 'woocommerce_email_recipient_new_order', array( OrderEmails::class, 'adminRecipient' ) ) )->not->toBeFalse();
} );

test( 'the admin new-order e-mail keeps its recipient, else goes to the site admin address', function (): void {
	Functions\when( 'get_option' )->alias( static fn ( string $name ) => 'admin_email' === $name ? 'admin@ink.test' : array() );

	expect( OrderEmails::adminRecipient( 'redaksie@ink.test' ) )->toBe( 'redaksie@ink.test' )
		->and( OrderEmails::adminRecipient( '' ) )->toBe( 'admin@ink.test' )
		->and( OrderEmails::adminRecipient( null ) )->toBe( 'admin@ink.test' );
} );

test( 'a renewal order made by automatic billing gets no order letter', function (): void {
	expect( OrderEmails::due( true, true ) )->toBeFalse()
		->and( OrderEmails::due( false, false ) )->toBeFalse()
		->and( OrderEmails::due( false, true ) )->toBeTrue();
} );

test( 'the letter reads for a lidmaatskap and for competition entries', function (): void {
	$lines = array(
		array( 'name' => 'Lidmaatskap: 12 maande', 'qty' => 1, 'total' => 'R600' ),
	);

	$member = OrderEmails::context( 'Jan', '1042', '6 Desember 2026', 'R600', $lines, 'lidmaatskap', 'https://ink.test/betaal/bestelling-ontvang/1042/?key=x' );
	$entry  = OrderEmails::context(
		'Jan',
		'1043',
		'6 Desember 2026',
		'R100',
		array(
			array( 'name' => 'Gedig A', 'qty' => 1, 'total' => 'R50' ),
			array( 'name' => 'Gedig B', 'qty' => 2, 'total' => 'R50' ),
		),
		'inskrywings',
		'https://ink.test/betaal/bestelling-ontvang/1043/?key=y'
	);

	expect( $member['boodskap'] )->toBe( 'Jou lidmaatskap is nou aktief.' )
		->and( $member['reels'] )->toBe( 'Lidmaatskap: 12 maande (R600)' )
		->and( $member['skakel'] )->toContain( '/betaal/' )->not->toContain( 'wp-login' )->not->toContain( 'my-account' )
		->and( $entry['boodskap'] )->toBe( 'Jou inskrywings is ingedien en tel nou vir die kompetisie.' )
		->and( $entry['reels'] )->toBe( 'Gedig A (R50); 2 × Gedig B (R50)' )
		->and( OrderEmails::message( 'inskrywings', 1 ) )->toBe( 'Jou inskrywing is ingedien en tel nou vir die kompetisie.' )
		->and( OrderEmails::message( 'ander' ) )->toBe( 'Dankie dat jy by INK bestel het.' );

	$one = OrderEmails::context( 'Jan', '1044', '6 Desember 2026', 'R50', array( array( 'name' => 'Gedig A', 'qty' => 1, 'total' => 'R50' ) ), 'inskrywings', 'https://ink.test/x/' );

	expect( $one['boodskap'] )->toBe( 'Jou inskrywing is ingedien en tel nou vir die kompetisie.' );

	// Every token the letter body uses is in the context.
	$store = ink_order_emails_store();
	OrderEmails::registerTemplates();
	preg_match_all( '/\{([a-z_]+)\}/', $store->body( OrderEmails::PROCESSING_KEY ), $found );

	expect( array_diff( $found[1], array_keys( $member ) ) )->toBe( array() );
} );

test( 'a staff note becomes one plain line', function (): void {
	Functions\when( 'wp_strip_all_tags' )->alias( static fn ( string $t ): string => strip_tags( $t ) );

	expect( OrderEmails::plainNote( "Hallo\n\n<b>daar</b>   lid " ) )->toBe( 'Hallo daar lid' )
		->and( OrderEmails::plainNote( null ) )->toBe( '' );
} );

test( 'a paid order sends the processing letter with the INK link, once, from WooCommerce\'s event', function (): void {
	$store = ink_order_emails_store();
	OrderEmails::registerTemplates();

	Functions\when( 'wp_strip_all_tags' )->alias( static fn ( string $t ): string => strip_tags( $t ) );
	Functions\when( 'date_i18n' )->justReturn( '6 Desember 2026' );
	Functions\when( 'get_option' )->alias( static fn ( string $name ) => 'date_format' === $name ? 'j F Y' : array() );
	Functions\when( 'get_userdata' )->justReturn( false );
	Functions\when( 'home_url' )->alias( static fn ( string $p = '' ): string => 'https://ink.test' . $p );

	$item = new class() {
		public function get_name(): string {
			return 'Gedig A';
		}

		public function get_type(): string {
			return 'fee';
		}
	};

	$order = new \WC_Order(
		array(
			'get_billing_email'      => 'jan@ink.test',
			'get_meta'               => static fn ( string $k ): string => '_ink_kompetisie_inskrywings' === $k ? '7,8' : '',
			'get_items'              => array( $item ),
			'get_line_total'         => '50',
			'get_date_created'       => new \DateTimeImmutable( '2026-12-06' ),
			'get_customer_id'        => 0,
			'get_billing_first_name' => 'Jan',
			'get_order_number'       => '1043',
			'get_total'              => '50',
			'received'               => 'https://ink.test/betaal/bestelling-ontvang/1043/?key=wc_order_x',
		)
	);

	$sent = array();
	Functions\when( 'wp_mail' )->alias(
		static function ( string $to, string $subject, string $html ) use ( &$sent ): bool {
			$sent[] = array( $to, $subject, $html );

			return true;
		}
	);

	OrderEmails::onProcessing( 1043, $order );

	expect( $sent )->toHaveCount( 1 )
		->and( $sent[0][0] )->toBe( 'jan@ink.test' )
		->and( $sent[0][1] )->toBe( 'Ons het jou betaling ontvang' )
		->and( $sent[0][2] )->toContain( 'Hallo Jan,' )->toContain( '1043' )->toContain( 'Gedig A (R50)' )->toContain( 'Jou inskrywing is ingedien' )->toContain( '/betaal/bestelling-ontvang/1043/' )
		->and( $sent[0][2] )->not->toContain( '{' );
} );

test( 'a renewal order or an order without an address sends nothing', function (): void {
	ink_order_emails_store();
	OrderEmails::registerTemplates();
	Functions\expect( 'wp_mail' )->never();

	$renewal = new \WC_Order(
		array(
			'get_billing_email' => 'jan@ink.test',
			'get_meta'          => static fn ( string $k ): string => '_ink_hernuwing_van' === $k ? '900' : '',
		)
	);
	$nobody  = new \WC_Order( array( 'get_billing_email' => '' ) );

	OrderEmails::onCompleted( 1, $renewal );
	OrderEmails::onFailed( 2, $nobody );
	OrderEmails::onNote( array( 'customer_note' => 'x' ) );
	OrderEmails::onNote( 'junk' );

	expect( true )->toBeTrue();
} );
