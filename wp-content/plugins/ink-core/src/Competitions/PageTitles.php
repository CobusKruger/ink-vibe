<?php
/**
 * The own title and body class of each Kompetisies view.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Competitions;

defined( 'ABSPATH' ) || exit;

/**
 * Every Kompetisies view (the announcement, its results, the gala photos) is rendered on the one
 * Page, so each would carry the Page's title and the same body class. This gives each its own
 * document title ("Ink Kompetisie 2025", "Uitslae 2025", "Ink se Prestige Gala-aand 2025") and a
 * view class (`ink-komp-view--uitslae` and so on). The Page itself keeps its own title.
 *
 * @package Ink\Core
 */
final class PageTitles {

	/**
	 * Wire the filters.
	 */
	public function register(): void {
		add_filter( 'document_title_parts', array( self::class, 'titleParts' ) );
		add_filter( 'body_class', array( self::class, 'bodyClass' ) );
	}

	/**
	 * The current view: 'gala', 'uitslae', 'aankondiging', or '' for the Page itself.
	 *
	 * @return string
	 */
	public static function view(): string {
		if ( GalaPage::isGalaView() ) {
			return 'gala';
		}

		if ( UitslaePage::isResultsView() ) {
			return 'uitslae';
		}

		if ( AankondigingPage::isAnnouncementView() ) {
			return 'aankondiging';
		}

		return '';
	}

	/**
	 * The title of a view. Pure.
	 *
	 * @param string $view  The view from {@see view()}.
	 * @param int    $year  The year.
	 * @param string $title The competition's name for that year, or ''.
	 * @return string '' for the Page itself.
	 */
	public static function titleFor( string $view, int $year, string $title = '' ): string {
		$title = trim( $title );

		switch ( $view ) {
			case 'gala':
				/* translators: %d: the gala year. */
				return sprintf( __( 'Ink se Prestige Gala-aand %d', 'ink-core' ), $year );
			case 'uitslae':
				/* translators: %d: the competition year. */
				return sprintf( __( 'Uitslae %d', 'ink-core' ), $year );
			case 'aankondiging':
				return '' !== $title ? $title : sprintf(
					/* translators: %d: the competition year. */
					__( 'Ink Kompetisie %d', 'ink-core' ),
					$year
				);
			default:
				return '';
		}
	}

	/**
	 * Replace the title part on a view.
	 *
	 * @param array<string, string> $parts The title parts.
	 * @return array<string, string>
	 */
	public static function titleParts( array $parts ): array {
		$view = self::view();

		if ( '' === $view ) {
			return $parts;
		}

		$year = 'gala' === $view ? GalaPage::requestedYear() : ( 'uitslae' === $view ? UitslaePage::requestedYear() : AankondigingPage::requestedYear() );
		$name = '';

		if ( 'aankondiging' === $view ) {
			$edition = Data::announcementEdition( $year );
			$name    = null === $edition ? '' : $edition->title;
		}

		$title = self::titleFor( $view, $year, $name );

		if ( '' !== $title ) {
			$parts['title'] = $title;
		}

		return $parts;
	}

	/**
	 * Add the view class, so the views no longer share one body class set.
	 *
	 * @param list<string> $classes The body classes.
	 * @return list<string>
	 */
	public static function bodyClass( array $classes ): array {
		$view = self::view();

		if ( '' !== $view ) {
			$classes[] = 'ink-komp-view';
			$classes[] = 'ink-komp-view--' . $view;
		}

		return $classes;
	}
}
