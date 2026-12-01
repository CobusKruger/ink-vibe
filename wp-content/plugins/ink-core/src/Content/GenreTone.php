<?php
/**
 * The genre tone class of a bydrae type.
 *
 * One mapping for every pill and tag that names a genre (work cards, reading pages, lists):
 * Gedig = sage, Storie = slate blue, Artikel = dusty plum (design system, owner ruling
 * 2026-11-16). The colours live in the theme's primitives.css (`ink-tone-gedigte|stories|artikels`).
 *
 * @package Ink\Content
 */

declare(strict_types=1);

namespace Ink\Content;

defined( 'ABSPATH' ) || exit;

/**
 * Pure mapping from a bydrae post type (or a writer genre key) to a tone class.
 */
final class GenreTone {

	/**
	 * The tone class for a bydrae type (`gedig`, `storie`, `artikel`), or '' for anything else.
	 *
	 * @param string $type The bydrae post type.
	 * @return string
	 */
	public static function forType( string $type ): string {
		$tones = array(
			PostTypes::GEDIG   => 'ink-tone-gedigte',
			PostTypes::STORIE  => 'ink-tone-stories',
			PostTypes::ARTIKEL => 'ink-tone-artikels',
		);

		return $tones[ $type ] ?? '';
	}

	/**
	 * The tone class for a writer genre key (`digkuns`, `prosa`, `artikels`), or ''.
	 *
	 * @param string $genre The writer genre key.
	 * @return string
	 */
	public static function forGenreKey( string $genre ): string {
		$tones = array(
			'digkuns'  => 'ink-tone-gedigte',
			'prosa'    => 'ink-tone-stories',
			'artikels' => 'ink-tone-artikels',
		);

		return $tones[ $genre ] ?? '';
	}
}
