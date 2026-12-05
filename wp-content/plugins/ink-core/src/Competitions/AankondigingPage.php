<?php
/**
 * One competition's announcement, kept for good: `/kompetisies/<jaar>/` — K8 (`05-kompetisies` §14.8).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\I18n\Terms;
use Ink\Kernel\Sast;
use Ink\Kernel\SystemPages;

defined( 'ABSPATH' ) || exit;

/**
 * The route and block `ink/kompetisies-aankondiging`. `/kompetisies/` shows only the current
 * edition, so without this page a competition's announcement would vanish when the next edition
 * replaces it. Every real edition with a description keeps its own address, with the same fields
 * the main page shows: the description, dates, categories and guidelines, the gala details and
 * the tickets, plus the editor's own sections (owner, 2026-12-05). Entries happen on the site: the
 * call to action opens Skryf with this edition chosen. Mirrors {@see UitslaePage}.
 *
 *  - **Route:** `^kompetisies/<jaar>/$` → the `kompetisies` Page with {@see QUERY_VAR}, so the
 *    page's sheet loads; {@see TEMPLATE} goes first in the page hierarchy, and core's canonical
 *    redirect is off for it. Flushed once per {@see VERSION}. The page is code, never `post_content`.
 *  - **404:** a year with no real edition, or whose edition has no description. Imported old
 *    competitions have none: their announcements stay live as the old posts and Pages (owner,
 *    2026-11-11), so nothing is duplicated and no old link breaks.
 *  - **One edition per year:** as the gala and results pages: the newest post of the year.
 *
 * Layout: the canvas board KompetisieAankondiging (dark hero, text cards beside an "Oorsig" card;
 * closed state with the "gesluit" badge and notice). "Oor die kompetisie", "Wie kan deelneem"
 * and "Reëls" are the edition's own fields (`oor`, `wie`, `reels`); a blank one does not show. The
 * rest of the board's cards (Inskrywingsfooi, Beoordeling, Pryse, Prysuitdeling, ...) are the
 * repeatable `afdelings`, each a heading and a body in a chosen form, never one parsed text blob.
 *
 * @package Ink\Core
 */
final class AankondigingPage {

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/kompetisies-aankondiging';

	/**
	 * The theme template, without its extension.
	 *
	 * @var string
	 */
	public const TEMPLATE = 'kompetisies-aankondiging';

	/**
	 * The query var carrying the year. The single source is the guard-tested list in
	 * {@see SystemPages}.
	 *
	 * @var string
	 */
	public const QUERY_VAR = SystemPages::ENDPOINT_TEMPLATES[ self::TEMPLATE ];

	/**
	 * Bump when the rewrite rule changes.
	 *
	 * @var string
	 */
	public const VERSION = '1';

	/**
	 * The option holding the {@see VERSION} already flushed.
	 *
	 * @var string
	 */
	public const VERSION_OPTION = 'ink_kompetisie_aankondiging_rewrite_version';

	/**
	 * Wire the route and the block. Runs on `init`.
	 */
	public function register(): void {
		add_rewrite_rule( '^' . Module::PAGE_SLUG . '/([0-9]{4})/?$', 'index.php?pagename=' . Module::PAGE_SLUG . '&' . self::QUERY_VAR . '=$matches[1]', 'top' );
		add_filter( 'query_vars', array( self::class, 'queryVars' ) );
		add_action( 'init', array( self::class, 'flushIfStale' ), 99 );
		add_filter( 'page_template_hierarchy', array( self::class, 'templateHierarchy' ) );
		add_filter( 'redirect_canonical', array( self::class, 'canonical' ) );
		add_action( 'template_redirect', array( self::class, 'guard' ), 1 );

		if ( function_exists( 'register_block_type' ) ) {
			register_block_type( self::BLOCK, array( 'render_callback' => array( self::class, 'render' ) ) );
		}
	}

	/**
	 * Add the year var.
	 *
	 * @param list<string> $vars The public query vars.
	 * @return list<string>
	 */
	public static function queryVars( array $vars ): array {
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * Flush the rewrite rules once per {@see VERSION}.
	 */
	public static function flushIfStale(): void {
		if ( self::VERSION === get_option( self::VERSION_OPTION ) ) {
			return;
		}

		flush_rewrite_rules( false );
		update_option( self::VERSION_OPTION, self::VERSION );
	}

	/**
	 * The requested year, or 0 when this isn't an announcement view.
	 *
	 * @return int
	 */
	public static function requestedYear(): int {
		$year = get_query_var( self::QUERY_VAR, '' );

		return is_scalar( $year ) && 1 === preg_match( '/^\d{4}$/', (string) $year ) ? (int) $year : 0;
	}

	/**
	 * Whether this request is an announcement view.
	 *
	 * @return bool
	 */
	public static function isAnnouncementView(): bool {
		return self::requestedYear() > 0 && is_page( Module::PAGE_SLUG );
	}

	/**
	 * Put the announcement template first.
	 *
	 * @param list<string> $templates The hierarchy.
	 * @return list<string>
	 */
	public static function templateHierarchy( array $templates ): array {
		if ( self::isAnnouncementView() ) {
			array_unshift( $templates, self::TEMPLATE . '.php' );
		}

		return $templates;
	}

	/**
	 * No canonical redirect to the Page itself.
	 *
	 * @param string|false $redirect The redirect core chose.
	 * @return string|false
	 */
	public static function canonical( $redirect ) {
		return self::requestedYear() > 0 ? false : $redirect;
	}

	/**
	 * 404 a year with no real edition that has a description.
	 */
	public static function guard(): void {
		$year = self::requestedYear();

		if ( $year <= 0 || is_404() ) {
			return;
		}

		if ( null !== Data::announcementEdition( $year ) ) {
			return;
		}

		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * A year's URL.
	 *
	 * @param int $year The year.
	 * @return string
	 */
	public static function urlFor( int $year ): string {
		return home_url( self::path( $year ) );
	}

	/**
	 * A year's path. Pure.
	 *
	 * @param int $year The year.
	 * @return string
	 */
	public static function path( int $year ): string {
		return '/' . Module::PAGE_SLUG . '/' . $year . '/';
	}

	/**
	 * Block render callback.
	 *
	 * @return string
	 */
	public static function render(): string {
		$year    = self::requestedYear();
		$edition = $year > 0 ? Data::announcementEdition( $year ) : null;

		if ( null === $edition ) {
			return '';
		}

		return self::toHtml(
			$edition,
			home_url( '/' . Module::PAGE_SLUG . '/' ),
			$edition->hasPublishedResults() ? UitslaePage::urlFor( $year ) : '',
			null !== Data::galaYear( $year ) ? GalaPage::urlFor( $year ) : '',
			Data::stateOf( $edition, Data::editions(), Sast::now() ),
			EntryLinking::enterUrl( $edition->postId )
		);
	}

	/**
	 * The hero text of a closed edition (board KompetisieAankondiging), from its dates; '' when it
	 * has no closing date. With the gala's number (owner, 2026-12-05) it reads as the board: "by
	 * die 10de gala"; without one, "by die gala". Pure.
	 *
	 * @param string $closed    The closing date, formatted, or ''.
	 * @param string $announced The gala date the winners were announced on, formatted, or ''.
	 * @param int    $number    The gala's number; 0 = none.
	 * @return string
	 */
	public static function closedLede( string $closed, string $announced, int $number = 0 ): string {
		if ( '' === $closed ) {
			return '';
		}

		$ordinal = Edition::ordinal( $number );

		if ( '' === $announced ) {
			/* translators: %s: the closing date. */
			$first = sprintf( __( 'Inskrywings het gesluit op %s.', 'ink-core' ), $closed );
		} elseif ( '' === $ordinal ) {
			/* translators: 1: the closing date, 2: the gala date. */
			$first = sprintf( __( 'Inskrywings het gesluit op %1$s en die wenners is by die gala op %2$s aangekondig.', 'ink-core' ), $closed, $announced );
		} else {
			/* translators: 1: the closing date, 2: the gala's ordinal, e.g. 10de, 3: the gala date. */
			$first = sprintf( __( 'Inskrywings het gesluit op %1$s en die wenners is by die %2$s gala op %3$s aangekondig.', 'ink-core' ), $closed, $ordinal, $announced );
		}

		return $first . ' ' . __( 'Lees die oorspronklike aankondiging hieronder, soos dit destyds geplaas is.', 'ink-core' );
	}

	/**
	 * The page (board KompetisieAankondiging). Pure.
	 *
	 * @param Edition           $edition The edition.
	 * @param string            $back    The `/kompetisies/` URL.
	 * @param string            $results The year's results URL, or '' when not published.
	 * @param string            $gala    The year's gala photos URL, or '' for none.
	 * @param EditionState|null $state   The edition's state; null counts as open.
	 * @param string            $enter   The Skryf URL, for an open edition's button; '' for none.
	 * @return string
	 */
	public static function toHtml( Edition $edition, string $back, string $results = '', string $gala = '', ?EditionState $state = null, string $enter = '' ): string {
		$year    = $edition->year();
		$closed  = null !== $state && ! $state->isAnnouncement();
		$uit     = $edition->field( 'uitgawe' );
		$close   = '' === $edition->field( 'sluitingsdatum' ) ? '' : Markup::date( $edition->field( 'sluitingsdatum' ) );
		$gala_on = '' === $edition->field( 'gala_datum' ) ? '' : Markup::date( $edition->field( 'gala_datum' ) );

		/* translators: %d: the competition year. */
		$badge = sprintf( __( 'Kompetisie · %d', 'ink-core' ), $year );
		$badge = $closed ? $badge . ' · ' . __( 'gesluit', 'ink-core' ) : $badge . ( '' === $uit ? '' : ' · ' . $uit );

		$lede = $closed ? self::closedLede( $close, '' === $results ? '' : $gala_on, $edition->galaNumber() ) : '';
		$lede = '' === $lede ? $edition->field( 'beskrywing' ) : $lede;

		$action = '';

		if ( $closed && '' !== $results ) {
			$action = '<a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $results ) . '">' . esc_html__( 'Sien die uitslae', 'ink-core' )
				. Markup::icon( Markup::ARROW_RIGHT, '', 'ink-btn__icon--end' ) . '</a>';
		} elseif ( EditionState::Open === $state && '' !== $enter ) {
			$action = '<a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $enter ) . '">' . esc_html__( 'Skryf nou in', 'ink-core' )
				. Markup::icon( Markup::ARROW_RIGHT, '', 'ink-btn__icon--end' ) . '</a>';
		}

		$hero = '<section class="ink-band ink-band--dark ink-band--flush ink-band--no-border">'
			. '<div class="ink-texture ink-texture--on-ink"></div>'
			. '<div class="ink-container ink-band--step">'
			. '<a class="ink-komp-gala-fotos__terug ink-nav-link--footer" href="' . esc_url( $back ) . '">'
			. Markup::icon( '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>' )
			. esc_html( Terms::label( 'kompetisie_plural' ) ) . '</a>'
			. '<div class="ink-komp-held">'
			. '<span class="ink-komp-held__kenteken ink-pill ink-pill--tint-lg ink-pill--gold">' . Markup::icon( Markup::TROPHY ) . esc_html( $badge ) . '</span>'
			. '<h1 class="ink-komp-held__titel ink-heading-h1-index ink-heading--on-ink">' . esc_html( $edition->title ) . '</h1>'
			. ( '' === $lede ? '' : '<p class="ink-komp-held__teks ink-text--on-ink">' . esc_html( $lede ) . '</p>' )
			. ( '' === $action ? '' : '<div class="ink-komp-held__aksies">' . $action . '</div>' )
			. '</div></div></section>';

		$cards = '';

		if ( $closed ) {
			$cards .= '<p class="ink-notice">' . sprintf(
				/* translators: %s: a link to the Kompetisies page. */
				esc_html__( 'Hierdie kompetisie het gesluit. Inskrywings word nie meer aanvaar nie. Kyk by %s vir die nuutste kompetisie.', 'ink-core' ),
				'<a class="ink-link--ink" href="' . esc_url( $back ) . '">' . esc_html( Terms::label( 'kompetisie_plural' ) ) . '</a>'
			) . '</p>';
		}

		// The editor's own sections. In the closed state the description has left the hero, so it
		// stands in for a blank "Oor die kompetisie".
		$about = $edition->paragraphs( 'oor' );

		if ( array() === $about && $closed && '' !== $edition->field( 'beskrywing' ) ) {
			$about = array( $edition->field( 'beskrywing' ) );
		}

		$cards .= self::card( __( 'Oor die kompetisie', 'ink-core' ), self::paras( $about ) );
		$cards .= self::card( __( 'Wie kan deelneem', 'ink-core' ), self::paras( $edition->paragraphs( 'wie' ) ) );

		$rules = '';

		foreach ( $edition->rules() as $rule ) {
			$rules .= '<li>' . esc_html( $rule ) . '</li>';
		}

		$cards .= self::card( __( 'Reëls', 'ink-core' ), '' === $rules ? '' : '<ol class="ink-komp-lys">' . $rules . '</ol>' );
		$cards .= self::sectionsHtml( $edition->sections() );

		$open = EditionState::Open === $state && '' !== $enter;

		foreach ( $edition->categories() as $category ) {
			$lines = '';

			foreach ( $category['riglyne'] as $line ) {
				$lines .= '<li>' . esc_html( $line ) . '</li>';
			}

			$cards .= self::card(
				$category['naam'],
				( '' === $category['tema'] ? '' : '<p class="ink-eyebrow ink-eyebrow--theme">' . esc_html( $category['tema'] ) . '</p>' )
				. ( '' === $category['beskrywing'] ? '' : '<p>' . esc_html( $category['beskrywing'] ) . '</p>' )
				. ( '' === $category['woordlimiet'] ? '' : '<p>' . esc_html( $category['woordlimiet'] ) . '</p>' )
				. ( '' === $lines ? '' : '<ul class="ink-komp-lys">' . $lines . '</ul>' )
				// An open edition: each category enters on Skryf with itself chosen (board KompetisieAankondigingNuut).
				. ( $open ? '<div class="ink-komp-kategorie__aksies"><a class="ink-btn ink-btn--primary" href="' . esc_url( self::withCategory( $enter, $category['slot'], $category['tipe'] ) ) . '">' . esc_html__( 'Skryf in', 'ink-core' ) . '</a></div>' : '' ),
				true
			);
		}

		$cards .= self::galaHtml( $edition );

		return '<div class="ink-kompetisies-aankondiging">' . $hero
			. '<section class="ink-band ink-band--flush">'
			. '<div class="ink-container ink-band--step">'
			. '<div class="ink-kontak-rooster">'
			. '<div class="ink-komp-pagina">' . $cards . '</div>'
			. self::overview( $edition, $closed, $close, $gala_on, $results, $gala )
			. '</div></div></section></div>';
	}

	/**
	 * The enter URL with a category chosen. Pure.
	 *
	 * @param string $enter The edition's enter URL.
	 * @param int    $slot  The category slot.
	 * @param string $type  The category's bydrae type, or ''.
	 * @return string
	 */
	private static function withCategory( string $enter, int $slot, string $type ): string {
		$args = array( 'kategorie' => $slot );

		if ( '' !== $type ) {
			$args['tipe'] = $type;
		}

		return (string) add_query_arg( $args, $enter );
	}

	/**
	 * The editor's further sections as the board's cards (owner, 2026-12-05): each its own card,
	 * or, marked `binne`, part of the card before it under a smaller heading. Pure.
	 *
	 * @param list<array{opskrif:string, vorm:string, inhoud:string, nota:string, binne:bool}> $sections {@see Edition::sections()}.
	 * @return string
	 */
	public static function sectionsHtml( array $sections ): string {
		$cards = array();

		foreach ( $sections as $section ) {
			$body = self::sectionBody( $section['vorm'], $section['inhoud'] )
				. ( '' === $section['nota'] ? '' : '<p class="has-muted-text-color has-sm-font-size">' . esc_html( $section['nota'] ) . '</p>' );

			if ( $section['binne'] && array() !== $cards ) {
				$cards[ count( $cards ) - 1 ] .= '<h3 class="ink-heading-h4">' . esc_html( $section['opskrif'] ) . '</h3>' . $body;
				continue;
			}

			$cards[] = '<h2 class="ink-heading-h3">' . esc_html( $section['opskrif'] ) . '</h2>' . $body;
		}

		$out = '';

		foreach ( $cards as $card ) {
			$out .= '<div class="ink-card ink-card--lg">' . $card . '</div>';
		}

		return $out;
	}

	/**
	 * A section's body in its form: paragraphs, a numbered or bulleted list, or a table whose rows
	 * are `Wat | Waarde` (a row without the bar is one cell across). Pure.
	 *
	 * @param string $vorm The form, one of {@see \Ink\Content\FieldSets::AFDELING_VORMS}.
	 * @param string $text The text.
	 * @return string
	 */
	public static function sectionBody( string $vorm, string $text ): string {
		if ( 'paragrawe' === $vorm ) {
			$parts = preg_split( '/\R\s*\R/u', trim( $text ) );

			return self::paras( array_values( array_filter( array_map( 'trim', false === $parts ? array() : $parts ), static fn ( string $p ): bool => '' !== $p ) ) );
		}

		$lines = preg_split( '/\R/u', trim( $text ) );
		$lines = array_values( array_filter( array_map( 'trim', false === $lines ? array() : $lines ), static fn ( string $l ): bool => '' !== $l ) );
		$items = '';

		if ( 'tabel' === $vorm ) {
			foreach ( $lines as $line ) {
				$cells  = array_map( 'trim', explode( '|', $line, 2 ) );
				$items .= isset( $cells[1] )
					? '<tr><th scope="row">' . esc_html( $cells[0] ) . '</th><td>' . esc_html( $cells[1] ) . '</td></tr>'
					: '<tr><td colspan="2">' . esc_html( $cells[0] ) . '</td></tr>';
			}

			return '' === $items ? '' : '<table class="ink-komp-tabel"><tbody>' . $items . '</tbody></table>';
		}

		foreach ( $lines as $line ) {
			$items .= '<li>' . esc_html( $line ) . '</li>';
		}

		$tag = 'genommer' === $vorm ? 'ol' : 'ul';

		return '' === $items ? '' : '<' . $tag . ' class="ink-komp-lys">' . $items . '</' . $tag . '>';
	}

	/**
	 * The "Oorsig" card beside the text: the dates and the links. Pure.
	 *
	 * @param Edition $edition The edition.
	 * @param bool    $closed  Whether it has closed.
	 * @param string  $close   The closing date, formatted, or ''.
	 * @param string  $gala_on The gala date, formatted, or ''.
	 * @param string  $results The results URL, or ''.
	 * @param string  $gala    The gala photos URL, or ''.
	 * @return string
	 */
	private static function overview( Edition $edition, bool $closed, string $close, string $gala_on, string $results, string $gala ): string {
		$facts = '';

		foreach ( array(
			array( __( 'Open', 'ink-core' ), '' === $edition->field( 'oopdatum' ) ? '' : Markup::date( $edition->field( 'oopdatum' ) ) ),
			array( $closed ? __( 'Gesluit', 'ink-core' ) : __( 'Sluit', 'ink-core' ), $close ),
			array( __( 'Prysuitdeling', 'ink-core' ), $edition->hasGala() || $closed ? $gala_on : '' ),
		) as $fact ) {
			if ( '' !== $fact[1] ) {
				$facts .= '<dt>' . esc_html( $fact[0] ) . '</dt><dd>' . esc_html( $fact[1] ) . '</dd>';
			}
		}

		$links = '';

		if ( '' !== $results ) {
			$links .= '<a class="ink-btn ink-btn--primary ink-btn--block" href="' . esc_url( $results ) . '">' . esc_html__( 'Sien die uitslae', 'ink-core' ) . '</a>';
		}

		if ( '' !== $gala ) {
			$links .= '<a class="ink-btn ink-btn--outline ink-btn--block" href="' . esc_url( $gala ) . '">'
				/* translators: %d: the gala year. */
				. esc_html( sprintf( __( 'Gala-foto’s %d', 'ink-core' ), $edition->year() ) ) . '</a>';
		}

		$note = $edition->field( 'inskrywing_nota' );

		if ( '' === $facts && '' === $links && '' === $note ) {
			return '';
		}

		return '<aside class="ink-card ink-komp-kort">'
			. '<h2 class="ink-heading-h3">' . esc_html__( 'Oorsig', 'ink-core' ) . '</h2>'
			. ( '' === $facts ? '' : '<dl class="ink-komp-feite">' . $facts . '</dl>' )
			. ( '' === $note ? '' : '<p class="has-muted-text-color has-sm-font-size">' . esc_html( $note ) . '</p>' )
			. ( '' === $links ? '' : '<div class="ink-komp-aksies">' . $links . '</div>' )
			. '</aside>';
	}

	/**
	 * Paragraphs as markup. Pure.
	 *
	 * @param list<string> $paragraphs The paragraphs.
	 * @return string
	 */
	private static function paras( array $paragraphs ): string {
		$out = '';

		foreach ( $paragraphs as $paragraph ) {
			$out .= '<p>' . esc_html( $paragraph ) . '</p>';
		}

		return $out;
	}

	/**
	 * One text card, or '' when it has no body. Pure.
	 *
	 * @param string $heading The heading (plain text).
	 * @param string $body    The body markup.
	 * @param bool   $always  Show the card even with an empty body (a category's name alone).
	 * @return string
	 */
	private static function card( string $heading, string $body, bool $always = false ): string {
		if ( '' === $body && ! $always ) {
			return '';
		}

		return '<div class="ink-card ink-card--lg"><h2 class="ink-heading-h3">' . esc_html( $heading ) . '</h2>' . $body . '</div>';
	}

	/**
	 * The gala details and tickets as a card, or '' when the edition describes no gala. Pure.
	 *
	 * @param Edition $edition The edition.
	 * @return string
	 */
	private static function galaHtml( Edition $edition ): string {
		if ( ! $edition->hasGala() ) {
			return '';
		}

		$rows = '';

		foreach ( array(
			array( __( 'Datum', 'ink-core' ), '' === $edition->field( 'gala_datum' ) ? '' : Markup::date( $edition->field( 'gala_datum' ) ) ),
			array( __( 'Deure open', 'ink-core' ), $edition->field( 'gala_deure' ) ),
			array( __( 'Plek', 'ink-core' ), $edition->field( 'gala_plek' ) ),
			array( __( 'Drag', 'ink-core' ), $edition->field( 'gala_drag' ) ),
		) as $row ) {
			if ( '' !== $row[1] ) {
				$rows .= '<dt>' . esc_html( $row[0] ) . '</dt><dd>' . esc_html( $row[1] ) . '</dd>';
			}
		}

		$programme = '';

		foreach ( $edition->programme() as $line ) {
			$programme .= '<li>' . esc_html( $line ) . '</li>';
		}

		$tickets = '';

		foreach ( $edition->tickets() as $ticket ) {
			$tickets .= '<li>' . esc_html( trim( $ticket['label'] . ' ' . $ticket['price'] ) ) . '</li>';
		}

		return self::card(
			$edition->field( 'gala_naam' ),
			( '' === $edition->field( 'gala_beskrywing' ) ? '' : '<p>' . esc_html( $edition->field( 'gala_beskrywing' ) ) . '</p>' )
			. ( '' === $rows ? '' : '<dl class="ink-komp-feite">' . $rows . '</dl>' )
			. ( '' === $programme ? '' : '<h3 class="ink-heading-h4">' . esc_html__( 'Program', 'ink-core' ) . '</h3><ol class="ink-komp-lys">' . $programme . '</ol>' )
			. ( '' === $tickets ? '' : '<h3 class="ink-heading-h4">' . esc_html__( 'Kaartjies', 'ink-core' ) . '</h3><ul class="ink-komp-lys">' . $tickets . '</ul>' ),
			true
		);
	}
}
