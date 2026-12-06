<?php
/**
 * The Afrikaans "membership note" letter (owner ruling D49, 2026-12-06).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Entitlement;

use Ink\Notifications\Api as Notifications;
use Ink\Notifications\Template;

defined( 'ABSPATH' ) || exit;

/**
 * When staff add a note to a membership and tick "notify", the member gets this letter (a Notifications
 * form letter: staff edit the copy and can switch it off). It replaces WooCommerce Memberships' English
 * "membership note" e-mail ({@see MembershipsEmails}). The event is the plugin's own
 * `wc_memberships_new_user_membership_note` action, which fires for every note; only a note with
 * "notify" ticked sends.
 *
 * @package Ink\Core
 */
final class MembershipNoteEmail {

	public const KEY = 'ink_membership_note_email';

	/**
	 * Wire the template and the event. Runs on `init`.
	 */
	public function register(): void {
		self::registerTemplate();

		add_action( 'wc_memberships_new_user_membership_note', array( self::class, 'onNote' ), 10, 1 );
	}

	/**
	 * Register the letter: ON by default (it replaces an English letter that was on).
	 */
	public static function registerTemplate(): void {
		Notifications::registerTemplate(
			new Template(
				self::KEY,
				__( '’n Nota oor jou INK-lidmaatskap', 'ink-core' ),
				'<p><strong>' . __( 'Daar is ’n nota by jou lidmaatskap', 'ink-core' ) . '</strong></p>'
				. '<p>' . __( 'Hallo {skrywer},', 'ink-core' ) . '</p>'
				. '<p>' . __( 'Ons het ’n nota by jou {plan}-lidmaatskap gevoeg:', 'ink-core' ) . '</p>'
				. '<p>{nota}</p>'
				. '<p><a href="{skakel}">' . __( 'Sien my lidmaatskap', 'ink-core' ) . '</a></p>'
				. '<p>' . __( 'Jy kry hierdie e-pos omdat jy ’n INK-lid is.', 'ink-core' ) . '</p>',
				true,
				group: __( 'Lidmaatskap', 'ink-core' ),
				label: __( 'Nota oor jou lidmaatskap', 'ink-core' ),
				tokens: array( 'skrywer', 'plan', 'nota', 'skakel' )
			)
		);
	}

	/**
	 * A staff note was added; mail the member when "notify" was ticked.
	 *
	 * @param mixed $args `array( 'user_membership_id' => int, 'membership_note' => string, 'notify' => bool )`.
	 */
	public static function onNote( mixed $args ): void {
		if ( ! is_array( $args ) || empty( $args['notify'] ) || empty( $args['user_membership_id'] ) || ! function_exists( 'wc_memberships_get_user_membership' ) ) {
			return;
		}

		$membership = wc_memberships_get_user_membership( (int) $args['user_membership_id'] );

		if ( ! is_object( $membership ) || ! is_callable( array( $membership, 'get_user_id' ) ) ) {
			return;
		}

		$user = get_userdata( (int) $membership->get_user_id() );

		if ( ! ( $user instanceof \WP_User ) || '' === (string) $user->user_email ) {
			return;
		}

		$plan = is_callable( array( $membership, 'get_plan' ) ) ? $membership->get_plan() : null;
		$name = is_object( $plan ) && is_callable( array( $plan, 'get_name' ) ) ? (string) $plan->get_name() : '';

		Notifications::send(
			self::KEY,
			(string) $user->user_email,
			self::context(
				'' !== (string) $user->display_name ? (string) $user->display_name : (string) $user->user_login,
				$name,
				self::plainNote( $args['membership_note'] ?? '' ),
				RenewalEmails::membershipUrl()
			)
		);
	}

	/**
	 * The merge values. Pure.
	 *
	 * @param string $skrywer The member's name.
	 * @param string $plan    The plan's name.
	 * @param string $note    The note, plain text.
	 * @param string $link    The member's Lidmaatskap tab.
	 * @return array<string, string>
	 */
	public static function context( string $skrywer, string $plan, string $note, string $link ): array {
		return array(
			'skrywer' => $skrywer,
			'plan'    => $plan,
			'nota'    => $note,
			'skakel'  => $link,
		);
	}

	/**
	 * A note as one line of plain text (the letter escapes it). Pure.
	 *
	 * @param mixed $note The note as typed.
	 */
	public static function plainNote( mixed $note ): string {
		$text = is_scalar( $note ) ? wp_strip_all_tags( (string) $note ) : '';

		return trim( (string) preg_replace( '/\s+/u', ' ', $text ) );
	}
}
