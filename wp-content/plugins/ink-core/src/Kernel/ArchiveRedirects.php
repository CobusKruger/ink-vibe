<?php
/**
 * Redirects for WordPress's automatic archive URLs.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * Automatic archive URLs are not pages (worklist section 8): they are not designed or
 * templated, they redirect (301) to the surface that shows the same thing.
 *
 * - `/gedig/`, `/storie/`, `/artikel/`  to `/ontdek/?werke_tipe=<type>`
 * - `/?s=<terms>`                       to `/ontdek/?soek=<terms>`
 * - `/genre/` and a genre term          to `/ontdek/`
 * - `/uitdagingsrondte/` and a term     to Uitdagings (`/uitdaging/`)
 * - `/vaardigheid/` and a term          to Opleiding (`/opleiding/`)
 * - an attachment page                  to the work the file belongs to, else home
 *
 * The decision is a pure static ({@see self::target()}); the `template_redirect` handler is a
 * thin shell. The bare taxonomy bases (`/genre/` ...) are not routes in WordPress, so they are
 * matched on the request path when the request would otherwise 404.
 *
 * @package Ink\Core
 */
final class ArchiveRedirects {

	public const ONTDEK      = '/ontdek/';
	public const UITDAGINGS  = '/uitdaging/';
	public const OPLEIDING   = '/opleiding/';
	public const TYPE_VAR    = 'werke_tipe';
	public const SEARCH_VAR  = 'soek';

	/**
	 * Post-type archives that go to Ontdek, filtered by type.
	 *
	 * @var list<string>
	 */
	public const WORK_TYPES = array( 'gedig', 'storie', 'artikel' );

	/**
	 * Taxonomy (and its bare base path) to destination path.
	 *
	 * @var array<string, string>
	 */
	public const TAXONOMIES = array(
		'genre'            => self::ONTDEK,
		'uitdagingsrondte' => self::UITDAGINGS,
		'vaardigheid'      => self::OPLEIDING,
	);

	/**
	 * Wire the redirect. Priority 0: before every other template_redirect guard.
	 */
	public static function register(): void {
		add_action( 'template_redirect', self::handle( ... ), 0 );
	}

	/**
	 * Where a request goes, or null when it is not an automatic archive. Pure.
	 *
	 * @param string $post_type_archive The queried post-type archive ('' when none).
	 * @param string $taxonomy          The queried taxonomy archive ('' when none).
	 * @param bool   $is_search         Whether the main query is a search.
	 * @param string $search            The raw search terms.
	 * @param bool   $is_404            Whether the request matched nothing.
	 * @param string $path              The request path, without slashes at the ends.
	 * @return string|null Path plus query, relative to the home URL.
	 */
	public static function target( string $post_type_archive, string $taxonomy, bool $is_search, string $search, bool $is_404, string $path ): ?string {
		if ( in_array( $post_type_archive, self::WORK_TYPES, true ) ) {
			return self::ONTDEK . '?' . self::TYPE_VAR . '=' . $post_type_archive;
		}

		if ( $is_search ) {
			$search = trim( $search );

			return '' === $search ? self::ONTDEK : self::ONTDEK . '?' . self::SEARCH_VAR . '=' . rawurlencode( $search );
		}

		if ( '' !== $taxonomy && isset( self::TAXONOMIES[ $taxonomy ] ) ) {
			return self::TAXONOMIES[ $taxonomy ];
		}

		if ( $is_404 && isset( self::TAXONOMIES[ $path ] ) ) {
			return self::TAXONOMIES[ $path ];
		}

		return null;
	}

	/**
	 * Where an attachment page goes (worklist section 8, attachment pages): the work the file belongs
	 * to, or the home page when it belongs to nothing public. Pure.
	 *
	 * @param string $parent_url The parent's permalink ('' when it has none or is not public).
	 * @param string $home_url   The home URL.
	 */
	public static function attachmentTarget( string $parent_url, string $home_url ): string {
		return '' !== $parent_url ? $parent_url : $home_url;
	}

	/**
	 * `template_redirect` shell: read the main query, redirect, end the request.
	 */
	public static function handle(): void {
		if ( is_admin() || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || is_feed() ) {
			return;
		}

		if ( is_attachment() ) {
			$parent = (int) wp_get_post_parent_id( (int) get_queried_object_id() );
			$url    = $parent > 0 && function_exists( 'is_post_publicly_viewable' ) && is_post_publicly_viewable( $parent ) ? (string) get_permalink( $parent ) : '';

			wp_safe_redirect( self::attachmentTarget( $url, home_url( '/' ) ), 301 );
			exit;
		}

		$type = '';
		foreach ( self::WORK_TYPES as $candidate ) {
			if ( is_post_type_archive( $candidate ) ) {
				$type = $candidate;
				break;
			}
		}

		$taxonomy = '';
		foreach ( array_keys( self::TAXONOMIES ) as $candidate ) {
			if ( is_tax( $candidate ) ) {
				$taxonomy = $candidate;
				break;
			}
		}

		$raw  = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path = trim( (string) wp_parse_url( $raw, PHP_URL_PATH ), '/' );
		$home = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );

		if ( '' !== $home && 0 === strpos( $path, $home . '/' ) ) {
			$path = substr( $path, strlen( $home ) + 1 );
		}

		$target = self::target(
			$type,
			$taxonomy,
			is_search(),
			is_search() ? (string) get_query_var( 's' ) : '',
			is_404(),
			$path
		);

		if ( null === $target ) {
			return;
		}

		wp_safe_redirect( home_url( $target ), 301 );
		exit;
	}
}
