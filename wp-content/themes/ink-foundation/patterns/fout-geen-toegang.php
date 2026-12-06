<?php
/**
 * Title: Fout · geen toegang
 * Slug: ink-foundation/fout-geen-toegang
 * Categories: ink-foundation
 * Inserter: no
 * Description: Die bladsy vir ’n versoek wat geweier is (board "Fout · geen toegang"): dieselfde middel-kaart as Meld aan, ’n rooi kennisgewing en twee knoppies.
 *
 * Reached from `Ink\Kernel\ErrorScreens` when WordPress refuses a visitor's form. Same centred
 * card as Meld aan (auth.css `.ink-auth*`); no new styling.
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-auth","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"var:preset|spacing|s-48","bottom":"var:preset|spacing|s-48","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained","contentSize":"448px"}} -->
<section data-audit-id="auth" class="wp-block-group alignfull ink-auth" style="padding-top:var(--wp--preset--spacing--s-48);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-48);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:html -->
	<div data-audit-id="auth-card" class="wp-block-group ink-card ink-card--lg ink-auth-card">
		<h1 data-audit-id="auth-heading" class="wp-block-heading ink-heading-h2-block"><?php echo esc_html__( 'Jy het nie toegang nie', 'ink-foundation' ); ?></h1>
		<p data-audit-id="auth-intro" class="has-muted-text-color has-text-color has-sm-font-size"><?php echo esc_html__( 'Hierdie bladsy is nie vir jou beskikbaar nie.', 'ink-foundation' ); ?></p>
		<p class="ink-notice ink-notice--fout" role="alert"><?php echo esc_html__( 'Jy het nie toestemming om dit te sien nie, of dit bestaan nie meer nie.', 'ink-foundation' ); ?></p>
		<a class="ink-btn ink-btn--primary ink-btn--block" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Gaan na Tuis', 'ink-foundation' ); ?></a>
		<a class="ink-btn ink-btn--outline ink-btn--block" href="<?php echo esc_url( home_url( '/kontak/' ) ); ?>"><?php echo esc_html__( 'Kontak ons', 'ink-foundation' ); ?></a>
	</div>
	<!-- /wp:html -->
</section>
<!-- /wp:group -->
