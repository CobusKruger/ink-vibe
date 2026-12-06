<?php
/**
 * INK's own payment pages: Betaal, Bestelling betaal and Bestelling ontvang (boards of the same
 * names, owner ruling D30, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Checkout;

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
 *  - the order pay page (`/betaal/order-pay/<id>/`)     board BestellingBetaal, for an order
 *    left unpaid (membership or competition entries), and the Payfast hand-off that follows;
 *  - the thank-you page (`/betaal/order-received/<id>/`) board BestellingOntvang.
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

		$notices = self::takeNotices();
		$view    = self::view( self::endpoint( 'order-pay' ), self::endpoint( 'order-received' ) );

		if ( 'pay' === $view ) {
			return self::renderPay( self::endpoint( 'order-pay' ), $notices );
		}

		if ( 'received' === $view ) {
			return self::renderReceived( self::endpoint( 'order-received' ), $notices );
		}

		return self::renderCheckout( $notices );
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
	 * WooCommerce's pending notices as INK notices. Only errors are shown; the "added to cart"
	 * style messages are dropped. Clears them all.
	 *
	 * @return string
	 */
	private static function takeNotices(): string {
		if ( ! function_exists( 'wc_get_notices' ) ) {
			return '';
		}

		$out = '';

		foreach ( (array) wc_get_notices( 'error' ) as $notice ) {
			$text = is_array( $notice ) ? (string) ( $notice['notice'] ?? '' ) : (string) $notice;
			$out .= '<div class="ink-notice ink-notice--fout" role="alert">' . wp_kses( $text, array( 'strong' => array(), 'a' => array( 'href' => array() ) ) ) . '</div>';
		}

		wc_clear_notices();

		return $out;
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
	 * @param string $notices The notices, as HTML.
	 * @return string
	 */
	private static function renderCheckout( string $notices ): string {
		$cart = WC()->cart;

		if ( ! is_object( $cart ) || $cart->is_empty() ) {
			return self::messageHtml( self::t( 'Betaal' ), '', $notices, self::t( '[NEEDS HUMAN AFRIKAANS] BETAAL-LEEG' ), self::t( 'Lidmaatskap' ), (string) home_url( '/lidmaatskap/' ) );
		}

		if ( ! is_user_logged_in() ) {
			return self::messageHtml(
				self::t( 'Betaal' ),
				'',
				$notices,
				self::t( '[NEEDS HUMAN AFRIKAANS] BETAAL-UITGETEKEN' ),
				self::t( 'Meld aan' ),
				(string) add_query_arg( 'redirect_to', rawurlencode( self::url() ), home_url( '/teken-in/' ) )
			);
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
				'email'   => (string) $checkout->get_value( 'billing_email' ),
				'lines'   => $lines,
				'total'   => (string) PriceFormat::rand( (string) $cart->get_total( 'edit' ) ),
				'renew'   => ( new RecurringBilling() )->checkoutChoiceHtml(),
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
		$title = self::t( 'Betaal jou bestelling' );
		$order = self::accessibleOrder( $order_id );

		if ( null === $order ) {
			return self::messageHtml( $title, '', $notices, self::t( '[NEEDS HUMAN AFRIKAANS] BESTELLING-ONGELDIG' ), self::t( 'Gaan na my profiel' ), (string) home_url( '/my-profiel/' ) );
		}

		if ( ! is_user_logged_in() ) {
			return self::messageHtml(
				$title,
				'',
				$notices,
				self::t( '[NEEDS HUMAN AFRIKAANS] BETAAL-UITGETEKEN' ),
				self::t( 'Meld aan' ),
				(string) add_query_arg( 'redirect_to', rawurlencode( $order->get_checkout_payment_url() ), home_url( '/teken-in/' ) )
			);
		}

		if ( ! current_user_can( 'pay_for_order', $order_id ) ) { // phpcs:ignore WordPress.WP.Capabilities.Unknown -- WooCommerce's capability.
			return self::messageHtml( $title, '', $notices, self::t( '[NEEDS HUMAN AFRIKAANS] BESTELLING-ONGELDIG' ), self::t( 'Gaan na my profiel' ), (string) home_url( '/my-profiel/' ) );
		}

		if ( ! $order->needs_payment() ) {
			return self::messageHtml( $title, '', $notices, self::t( '[NEEDS HUMAN AFRIKAANS] BESTELLING-BETAAL-KLAAR' ), self::t( 'Gaan na my profiel' ), (string) home_url( '/my-profiel/' ) );
		}

		$number = (string) $order->get_order_number();
		$total  = (string) PriceFormat::rand( (string) $order->get_total() );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- selects the view; WooCommerce checks the nonce on the POST.
		if ( ! isset( $_GET['pay_for_order'] ) ) {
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
		$title = self::t( 'Bestelling ontvang' );
		$order = self::accessibleOrder( $order_id );

		if ( null === $order ) {
			return self::messageHtml( $title, '', $notices, self::t( '[NEEDS HUMAN AFRIKAANS] BESTELLING-ONGELDIG' ), self::t( 'Gaan na my profiel' ), (string) home_url( '/my-profiel/' ) );
		}

		$state      = self::payState( (string) $order->get_status() );
		$membership = self::isMembershipOrder( $order );
		$date       = $order->get_date_created();

		return self::receivedHtml(
			array(
				'notices'    => $notices,
				'state'      => $state,
				'membership' => $membership,
				'number'     => (string) $order->get_order_number(),
				'date'       => is_object( $date ) ? (string) date_i18n( 'j M Y', $date->getTimestamp() ) : '',
				'total'      => (string) PriceFormat::rand( (string) $order->get_total() ),
				'email'      => (string) $order->get_billing_email(),
				'lines'      => self::orderLines( $order ),
				'renewal'    => 'betaal' === $state ? ( new RecurringBilling() )->thankYouLine( $order->get_id() ) : '',
				'profile'    => (string) home_url( '/my-profiel/' ),
				'write'      => (string) home_url( '/skryf/' ),
			)
		);
	}

	// ---------------------------------------------------------------------------------------
	// Markup (pure).
	// ---------------------------------------------------------------------------------------

	/**
	 * A translatable literal of the boards.
	 *
	 * @param string $text The text.
	 * @return string
	 */
	private static function t( string $text ): string {
		return __( $text, 'ink-core' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- literals of the boards, passed through one helper.
	}

	/**
	 * The page's hero (the Mandjie / Lidmaatskap hero).
	 *
	 * @param string $title The heading.
	 * @param string $lede  The line under it, or ''.
	 * @return string
	 */
	public static function hero( string $title, string $lede ): string {
		return '<section class="ink-lidmaatskap-hero ink-band ink-band--intro ink-band--flush ink-betaal-held"><div class="ink-lidmaatskap-hero__inner">'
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
	 * The order table (board `.ink-bestelling`). Pure.
	 *
	 * @param list<array{name:string, qty:int, total:string}> $lines    The lines.
	 * @param bool                                            $subtotal Whether to show the Subtotaal row.
	 * @param string                                          $total    The total.
	 * @return string
	 */
	public static function tableHtml( array $lines, bool $subtotal, string $total ): string {
		$rows = '';

		foreach ( $lines as $line ) {
			$rows .= '<tr><td>' . esc_html( $line['name'] ) . ' <span class="ink-lid__hulp">× ' . (int) $line['qty'] . '</span></td><td>' . esc_html( $line['total'] ) . '</td></tr>';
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
	 * @return string
	 */
	private static function methodHtml( bool $sawCards ): string {
		return '<div class="ink-betaal-metode"><span class="ink-lid__duur-naam">' . esc_html__( 'Betaalmetode', 'ink-core' ) . '</span><span>Payfast</span></div>'
			. '<p class="ink-lid__hulp">' . esc_html__( 'Jy word na Payfast gestuur om veilig te betaal.', 'ink-core' )
			. ( $sawCards ? ' ' . esc_html__( 'Ons sien nooit jou kaartbesonderhede nie.', 'ink-core' ) : '' ) . '</p>';
	}

	/**
	 * A text input of the checkout.
	 *
	 * @param string $name  The field.
	 * @param string $label The label.
	 * @param string $value The value.
	 * @param string $type  The input type.
	 * @param bool   $wide  Whether it spans both columns.
	 * @return string
	 */
	private static function inputHtml( string $name, string $label, string $value, string $type, bool $wide ): string {
		return '<p class="ink-auth-field' . ( $wide ? ' ink-auth-field--breed' : '' ) . '"><label class="ink-label" for="' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label>'
			. '<input type="' . esc_attr( $type ) . '" class="ink-field" name="' . esc_attr( $name ) . '" id="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" required></p>';
	}

	/**
	 * The checkout (board Betaal). Pure.
	 *
	 * @param array{notices:string, action:string, hidden:string, first:string, last:string, country:string, email:string, lines:list<array{name:string, qty:int, total:string}>, total:string, renew:string} $vm The view model.
	 * @return string
	 */
	public static function checkoutHtml( array $vm ): string {
		$options = '';

		foreach ( self::COUNTRIES as $code => $label ) {
			$options .= '<option value="' . esc_attr( (string) $code ) . '"' . ( (string) $code === $vm['country'] || ( '' === $vm['country'] && 'ZA' === $code ) ? ' selected' : '' ) . '>' . esc_html( $label ) . '</option>';
		}

		return self::hero( __( 'Betaal', 'ink-core' ), __( 'Net een laaste stap. Maak jou betaling om jou lidmaatskap te aktiveer.', 'ink-core' ) )
			. self::band(
				$vm['notices']
				. '<form class="ink-betaal-rooster" action="' . esc_url( $vm['action'] ) . '" method="post">' . $vm['hidden']
				. '<div class="ink-card ink-betaal-kaart"><h2 class="ink-heading-h3">' . esc_html__( 'Jou besonderhede', 'ink-core' ) . '</h2><div class="ink-betaal-velde">'
				. self::inputHtml( 'billing_first_name', __( 'Voornaam', 'ink-core' ), $vm['first'], 'text', false )
				. self::inputHtml( 'billing_last_name', __( 'Van', 'ink-core' ), $vm['last'], 'text', false )
				. '<p class="ink-auth-field ink-auth-field--breed"><label class="ink-label" for="billing_country">' . esc_html__( 'Land of streek', 'ink-core' ) . '</label><select class="ink-field" name="billing_country" id="billing_country">' . $options . '</select></p>'
				. self::inputHtml( 'billing_email', __( 'E-pos', 'ink-core' ), $vm['email'], 'email', true )
				. '</div></div>'
				. '<div class="ink-card ink-betaal-kaart"><h2 class="ink-heading-h3">' . esc_html__( 'Jou bestelling', 'ink-core' ) . '</h2>'
				. self::tableHtml( $vm['lines'], true, $vm['total'] )
				. $vm['renew']
				. self::methodHtml( true )
				/* translators: %s: the total. */
				. '<button type="submit" class="ink-btn ink-btn--lg ink-btn--primary ink-btn--block">' . esc_html( sprintf( __( 'Betaal %s', 'ink-core' ), $vm['total'] ) ) . '</button></div>'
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
				. '<button type="submit" class="ink-btn ink-btn--lg ink-btn--primary ink-btn--block">' . esc_html( sprintf( __( 'Betaal %s', 'ink-core' ), $vm['total'] ) ) . '</button></div>'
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
	 * The thank-you page (board BestellingOntvang). Pure.
	 *
	 * @param array{notices:string, state:string, membership:bool, number:string, date:string, total:string, email:string, lines:list<array{name:string, qty:int, total:string}>, renewal:string, profile:string, write:string} $vm The view model.
	 * @return string
	 */
	public static function receivedHtml( array $vm ): string {
		$lede = 'betaal' === $vm['state'] && $vm['membership'] ? __( 'Jou lidmaatskap is nou aktief.', 'ink-core' ) : '';

		if ( 'betaal' === $vm['state'] ) {
			$notice = '<div class="ink-notice ink-notice--ok" role="status">' . esc_html__( 'Dankie! Jou bestelling is ontvang.', 'ink-core' ) . '</div>';
		} elseif ( 'misluk' === $vm['state'] ) {
			$notice = '<div class="ink-notice ink-notice--fout" role="alert">' . esc_html__( '[NEEDS HUMAN AFRIKAANS] BESTELLING-MISLUK', 'ink-core' ) . '</div>';
		} else {
			$notice = '<div class="ink-notice ink-notice--info" role="status">' . esc_html__( '[NEEDS HUMAN AFRIKAANS] BESTELLING-WAG', 'ink-core' ) . '</div>';
		}

		$summary = '';

		foreach (
			array(
				__( 'Bestelnommer', 'ink-core' ) => $vm['number'],
				__( 'Datum', 'ink-core' )        => $vm['date'],
				__( 'Totaal', 'ink-core' )       => $vm['total'],
				__( 'E-pos', 'ink-core' )        => $vm['email'],
			) as $term => $value
		) {
			$summary .= '<div><dt>' . esc_html( (string) $term ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
		}

		return self::hero( __( 'Bestelling ontvang', 'ink-core' ), $lede )
			. self::band(
				$vm['notices'] . '<div class="ink-betaal-rooster ink-betaal-rooster--een">' . $notice
				. '<div class="ink-card ink-betaal-kaart"><dl class="ink-bestelling-opsomming">' . $summary . '</dl></div>'
				. '<div class="ink-card ink-betaal-kaart"><h2 class="ink-heading-h3">' . esc_html__( 'Bestellingsbesonderhede', 'ink-core' ) . '</h2>'
				. self::tableHtml( $vm['lines'], false, $vm['total'] )
				. $vm['renewal']
				. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $vm['profile'] ) . '">' . esc_html__( 'Gaan na my profiel', 'ink-core' ) . '</a>'
				. '<a class="ink-btn ink-btn--lg ink-btn--outline" href="' . esc_url( $vm['write'] ) . '">' . esc_html__( 'Begin skryf', 'ink-core' ) . '</a></div></div></div>'
			);
	}

	/**
	 * A holding card for a state no board designs (empty basket, signed out, invalid order). Pure.
	 *
	 * @param string $title   The hero heading.
	 * @param string $lede    The hero line.
	 * @param string $notices Notices, as HTML.
	 * @param string $text    The message.
	 * @param string $label   The button label.
	 * @param string $href    The button target.
	 * @return string
	 */
	public static function messageHtml( string $title, string $lede, string $notices, string $text, string $label, string $href ): string {
		return self::hero( $title, $lede )
			. self::band(
				$notices . '<div class="ink-card ink-card--lg"><p>' . esc_html( $text ) . '</p>'
				. '<p><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $href ) . '">' . esc_html( $label ) . '</a></p></div>'
			);
	}
}
