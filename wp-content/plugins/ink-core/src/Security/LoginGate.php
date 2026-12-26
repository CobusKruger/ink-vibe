<?php
/**
 * Tester-only logins on non-live sites.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Security;

use Ink\Kernel\Environment;

defined( 'ABSPATH' ) || exit;

/**
 * On a non-live site only testers (role `ink_tester`) and administrators can sign in or stay signed in.
 *
 * A migrated copy holds every real member's account; none of them should be usable on staging.
 * Covers the login form, application passwords and existing cookies. Never active on the live site.
 *
 * @package Ink\Core
 */
class LoginGate {

	/**
	 * The testers' role.
	 */
	public const ROLE = 'ink_tester';

	/**
	 * Wire the gate.
	 */
	public function register(): void {
		if ( Environment::isLive() ) {
			return;
		}

		add_action( 'init', array( $this, 'ensureRole' ) );
		add_filter( 'authenticate', array( $this, 'refuseLogin' ), 99 );
		add_filter( 'determine_current_user', array( $this, 'refuseSession' ), 99 );
	}

	/**
	 * Whether these roles may use a non-live site. Pure.
	 *
	 * @param array<int, string> $roles  The user's roles.
	 * @param string             $email  The user's e-mail address.
	 * @param string             $listed The `INK_TESTER_EMAILS` value (comma-separated).
	 */
	public static function allowed( array $roles, string $email = '', string $listed = '' ): bool {
		if ( array() !== array_intersect( $roles, array( self::ROLE, 'administrator' ) ) ) {
			return true;
		}

		$wanted = strtolower( trim( $email ) );

		return '' !== $wanted && in_array( $wanted, array_map( 'strtolower', array_filter( array_map( 'trim', explode( ',', $listed ) ) ) ), true );
	}

	/**
	 * Whether a user may use this non-live site: by role, or by e-mail listed in `INK_TESTER_EMAILS`
	 * (comma-separated, set in wp-config.php; survives a database refresh).
	 *
	 * @param \WP_User $user The user.
	 */
	protected function userAllowed( \WP_User $user ): bool {
		return self::allowed( $user->roles, (string) $user->user_email, defined( 'INK_TESTER_EMAILS' ) ? (string) constant( 'INK_TESTER_EMAILS' ) : '' );
	}

	/**
	 * Create the testers' role once (a copy of Subscriber, so it grants nothing extra).
	 */
	public function ensureRole(): void {
		if ( null === get_role( self::ROLE ) ) {
			add_role( self::ROLE, __( 'Toetser', 'ink-core' ), array( 'read' => true ) );
		}
	}

	/**
	 * `authenticate`: turn a successful login by a non-tester into an error.
	 *
	 * @param mixed $user The result so far.
	 * @return mixed
	 */
	public function refuseLogin( $user ) {
		if ( $user instanceof \WP_User && ! $this->userAllowed( $user ) ) {
			return new \WP_Error( 'ink_tester_only', __( 'Hierdie toetswerf is net vir toetsers.', 'ink-core' ) );
		}

		return $user;
	}

	/**
	 * `determine_current_user`: an existing session of a non-tester counts as signed out.
	 *
	 * @param mixed $user_id The resolved user id.
	 * @return mixed
	 */
	public function refuseSession( $user_id ) {
		if ( ! $user_id ) {
			return $user_id;
		}

		$user = get_userdata( (int) $user_id );

		return ( $user instanceof \WP_User && $this->userAllowed( $user ) ) ? $user_id : 0;
	}
}
