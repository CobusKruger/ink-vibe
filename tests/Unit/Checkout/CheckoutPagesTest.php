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

it( 'renders the thank-you page for a paid order', function (): void {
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

	expect( Page::receivedHtml( $vm ) )->toContain( 'Jou lidmaatskap is nou aktief.' )->toContain( 'ink-notice--ok' )->toContain( '68930' )->toContain( 'E-posadres' );
	expect( Page::receivedHtml( array_merge( $vm, array( 'membership' => false ) ) ) )->not->toContain( 'nou aktief' );
} );

it( 'lists the competition entries on the thank-you page (board BestellingKompetisie)', function (): void {
	$html = Page::receivedHtml(
		array(
			'notices'    => '',
			'state'      => 'betaal',
			'membership' => false,
			'number'     => '68931',
			'date'       => '17 Nov 2026',
			'total'      => 'R120',
			'email'      => 'a@b.c',
			'lines'      => array(),
			'renewal'    => '',
			'profile'    => '/my-profiel/',
			'write'      => '/skryf/',
			'entries'    => array(
				'competition' => 'INK Dig- en Skryfkompetisie 2027 · sluit 31 Mei 2027',
				'rows'        => array(
					array( 'name' => 'Wolke oor die Karoo', 'qty' => 1, 'total' => 'R40', 'detail' => 'gedig · Volwassenes' ),
					array( 'name' => 'Die laaste bus na Kuruman', 'qty' => 1, 'total' => 'R40', 'detail' => 'kortverhaal' ),
				),
			),
		)
	);

	expect( $html )->toContain( 'Jou inskrywings is ingedien.' )
		->and( $html )->toContain( 'Dankie! Jou inskrywings is betaal en tel nou vir die kompetisie.' )
		->and( $html )->toContain( 'Ingediende inskrywings' )
		->and( $html )->toContain( 'INK Dig- en Skryfkompetisie 2027 · sluit 31 Mei 2027' )
		->and( $html )->toContain( 'gedig · Volwassenes' )
		->and( $html )->toContain( 'Skryf nog ’n inskrywing' )
		->and( $html )->not->toContain( '× 1' )
		->and( $html )->not->toContain( 'Subtotaal' );
} );

it( 'renders the status screens: already paid, waiting (self-refreshing, neutral), failed, cancelled', function (): void {
	$vm = array(
		'state'    => 'wag',
		'notices'  => '',
		'number'   => '68930',
		'date'     => '17 Nov 2026',
		'total'    => 'R600',
		'pay'      => '/betaal/bestelling-betaal/68930/?pay_for_order=true',
		'received' => '/betaal/bestelling-ontvang/68930/',
		'self'     => '/betaal/bestelling-ontvang/68930/',
		'profile'  => '/my-profiel/',
		'contact'  => '/kontak/',
	);

	$wait = Page::statusHtml( $vm );
	expect( $wait )->toContain( 'Ons wag vir Payfast' )
		->and( $wait )->toContain( '<p class="ink-notice ink-notice--neutraal" role="status">Jy hoef niks te doen nie.' )
		->and( $wait )->toContain( 'Wag vir bevestiging' )
		->and( $wait )->toContain( 'location.reload()' )
		->and( $wait )->toContain( 'Herlaai nou' );

	$paid = Page::statusHtml( array_merge( $vm, array( 'state' => 'klaar' ) ) );
	expect( $paid )->toContain( 'Bestelling 68930' )
		->and( $paid )->toContain( 'Hierdie bestelling is reeds betaal.' )
		->and( $paid )->toContain( 'ink-notice--ok' )
		->and( $paid )->toContain( 'Sien bestelling' )
		->and( $paid )->not->toContain( 'location.reload' );

	$failed = Page::statusHtml( array_merge( $vm, array( 'state' => 'misluk' ) ) );
	expect( $failed )->toContain( 'Betaling misluk' )
		->and( $failed )->toContain( 'ink-notice--fout' )
		->and( $failed )->toContain( 'Probeer weer' )
		->and( $failed )->toContain( 'Nie betaal nie' )
		->and( $failed )->not->toContain( 'nie gehef nie' );

	// A cancelled order cannot be paid again: no retry button.
	expect( Page::statusHtml( array_merge( $vm, array( 'state' => 'misluk', 'pay' => '' ) ) ) )->not->toContain( 'Probeer weer' );

	$cancelled = Page::statusHtml( array_merge( $vm, array( 'state' => 'gekanselleer' ) ) );
	expect( $cancelled )->toContain( 'Niks is gehef nie.' )
		->and( $cancelled )->toContain( 'ink-notice--waarskuwing' )
		->and( $cancelled )->toContain( 'Betaal nou' );

	expect( $wait . $paid . $failed . $cancelled )->not->toContain( 'NEEDS HUMAN' );
} );

it( 'shows one "not found" screen for a wrong or foreign order and an empty-checkout screen', function (): void {
	$missing = Page::notFoundHtml();

	expect( $missing )->toContain( 'Ons kon nie hierdie bestelling vind nie.' )
		->and( $missing )->toContain( 'Hierdie skakel is ongeldig of het verval.' )
		->and( $missing )->toContain( 'Kontak ons' )
		->and( $missing )->not->toContain( 'NEEDS HUMAN' );

	$empty = Page::emptyHtml();

	expect( $empty )->toContain( 'Daar is niks om te betaal nie.' )
		->and( $empty )->toContain( 'Jou bestelling is leeg' )
		->and( $empty )->toContain( 'Kyk na lidmaatskap' )
		->and( $empty )->toContain( 'Sien kompetisies' );
} );

it( 'sends a signed-out visitor to the sign-in form that returns to where they were going', function (): void {
	Functions\when( 'site_url' )->justReturn( 'https://ink.test/wp-login.php' );

	$html = Page::signedOutHtml( 'https://ink.test/betaal/bestelling-betaal/12/?key=wc_order_x' );

	expect( $html )->toContain( 'Meld eers aan om jou bestelling te betaal. Daarna bring ons jou reguit terug.' )
		->and( $html )->toContain( 'name="redirect_to" value="https://ink.test/betaal/bestelling-betaal/12/?key=wc_order_x"' )
		->and( $html )->toContain( 'action="https://ink.test/wp-login.php"' )
		->and( $html )->not->toContain( 'NEEDS HUMAN' );
} );

it( 'turns checkout errors into one red list, field hints and a payment-row flag (board BetaalFoute)', function (): void {
	Functions\when( 'wp_kses' )->returnArg( 1 );

	$model = Page::errorModel(
		array(
			array( 'text' => 'Billing First name is a required field.', 'id' => 'billing_first_name' ),
			array( 'text' => 'Billing Email address is not valid.', 'id' => 'billing_email' ),
			array( 'text' => 'Invalid payment method.', 'id' => 'payment_method' ),
			array( 'text' => 'Sorry, there is not enough stock.', 'id' => '' ),
		)
	);

	expect( $model['fields'] )->toBe( array( 'billing_first_name' => 'Voornaam is nodig.', 'billing_email' => 'Dit lyk nie soos ’n geldige e-posadres nie.' ) )
		->and( $model['payment'] )->toBeTrue()
		->and( $model['items'] )->toBe(
			array(
				'Vul asseblief jou voornaam in.',
				'Gee ’n geldige e-posadres.',
				'Payfast is tans nie beskikbaar nie. Probeer weer oor ’n paar minute.',
				'Sorry, there is not enough stock.',
			)
		);

	$list = Page::errorsHtml( $model['items'] );
	expect( $list )->toContain( 'ink-notice ink-notice--fout' )
		->and( $list )->toContain( 'Daar is iets om reg te stel voordat jy kan betaal:' )
		->and( $list )->toContain( '<li>Vul asseblief jou voornaam in.</li>' )
		->and( Page::errorsHtml( array() ) )->toBe( '' );

	$form = Page::checkoutHtml(
		array(
			'notices' => $list,
			'action'  => '/betaal/',
			'hidden'  => '',
			'first'   => '',
			'last'    => 'Botha',
			'country' => '',
			'email'   => 'fidelity@nuwe',
			'lines'   => array(),
			'total'   => 'R600',
			'renew'   => '',
			'fields'  => $model['fields'],
			'payment' => $model['payment'],
		)
	);

	expect( $form )->toContain( '<span class="ink-hint ink-hint--fout" id="billing_first_name-wenk">Voornaam is nodig.</span>' )
		->and( $form )->toContain( 'aria-invalid="true" aria-describedby="billing_email-wenk"' )
		->and( $form )->toContain( 'ink-betaal-metode ink-betaal-metode--fout' )
		->and( $form )->not->toContain( 'billing_last_name-wenk' );
} );

it( 'finds the order of a WooCommerce cancel link and sends failed or cancelled entry payments back to the mandjie', function (): void {
	Functions\when( 'wp_parse_url' )->alias( static fn ( string $url, int $component = -1 ) => parse_url( $url, $component ) );
	Functions\when( 'absint' )->alias( static fn ( $v ): int => abs( (int) $v ) );

	expect( Module::cancelOrderId( 'https://ink.test/?cancel_order=true&#038;order=wc_order_x&#038;order_id=412&#038;redirect&#038;_wpnonce=abc' ) )->toBe( 412 )
		->and( Module::cancelOrderId( 'https://ink.test/betaal/' ) )->toBe( 0 );

	expect( Module::returnsToBasket( 'gekanselleer', true, true ) )->toBeTrue()
		->and( Module::returnsToBasket( 'misluk', true, true ) )->toBeTrue()
		->and( Module::returnsToBasket( 'misluk', false, true ) )->toBeFalse()
		->and( Module::returnsToBasket( 'misluk', true, false ) )->toBeFalse()
		->and( Module::returnsToBasket( 'wag', true, true ) )->toBeFalse();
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
		'order-pay'       => array( 'order-pay/12', '/betaal/bestelling-betaal/12/' ),
		'order-received'  => array( 'order-received/12', '/betaal/bestelling-ontvang/12/' ),
		'old pay under betaal' => array( 'betaal/order-pay/12', '/betaal/bestelling-betaal/12/' ),
		'old received under betaal' => array( 'betaal/order-received/12/', '/betaal/bestelling-ontvang/12/' ),
		'checkout old pay' => array( 'checkout/order-pay/12', '/betaal/bestelling-betaal/12/' ),
		'new pay stays' => array( 'betaal/bestelling-betaal/12', null ),
		'betaal itself' => array( 'betaal', null ),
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

it( 'gives WooCommerce Afrikaans checkout endpoint slugs (owner ruling D52)', function (): void {
	expect( Module::payEndpoint() )->toBe( 'bestelling-betaal' )
		->and( Module::receivedEndpoint() )->toBe( 'bestelling-ontvang' )
		->and( Module::endpointsVersion() )->toBe( 'bestelling-betaal,bestelling-ontvang' )
		->and( StockScreens::ENDPOINTS )->toBe( array( 'order-pay' => 'bestelling-betaal', 'order-received' => 'bestelling-ontvang' ) );
} );

it( 'D53: a signed-out buyer is sent to sign in and straight back to Betaal or the Afrikaans pay address', function (): void {
	Functions\when( 'site_url' )->justReturn( 'https://ink.test/wp-login.php' );

	foreach ( array( 'https://ink.test/betaal/', 'https://ink.test/betaal/bestelling-betaal/12/?pay_for_order=true&key=wc_order_x' ) as $back ) {
		$html = Page::signedOutHtml( $back );

		expect( $html )->toContain( 'name="redirect_to" value="' . $back . '"' )
			->and( $html )->not->toContain( 'order-pay' )
			->and( $html )->toContain( 'Meld aan om jou betaling te voltooi.' );
	}
} );
