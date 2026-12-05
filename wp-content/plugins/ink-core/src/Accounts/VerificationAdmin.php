<?php
/**
 * The Users screen in wp-admin: which accounts have not confirmed their e-mail (owner ruling D25).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Accounts;

defined( 'ABSPATH' ) || exit;

/**
 * Owner ruling D25 (2026-12-05): admins identify unverified accounts on the Users page
 * only: an "E-pos bevestig" column (Ja / Nee) and a view link that lists the unverified
 * accounts. No other admin tooling. The flag is {@see EmailVerification::META_UNVERIFIED}.
 */
final class VerificationAdmin {

	/** The Users list column key. */
	public const COLUMN = 'ink_epos_bevestig';

	/** The view's query arg and value (`users.php?ink_epos=onbevestig`). */
	public const VIEW_ARG   = 'ink_epos';
	public const VIEW_VALUE = 'onbevestig';

	/**
	 * Wire the admin hooks.
	 */
	public function register(): void {
		add_filter( 'manage_users_columns', array( self::class, 'addColumn' ) );
		add_filter( 'manage_users_custom_column', array( self::class, 'renderColumn' ), 10, 3 );
		add_filter( 'views_users', array( self::class, 'addView' ) );
		add_action( 'pre_get_users', array( self::class, 'filterQuery' ) );
	}

	/**
	 * Add the column.
	 *
	 * @param mixed $columns The columns.
	 * @return mixed
	 */
	public static function addColumn( mixed $columns ): mixed {
		if ( is_array( $columns ) ) {
			$columns[ self::COLUMN ] = __( 'E-pos bevestig', 'ink-core' );
		}

		return $columns;
	}

	/**
	 * Fill the column: Ja / Nee.
	 *
	 * @param mixed $output  The output so far.
	 * @param mixed $column  The column key.
	 * @param mixed $user_id The user.
	 * @return mixed
	 */
	public static function renderColumn( mixed $output, mixed $column, mixed $user_id ): mixed {
		if ( self::COLUMN !== $column ) {
			return $output;
		}

		return EmailVerification::isUnverified( (int) $user_id )
			? esc_html__( 'Nee', 'ink-core' )
			: esc_html__( 'Ja', 'ink-core' );
	}

	/**
	 * Add the "unverified" view link next to core's role views.
	 *
	 * @param mixed $views The views (key => HTML link).
	 * @return mixed
	 */
	public static function addView( mixed $views ): mixed {
		if ( ! is_array( $views ) ) {
			return $views;
		}

		$current = self::viewRequested();
		$count   = self::unverifiedCount();
		$url     = add_query_arg( self::VIEW_ARG, self::VIEW_VALUE, admin_url( 'users.php' ) );

		if ( $current && isset( $views['all'] ) && is_string( $views['all'] ) ) {
			// Core marks "All" current whenever no role is chosen; only one view is current.
			$views['all'] = str_replace( array( ' class="current"', ' aria-current="page"' ), '', $views['all'] );
		}

		$views[ self::COLUMN ] = sprintf(
			'<a href="%1$s"%2$s>%3$s <span class="count">(%4$s)</span></a>',
			esc_url( $url ),
			$current ? ' class="current" aria-current="page"' : '',
			esc_html__( '[NEEDS HUMAN AFRIKAANS] ADMIN-GEBRUIKERS-ONBEVESTIG-AANSIG', 'ink-core' ),
			esc_html( number_format_i18n( $count ) )
		);

		return $views;
	}

	/**
	 * `pre_get_users`: on users.php with the view chosen, list only unverified accounts.
	 *
	 * @param mixed $query The WP_User_Query.
	 */
	public static function filterQuery( mixed $query ): void {
		if ( ! $query instanceof \WP_User_Query || ! is_admin() || ! self::viewRequested() || ! self::onUsersScreen() ) {
			return;
		}

		$query->set( 'meta_query', self::metaQuery( $query->get( 'meta_query' ) ) );
	}

	/**
	 * The meta query for unverified accounts, ANDed with any existing one. Pure.
	 *
	 * @param mixed $existing The query's meta_query so far.
	 * @return array<int|string, mixed>
	 */
	public static function metaQuery( mixed $existing ): array {
		$clause = array(
			'key'     => EmailVerification::META_UNVERIFIED,
			'compare' => 'EXISTS',
		);

		if ( ! is_array( $existing ) || array() === $existing ) {
			return array( $clause );
		}

		return array(
			'relation' => 'AND',
			$existing,
			$clause,
		);
	}

	/**
	 * Whether the request asks for the unverified view.
	 */
	private static function viewRequested(): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a list filter; nothing is written.
		return isset( $_GET[ self::VIEW_ARG ] ) && is_string( $_GET[ self::VIEW_ARG ] ) && self::VIEW_VALUE === sanitize_key( wp_unslash( $_GET[ self::VIEW_ARG ] ) );
	}

	/**
	 * Whether this is the main Users list screen (not some other user query in admin).
	 */
	private static function onUsersScreen(): bool {
		global $pagenow;

		return 'users.php' === $pagenow;
	}

	/**
	 * How many accounts are unverified (one ID fetched, plus the total).
	 */
	private static function unverifiedCount(): int {
		$query = new \WP_User_Query(
			array(
				'meta_key'     => EmailVerification::META_UNVERIFIED, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin-only count.
				'meta_compare' => 'EXISTS',
				'fields'       => 'ID',
				'number'       => 1,
				'count_total'  => true,
			)
		);

		return (int) $query->get_total();
	}
}
