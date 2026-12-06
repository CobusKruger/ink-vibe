<?php
/**
 * Competition entries (owner, 2026-12-05): the /mandjie/ basket's stylesheet and the Skryf
 * confirmation's view-model (board SkryfBevestig).
 *
 * Presentation glue only: the basket, the entries and the payment live in `ink-core`
 * (`Ink\Competitions\Basket`, `Entries`, `EntryPayment`). `class_exists`-guarded, so the theme
 * degrades to nothing when ink-core is inactive.
 *
 * @package Ink\Foundation
 */

if ( ! function_exists( 'ink_foundation_enqueue_mandjie_assets' ) ) {
	/**
	 * Enqueue the basket's stylesheet on /mandjie/ only.
	 */
	function ink_foundation_enqueue_mandjie_assets(): void {
		if ( ! function_exists( 'is_page' ) || ! is_page( array( 'mandjie', 'betaal' ) ) ) {
			return;
		}

		// The order summary and the payment method are shared by Mandjie and Betaal.
		wp_enqueue_style( 'ink-foundation-betaal', get_theme_file_uri( 'assets/css/betaal.css' ), array(), (string) wp_get_theme()->get( 'Version' ) );

		wp_enqueue_style( 'ink-foundation-mandjie', get_theme_file_uri( 'assets/css/mandjie.css' ), array(), (string) wp_get_theme()->get( 'Version' ) );
	}
	add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_mandjie_assets' );
}

if ( ! function_exists( 'ink_foundation_kompetisie_bevestig' ) ) {
	/**
	 * The confirmation after a work went into the basket (board SkryfBevestig), via
	 * {@see \Ink\Competitions\Basket::confirmation()}; empty when the id is not the viewer's
	 * unpaid entry (the pattern then shows the form).
	 *
	 * @param int $post_id The entry.
	 * @return array<string, mixed>
	 */
	function ink_foundation_kompetisie_bevestig( int $post_id ): array {
		if ( ! class_exists( 'Ink\Competitions\Basket' ) ) {
			return array();
		}

		$model = \Ink\Competitions\Basket::confirmation( $post_id );

		return is_array( $model ) ? $model : array();
	}
}
