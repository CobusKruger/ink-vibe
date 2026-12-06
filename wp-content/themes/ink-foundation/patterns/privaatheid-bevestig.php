<?php
/**
 * Title: Privaatheidsversoek bevestig
 * Slug: ink-foundation/privaatheid-bevestig
 * Categories: ink-foundation
 * Inserter: no
 *
 * Board "Privaatheidsversoek · bevestig" (2026-12): the page a member lands on after confirming a privacy
 * request (export or erasure of their data) from the e-mail link. Replaces core's bare "User action
 * confirmed." screen. The confirmation itself is done by {@see \Ink\Accounts\AuthRedirects::forwardConfirmAction()},
 * which redirects here; `?status=ongeldig` is a link that was dead (not drawn: it reuses the wording of the
 * board "Kennisgewings staak · ongeldige skakel"). Same centred card as Meld aan.
 */
$ink_privaatheid_status = isset( $_GET['status'] ) && is_scalar( $_GET['status'] ) ? sanitize_key( wp_unslash( (string) $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$ink_privaatheid_ok     = 'ongeldig' !== $ink_privaatheid_status;
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-auth","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"var:preset|spacing|s-48","bottom":"var:preset|spacing|s-48","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained","contentSize":"448px"}} -->
<section data-audit-id="auth" class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:html -->
	<div data-audit-id="auth-card" class="wp-block-group ink-card ink-card--lg ink-auth-card">
		<?php if ( $ink_privaatheid_ok ) : ?>
			<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block"><?php echo esc_html__( 'Versoek bevestig', 'ink-foundation' ); ?></h1>
			<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size"><?php echo esc_html__( 'Jou versoek oor jou persoonlike inligting is bevestig.', 'ink-foundation' ); ?></p>
			<p class="ink-notice ink-notice--ok" role="status"><?php echo esc_html__( 'Ons laat jou per e-pos weet sodra dit afgehandel is.', 'ink-foundation' ); ?></p>
		<?php else : ?>
			<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block"><?php echo esc_html__( 'Skakel ongeldig', 'ink-foundation' ); ?></h1>
			<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size"><?php echo esc_html__( 'Hierdie skakel werk nie. Dit is ongeldig of het verval.', 'ink-foundation' ); ?></p>
		<?php endif; ?>
		<a data-audit-id="auth-secondary-btn" class="ink-btn ink-btn--primary ink-btn--block" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Gaan na Tuis', 'ink-foundation' ); ?></a>
	</div>
	<!-- /wp:html -->
</section>
<!-- /wp:group -->
