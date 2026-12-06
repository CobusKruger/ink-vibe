<?php
/**
 * Unit tests for INK's payment pages and the stock-screen redirects (owner ruling D30, 2026-12-05).
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Checkout;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Ink\Checkout\Module;
use Ink\Checkout\Page;
use Ink\Checkout\StockScreens;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_url' )->returnArg( 1 );
	Functions\when( 'home_url' )->alias( static fn ( string $path = '' ): string => 'https://ink.test' . $path );
} );

afterEach( function (): void {
	Monkey\tearDown();
} );

it( 'picks the view from the WooCommerce endpoint', function (): void {
	expect( Page::view( 12, 0 ) )->toBe( 'pay' )
		->and( Page::view( 0, 12 ) )->toBe( 'received' )
		->and( Page::view( 0, 0 ) )->toBe( 'checkout' );
} );

it( 'lets the order key or the order owner see an order, nobody else', function (): void {
	expect( Page::mayView( 'wc_order_x', 'wc_order_x', 0, 0 ) )->toBeTrue()
		->and( Page::mayView( '', 'wc_order_x', 5, 5 ) )->toBeTrue()
		->and( Page::mayView( 'wrong', 'wc_order_x', 5, 6 ) )->toBeFalse()
		->and( Page::mayView( '', '', 0, 0 ) )->toBeFalse();
} );

it( 'reads the payment state from the order status', function (): void {
	expect( Page::payState( 'processing' ) )->toBe( 'betaal' )
		->and( Page::payState( 'completed' ) )->toBe( 'betaal' )
		->and( Page::payState( 'pending' ) )->toBe( 'wag' )
		->and( Page::payState( 'on-hold' ) )->toBe( 'wag' )
		->and( Page::payState( 'failed' ) )->toBe( 'misluk' );
} );

it( 'renders the checkout with the auto-renew box and the total on the button', function (): void {
	$html = Page::checkoutHtml(
		array(
			'notices' => '',
			'action'  => 'https://ink.test/betaal/',
			'hidden'  => '<input type="hidden" name="woocommerce_checkout_place_order" value="1">',
			'first'   => 'Anna',
			'last'    => 'Botha',
			'country' => '',
			'email'   => 'anna@example.com',
			'lines'   => array( array( 'name' => 'INK-lidmaatskap: 12 maande', 'qty' => 1, 'total' => 'R600' ) ),
			'total'   => 'R600',
			'renew'   => '<label class="ink-lid__outo">outo</label>',
		)
	);

	expect( $html )->toContain( 'name="billing_first_name"' )
		->and( $html )->toContain( 'value="Anna"' )
		->and( $html )->toContain( '<option value="ZA" selected>' )
		->and( $html )->toContain( 'ink-lid__outo' )
		->and( $html )->toContain( 'woocommerce_checkout_place_order' )
		->and( $html )->toContain( 'ink-btn--primary' )
		->and( $html )->not->toContain( 'billing_address_1' );
} );

it( 'renders the thank-you page by payment state', function (): void {
	$vm = array(
		'notices'    => '',
		'state'      => 'betaal',
		'membership' => true,
		'number'     => '68930',
		'date'       => '17 Nov 2026',
		'total'      => 'R600',
		'email'      => 'a@b.c',
		'lines'      => array(),
		'renewal'    => '<p>outo</p>',
		'profile'    => '/my-profiel/',
		'write'      => '/skryf/',
	);

	expect( Page::receivedHtml( $vm ) )->toContain( 'Jou lidmaatskap is nou aktief.' )->toContain( 'ink-notice--ok' )->toContain( '68930' );
	expect( Page::receivedHtml( array_merge( $vm, array( 'state' => 'wag' ) ) ) )->not->toContain( 'nou aktief' )->toContain( 'ink-notice--info' );
	expect( Page::receivedHtml( array_merge( $vm, array( 'membership' => false ) ) ) )->not->toContain( 'nou aktief' );
} );

it( 'dresses Payfast\'s form in INK\'s button and drops the English cancel link', function (): void {
	Functions\when( 'esc_attr' )->returnArg( 1 );
	$raw  = '<form id="payfast_payment_form"><input type="submit" class="button-alt" id="submit_payfast_payment_form" value="Pay via Payfast" /><a class="button cancel" href="/x">Cancel order &amp; restore cart</a></form>';
	$html = Page::dressPayfastForm( $raw, 'R600' );

	expect( $html )->toContain( 'ink-btn--primary' )->not->toContain( 'cancel' )->not->toContain( 'Pay via Payfast' );
} );

it( 'keeps only the board\'s four billing fields and makes the country optional', function (): void {
	Functions\when( 'is_admin' )->justReturn( false );
	$fields = array(
		'billing'  => array(
			'billing_first_name' => array( 'required' => true ),
			'billing_address_1'  => array( 'required' => true ),
			'billing_country'    => array( 'required' => true ),
			'billing_email'      => array( 'required' => true ),
			'billing_phone'      => array( 'required' => true ),
			'billing_last_name'  => array( 'required' => true ),
		),
		'shipping' => array( 'shipping_city' => array() ),
		'order'    => array( 'order_comments' => array() ),
	);
	$out    = Module::checkoutFields( $fields );

	expect( array_keys( $out['billing'] ) )->toEqualCanonicalizing( Module::keepFields() )
		->and( $out['billing']['billing_country']['required'] )->toBeFalse()
		->and( $out )->not->toHaveKey( 'shipping' )->not->toHaveKey( 'order' );
} );

it( 'sends every stock address to the INK page that does the job', function ( string $path, ?string $target ): void {
	expect( StockScreens::target( $path ) )->toBe( $target );
} )->with(
	array(
		'cart'            => array( 'cart', '/betaal/' ),
		'checkout'        => array( 'checkout/', '/betaal/' ),
		'order-pay'       => array( 'order-pay/12', '/betaal/order-pay/12/' ),
		'order-received'  => array( 'order-received/12', '/betaal/order-received/12/' ),
		'my-account'      => array( 'my-account', '/my-profiel/' ),
		'orders'          => array( 'my-account/orders', '/my-profiel/' ),
		'view-order'      => array( 'view-order/5', '/my-profiel/' ),
		'lost-password'   => array( 'lost-password', '/herstel-wagwoord/' ),
		'account lost'    => array( 'my-account/lost-password', '/herstel-wagwoord/' ),
		'register'        => array( 'register', '/registreer/' ),
		'activate'        => array( 'activate', '/registreer/' ),
		'activity'        => array( 'activity', '/gemeenskap/' ),
		'groups'          => array( 'groups', '/gemeenskap/' ),
		'members'         => array( 'members', '/ontdek/' ),
		'an INK page'     => array( 'lidmaatskap', null ),
		'the front page'  => array( '', null ),
	)
);

it( 'sends view-order links to the pay or thank-you page', function (): void {
	$paid   = new class() {
		public function needs_payment(): bool {
			return false;
		}
		public function get_checkout_payment_url( bool $on = false ): string {
			return 'pay';
		}
		public function get_checkout_order_received_url(): string {
			return 'received';
		}
	};
	$unpaid = new class() extends \stdClass {
		public function needs_payment(): bool {
			return true;
		}
		public function get_checkout_payment_url( bool $on = false ): string {
			return 'pay';
		}
		public function get_checkout_order_received_url(): string {
			return 'received';
		}
	};

	expect( StockScreens::viewOrderUrl( 'x', $paid ) )->toBe( 'received' )
		->and( StockScreens::viewOrderUrl( 'x', $unpaid ) )->toBe( 'pay' )
		->and( StockScreens::viewOrderUrl( 'x', null ) )->toBe( 'https://ink.test/my-profiel/' );
} );
