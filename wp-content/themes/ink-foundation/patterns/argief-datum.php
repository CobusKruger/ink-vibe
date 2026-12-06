<?php
/**
 * Title: Argief (datum)
 * Slug: ink-foundation/argief-datum
 * Categories: ink-foundation
 * Inserter: no
 *
 * A month or year archive (`/2026/11/`, `templates/date.html`), worklist section 8 (date archives): the Ontdek
 * list layout (the same intro band and `ink/ontdek-werke` block, which reads the month from the URL) under the
 * heading "Argief: <maand jaar>". No tabs, search band or writer panel: it is the list for one period.
 */
$ink_argief_jaar  = (int) get_query_var( 'year' );
$ink_argief_maand = (int) get_query_var( 'monthnum' );
$ink_argief_dag   = (int) get_query_var( 'day' );
$ink_argief_tyd   = mktime( 0, 0, 0, max( 1, $ink_argief_maand ), max( 1, $ink_argief_dag ), $ink_argief_jaar > 0 ? $ink_argief_jaar : 1970 );

if ( $ink_argief_dag > 0 ) {
	$ink_argief_etiket = date_i18n( 'j F Y', $ink_argief_tyd );
} elseif ( $ink_argief_maand > 0 ) {
	$ink_argief_etiket = date_i18n( 'F Y', $ink_argief_tyd );
} else {
	$ink_argief_etiket = (string) $ink_argief_jaar;
}
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-ontdek-intro ink-band ink-band--cream ink-band--flush","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section data-audit-id="intro" class="wp-block-group alignfull ink-ontdek-intro ink-band ink-band--cream ink-band--flush" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","className":"ink-ontdek-intro__inner","lock":{"move":true,"remove":true},"style":{"spacing":{"blockGap":"var:preset|spacing|s-16"}},"layout":{"type":"constrained"}} -->
	<div data-audit-id="intro-inner" class="wp-block-group alignwide ink-ontdek-intro__inner">
		<!-- wp:html -->
		<h1 data-audit-id="intro-h1" class="wp-block-heading ink-heading-h1-index">
			<?php
			/* translators: %s: the month and year, e.g. "November 2026". */
			echo esc_html( sprintf( __( 'Argief: %s', 'ink-foundation' ), $ink_argief_etiket ) );
			?>
		</h1>
		<!-- /wp:html -->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->

<!-- wp:group {"tagName":"section","align":"full","className":"ink-ontdek-paneel","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained"}} -->
<section data-audit-id="stories" class="wp-block-group alignfull ink-ontdek-paneel" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
	<!-- wp:group {"align":"wide","lock":{"move":true,"remove":true}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:ink/ontdek-werke /-->
	</div>
	<!-- /wp:group -->
</section>
<!-- /wp:group -->
