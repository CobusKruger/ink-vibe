<?php
/**
 * Title: Fout · skakel het verval
 * Slug: ink-foundation/fout-skakel-verval
 * Categories: ink-foundation
 * Inserter: no
 * Description: Die bladsy vir ’n skakel of vorm wat nie meer werk nie (board "Fout · skakel het verval"): dieselfde middel-kaart as Meld aan, ’n rooi kennisgewing en een knoppie.
 *
 * Reached from `Ink\Kernel\ErrorScreens` when a form's nonce has gone stale. Same centred card as
 * Meld aan (auth.css `.ink-auth*`); no new styling.
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-auth","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"var:preset|spacing|s-48","bottom":"var:preset|spacing|s-48","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained","contentSize":"448px"}} -->
<section data-audit-id="auth" class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:html -->
	<div data-audit-id="auth-card" class="wp-block-group ink-card ink-card--lg ink-auth-card">
		<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block"><?php echo esc_html__( 'Skakel het verval', 'ink-foundation' ); ?></h1>
		<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size"><?php echo esc_html__( 'Hierdie skakel kan nie meer gebruik word nie.', 'ink-foundation' ); ?></p>
		<p class="ink-notice ink-notice--fout" role="alert"><?php echo esc_html__( 'Die skakel is ongeldig, reeds gebruik, of het verval. Vra asseblief ’n nuwe een.', 'ink-foundation' ); ?></p>
		<a class="ink-btn ink-btn--primary ink-btn--block" href="<?php echo esc_url( home_url( '/meld-aan/' ) ); ?>"><?php echo esc_html__( 'Meld aan', 'ink-foundation' ); ?></a>
	</div>
	<!-- /wp:html -->
</section>
<!-- /wp:group -->
