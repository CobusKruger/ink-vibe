<?php
/**
 * Title: 404
 * Slug: ink-foundation/vier-nul-vier
 * Categories: ink-foundation
 * Inserter: no
 *
 * The 404 body (`templates/404.html`). Fidelity remediation Stage 4, row 12:
 * before this the 404 fell back to `index.html` and rendered an empty `<main>`
 * between the header and footer — no heading, message or home link.
 *
 * A centred, viewport-tall band on the `muted` surface. The site header and
 * footer stay (the INK template frame).
 *
 * Board Fout404 (2026-12): eyebrow "404", headline, message, a search box that
 * submits to Ontdek (`?soek=`, {@see \Ink\Discovery\Search::QUERY_VAR}) and three
 * outline quick links (Tuisblad, Ontdek, Biblioteek). Copy is the board's.
 */
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-vier-nul-vier","lock":{"move":true,"remove":true},"style":{"dimensions":{"minHeight":"100vh"},"spacing":{"padding":{"top":"var:preset|spacing|s-48","bottom":"var:preset|spacing|s-48","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"},"blockGap":"var:preset|spacing|s-24"}},"backgroundColor":"muted","layout":{"type":"flex","orientation":"vertical","justifyContent":"center","verticalAlignment":"center"}} -->
<section data-audit-id="vier-nul-vier" class="wp-block-group alignfull ink-vier-nul-vier has-muted-background-color has-background" style="min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:var(--wp--preset--spacing--s-24);text-align:center;padding:var(--wp--preset--spacing--s-48) var(--wp--preset--spacing--s-16)">
	<!-- wp:html -->
	<p data-audit-id="vier-nul-vier-kode" class="ink-eyebrow ink-eyebrow--card" style="margin:0">404</p>
	<h1 data-audit-id="vier-nul-vier-heading" class="ink-heading-h1-index" style="margin:0;max-width:18ch"><?php echo esc_html__( 'Hierdie bladsy het êrens tussen die reëls verdwaal', 'ink-foundation' ); ?></h1>
	<p data-audit-id="vier-nul-vier-message" class="has-muted-text-color has-text-color has-xl-font-size" style="margin:0;max-width:44ch;line-height:1.75rem"><?php echo esc_html__( 'Gelukkig is daar nog baie om te lees. Soek vir ’n nuwe gunsteling, of begin by een van hierdie plekke.', 'ink-foundation' ); ?></p>
	<form data-audit-id="vier-nul-vier-soek" role="search" action="<?php echo esc_url( home_url( '/ontdek/' ) ); ?>" method="get" style="display:flex;align-items:center;gap:var(--wp--preset--spacing--s-8);width:100%;max-width:480px">
		<label class="screen-reader-text" for="vier-nul-vier-q"><?php echo esc_html__( 'Soek', 'ink-foundation' ); ?></label>
		<input id="vier-nul-vier-q" name="soek" type="search" class="ink-search-field" placeholder="<?php echo esc_attr__( 'Vind stories, gedigte of skrywers...', 'ink-foundation' ); ?>" aria-label="<?php echo esc_attr__( 'Vind stories, gedigte of skrywers...', 'ink-foundation' ); ?>" style="flex:1;min-width:0;margin:0" />
		<button type="submit" class="ink-btn ink-btn--primary" style="flex-shrink:0;margin:0"><?php echo ink_foundation_icon( '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG (§0.9). ?><?php echo esc_html__( 'Soek', 'ink-foundation' ); ?></button>
	</form>
	<div data-audit-id="vier-nul-vier-skakels" style="display:flex;flex-wrap:wrap;gap:var(--wp--preset--spacing--s-12);justify-content:center">
		<a data-audit-id="vier-nul-vier-home-link" class="ink-btn ink-btn--lg ink-btn--outline" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Tuisblad', 'ink-foundation' ); ?></a>
		<a class="ink-btn ink-btn--lg ink-btn--outline" href="<?php echo esc_url( home_url( '/ontdek/' ) ); ?>"><?php echo esc_html__( 'Ontdek', 'ink-foundation' ); ?></a>
		<a class="ink-btn ink-btn--lg ink-btn--outline" href="<?php echo esc_url( home_url( '/biblioteek/' ) ); ?>"><?php echo esc_html__( 'Biblioteek', 'ink-foundation' ); ?></a>
	</div>
	<!-- /wp:html -->
</section>
<!-- /wp:group -->
