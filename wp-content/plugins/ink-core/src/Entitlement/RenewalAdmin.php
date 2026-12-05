<?php
/**
 * Staff can see each member's automatic-renewal state (Story 4.9).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

defined( 'ABSPATH' ) || exit;

/**
 * Admin visibility: a "Hernuwing" column on the Users list and a read-only block on the user's
 * profile screen (status, term, amount, cancel reasons, the last failed charge). Words come
 * from the boards ("Hernuwing", "Outomaties", "Handmatig", "Gekanselleer", "Geen"); anything
 * the boards do not name is a copy-debt marker. Renewal orders are ordinary WooCommerce orders
 * (`created_via` {@see RecurringBilling::CREATED_VIA}, parent = the first order) with notes
 * on the first order, so the WooCommerce order screens show the payment history.
 *
 * @package Ink\Core
 */
final class RenewalAdmin {

	/** The Users list column key. */
	public const COLUMN = 'ink_hernuwing';

	/**
	 * Wire the admin hooks.
	 */
	public function register(): void {
		add_filter( 'manage_users_columns', array( self::class, 'addColumn' ) );
		add_filter( 'manage_users_custom_column', array( self::class, 'renderColumn' ), 10, 3 );
		add_action( 'show_user_profile', array( self::class, 'renderProfile' ) );
		add_action( 'edit_user_profile', array( self::class, 'renderProfile' ) );
	}

	/**
	 * The status word for a record (board words). Pure.
	 *
	 * @param Renewal|null $record The record.
	 * @return string
	 */
	public static function statusLabel( ?Renewal $record ): string {
		if ( null === $record || $record->isEnded() ) {
			return __( 'Handmatig', 'ink-core' );
		}

		return $record->isActive() ? __( 'Outomaties', 'ink-core' ) : __( 'Gekanselleer', 'ink-core' );
	}

	/**
	 * Add the column.
	 *
	 * @param mixed $columns The columns.
	 * @return mixed
	 */
	public static function addColumn( mixed $columns ): mixed {
		if ( is_array( $columns ) ) {
			$columns[ self::COLUMN ] = __( 'Hernuwing', 'ink-core' );
		}

		return $columns;
	}

	/**
	 * Fill the column.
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

		$record = ( new RenewalStore() )->get( (int) $user_id );
		$label  = esc_html( self::statusLabel( $record ) );

		if ( null !== $record && $record->failedAt > 0 && ! $record->isEnded() ) {
			$label .= ' · ' . esc_html__( '[NEEDS HUMAN AFRIKAANS] ADMIN-HERNUWING-BETALING-MISLUK', 'ink-core' );
		}

		return $label;
	}

	/**
	 * The read-only block on the profile screen.
	 *
	 * @param mixed $user The WP_User.
	 */
	public static function renderProfile( mixed $user ): void {
		if ( ! ( $user instanceof \WP_User ) || ! current_user_can( 'list_users' ) ) {
			return;
		}

		$record = ( new RenewalStore() )->get( (int) $user->ID );
		$rows   = array( array( __( 'Hernuwing', 'ink-core' ), self::statusLabel( $record ) ) );

		if ( null !== $record ) {
			$term   = $record->term();
			$rows[] = array( __( 'Duur', 'ink-core' ), null !== $term ? $term->label() : (string) $record->months );
			$rows[] = array( __( 'Totaal', 'ink-core' ), (string) PriceFormat::rand( (string) ( $record->amount / 100 ) ) );

			if ( $record->cancelledAt > 0 ) {
				$labels  = RenewalActions::reasonLabels();
				$reasons = array_map( static fn ( string $key ): string => $labels[ $key ] ?? $key, $record->reasons );
				$rows[]  = array( __( 'Gekanselleer', 'ink-core' ), date_i18n( (string) get_option( 'date_format' ), $record->cancelledAt ) . ( array() !== $reasons ? ' — ' . implode( '; ', $reasons ) : '' ) . ( '' !== $record->note ? ' — ' . $record->note : '' ) );
			}

			if ( $record->failedAt > 0 ) {
				$rows[] = array( __( '[NEEDS HUMAN AFRIKAANS] ADMIN-HERNUWING-BETALING-MISLUK', 'ink-core' ), date_i18n( (string) get_option( 'date_format' ), $record->failedAt ) );
			}

			if ( $record->orderId > 0 ) {
				$rows[] = array( __( 'Bestelling', 'ink-core' ), '#' . $record->orderId );
			}
		}

		echo '<h2>' . esc_html__( 'Lidmaatskap', 'ink-core' ) . '</h2><table class="form-table" role="presentation"><tbody>';

		foreach ( $rows as $row ) {
			echo '<tr><th scope="row">' . esc_html( $row[0] ) . '</th><td>' . esc_html( $row[1] ) . '</td></tr>';
		}

		echo '</tbody></table>';
	}
}
