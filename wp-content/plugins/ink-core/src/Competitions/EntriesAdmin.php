<?php
/**
 * The admin screen listing a competition's entries and whether each is paid (owner, 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Content\PostTypes;
use Ink\I18n\Terms;

defined( 'ABSPATH' ) || exit;

/**
 * Kompetisies → Inskrywings: pick an edition, see every entry in it (title, writer, type,
 * category, fee, paid or not, the order). Read only; an entry opens in the normal editor and an
 * order in WooCommerce. Copy-debt: the screen's labels are admin copy awaiting the owner.
 *
 * @package Ink\Core
 */
final class EntriesAdmin {

	/**
	 * The screen's slug.
	 *
	 * @var string
	 */
	public const SCREEN_SLUG = 'ink-kompetisie-inskrywings';

	/**
	 * The capability: the competition editors' own.
	 *
	 * @var string
	 */
	public const CAP = 'edit_' . PostTypes::CAPABILITY_TYPE_PLURAL;

	/**
	 * Register the screen. Runs on `init`.
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'registerScreen' ) );
	}

	/**
	 * The submenu under the Kompetisies post type.
	 */
	public function registerScreen(): void {
		add_submenu_page(
			'edit.php?post_type=' . PostTypes::KOMPETISIE,
			__( 'Inskrywings', 'ink-core' ),
			__( 'Inskrywings', 'ink-core' ),
			self::CAP,
			self::SCREEN_SLUG,
			array( $this, 'render' )
		);
	}

	/**
	 * The table rows for an edition's entries: newest first, with the writer's name, the
	 * category's name and the fee. Pure.
	 *
	 * @param Edition                    $edition The edition.
	 * @param list<array<string, mixed>> $rows    {@see Entries::ofEdition()}.
	 * @param array<int, string>         $authors Display name by user id.
	 * @return list<array{id:int, title:string, author:string, type:string, category:string, fee:string, paid:bool, order:int, date:string}>
	 */
	public static function tableRows( Edition $edition, array $rows, array $authors ): array {
		$out = array();

		foreach ( $rows as $row ) {
			$category = (int) $row['slot'] > 0 ? $edition->category( (int) $row['slot'] ) : null;

			$out[] = array(
				'id'       => (int) $row['id'],
				'title'    => (string) $row['title'],
				'author'   => $authors[ (int) $row['author'] ] ?? '',
				'type'     => (string) $row['type'],
				'category' => null === $category ? '' : $category['naam'],
				'fee'      => Edition::rand( null === $category ? $edition->entryFee() : $category['fooi'] ),
				'paid'     => (bool) $row['paid'],
				'order'    => (int) $row['order'],
				'date'     => substr( (string) $row['date'], 0, 10 ),
			);
		}

		return $out;
	}

	/**
	 * Render the screen.
	 */
	public function render(): void {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Jy het nie toestemming om hierdie bladsy te sien nie.', 'ink-core' ) );
		}

		$editions = array_values( array_filter( Data::editions(), static fn ( Edition $e ): bool => $e->postId > 0 && ! $e->isDefault() ) );
		usort( $editions, static fn ( Edition $a, Edition $b ): int => $b->year() <=> $a->year() );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a read-only filter on an admin screen.
		$chosen  = isset( $_GET['kompetisie'] ) && is_scalar( $_GET['kompetisie'] ) ? absint( wp_unslash( $_GET['kompetisie'] ) ) : 0;
		$edition = $editions[0] ?? null;

		foreach ( $editions as $candidate ) {
			if ( $candidate->postId === $chosen ) {
				$edition = $candidate;
			}
		}

		echo '<div class="wrap"><h1>' . esc_html__( 'Kompetisie-inskrywings', 'ink-core' ) . '</h1>';

		if ( null === $edition ) {
			echo '<p>' . esc_html__( 'Daar is nog geen kompetisies nie.', 'ink-core' ) . '</p></div>';

			return;
		}

		echo '<form method="get"><input type="hidden" name="post_type" value="' . esc_attr( PostTypes::KOMPETISIE ) . '" /><input type="hidden" name="page" value="' . esc_attr( self::SCREEN_SLUG ) . '" />';
		echo '<select name="kompetisie">';

		foreach ( $editions as $candidate ) {
			printf( '<option value="%1$d"%2$s>%3$s</option>', (int) $candidate->postId, selected( $candidate->postId, $edition->postId, false ), esc_html( $candidate->title ) );
		}

		echo '</select> <button type="submit" class="button">' . esc_html__( 'Wys', 'ink-core' ) . '</button></form>';

		$rows    = Entries::ofEdition( $edition->postId );
		$authors = array();

		foreach ( $rows as $row ) {
			$user                            = get_userdata( (int) $row['author'] );
			$authors[ (int) $row['author'] ] = $user instanceof \WP_User ? (string) $user->display_name : '';
		}

		$table = self::tableRows( $edition, $rows, $authors );
		$paid  = count( array_filter( $table, static fn ( array $r ): bool => $r['paid'] ) );

		printf(
			'<p>%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: how many entries, 2: how many are paid. */
					__( '%1$d inskrywings, %2$d betaal.', 'ink-core' ),
					count( $table ),
					$paid
				)
			)
		);

		echo '<table class="widefat striped"><thead><tr>';

		foreach ( array( __( 'Titel', 'ink-core' ), __( 'Skrywer', 'ink-core' ), __( 'Soort', 'ink-core' ), __( 'Kategorie', 'ink-core' ), __( 'Fooi', 'ink-core' ), __( 'Betaal', 'ink-core' ), __( 'Bestelling', 'ink-core' ), __( 'Datum', 'ink-core' ) ) as $heading ) {
			echo '<th scope="col">' . esc_html( $heading ) . '</th>';
		}

		echo '</tr></thead><tbody>';

		foreach ( $table as $row ) {
			$order = $row['order'] > 0
				? '<a href="' . esc_url( admin_url( 'post.php?post=' . $row['order'] . '&action=edit' ) ) . '">#' . (int) $row['order'] . '</a>'
				: '';

			echo '<tr>'
				. '<td><a href="' . esc_url( (string) get_edit_post_link( $row['id'] ) ) . '">' . esc_html( $row['title'] ) . '</a></td>'
				. '<td>' . esc_html( $row['author'] ) . '</td>'
				. '<td>' . esc_html( Terms::label( $row['type'] ) ) . '</td>'
				. '<td>' . esc_html( $row['category'] ) . '</td>'
				. '<td>' . esc_html( $row['fee'] ) . '</td>'
				. '<td>' . ( $row['paid'] ? esc_html__( 'Ja', 'ink-core' ) : esc_html__( 'Nee', 'ink-core' ) ) . '</td>'
				. '<td>' . $order . '</td>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above.
				. '<td>' . esc_html( $row['date'] ) . '</td>'
				. '</tr>';
		}

		echo '</tbody></table></div>';
	}
}
