<?php
/**
 * The writer's entry basket: `/mandjie/` (board Mandjie, owner 2026-12-05).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Content\PostTypes;
use Ink\Kernel\Sast;
use Ink\Kernel\SkryfEdit;

defined( 'ABSPATH' ) || exit;

/**
 * The block `ink/kompetisie-mandjie` (the `mandjie` system Page renders it, so the page is code)
 * and its two `admin-post` actions:
 *
 *  - {@see self::ACTION_REMOVE} releases one of the writer's own unpaid entries to a draft ({@see Entries::releaseToDraft()});
 *  - {@see self::ACTION_PAY} turns the writer's unpaid entries in one open edition into an order
 *    ({@see EntryPayment::checkout()}) and sends the writer to its Payfast pay page.
 *
 * Only open editions are shown: once a competition closes its unpaid entries can no longer be paid.
 * The board's "Wysig" button opens the entry in Skryf's edit mode ({@see SkryfEdit}). The
 * reminder e-mails (board MandjieHerinnering) are {@see BasketReminders}, and the header pill asks
 * {@see self::headerCount()}.
 *
 * @package Ink\Core
 */
final class Basket {

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/kompetisie-mandjie';

	/**
	 * The system Page's slug.
	 *
	 * @var string
	 */
	public const PAGE_SLUG = 'mandjie';

	/**
	 * `admin-post` action: remove an entry.
	 *
	 * @var string
	 */
	public const ACTION_REMOVE = 'ink_mandjie_verwyder';

	/**
	 * `admin-post` action: pay for an edition's entries.
	 *
	 * @var string
	 */
	public const ACTION_PAY = 'ink_mandjie_betaal';

	/**
	 * The nonce action shared by both forms.
	 *
	 * @var string
	 */
	public const NONCE = 'ink_mandjie';

	/**
	 * The filter the theme's header asks: how many entries wait in the signed-in writer's mandjie (D16).
	 *
	 * @var string
	 */
	public const HEADER_FILTER = 'ink_header_mandjie_count';

	/**
	 * The query arg carrying a notice back to the page.
	 *
	 * @var string
	 */
	public const NOTICE_ARG = 'ink_mandjie';

	/**
	 * The query arg naming the entry just removed (its title is shown in the notice, to its owner only).
	 *
	 * @var string
	 */
	public const REMOVED_ARG = 'ink_verwyder';

	/**
	 * Wire the block and the two actions. Runs on `init`.
	 */
	public function register(): void {
		if ( function_exists( 'register_block_type' ) ) {
			register_block_type( self::BLOCK, array( 'render_callback' => array( self::class, 'render' ) ) );
		}

		add_action( 'admin_post_' . self::ACTION_REMOVE, array( self::class, 'handleRemove' ) );
		add_action( 'admin_post_' . self::ACTION_PAY, array( self::class, 'handlePay' ) );
		add_filter( self::HEADER_FILTER, array( self::class, 'headerCount' ) );
	}

	/**
	 * Count the signed-in writer's entries still waiting in the mandjie, for the header pill (D16).
	 * Open editions only, as the page shows. Read once per request, per user.
	 *
	 * @param mixed $count The count so far; ignored.
	 * @return int
	 */
	public static function headerCount( mixed $count = 0 ): int {
		unset( $count );

		static $memo = array();

		$user_id = get_current_user_id();

		if ( $user_id <= 0 ) {
			return 0;
		}

		if ( ! isset( $memo[ $user_id ] ) ) {
			$memo[ $user_id ] = array_sum( array_map( static fn ( array $part ): int => $part['summary']['count'], self::forUser( $user_id ) ) );
		}

		return (int) $memo[ $user_id ];
	}

	/**
	 * The basket page's URL.
	 *
	 * @param string $notice A notice key, or ''.
	 * @return string
	 */
	public static function url( string $notice = '' ): string {
		$url = (string) home_url( '/' . self::PAGE_SLUG . '/' );

		return '' === $notice ? $url : (string) add_query_arg( self::NOTICE_ARG, $notice, $url );
	}

	/**
	 * The writer's basket: per open edition, its entries grouped and summed.
	 *
	 * @param int $user_id The writer.
	 * @return list<array{edition:Edition, groups:list<array{heading:string, rows:list<array<string, mixed>>}>, summary:array{lines:list<array{count:int, fee:int}>, total:int, count:int}}>
	 */
	public static function forUser( int $user_id ): array {
		return self::build( Data::editions(), Entries::unpaidFor( $user_id ), Sast::now() );
	}

	/**
	 * The basket from editions and unpaid entries: open editions only, newest year first. Pure.
	 *
	 * @param list<Edition>              $editions Every published edition.
	 * @param list<array<string, mixed>> $rows     The writer's unpaid entries.
	 * @param \DateTimeImmutable         $now      Now, site-local.
	 * @return list<array{edition:Edition, groups:list<array{heading:string, rows:list<array<string, mixed>>}>, summary:array{lines:list<array{count:int, fee:int}>, total:int, count:int}}>
	 */
	public static function build( array $editions, array $rows, \DateTimeImmutable $now ): array {
		$out = array();

		foreach ( $editions as $edition ) {
			if ( $edition->postId <= 0 || EditionState::Open !== Data::stateOf( $edition, $editions, $now ) ) {
				continue;
			}

			$mine = array_values( array_filter( $rows, static fn ( array $row ): bool => (int) $row['kompetisie'] === $edition->postId ) );

			if ( array() === $mine ) {
				continue;
			}

			$groups = Entries::grouped( $edition, $mine );
			$priced = array();

			foreach ( $groups as $group ) {
				$priced = array_merge( $priced, $group['rows'] );
			}

			$out[] = array(
				'edition' => $edition,
				'groups'  => $groups,
				'summary' => Entries::summary( $priced ),
			);
		}

		usort( $out, static fn ( array $a, array $b ): int => $b['edition']->year() <=> $a['edition']->year() );

		return $out;
	}

	/**
	 * Block render callback.
	 *
	 * @return string
	 */
	public static function render(): string {
		$user_id = get_current_user_id();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only notice from our own redirect, allowlisted in toHtml().
		$notice = isset( $_GET[ self::NOTICE_ARG ] ) && is_scalar( $_GET[ self::NOTICE_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::NOTICE_ARG ] ) ) : '';

		$open = self::openEdition();

		if ( $user_id <= 0 ) {
			return self::signedOutHtml(
				(string) add_query_arg( 'terug', rawurlencode( self::url() ), home_url( '/meld-aan/' ) ),
				null === $open ? '' : $open->title,
				(string) home_url( '/registreer/' )
			);
		}

		// The removed entry's title for the green notice: only ever the viewer's own entry.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only, checked against the viewer below.
		$removed = isset( $_GET[ self::REMOVED_ARG ] ) && is_scalar( $_GET[ self::REMOVED_ARG ] ) ? absint( wp_unslash( $_GET[ self::REMOVED_ARG ] ) ) : 0;
		$title   = '';

		if ( 'verwyder' === $notice && $removed > 0 && (int) get_post_field( 'post_author', $removed ) === $user_id && in_array( get_post_type( $removed ), PostTypes::bydraeTypes(), true ) ) { // Released entries lose their competition link, so Entries::find() no longer knows them.
			$title = (string) get_the_title( $removed );
		}

		return self::toHtml(
			self::forUser( $user_id ),
			(string) admin_url( 'admin-post.php' ),
			wp_create_nonce( self::NONCE ),
			$notice,
			$title,
			null === $open ? '' : $open->title,
			null === $open ? '' : AankondigingPage::urlFor( $open->year() )
		);
	}

	/**
	 * The competition the mandjie is about while nothing is in it: the newest open edition, or null.
	 *
	 * @return Edition|null
	 */
	public static function openEdition(): ?Edition {
		$editions = Data::editions();
		$now      = Sast::now();
		$open     = array_values( array_filter( $editions, static fn ( Edition $e ): bool => $e->postId > 0 && ! $e->isDefault() && EditionState::Open === Data::stateOf( $e, $editions, $now ) ) );

		usort( $open, static fn ( Edition $a, Edition $b ): int => $b->year() <=> $a->year() );

		return $open[0] ?? null;
	}

	/**
	 * The page for a visitor who is not signed in (board Mandjie · uitgeteken). Pure.
	 *
	 * @param string $signIn   The sign-in URL.
	 * @param string $lede     The competition's name, or ''.
	 * @param string $register The registration URL.
	 * @return string
	 */
	public static function signedOutHtml( string $signIn, string $lede = '', string $register = '' ): string {
		return self::hero( $lede )
			. '<section class="ink-band ink-band--flush ink-mandjie-pagina"><div class="ink-container">'
			. '<div class="ink-betaal-rooster ink-betaal-rooster--een"><div class="ink-card ink-betaal-kaart">'
			. '<h2 class="ink-heading-h3">' . esc_html__( 'Meld aan om jou mandjie te sien', 'ink-core' ) . '</h2>'
			. '<p>' . esc_html__( 'Jou inskrywings word aan jou profiel gekoppel. Meld aan om te sien wat vir betaling wag.', 'ink-core' ) . '</p>'
			. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $signIn ) . '">' . esc_html__( 'Meld aan', 'ink-core' ) . '</a>'
			. ( '' === $register ? '' : '<a class="ink-btn ink-btn--lg ink-btn--outline" href="' . esc_url( $register ) . '">' . esc_html__( 'Registreer gratis', 'ink-core' ) . '</a>' )
			. '</div></div></div></div></section>';
	}

	/**
	 * The page (board Mandjie). Pure.
	 *
	 * @param list<array{edition:Edition, groups:list<array{heading:string, rows:list<array<string, mixed>>}>, summary:array{lines:list<array{count:int, fee:int}>, total:int, count:int}}> $basket {@see self::build()}.
	 * @param string                                                                                                                                                                        $post   The `admin-post.php` URL.
	 * @param string                                                                                                                                                                        $nonce  The forms' nonce.
	 * @param string                                                                                                                                                                        $notice A notice key from the last action, or ''.
	 * @param string                                                                                                                                                                        $removed The removed entry's title for the `verwyder` notice, or ''.
	 * @param string                                                                                                                                                                        $lede    The competition's name when the basket is empty, or ''.
	 * @param string                                                                                                                                                                        $about   The competition's announcement URL, or ''.
	 * @return string
	 */
	public static function toHtml( array $basket, string $post, string $nonce, string $notice = '', string $removed = '', string $lede = '', string $about = '' ): string {
		$titles = array();

		foreach ( $basket as $part ) {
			$titles[] = $part['edition']->title;
		}

		$out = self::hero( array() === $titles ? $lede : implode( ' · ', $titles ) ) . '<section class="ink-band ink-band--flush ink-mandjie-pagina"><div class="ink-container">';

		if ( 'verwyder' === $notice && '' !== $removed ) {
			/* translators: %s: the title of the entry that was removed. */
			$out .= '<p class="ink-notice ink-notice--ok" role="status">' . esc_html( sprintf( __( '“%s” is uit jou mandjie verwyder.', 'ink-core' ), $removed ) ) . '</p>';
		}

		if ( 'fout' === $notice ) {
			$out .= '<p class="ink-notice ink-notice--fout" role="alert">' . esc_html__( 'Jou betaling het nie deurgegaan nie. Jou inskrywings is nog in die mandjie; probeer weer wanneer jy gereed is.', 'ink-core' ) . '</p>';
		}

		if ( array() === $basket ) {
			return $out . '<div class="ink-betaal-rooster ink-betaal-rooster--een"><div class="ink-card ink-betaal-kaart">'
				. '<h2 class="ink-heading-h3">' . esc_html__( 'Jou mandjie is leeg', 'ink-core' ) . '</h2>'
				. '<p>' . esc_html__( 'Wanneer jy vir ’n kompetisie inskryf, wag jou inskrywings hier totdat jy betaal het.', 'ink-core' ) . '</p>'
				. '<div class="ink-lid__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( EntryLinking::enterUrl( 0 ) ) . '">' . esc_html__( 'Skryf ’n inskrywing', 'ink-core' ) . '</a>'
				. ( '' === $about ? '' : '<a class="ink-btn ink-btn--lg ink-btn--outline" href="' . esc_url( $about ) . '">' . esc_html__( 'Meer oor die kompetisie', 'ink-core' ) . '</a>' )
				. '</div></div></div></div></section>';
		}

		foreach ( $basket as $part ) {
			$edition = $part['edition'];
			$close   = $edition->field( 'sluitingsdatum' );

			$out .= '<p class="ink-notice ink-notice--waarskuwing">'
				. esc_html__( 'Hierdie inskrywings is gestoor maar nog nie ingedien nie. Hulle word eers vir die kompetisie oorweeg nadat jy betaal het.', 'ink-core' )
				/* translators: %s: the closing date. */
				. ( '' === $close ? '' : ' ' . esc_html( sprintf( __( 'Die kompetisie sluit op %s.', 'ink-core' ), Markup::date( $close ) ) ) )
				. '</p>';

			$groups = '';

			foreach ( $part['groups'] as $group ) {
				$rows = '';

				foreach ( $group['rows'] as $row ) {
					$rows .= '<div class="ink-mandjie-ry">'
						. '<div class="ink-mandjie-ry__tekst"><p class="ink-mandjie-ry__titel">' . esc_html( (string) $row['title'] ) . '</p>'
						. '<p class="ink-mandjie-ry__feite">' . esc_html( (string) $row['facts'] ) . '</p></div>'
						. '<span class="ink-mandjie-ry__prys">' . esc_html( Edition::rand( (int) $row['fee'] ) ) . '</span>'
						. '<div class="ink-mandjie-ry__aksies">'
						. '<a class="ink-btn ink-btn--sm ink-btn--ghost" href="' . esc_url( SkryfEdit::url( (int) $row['id'] ) ) . '">' . esc_html__( 'Wysig', 'ink-core' ) . '</a>'
						. self::form( $post, self::ACTION_REMOVE, $nonce, array( 'inskrywing' => (string) (int) $row['id'] ), '<button type="submit" class="ink-btn ink-btn--sm ink-btn--ghost">' . esc_html__( 'Verwyder', 'ink-core' ) . '</button>' )
						. '</div></div>';
				}

				$groups .= '<div class="ink-mandjie-groep"><h3 class="ink-heading-h3">' . esc_html( $group['heading'] ) . '</h3>' . $rows . '</div>';
			}

			$out .= '<div class="ink-mandjie-rooster"><div class="ink-card ink-card--lg">' . $groups . '</div>'
				. self::summaryHtml( $part['summary'], $post, $nonce, $edition->postId )
				. '</div>';
		}

		return $out . '</div></section>';
	}

	/**
	 * The summary card: the fee lines, the total, Payfast, and the two buttons. Pure.
	 *
	 * @param array{lines:list<array{count:int, fee:int}>, total:int, count:int} $summary The summary.
	 * @param string                                                             $post    The `admin-post.php` URL.
	 * @param string                                                             $nonce   The nonce.
	 * @param int                                                                $edition The `kompetisie` post.
	 * @return string
	 */
	private static function summaryHtml( array $summary, string $post, string $nonce, int $edition ): string {
		$lines = '';

		foreach ( $summary['lines'] as $line ) {
			$lines .= '<tr><th scope="row">' . esc_html(
				sprintf(
					/* translators: 1: how many entries, 2: the fee per entry. */
					_n( '%1$d inskrywing × %2$s', '%1$d inskrywings × %2$s', $line['count'], 'ink-core' ),
					$line['count'],
					Edition::rand( $line['fee'] )
				)
			) . '</th><td>' . esc_html( Edition::rand( $line['count'] * $line['fee'] ) ) . '</td></tr>';
		}

		$total = Edition::rand( $summary['total'] );

		return '<div class="ink-card ink-card--lg ink-mandjie-opsomming">'
			. '<h2 class="ink-heading-h3">' . esc_html__( 'Opsomming', 'ink-core' ) . '</h2>'
			. '<table><tbody>' . $lines . '</tbody><tfoot><tr><th scope="row">' . esc_html__( 'Totaal', 'ink-core' ) . '</th><td>' . esc_html( $total ) . '</td></tr></tfoot></table>'
			// The board shows Payfast's logo here; the theme has no logo file yet, so the name stands in.
			. '<div class="ink-betaal-metode"><span class="ink-lid__duur-naam">' . esc_html__( 'Betaalmetode', 'ink-core' ) . '</span> <span>Payfast</span></div>'
			. '<p class="ink-lid__hulp">' . esc_html__( 'Jy word na Payfast gestuur om veilig te betaal.', 'ink-core' ) . '</p>'
			. self::form(
				$post,
				self::ACTION_PAY,
				$nonce,
				array( 'kompetisie' => (string) $edition ),
				/* translators: %s: the total. */
				\Ink\Kernel\PaymentsGate::button( '<button type="submit" class="ink-btn ink-btn--lg ink-btn--primary ink-btn--block">' . esc_html( sprintf( __( 'Betaal %s', 'ink-core' ), $total ) ) . '</button>' )
			)
			. '<a class="ink-btn ink-btn--outline ink-btn--block" href="' . esc_url( EntryLinking::enterUrl( $edition ) ) . '">' . esc_html__( 'Skryf nog ’n inskrywing', 'ink-core' ) . '</a>'
			. '</div>';
	}

	/**
	 * A small POST form to `admin-post.php`. Pure.
	 *
	 * @param string                $post   The `admin-post.php` URL.
	 * @param string                $action The action.
	 * @param string                $nonce  The nonce.
	 * @param array<string, string> $fields Hidden fields.
	 * @param string                $button The button markup.
	 * @return string
	 */
	private static function form( string $post, string $action, string $nonce, array $fields, string $button ): string {
		$hidden = '<input type="hidden" name="action" value="' . esc_attr( $action ) . '" />'
			. '<input type="hidden" name="_wpnonce" value="' . esc_attr( $nonce ) . '" />';

		foreach ( $fields as $name => $value ) {
			$hidden .= '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" />';
		}

		return '<form class="ink-mandjie-vorm" method="post" action="' . esc_url( $post ) . '">' . $hidden . $button . '</form>';
	}

	/**
	 * The page's hero. Pure.
	 *
	 * @param string $lede The edition's name, or ''.
	 * @return string
	 */
	private static function hero( string $lede ): string {
		return '<section class="wp-block-group alignfull ink-lidmaatskap-hero ink-band ink-band--intro ink-band--flush is-layout-constrained wp-block-group-is-layout-constrained ink-mandjie-held" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)"><div class="wp-block-group alignwide ink-lidmaatskap-hero__inner">'
			. '<h1 class="ink-heading-h1-index">' . esc_html__( 'Jou inskrywingsmandjie', 'ink-core' ) . '</h1>'
			. ( '' === $lede ? '' : '<p class="ink-lidmaatskap-hero__tekst has-muted-text-color has-text-color has-lg-font-size">' . esc_html( $lede ) . '</p>' )
			. '</div></section>';
	}

	/**
	 * `admin-post`: remove one of the writer's own unpaid entries from the mandjie: the work stays as the
	 * writer's draft (owner, D64).
	 */
	public static function handleRemove(): void {
		$user_id = get_current_user_id();
		$entry   = isset( $_POST['inskrywing'] ) && is_scalar( $_POST['inskrywing'] ) ? absint( wp_unslash( $_POST['inskrywing'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified on the next line.

		$done = 0;

		if ( $user_id > 0 && check_admin_referer( self::NONCE ) ) {
			$row = Entries::find( $entry );

			if ( self::mayRemove( $row, $user_id ) && Entries::releaseToDraft( $entry ) ) {
				do_action( Entries::EVENT_REMOVED, $entry, (int) $row['kompetisie'], $user_id ); // phpcs:ignore WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention (AD-6).
				$done = $entry;
			}
		}

		// The notice only names an entry that really went; the page checks it was the viewer's own.
		wp_safe_redirect( $done > 0 ? (string) add_query_arg( self::REMOVED_ARG, $done, self::url( 'verwyder' ) ) : self::url() );
		exit;
	}

	/**
	 * Whether a writer may remove an entry: their own, and not paid. Pure.
	 *
	 * @param array<string, mixed>|null $row     The entry, or null.
	 * @param int                       $user_id The writer.
	 * @return bool
	 */
	public static function mayRemove( ?array $row, int $user_id ): bool {
		return null !== $row && $user_id > 0 && (int) $row['author'] === $user_id && ! $row['paid'];
	}

	/**
	 * `admin-post`: pay for the writer's unpaid entries in one open edition.
	 */
	public static function handlePay(): void {
		$user_id    = get_current_user_id();
		$kompetisie = isset( $_POST['kompetisie'] ) && is_scalar( $_POST['kompetisie'] ) ? absint( wp_unslash( $_POST['kompetisie'] ) ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified on the next line.

		if ( $user_id > 0 && check_admin_referer( self::NONCE ) ) {
			foreach ( self::forUser( $user_id ) as $part ) {
				if ( $part['edition']->postId !== $kompetisie ) {
					continue;
				}

				$rows = array();

				foreach ( $part['groups'] as $group ) {
					$rows = array_merge( $rows, $group['rows'] );
				}

				$url = ( new EntryPayment() )->checkout( $user_id, $part['edition'], $rows );

				if ( null !== $url ) {
					wp_safe_redirect( $url );
					exit;
				}
			}
		}

		wp_safe_redirect( self::url( 'fout' ) );
		exit;
	}

	/**
	 * The confirmation after a writer placed an entry (board SkryfBevestig), or null when the id is
	 * not the viewer's unpaid entry.
	 *
	 * @param int $post_id The entry.
	 * @return array{title:string, type:string, count:int, total:string, close:string, basket:string, write:string}|null
	 */
	public static function confirmation( int $post_id ): ?array {
		$user_id = get_current_user_id();
		$row     = Entries::find( $post_id );

		if ( null === $row || $user_id <= 0 || (int) $row['author'] !== $user_id || $row['paid'] ) {
			return null;
		}

		foreach ( self::forUser( $user_id ) as $part ) {
			if ( $part['edition']->postId !== (int) $row['kompetisie'] ) {
				continue;
			}

			$close = $part['edition']->field( 'sluitingsdatum' );

			return array(
				'title'  => (string) $row['title'],
				'type'   => (string) $row['type'],
				'count'  => $part['summary']['count'],
				'total'  => Edition::rand( $part['summary']['total'] ),
				'close'  => '' === $close ? '' : Markup::date( $close ),
				'basket' => self::url(),
				'write'  => EntryLinking::enterUrl( $part['edition']->postId ),
			);
		}

		return null;
	}
}
