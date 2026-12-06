<?php
/**
 * Sender identity for every e-mail the site sends (owner ruling D13).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Notifications;

defined( 'ABSPATH' ) || exit;

/**
 * One configurable From address / From name (plus optional Reply-To) applied to ALL
 * `wp_mail` output through `wp_mail_from` / `wp_mail_from_name` (WooCommerce, WordPress
 * core, Notifications, lifecycle / renewal / verification mails, the contact form).
 *
 * Stored in a single option; edited on the "INK e-posse" screen ({@see AdminPage}).
 * Defaults: the site name for the name, and `admin_email` only as the fallback address.
 * A stored address that is no longer a valid e-mail is ignored (falls back).
 *
 * @package Ink\Core
 */
final class SenderSettings {

	public const OPTION = 'ink_mail_sender';

	/**
	 * Hook the filters.
	 */
	public function register(): void {
		add_filter( 'wp_mail_from', array( $this, 'filterFrom' ), 99 );
		add_filter( 'wp_mail_from_name', array( $this, 'filterFromName' ), 99 );
		add_filter( 'wp_mail', array( $this, 'filterMail' ), 99 );
	}

	/**
	 * The stored values (raw, may be empty).
	 *
	 * @return array{from:string,name:string,reply_to:string}
	 */
	public function stored(): array {
		$raw = get_option( self::OPTION, array() );
		$raw = is_array( $raw ) ? $raw : array();

		return array(
			'from'     => isset( $raw['from'] ) && is_scalar( $raw['from'] ) ? (string) $raw['from'] : '',
			'name'     => isset( $raw['name'] ) && is_scalar( $raw['name'] ) ? (string) $raw['name'] : '',
			'reply_to' => isset( $raw['reply_to'] ) && is_scalar( $raw['reply_to'] ) ? (string) $raw['reply_to'] : '',
		);
	}

	/**
	 * The From address in effect: the configured one, else the site admin e-mail.
	 */
	public function fromAddress(): string {
		$from = $this->stored()['from'];

		if ( '' !== $from && false !== is_email( $from ) ) {
			return $from;
		}

		return (string) get_option( 'admin_email', '' );
	}

	/**
	 * The From name in effect: the configured one, else the site name.
	 */
	public function fromName(): string {
		$name = trim( $this->stored()['name'] );

		return '' !== $name ? $name : wp_specialchars_decode( (string) get_option( 'blogname', '' ), ENT_QUOTES );
	}

	/**
	 * The Reply-To address, or '' when none is configured (or it is invalid).
	 */
	public function replyTo(): string {
		$reply = $this->stored()['reply_to'];

		return '' !== $reply && false !== is_email( $reply ) ? $reply : '';
	}

	/**
	 * `wp_mail_from` filter.
	 *
	 * @param mixed $from WordPress's own default.
	 */
	public function filterFrom( $from ): string {
		$address = $this->fromAddress();

		return '' !== $address ? $address : ( is_string( $from ) ? $from : '' );
	}

	/**
	 * `wp_mail_from_name` filter.
	 *
	 * @param mixed $name WordPress's own default.
	 */
	public function filterFromName( $name ): string {
		$configured = $this->fromName();

		return '' !== $configured ? $configured : ( is_string( $name ) ? $name : '' );
	}

	/**
	 * `wp_mail` filter: add the configured Reply-To unless the message already has one.
	 *
	 * @param mixed $args The wp_mail arguments.
	 * @return mixed
	 */
	public function filterMail( $args ) {
		$reply = $this->replyTo();

		if ( '' === $reply || ! is_array( $args ) ) {
			return $args;
		}

		$headers = $args['headers'] ?? array();

		if ( is_string( $headers ) ) {
			$headers = '' === trim( $headers ) ? array() : preg_split( '/\r\n|\r|\n/', $headers );
			$headers = is_array( $headers ) ? $headers : array();
		}

		if ( ! is_array( $headers ) ) {
			return $args;
		}

		foreach ( $headers as $header ) {
			if ( is_string( $header ) && 1 === preg_match( '/^\s*reply-to\s*:/i', $header ) ) {
				return $args;
			}
		}

		$headers[]       = 'Reply-To: ' . $reply;
		$args['headers'] = $headers;

		return $args;
	}

	/**
	 * Validate and save posted values.
	 *
	 * @param array<string,mixed> $posted The `sender` POST group.
	 * @return string Error message ('' when saved).
	 */
	public function save( array $posted ): string {
		$from  = isset( $posted['from'] ) && is_scalar( $posted['from'] ) ? trim( sanitize_text_field( (string) $posted['from'] ) ) : '';
		$name  = isset( $posted['name'] ) && is_scalar( $posted['name'] ) ? trim( sanitize_text_field( (string) $posted['name'] ) ) : '';
		$reply = isset( $posted['reply_to'] ) && is_scalar( $posted['reply_to'] ) ? trim( sanitize_text_field( (string) $posted['reply_to'] ) ) : '';

		if ( '' !== $from && false === is_email( $from ) ) {
			return __( 'Die van-e-posadres is ongeldig. Die afsender is nie verander nie.', 'ink-core' );
		}

		if ( '' !== $reply && false === is_email( $reply ) ) {
			return __( 'Die antwoord-e-posadres is ongeldig. Die afsender is nie verander nie.', 'ink-core' );
		}

		update_option(
			self::OPTION,
			array(
				'from'     => $from,
				'name'     => $name,
				'reply_to' => $reply,
			)
		);

		return '';
	}

	/**
	 * Render the "E-pos afsender" field group (inside the screen's form).
	 */
	public function renderFields(): void {
		$stored = $this->stored();

		echo '<h2>' . esc_html__( 'E-pos afsender', 'ink-core' ) . '</h2>';
		echo '<p>' . esc_html__( 'Alle e-posse van die webwerf (ook van WooCommerce en WordPress self) word van hierdie adres gestuur. Los leeg om die verstek te gebruik.', 'ink-core' ) . '</p>';
		echo '<table class="form-table" role="presentation"><tbody>';
		echo '<tr><th scope="row"><label for="ink-sender-from">' . esc_html__( 'Van-e-posadres', 'ink-core' ) . '</label></th><td><input type="email" class="regular-text" id="ink-sender-from" name="sender[from]" value="' . esc_attr( $stored['from'] ) . '"></td></tr>';
		echo '<tr><th scope="row"><label for="ink-sender-name">' . esc_html__( 'Van-naam', 'ink-core' ) . '</label></th><td><input type="text" class="regular-text" id="ink-sender-name" name="sender[name]" value="' . esc_attr( $stored['name'] ) . '"></td></tr>';
		echo '<tr><th scope="row"><label for="ink-sender-reply">' . esc_html__( 'Antwoord-aan-e-posadres (opsioneel)', 'ink-core' ) . '</label></th><td><input type="email" class="regular-text" id="ink-sender-reply" name="sender[reply_to]" value="' . esc_attr( $stored['reply_to'] ) . '"></td></tr>';
		echo '</tbody></table>';
		echo '<p class="description">' . esc_html(
			sprintf(
				/* translators: 1: sender name, 2: sender e-mail address. */
				__( 'Tans gebruik: %1$s <%2$s>', 'ink-core' ),
				$this->fromName(),
				$this->fromAddress()
			)
		) . '</p>';
	}
}
