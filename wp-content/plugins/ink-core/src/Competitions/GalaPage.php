<?php
/**
 * All of one year's gala photos: `/kompetisies/gala/<jaar>/` (owner ruling 2026-11-02).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

use Ink\I18n\Terms;
use Ink\Kernel\ArchiveRender;
use Ink\Kernel\SystemPages;

defined( 'ABSPATH' ) || exit;

/**
 * The route and block `ink/kompetisies-gala-fotos` behind each year's "Sien alles" link.
 *
 * APPROVED ADDITION (owner, 2026-11-02, `owner-rulings.md` "Gala photos"); layout from the canvas
 * boards KompetisieGala and KompetisieGalaLightbox: a dark hero, then the photos in the editor's
 * sections (`gala_afdelings`, e.g. Rooi tapyt) in a dense grid. Each photo opens the lightbox
 * (`gala-lightbox.js`: counter, arrows, Esc, focus trap, "Deel foto") and has a deep link
 * `?bladsy=N#foto-M`. Layout lives in `kompetisies.css`, the lightbox in `primitives.css`.
 *
 *  - **Route:** `^kompetisies/gala/<jaar>/` → the `kompetisies` Page with {@see QUERY_VAR}, so
 *    the page's sheet and script load; {@see TEMPLATE} goes first in the page hierarchy, and
 *    core's canonical redirect is off for it. Flushed once per {@see VERSION}.
 *  - **404:** a year with no published gala photos, or a page beyond the last.
 *  - **Batches:** {@see PER_PAGE} photos per `?bladsy=N`. Without JavaScript the pager's real
 *    links reach every photo; `kompetisies.js` loads the next batch as the reader nears the
 *    end, from the same URLs. Images are lazy, and `ink-photo`'s fixed 3 / 2 box means a
 *    loading image moves nothing.
 *
 * @package Ink\Core
 */
final class GalaPage {

	/**
	 * The block name.
	 *
	 * @var string
	 */
	public const BLOCK = 'ink/kompetisies-gala-fotos';

	/**
	 * The theme template, without its extension.
	 *
	 * @var string
	 */
	public const TEMPLATE = 'kompetisies-gala';

	/**
	 * The query var carrying the year. The single source is the guard-tested list in
	 * {@see SystemPages}.
	 *
	 * @var string
	 */
	public const QUERY_VAR = SystemPages::ENDPOINT_TEMPLATES[ self::TEMPLATE ];

	/**
	 * The page-number query var (`?bladsy=2`).
	 *
	 * @var string
	 */
	public const PAGED_VAR = 'bladsy';

	/**
	 * Photos per batch.
	 *
	 * @var int
	 */
	public const PER_PAGE = 24;

	/**
	 * Bump when the rewrite rule changes.
	 *
	 * @var string
	 */
	public const VERSION = '2';

	/**
	 * The option holding the {@see VERSION} already flushed.
	 *
	 * @var string
	 */
	public const VERSION_OPTION = 'ink_gala_fotos_rewrite_version';

	/**
	 * Wire the route and the block. Runs on `init`.
	 */
	public function register(): void {
		add_rewrite_rule( '^' . Module::PAGE_SLUG . '/gala/([0-9]{4})/?$', 'index.php?pagename=' . Module::PAGE_SLUG . '&' . self::QUERY_VAR . '=$matches[1]', 'top' );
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
	 * The requested year, or 0 when this isn't a gala view.
	 *
	 * @return int
	 */
	public static function requestedYear(): int {
		$year = get_query_var( self::QUERY_VAR, '' );

		return is_scalar( $year ) && 1 === preg_match( '/^\d{4}$/', (string) $year ) ? (int) $year : 0;
	}

	/**
	 * Whether this request is a gala view.
	 *
	 * @return bool
	 */
	public static function isGalaView(): bool {
		return self::requestedYear() > 0 && is_page( Module::PAGE_SLUG );
	}

	/**
	 * Put the gala template first.
	 *
	 * @param list<string> $templates The hierarchy.
	 * @return list<string>
	 */
	public static function templateHierarchy( array $templates ): array {
		if ( self::isGalaView() ) {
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
	 * 404 a year without photos, or a page past the last.
	 */
	public static function guard(): void {
		$year = self::requestedYear();

		if ( $year <= 0 || is_404() ) {
			return;
		}

		$gala = Data::galaYear( $year );

		if ( null !== $gala && self::requestedPage() <= self::pageCount( count( $gala->photoIds ) ) ) {
			return;
		}

		global $wp_query;

		$wp_query->set_404();
		status_header( 404 );
		nocache_headers();
	}

	/**
	 * The requested page, at least 1.
	 *
	 * @return int
	 */
	public static function requestedPage(): int {
		return max( 1, ArchiveRender::requestInt( self::PAGED_VAR, 1 ) );
	}

	/**
	 * How many pages a count of photos fills. Pure.
	 *
	 * @param int $photos The photo count.
	 * @return int
	 */
	public static function pageCount( int $photos ): int {
		return max( 1, (int) ceil( $photos / self::PER_PAGE ) );
	}

	/**
	 * The photos on one page, in gallery order. Pure.
	 *
	 * @param list<int> $ids   Every photo.
	 * @param int       $paged The page.
	 * @return list<int>
	 */
	public static function pageIds( array $ids, int $paged ): array {
		return array_values( array_slice( $ids, ( max( 1, $paged ) - 1 ) * self::PER_PAGE, self::PER_PAGE ) );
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
		return '/' . Module::PAGE_SLUG . '/gala/' . $year . '/';
	}

	/**
	 * Block render callback.
	 *
	 * @return string
	 */
	public static function render(): string {
		$year = self::requestedYear();
		$gala = $year > 0 ? Data::galaYear( $year ) : null;

		if ( null === $gala ) {
			return '';
		}

		$paged    = self::requestedPage();
		$sections = null !== $gala->edition ? $gala->edition->galaSections() : array();
		$first    = ( $paged - 1 ) * self::PER_PAGE;
		$photos   = array();

		foreach ( self::pageIds( $gala->photoIds, $paged ) as $i => $id ) {
			$position = $first + $i + 1;
			$caption  = (string) wp_get_attachment_caption( $id );
			$src      = wp_get_attachment_image_src( $id, 'medium_large' );
			$common   = array(
				'caption'  => $caption,
				'position' => $position,
				'section'  => Edition::sectionAt( $sections, $position ),
				'link'     => self::photoUrl( self::urlFor( $year ), $position ),
			);

			if ( is_array( $src ) && is_string( $src[0] ) ) {
				$large    = wp_get_attachment_image_src( $id, 'large' );
				$photos[] = $common + array(
					'url'    => $src[0],
					'width'  => (int) $src[1],
					'height' => (int) $src[2],
					'large'  => is_array( $large ) && is_string( $large[0] ) ? $large[0] : $src[0],
					'full'   => (string) wp_get_attachment_url( $id ),
					'video'  => false,
				);
				continue;
			}

			// The old Fotos Pages also hold a few clips (2025: two); they stay reachable.
			$url = wp_get_attachment_url( $id );

			if ( is_string( $url ) && str_starts_with( (string) get_post_mime_type( $id ), 'video/' ) ) {
				$photos[] = $common + array(
					'url'    => $url,
					'width'  => 0,
					'height' => 0,
					'video'  => true,
				);
			}
		}

		$date = null !== $gala->edition ? $gala->edition->field( 'gala_datum' ) : '';

		return self::toHtml(
			$year,
			$photos,
			ArchiveRender::pagination( $paged, self::pageCount( count( $gala->photoIds ) ), 'ink-komp-gala-fotos', self::PAGED_VAR ),
			home_url( '/' . Module::PAGE_SLUG . '/' ),
			null !== $gala->edition && $gala->edition->hasPublishedResults() ? UitslaePage::urlFor( $year ) : '',
			'' === $date ? '' : Markup::date( $date ),
			count( $gala->photoIds ),
			null !== $gala->edition ? $gala->edition->galaNumber() : 0
		);
	}

	/**
	 * The deep link to one photo: its page of the gallery and its anchor (board
	 * KompetisieGalaLightbox: "Die skakel wys na hierdie foto in die galery"). Pure.
	 *
	 * @param string $base     The year's URL.
	 * @param int    $position The photo's 1-based position in the gallery.
	 * @return string
	 */
	public static function photoUrl( string $base, int $position ): string {
		$page = self::pageCount( max( 1, $position ) );

		return $base . ( $page > 1 ? '?' . self::PAGED_VAR . '=' . $page : '' ) . '#' . self::anchor( $position );
	}

	/**
	 * A photo's anchor id. Pure.
	 *
	 * @param int $position The photo's 1-based position.
	 * @return string
	 */
	public static function anchor( int $position ): string {
		return 'foto-' . $position;
	}

	/**
	 * A tile's size modifier in the board's dense grid: the first photo of a section of five or
	 * more is large, a portrait photo is tall, the rest one cell. Pure.
	 *
	 * @param int $index       The photo's index within its section on this page.
	 * @param int $sectionSize How many photos that section has on this page.
	 * @param int $width       The image width, 0 when unknown.
	 * @param int $height      The image height, 0 when unknown.
	 * @return string The modifier class, or ''.
	 */
	public static function tileClass( int $index, int $sectionSize, int $width, int $height ): string {
		if ( 0 === $index && $sectionSize >= 5 ) {
			return 'ink-gala-foto--groot';
		}

		return $width > 0 && $height > $width * 1.2 ? 'ink-gala-foto--hoog' : '';
	}

	/**
	 * This page's photos in runs of the same section, in order. Pure.
	 *
	 * @param list<array<string, mixed>> $photos The photos.
	 * @return list<array{section:string, photos:list<array<string, mixed>>}>
	 */
	public static function groupBySection( array $photos ): array {
		$groups = array();
		$last   = null;

		foreach ( $photos as $photo ) {
			$section = (string) ( $photo['section'] ?? '' );

			if ( null === $last || $groups[ $last ]['section'] !== $section ) {
				$groups[] = array(
					'section' => $section,
					'photos'  => array(),
				);
				$last     = count( $groups ) - 1;
			}

			$groups[ $last ]['photos'][] = $photo;
		}

		return $groups;
	}

	/**
	 * The lightbox's words, for `gala-lightbox.js`. Board copy, except the two arrow labels
	 * (copy-debt: the board draws ‹ › with no words). Pure.
	 *
	 * @return array<string, string>
	 */
	public static function lightboxLabels(): array {
		return array(
			'toe'       => __( 'Maak toe', 'ink-core' ),
			'vorige'    => __( 'Vorige foto', 'ink-core' ),
			'volgende'  => __( 'Volgende foto', 'ink-core' ),
			'deel'      => __( 'Deel foto', 'ink-core' ),
			'kopieer'   => __( 'Kopieer skakel', 'ink-core' ),
			'gekopieer' => __( 'Skakel gekopieer', 'ink-core' ),
			'aflaai'    => __( 'Laai foto af', 'ink-core' ),
			/* translators: 1: the photo's number, 2: how many photos. */
			'dialoog'   => __( 'Foto %1$d van %2$d', 'ink-core' ),
		);
	}

	/**
	 * The page. Pure.
	 *
	 * @param int                        $year    The year.
	 * @param list<array<string, mixed>> $photos  This page's photos and clips: url, width, height, caption, and optionally
	 *                                            video, position, section, link (deep link), large and full (image URLs).
	 * @param string                     $pager   The pager links, or ''.
	 * @param string                     $back    The `/kompetisies/` URL.
	 * @param string                     $results The year's results URL (K5), or '' when not published.
	 * @param string                     $date    The gala's date, formatted, for the eyebrow; '' shows the year.
	 * @param int                        $total   How many photos the gallery has, for the lightbox counter; 0 = this page's.
	 * @param int                        $number  The gala's number (the 11 of "die 11de Gala-aand"); 0 = none.
	 * @return string
	 */
	public static function toHtml( int $year, array $photos, string $pager, string $back, string $results = '', string $date = '', int $total = 0, int $number = 0 ): string {
		$sections = '';

		foreach ( self::groupBySection( $photos ) as $group ) {
			$tiles = '';
			$size  = count( $group['photos'] );

			foreach ( $group['photos'] as $i => $photo ) {
				$tiles .= self::tile( $photo, $i, $size );
			}

			$sections .= '<div class="ink-gala-afdeling" data-ink-afdeling="' . esc_attr( $group['section'] ) . '">'
				. ( '' === $group['section'] ? '' : '<h2 class="ink-heading-h2-sub">' . esc_html( $group['section'] ) . '</h2>' )
				. '<div class="ink-gala-galery">' . $tiles . '</div>'
				. '</div>';
		}

		$labels = json_encode( self::lightboxLabels(), JSON_UNESCAPED_UNICODE );

		return '<section class="ink-band ink-band--dark ink-band--flush ink-band--no-border" data-audit-id="gala-hero">'
			. '<div class="ink-texture ink-texture--on-ink"></div>'
			. '<div class="ink-container ink-band--step">'
			. '<a class="ink-komp-gala-fotos__terug ink-nav-link--footer" href="' . esc_url( $back ) . '">'
			. Markup::icon( '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>' )
			. esc_html( Terms::label( 'kompetisie_plural' ) ) . '</a>'
			. '<p class="ink-komp-gala-fotos__jaar ink-eyebrow ink-eyebrow--card">' . esc_html( '' === $date ? (string) $year : $date ) . '</p>'
			. '<h1 class="ink-komp-gala-fotos__titel ink-heading-h1-index ink-heading--on-ink">' . esc_html( self::title( $year, $number ) ) . '</h1>'
			. ( '' === $results ? '' : '<div class="ink-komp-held__aksies"><a class="ink-btn ink-btn--lg ink-btn--primary" href="' . esc_url( $results ) . '">'
				. esc_html__( 'Klik hier om al die wenners te sien', 'ink-core' )
				. Markup::icon( Markup::ARROW_RIGHT, '', 'ink-btn__icon--end' )
				. '</a></div>' )
			. '</div></section>'
			. '<section class="ink-band ink-band--step" data-audit-id="gala-fotos">'
			. '<div class="ink-container">'
			. '<div class="ink-gala-afdelings" data-ink-gala-fotos data-ink-totaal="' . max( $total, count( $photos ) ) . '"'
			. ' data-ink-lb="' . esc_attr( false === $labels ? '{}' : $labels ) . '">' . $sections . '</div>'
			. $pager
			. '</div></section>';
	}

	/**
	 * The page's heading (board KompetisieGala): "Foto’s van die 11de Gala-aand" from the edition's
	 * gala number (owner, 2026-12-05). Without a number the title that names the year stays, so the
	 * heading never reads "die Gala-aand" with nothing to tell the years apart. Pure.
	 *
	 * @param int $year   The gala year.
	 * @param int $number The gala's number; 0 = none.
	 * @return string
	 */
	public static function title( int $year, int $number ): string {
		$ordinal = Edition::ordinal( $number );

		if ( '' === $ordinal ) {
			/* translators: %d: the gala year. */
			return sprintf( __( 'Ink se Prestige Gala-aand %d', 'ink-core' ), $year );
		}

		/* translators: %s: the gala's ordinal in digits, e.g. 11de. */
		return sprintf( __( 'Foto’s van die %s Gala-aand', 'ink-core' ), $ordinal );
	}

	/**
	 * One tile: a photo opens the lightbox (without JS, the large image itself); a clip plays in place. Pure.
	 *
	 * @param array<string, mixed> $photo The photo.
	 * @param int                  $index Its index in its section run.
	 * @param int                  $size  The run's length.
	 * @return string
	 */
	private static function tile( array $photo, int $index, int $size ): string {
		$width    = (int) $photo['width'];
		$height   = (int) $photo['height'];
		$position = (int) ( $photo['position'] ?? 0 );
		$caption  = (string) $photo['caption'];

		if ( ! empty( $photo['video'] ) ) {
			return '<div class="ink-gala-foto ink-gala-foto--clip"' . ( $position > 0 ? ' id="' . self::anchor( $position ) . '"' : '' ) . '>'
				. '<video class="ink-photo" src="' . esc_url( (string) $photo['url'] ) . '" controls preload="none" playsinline></video></div>';
		}

		$modifier = self::tileClass( $index, $size, $width, $height );
		$large    = (string) ( $photo['large'] ?? $photo['url'] );
		$size_att = $width > 0 && $height > 0 ? ' width="' . $width . '" height="' . $height . '"' : '';

		return '<a class="ink-gala-foto' . ( '' === $modifier ? '' : ' ' . $modifier ) . '"'
			. ( $position > 0 ? ' id="' . self::anchor( $position ) . '" data-ink-foto="' . $position . '"' : '' )
			. ' href="' . esc_url( $large ) . '"'
			. ' data-ink-groot="' . esc_url( $large ) . '"'
			. ' data-ink-volledig="' . esc_url( (string) ( $photo['full'] ?? $large ) ) . '"'
			. ' data-ink-skakel="' . esc_url( (string) ( $photo['link'] ?? '' ) ) . '"'
			. ( $position > 0 ? ' aria-label="' . esc_attr( sprintf(
				/* translators: %d: the photo's number. */
				__( 'Maak foto %d groter', 'ink-core' ),
				$position
			) ) . '"' : '' )
			. '>'
			. '<img class="ink-photo" src="' . esc_url( (string) $photo['url'] ) . '" alt="' . esc_attr( $caption ) . '"' . $size_att . ' loading="lazy" decoding="async" />'
			. '</a>';
	}
}
