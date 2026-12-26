<?php
/**
 * Unit-suite bootstrap for ink-vibe (NFR-9, Story 1.11).
 *
 * Loads Composer's autoloader (which provides the two PSR-4 maps from the
 * repo-root composer.json: `Ink\` -> wp-content/plugins/ink-core/src and
 * `Ink\Tests\` -> tests/) and satisfies the runtime assumptions the
 * already-authored unit tests declare in their headers:
 *
 *   - Brain\Monkey is available and each test manages its own setUp/tearDown.
 *   - `apply_filters` returns its second argument by default (Brain Monkey's
 *     default), so an un-filtered `ink_comment_open_exception` resolves to its
 *     `false` default in CommentsTest.
 *   - A `WP_User` symbol exists for AdminLanguageTest (which builds
 *     `Mockery::mock( \WP_User::class )`). WordPress is NOT loaded for unit
 *     tests, so we register a minimal `WP_User` double when the real class is
 *     absent.
 *
 * Runs under Pest/PHPUnit, NOT WordPress. We do, however, define a sentinel
 * `ABSPATH` constant below: every ink-core source file opens with
 * `defined( 'ABSPATH' ) || exit;`, so without it the first autoloaded SUT class
 * would silently `exit(0)` and abort the whole run. Defining the constant
 * satisfies that guard without loading WordPress.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

// Satisfy the `defined( 'ABSPATH' ) || exit;` guard that opens every ink-core
// source file. WordPress is not loaded for the unit suite; this sentinel simply
// stops autoloading a guarded class from terminating the process.
defined( 'ABSPATH' ) || define( 'ABSPATH', dirname( __DIR__ ) . '/' );

// WordPress `$wpdb` output-format constants. Mocked stores (e.g. RatingStore)
// pass these to `$wpdb->get_row()/get_results()`; WordPress is not loaded for
// the unit suite, so define the same string values core uses.
defined( 'ARRAY_A' ) || define( 'ARRAY_A', 'ARRAY_A' );
defined( 'ARRAY_N' ) || define( 'ARRAY_N', 'ARRAY_N' );
defined( 'OBJECT' ) || define( 'OBJECT', 'OBJECT' );

// Translation-loading seams (Story 17.2). `WP_LANG_DIR` is core's committed
// `wp-content/languages/` home that the third-party plugin `.po/.mo/.json` load
// from; `INK_CORE_FILE` is the plugin main-file path `plugin_basename()` resolves
// against in `Ink\Kernel\I18n::load()`. Sentinel values for the mocked unit suite.
defined( 'WP_LANG_DIR' ) || define( 'WP_LANG_DIR', dirname( __DIR__ ) . '/wp-content/languages' );
defined( 'INK_CORE_FILE' ) || define( 'INK_CORE_FILE', dirname( __DIR__ ) . '/wp-content/plugins/ink-core/ink-core.php' );

// Dev-time guard doubles (Story 17.4). WordPress is not loaded for the unit suite,
// so the registry-robustness guards (`Terms::label` before-`init`, `PostTypes`/
// `Taxonomies` unregistered-key, `Bindings::resolve` misconfigured-binding) call
// `did_action()`/`_doing_it_wrong()` against these inspectable doubles rather than
// Brain Monkey stubs (which, once defined, persist process-wide and would make
// `function_exists()` guards leak across tests). `did_action` reports fired hooks
// (default: `init` fired → guards stay silent for the 1000+ existing tests);
// `_doing_it_wrong` records calls. Reset both with `ink_reset_guard_spies()`.
$GLOBALS['ink_test_fired_hooks']   = array( 'init' => 1 );
$GLOBALS['ink_test_doing_it_wrong'] = array();

if ( ! function_exists( 'ink_reset_guard_spies' ) ) {
	/**
	 * Reset the Story 17.4 guard doubles to defaults (init fired, no warnings).
	 */
	function ink_reset_guard_spies(): void {
		$GLOBALS['ink_test_fired_hooks']    = array( 'init' => 1 );
		$GLOBALS['ink_test_doing_it_wrong'] = array();
	}
}

if ( ! function_exists( 'did_action' ) ) {
	/**
	 * Test double: number of times an action hook has "fired".
	 *
	 * @param string $hook_name Hook name.
	 */
	function did_action( string $hook_name ): int {
		// Unseeded hooks default to NOT fired (R17 review): only hooks explicitly
		// seeded in $GLOBALS['ink_test_fired_hooks'] report as fired, so a future
		// guard that checks a different hook can't pass spuriously. `init` is seeded
		// to 1 by ink_reset_guard_spies(), so the before-`init` guard stays silent.
		return (int) ( $GLOBALS['ink_test_fired_hooks'][ $hook_name ] ?? 0 );
	}
}

if ( ! function_exists( '_doing_it_wrong' ) ) {
	/**
	 * Test double: record a `_doing_it_wrong` developer-error call for assertion.
	 *
	 * @param string $function_name The offending function.
	 * @param string $message       The diagnostic message.
	 * @param string $version       The version the misuse was flagged in.
	 */
	function _doing_it_wrong( $function_name, $message, $version ): void {
		$GLOBALS['ink_test_doing_it_wrong'][] = array( (string) $function_name, (string) $message, (string) $version );
	}
}

$ink_autoload = __DIR__ . '/../vendor/autoload.php';

if ( ! is_readable( $ink_autoload ) ) {
	fwrite(
		STDERR,
		"\n[ink-vibe] vendor/autoload.php not found. Run `composer install` before the test suite.\n\n"
	);
	exit( 1 );
}

require_once $ink_autoload;

// Provide a minimal WP_User test double for the unit suite (WordPress is mocked,
// not loaded). php-stubs/wordpress-stubs is a static-analysis package (signatures
// only, not autoloadable at runtime), so the unit harness defines its own light
// double when the real class is unavailable.
if ( ! class_exists( 'WP_User' ) ) {
	require_once __DIR__ . '/stubs/class-wp-user.php';
}

// Likewise a minimal WP_Error double: the Accounts approval backstop (Story 3.6)
// returns `new \WP_Error( … )` from its `wp_authenticate_user` login gate, so the
// symbol must exist for the unit tests to instantiate and inspect it.
if ( ! class_exists( 'WP_Error' ) ) {
	require_once __DIR__ . '/stubs/class-wp-error.php';
}

// Likewise a minimal WP_Term double: the Library winner→challenge linkage (Story
// 10.5) iterates `get_the_terms()` results and checks `instanceof \WP_Term` before
// reading `$term->slug`, so the symbol must exist for its unit tests.
if ( ! class_exists( 'WP_Term' ) ) {
	require_once __DIR__ . '/stubs/class-wp-term.php';
}

// Likewise a minimal WP_Post double: Story 12.3's Content\FieldSets::save() type-hints
// WP_Post and reads $post->post_type, so the symbol must exist for its unit tests.
if ( ! class_exists( 'WP_Post' ) ) {
	require_once __DIR__ . '/stubs/class-wp-post.php';
}

// Likewise a minimal WP_Query double: Story 14.2's Sponsors\Campaign::activeSponsors()
// constructs `new WP_Query( … )` and iterates `$query->posts`, so the symbol must exist
// for the thin WP wrapper (and the Api delegation through it) to be unit-exercised.
if ( ! class_exists( 'WP_Query' ) ) {
	require_once __DIR__ . '/stubs/class-wp-query.php';
}

// Likewise a minimal WP_REST_Request double: My Profiel rebuild §5.1's
// Ink\Social\ProfileController::handleUpdate() type-hints WP_REST_Request and
// calls get_param(), so the symbol must exist for its unit tests to exercise
// the handler's per-field update paths directly.
if ( ! class_exists( 'WP_REST_Request' ) ) {
	require_once __DIR__ . '/stubs/class-wp-rest-request.php';
}

// Likewise a minimal WP_REST_Response double, for the same handler's return value.
if ( ! class_exists( 'WP_REST_Response' ) ) {
	require_once __DIR__ . '/stubs/class-wp-rest-response.php';
}

// Likewise a minimal WP_User_Query double: Accounts\VerificationAdmin (owner ruling D25)
// narrows the Users list on `pre_get_users` and counts unverified accounts.
if ( ! class_exists( 'WP_User_Query' ) ) {
	require_once __DIR__ . '/stubs/class-wp-user-query.php';
}

if ( ! function_exists( 'ink_pin_plan_products' ) ) {
	/**
	 * Pin the lidmaatskap term-to-product map for a unit test.
	 *
	 * The map is read off the WooCommerce Memberships plans, which unit tests do not load, so
	 * a test supplies it through the registry's override filter. Every other filter passes its
	 * value through, as `apply_filters( ..., returnArg( 2 ) )` did before.
	 *
	 * @param mixed $map Term months to product id (any other value stands for a garbled filter result).
	 */
	function ink_pin_plan_products( mixed $map = array( 1 => 101, 6 => 106, 12 => 112 ) ): void {
		\Brain\Monkey\Functions\when( 'apply_filters' )->alias(
			static fn ( string $hook, $value = null ) => 'ink_membership_plan_products' === $hook ? $map : $value
		);
	}
}

if ( ! function_exists( 'ink_plan_double' ) ) {
	/**
	 * A stand-in Memberships plan: its access length and the products linked to it.
	 *
	 * @param int       $amount Access length amount.
	 * @param string    $period Access length period (`months`, `years`, `weeks`).
	 * @param list<int> $linked Linked product ids.
	 */
	function ink_plan_double( int $amount, string $period, array $linked ): object {
		return new class( $amount, $period, $linked ) {
			/** @param list<int> $linked */
			public function __construct( private int $amount, private string $period, private array $linked ) {}

			public function get_access_length_amount(): int {
				return $this->amount;
			}

			public function get_access_length_period(): string {
				return $this->period;
			}

			/** @return list<int> */
			public function get_product_ids(): array {
				return $this->linked;
			}
		};
	}
}

if ( ! function_exists( 'ink_plans_registry' ) ) {
	/**
	 * A plan registry whose Memberships plans are the given doubles and WooCommerce is present.
	 *
	 * @param list<object> $plans The plan doubles.
	 */
	function ink_plans_registry( array $plans ): \Ink\Entitlement\MembershipPlans {
		return new class( $plans ) extends \Ink\Entitlement\MembershipPlans {
			/** @param list<object> $plans */
			public function __construct( private array $plans ) {}

			protected function membershipPlans(): array {
				return $this->plans;
			}

			protected function isWooCommerceAvailable(): bool {
				return true;
			}
		};
	}
}
