<?php
/**
 * Title: Leesblad — Biblioteekitem
 * Slug: ink-foundation/reading-biblioteek
 * Categories: ink-foundation
 * Inserter: no
 * Description: Leessjabloon vir ’n biblioteekitem — tipe-etiket, titel, avatar-byskrif met datum, inhoud en die handelingsbalk (Storie 10.1, FR-52).
 *
 * Presentation only (three-layer separation). Follows the design board BiblioteekItem, which is
 * the Storie page: the same header column, byline, 672px body column and sticky bar, from
 * inc/reading-parts.php and reading.css. Differences from Storie, all by what the existing
 * mechanisms support:
 * - The byline shows the post date, not a read time (board).
 * - The bar carries the heart, Leeslys and share (board; owner, 2026-12-06). Hearts, Leeslys and
 *   text marks are admitted for a biblioteek item by `Ink\Engagement\Readable::isEngageable()`.
 *   The hint is members-only, as on Storie.
 * - No winner aside, author card or responses (the board has none).
 * The challenge link block (`ink/biblioteek-uitdaging-skakel`) stays under the byline. Comments
 * are disabled site-wide (Ink\Engagement\Comments).
 *
 * @package Ink\Foundation
 */

$ink_type = 'biblioteek';

require_once get_theme_file_path( 'inc/reading-parts.php' );
?>
<!-- wp:html -->
<div data-audit-id="reading-header" class="alignfull ink-band ink-band--sm ink-band--stone ink-band--border-b ink-lees-kop">
	<div class="ink-container"><div data-audit-id="reading-header-inner" class="ink-lees-intro">
		<?php echo ink_foundation_reading_badge( $ink_type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped. Label: ink_foundation_term( 'biblioteek_item' ). ?>
<!-- /wp:html -->

<!-- wp:post-title {"level":1,"className":"ink-heading-h1-reading"} /-->

<!-- wp:html -->
		<?php echo ink_foundation_reading_byline( true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped. Avatar and name, a bullet, the post date. ?>
<!-- /wp:html -->

<!-- wp:ink/biblioteek-uitdaging-skakel /-->

<!-- wp:html -->
<?php if ( is_user_logged_in() ) : // Members only, as on Storie (owner ruling 2026-11-02). ?>
		<?php echo ink_foundation_reading_hint( $ink_type ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped. ?>
<?php endif; ?>
	</div></div>
</div>
<article data-audit-id="reading-body" class="alignfull ink-band ink-band--sm"><div class="ink-container"><div class="ink-lees-kolom">
<?php echo ink_foundation_reading_image(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped. Main image under the title block; nothing when absent. ?>
<!-- /wp:html -->

<!-- wp:post-content {"className":"ink-lees-storie__prose","fontSize":"lg","layout":{"type":"default"}} /-->

<!-- wp:html -->
	</div></div>
</article>

<div data-audit-id="reading-engagement-bar" class="alignfull ink-reaksie-bar"><div class="ink-container">
	<div data-audit-id="reading-engagement-pill" class="ink-toolbar ink-reaksie-bar__pil">
<!-- /wp:html -->

<!-- wp:ink/reaksie-tellers {"variant":"enkel"} /-->

<!-- wp:ink/leeslys-knoppie /-->

<!-- wp:html -->
		<?php echo ink_foundation_reading_share_button(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built escaped. ?>
	</div>
</div></div>
<!-- /wp:html -->
