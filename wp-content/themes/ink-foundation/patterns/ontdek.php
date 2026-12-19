<?php
/**
 * Title: Ontdek-skanderaal
 * Slug: ink-foundation/ontdek
 * Categories: ink-foundation, page
 * Block Types: core/post-content
 * Description: Die Ontdek-skanderaal: konteks-inleiding, soek, Bydraes/Skrywers-oortjies en die werke-/skrywers-argief.
 *
 * The intro (eyebrow, title, lede and the search) is one band (boards, 2026-12-12); the rule under the search
 * separates it from the tabs. The hub shell (Story 8.1). The tab labels read from the ink-core terminology
 * registry via the `ink_foundation_term()` bridge (single-source, never a bare
 * literal). The works/skrywers archives are the server-rendered `ink/ontdek-werke`
 * / `ink/ontdek-skrywers` blocks (ink-core/Discovery) — all business logic stays
 * in ink-core (three-layer). The "Bydraes"/"Skrywers" nav is a real toggling
 * tab (Theme-Fidelity re-audit, page 11): `ontdek-tabs.js` shows one panel and
 * hides the other, matching the design's `TabButton` behaviour; both
 * panels are server-rendered up-front (no REST/AJAX, AD-7) so the `#bydraes`/
 * `#skrywers` anchors still work — and both sections still render — with JS off.
 *
 * The "Bydraes"/"Skrywers" nav bar itself is sticky (Theme-Fidelity third-pass
 * re-audit, page 11): `.ink-ontdek-tabbalk` mirrors the design's
 * `<section className="... sticky top-16 z-30 bg-background/95
 * backdrop-blur-sm">` — the theme has no sitewide sticky site-header to pin
 * below (unlike the design's `top-16`), so this sticks to the viewport top
 * directly (`top:0`).
 *
 * The four inner `wp:group {"align":"wide"}` wrappers (soek / tabbalk
 * nav / bydraes / skrywers) deliberately carry NO `layout` attribute of their
 * own (Theme-Fidelity fourth-pass re-audit, page 11, 2026-09-05 — PO item #6,
 * "everything from the search box down [was] weirdly constrained to a narrow
 * column"). Each used to redundantly re-declare `"layout":{"type":"constrained"}`
 * — which makes WP treat the wrapper's OWN children as a fresh constrained
 * layout root, clamping any child lacking its own `alignwide`/`alignfull`
 * class (i.e. every one of these raw dynamic-block `<div>`s) down to the
 * theme's `contentSize` (768px) instead of letting it inherit the wrapper's
 * already-correct `wideSize` (1368px) width. Dropping the redundant `layout`
 * leaves these as plain "flow" groups, so their block children render at the
 * wrapper's full width, matching the design's (which only narrows
 * the intro copy, never the search/results below it — see archive-intro.php).
 *
 * @package Ink\Foundation
 */

$ink_bydraes_label  = function_exists( 'ink_foundation_term' )
	? ink_foundation_term( 'bydrae_plural', 'Bydraes' )
	: 'Bydraes';
$ink_skrywers_label = function_exists( 'ink_foundation_term' )
	? ink_foundation_term( 'skrywer_plural', 'Skrywers' )
	: 'Skrywers';
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-ontdek-intro ink-band ink-band--intro ink-band--flush","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section data-audit-id="intro" class="wp-block-group alignfull ink-ontdek-intro ink-band ink-band--intro ink-band--flush" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","className":"ink-ontdek-intro__inner","lock":{"move":true,"remove":true},"style":{"spacing":{"blockGap":"var:preset|spacing|s-16"}},"layout":{"type":"constrained"}} -->
	<div data-audit-id="intro-inner" class="wp-block-group alignwide ink-ontdek-intro__inner">
		<p data-audit-id="intro-eyebrow" class="ink-ontdek-intro__boskrif ink-eyebrow ink-eyebrow--kicker">
			<svg data-audit-id="intro-eyebrow-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ink-icon" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><path d="m16.24 7.76-1.804 5.411a2 2 0 0 1-1.265 1.265L7.76 16.24l1.804-5.411a2 2 0 0 1 1.265-1.265z"/></svg>
			<span data-audit-id="intro-eyebrow-text">Ontdek</span>
		</p>

		<!-- wp:heading {"level":1,"className":"ink-heading-h1-index"} -->
		<h1 data-audit-id="intro-h1" class="wp-block-heading ink-heading-h1-index">Leesstof wat jou aand verswelg, skrywers wat jou bybly</h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"ink-ontdek-intro__tekst","fontSize":"lg","textColor":"muted-text"} -->
		<p data-audit-id="intro-text" class="ink-ontdek-intro__tekst has-muted-text-color has-text-color has-lg-font-size">Elke storie en gedig op INK en die skrywers daaragter. Soek volgens titel, tema of naam.</p>
		<!-- /wp:paragraph -->

		<!-- wp:ink/ontdek-soek /-->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"ink-ontdek-tabbalk","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section data-audit-id="tabs" class="wp-block-group alignfull ink-ontdek-tabbalk" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","lock":{"move":true,"remove":true}} -->
	<div data-audit-id="tabs-container" class="wp-block-group alignwide">
		<nav data-audit-id="tabs-list" class="ink-ontdek-tabs" aria-label="<?php esc_attr_e( 'Ontdek-oortjies', 'ink-foundation' ); ?>">
			<button data-audit-id="tabs-tab-active" type="button" class="ink-ontdek-tabs__knoppie ink-tab is-active" data-ink-ontdek-tab="bydraes" aria-selected="true">
				<svg data-audit-id="tabs-tab-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ink-icon" aria-hidden="true" focusable="false"><path d="M8 21h12a2 2 0 0 0 2-2v-2H10v2a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v3h4"/><path d="M19 17V5a2 2 0 0 0-2-2H4"/><path d="M15 8h-5"/><path d="M15 12h-5"/></svg>
				<span><?php echo esc_html( $ink_bydraes_label ); ?></span>
			</button>
			<button data-audit-id="tabs-tab" type="button" class="ink-ontdek-tabs__knoppie ink-tab" data-ink-ontdek-tab="skrywers" aria-selected="false">
				<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ink-icon" aria-hidden="true" focusable="false"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
				<span><?php echo esc_html( $ink_skrywers_label ); ?></span>
			</button>
		</nav>
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"ink-ontdek-paneel","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section data-audit-id="stories" class="wp-block-group alignfull ink-ontdek-paneel" id="bydraes" data-ink-ontdek-panel="bydraes" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","lock":{"move":true,"remove":true}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:ink/ontdek-werke /-->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"ink-ontdek-paneel","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section data-audit-id="writers" class="wp-block-group alignfull ink-ontdek-paneel" id="skrywers" data-ink-ontdek-panel="skrywers" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","lock":{"move":true,"remove":true}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:ink/ontdek-skrywers /-->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
