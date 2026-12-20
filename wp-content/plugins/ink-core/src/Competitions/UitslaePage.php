<?php
/**
 * One competition's results: `/kompetisies/<jaar>/uitslae/` — K5 (`05-kompetisies` §14.4).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\Content\SectionHeader;
use Ink\I18n\Terms;
use Ink\Kernel\SystemPages;

defined( 'ABSPATH' ) || exit;

/**
 * The route and block `ink/kompetisies-uitslae`: the results intro and the winners under their
 * award. Mirrors {@see GalaPage}.
 *
 *  - **Route:** `^kompetisies/<jaar>/uitslae/` → the `kompetisies` Page with {@see QUERY_VAR}, so
 *    the page's sheet loads; {@see TEMPLATE} goes first in the page hierarchy, and core's canonical
 *    redirect is off for it. Flushed once per {@see VERSION}. The page is code, never `post_content`.
 *  - **404:** a year with no edition, or whose edition has not published its results.
 *  - **One edition per year:** the lookup is the same as the gala page's (the year, newest post
 *    first). A second competition in one year (the `-2` key of spec §14.4) has NO defined route and
 *    is not invented here: such a year shows its newest edition with published results.
 *
 * Layout: the canvas board KompetisieUitslae. A dark hero ("Nou bekend", the gala photos), the
 * gala speech when the editor filled it in, then "Wenners": the editor's intro and, per section
 * (the winner records' `afdeling`, e.g. Volwassenes), one card per award with its winners ranked
 * in record order (the first three on the gold podium). A migrated old results post (K6) shows as
 * it is, in its own card. Old results are never linked from elsewhere on the site.
 * "Op die webwerf" (owner, 2026-12-05): the winner records the editor marked as won with a post on
 * the website, each linked to its post when found, else listed unlinked ({@see WinnerPosts}).
 *
 * @phpstan-type WinnerRow array{name:string, url:string, entry:string, note:string, photo:array{url:string, width:int, height:int}|null}
 * @phpstan-type WinnerGroup array{award:string, winners:list<WinnerRow>, section?:string}
 *
 * @package Ink\Core
 */
final class UitslaePage {

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/kompetisies-uitslae';

	/**
	 * The theme template, without its extension.
	 *
	 * @var string
	 */
	public const TEMPLATE = 'kompetisies-uitslae';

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
	public const VERSION_OPTION = 'ink_kompetisie_uitslae_rewrite_version';

	/**
	 * Wire the route and the block. Runs on `init`.
	 */
	public function register(): void {
		add_rewrite_rule( '^' . Module::PAGE_SLUG . '/([0-9]{4})/uitslae/?$', 'index.php?pagename=' . Module::PAGE_SLUG . '&' . self::QUERY_VAR . '=$matches[1]', 'top' );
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
	 * The requested year, or 0 when this isn't a results view.
	 *
	 * @return int
	 */
	public static function requestedYear(): int {
		$year = get_query_var( self::QUERY_VAR, '' );

		return is_scalar( $year ) && 1 === preg_match( '/^\d{4}$/', (string) $year ) ? (int) $year : 0;
	}

	/**
	 * Whether this request is a results view.
	 *
	 * @return bool
	 */
	public static function isResultsView(): bool {
		return self::requestedYear() > 0 && is_page( Module::PAGE_SLUG );
	}

	/**
	 * Put the results template first.
	 *
	 * @param list<string> $templates The hierarchy.
	 * @return list<string>
	 */
	public static function templateHierarchy( array $templates ): array {
		if ( self::isResultsView() ) {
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
	 * 404 a year with no edition, or whose results are not published.
	 */
	public static function guard(): void {
		$year = self::requestedYear();

		if ( $year <= 0 || is_404() ) {
			return;
		}

		if ( null !== Data::resultsEdition( $year ) ) {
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
		return '/' . Module::PAGE_SLUG . '/' . $year . '/uitslae/';
	}

	/**
	 * The name to show for a winner, or '' when there is none (the winner is then skipped). A
	 * linked user shows the profile name; a deleted account falls back to the typed name. Pure.
	 *
	 * @param string $accountName The linked account's display name, '' when none or deleted.
	 * @param string $typedName   The free-text name.
	 * @return string
	 */
	public static function displayName( string $accountName, string $typedName ): string {
		$account = trim( $accountName );

		return '' !== $account ? $account : trim( $typedName );
	}

	/**
	 * Block render callback.
	 *
	 * @return string
	 */
	public static function render(): string {
		$year    = self::requestedYear();
		$edition = $year > 0 ? Data::resultsEdition( $year ) : null;

		if ( null === $edition ) {
			return '';
		}

		$groups = array();

		foreach ( $edition->winnersByAward() as $group ) {
			$rows = array();

			foreach ( $group['winners'] as $winner ) {
				$user    = $winner->hasUser() ? get_userdata( $winner->userId ) : false;
				$account = $user instanceof \WP_User ? (string) $user->display_name : '';
				$name    = self::displayName( $account, $winner->name );

				if ( '' === $name ) {
					continue;
				}

				$photo = null;
				$src   = $winner->hasPhoto() ? wp_get_attachment_image_src( $winner->photoId, 'thumbnail' ) : false;

				if ( is_array( $src ) && is_string( $src[0] ) ) {
					$photo = array(
						'url'    => $src[0],
						'width'  => (int) $src[1],
						'height' => (int) $src[2],
					);
				}

				$rows[] = array(
					'name'  => $name,
					'url'   => '' !== $account && $user instanceof \WP_User ? (string) get_author_posts_url( $user->ID ) : '',
					'entry' => $winner->entryTitle,
					'note'  => $winner->note,
					'photo' => $photo,
				);
			}

			if ( array() !== $rows ) {
				$groups[] = array(
					'award'   => $group['award'],
					'winners' => $rows,
					'section' => $group['winners'][0]->section,
				);
			}
		}

		$has_gala = null !== Data::galaYear( $year );

		return self::toHtml(
			$year,
			$edition->title,
			$edition->resultsIntro(),
			$groups,
			$has_gala ? GalaPage::urlFor( $year ) : '',
			home_url( '/' . Module::PAGE_SLUG . '/' ),
			$edition->resultsBody(),
			array(
				'kop'        => $edition->field( 'uitslae_toespraak_kop' ),
				'onderskrif' => $edition->field( 'uitslae_toespraak_onderskrif' ),
				'teks'       => $edition->paragraphs( 'uitslae_toespraak' ),
			),
			WinnerPosts::forEdition( $edition ),
			array(
				'inleiding' => $edition->field( 'uitslae_borge_inleiding' ),
				'name'      => $edition->sponsorNames(),
			)
		);
	}

	/**
	 * A name's initials for a winner without a photo: the first letters of its first and last
	 * words, upper case. Pure.
	 *
	 * @param string $name The name.
	 * @return string
	 */
	public static function initials( string $name ): string {
		$words = preg_split( '/\s+/u', trim( (string) preg_replace( '/\([^)]*\)/u', '', $name ) ) );
		$words = array_values( array_filter( false === $words ? array() : $words, static fn ( string $w ): bool => '' !== $w ) );

		if ( array() === $words ) {
			return '';
		}

		$first = mb_substr( $words[0], 0, 1 );
		$last  = count( $words ) > 1 ? mb_substr( $words[ count( $words ) - 1 ], 0, 1 ) : '';

		return mb_strtoupper( $first . $last );
	}

	/**
	 * The award groups under their section, sections in the order each first appears. Pure.
	 *
	 * @param list<WinnerGroup> $groups The groups.
	 * @return list<array{section:string, groups:list<WinnerGroup>}>
	 */
	public static function bySection( array $groups ): array {
		$out = array();

		foreach ( $groups as $group ) {
			$section                     = (string) ( $group['section'] ?? '' );
			$out[ $section ]['section']  = $section;
			$out[ $section ]['groups'][] = $group;
		}

		return array_values( $out );
	}

	/**
	 * The page. Pure.
	 *
	 * @param int                                                                                                             $year   The year.
	 * @param string                                                                                                          $title  The competition's name (kept for callers; the board's heading names the year).
	 * @param list<string>                                                                                                    $intro  The intro paragraphs, under "Wenners".
	 * @param list<WinnerGroup>                                                                                               $groups The winners under their award, each optionally with its section.
	 * @param string                                                                                                          $gala   The year's gala photos URL, or '' for none.
	 * @param string                                                                                                          $back   The `/kompetisies/` URL.
	 * @param string                                                                                                          $body   A migrated old results post (HTML); '' for none.
	 * @param array{kop?:string, onderskrif?:string, teks?:list<string>}                                                      $speech The gala speech; no text, no block.
	 * @param list<array{award:string, rows:list<array{rank:int, title:string, url:string, name:string, author_url:string}>}> $site The winners found on the site ({@see WinnerPosts}); none, no block.
	 * @param array{inleiding?:string, name?:list<string>}                                                                    $sponsors The sponsors thanked ("Ons borge"); no names, no block.
	 * @return string
	 */
	public static function toHtml( int $year, string $title, array $intro, array $groups, string $gala, string $back, string $body = '', array $speech = array(), array $site = array(), array $sponsors = array() ): string {
		unset( $title );

		$hero = '<section class="ink-band ink-band--dark ink-band--flush ink-band--no-border">'
			. '<div class="ink-texture ink-texture--on-ink"></div>'
			. '<div class="ink-container ink-band--step">'
			. '<a class="ink-komp-gala-fotos__terug ink-nav-link--footer" href="' . esc_url( $back ) . '">'
			. Markup::icon( '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>' )
			. esc_html( Terms::label( 'kompetisie_plural' ) ) . '</a>'
			. '<div class="ink-komp-held">'
			. '<span class="ink-komp-held__kenteken ink-pill ink-pill--tint-lg ink-pill--gold">' . Markup::icon( Markup::TROPHY ) . esc_html__( 'Nou bekend', 'ink-core' ) . '</span>'
			. '<h1 class="ink-komp-held__titel ink-heading-h1-index ink-heading--on-ink">' . esc_html(
				sprintf(
					/* translators: %d: the competition year. */
					__( 'Wenners van die INK-kompetisie %d', 'ink-core' ),
					$year
				)
			) . '</h1>'
			. '<p class="ink-komp-held__teks ink-text--on-ink">' . esc_html__( 'Geluk aan elke wenner, en aan almal wat ingeskryf het.', 'ink-core' ) . '</p>'
			. ( '' === $gala ? '' : '<div class="ink-komp-held__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $gala ) . '">'
				. esc_html(
					sprintf(
						/* translators: %d: the gala year. */
						__( 'Gala-foto’s %d', 'ink-core' ),
						$year
					)
				)
				. Markup::icon( Markup::ARROW_RIGHT, '', 'ink-btn__icon--end' ) . '</a></div>' )
			. '</div></div></section>';

		$out = $hero . self::speechHtml( $speech );

		if ( array() !== $groups || array() !== $intro ) {
			$out .= '<section class="ink-band ink-band--flush"><div class="ink-container ink-band--step"><div class="ink-uitslae-seksie">'
				. SectionHeader::html(
					array(
						'title' => __( 'Wenners', 'ink-core' ),
						'sub'   => $intro,
						'align' => 'center',
					)
				)
				. '</div></div></section>';
		}

		// A migrated old results post (K6), as it is: it holds that year's winners.
		if ( '' !== $body ) {
			$out .= '<section class="ink-band ink-band--flush"><div class="ink-container ink-band--step">'
				. '<div class="ink-card ink-card--lg ink-komp-uitslae__oud">' . wp_kses_post( $body ) . '</div>'
				. '</div></section>';
		}

		foreach ( self::bySection( $groups ) as $section ) {
			$cards = '';

			foreach ( $section['groups'] as $group ) {
				$cards .= '<div class="ink-card ink-card--lg"><h3 class="ink-heading-h3">' . esc_html( $group['award'] ) . '</h3>'
					. '<ol class="ink-rang">' . self::rows( $group['winners'] ) . '</ol></div>';
			}

			$out .= '<section class="ink-band ink-band--flush ink-band--strip"><div class="ink-container ink-band--step">'
				. '<div class="ink-uitslae-seksie">'
				. ( '' === $section['section'] ? '' : '<header class="ink-uitslae-kop"><h3 class="ink-heading-h2-sub">' . esc_html( $section['section'] ) . '</h3></header>' )
				. '<div class="ink-rang-rooster">' . $cards . '</div>'
				. '</div></div></section>';
		}

		return $out . self::siteHtml( $site ) . self::sponsorsHtml( $sponsors );
	}

	/**
	 * "Ons borge" (board KompetisieUitslae): the thank-you and the sponsors' names as chips. '' with
	 * no names. Pure.
	 *
	 * @param array{inleiding?:string, name?:list<string>} $sponsors The thank-you line and the names.
	 * @return string
	 */
	public static function sponsorsHtml( array $sponsors ): string {
		$names = $sponsors['name'] ?? array();

		if ( array() === $names ) {
			return '';
		}

		$items = '';

		foreach ( $names as $name ) {
			$items .= '<li>' . esc_html( $name ) . '</li>';
		}

		return '<section class="ink-band ink-band--flush"><div class="ink-container ink-band--step"><div class="ink-uitslae-seksie">'
			. SectionHeader::html(
				array(
					'eyebrow' => __( 'Borge', 'ink-core' ),
					'title'   => __( 'Ons borge', 'ink-core' ),
					'sub'     => trim( $sponsors['inleiding'] ?? '' ),
					'align'   => 'center',
				)
			)
			. '<ul class="ink-borge-lys">' . $items . '</ul>'
			. '</div></div></section>';
	}

	/**
	 * "Op die webwerf" (board KompetisieUitslae): per award, the winners marked as having won with a
	 * post on the website, the title linked to the post when it was found and the name to the
	 * writer. '' when no winner is marked. Pure.
	 *
	 * @param list<array{award:string, rows:list<array{rank:int, title:string, url:string, name:string, author_url:string}>}> $site {@see WinnerPosts::match()}.
	 * @return string
	 */
	public static function siteHtml( array $site ): string {
		if ( array() === $site ) {
			return '';
		}

		$cards = '';

		foreach ( $site as $group ) {
			$rows = '';

			foreach ( $group['rows'] as $row ) {
				$name = '' === $row['author_url'] ? esc_html( $row['name'] )
					: '<a class="ink-link--ink" href="' . esc_url( $row['author_url'] ) . '">' . esc_html( $row['name'] ) . '</a>';

				$title = '' === $row['url']
					? '<span class="ink-rang__titel">' . esc_html( $row['title'] ) . '</span>'
					: '<a class="ink-rang__titel ink-link--ink" href="' . esc_url( $row['url'] ) . '">' . esc_html( $row['title'] ) . '</a>';
				$named = '' === $row['title'];

				$rows .= '<li class="ink-rang__ry' . ( $row['rank'] <= 3 ? ' ink-rang__ry--podium' : '' ) . ( $named ? ' ink-rang__ry--naam' : '' ) . '">'
					. '<span class="ink-rang__nr">' . (int) $row['rank'] . '</span>'
					. '<span class="ink-rang__foto" aria-hidden="true">' . esc_html( self::initials( $row['name'] ) ) . '</span>'
					. '<span class="ink-rang__inhoud">'
					. ( $named ? '<span class="ink-rang__titel">' . $name . '</span>' : $title . '<span class="ink-rang__skrywer">' . $name . '</span>' )
					. '</span></li>';
			}

			$cards .= '<div class="ink-card ink-card--lg"><h3 class="ink-heading-h3">' . esc_html( $group['award'] ) . '</h3>'
				. '<ol class="ink-rang">' . $rows . '</ol></div>';
		}

		// Copy-debt: the board's lede ("Die uitblinkers wat regdeur die jaar op INK geplaas het. Elke werk
		// skakel na die plasing.") does not fit the owner's 2026-12-05 definition (an unmatched post is
		// listed unlinked).
		return '<section class="ink-band ink-band--flush ink-band--strip"><div class="ink-container ink-band--step">'
			. '<div class="ink-uitslae-seksie">'
			. '<header class="ink-uitslae-kop"><h3 class="ink-heading-h2-sub">' . esc_html__( 'Op die webwerf', 'ink-core' ) . '</h3>'
			. '<p class="has-muted-text-color">' . esc_html__( 'Die uitblinkers wat regdeur die jaar op INK geplaas het. Elke werk skakel na die plasing.', 'ink-core' ) . '</p></header>'
			. '<div class="ink-rang-rooster ink-rang-rooster--drie">' . $cards . '</div>'
			. '</div></div></section>';
	}

	/**
	 * The ranked winners of one award, in record order; the first three on the podium. Pure.
	 *
	 * @param list<WinnerRow> $winners The winners.
	 * @return string
	 */
	private static function rows( array $winners ): string {
		$out = '';

		foreach ( $winners as $i => $winner ) {
			$has_entry = '' !== $winner['entry'];
			$name      = '' === $winner['url'] ? esc_html( $winner['name'] )
				: '<a class="ink-link--ink" href="' . esc_url( $winner['url'] ) . '">' . esc_html( $winner['name'] ) . '</a>';
			$photo     = null !== $winner['photo']
				? '<span class="ink-rang__foto"><img class="ink-avatar ink-avatar--40" src="' . esc_url( $winner['photo']['url'] ) . '" width="40" height="40" alt="' . esc_attr( $winner['name'] ) . '" loading="lazy" /></span>'
				: '<span class="ink-rang__foto" aria-hidden="true">' . esc_html( self::initials( $winner['name'] ) ) . '</span>';

			$out .= '<li class="ink-rang__ry' . ( $i < 3 ? ' ink-rang__ry--podium' : '' ) . ( $has_entry ? '' : ' ink-rang__ry--naam' ) . '">'
				. '<span class="ink-rang__nr">' . ( $i + 1 ) . '</span>'
				. $photo
				. '<span class="ink-rang__inhoud">'
				. ( $has_entry
					? '<span class="ink-rang__titel">' . esc_html( $winner['entry'] ) . '</span><span class="ink-rang__skrywer">' . $name . '</span>'
					: '<span class="ink-rang__titel">' . $name . '</span>' )
				. ( '' === $winner['note'] ? '' : '<span class="ink-rang__nota">' . esc_html( $winner['note'] ) . '</span>' )
				. '</span></li>';
		}

		return $out;
	}

	/**
	 * The gala speech block, or '' without text. Pure.
	 *
	 * @param array{kop?:string, onderskrif?:string, teks?:list<string>} $speech The speech.
	 * @return string
	 */
	private static function speechHtml( array $speech ): string {
		$paragraphs = $speech['teks'] ?? array();

		if ( array() === $paragraphs ) {
			return '';
		}

		$text = '';

		foreach ( $paragraphs as $paragraph ) {
			$text .= '<p>' . esc_html( $paragraph ) . '</p>';
		}

		$heading = trim( $speech['kop'] ?? '' );
		$sub     = trim( $speech['onderskrif'] ?? '' );

		return '<section class="ink-band ink-band--flush"><div class="ink-container ink-band--step">'
			. '<div class="ink-uitslae-seksie">'
			. SectionHeader::html(
				array(
					'eyebrow' => __( 'Toespraak', 'ink-core' ),
					'title'   => $heading,
					'sub'     => $sub,
					'align'   => 'center',
				)
			)
			. '<div class="ink-card ink-card--lg"><div class="ink-toespraak">' . $text . '</div></div>'
			. '</div></div></section>';
	}
}
