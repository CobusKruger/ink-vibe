<?php
/**
 * The other names a writer is known by (real name, pen name, old by-line).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Challenges;

use Ink\Kernel\Capabilities;

defined( 'ABSPATH' ) || exit;

/**
 * A writer's account often carries a handle ("Nix") while the judges name the writer in full
 * ("Nicola Brown"). The site keeps those other names on the account, edited by an editor on the
 * writer's user screen, so the results import can tell whether the entry it matched is really by the
 * writer the judges named. The migration fills them once from the old by-line table
 * ({@see \Ink\Migration\WriterNamesImporter}); after go-live they are kept here, on the site.
 *
 * @package Ink\Core
 */
final class WriterNames {

	/**
	 * User-meta: the other names, one per line.
	 *
	 * @var string
	 */
	public const META = 'ink_skrywer_ander_name';

	/**
	 * Hook the editor's field on the user screen.
	 */
	public function register(): void {
		add_action( 'show_user_profile', array( $this, 'renderField' ) );
		add_action( 'edit_user_profile', array( $this, 'renderField' ) );
		add_action( 'personal_options_update', array( $this, 'save' ) );
		add_action( 'edit_user_profile_update', array( $this, 'save' ) );
	}

	/**
	 * Split typed text into names: one per line (or after a semicolon), trimmed, no repeats. Pure.
	 *
	 * @param string $text The stored or typed text.
	 * @return list<string>
	 */
	public static function parse( string $text ): array {
		$names = array();

		$lines = preg_split( '/[\r\n;]+/', $text );

		foreach ( false === $lines ? array() : $lines as $name ) {
			$name = trim( (string) preg_replace( '/\s+/u', ' ', $name ) );

			if ( '' !== $name && ! in_array( mb_strtolower( $name ), array_map( 'mb_strtolower', $names ), true ) ) {
				$names[] = $name;
			}
		}

		return $names;
	}

	/**
	 * Every name a writer goes by: the display name, then the other names.
	 *
	 * @param int $user_id The account.
	 * @return list<string>
	 */
	public static function forUser( int $user_id ): array {
		$names = array( (string) get_the_author_meta( 'display_name', $user_id ) );

		foreach ( self::parse( (string) get_user_meta( $user_id, self::META, true ) ) as $name ) {
			$names[] = $name;
		}

		return array_values( array_filter( $names, static fn( string $n ): bool => '' !== trim( $n ) ) );
	}

	/**
	 * Add one name to an account, once.
	 *
	 * @param int    $user_id The account.
	 * @param string $name    The name.
	 * @return bool Whether it was added (false: already known, or empty).
	 */
	public static function add( int $user_id, string $name ): bool {
		$existing = self::parse( (string) get_user_meta( $user_id, self::META, true ) );
		$known    = array_map( 'mb_strtolower', array_merge( $existing, array( (string) get_the_author_meta( 'display_name', $user_id ) ) ) );
		$name     = trim( $name );

		if ( '' === $name || in_array( mb_strtolower( $name ), $known, true ) ) {
			return false;
		}

		$existing[] = $name;
		update_user_meta( $user_id, self::META, implode( "\n", $existing ) );

		return true;
	}

	/**
	 * Render the field, for editors only (writers never see it).
	 *
	 * @param \WP_User $user The user being edited.
	 */
	public function renderField( \WP_User $user ): void {
		if ( ! current_user_can( Capabilities::MANAGE_CHALLENGES ) ) {
			return;
		}

		echo '<h2>' . esc_html__( 'Skrywer se ander name', 'ink-core' ) . '</h2>';
		echo '<table class="form-table" role="presentation"><tr><th><label for="ink_ander_name">' . esc_html__( 'Ander name', 'ink-core' ) . '</label></th><td>';
		wp_nonce_field( 'ink_ander_name_' . $user->ID, 'ink_ander_name_nonce' );
		printf(
			'<textarea name="ink_ander_name" id="ink_ander_name" rows="3" cols="40">%s</textarea>',
			esc_textarea( implode( "\n", self::parse( (string) get_user_meta( $user->ID, self::META, true ) ) ) )
		);
		echo '<p class="description">' . esc_html__( 'Een naam per reël: die skrywer se regte naam, skuilnaam of ou by-lyn. Die uitslae-invoer gebruik dit om te kontroleer of ’n inskrywing werklik deur die genoemde skrywer is.', 'ink-core' ) . '</p>';
		echo '</td></tr></table>';
	}

	/**
	 * Save the field.
	 *
	 * @param int $user_id The user saved.
	 */
	public function save( int $user_id ): void {
		$nonce = isset( $_POST['ink_ander_name_nonce'] ) && is_scalar( $_POST['ink_ander_name_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ink_ander_name_nonce'] ) ) : '';

		if ( ! current_user_can( Capabilities::MANAGE_CHALLENGES ) || ! wp_verify_nonce( $nonce, 'ink_ander_name_' . $user_id ) || ! isset( $_POST['ink_ander_name'] ) || ! is_scalar( $_POST['ink_ander_name'] ) ) {
			return;
		}

		$names = self::parse( sanitize_textarea_field( wp_unslash( (string) $_POST['ink_ander_name'] ) ) );

		if ( array() === $names ) {
			delete_user_meta( $user_id, self::META );

			return;
		}

		update_user_meta( $user_id, self::META, implode( "\n", $names ) );
	}
}
