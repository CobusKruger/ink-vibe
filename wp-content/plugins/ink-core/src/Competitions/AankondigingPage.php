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
 * Layout: an announced or open competition follows the canvas board KompetisieAankondigingNuut
 * (owner, 2026-12-05: dark hero with the "nou oop" pill, closing-date pill and entry buttons,
 * the category grid, text cards beside an "Oorsig" card, "Vorige kompetisies"). A closed one keeps
 * the older board KompetisieAankondiging (dark hero, text cards beside an "Oorsig" card; the
 * "gesluit" badge and notice). "Oor die kompetisie", "Wie kan deelneem"
 * and "Reëls" are the edition's own fields (`oor`, `wie`, `reels`); a blank one does not show. The
 * rest of the board's cards (Inskrywingsfooi, Beoordeling, Pryse, Prysuitdeling, ...) are the
 * repeatable `afdelings`, each a heading and a body in a chosen form, never one parsed text blob.
 *
 * @phpstan-type Previous array{year:int, results:string, gala:string}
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
			EntryLinking::enterUrl( $edition->postId ),
			self::previousYear( Data::editions(), $year )
		);
	}

	/**
	 * The newest earlier year with published results, for the "Vorige kompetisies" card (board
	 * KompetisieAankondigingNuut). Pure apart from the gala lookup.
	 *
	 * @param list<Edition> $editions The editions.
	 * @param int           $year     This page's year.
	 * @return Previous|null
	 */
	public static function previousYear( array $editions, int $year ): ?array {
		$best = 0;

		foreach ( $editions as $edition ) {
			if ( $edition->isDefault() || $edition->year() >= $year || $edition->year() <= $best || ! $edition->hasPublishedResults() ) {
				continue;
			}

			$best = $edition->year();
		}

		if ( $best <= 0 ) {
			return null;
		}

		return array(
			'year'    => $best,
			'results' => UitslaePage::urlFor( $best ),
			'gala'    => null !== Data::galaYear( $best ) ? GalaPage::urlFor( $best ) : '',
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
	 * The page. A competition still announced or open follows the board KompetisieAankondigingNuut
	 * (owner, 2026-12-05); a closed one keeps the old board KompetisieAankondiging. Pure.
	 *
	 * @param Edition           $edition  The edition.
	 * @param string            $back     The `/kompetisies/` URL.
	 * @param string            $results  The year's results URL, or '' when not published.
	 * @param string            $gala     The year's gala photos URL, or '' for none.
	 * @param EditionState|null $state    The edition's state; null counts as open.
	 * @param string            $enter    The Skryf URL, for an open edition's button; '' for none.
	 * @param Previous|null     $previous The earlier year the "Vorige kompetisies" card links to.
	 * @return string
	 */
	public static function toHtml( Edition $edition, string $back, string $results = '', string $gala = '', ?EditionState $state = null, string $enter = '', ?array $previous = null ): string {
		if ( null !== $state && ! $state->isAnnouncement() ) {
			return self::closedHtml( $edition, $back, $results, $gala, $state, $enter );
		}

		return self::openHtml( $edition, $back, $state, $enter, $previous );
	}

	/**
	 * The open (or announced) competition's page (board KompetisieAankondigingNuut): dark hero with
	 * the "nou oop" pill, the closing date and the entry buttons; the category grid; the editor's
	 * text cards beside the "Oorsig" card. Pure.
	 *
	 * @param Edition           $edition  The edition.
	 * @param string            $back     The `/kompetisies/` URL.
	 * @param EditionState|null $state    The edition's state; null counts as open.
	 * @param string            $enter    The Skryf URL; '' for none.
	 * @param Previous|null     $previous The earlier year the "Vorige kompetisies" card links to.
	 * @return string
	 */
	private static function openHtml( Edition $edition, string $back, ?EditionState $state, string $enter, ?array $previous ): string {
		$year    = $edition->year();
		$open    = EditionState::Open === $state && '' !== $enter;
		$close   = '' === $edition->field( 'sluitingsdatum' ) ? '' : Markup::date( $edition->field( 'sluitingsdatum' ) );
		$uit     = $edition->field( 'uitgawe' );
		$rules   = $edition->rules();
		$pills   = '';
		$actions = '';

		if ( EditionState::Open === $state ) {
			$badge = __( 'Inskrywings nou oop', 'ink-core' );
		} else {
			/* translators: %d: the competition year. */
			$badge = sprintf( __( 'Kompetisie · %d', 'ink-core' ), $year ) . ( '' === $uit ? '' : ' · ' . $uit );
		}

		if ( '' !== $close ) {
			/* translators: %s: the closing date. */
			$pills .= '<span class="ink-pill ink-pill--caps-silwer">' . esc_html( sprintf( __( 'Sluit %s', 'ink-core' ), $close ) ) . '</span>';
		}

		if ( $open ) {
			$actions .= '<a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $enter ) . '">' . esc_html__( 'Skryf in', 'ink-core' )
				. Markup::icon( Markup::ARROW_RIGHT, '', 'ink-btn__icon--end' ) . '</a>';
		}

		if ( array() !== $rules ) {
			$actions .= '<a class="ink-btn ink-btn--lg ink-btn--outline" href="#riglyne">' . esc_html__( 'Lees die reëls', 'ink-core' ) . '</a>';
		}

		$lede = $edition->field( 'beskrywing' );

		$hero = '<section class="ink-band ink-band--dark ink-band--flush ink-band--no-border">'
			. '<div class="ink-texture ink-texture--on-ink"></div>'
			. '<div class="ink-container ink-band--step">'
			. '<div class="ink-komp-held">'
			. '<span class="ink-komp-held__kenteken ink-pill ink-pill--tint-lg ink-pill--gold">' . Markup::icon( Markup::TROPHY ) . '<span>' . esc_html( $badge ) . '</span></span>'
			. '<h1 class="ink-komp-held__titel ink-heading-h1-index ink-heading--on-ink">' . esc_html( $edition->title ) . '</h1>'
			. ( '' === $lede ? '' : '<p class="ink-komp-held__teks ink-text--on-ink">' . esc_html( $lede ) . '</p>' )
			. ( '' === $pills ? '' : '<div class="ink-komp-spelde">' . $pills . '</div>' )
			. ( '' === $actions ? '' : '<div class="ink-komp-held__aksies">' . $actions . '</div>' )
			. '</div></div></section>';

		$grid = self::categoryGrid( $edition, $open ? $enter : '' );

		// The editor's own sections, in the board's order: about, who, rules, then the free sections.
		$cards  = self::card( __( 'Oor die kompetisie', 'ink-core' ), self::paras( $edition->paragraphs( 'oor' ) ) );
		$cards .= self::card( __( 'Wie kan deelneem', 'ink-core' ), self::paras( $edition->paragraphs( 'wie' ) ) );

		$items = '';

		foreach ( $rules as $rule ) {
			$items .= '<li>' . esc_html( $rule ) . '</li>';
		}

		$cards .= '' === $items ? '' : '<div class="ink-card ink-card--lg" id="riglyne"><h2 class="ink-heading-h3">' . esc_html__( 'Reëls', 'ink-core' ) . '</h2><ol class="ink-komp-lys">' . $items . '</ol></div>';
		$cards .= self::sectionsHtml( $edition->sections() );
		$cards .= self::galaHtml( $edition );
		$cards .= self::previousHtml( $back, $previous );

		return '<div class="ink-kompetisies-aankondiging">' . $hero . $grid
			. '<section class="ink-band ink-band--strip ink-band--flush">'
			. '<div class="ink-container ink-band--step">'
			. '<div class="ink-kontak-rooster">'
			. '<div class="ink-komp-pagina">' . $cards . '</div>'
			. self::openOverview( $edition, $state, $close, $open ? $enter : '' )
			. '</div></div></section></div>';
	}

	/**
	 * The category grid (board KompetisieAankondigingNuut): an eyebrow and heading, then one card
	 * per category with its icon, theme, text, limit and Skryf-in button. '' without categories.
	 * Pure.
	 *
	 * @param Edition $edition The edition.
	 * @param string  $enter   The edition's Skryf URL, '' when it cannot be entered.
	 * @return string
	 */
	private static function categoryGrid( Edition $edition, string $enter ): string {
		$categories = $edition->categories();

		if ( array() === $categories ) {
			return '';
		}

		$cards = '';

		foreach ( $categories as $category ) {
			$lines = '';

			foreach ( $category['riglyne'] as $line ) {
				$lines .= '<li>' . esc_html( $line ) . '</li>';
			}

			$cards .= '<div class="ink-card ink-card--lg ink-komp-kategorie">'
				. '<span class="ink-komp-kategorie__ikoon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'
				. ( Categories::ICONS[ $category['ikoon'] ] ?? Markup::FEATHER ) . '</svg></span>'
				. '<h3 class="ink-heading-h3">' . esc_html( $category['naam'] ) . '</h3>'
				. ( '' === $category['tema'] ? '' : '<p class="ink-eyebrow ink-eyebrow--muted">' . esc_html( $category['tema'] ) . '</p>' )
				. ( '' === $category['beskrywing'] ? '' : '<p class="has-muted-text-color has-sm-font-size">' . esc_html( $category['beskrywing'] ) . '</p>' )
				. ( '' === $category['woordlimiet'] ? '' : '<p class="has-sm-font-size"><strong>' . esc_html( $category['woordlimiet'] ) . '</strong></p>' )
				. ( '' === $lines ? '' : '<ul class="ink-komp-lys">' . $lines . '</ul>' )
				. ( '' === $enter ? '' : '<div class="ink-komp-kategorie__aksies"><a class="ink-btn ink-btn--primary" href="' . esc_url( self::withCategory( $enter, $category['slot'], $category['tipe'] ) ) . '">' . esc_html__( 'Skryf in', 'ink-core' ) . '</a></div>' )
				. '</div>';
		}

		return '<section class="ink-band ink-band--flush"><div class="ink-container ink-band--step"><div class="ink-uitslae-seksie">'
			. '<header class="ink-uitslae-kop"><p class="ink-eyebrow">' . esc_html__( 'Kategorieë', 'ink-core' ) . '</p>'
			. '<h2 class="ink-heading-h2-section">' . esc_html( self::categoryHeading( count( $categories ) ) ) . '</h2></header>'
			. '<div class="ink-komp-drie">' . $cards . '</div>'
			. '</div></div></section>';
	}

	/**
	 * The grid's heading: the category count in words and "geleenthede" (board: "Drie geleenthede").
	 * Pure.
	 *
	 * @param int $count How many categories (1 to {@see \Ink\Content\FieldSets::KOMPETISIE_SLOTS}).
	 * @return string
	 */
	public static function categoryHeading( int $count ): string {
		if ( 1 === $count ) {
			return __( 'Een geleentheid', 'ink-core' );
		}

		if ( 2 === $count ) {
			return __( 'Twee geleenthede', 'ink-core' );
		}

		return __( 'Drie geleenthede', 'ink-core' );
	}

	/**
	 * The "Vorige kompetisies" card: links to the last results and gala photos, and to every year.
	 * Pure.
	 *
	 * @param string                                            $back     The `/kompetisies/` URL.
	 * @param array{year:int, results:string, gala:string}|null $previous The earlier year, or null.
	 * @return string
	 */
	private static function previousHtml( string $back, ?array $previous ): string {
		$links = '';

		if ( null !== $previous ) {
			/* translators: %d: a competition year. */
			$links .= '<a class="ink-btn ink-btn--outline" href="' . esc_url( $previous['results'] ) . '">' . esc_html( sprintf( __( 'Uitslae %d', 'ink-core' ), $previous['year'] ) ) . '</a>';

			if ( '' !== $previous['gala'] ) {
				/* translators: %d: a gala year. */
				$links .= '<a class="ink-btn ink-btn--outline" href="' . esc_url( $previous['gala'] ) . '">' . esc_html( sprintf( __( 'Gala-foto’s %d', 'ink-core' ), $previous['year'] ) ) . '</a>';
			}
		}

		$links .= '<a class="ink-btn ink-btn--ghost" href="' . esc_url( $back ) . '">' . esc_html__( 'Al die jare', 'ink-core' ) . '</a>';

		return '<div class="ink-card ink-card--lg"><h2 class="ink-heading-h3">' . esc_html__( 'Vorige kompetisies', 'ink-core' ) . '</h2>'
			. '<p>' . esc_html__( 'Lees wie in die vorige jare gewen het en kyk na die foto’s van die gala-aande.', 'ink-core' ) . '</p>'
			. '<div class="ink-komp-aksies ink-komp-aksies--ry">' . $links . '</div></div>';
	}

	/**
	 * The "Oorsig" card of the open page (board KompetisieAankondigingNuut): closing date, fee and
	 * categories, and the Skryf-in button. Pure.
	 *
	 * @param Edition           $edition The edition.
	 * @param EditionState|null $state   The edition's state.
	 * @param string            $close   The closing date, formatted, or ''.
	 * @param string            $enter   The Skryf URL, '' for no button.
	 * @return string
	 */
	private static function openOverview( Edition $edition, ?EditionState $state, string $close, string $enter ): string {
		$fee   = $edition->entryFee();
		$names = array();

		foreach ( $edition->categories() as $category ) {
			$names[] = $category['naam'];
		}

		$rows = array(
			array( __( 'Open', 'ink-core' ), EditionState::Announced === $state && '' !== $edition->field( 'oopdatum' ) ? Markup::date( $edition->field( 'oopdatum' ) ) : '' ),
			array( __( 'Sluit', 'ink-core' ), $close ),
			/* translators: %s: the entry fee, e.g. R40. */
			array( __( 'Fooi', 'ink-core' ), $fee > 0 ? sprintf( __( '%s per inskrywing', 'ink-core' ), Edition::rand( $fee ) ) : '' ),
			array( __( 'Afdelings', 'ink-core' ), implode( ', ', $names ) ),
		);
		$facts = '';

		foreach ( $rows as $row ) {
			if ( '' !== $row[1] ) {
				$facts .= '<dt>' . esc_html( $row[0] ) . '</dt><dd>' . esc_html( $row[1] ) . '</dd>';
			}
		}

		$note = $edition->field( 'inskrywing_nota' );

		if ( '' === $facts && '' === $note && '' === $enter ) {
			return '';
		}

		return '<aside class="ink-card ink-komp-kort">'
			. '<h2 class="ink-heading-h3">' . esc_html__( 'Oorsig', 'ink-core' ) . '</h2>'
			. ( '' === $facts ? '' : '<dl class="ink-komp-feite">' . $facts . '</dl>' )
			. ( '' === $note ? '' : '<p class="has-muted-text-color has-sm-font-size">' . esc_html( $note ) . '</p>' )
			. ( '' === $enter ? '' : '<div class="ink-komp-aksies"><a class="ink-btn ink-btn--primary ink-btn--block" href="' . esc_url( $enter ) . '">' . esc_html__( 'Skryf in', 'ink-core' ) . '</a></div>' )
			. '</aside>';
	}

	/**
	 * The closed competition's page (board KompetisieAankondiging, kept for closed and old
	 * editions). Pure.
	 *
	 * @param Edition           $edition The edition.
	 * @param string            $back    The `/kompetisies/` URL.
	 * @param string            $results The year's results URL, or '' when not published.
	 * @param string            $gala    The year's gala photos URL, or '' for none.
	 * @param EditionState|null $state   The edition's state.
	 * @param string            $enter   The Skryf URL; unused once closed.
	 * @return string
	 */
	private static function closedHtml( Edition $edition, string $back, string $results, string $gala, ?EditionState $state, string $enter ): string {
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
