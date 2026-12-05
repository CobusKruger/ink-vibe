<?php
/**
 * Minimal `WP_User_Query` test double for the UNIT suite.
 *
 * {@see \Ink\Accounts\VerificationAdmin} narrows the Users list on `pre_get_users`
 * (get/set of query vars) and counts unverified accounts with `new WP_User_Query( … )`.
 * This double runs no query: `get_total()` returns {@see WP_User_Query::$ink_test_total}
 * (a static the test sets) and the constructor records its args.
 *
 * Defined in the global namespace to match WordPress core.
 *
 * @package Ink\Tests
 */

declare(strict_types=1);

if ( ! class_exists( 'WP_User_Query' ) ) {
	/**
	 * Light stand-in for WordPress's WP_User_Query in mocked unit tests.
	 */
	class WP_User_Query {
		/** @var int The total the next query reports. */
		public static int $ink_test_total = 0;

		/** @var array<string, mixed> The query vars. */
		public array $query_vars = array();

		/**
		 * @param array<string, mixed> $query The query vars.
		 */
		public function __construct( array $query = array() ) {
			$this->query_vars = $query;
		}

		/**
		 * @param string $key Query var.
		 * @return mixed
		 */
		public function get( string $key ) {
			return $this->query_vars[ $key ] ?? null;
		}

		/**
		 * @param string $key   Query var.
		 * @param mixed  $value Value.
		 */
		public function set( string $key, $value ): void {
			$this->query_vars[ $key ] = $value;
		}

		/**
		 * The staged total.
		 */
		public function get_total(): int {
			return self::$ink_test_total;
		}
	}
}
