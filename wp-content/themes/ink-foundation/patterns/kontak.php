<?php
/**
 * Title: Kontak-bladsy
 * Slug: ink-foundation/kontak
 * Categories: ink-foundation, page
 * Description: Die Kontak-bladsy (Storie 15.4, FR-61) — 'n held plus die pasgemaakte ink-core kontakvorm-blok (ink/kontak-vorm). Geen CF7 / Fluent Forms nie.
 *
 * Presentation only (three-layer separation): a hero intro plus the server-rendered
 * ink/kontak-vorm block (Ink\Forms\ContactForm) — the form markup, nonce, field names
 * and handler ALL live in ink-core. The theme only embeds the block. No form logic
 * here. Copy is Afrikaans; the Kontak microcopy not yet curated in
 * ui-copy-translations.md is flagged with the standing human-copy-pending marker
 * inside the server block (docs/afrikaans-copy-worklist.md).
 *
 * Theme visual-fidelity Phase 2, page 15 (docs/theme-fidelity-rework-plan.md).
 * No live Lovable route exists for this page (MISSING_IN_CURRENT_LOVABLE_REPO,
 * page-map.csv) — fidelity target is internal design-system consistency with
 * the 14 already-verified pages, same approach as page 13/lidmaatskap. Eyebrow
 * and h1 use the shared primitives (`ink-eyebrow`, `ink-heading-h1-index`,
 * Fidelity remediation Stage 3); the eyebrow is left-aligned, so it is the base
 * eyebrow, not the centred `--tracked` one (stage-2-rulings.md EB-1, Stage 4).
 * The form's controls use the /auth recipe — see assets/css/kontak.css.
 *
 * @package Ink\Foundation
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-kontak-hero","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"top":"var:preset|spacing|s-64","bottom":"var:preset|spacing|s-64","left":"var:preset|spacing|s-24","right":"var:preset|spacing|s-24"}}},"layout":{"type":"constrained","contentSize":"1368px"}} -->
<section class="wp-block-group alignfull ink-kontak-hero" data-audit-id="kontak-hero" style="padding-top:var(--wp--preset--spacing--s-64);padding-right:var(--wp--preset--spacing--s-24);padding-bottom:var(--wp--preset--spacing--s-64);padding-left:var(--wp--preset--spacing--s-24)">
	<!-- wp:group {"lock":{"move":true,"remove":true},"style":{"spacing":{"blockGap":"var:preset|spacing|s-24"}},"layout":{"type":"default"}} -->
	<div class="wp-block-group" data-audit-id="kontak-hero-inner">
		<!-- wp:paragraph {"className":"ink-eyebrow"} -->
		<p class="ink-eyebrow" data-audit-id="kontak-eyebrow">Kontak</p>
		<!-- /wp:paragraph -->

		<!-- wp:heading {"level":1,"className":"ink-heading-h1-index"} -->
		<h1 class="wp-block-heading ink-heading-h1-index" data-audit-id="kontak-h1">Kom in kontak met INK</h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"ink-kontak-lede","fontSize":"lg","textColor":"muted-text"} -->
		<p class="has-muted-text-color has-text-color has-lg-font-size ink-kontak-lede" data-audit-id="kontak-lede">Het jy &#8217;n vraag, &#8217;n voorstel, of wil jy as borg betrokke raak? Stuur ons &#8217;n boodskap.</p>
		<!-- /wp:paragraph -->

		<!-- wp:group {"className":"ink-kontak-vorm-kolom","layout":{"type":"constrained"}} -->
		<div class="wp-block-group ink-kontak-vorm-kolom">
			<!-- wp:ink/kontak-vorm /-->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
