<?php
/**
 * INK's Afrikaans order e-mails, replacing WooCommerce's English ones (owner ruling D50, 2026-12-06).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Checkout;

use Ink\Competitions\EntryPayment;
use Ink\Entitlement\MembershipPlans;
use Ink\Entitlement\PriceFormat;
use Ink\Entitlement\RecurringBilling;
use Ink\Notifications\Api as Notifications;
use Ink\Notifications\Template;

defined( 'ABSPATH' ) || exit;

/**
 * The letters a member gets about an order, as Notifications form letters (staff edit the copy and
 * switch each on or off under the Notifications screen). They replace WooCommerce's English customer
 * e-mails, which are switched off in code so exactly one e-mail goes out per event:
 *
 *  - **processing** (`..._to_processing`): the payment came in, the order is being handled;
 *  - **completed** (`woocommerce_order_status_completed`): the order is done (entry orders go
 *    straight here, as they have nothing to ship);
 *  - **failed** (`woocommerce_order_status_failed`): the payment did not go through;
 *  - **on hold** (`..._to_on-hold`): waiting for the bank to confirm;
 *  - **note** (`woocommerce_new_customer_note`): staff added a note for the customer.
 *
 * One letter reads for both kinds of order a member makes (a lidmaatskap, or competition entries paid
 * through the mandjie): `{boodskap}` carries the sentence that differs. A renewal order made by
 * automatic billing gets no order letter: {@see \Ink\Entitlement\RenewalEmails} sends "renewed".
 * Links go to the INK pages (`/betaal/...`, `/my-profiel/`), never a WooCommerce screen. The
 * sender is the single site-wide setting ({@see \Ink\Notifications\SenderSettings}).
 *
 * @package Ink\Core
 */
final class OrderEmails {

	public const PROCESSING_KEY = 'ink_order_processing_email';

	public const COMPLETED_KEY = 'ink_order_completed_email';

	public const FAILED_KEY = 'ink_order_failed_email';

	public const ON_HOLD_KEY = 'ink_order_on_hold_email';

	public const NOTE_KEY = 'ink_order_note_email';

	/**
	 * The WooCommerce e-mail ids INK replaces (`WC_Email::$id`), switched off through
	 * `woocommerce_email_enabled_{id}`. The admin "new order" e-mail is not here: it stays.
	 *
	 * @var list<string>
	 */
	public const DISABLED_IDS = array(
		'customer_processing_order',
		'customer_completed_order',
		'customer_failed_order',
		'customer_on_hold_order',
		'customer_note',
		'customer_new_account',
		'customer_reset_password',
	);

	/**
	 * The merge tokens every order letter has (the note letter adds `nota`).
	 *
	 * @var list<string>
	 */
	public const TOKENS = array( 'skrywer', 'bestelnommer', 'datum', 'totaal', 'reels', 'boodskap', 'skakel' );

	/**
	 * Statuses an order can be paid FROM, for the processing letter.
	 *
	 * @var list<string>
	 */
	private const PAID_FROM = array( 'pending', 'failed', 'on-hold', 'cancelled' );

	/**
	 * Wire the templates, the WooCommerce events and the switch-offs. Runs on `init`.
	 */
	public function register(): void {
		self::registerTemplates();

		foreach ( self::DISABLED_IDS as $id ) {
			add_filter( 'woocommerce_email_enabled_' . $id, '__return_false' );
		}

		// WooCommerce's own events: the same ones its e-mails listen to (see WC_Emails::init_transactional_emails()).
		foreach ( self::PAID_FROM as $from ) {
			add_action( 'woocommerce_order_status_' . $from . '_to_processing', array( self::class, 'onProcessing' ), 10, 2 );
		}

		foreach ( array( 'pending', 'failed', 'cancelled' ) as $from ) {
			add_action( 'woocommerce_order_status_' . $from . '_to_on-hold', array( self::class, 'onOnHold' ), 10, 2 );
		}

		add_action( 'woocommerce_order_status_completed', array( self::class, 'onCompleted' ), 10, 2 );
		add_action( 'woocommerce_order_status_failed', array( self::class, 'onFailed' ), 10, 2 );
		add_action( 'woocommerce_new_customer_note', array( self::class, 'onNote' ), 10, 1 );

		// The admin "new order" e-mail stays WooCommerce's; make sure it always has a recipient.
		add_filter( 'woocommerce_email_recipient_new_order', array( self::class, 'adminRecipient' ), 10, 1 );
	}

	/**
	 * A letter body: bold heading, greeting, paragraphs, the link, the small print.
	 *
	 * @param string       $heading    The heading.
	 * @param list<string> $paragraphs The paragraphs (basic HTML, tokens allowed).
	 * @param string       $button     The link text (the link is `{skakel}`).
	 */
	private static function body( string $heading, array $paragraphs, string $button ): string {
		$html = '<p><strong>' . $heading . '</strong></p><p>' . __( 'Hallo {skrywer},', 'ink-core' ) . '</p>';

		foreach ( $paragraphs as $paragraph ) {
			$html .= '<p>' . $paragraph . '</p>';
		}

		return $html . '<p><a href="{skakel}">' . $button . '</a></p>'
			. '<p>' . __( 'Jy kry hierdie e-pos omdat jy ’n bestelling op INK geplaas het.', 'ink-core' ) . '</p>';
	}

	/**
	 * Register the five letters. ON by default (they replace WooCommerce's English letters, which were on).
	 * Default copy written for the owner to review (ruling D50): `docs/afrikaans-translation-sheet.md`.
	 */
	public static function registerTemplates(): void {
		$group = __( 'Bestellings', 'ink-core' );

		Notifications::registerTemplate(
			new Template(
				self::PROCESSING_KEY,
				__( 'Ons het jou betaling ontvang', 'ink-core' ),
				self::body(
					__( 'Dankie vir jou bestelling', 'ink-core' ),
					array(
						__( 'Ons het jou betaling vir bestelling <strong>{bestelnommer}</strong> van {datum} ontvang.', 'ink-core' ),
						'{boodskap}',
						__( 'Jy het betaal vir: {reels}. Totaal: <strong>{totaal}</strong>.', 'ink-core' ),
					),
					__( 'Sien my bestelling', 'ink-core' )
				),
				true,
				group: $group,
				label: __( 'Bestelling: betaling ontvang', 'ink-core' ),
				tokens: self::TOKENS
			)
		);

		Notifications::registerTemplate(
			new Template(
				self::COMPLETED_KEY,
				__( 'Jou bestelling is voltooi', 'ink-core' ),
				self::body(
					__( 'Jou bestelling is voltooi', 'ink-core' ),
					array(
						__( 'Bestelling <strong>{bestelnommer}</strong> van {datum} is betaal en voltooi.', 'ink-core' ),
						'{boodskap}',
						__( 'Jy het betaal vir: {reels}. Totaal: <strong>{totaal}</strong>.', 'ink-core' ),
					),
					__( 'Sien my bestelling', 'ink-core' )
				),
				true,
				group: $group,
				label: __( 'Bestelling: voltooi', 'ink-core' ),
				tokens: self::TOKENS
			)
		);

		Notifications::registerTemplate(
			new Template(
				self::FAILED_KEY,
				__( 'Jou betaling het nie deurgegaan nie', 'ink-core' ),
				self::body(
					__( 'Jou betaling het nie deurgegaan nie', 'ink-core' ),
					array(
						__( 'Die betaling vir bestelling <strong>{bestelnommer}</strong> van {datum} het nie deurgegaan nie. Jy kan dit weer probeer by die skakel hieronder.', 'ink-core' ),
						__( 'Die bestelling is vir: {reels}. Totaal: <strong>{totaal}</strong>.', 'ink-core' ),
					),
					__( 'Betaal nou', 'ink-core' )
				),
				true,
				group: $group,
				label: __( 'Bestelling: betaling het nie deurgegaan nie', 'ink-core' ),
				tokens: self::TOKENS
			)
		);

		Notifications::registerTemplate(
			new Template(
				self::ON_HOLD_KEY,
				__( 'Ons wag vir jou betaling', 'ink-core' ),
				self::body(
					__( 'Jou bestelling wag vir betaling', 'ink-core' ),
					array(
						__( 'Bestelling <strong>{bestelnommer}</strong> van {datum} wag vir bevestiging van jou betaling. Ons stuur vir jou ’n e-pos sodra dit bevestig is.', 'ink-core' ),
						__( 'Die bestelling is vir: {reels}. Totaal: <strong>{totaal}</strong>.', 'ink-core' ),
					),
					__( 'Sien my bestelling', 'ink-core' )
				),
				true,
				group: $group,
				label: __( 'Bestelling: wag vir betaling', 'ink-core' ),
				tokens: self::TOKENS
			)
		);

		Notifications::registerTemplate(
			new Template(
				self::NOTE_KEY,
				__( '’n Nota oor jou bestelling', 'ink-core' ),
				self::body(
					__( 'Daar is ’n nota by jou bestelling', 'ink-core' ),
					array(
						__( 'Ons het ’n nota by bestelling <strong>{bestelnommer}</strong> gevoeg:', 'ink-core' ),
						'{nota}',
					),
					__( 'Sien my bestelling', 'ink-core' )
				),
				true,
				group: $group,
				label: __( 'Bestelling: nota van ons', 'ink-core' ),
				tokens: array_merge( self::TOKENS, array( 'nota' ) )
			)
		);
	}

	/**
	 * Payment came in (WooCommerce's `..._to_processing`).
	 *
	 * @param mixed $order_id The order id.
	 * @param mixed $order    The order (WooCommerce passes it as the second argument).
	 */
	public static function onProcessing( mixed $order_id, mixed $order = null ): void {
		self::sendFor( self::PROCESSING_KEY, $order_id, $order );
	}

	/**
	 * The order is complete (any status to `completed`).
	 *
	 * @param mixed $order_id The order id.
	 * @param mixed $order    The order.
	 */
	public static function onCompleted( mixed $order_id, mixed $order = null ): void {
		self::sendFor( self::COMPLETED_KEY, $order_id, $order );
	}

	/**
	 * The payment failed (any status to `failed`).
	 *
	 * @param mixed $order_id The order id.
	 * @param mixed $order    The order.
	 */
	public static function onFailed( mixed $order_id, mixed $order = null ): void {
		self::sendFor( self::FAILED_KEY, $order_id, $order );
	}

	/**
	 * The order waits for the bank.
	 *
	 * @param mixed $order_id The order id.
	 * @param mixed $order    The order.
	 */
	public static function onOnHold( mixed $order_id, mixed $order = null ): void {
		self::sendFor( self::ON_HOLD_KEY, $order_id, $order );
	}

	/**
	 * Staff added a note for the customer (`woocommerce_new_customer_note`).
	 *
	 * @param mixed $args `array( 'order_id' => int, 'customer_note' => string )`.
	 */
	public static function onNote( mixed $args ): void {
		if ( ! is_array( $args ) || empty( $args['order_id'] ) ) {
			return;
		}

		self::sendFor( self::NOTE_KEY, $args['order_id'], null, array( 'nota' => self::plainNote( $args['customer_note'] ?? '' ) ) );
	}

	/**
	 * The admin "new order" recipient: the configured one, else the site's admin address.
	 *
	 * @param mixed $recipient The e-mail's recipient.
	 * @return string
	 */
	public static function adminRecipient( mixed $recipient ): string {
		$recipient = is_string( $recipient ) ? trim( $recipient ) : '';

		return '' !== $recipient ? $recipient : (string) get_option( 'admin_email' );
	}

	/**
	 * A note as one line of plain text (the letter escapes it). Pure.
	 *
	 * @param mixed $note The note as typed.
	 */
	public static function plainNote( mixed $note ): string {
		$text = is_scalar( $note ) ? (string) $note : '';
		$text = function_exists( 'wp_strip_all_tags' ) ? wp_strip_all_tags( $text ) : strip_tags( $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags -- the fallback of the line above, for contexts without WordPress.

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}

	/**
	 * Whether an order letter is due for this order. Pure.
	 *
	 * @param bool $renewal Whether automatic billing made it (it gets "renewed", not an order letter).
	 * @param bool $hasMail Whether the customer has an e-mail address.
	 */
	public static function due( bool $renewal, bool $hasMail ): bool {
		return ! $renewal && $hasMail;
	}

	/**
	 * The sentence that differs between the kinds of order. Pure.
	 *
	 * @param string $kind  `lidmaatskap`, `inskrywings` or anything else.
	 * @param int    $count How many entries the order holds (only read for `inskrywings`; singular for 1).
	 */
	public static function message( string $kind, int $count = 2 ): string {
		return match ( $kind ) {
			'lidmaatskap' => __( 'Jou lidmaatskap is nou aktief.', 'ink-core' ),
			'inskrywings' => 1 === $count
				? __( 'Jou inskrywing is ingedien en tel nou vir die kompetisie.', 'ink-core' )
				: __( 'Jou inskrywings is ingedien en tel nou vir die kompetisie.', 'ink-core' ),
			default       => __( 'Dankie dat jy by INK bestel het.', 'ink-core' ),
		};
	}

	/**
	 * The order's lines as one plain sentence part: `Naam (R600); 2 × Naam (R400)`. Pure.
	 *
	 * @param list<array{name:string, qty:int, total:string}> $lines The lines.
	 */
	public static function linesText( array $lines ): string {
		$parts = array();

		foreach ( $lines as $line ) {
			$parts[] = ( $line['qty'] > 1 ? $line['qty'] . ' × ' : '' ) . $line['name'] . ( '' !== $line['total'] ? ' (' . $line['total'] . ')' : '' );
		}

		return implode( '; ', $parts );
	}

	/**
	 * The merge values of an order letter. Pure.
	 *
	 * @param string                                          $skrywer The member's name.
	 * @param string                                          $number  The order number.
	 * @param string                                          $date    The order date, as shown.
	 * @param string                                          $total   The total, as shown (`R600`).
	 * @param list<array{name:string, qty:int, total:string}> $lines   The lines.
	 * @param string                                          $kind    {@see self::message()}.
	 * @param string                                          $link    The order's INK page.
	 * @return array<string, string>
	 */
	public static function context( string $skrywer, string $number, string $date, string $total, array $lines, string $kind, string $link ): array {
		return array(
			'skrywer'      => $skrywer,
			'bestelnommer' => $number,
			'datum'        => $date,
			'totaal'       => $total,
			'reels'        => self::linesText( $lines ),
			'boodskap'     => self::message( $kind, (int) array_sum( array_column( $lines, 'qty' ) ) ),
			'skakel'       => $link,
		);
	}

	/**
	 * Send one letter for an order.
	 *
	 * @param string               $key     The template key.
	 * @param mixed                $orderId The order id.
	 * @param mixed                $order   The order, when WooCommerce passed it.
	 * @param array<string,string> $extra   Extra merge values.
	 */
	private static function sendFor( string $key, mixed $orderId, mixed $order, array $extra = array() ): void {
		if ( ! $order instanceof \WC_Order && function_exists( 'wc_get_order' ) ) {
			$order = wc_get_order( (int) ( is_scalar( $orderId ) ? $orderId : 0 ) );
		}

		if ( ! $order instanceof \WC_Order ) {
			return;
		}

		$to = (string) $order->get_billing_email();

		if ( ! self::due( '' !== (string) $order->get_meta( RecurringBilling::RENEWAL_OF_META ), '' !== $to ) ) {
			return;
		}

		Notifications::send( $key, $to, array_merge( self::orderContext( $order ), $extra ) );
	}

	/**
	 * The merge values of a real order.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<string, string>
	 */
	private static function orderContext( \WC_Order $order ): array {
		$lines = array();

		foreach ( $order->get_items( array( 'line_item', 'fee' ) ) as $item ) {
			$lines[] = array(
				'name'  => wp_strip_all_tags( (string) $item->get_name() ),
				'qty'   => 'line_item' === $item->get_type() ? max( 1, (int) $item->get_quantity() ) : 1,
				'total' => (string) PriceFormat::rand( (string) $order->get_line_total( $item, true ) ),
			);
		}

		$created = $order->get_date_created();
		$user    = (int) $order->get_customer_id() > 0 ? get_userdata( (int) $order->get_customer_id() ) : false;
		$name    = $user instanceof \WP_User && '' !== (string) $user->display_name ? (string) $user->display_name : (string) $order->get_billing_first_name();

		return self::context(
			'' !== $name ? $name : (string) $order->get_billing_email(),
			(string) $order->get_order_number(),
			null !== $created ? date_i18n( (string) get_option( 'date_format' ), $created->getTimestamp() ) : '',
			(string) PriceFormat::rand( (string) $order->get_total() ),
			$lines,
			self::kind( $order ),
			StockScreens::viewOrderUrl( '', $order )
		);
	}

	/**
	 * What the order is for: a lidmaatskap, competition entries, or something else.
	 *
	 * @param \WC_Order $order The order.
	 */
	private static function kind( \WC_Order $order ): string {
		if ( '' !== (string) $order->get_meta( EntryPayment::ORDER_META ) ) {
			return 'inskrywings';
		}

		$plans = new MembershipPlans();

		foreach ( $order->get_items( 'line_item' ) as $item ) {
			if ( is_callable( array( $item, 'get_product_id' ) ) && null !== $plans->termForProduct( (int) $item->get_product_id() ) ) {
				return 'lidmaatskap';
			}
		}

		return 'ander';
	}
}
