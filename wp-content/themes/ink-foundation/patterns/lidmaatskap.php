<?php
/**
 * Title: Lidmaatskap
 * Slug: ink-foundation/lidmaatskap
 * Categories: ink-foundation, page
 * Block Types: core/post-content
 * Description: Assembly-only Lidmaatskap-blad (Storie 4.4, FR-7): ’n pryslys wat die drie vaste-termyn aansluitingsopsies vergelyk, ’n voordele-afdeling, ’n vrae-afdeling (FAQ) en ’n aankoop-oproep tot aksie. Saamgestel uit bestaande kernblokke + INK-blokstyle.
 *
 * State-aware (canvas boards LidmaatskapUit / In / Aktief / Verval): logged out
 * gets the free-profile card with Registreer gratis / Meld aan; a logged-in
 * non-member the free-profile + membership benefits and the join picker; an active
 * member the status card, renew picker and benefits (plus the expiring-soon notice
 * inside the window); a lapsed member the expiry notice, benefit lists and renew
 * picker. The body is rendered by `ink_foundation_lid_state_body()`
 * (inc/lidmaatskap-state.php), shared with the My profiel Lidmaatskap tab. Prices
 * and purchase URLs come from the WooCommerce products via ink-core; nothing is
 * hardcoded. Memberships renew automatically by default (owner ruling 2026-12-05):
 * the pickers carry the board's "Hernieu my lidmaatskap outomaties" box, an
 * automatically renewing member gets the Aktief board with "Kanselleer lidmaatskap"
 * (the cancel steps run in the My profiel tab), and the FAQ carries the boards'
 * auto-renew and cancel answers.
 *
 * Quality Gate A: every colour/spacing/type value resolves to a theme.json token.
 * Quality Gate D: term labels come from the ink-core terminology registry; the
 * per-plan descriptions, FAQ answers, and CTA prose are the human-authored
 * Afrikaans curated in docs/ui-copy-translations.md, never invented or lifted
 * from the design mock.
 * NO vanity savings / %-off framing anywhere (FR-4 / Storie 4.1-AC3 / 4.5).
 * Structural wrappers are locked (move/remove) per the Storie 1.6 strategy; the
 * content inside stays editable for non-technical staff (NFR-6).
 */

// Which board state to show (canvas LidmaatskapUit / In / Aktief / Verval; an active
// member inside the expiring-soon window also gets the Binnekort notice). The state,
// dates and plan rows all come from ink-core (inc/lidmaatskap-state.php); the theme
// only picks the copy for the state it is handed.
$ink_lid_summary = ink_foundation_membership_summary();
$ink_lid_state   = (string) $ink_lid_summary['state'];
$ink_lid_ledes   = array(
	'uit'       => __( 'Skep eers ’n gratis profiel. Daarna kan jy lid word om jou eie werk te plaas.', 'ink-foundation' ),
	'in'        => __( 'Sluit aan en plaas jou eie werk op INK.', 'ink-foundation' ),
	'aktief'    => __( 'Jou lidmaatskap is aktief.', 'ink-foundation' ),
	'binnekort' => __( 'Jou lidmaatskap is aktief.', 'ink-foundation' ),
	'verval'    => __( 'Hernieu jou lidmaatskap om weer jou eie werk te plaas.', 'ink-foundation' ),
);
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-lidmaatskap-hero ink-band ink-band--intro ink-band--flush","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull ink-lidmaatskap-hero ink-band ink-band--intro ink-band--flush" data-audit-id="lidmaatskap-hero" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","className":"ink-lidmaatskap-hero__inner","lock":{"move":true,"remove":true},"style":{"spacing":{"blockGap":"var:preset|spacing|s-12"}}} -->
	<div class="wp-block-group alignwide ink-lidmaatskap-hero__inner" data-audit-id="lidmaatskap-hero-inner">
		<!-- wp:heading {"level":1,"className":"ink-heading-h1-index"} -->
		<h1 class="wp-block-heading ink-heading-h1-index" data-audit-id="lidmaatskap-h1"><?php echo esc_html__( 'Lidmaatskap', 'ink-foundation' ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"className":"ink-lidmaatskap-hero__tekst","fontSize":"lg","textColor":"muted-text"} -->
		<p class="ink-lidmaatskap-hero__tekst has-muted-text-color has-text-color has-lg-font-size" data-audit-id="lidmaatskap-lede"><?php echo esc_html( $ink_lid_ledes[ $ink_lid_state ] ?? $ink_lid_ledes['in'] ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"ink-lid-pagina ink-band ink-band--sm","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull ink-lid-pagina ink-band ink-band--sm" data-audit-id="lidmaatskap-inhoud" data-ink-lid-state="<?php echo esc_attr( $ink_lid_state ); ?>" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","lock":{"move":true,"remove":true}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:html -->
		<?php echo ink_foundation_lid_state_body( $ink_lid_summary, 'bladsy' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- self-escaped markup from inc/lidmaatskap-state.php. ?>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"ink-lidmaatskap-faq ink-band ink-band--sm ink-band--border-t","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section class="wp-block-group alignfull ink-lidmaatskap-faq ink-band ink-band--sm ink-band--border-t" data-audit-id="lidmaatskap-faq" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","className":"ink-lidmaatskap-kolom","lock":{"move":true,"remove":true},"style":{"spacing":{"blockGap":"var:preset|spacing|s-16"}}} -->
	<div class="wp-block-group alignwide ink-lidmaatskap-kolom" data-audit-id="lidmaatskap-faq-inner">
		<!-- wp:heading {"level":2,"className":"ink-heading-h2-section"} -->
		<h2 class="wp-block-heading ink-heading-h2-section" data-audit-id="lidmaatskap-faq-h2"><?php echo esc_html__( 'Vrae oor lidmaatskap', 'ink-foundation' ); ?></h2>
		<!-- /wp:heading -->

		<!-- wp:details {"lock":{"move":true,"remove":true},"className":"is-style-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|s-16","bottom":"var:preset|spacing|s-16","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}}} -->
		<details class="wp-block-details is-style-card" data-audit-id="lidmaatskap-faq-item" style="padding-top:var(--wp--preset--spacing--s-16);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)"><summary data-audit-id="lidmaatskap-faq-summary"><span class="ink-lidmaatskap-faq__label" data-audit-id="lidmaatskap-faq-label"><?php echo esc_html__( 'Hoe lank duur ’n lidmaatskap?', 'ink-foundation' ); ?></span><?php echo str_replace( '<svg ', '<svg data-audit-id="lidmaatskap-faq-icon" ', ink_foundation_icon( '<path d="m6 9 6 6 6-6"/>' ) ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG. */ ?></summary>
			<!-- wp:paragraph {"fontSize":"md","textColor":"muted-text"} -->
			<p class="has-muted-text-color has-text-color has-md-font-size" data-audit-id="lidmaatskap-faq-answer"><?php echo esc_html__( 'Jou lidmaatskap duur vir die termyn wat jy gekies het — ’n maand, ses maande, of ’n jaar.', 'ink-foundation' ); ?></p>
			<!-- /wp:paragraph -->
		</details>
		<!-- /wp:details -->

		<!-- wp:details {"lock":{"move":true,"remove":true},"className":"is-style-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|s-16","bottom":"var:preset|spacing|s-16","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}}} -->
		<details class="wp-block-details is-style-card" style="padding-top:var(--wp--preset--spacing--s-16);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)"><summary><span class="ink-lidmaatskap-faq__label"><?php echo esc_html__( 'Hernieu my lidmaatskap outomaties?', 'ink-foundation' ); ?></span><?php echo ink_foundation_icon( '<path d="m6 9 6 6 6-6"/>' ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG. */ ?></summary>
			<!-- wp:paragraph {"fontSize":"md","textColor":"muted-text"} -->
			<p class="has-muted-text-color has-text-color has-md-font-size"><?php echo esc_html__( 'Ja, by verstek. Jy kan enige tyd kanselleer; jou lidmaatskap bly dan aktief tot die volgende hernieuwingsdatum.', 'ink-foundation' ); ?></p>
			<!-- /wp:paragraph -->
		</details>
		<!-- /wp:details -->

		<!-- wp:details {"lock":{"move":true,"remove":true},"className":"is-style-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|s-16","bottom":"var:preset|spacing|s-16","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}}} -->
		<details class="wp-block-details is-style-card" style="padding-top:var(--wp--preset--spacing--s-16);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)"><summary><span class="ink-lidmaatskap-faq__label"><?php echo esc_html__( 'Hoe betaal ek?', 'ink-foundation' ); ?></span><?php echo ink_foundation_icon( '<path d="m6 9 6 6 6-6"/>' ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG. */ ?></summary>
			<!-- wp:paragraph {"fontSize":"md","textColor":"muted-text"} -->
			<p class="has-muted-text-color has-text-color has-md-font-size"><?php echo esc_html__( 'Betaling word veilig hanteer deur PayFast. Ons sien nooit jou kaartbesonderhede nie.', 'ink-foundation' ); ?></p>
			<!-- /wp:paragraph -->
		</details>
		<!-- /wp:details -->

		<!-- wp:details {"lock":{"move":true,"remove":true},"className":"is-style-card","style":{"spacing":{"padding":{"top":"var:preset|spacing|s-16","bottom":"var:preset|spacing|s-16","left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}}} -->
		<details class="wp-block-details is-style-card" style="padding-top:var(--wp--preset--spacing--s-16);padding-right:var(--wp--preset--spacing--s-16);padding-bottom:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)"><summary><span class="ink-lidmaatskap-faq__label"><?php echo esc_html__( 'Kan ek my lidmaatskap kanselleer?', 'ink-foundation' ); ?></span><?php echo ink_foundation_icon( '<path d="m6 9 6 6 6-6"/>' ); /* phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG. */ ?></summary>
			<!-- wp:paragraph {"fontSize":"md","textColor":"muted-text"} -->
			<p class="has-muted-text-color has-text-color has-md-font-size"><?php echo esc_html__( 'Ja, enige tyd. Jou lidmaatskap bly aktief tot die volgende hernieuwingsdatum, en jy kan die kansellasie tot dan herroep.', 'ink-foundation' ); ?></p>
			<!-- /wp:paragraph -->
		</details>
		<!-- /wp:details -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

