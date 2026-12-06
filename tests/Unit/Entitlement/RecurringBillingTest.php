<?php
/**
 * Unit tests for automatic membership renewal through Payfast recurring billing (Stories 4.9 /
 * 4.10, owner ruling 2026-12-05).
 *
 * Targets: {@see \Ink\Entitlement\Renewal} (the record), {@see \Ink\Entitlement\PayfastSubscriptions}
 * (signing + API calls), {@see \Ink\Entitlement\RecurringBilling} (checkout choice, Payfast
 * hand-off, first payment, renewal ITNs, end of term), {@see \Ink\Entitlement\RenewalActions}
 * (cancel / revoke / switch) and {@see \Ink\Entitlement\Api::renewalKind()}.
 *
 * Brain Monkey, no WordPress / WooCommerce / network: every platform call sits behind a
 * protected seam the doubles below override.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

namespace Ink\Tests\Unit\Entitlement;

use Ink\Entitlement\Api;
use Ink\Entitlement\LidmaatskapTerm;
use Ink\Entitlement\MembershipPlans;
use Ink\Entitlement\PayfastSubscriptions;
use Ink\Entitlement\RecurringBilling;
use Ink\Entitlement\RenewalEmails;
use Ink\Entitlement\Renewal;
use Ink\Entitlement\RenewalActions;
use Ink\Entitlement\RenewalStore;
use Brain\Monkey;
use Brain\Monkey\Functions;

beforeEach( function (): void {
	Monkey\setUp();
	Functions\when( '__' )->returnArg( 1 );
	Functions\when( 'esc_html__' )->returnArg( 1 );
	Functions\when( 'esc_attr' )->returnArg( 1 );
	Functions\when( 'esc_html' )->returnArg( 1 );
	Functions\when( 'sanitize_text_field' )->returnArg( 1 );
	Functions\when( 'get_userdata' )->justReturn( false ); // Letters: no recipient in unit context.
} );

afterEach( function (): void {
	Monkey\tearDown();
	unset( $_POST['rede'], $_POST['nota'], $_POST['duur'], $_REQUEST['ink_outo'], $_POST[ RecurringBilling::CHECKOUT_MARKER ], $_POST[ RecurringBilling::CHECKOUT_FIELD ] );
} );

// ---------------------------------------------------------------------------------------------
// Doubles.
// ---------------------------------------------------------------------------------------------

/** Plans: 1 → product 101, 6 → 106, 12 → 112. */
function ink_rb_plans(): MembershipPlans {
	return new class() extends MembershipPlans {
		public function productIdFor( LidmaatskapTerm $term ): ?int {
			return 100 + $term->months();
		}
	};
}

/** An in-memory renewal store. */
function ink_rb_store( array $records = array() ): RenewalStore {
	return new class( $records ) extends RenewalStore {
		public function __construct( public array $records ) {}
		public function get( int $user_id ): ?Renewal {
			return $this->records[ $user_id ] ?? null;
		}
		public function save( int $user_id, Renewal $renewal ): void {
			$this->records[ $user_id ] = $renewal;
		}
		public function userIds(): array {
			return array_keys( $this->records );
		}
	};
}

/** A Payfast API double that records calls. */
function ink_rb_payfast( bool $ok = true ): PayfastSubscriptions {
	return new class( $ok ) extends PayfastSubscriptions {
		public array $calls = array();
		public function __construct( public bool $ok ) {}
		public function pause( string $token ): bool {
			$this->calls[] = array( 'pause', $token );
			return $this->ok;
		}
		public function unpause( string $token ): bool {
			$this->calls[] = array( 'unpause', $token );
			return $this->ok;
		}
		public function cancel( string $token ): bool {
			$this->calls[] = array( 'cancel', $token );
			return $this->ok;
		}
		public function update( string $token, int $amount, LidmaatskapTerm $term ): bool {
			$this->calls[] = array( 'update', $token, $amount, $term->months() );
			return $this->ok;
		}
		public function passphrase(): string {
			return 'pp';
		}
		public function isSandbox(): bool {
			return true;
		}
	};
}

/** An order line. */
function ink_rb_line( int $product_id, int $qty = 1, string $choice = '' ): object {
	return new class( $product_id, $qty, $choice ) {
		public array $meta = array();
		public function __construct( private int $pid, private int $qty, string $choice ) {
			if ( '' !== $choice ) {
				$this->meta[ RecurringBilling::LINE_META ] = $choice;
			}
		}
		public function get_product_id(): int {
			return $this->pid;
		}
		public function get_quantity(): int {
			return $this->qty;
		}
		public function get_meta( string $key ): mixed {
			return $this->meta[ $key ] ?? '';
		}
		public function add_meta_data( string $key, mixed $value, bool $unique = false ): void {
			$this->meta[ $key ] = $value;
		}
	};
}

/** An order. */
function ink_rb_order( int $id, array $lines, array $meta = array(), array $fees = array(), string $txn = 'pf-1', float $total = 300.0 ): object {
	return new class( $id, $lines, $meta, $fees, $txn, $total ) {
		public array $notes = array();
		public function __construct( private int $id, private array $lines, public array $meta, private array $fees, private string $txn, private float $total ) {}
		public function get_id(): int {
			return $this->id;
		}
		public function get_items( string $type = 'line_item' ): array {
			return 'fee' === $type ? $this->fees : $this->lines;
		}
		public function get_meta( string $key ): mixed {
			return $this->meta[ $key ] ?? '';
		}
		public function update_meta_data( string $key, mixed $value ): void {
			$this->meta[ $key ] = $value;
		}
		public function get_customer_id(): int {
			return 7;
		}
		public function get_total(): float {
			return $this->total;
		}
		public function get_transaction_id(): string {
			return $this->txn;
		}
		public function add_order_note( string $note ): void {
			$this->notes[] = $note;
		}
	};
}

/** RecurringBilling with every WooCommerce seam replaced. */
function ink_rb_billing( RenewalStore $store, PayfastSubscriptions $payfast, ?object $order = null, ?int $active_end = null, bool $genuine = true, ?object $active_membership = null, bool $move_ok = true ): RecurringBilling {
	return new class( ink_rb_plans(), $store, $payfast, $order, $active_end, $genuine, $active_membership, $move_ok ) extends RecurringBilling {
		public array $renewals  = array();
		public array $scheduled = array();
		public array $letters   = array();
		public array $moves     = array();
		public array $sequence  = array();
		public array $mails     = array();
		public int $acks        = 0;
		public function __construct( MembershipPlans $plans, RenewalStore $store, PayfastSubscriptions $payfast, private ?object $theOrder, public ?int $activeEndTs, private bool $genuine, private ?object $theMembership = null, private bool $moveOk = true ) {
			parent::__construct( $plans, $store, $payfast );
		}
		protected function activeMembership( int $user_id ): ?object {
			return $this->theMembership;
		}
		protected function moveMembershipToTerm( object $membership, LidmaatskapTerm $term ): bool {
			$this->moves[]    = $term->months();
			$this->sequence[] = 'move';
			return $this->moveOk;
		}
		protected function letter( string $key, int $user_id, ?int $date, int $amount ): void {
			$this->letters[] = $key;
		}
		protected function sendMail( string $to, string $subject, string $body ): void {
			$this->mails[] = array( $to, $subject, $body );
		}
		protected function order( int $order_id ): ?object {
			return null !== $this->theOrder && $this->theOrder->get_id() === $order_id ? $this->theOrder : null;
		}
		protected function activeEnd( int $user_id ): ?int {
			return $this->activeEndTs;
		}
		protected function itnIsGenuine( array $data ): bool {
			return $this->genuine;
		}
		protected function createRenewalOrder( object $order, LidmaatskapTerm $term, int $amount, string $payment_id ): int {
			$this->renewals[] = array( $term->months(), $amount, $payment_id );
			$this->sequence[] = 'order';
			return 5000 + count( $this->renewals );
		}
		protected function scheduleExpiry( int $membership_id, int $when ): void {
			$this->scheduled[] = array( $membership_id, $when );
		}
		protected function acknowledge(): void {
			++$this->acks;
		}
	};
}

/** A renewal ITN for order 900. */
function ink_rb_itn( string $status, string $payment_id, string $token = 'tok-1', string $gross = '300.00' ): array {
	return array(
		'm_payment_id'   => '900',
		'pf_payment_id'  => $payment_id,
		'payment_status' => $status,
		'amount_gross'   => $gross,
		'custom_str3'    => '900',
		'token'          => $token,
		'signature'      => 'x',
	);
}

// ---------------------------------------------------------------------------------------------
// Renewal (the record).
// ---------------------------------------------------------------------------------------------

test( 'a renewal record round-trips through its stored shape', function (): void {
	$record = Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1', 1234 );

	expect( Renewal::fromArray( $record->toArray() ) )->toEqual( $record )
		->and( $record->isActive() )->toBeTrue()
		->and( $record->term() )->toBe( LidmaatskapTerm::SixMonths )
		->and( $record->hasPayment( 'pf-1' ) )->toBeTrue()
		->and( $record->next )->toBe( 1234 );
} );

test( 'garbage is not a renewal record', function (): void {
	expect( Renewal::fromArray( 'x' ) )->toBeNull()
		->and( Renewal::fromArray( array( 'status' => 'aktief' ) ) )->toBeNull()
		->and( Renewal::fromArray( array( 'status' => 'nonsense', 'token' => 't' ) ) )->toBeNull();
} );

test( 'cancel, revoke, switch and end move the record as the boards describe', function (): void {
	$record    = Renewal::start( 'tok-1', 900, 12, 60000, 'pf-1' );
	$cancelled = $record->cancel( array( 'te-duur' ), 'nota', 99 );

	expect( $cancelled->isCancelled() )->toBeTrue()
		->and( $cancelled->paused )->toBeTrue()
		->and( $cancelled->reasons )->toBe( array( 'te-duur' ) )
		->and( $cancelled->cancelledAt )->toBe( 99 );

	$revoked = $cancelled->revoke();
	expect( $revoked->isActive() )->toBeTrue()
		->and( $revoked->paused )->toBeFalse()
		->and( $revoked->reasons )->toBe( array() );

	$switched = $record->switchTo( 1, 6000 );
	expect( $switched->months )->toBe( 1 )->and( $switched->amount )->toBe( 6000 );

	$ended = $record->end()->closedAtPayfast();
	expect( $ended->isEnded() )->toBeTrue()->and( $ended->payfastOpen )->toBeFalse();
} );

test( 'payments are remembered once and failures cleared by the next success', function (): void {
	$record = Renewal::start( 'tok-1', 900, 1, 6000, 'pf-1' )->withFailure( 'pf-2', 50 );

	expect( $record->failedAt )->toBe( 50 )->and( $record->hasPayment( 'pf-2' ) )->toBeTrue();

	$record = $record->withPayment( 'pf-3', 777 )->withPayment( 'pf-3' );

	expect( $record->failedAt )->toBe( 0 )
		->and( $record->payments )->toBe( array( 'pf-1', 'pf-2', 'pf-3' ) )
		->and( $record->next )->toBe( 777 );
} );

test( 'the summary kind follows the record', function (): void {
	$record = Renewal::start( 'tok-1', 900, 1, 6000, 'pf-1' );

	expect( Api::renewalKind( null ) )->toBe( 'handmatig' )
		->and( Api::renewalKind( $record ) )->toBe( 'outomaties' )
		->and( Api::renewalKind( $record->cancel( array(), '', 1 ) ) )->toBe( 'gekanselleer' )
		->and( Api::renewalKind( $record->end() ) )->toBe( 'handmatig' );
} );

// ---------------------------------------------------------------------------------------------
// Payfast signing and API calls.
// ---------------------------------------------------------------------------------------------

test( 'the API signature sorts the fields with the passphrase and skips empty values', function (): void {
	$vars = array(
		'version'     => 'v1',
		'merchant-id' => '10000100',
		'timestamp'   => '2026-12-05T10:00:00+00:00',
		'cycles'      => 1,
		'leeg'        => '',
	);

	expect( PayfastSubscriptions::apiSignature( $vars, 'pp' ) )
		->toBe( md5( 'cycles=1&merchant-id=10000100&passphrase=pp&timestamp=2026-12-05T10%3A00%3A00%2B00%3A00&version=v1' ) );
} );

test( 'the ITN signature keeps Payfast\'s field order and appends the passphrase', function (): void {
	$data = array(
		'm_payment_id' => '900',
		'item_name'    => 'INK lid',
		'custom_str1'  => '',
		'signature'    => 'ignored',
	);

	expect( PayfastSubscriptions::itnSignature( $data, 'pp' ) )->toBe( md5( 'm_payment_id=900&item_name=INK+lid&custom_str1=&passphrase=pp' ) )
		->and( PayfastSubscriptions::itnSignature( $data, '' ) )->toBe( md5( 'm_payment_id=900&item_name=INK+lid&custom_str1=' ) );
} );

/** A PayfastSubscriptions whose HTTP is captured. */
function ink_rb_api( array $settings, ?array $response ): PayfastSubscriptions {
	return new class( $settings, $response ) extends PayfastSubscriptions {
		public array $sent = array();
		public function __construct( private array $theSettings, private ?array $response ) {}
		protected function settings(): array {
			return $this->theSettings;
		}
		protected function send( string $url, array $args ): ?array {
			$this->sent[] = array( $url, $args );
			return $this->response;
		}
	};
}

test( 'pause is a signed PUT to the sandbox when the gateway is in test mode', function (): void {
	$api = ink_rb_api( array( 'merchant_id' => '10000100', 'pass_phrase' => 'pp', 'testmode' => 'yes' ), array( 'code' => 200, 'body' => '{"code":200,"status":"success"}' ) );

	expect( $api->pause( 'abc-123' ) )->toBeTrue();

	[ $url, $args ] = $api->sent[0];
	expect( $url )->toBe( 'https://api.payfast.co.za/subscriptions/abc-123/pause?testing=true' )
		->and( $args['method'] )->toBe( 'PUT' )
		->and( $args['body'] )->toBe( array( 'cycles' => 1 ) )
		->and( $args['headers']['merchant-id'] )->toBe( '10000100' )
		->and( $args['headers']['signature'] )->toBe(
			PayfastSubscriptions::apiSignature(
				array(
					'merchant-id' => '10000100',
					'version'     => 'v1',
					'timestamp'   => $args['headers']['timestamp'],
					'cycles'      => 1,
				),
				'pp'
			)
		);
} );

test( 'a body-less call sends content-length 0 and a live call has no testing flag', function (): void {
	$api = ink_rb_api( array( 'merchant_id' => '1', 'testmode' => 'no' ), array( 'code' => 200, 'body' => '{}' ) );

	expect( $api->cancel( 'abc' ) )->toBeTrue();
	expect( $api->sent[0][0] )->toBe( 'https://api.payfast.co.za/subscriptions/abc/cancel' )
		->and( $api->sent[0][1]['headers']['content-length'] )->toBe( '0' );
} );

test( 'update sends the new amount in cents and the term\'s frequency as a PATCH', function (): void {
	$api = ink_rb_api( array( 'merchant_id' => '1' ), array( 'code' => 200, 'body' => '{}' ) );

	$api->update( 'abc', 6000, LidmaatskapTerm::OneMonth );

	expect( $api->sent[0][1]['method'] )->toBe( 'PATCH' )
		->and( $api->sent[0][1]['body'] )->toBe( array( 'amount' => 6000, 'frequency' => 3 ) );
} );

test( 'a refused, failed or impossible call is false and sends nothing it should not', function (): void {
	expect( ink_rb_api( array( 'merchant_id' => '1' ), array( 'code' => 400, 'body' => '' ) )->cancel( 'abc' ) )->toBeFalse()
		->and( ink_rb_api( array( 'merchant_id' => '1' ), array( 'code' => 200, 'body' => '{"status":"failed"}' ) )->cancel( 'abc' ) )->toBeFalse()
		->and( ink_rb_api( array( 'merchant_id' => '1' ), null )->cancel( 'abc' ) )->toBeFalse();

	$no_merchant = ink_rb_api( array(), array( 'code' => 200, 'body' => '{}' ) );
	$bad_token   = ink_rb_api( array( 'merchant_id' => '1' ), array( 'code' => 200, 'body' => '{}' ) );

	expect( $no_merchant->cancel( 'abc' ) )->toBeFalse()
		->and( $no_merchant->sent )->toBe( array() )
		->and( $bad_token->cancel( '../x' ) )->toBeFalse()
		->and( $bad_token->sent )->toBe( array() );
} );

test( 'each term maps to its Payfast billing frequency', function (): void {
	expect( LidmaatskapTerm::OneMonth->payfastFrequency() )->toBe( 3 )
		->and( LidmaatskapTerm::SixMonths->payfastFrequency() )->toBe( 5 )
		->and( LidmaatskapTerm::TwelveMonths->payfastFrequency() )->toBe( 6 );
} );

// ---------------------------------------------------------------------------------------------
// The choice and the hand-off.
// ---------------------------------------------------------------------------------------------

test( 'automatic renewal is on unless the member explicitly turns it off', function (): void {
	expect( RecurringBilling::choiceFrom( null ) )->toBe( 'ja' )
		->and( RecurringBilling::choiceFrom( '1' ) )->toBe( 'ja' )
		->and( RecurringBilling::choiceFrom( '' ) )->toBe( 'ja' )
		->and( RecurringBilling::choiceFrom( '0' ) )->toBe( 'nee' )
		->and( RecurringBilling::choiceFrom( 'nee' ) )->toBe( 'nee' )
		->and( RecurringBilling::choiceFrom( array( '0' ) ) )->toBe( 'ja' );
} );

test( 'the picker choice rides an INK lidmaatskap cart item only', function (): void {
	$billing = ink_rb_billing( ink_rb_store(), ink_rb_payfast() );

	$_REQUEST['ink_outo'] = '0';
	Functions\when( 'wp_unslash' )->returnArg( 1 );

	expect( $billing->onAddCartItemData( array(), 106 ) )->toBe( array( RecurringBilling::ITEM_KEY => 'nee' ) )
		->and( $billing->onAddCartItemData( array(), 555 ) )->toBe( array() );

	unset( $_REQUEST['ink_outo'] );
	expect( $billing->onAddCartItemData( array(), 112 ) )->toBe( array( RecurringBilling::ITEM_KEY => 'ja' ) );
} );

test( 'the classic checkout box wins over the picker; without it the line choice stands', function (): void {
	$billing = ink_rb_billing( ink_rb_store(), ink_rb_payfast() );

	$order = ink_rb_order( 900, array( ink_rb_line( 106, 1, 'ja' ) ) );
	$_POST[ RecurringBilling::CHECKOUT_MARKER ] = '1'; // Box on the form, left unticked.
	$billing->onCreateOrder( $order );
	expect( $order->meta[ RecurringBilling::ORDER_META ] )->toBe( 'nee' );

	unset( $_POST[ RecurringBilling::CHECKOUT_MARKER ] );
	$order = ink_rb_order( 901, array( ink_rb_line( 106, 1, 'nee' ) ) );
	$billing->onCreateOrder( $order );
	expect( $order->meta[ RecurringBilling::ORDER_META ] )->toBe( 'nee' );

	$order = ink_rb_order( 902, array( ink_rb_line( 106 ) ) );
	$billing->onCreateOrder( $order );
	expect( $order->meta[ RecurringBilling::ORDER_META ] )->toBe( 'ja' );

	$other = ink_rb_order( 903, array( ink_rb_line( 555 ) ) );
	$billing->onCreateOrder( $other );
	expect( $other->meta )->toBe( array() );
} );

test( 'the Payfast hand-off gains the recurring fields for a single lidmaatskap that asked for it', function (): void {
	$order   = ink_rb_order( 900, array( ink_rb_line( 112 ) ), array( RecurringBilling::ORDER_META => 'ja' ) );
	$billing = ink_rb_billing( ink_rb_store(), ink_rb_payfast(), $order );

	$data = $billing->filterPayfastData( array( 'amount' => '600.00', 'custom_str3' => '900' ), 900 );

	expect( $data )->toBe(
		array(
			'amount'            => '600.00',
			'custom_str3'       => '900',
			'subscription_type' => '1',
			'recurring_amount'  => '600.00',
			'frequency'         => '6',
			'cycles'            => '0',
		)
	);
} );

test( 'no recurring fields when the member said no, the order is mixed, or a fee rides along', function (): void {
	$cases = array(
		ink_rb_order( 900, array( ink_rb_line( 112 ) ), array( RecurringBilling::ORDER_META => 'nee' ) ),
		ink_rb_order( 900, array( ink_rb_line( 112 ), ink_rb_line( 555 ) ), array( RecurringBilling::ORDER_META => 'ja' ) ),
		ink_rb_order( 900, array( ink_rb_line( 112, 2 ) ), array( RecurringBilling::ORDER_META => 'ja' ) ),
		ink_rb_order( 900, array( ink_rb_line( 112 ) ), array( RecurringBilling::ORDER_META => 'ja' ), array( 'fee' ) ),
	);

	foreach ( $cases as $order ) {
		$data = ink_rb_billing( ink_rb_store(), ink_rb_payfast(), $order )->filterPayfastData( array( 'amount' => '600.00' ), 900 );
		expect( $data )->toBe( array( 'amount' => '600.00' ) );
	}
} );

test( 'the first payment starts the record and cancels an older open subscription', function (): void {
	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ), array( RecurringBilling::ORDER_META => 'ja' ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'old-tok', 100, 1, 6000, 'pf-0' ) ) );
	$payfast = ink_rb_payfast();
	$billing = ink_rb_billing( $store, $payfast, $order );

	$billing->onFirstPayment( array( 'token' => 'tok-1', 'pf_payment_id' => 'pf-1' ), $order );

	$record = $store->records[7];
	expect( $payfast->calls )->toBe( array( array( 'cancel', 'old-tok' ) ) )
		->and( $record->token )->toBe( 'tok-1' )
		->and( $record->orderId )->toBe( 900 )
		->and( $record->months )->toBe( 6 )
		->and( $record->amount )->toBe( 30000 )
		->and( $record->isActive() )->toBeTrue()
		->and( $record->next )->toBeGreaterThan( time() );
} );

test( 'a first payment without a token or without the choice starts nothing', function (): void {
	$store = ink_rb_store();

	ink_rb_billing( $store, ink_rb_payfast() )->onFirstPayment( array( 'pf_payment_id' => 'pf-1' ), ink_rb_order( 900, array( ink_rb_line( 106 ) ), array( RecurringBilling::ORDER_META => 'ja' ) ) );
	ink_rb_billing( $store, ink_rb_payfast() )->onFirstPayment( array( 'token' => 't' ), ink_rb_order( 900, array( ink_rb_line( 106 ) ), array( RecurringBilling::ORDER_META => 'nee' ) ) );

	expect( $store->records )->toBe( array() );
} );

// ---------------------------------------------------------------------------------------------
// Renewal ITNs.
// ---------------------------------------------------------------------------------------------

test( 'an ITN is only INK\'s when it renews a subscription INK knows', function (): void {
	$record = Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' );

	expect( RecurringBilling::classifyItn( ink_rb_itn( 'COMPLETE', 'pf-2' ), null, 900, 'pf-1' ) )->toBe( 'skip' )
		->and( RecurringBilling::classifyItn( ink_rb_itn( 'COMPLETE', 'pf-2' ), $record, 901, 'pf-1' ) )->toBe( 'skip' )
		->and( RecurringBilling::classifyItn( ink_rb_itn( 'COMPLETE', 'pf-2', 'other' ), $record, 900, 'pf-1' ) )->toBe( 'skip' )
		->and( RecurringBilling::classifyItn( ink_rb_itn( 'COMPLETE', 'pf-1' ), $record, 900, 'pf-1' ) )->toBe( 'duplicate' )
		->and( RecurringBilling::classifyItn( ink_rb_itn( 'COMPLETE', 'pf-2' ), $record, 900, 'pf-1' ) )->toBe( 'complete' )
		->and( RecurringBilling::classifyItn( ink_rb_itn( 'FAILED', 'pf-2' ), $record, 900, 'pf-1' ) )->toBe( 'failed' )
		->and( RecurringBilling::classifyItn( ink_rb_itn( 'CANCELLED', 'pf-2' ), $record, 900, 'pf-1' ) )->toBe( 'cancelled' )
		->and( RecurringBilling::classifyItn( ink_rb_itn( 'PENDING', 'pf-2' ), $record, 900, 'pf-1' ) )->toBe( 'ignore' );
} );

test( 'a paid renewal ITN makes a renewal order, remembers the payment and stops the gateway', function (): void {
	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ), array( RecurringBilling::ORDER_META => 'ja' ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1', 1000 ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order );

	expect( $billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2' ) ) )->toBeTrue();

	expect( $billing->renewals )->toBe( array( array( 6, 30000, 'pf-2' ) ) )
		->and( $billing->acks )->toBe( 1 )
		->and( $store->records[7]->hasPayment( 'pf-2' ) )->toBeTrue()
		->and( $store->records[7]->next )->toBe( RecurringBilling::nextRenewal( 1000, LidmaatskapTerm::SixMonths ) );

	// Payfast posts the same ITN again: acknowledged, nothing new.
	expect( $billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2' ) ) )->toBeTrue()
		->and( $billing->renewals )->toHaveCount( 1 );
} );

test( 'a renewal charge for an unexpected amount extends nothing and leaves a note', function (): void {
	Functions\when( 'get_option' )->justReturn( 'admin@ink.test' );
	Functions\when( 'get_userdata' )->justReturn( false );
	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order );

	$billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2', 'tok-1', '1.00' ) );

	expect( $billing->renewals )->toBe( array() )
		->and( $order->notes )->toHaveCount( 1 )
		->and( $store->records[7]->hasPayment( 'pf-2' ) )->toBeTrue();
} );

test( 'a failed renewal is recorded and the first order is left alone', function (): void {
	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order );

	expect( $billing->handleItn( ink_rb_itn( 'FAILED', 'pf-2' ) ) )->toBeTrue();

	expect( $store->records[7]->failedAt )->toBeGreaterThan( 0 )
		->and( $store->records[7]->isActive() )->toBeTrue()
		->and( $billing->renewals )->toBe( array() )
		->and( $billing->acks )->toBe( 1 );
} );

test( 'a cancellation from Payfast ends renewal', function (): void {
	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order );

	$billing->handleItn( ink_rb_itn( 'CANCELLED', 'pf-9' ) );

	expect( $store->records[7]->isEnded() )->toBeTrue()
		->and( $store->records[7]->payfastOpen )->toBeFalse();
} );

test( 'the first payment and forged ITNs are left to the gateway', function (): void {
	$order = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );

	// No record yet: the first payment is the gateway's.
	$billing = ink_rb_billing( ink_rb_store(), ink_rb_payfast(), $order );
	expect( $billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-1' ) ) )->toBeFalse()->and( $billing->acks )->toBe( 0 );

	// Not genuine: untouched.
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order, null, false );
	expect( $billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2' ) ) )->toBeFalse()
		->and( $billing->renewals )->toBe( array() );
} );

// ---------------------------------------------------------------------------------------------
// The end of a term.
// ---------------------------------------------------------------------------------------------

/** A WC Memberships user-membership double. */
function ink_rb_membership( int $end, int $product_id = 106 ): object {
	return new class( $end, $product_id ) {
		public function __construct( private int $end, private int $pid ) {}
		public function get_id(): int {
			return 55;
		}
		public function get_user_id(): int {
			return 7;
		}
		public function get_end_date( string $format = 'mysql' ): int {
			return $this->end;
		}
		public function get_product_id(): int {
			return $this->pid;
		}
	};
}

test( 'the grace keeps an automatically renewing membership a few days past its end', function (): void {
	expect( RecurringBilling::defersExpiry( 1000, 1000 ) )->toBeTrue()
		->and( RecurringBilling::defersExpiry( 1000, 1000 + RecurringBilling::GRACE_SECONDS - 1 ) )->toBeTrue()
		->and( RecurringBilling::defersExpiry( 1000, 1000 + RecurringBilling::GRACE_SECONDS ) )->toBeFalse()
		->and( RecurringBilling::defersExpiry( 0, 5 ) )->toBeFalse();
} );

test( 'expiry waits for the charge only while renewal is on, for the renewing term', function (): void {
	$end = time() - 60;

	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast() );
	expect( $billing->filterExpire( true, ink_rb_membership( $end ) ) )->toBeFalse()
		->and( $billing->scheduled )->toBe( array( array( 55, $end + RecurringBilling::GRACE_SECONDS ) ) );

	// Cancelled, other term (after a switch), or past the grace: it expires.
	$cancelled = ink_rb_billing( ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' )->cancel( array(), '', 1 ) ) ), ink_rb_payfast() );
	expect( $cancelled->filterExpire( true, ink_rb_membership( $end ) ) )->toBeTrue()
		
		->and( $billing->filterExpire( true, ink_rb_membership( time() - RecurringBilling::GRACE_SECONDS - 5 ) ) )->toBeTrue();
} );

test( 'when the last membership ends, the Payfast subscription is cancelled for good', function (): void {
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' )->cancel( array(), '', 1 ) ) );
	$payfast = ink_rb_payfast();
	$billing = ink_rb_billing( $store, $payfast, null, null );

	$billing->onMembershipStatusChanged( ink_rb_membership( 1 ), 'active', 'expired' );

	expect( $payfast->calls )->toBe( array( array( 'cancel', 'tok-1' ) ) )
		->and( $store->records[7]->isEnded() )->toBeTrue()
		->and( $store->records[7]->payfastOpen )->toBeFalse();
} );

test( 'a cancelled member who still has access is not cut off, and a failed cancel is retried by the sweep', function (): void {
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' )->cancel( array(), '', 1 ) ) );
	$payfast = ink_rb_payfast( false );

	// Still active somewhere: nothing happens.
	ink_rb_billing( $store, $payfast, null, time() + 86400 )->sweep();
	expect( $payfast->calls )->toBe( array() );

	// Over, but Payfast refuses: ended, still open, so the sweep tries again.
	$billing = ink_rb_billing( $store, $payfast, null, null );
	$billing->sweep();
	expect( $store->records[7]->isEnded() )->toBeTrue()
		->and( $store->records[7]->payfastOpen )->toBeTrue();

	$payfast->ok = true;
	$billing->sweep();
	expect( $store->records[7]->payfastOpen )->toBeFalse()
		->and( $payfast->calls )->toHaveCount( 2 );
} );

test( 'the next renewal is one term after the payment', function (): void {
	$paid = ( new \DateTimeImmutable( '2026-01-31 10:00:00 UTC' ) )->getTimestamp();

	expect( gmdate( 'Y-m-d', RecurringBilling::nextRenewal( $paid, LidmaatskapTerm::TwelveMonths ) ) )->toBe( '2027-01-31' )
		->and( gmdate( 'Y-m-d', RecurringBilling::nextRenewal( $paid, LidmaatskapTerm::SixMonths ) ) )->toBe( '2026-07-31' );
} );

test( 'amounts match to the cent', function (): void {
	expect( RecurringBilling::amountMatches( '300.00', 30000 ) )->toBeTrue()
		->and( RecurringBilling::amountMatches( '300.01', 30000 ) )->toBeFalse()
		->and( RecurringBilling::amountMatches( 'x', 30000 ) )->toBeFalse();
} );

// ---------------------------------------------------------------------------------------------
// Member actions.
// ---------------------------------------------------------------------------------------------

/** RenewalActions with the request seams replaced: back() throws the notice key. */
function ink_rb_actions( RenewalStore $store, PayfastSubscriptions $payfast, bool $active = true ): RenewalActions {
	return new class( $store, $payfast, $active ) extends RenewalActions {
		public function __construct( RenewalStore $store, PayfastSubscriptions $payfast, private bool $active ) {
			parent::__construct( $store, $payfast );
		}
		protected function verify(): int {
			return 7;
		}
		protected function hasActiveMembership( int $user_id ): bool {
			return $this->active;
		}
		protected function back( string $notice ): never {
			throw new \RuntimeException( $notice );
		}
	};
}

/** Run an action and return the notice it ended on. */
function ink_rb_run( callable $action ): string {
	try {
		$action();
	} catch ( \RuntimeException $e ) {
		return $e->getMessage();
	}

	return '';
}

test( 'only the board\'s cancel reasons are kept', function (): void {
	expect( RenewalActions::cleanReasons( array( 'te-duur', 'hack', 'ander' ) ) )->toBe( array( 'te-duur', 'ander' ) )
		->and( RenewalActions::cleanReasons( 'te-duur' ) )->toBe( array() );
} );

test( 'cancelling pauses Payfast, then records the reasons', function (): void {
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'sanitize_textarea_field' )->returnArg( 1 );

	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 12, 60000, 'pf-1' ) ) );
	$payfast = ink_rb_payfast();
	$_POST['rede'] = array( 'te-duur', 'bogus' );
	$_POST['nota'] = 'Te min tyd';

	expect( ink_rb_run( array( ink_rb_actions( $store, $payfast ), 'handleCancel' ) ) )->toBe( 'gekanselleer' );

	expect( $payfast->calls )->toBe( array( array( 'pause', 'tok-1' ) ) )
		->and( $store->records[7]->isCancelled() )->toBeTrue()
		->and( $store->records[7]->reasons )->toBe( array( 'te-duur' ) )
		->and( $store->records[7]->note )->toBe( 'Te min tyd' );
} );

test( 'when Payfast refuses the pause nothing is cancelled', function (): void {
	$store = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 12, 60000, 'pf-1' ) ) );

	expect( ink_rb_run( array( ink_rb_actions( $store, ink_rb_payfast( false ) ), 'handleCancel' ) ) )->toBe( 'fout' )
		->and( $store->records[7]->isActive() )->toBeTrue();
} );

test( 'revoking unpauses Payfast while the membership is active, never after', function (): void {
	$cancelled = Renewal::start( 'tok-1', 900, 12, 60000, 'pf-1' )->cancel( array(), '', 1 );

	$store   = ink_rb_store( array( 7 => $cancelled ) );
	$payfast = ink_rb_payfast();
	expect( ink_rb_run( array( ink_rb_actions( $store, $payfast ), 'handleRevoke' ) ) )->toBe( 'herroep' )
		->and( $payfast->calls )->toBe( array( array( 'unpause', 'tok-1' ) ) )
		->and( $store->records[7]->isActive() )->toBeTrue();

	$store   = ink_rb_store( array( 7 => $cancelled ) );
	$payfast = ink_rb_payfast();
	expect( ink_rb_run( array( ink_rb_actions( $store, $payfast, false ), 'handleRevoke' ) ) )->toBe( 'fout' )
		->and( $payfast->calls )->toBe( array() )
		->and( $store->records[7]->isCancelled() )->toBeTrue();
} );

test( 'switching term updates Payfast with the new price and frequency', function (): void {
	Functions\when( 'wp_unslash' )->returnArg( 1 );
	Functions\when( 'absint' )->alias( static fn ( $v ): int => abs( (int) $v ) );
	Functions\when( 'get_option' )->alias( static fn ( $key, $default = false ) => MembershipPlans::OPTION_PRODUCTS === $key ? array( 1 => 101, 6 => 106, 12 => 112 ) : $default );
	Functions\when( 'wc_get_product' )->alias(
		static fn ( $id ) => new class( (int) $id ) {
			public function __construct( private int $id ) {}
			public function get_price(): string {
				return array( 101 => '60', 106 => '300', 112 => '600' )[ $this->id ] ?? '';
			}
			public function get_status(): string {
				return 'publish';
			}
		}
	);

	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 12, 60000, 'pf-1' ) ) );
	$payfast = ink_rb_payfast();
	$_POST['duur'] = '1';

	expect( ink_rb_run( array( ink_rb_actions( $store, $payfast ), 'handleSwitch' ) ) )->toBe( 'geskakel' )
		->and( $payfast->calls )->toBe( array( array( 'update', 'tok-1', 6000, 1 ) ) )
		->and( $store->records[7]->months )->toBe( 1 )
		->and( $store->records[7]->amount )->toBe( 6000 );

	// The same term again is refused.
	$_POST['duur'] = '1';
	expect( ink_rb_run( array( ink_rb_actions( $store, $payfast ), 'handleSwitch' ) ) )->toBe( 'fout' );
} );

// ---------------------------------------------------------------------------------------------
// Term switch (ruling D34): one membership, moved at the end of the term.
// ---------------------------------------------------------------------------------------------

test( 'a switch moves the one membership onto the new plan before the renewal order and sends only the changed letter', function (): void {
	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );
	// Record already names the new term (6); the member's active membership is still the 1-month one.
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1', 1000 ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order, null, true, ink_rb_membership( time(), 101 ) );

	$billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2' ) );

	expect( $billing->moves )->toBe( array( 6 ) )
		->and( $billing->sequence )->toBe( array( 'move', 'order' ) )
		->and( $billing->letters )->toBe( array( RenewalEmails::CHANGED_KEY ) )
		->and( $billing->renewals )->toHaveCount( 1 );
} );

test( 'a plain renewal moves nothing and sends the renewed letter', function (): void {
	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1', 1000 ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order, null, true, ink_rb_membership( time(), 106 ) );

	$billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2' ) );

	expect( $billing->moves )->toBe( array() )
		->and( $billing->letters )->toBe( array( RenewalEmails::RENEWED_KEY ) );
} );

test( 'a switch that cannot move the membership never makes a second one', function (): void {
	Functions\when( 'get_option' )->justReturn( 'admin@ink.test' );
	Functions\when( 'get_userdata' )->justReturn( false );
	$order  = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1', 1000 ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order, null, true, ink_rb_membership( time(), 101 ), false );

	$billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2' ) );

	expect( $billing->renewals )->toBe( array() )
		->and( $billing->letters )->toBe( array() )
		->and( $order->notes )->toHaveCount( 1 )
		->and( $store->records[7]->hasPayment( 'pf-2' ) )->toBeTrue();
} );

test( 'the old-term membership waits for the charge after a switch (no gap)', function (): void {
	$end     = time() - 60;
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast() );

	// Membership still on the 1-month product (101); record already says 6.
	expect( $billing->filterExpire( true, ink_rb_membership( $end, 101 ) ) )->toBeFalse();
} );

test( 'the changed letter is registered with the owner subject, the board body, and switched on by default (D70)', function (): void {
	$store = new \Ink\Notifications\TemplateStore();
	\Ink\Notifications\Api::bootstrap( $store, new \Ink\Notifications\Notifier( $store ) );
	Functions\when( 'get_option' )->justReturn( array() );

	RenewalEmails::registerTemplates();

	expect( RenewalEmails::CHANGED_KEY )->toBe( 'ink_membership_changed_email' )
		->and( $store->isRegistered( RenewalEmails::CHANGED_KEY ) )->toBeTrue()
		->and( $store->isEnabled( RenewalEmails::CHANGED_KEY ) )->toBeTrue()
		->and( $store->subject( RenewalEmails::CHANGED_KEY ) )->toBe( 'Jou lidmaatskap het verander' )
		->and( $store->body( RenewalEmails::CHANGED_KEY ) )->toContain( 'Jou lidmaatskap is verander na <strong>{duur}</strong>. Jou volgende hernieuwing is op <strong>{datum}</strong>.' )
		->and( $store->body( RenewalEmails::CHANGED_KEY ) )->not->toContain( '[NEEDS HUMAN AFRIKAANS]' );
} );

test( 'the renewal letters carry the board copy (no copy-debt markers) and the tokens they use', function (): void {
	// The notifications facade wires once per process (first wiring wins): start from a clean one.
	foreach ( array( 'store', 'notifier' ) as $prop ) {
		( new \ReflectionProperty( \Ink\Notifications\Api::class, $prop ) )->setValue( null, null );
	}
	$store = new \Ink\Notifications\TemplateStore();
	\Ink\Notifications\Api::bootstrap( $store, new \Ink\Notifications\Notifier( $store ) );
	Functions\when( 'get_option' )->justReturn( array() );
	RenewalEmails::registerTemplates();

	$keys = array( RenewalEmails::UPCOMING_KEY, RenewalEmails::RENEWED_KEY, RenewalEmails::CHANGED_KEY, RenewalEmails::FAILED_KEY );

	foreach ( $keys as $key ) {
		expect( $store->isEnabled( $key ) )->toBeTrue(); // D70: on by default.
		expect( $store->body( $key ) )->not->toContain( 'NEEDS HUMAN' );
		expect( $store->subject( $key ) )->not->toContain( 'NEEDS HUMAN' );
		expect( $store->body( $key ) )->toContain( 'Hallo {skrywer},' );
		expect( $store->body( $key ) )->toContain( '<a href="{skakel}">' );
		expect( $store->body( $key ) )->toContain( 'Jy kry hierdie e-pos omdat jy ’n INK-lid is.' );
	}

	expect( $store->subject( RenewalEmails::UPCOMING_KEY ) )->toBe( 'Jou lidmaatskap word binnekort hernieu' )
		->and( $store->body( RenewalEmails::UPCOMING_KEY ) )->toContain( 'Jou lidmaatskap word oor {dae} dae hernieu' )
		->and( $store->body( RenewalEmails::UPCOMING_KEY ) )->toContain( 'Jou {duur}-lidmaatskap word op <strong>{datum}</strong> outomaties hernieu vir <strong>{bedrag}</strong>. Jy hoef niks te doen nie.' )
		->and( $store->subject( RenewalEmails::RENEWED_KEY ) )->toBe( 'Jou lidmaatskap is hernieu' )
		->and( $store->subject( RenewalEmails::FAILED_KEY ) )->toBe( 'Ons kon nie jou lidmaatskap hernieu nie' )
		->and( $store->body( RenewalEmails::FAILED_KEY ) )->toContain( 'Betaal nou' );
} );


// ---------------------------------------------------------------------------------------------
// Owner ruling D47: a renewal payment that lands but cannot extend the membership tells the admin.
// ---------------------------------------------------------------------------------------------

test( 'an unexpected renewal amount e-mails the admin address once, with order, member, payment id and reason', function (): void {
	Functions\when( 'get_option' )->justReturn( 'admin@ink.test' );
	Functions\when( 'get_userdata' )->justReturn( (object) array( 'display_name' => 'Lid Een', 'user_email' => 'lid@ink.test' ) );

	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1' ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order );

	$billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2', 'tok-1', '1.00' ) );
	// Payfast repeats the ITN: a duplicate, no second e-mail.
	$billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2', 'tok-1', '1.00' ) );

	expect( $billing->mails )->toHaveCount( 1 )
		->and( $billing->mails[0][0] )->toBe( 'admin@ink.test' )
		->and( $billing->mails[0][1] )->toContain( 'bestelling 900' )
		->and( $billing->mails[0][2] )->toContain( 'Lid Een (lid@ink.test' )
		->and( $billing->mails[0][2] )->toContain( 'Payfast-betaling: pf-2' )
		->and( $billing->mails[0][2] )->toContain( 'stem nie ooreen' );
} );

test( 'a switch that cannot move the membership e-mails the admin', function (): void {
	Functions\when( 'get_option' )->justReturn( 'admin@ink.test' );
	Functions\when( 'get_userdata' )->justReturn( false );

	$order   = ink_rb_order( 900, array( ink_rb_line( 106 ) ) );
	$store   = ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1', 1000 ) ) );
	$billing = ink_rb_billing( $store, ink_rb_payfast(), $order, null, true, ink_rb_membership( time(), 101 ), false );

	$billing->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2' ) );

	expect( $billing->mails )->toHaveCount( 1 )
		->and( $billing->mails[0][2] )->toContain( 'geskuif' );
} );

test( 'a renewal order that cannot be made e-mails the admin, a good renewal does not', function (): void {
	Functions\when( 'get_option' )->justReturn( 'admin@ink.test' );
	Functions\when( 'get_userdata' )->justReturn( false );

	$good = ink_rb_billing( ink_rb_store( array( 7 => Renewal::start( 'tok-1', 900, 6, 30000, 'pf-1', 1000 ) ) ), ink_rb_payfast(), ink_rb_order( 900, array( ink_rb_line( 106 ) ) ) );
	$good->handleItn( ink_rb_itn( 'COMPLETE', 'pf-2' ) );

	expect( $good->mails )->toBe( array() );

	$mail = RecurringBilling::adminAlert( '900', 'Lid', 'pf-3', 'Die hernieuwingsbestelling kon nie gemaak word nie, so die lidmaatskap is nie verleng nie.' );

	expect( $mail['subject'] )->toContain( '900' )->and( $mail['body'] )->toContain( 'pf-3' );
} );

test( 'a renewal letter staff switched off stays off (a saved toggle wins over the default, D70)', function (): void {
	foreach ( array( 'store', 'notifier' ) as $prop ) {
		( new \ReflectionProperty( \Ink\Notifications\Api::class, $prop ) )->setValue( null, null );
	}
	$store = new \Ink\Notifications\TemplateStore();
	\Ink\Notifications\Api::bootstrap( $store, new \Ink\Notifications\Notifier( $store ) );
	Functions\when( 'get_option' )->justReturn( array( RenewalEmails::RENEWED_KEY => array( 'enabled' => false ) ) );
	RenewalEmails::registerTemplates();

	expect( $store->isEnabled( RenewalEmails::RENEWED_KEY ) )->toBeFalse()
		->and( $store->isEnabled( RenewalEmails::FAILED_KEY ) )->toBeTrue();
} );
