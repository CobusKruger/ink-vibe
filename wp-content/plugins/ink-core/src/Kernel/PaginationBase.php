<?php
/**
 * Afrikaans pagination addresses (owner ruling D52, 2026-12-06: all URLs are Afrikaans).
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\Kernel;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress paginates with `/page/2/`. INK uses `/bladsy/2/`, and the old English form redirects (301)
 * to it. The decision is a pure static ({@see self::target()}); the hooks are a thin shell.
 *
 * @package Ink\Core
 */
final class PaginationBase {

	public const BASE = 'bladsy';

	/**
	 * Wire the base (before rewrite rules are built) and the redirect.
	 */
	public static function register(): void {
		add_action( 'init', array( self::class, 'apply' ), 0 );
		add_action( 'template_redirect', array( self::class, 'redirect' ), 0 );
	}

	/**
	 * Use the Afrikaans base for pagination.
	 */
	public static function apply(): void {
		global $wp_rewrite;

		if ( is_object( $wp_rewrite ) ) {
			$wp_rewrite->pagination_base = self::BASE;
		}
	}

	/**
	 * Where an old `/…/page/N/` path belongs: the same path with the Afrikaans base, or null. Pure.
	 *
	 * @param string $path The request path.
	 * @return string|null
	 */
	public static function target( string $path ): ?string {
		if ( 1 !== preg_match( '#^(.*?)/page/(\d+)/?$#', $path, $m ) ) {
			return null;
		}

		return $m[1] . '/' . self::BASE . '/' . $m[2] . '/';
	}

	/**
	 * Redirect an old `/page/N/` address.
	 */
	public static function redirect(): void {
		if ( ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) || is_admin() ) {
			return;
		}

		$uri    = esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) );
		$target = self::target( (string) wp_parse_url( $uri, PHP_URL_PATH ) );

		if ( null === $target ) {
			return;
		}

		$query = (string) wp_parse_url( $uri, PHP_URL_QUERY );

		wp_safe_redirect( home_url( $target ) . ( '' !== $query ? '?' . $query : '' ), 301 );
		exit;
	}
}
