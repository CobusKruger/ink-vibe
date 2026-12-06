<?php
/**
 * Title: Staak kennisgewings
 * Slug: ink-foundation/staak-kennisgewings
 * Categories: ink-foundation
 * Description: Een-klik-afmeldbladsy vir e-poskennisgewings: ’n kaart met een knoppie, met ’n sukses- en ’n ongeldige-skakel-toestand.
 *
 * Worklist section 6 (2026-12), boards "Kennisgewings gestaak" and "Kennisgewings staak ·
 * ongeldige skakel". Replaces the bare `wp_die()` page ("Uitgeskryf"). The unsubscribe
 * itself happens in {@see \Ink\Notifications\Preferences::handleUnsubscribe()}, which
 * redirects here with `?status=klaar|ongeldig`. Same centred card as Meld aan (auth.css
 * `.ink-auth*`, primitives from primitives.css); no new styling.
 */

$ink_staak_status    = isset( $_GET['status'] ) && is_scalar( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ink_staak_kategorie = isset( $_GET['kategorie'] ) && is_scalar( $_GET['kategorie'] ) ? sanitize_key( wp_unslash( (string) $_GET['kategorie'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ink_staak_label     = '' !== $ink_staak_kategorie ? (string) apply_filters( 'ink_unsubscribe_category_label', '', $ink_staak_kategorie ) : '';
$ink_staak_klaar     = 'ongeldig' !== $ink_staak_status;

if ( $ink_staak_klaar ) {
	$ink_staak_kop  = __( 'Kennisgewings gestaak', 'ink-foundation' );
	$ink_staak_teks = '' !== $ink_staak_label
		/* translators: %s: notification category. */
		? sprintf( __( 'Klaar. Jy sal nie meer e-posse kry oor: %s nie. Jy kan dit enige tyd weer aanskakel op My Profiel.', 'ink-foundation' ), $ink_staak_label )
		: __( 'Klaar. Jy sal nie meer hierdie e-posse kry nie. Jy kan dit enige tyd weer aanskakel op My Profiel.', 'ink-foundation' );
	$ink_staak_knoppie = __( 'Gaan na Tuis', 'ink-foundation' );
	$ink_staak_href    = home_url( '/' );
} else {
	$ink_staak_kop     = __( 'Skakel ongeldig', 'ink-foundation' );
	$ink_staak_teks    = __( 'Hierdie skakel werk nie. Dit is ongeldig of het verval.', 'ink-foundation' );
	$ink_staak_knoppie = __( 'Bestuur my kennisgewings', 'ink-foundation' );
	$ink_staak_href    = home_url( '/my-profiel/#kennisgewings' );
}
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-auth","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"var:preset|spacing|s-48","bottom":"var:preset|spacing|s-48","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained","contentSize":"448px"}} -->
<section data-audit-id="auth" class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:html -->
	<div data-audit-id="auth-card" class="wp-block-group ink-card ink-card--lg ink-auth-card">
		<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block"><?php echo esc_html( $ink_staak_kop ); ?></h1>
		<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size"><?php echo esc_html( $ink_staak_teks ); ?></p>
		<a data-audit-id="auth-secondary-btn" class="ink-btn ink-btn--primary ink-btn--block" href="<?php echo esc_url( $ink_staak_href ); ?>"><?php echo esc_html( $ink_staak_knoppie ); ?></a>
	</div>
	<!-- /wp:html -->
</section>
<!-- /wp:group -->
