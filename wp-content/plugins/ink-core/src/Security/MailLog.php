<?php
/**
 * In-site log of outgoing mail on non-live sites.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Records every `wp_mail()` call (original recipients, subject, body) and lists them under
 * Tools → E-poslogboek. Capped, newest first. Only wired on non-live sites.
 *
 * @package Ink\Core
 */
final class MailLog {

	/**
	 * Option holding the entries.
	 */
	public const OPTION = 'ink_mail_log';

	/**
	 * Most entries kept.
	 */
	public const MAX = 200;

	/**
	 * Wire the log and its admin screen.
	 */
	public function register(): void {
		add_filter( 'wp_mail', array( $this, 'capture' ), 0 );
		add_action( 'admin_menu', array( $this, 'menu' ) );
	}

	/**
	 * Prepend an entry to a log. Pure.
	 *
	 * @param list<array<string, string>> $log   The log.
	 * @param array<string, mixed>        $args  The `wp_mail` arguments.
	 * @param string                      $when  Timestamp.
	 * @param string                      $fate  What happens to the mail.
	 * @return list<array<string, string>>
	 */
	public static function add( array $log, array $args, string $when, string $fate ): array {
		$to = $args['to'] ?? '';

		array_unshift(
			$log,
			array(
				'when'    => $when,
				'to'      => is_array( $to ) ? implode( ', ', array_map( 'strval', $to ) ) : (string) $to,
				'subject' => (string) ( $args['subject'] ?? '' ),
				'message' => (string) ( $args['message'] ?? '' ),
				'fate'    => $fate,
			)
		);

		return array_slice( $log, 0, self::MAX );
	}

	/**
	 * `wp_mail` (before the sink rewrites it): record the mail as written.
	 *
	 * @param array<string, mixed> $args The mail arguments.
	 * @return array<string, mixed>
	 */
	public function capture( array $args ): array {
		$stored = get_option( self::OPTION, array() );
		$sink   = defined( 'INK_MAIL_SINK' ) ? (string) constant( 'INK_MAIL_SINK' ) : '';
		$fate   = '' === $sink ? 'not sent' : 'sent to ' . $sink;

		update_option( self::OPTION, self::add( is_array( $stored ) ? $stored : array(), $args, gmdate( 'Y-m-d H:i:s' ), $fate ), false );

		return $args;
	}

	/**
	 * Add the Tools screen.
	 */
	public function menu(): void {
		add_management_page( 'E-poslogboek', 'E-poslogboek', 'manage_options', 'ink-mail-log', array( $this, 'render' ) );
	}

	/**
	 * Render the log.
	 */
	public function render(): void {
		$log = get_option( self::OPTION, array() );
		$log = is_array( $log ) ? $log : array();

		echo '<div class="wrap"><h1>E-poslogboek</h1><p>' . esc_html__( 'Hierdie werf is nie lewendig nie: e-pos word nie aan die regte ontvangers gestuur nie.', 'ink-core' ) . '</p>';

		if ( array() === $log ) {
			echo '<p>' . esc_html__( 'Nog geen e-pos nie.', 'ink-core' ) . '</p></div>';
			return;
		}

		echo '<table class="widefat striped"><thead><tr><th>Tyd (UTC)</th><th>Aan</th><th>Onderwerp</th><th>Status</th><th>Inhoud</th></tr></thead><tbody>';

		foreach ( $log as $row ) {
			echo '<tr><td>' . esc_html( $row['when'] ) . '</td><td>' . esc_html( $row['to'] ) . '</td><td>' . esc_html( $row['subject'] ) . '</td><td>' . esc_html( $row['fate'] )
				. '</td><td><details><summary>Wys</summary><pre style="white-space:pre-wrap">' . esc_html( $row['message'] ) . '</pre></details></td></tr>';
		}

		echo '</tbody></table></div>';
	}
}
