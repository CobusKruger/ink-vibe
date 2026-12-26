<?php
/**
 * INK's own payment pages: Betaal, Bestelling betaal and Bestelling ontvang (boards of the same
 * names, owner ruling D30, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Checkout;

use Ink\Kernel\PaymentsGate;
use Ink\Competitions\EntryPayment;
use Ink\Entitlement\MembershipPlans;
use Ink\Entitlement\PriceFormat;
use Ink\Entitlement\RecurringBilling;

defined( 'ABSPATH' ) || exit;

/**
 * The block `ink/betaal` (the `betaal` system Page renders it, so the page is code). It is the
 * WooCommerce checkout page, so WooCommerce keeps doing all the work (cart, order, nonce,
 * gateway, Payfast ITN, Memberships); only the presentation is INK's:
 *
 *  - the checkout (`/betaal/`)                          board Betaal;
 *  - the order pay page (`/betaal/bestelling-betaal/<id>/`)   board BestellingBetaal, for an order
 *    left unpaid (membership or competition entries), and the Payfast hand-off that follows;
 *  - the thank-you page (`/betaal/bestelling-ontvang/<id>/`) board BestellingOntvang.
 *
 * The forms post the fields WooCommerce's own form handlers read (`woocommerce_checkout_place_order`,
 * `woocommerce_pay` and their nonces), so nothing of the order or payment logic is reimplemented.
 * The auto-renew box is {@see RecurringBilling::checkoutChoiceHtml()}.
 *
 * @package Ink\Core
 */
final class Page {

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/betaal';

	/**
	 * The system Page's slug.
	 *
	 * @var string
	 */
	public const PAGE_SLUG = 'betaal';

	/**
	 * The countries on the board's select (the last, "Ander land", posts no country).
	 *
	 * @var array<string, string>
	 */
	public const COUNTRIES = array(
		'ZA' => 'Suid-Afrika',
		'NA' => 'Namibië',
		'BW' => 'Botswana',
		'NL' => 'Nederland',
		'GB' => 'Verenigde Koninkryk',
		'US' => 'Verenigde State van Amerika',
		''   => 'Ander land',
	);

	/**
	 * The page's URL.
	 *
	 * @return string
	 */
	public static function url(): string {
		return (string) home_url( '/' . self::PAGE_SLUG . '/' );
	}

	/**
	 * Which view a request is. Pure.
	 *
	 * @param int $payOrder      The `order-pay` endpoint value, 0 when absent.
	 * @param int $receivedOrder The `order-received` endpoint value, 0 when absent.
	 * @return string `pay`, `received` or `checkout`.
	 */
	public static function view( int $payOrder, int $receivedOrder ): string {
		if ( $payOrder > 0 ) {
			return 'pay';
		}

		return $receivedOrder > 0 ? 'received' : 'checkout';
	}

	/**
	 * Whether a visitor may see an order: they hold its key, or they are its customer. Pure.
	 *
	 * @param string $given     The `key` in the URL.
	 * @param string $orderKey  The order's key.
	 * @param int    $customer  The order's customer, 0 for a guest order.
	 * @param int    $viewer    The signed-in user, 0 when signed out.
	 * @return bool
	 */
	public static function mayView( string $given, string $orderKey, int $customer, int $viewer ): bool {
		if ( '' !== $given && '' !== $orderKey && hash_equals( $orderKey, $given ) ) {
			return true;
		}

		return $viewer > 0 && $customer === $viewer;
	}

	/**
	 * What the thank-you page says about an order's payment. Pure.
	 *
	 * @param string $status The order status without the `wc-` prefix.
	 * @return string `betaal` (paid), `wag` (waiting for Payfast to confirm) or `misluk`.
	 */
	public static function payState( string $status ): string {
		if ( in_array( $status, array( 'processing', 'completed' ), true ) ) {
			return 'betaal';
		}

		return in_array( $status, array( 'failed', 'cancelled' ), true ) ? 'misluk' : 'wag';
	}

	// ---------------------------------------------------------------------------------------
	// Render (WooCommerce).
	// ---------------------------------------------------------------------------------------

	/**
	 * Block render callback.
	 *
	 * @return string
	 */
	public static function render(): string {
		if ( ! function_exists( 'WC' ) || ! function_exists( 'wc_get_order' ) ) {
			return '';
		}

		$model   = self::errorModel( self::takeErrors() );
		$notices = self::errorsHtml( $model['items'] );
		$view    = self::view( self::endpoint( 'order-pay' ), self::endpoint( 'order-received' ) );

		if ( 'pay' === $view ) {
			return self::renderPay( self::endpoint( 'order-pay' ), $notices );
		}

		if ( 'received' === $view ) {
			return self::renderReceived( self::endpoint( 'order-received' ), $notices );
		}

		return self::renderCheckout( $notices, $model );
	}

	/**
	 * A WooCommerce endpoint's value as an order id.
	 *
	 * @param string $name The endpoint.
	 * @return int
	 */
	private static function endpoint( string $name ): int {
		global $wp;

		return is_object( $wp ) && isset( $wp->query_vars[ $name ] ) && is_scalar( $wp->query_vars[ $name ] ) ? absint( $wp->query_vars[ $name ] ) : 0;
	}

	/**
	 * WooCommerce's pending errors, with the field each belongs to (its `id` data). Only errors are
	 * shown; the "added to cart" style messages are dropped. Clears them all.
	 *
	 * @return list<array{text:string, id:string}>
	 */
	private static function takeErrors(): array {
		if ( ! function_exists( 'wc_get_notices' ) ) {
			return array();
		}

		$out = array();

		foreach ( (array) wc_get_notices( 'error' ) as $notice ) {
			$data  = is_array( $notice ) && isset( $notice['data'] ) && is_array( $notice['data'] ) ? $notice['data'] : array();
			$out[] = array(
				'text' => is_array( $notice ) ? (string) ( $notice['notice'] ?? '' ) : (string) $notice,
				'id'   => isset( $data['id'] ) && is_scalar( $data['id'] ) ? (string) $data['id'] : '',
			);
		}

		wc_clear_notices();

		return $out;
	}

	/**
	 * What the checkout's errors become (board BetaalFoute): a line in the list at the top, a hint
	 * under the field that failed, and a red border on the payment row for a payment-method error.
	 * Errors WooCommerce raises about something else (stock, the gateway) stay in the list as it
	 * worded them. Pure.
	 *
	 * @param list<array{text:string, id:string}> $errors The errors.
	 * @return array{items:list<string>, fields:array<string, string>, payment:bool} Items are HTML.
	 */
	public static function errorModel( array $errors ): array {
		$items   = array();
		$fields  = array();
		$payment = false;

		foreach ( $errors as $error ) {
			switch ( $error['id'] ) {
				case 'billing_first_name':
					$fields['billing_first_name'] = __( 'Voornaam is nodig.', 'ink-core' );
					$items[]                      = esc_html__( 'Vul asseblief jou voornaam in.', 'ink-core' );
					break;
				case 'billing_last_name':
					$fields['billing_last_name'] = __( 'Van is nodig.', 'ink-core' );
					$items[]                     = esc_html__( 'Vul asseblief jou van in.', 'ink-core' );
					break;
				case 'billing_email':
					$fields['billing_email'] = __( 'Dit lyk nie soos ’n geldige e-posadres nie.', 'ink-core' );
					$items[]                 = esc_html__( 'Gee ’n geldige e-posadres.', 'ink-core' );
					break;
				case 'payment_method':
					$payment = true;
					$items[] = esc_html__( 'Payfast is tans nie beskikbaar nie. Probeer weer oor ’n paar minute.', 'ink-core' );
					break;
				default:
					$items[] = wp_kses(
						$error['text'],
						array(
							'strong' => array(),
							'a'      => array( 'href' => array() ),
						)
					);
			}
		}

		return array(
			'items'   => array_values( array_unique( $items ) ),
			'fields'  => $fields,
			'payment' => $payment,
		);
	}

	/**
	 * The red list at the top of a page with errors (board BetaalFoute). Pure.
	 *
	 * @param list<string> $items The items, as HTML.
	 * @return string
	 */
	public static function errorsHtml( array $items ): string {
		if ( array() === $items ) {
			return '';
		}

		return '<div class="ink-notice ink-notice--fout" role="alert"><strong>' . esc_html__( 'Daar is iets om reg te stel voordat jy kan betaal:', 'ink-core' ) . '</strong>'
			. '<ul class="ink-notice__lys"><li>' . implode( '</li><li>', $items ) . '</li></ul></div>';
	}

	/**
	 * The signed-in user's order access, or the reason it is refused.
	 *
	 * @param int $order_id The order.
	 * @return \WC_Order|null
	 */
	private static function accessibleOrder( int $order_id ): ?\WC_Order {
		$order = wc_get_order( $order_id );

		if ( ! $order instanceof \WC_Order || $order->get_id() !== $order_id ) {
			return null;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- the order key is the capability.
		$given = isset( $_GET['key'] ) && is_scalar( $_GET['key'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['key'] ) ) : '';

		return self::mayView( $given, $order->get_order_key(), (int) $order->get_customer_id(), get_current_user_id() ) ? $order : null;
	}

	/**
	 * The order's lines for the table.
	 *
	 * @param \WC_Order $order The order.
	 * @return list<array{name:string, qty:int, total:string}>
	 */
	private static function orderLines( \WC_Order $order ): array {
		$lines = array();

		foreach ( $order->get_items( array( 'line_item', 'fee' ) ) as $item ) {
			$lines[] = array(
				'name'  => wp_strip_all_tags( (string) $item->get_name() ),
				'qty'   => 'line_item' === $item->get_type() ? max( 1, (int) $item->get_quantity() ) : 1,
				'total' => (string) PriceFormat::rand( (string) $order->get_line_total( $item, true ) ),
			);
		}

		return $lines;
	}

	/**
	 * Whether an order holds an INK lidmaatskap.
	 *
	 * @param \WC_Order $order The order.
	 * @return bool
	 */
	private static function isMembershipOrder( \WC_Order $order ): bool {
		$plans = new MembershipPlans();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( is_callable( array( $item, 'get_product_id' ) ) && null !== $plans->termForProduct( (int) $item->get_product_id() ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * The checkout (board Betaal).
	 *
	 * @param string                                                                $notices The notices, as HTML.
	 * @param array{items:list<string>, fields:array<string, string>, payment:bool} $model   {@see self::errorModel()}.
	 * @return string
	 */
	private static function renderCheckout( string $notices, array $model ): string {
		$cart = WC()->cart;

		if ( ! is_object( $cart ) || $cart->is_empty() ) {
			return self::emptyHtml();
		}

		if ( ! is_user_logged_in() ) {
			return self::signedOutHtml( self::url() );
		}

		$checkout = WC()->checkout();
		$lines    = array();

		foreach ( $cart->get_cart() as $item ) {
			$product = is_array( $item ) ? ( $item['data'] ?? null ) : null;

			if ( ! is_object( $product ) || ! is_callable( array( $product, 'get_name' ) ) ) {
				continue;
			}

			$lines[] = array(
				'name'  => wp_strip_all_tags( (string) $product->get_name() ),
				'qty'   => max( 1, (int) $item['quantity'] ),
				'total' => (string) PriceFormat::rand( (string) $item['line_total'] ),
			);
		}

		return self::checkoutHtml(
			array(
				'notices' => $notices,
				'action'  => self::url(),
				'hidden'  => wp_nonce_field( 'woocommerce-process_checkout', 'woocommerce-process-checkout-nonce', true, false )
					. '<input type="hidden" name="woocommerce_checkout_place_order" value="1">'
					. '<input type="hidden" name="payment_method" value="' . esc_attr( EntryPayment::GATEWAY ) . '">',
				'first'   => (string) $checkout->get_value( 'billing_first_name' ),
				'last'    => (string) $checkout->get_value( 'billing_last_name' ),
				'country' => (string) $checkout->get_value( 'billing_country' ),
				'posted'  => isset( $_POST['billing_country'] ), // phpcs:ignore WordPress.Security.NonceVerification.Missing -- display only: tells a posted blank from no country yet.
				'email'   => (string) $checkout->get_value( 'billing_email' ),
				'lines'   => $lines,
				'total'   => (string) PriceFormat::rand( (string) $cart->get_total( 'edit' ) ),
				'renew'   => ( new RecurringBilling() )->checkoutChoiceHtml(),
				'fields'  => $model['fields'],
				'payment' => $model['payment'],
			)
		);
	}

	/**
	 * The order pay page (board BestellingBetaal) and, after the form, the hand-off to Payfast.
	 *
	 * @param int    $order_id The order.
	 * @param string $notices  The notices, as HTML.
	 * @return string
	 */
	private static function renderPay( int $order_id, string $notices ): string {
		$order = self::accessibleOrder( $order_id );

		// A wrong order and somebody else's get the same screen: it never says whether the order exists.
		if ( null === $order ) {
			return self::notFoundHtml( $notices );
		}

		if ( ! is_user_logged_in() ) {
			return self::signedOutHtml( $order->get_checkout_payment_url() );
		}

		if ( ! current_user_can( 'pay_for_order', $order_id ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce's capability.
			return self::notFoundHtml( $notices );
		}

		if ( ! $order->needs_payment() ) {
			$state = self::payState( (string) $order->get_status() );

			return self::statusHtml( self::statusModel( $order, 'betaal' === $state ? 'klaar' : $state, $notices ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- selects the view; nothing is changed.
		if ( isset( $_GET['gekanselleer'] ) ) {
			return self::statusHtml( self::statusModel( $order, 'gekanselleer', $notices ) );
		}

		$number = (string) $order->get_order_number();
		$total  = (string) PriceFormat::rand( (string) $order->get_total() );

		// The hand-off is where WooCommerce lands after the POST: the order key without `pay_for_order`. A customer who
		// arrives without the key (a typed or bookmarked address) gets the pay form, not a hand-off that WooCommerce refuses.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- selects the view; WooCommerce checks the nonce on the POST.
		if ( ! isset( $_GET['pay_for_order'] ) && isset( $_GET['key'] ) ) {
			return self::receiptHtml( $number, $notices, self::payfastForm( $order, $total ) );
		}

		return self::payHtml(
			array(
				'number'  => $number,
				'notices' => $notices,
				'action'  => $order->get_checkout_payment_url( true ),
				'hidden'  => wp_nonce_field( 'woocommerce-pay', 'woocommerce-pay-nonce', true, false )
					. '<input type="hidden" name="woocommerce_pay" value="1">'
					. '<input type="hidden" name="payment_method" value="' . esc_attr( EntryPayment::GATEWAY ) . '">',
				'lines'   => self::orderLines( $order ),
				'total'   => $total,
			)
		);
	}

	/**
	 * Payfast's own hand-off form (auto-submitting), dressed in INK's button; the gateway's English
	 * cancel link is left out.
	 *
	 * @param \WC_Order $order The order.
	 * @param string    $total The total, shown on the button.
	 * @return string
	 */
	private static function payfastForm( \WC_Order $order, string $total ): string {
		$gateways = WC()->payment_gateways()->payment_gateways();
		$gateway  = $gateways[ $order->get_payment_method() ] ?? null;

		ob_start();

		if ( is_object( $gateway ) && method_exists( $gateway, 'generate_payfast_form' ) ) {
			$gateway->generate_payfast_form( $order->get_id() );
		} else {
			do_action( 'woocommerce_receipt_' . $order->get_payment_method(), $order->get_id() );
		}

		return self::dressPayfastForm( (string) ob_get_clean(), $total );
	}

	/**
	 * Restyle the gateway's form: INK's button and its label, no cancel link. Pure.
	 *
	 * @param string $html  The gateway's form.
	 * @param string $total The total.
	 * @return string
	 */
	public static function dressPayfastForm( string $html, string $total ): string {
		$html = (string) preg_replace( '#<a\s[^>]*class="button cancel".*?</a>#s', '', $html );
		$html = str_replace( 'class="button-alt"', 'class="ink-btn ink-btn--lg ink-btn--primary ink-btn--block"', $html );

		/* translators: %s: the total. */
		return (string) preg_replace( '#(id="submit_payfast_payment_form"\s+value=")[^"]*(")#', '$1' . esc_attr( sprintf( __( 'Betaal %s', 'ink-core' ), $total ) ) . '$2', $html );
	}

	/**
	 * The thank-you page (board BestellingOntvang).
	 *
	 * @param int    $order_id The order.
	 * @param string $notices  The notices, as HTML.
	 * @return string
	 */
	private static function renderReceived( int $order_id, string $notices ): string {
		$order = self::accessibleOrder( $order_id );

		if ( null === $order ) {
			return self::notFoundHtml( $notices );
		}

		$state = self::payState( (string) $order->get_status() );

		if ( 'betaal' !== $state ) {
			return self::statusHtml( self::statusModel( $order, $state, $notices ) );
		}

		return self::receivedHtml(
			array(
				'notices'    => $notices,
				'state'      => $state,
				'membership' => self::isMembershipOrder( $order ),
				'number'     => (string) $order->get_order_number(),
				'date'       => self::orderDate( $order ),
				'total'      => (string) PriceFormat::rand( (string) $order->get_total() ),
				'email'      => (string) $order->get_billing_email(),
				'lines'      => self::orderLines( $order ),
				'renewal'    => ( new RecurringBilling() )->thankYouLine( $order->get_id() ),
				'profile'    => (string) home_url( '/my-profiel/' ),
				'write'      => (string) home_url( '/skryf/' ),
				'entries'    => EntryPayment::receivedSummary( (string) $order->get_meta( EntryPayment::ORDER_META ), (int) $order->get_meta( EntryPayment::ORDER_EDITION_META ) ),
			)
		);
	}

	/**
	 * The order's date as the boards write it ("17 Nov 2026").
	 *
	 * @param \WC_Order $order The order.
	 * @return string
	 */
	private static function orderDate( \WC_Order $order ): string {
		$date = $order->get_date_created();

		return is_object( $date ) ? (string) date_i18n( 'j M Y', $date->getTimestamp() ) : '';
	}

	/**
	 * What a status screen (waiting, failed, cancelled, already paid) needs from an order.
	 *
	 * @param \WC_Order $order   The order.
	 * @param string    $state   `klaar`, `wag`, `misluk` or `gekanselleer`.
	 * @param string    $notices The error list, as HTML.
	 * @return array{state:string, notices:string, number:string, date:string, total:string, pay:string, received:string, self:string, profile:string, contact:string}
	 */
	private static function statusModel( \WC_Order $order, string $state, string $notices ): array {
		return array(
			'state'    => $state,
			'notices'  => $notices,
			'number'   => (string) $order->get_order_number(),
			'date'     => self::orderDate( $order ),
			'total'    => (string) PriceFormat::rand( (string) $order->get_total() ),
			// A cancelled order cannot be paid again; a failed or waiting one can.
			'pay'      => $order->needs_payment() ? (string) $order->get_checkout_payment_url() : '',
			'received' => (string) $order->get_checkout_order_received_url(),
			'self'     => (string) $order->get_checkout_order_received_url(),
			'profile'  => (string) home_url( '/my-profiel/' ),
			'contact'  => (string) home_url( '/kontak/' ),
		);
	}

	// ---------------------------------------------------------------------------------------
	// Markup (pure).
	// ---------------------------------------------------------------------------------------

	/**
	 * The page's hero (the Mandjie / Lidmaatskap hero).
	 *
	 * @param string $title The heading.
	 * @param string $lede  The line under it, or ''.
	 * @return string
	 */
	public static function hero( string $title, string $lede ): string {
		return '<section class="wp-block-group alignfull ink-lidmaatskap-hero ink-band ink-band--intro ink-band--flush is-layout-constrained wp-block-group-is-layout-constrained ink-betaal-held" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)"><div class="wp-block-group alignwide ink-lidmaatskap-hero__inner">'
			. '<h1 class="ink-heading-h1-index">' . esc_html( $title ) . '</h1>'
			. ( '' === $lede ? '' : '<p class="ink-lidmaatskap-hero__tekst has-muted-text-color has-text-color has-lg-font-size">' . esc_html( $lede ) . '</p>' )
			. '</div></section>';
	}

	/**
	 * Wrap the body in the page's band.
	 *
	 * @param string $body The inner HTML.
	 * @return string
	 */
	private static function band( string $body ): string {
		return '<section class="ink-band ink-band--flush ink-betaal-pagina"><div class="ink-container">' . $body . '</div></section>';
	}

	/**
	 * The order table (board `.ink-bestelling`). A line may carry a `detail` ("gedig · Volwassenes")
	 * in place of its quantity. Pure.
	 *
	 * @param list<array{name:string, qty:int, total:string, detail?:string}> $lines    The lines.
	 * @param bool                                                            $subtotal Whether to show the Subtotaal row.
	 * @param string                                                          $total    The total.
	 * @return string
	 */
	public static function tableHtml( array $lines, bool $subtotal, string $total ): string {
		$rows = '';

		foreach ( $lines as $line ) {
			$note  = isset( $line['detail'] ) ? $line['detail'] : '× ' . (int) $line['qty'];
			$rows .= '<tr><td>' . esc_html( $line['name'] ) . ' <span class="ink-lid__hulp">' . esc_html( $note ) . '</span></td><td>' . esc_html( $line['total'] ) . '</td></tr>';
		}

		return '<table class="ink-bestelling"><thead><tr><th>' . esc_html__( 'Produk', 'ink-core' ) . '</th><th>' . esc_html__( 'Totaal', 'ink-core' ) . '</th></tr></thead>'
			. '<tbody>' . $rows . '</tbody><tfoot>'
			. ( $subtotal ? '<tr><th>' . esc_html__( 'Subtotaal', 'ink-core' ) . '</th><td>' . esc_html( $total ) . '</td></tr>' : '' )
			. '<tr><th>' . esc_html__( 'Totaal', 'ink-core' ) . '</th><td>' . esc_html( $total ) . '</td></tr></tfoot></table>';
	}

	/**
	 * The payment method and its note (board). Pure.
	 *
	 * @param bool $sawCards Whether to add "Ons sien nooit jou kaartbesonderhede nie." (the checkout board only).
	 * @param bool $error    Whether the payment method failed: the row gets a red border (board BetaalFoute).
	 * @return string
	 */
	private static function methodHtml( bool $sawCards, bool $error = false ): string {
		return '<div class="ink-betaal-metode' . ( $error ? ' ink-betaal-metode--fout' : '' ) . '"><span class="ink-lid__duur-naam">' . esc_html__( 'Betaalmetode', 'ink-core' ) . '</span><span>Payfast</span></div>'
			. '<p class="ink-lid__hulp">' . esc_html__( 'Jy word na Payfast gestuur om veilig te betaal.', 'ink-core' )
			. ( $sawCards ? ' ' . esc_html__( 'Ons sien nooit jou kaartbesonderhede nie.', 'ink-core' ) : '' ) . '</p>';
	}

	/**
	 * A text input of the checkout, with its error hint when the field failed (board BetaalFoute).
	 *
	 * @param string $name  The field.
	 * @param string $label The label.
	 * @param string $value The value.
	 * @param string $type  The input type.
	 * @param bool   $wide  Whether it spans both columns.
	 * @param string $error The hint under the field, '' when it is fine.
	 * @return string
	 */
	private static function inputHtml( string $name, string $label, string $value, string $type, bool $wide, string $error = '' ): string {
		$hint = $name . '-wenk';

		return '<p class="ink-form-field' . ( $wide ? ' ink-auth-field--breed' : '' ) . '"><label class="ink-label" for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>'
			. '<input type="' . esc_attr( $type ) . '" class="ink-field" name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"'
			. ( '' === $error ? '' : ' aria-invalid="true" aria-describedby="' . esc_attr( $hint ) . '"' ) . ' required>'
			. ( '' === $error ? '' : '<span class="ink-hint ink-hint--fout" id="' . esc_attr( $hint ) . '">' . esc_html( $error ) . '</span>' ) . '</p>';
	}

	/**
	 * The checkout (board Betaal, and BetaalFoute with errors). Pure.
	 *
	 * @param array{notices:string, action:string, hidden:string, first:string, last:string, country:string, email:string, lines:list<array{name:string, qty:int, total:string}>, total:string, renew:string, fields?:array<string, string>, payment?:bool} $vm The view model.
	 * @return string
	 */
	public static function checkoutHtml( array $vm ): string {
		$options = '';
		$fields  = $vm['fields'] ?? array();
		// No country yet means Suid-Afrika (board Betaal); a posted blank is the writer's own "Ander land".
		$chosen = '' === $vm['country'] && empty( $vm['posted'] ) ? 'ZA' : $vm['country'];

		foreach ( self::COUNTRIES as $code => $label ) {
			$options .= '<option value="' . esc_attr( (string) $code ) . '"' . ( (string) $code === $chosen ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
		}

		return self::hero( __( 'Betaal', 'ink-core' ), __( 'Net een laaste stap. Maak jou betaling om jou lidmaatskap te aktiveer.', 'ink-core' ) )
			. self::band(
				$vm['notices']
				. '<form class="ink-betaal-rooster" action="' . esc_url( $vm['action'] ) . '" method="post" novalidate>' . $vm['hidden']
				. '<div class="ink-card ink-betaal-kaart"><h2 class="ink-heading-h3">' . esc_html__( 'Jou besonderhede', 'ink-core' ) . '</h2><div class="ink-betaal-velde">'
				. self::inputHtml( 'billing_first_name', __( 'Voornaam', 'ink-core' ), $vm['first'], 'text', false, $fields['billing_first_name'] ?? '' )
				. self::inputHtml( 'billing_last_name', __( 'Van', 'ink-core' ), $vm['last'], 'text', false, $fields['billing_last_name'] ?? '' )
				. '<p class="ink-form-field ink-auth-field--breed"><label class="ink-label" for="billing_country">' . esc_html__( 'Land of streek', 'ink-core' ) . '</label><select class="ink-field" name="billing_country" id="billing_country">' . $options . '</select></p>'
				. self::inputHtml( 'billing_email', __( 'E-posadres', 'ink-core' ), $vm['email'], 'email', true, $fields['billing_email'] ?? '' )
				. '</div></div>'
				. '<div class="ink-card ink-betaal-kaart"><h2 class="ink-heading-h3">' . esc_html__( 'Jou bestelling', 'ink-core' ) . '</h2>'
				. self::tableHtml( $vm['lines'], true, $vm['total'] )
				. $vm['renew']
				. self::methodHtml( true, ! empty( $vm['payment'] ) )
				/* translators: %s: the total. */
				. PaymentsGate::button( '<button type="submit" class="ink-btn ink-btn--lg ink-btn--primary ink-btn--block">' . esc_html( sprintf( __( 'Betaal %s', 'ink-core' ), $vm['total'] ) ) . '</button>' ) . '</div>'
				. '</form>'
			);
	}

	/**
	 * The order pay form (board BestellingBetaal). Pure.
	 *
	 * @param array{number:string, notices:string, action:string, hidden:string, lines:list<array{name:string, qty:int, total:string}>, total:string} $vm The view model.
	 * @return string
	 */
	public static function payHtml( array $vm ): string {
		/* translators: %s: the order number. */
		$heading = sprintf( __( 'Bestelling %s', 'ink-core' ), $vm['number'] );

		return self::hero( __( 'Betaal jou bestelling', 'ink-core' ), sprintf( /* translators: %s: the order number. */ __( 'Maak jou betaling vir bestelling %s.', 'ink-core' ), $vm['number'] ) )
			. self::band(
				$vm['notices']
				. '<form class="ink-betaal-rooster ink-betaal-rooster--een" action="' . esc_url( $vm['action'] ) . '" method="post">' . $vm['hidden']
				. '<div class="ink-card ink-betaal-kaart"><h2 class="ink-heading-h3">' . esc_html( $heading ) . '</h2>'
				. self::tableHtml( $vm['lines'], true, $vm['total'] )
				. self::methodHtml( false )
				/* translators: %s: the total. */
				. PaymentsGate::button( '<button type="submit" class="ink-btn ink-btn--lg ink-btn--primary ink-btn--block">' . esc_html( sprintf( __( 'Betaal %s', 'ink-core' ), $vm['total'] ) ) . '</button>' ) . '</div>'
				. '</form>'
			);
	}

	/**
	 * The hand-off to Payfast after the order is placed. Pure.
	 *
	 * @param string $number  The order number.
	 * @param string $notices The notices, as HTML.
	 * @param string $form    Payfast's form (see {@see self::dressPayfastForm()}).
	 * @return string
	 */
	public static function receiptHtml( string $number, string $notices, string $form ): string {
		return self::hero( __( 'Betaal jou bestelling', 'ink-core' ), sprintf( /* translators: %s: the order number. */ __( 'Maak jou betaling vir bestelling %s.', 'ink-core' ), $number ) )
			. self::band(
				$notices . '<div class="ink-betaal-rooster ink-betaal-rooster--een"><div class="ink-card ink-betaal-kaart">'
				. '<p class="ink-lid__hulp">' . esc_html__( 'Jy word na Payfast gestuur om veilig te betaal.', 'ink-core' ) . '</p>'
				. $form . '</div></div>'
			);
	}

	/**
	 * The order summary (Bestelnommer, Datum, Totaal and one more term). Pure.
	 *
	 * @param array<string, string> $terms Term to value.
	 * @return string
	 */
	private static function summaryHtml( array $terms ): string {
		$summary = '';

		foreach ( $terms as $term => $value ) {
			$summary .= '<div><dt>' . esc_html( (string) $term ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}

		return '<dl class="ink-bestelling-opsomming">' . $summary . '</dl>';
	}

	/**
	 * The thank-you page for a paid order (board BestellingOntvang; BestellingKompetisie when the
	 * order paid competition entries). An order that is not paid is {@see self::statusHtml()}. Pure.
	 *
	 * @param array{notices:string, state:string, membership:bool, number:string, date:string, total:string, email:string, lines:list<array{name:string, qty:int, total:string}>, renewal:string, profile:string, write:string, entries?:array{competition:string, rows:list<array{name:string, detail:string, total:string}>}|null} $vm The view model.
	 * @return string
	 */
	public static function receivedHtml( array $vm ): string {
		$entries = $vm['entries'] ?? null;
		$summary = self::summaryHtml(
			array(
				__( 'Bestelnommer', 'ink-core' ) => $vm['number'],
				__( 'Datum', 'ink-core' )        => $vm['date'],
				__( 'Totaal', 'ink-core' )       => $vm['total'],
				__( 'E-posadres', 'ink-core' )   => $vm['email'],
			)
		);

		if ( null !== $entries && array() !== $entries['rows'] ) {
			return self::hero( __( 'Bestelling ontvang', 'ink-core' ), __( 'Jou inskrywings is ingedien.', 'ink-core' ) )
				. self::band(
					$vm['notices'] . '<div class="ink-betaal-rooster ink-betaal-rooster--een">'
					. '<p class="ink-notice ink-notice--ok" role="status">' . esc_html__( 'Dankie! Jou inskrywings is betaal en tel nou vir die kompetisie.', 'ink-core' ) . '</p>'
					. '<div class="ink-card ink-betaal-kaart">' . $summary . '</div>'
					. '<div class="ink-card ink-betaal-kaart"><h2 class="ink-heading-h3">' . esc_html__( 'Ingediende inskrywings', 'ink-core' ) . '</h2>'
					. ( '' === $entries['competition'] ? '' : '<p class="ink-lid__hulp">' . esc_html( $entries['competition'] ) . '</p>' )
					. self::tableHtml( $entries['rows'], false, $vm['total'] )
					. '<p class="ink-lid__hulp">' . esc_html__( 'Jy kan jou inskrywings enige tyd onder My profiel, Bydraes sien.', 'ink-core' ) . '</p>'
					. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $vm['profile'] ) . '">' . esc_html__( 'Gaan na my profiel', 'ink-core' ) . '</a>'
					. '<a class="ink-btn ink-btn--lg ink-btn--outline" href="' . esc_url( $vm['write'] ) . '">' . esc_html__( 'Skryf nog ’n inskrywing', 'ink-core' ) . '</a></div></div></div>'
				);
		}

		$lede = $vm['membership'] ? __( 'Jou lidmaatskap is nou aktief.', 'ink-core' ) : '';

		return self::hero( __( 'Bestelling ontvang', 'ink-core' ), $lede )
			. self::band(
				$vm['notices'] . '<div class="ink-betaal-rooster ink-betaal-rooster--een">'
				. '<div class="ink-notice ink-notice--ok" role="status">' . esc_html__( 'Dankie! Jou bestelling is ontvang.', 'ink-core' ) . '</div>'
				. '<div class="ink-card ink-betaal-kaart">' . $summary . '</div>'
				. '<div class="ink-card ink-betaal-kaart"><h2 class="ink-heading-h3">' . esc_html__( 'Bestellingsbesonderhede', 'ink-core' ) . '</h2>'
				. self::tableHtml( $vm['lines'], false, $vm['total'] )
				. $vm['renewal']
				. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $vm['profile'] ) . '">' . esc_html__( 'Gaan na my profiel', 'ink-core' ) . '</a>'
				. '<a class="ink-btn ink-btn--lg ink-btn--outline" href="' . esc_url( $vm['write'] ) . '">' . esc_html__( 'Begin skryf', 'ink-core' ) . '</a></div></div></div>'
			);
	}

	/**
	 * A screen for an order that is not payable right now: already paid (BestellingReedsBetaal),
	 * waiting for Payfast (BestellingWag), failed (BestellingMislukt) or cancelled at Payfast
	 * (BetaalGekanselleer). The waiting screen reloads itself until Payfast has confirmed. Pure.
	 *
	 * @param array{state:string, notices:string, number:string, date:string, total:string, pay:string, received:string, self:string, profile:string, contact:string} $vm The view model; `pay` is '' when the order cannot be paid again.
	 * @return string
	 */
	public static function statusHtml( array $vm ): string {
		$labels = array(
			'klaar'        => __( 'Betaal', 'ink-core' ),
			'wag'          => __( 'Wag vir bevestiging', 'ink-core' ),
			'misluk'       => __( 'Nie betaal nie', 'ink-core' ),
			'gekanselleer' => __( 'Nie betaal nie', 'ink-core' ),
		);
		$state  = isset( $labels[ $vm['state'] ] ) ? $vm['state'] : 'wag';
		$btn    = 'ink-btn ink-btn--lg ';
		$link   = static fn ( string $tone, string $href, string $label ): string => '<a class="' . $btn . $tone . '" href="' . esc_url( $href ) . '">' . esc_html( $label ) . '</a>';
		$extra  = '';

		if ( 'klaar' === $state ) {
			$title   = sprintf( /* translators: %s: the order number. */ __( 'Bestelling %s', 'ink-core' ), $vm['number'] );
			$lede    = __( 'Hierdie bestelling is reeds betaal.', 'ink-core' );
			$notice  = '<p class="ink-notice ink-notice--ok" role="status">' . esc_html__( 'Jou betaling is ontvang. Daar is niks meer om te doen nie.', 'ink-core' ) . '</p>';
			$actions = $link( 'ink-btn--primary', $vm['received'], __( 'Sien bestelling', 'ink-core' ) ) . $link( 'ink-btn--outline', $vm['profile'], __( 'Gaan na my profiel', 'ink-core' ) );
		} elseif ( 'wag' === $state ) {
			$title   = __( 'Ons wag vir Payfast', 'ink-core' );
			$lede    = __( 'Jou betaling is nog nie bevestig nie. Dit neem gewoonlik net ’n minuut of twee.', 'ink-core' );
			$notice  = '<p class="ink-notice ink-notice--neutraal" role="status">' . esc_html__( 'Jy hoef niks te doen nie. Hierdie bladsy herlaai vanself sodra Payfast jou betaling bevestig.', 'ink-core' ) . '</p>';
			$extra   = '<p class="ink-lid__hulp">' . esc_html__( 'Het dit langer as 15 minute geneem? Kontak ons met jou bestelnommer.', 'ink-core' ) . '</p>';
			$actions = $link( 'ink-btn--outline', $vm['self'], __( 'Herlaai nou', 'ink-core' ) ) . $link( 'ink-btn--ghost', $vm['profile'], __( 'Gaan na my profiel', 'ink-core' ) );
		} elseif ( 'misluk' === $state ) {
			$title   = __( 'Betaling misluk', 'ink-core' );
			$lede    = __( 'Jou betaling het nie deurgegaan nie.', 'ink-core' );
			$notice  = '<p class="ink-notice ink-notice--fout" role="alert">' . esc_html__( 'Payfast het nie jou betaling aanvaar nie. Probeer asseblief weer.', 'ink-core' ) . '</p>';
			$extra   = '<p class="ink-lid__hulp">' . esc_html__( 'Dink jy ons het jou reeds gehef? Kontak ons met jou bestelnommer.', 'ink-core' ) . '</p>';
			$actions = ( '' === $vm['pay'] ? '' : $link( 'ink-btn--primary', $vm['pay'], __( 'Probeer weer', 'ink-core' ) ) ) . $link( 'ink-btn--ghost', $vm['profile'], __( 'Gaan na my profiel', 'ink-core' ) );
		} else {
			$title   = __( 'Betaling gekanselleer', 'ink-core' );
			$lede    = __( 'Jy het die betaling by Payfast gekanselleer. Niks is gehef nie.', 'ink-core' );
			$notice  = '<p class="ink-notice ink-notice--waarskuwing" role="status">' . esc_html__( 'Jou bestelling wag nog. Jy kan enige tyd terugkom om te betaal.', 'ink-core' ) . '</p>';
			$actions = $link( 'ink-btn--primary', $vm['pay'], __( 'Betaal nou', 'ink-core' ) ) . $link( 'ink-btn--ghost', $vm['profile'], __( 'Gaan na my profiel', 'ink-core' ) );
		}

		$refresh = 'wag' === $state
			? '<script>(function(){var k="ink-wag-"+location.pathname,n=0;try{n=+sessionStorage.getItem(k)||0}catch(e){}if(n>=90){return}setTimeout(function(){try{sessionStorage.setItem(k,n+1)}catch(e){}location.reload()},10000)})();</script>'
			: '';

		return self::hero( $title, $lede )
			. self::band(
				$vm['notices'] . '<div class="ink-betaal-rooster ink-betaal-rooster--een"><div class="ink-card ink-betaal-kaart">' . $notice
				. self::summaryHtml(
					array(
						__( 'Bestelnommer', 'ink-core' ) => $vm['number'],
						__( 'Datum', 'ink-core' )        => $vm['date'],
						__( 'Totaal', 'ink-core' )       => $vm['total'],
						__( 'Status', 'ink-core' )       => $labels[ $state ],
					)
				)
				. $extra . '<div class="ink-lid__aksies">' . $actions . '</div></div></div>' . $refresh
			);
	}

	/**
	 * Betaal with nothing to pay (board BetaalLeeg). Pure.
	 *
	 * @return string
	 */
	public static function emptyHtml(): string {
		return self::hero( __( 'Betaal', 'ink-core' ), __( 'Daar is niks om te betaal nie.', 'ink-core' ) )
			. self::band(
				'<div class="ink-betaal-rooster ink-betaal-rooster--een"><div class="ink-card ink-betaal-kaart">'
				. '<h2 class="ink-heading-h3">' . esc_html__( 'Jou bestelling is leeg', 'ink-core' ) . '</h2>'
				. '<p>' . esc_html__( 'Kies ’n lidmaatskap of skryf in vir ’n kompetisie. Dan kom jy hierheen terug om te betaal.', 'ink-core' ) . '</p>'
				. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( (string) home_url( '/lidmaatskap/' ) ) . '">' . esc_html__( 'Kyk na lidmaatskap', 'ink-core' ) . '</a>'
				. '<a class="ink-btn ink-btn--lg ink-btn--outline" href="' . esc_url( (string) home_url( '/kompetisies/' ) ) . '">' . esc_html__( 'Sien kompetisies', 'ink-core' ) . '</a></div></div></div>'
			);
	}

	/**
	 * A wrong order link, or somebody else's order (board BestellingOngeldig): one screen for both,
	 * which never says whether the order exists. Pure.
	 *
	 * @param string $notices The error list, as HTML.
	 * @return string
	 */
	public static function notFoundHtml( string $notices = '' ): string {
		return self::hero( __( 'Bestelling nie gevind nie', 'ink-core' ), __( 'Ons kon nie hierdie bestelling vind nie.', 'ink-core' ) )
			. self::band(
				$notices . '<div class="ink-betaal-rooster ink-betaal-rooster--een"><div class="ink-card ink-betaal-kaart">'
				. '<p class="ink-notice ink-notice--fout" role="alert">' . esc_html__( 'Hierdie skakel is ongeldig of het verval.', 'ink-core' ) . '</p>'
				. '<p>' . esc_html__( 'Maak seker dat jy aangemeld is met die profiel waarmee jy bestel het, en dat jy die volledige skakel gebruik.', 'ink-core' ) . '</p>'
				. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( (string) home_url( '/my-profiel/' ) ) . '">' . esc_html__( 'Gaan na my profiel', 'ink-core' ) . '</a>'
				. '<a class="ink-btn ink-btn--lg ink-btn--outline" href="' . esc_url( (string) home_url( '/kontak/' ) ) . '">' . esc_html__( 'Kontak ons', 'ink-core' ) . '</a></div></div></div>'
			);
	}

	/**
	 * What a signed-out visitor sees on Betaal and on an order's pay page (board MeldAanBetaal): the
	 * sign-in form, which brings them straight back to `$back` afterwards. Pure.
	 *
	 * @param string $back The page to return to after signing in.
	 * @return string
	 */
	public static function signedOutHtml( string $back ): string {
		return '<section class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">'
			. '<div class="wp-block-group ink-card ink-card--lg ink-auth-card"><h1 class="wp-block-heading ink-heading-h2-block">' . esc_html__( 'Meld aan', 'ink-core' ) . '</h1>'
			. '<p class="has-muted-text-color has-text-color has-sm-font-size">' . esc_html__( 'Meld aan om jou betaling te voltooi.', 'ink-core' ) . '</p>'
			. '<p class="ink-notice ink-notice--ok" role="status">' . esc_html__( 'Meld eers aan om jou bestelling te betaal. Daarna bring ons jou reguit terug.', 'ink-core' ) . '</p>'
			. '<form name="loginform" class="ink-auth-form" action="' . esc_url( (string) site_url( 'wp-login.php', 'login_post' ) ) . '" method="post">'
			. '<p class="ink-form-field"><label class="ink-label" for="user_login">' . esc_html__( 'Gebruikersnaam of e-posadres', 'ink-core' ) . '</label>'
			. '<input type="text" class="ink-field" name="log" id="user_login" autocapitalize="off" autocorrect="off" autocomplete="username" required="required"></p>'
			. '<p class="ink-form-field"><span class="ink-form-field__row"><label class="ink-label" for="user_pass">' . esc_html__( 'Wagwoord', 'ink-core' ) . '</label>'
			. '<a class="ink-link has-xs-font-size" href="' . esc_url( (string) home_url( '/herstel-wagwoord/' ) ) . '">' . esc_html__( 'Wagwoord vergeet?', 'ink-core' ) . '</a></span>'
			. '<input type="password" class="ink-field" name="pwd" id="user_pass" autocomplete="current-password" required="required"></p>'
			. '<p class="ink-auth-remember"><label><input class="ink-checkbox" name="rememberme" type="checkbox" id="rememberme" value="forever"> ' . esc_html__( 'Onthou my', 'ink-core' ) . '</label></p>'
			. '<input type="hidden" name="redirect_to" value="' . esc_url( $back ) . '">'
			. '<p class="ink-auth-submit"><button type="submit" name="wp-submit" class="ink-btn ink-btn--primary ink-btn--block">' . esc_html__( 'Meld aan', 'ink-core' ) . '</button></p></form>'
			. '<p class="ink-auth-switch has-muted-text-color has-text-color has-sm-font-size">' . esc_html__( 'Nog nie ’n profiel nie?', 'ink-core' ) . ' <a href="' . esc_url( (string) home_url( '/registreer/' ) ) . '">' . esc_html__( 'Registreer', 'ink-core' ) . '</a></p>'
			. '</div></section>';
	}
}
