<?php
/**
 * Live-site switch: everything non-live is safe by default.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Answers "is this the live site?" from one explicit constant.
 *
 * `wp_get_environment_type()` defaults to `production` when `WP_ENVIRONMENT_TYPE` is missing, so a
 * forgotten constant on a staging copy would behave as live (real mail, real payments). Here the
 * default is the opposite: a site is live only when `wp-config.php` says `define( 'INK_LIVE_SITE', true )`.
 * Everything else (local, staging, a fresh clone) has mail diverted and logged, payments off, and
 * logins restricted to testers.
 *
 * Payments can be switched on for a non-live site (Payfast sandbox testing) with
 * `define( 'INK_PAYMENTS_ENABLED', true )`.
 *
 * @package Ink\Core
 */
final class Environment {

	/**
	 * Whether this is the live site. True only when `INK_LIVE_SITE` is exactly `true`.
	 */
	public static function isLive(): bool {
		return defined( 'INK_LIVE_SITE' ) && true === constant( 'INK_LIVE_SITE' );
	}

	/**
	 * Whether payments are on: the live site, or a non-live site that opted in.
	 */
	public static function paymentsEnabled(): bool {
		return self::isLive() || ( defined( 'INK_PAYMENTS_ENABLED' ) && true === constant( 'INK_PAYMENTS_ENABLED' ) );
	}
}
