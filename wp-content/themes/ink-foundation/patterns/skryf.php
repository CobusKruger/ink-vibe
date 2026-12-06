<?php
/**
 * Title: Skryf
 * Slug: ink-foundation/skryf
 * Categories: ink-foundation
 * Description: Die Skryf-bladsy — die pasgemaakte voorkant-vorm waarmee 'n skrywer 'n gedig, storie of artikel plaas (vervang die Youzify-vorm, Storie 6.1). Tipe-keuse, tellers, opsionele media en uitdaging-skakeling, konsep/plaas, en 'n suksesskerm.
 *
 * Presentation only (three-layer separation). The submittable types, counters,
 * open challenges, the form action, the nonce and the field names ALL come from
 * the ink-core Submission facade via the `ink_foundation_skryf_*` bridges — no
 * submission logic lives in this template, which only renders and escapes. All
 * copy is Afrikaans, human-authored in ui-copy-translations.md ("Skryf-bladsy"),
 * never AI-translated.
 */

$ink_skryf       = function_exists( 'ink_foundation_skryf_model' ) ? ink_foundation_skryf_model() : array();
$ink_skryf_types = isset( $ink_skryf['types'] ) && is_array( $ink_skryf['types'] ) ? $ink_skryf['types'] : array();
// Gating state (boards SkryfUit / SkryfIn / SkryfVerval / SkryfAktief). Display only: the
// publish-time membership check in ink-core still decides whether a plaas succeeds.
$ink_skryf_state  = function_exists( 'ink_foundation_skryf_access_state' ) ? ink_foundation_skryf_access_state() : 'uit';
$ink_skryf_in     = 'uit' !== $ink_skryf_state;
$ink_skryf_beperk = in_array( $ink_skryf_state, array( 'geen', 'verval' ), true );

// Per-type supporting descriptions + body placeholders (theme presentation copy).
$ink_skryf_desc = array(
	'gedig'   => __( 'Druk emosies uit deur vers, ritme en beelding.', 'ink-foundation' ),
	'storie'  => __( 'Skep &#8217;n vertelling met karakters, intrige en betekenis.', 'ink-foundation' ),
	'artikel' => __( 'Deel &#8217;n essay, besinning of joernalistieke stuk.', 'ink-foundation' ),
);
$ink_skryf_ph   = array(
	'gedig'   => __( "Begin jou gedig hier...\n\nWenk: Gebruik reëlbreuke om jou verse te struktureer.", 'ink-foundation' ),
	'storie'  => __( "Begin jou storie hier...\n\nWenk: Kortverhale is gewoonlik tussen 1 000 en 7 500 woorde.", 'ink-foundation' ),
	'artikel' => __( "Begin met &#8217;n sterk openingsreël...\n\nWenk: Begin met die idee, grond dit dan in &#8217;n storie.", 'ink-foundation' ),
);
// The type word wherever the type is known (owner, 2026-12-06: gedig / storie / artikel, never "werk"):
// the body label, the title placeholder and the challenge hint follow the selected type live
// (skryf-counter.js reads the data-* strings on each type radio); edit mode shows the fixed type's.
$ink_skryf_woord = array(
	'gedig'   => __( 'gedig', 'ink-foundation' ),
	'storie'  => __( 'storie', 'ink-foundation' ),
	'artikel' => __( 'artikel', 'ink-foundation' ),
);
/**
 * The three type-following strings for one type.
 *
 * @param string $slug The type slug.
 * @return array{body:string, title:string, hint:string}
 */
$ink_skryf_per_type = static function ( string $slug ) use ( $ink_skryf_woord ): array {
	$word = $ink_skryf_woord[ $slug ] ?? __( 'bydrae', 'ink-foundation' );

	return array(
		/* translators: %s: the type word (gedig, storie or artikel). */
		'body'  => sprintf( __( 'Skryf jou %s', 'ink-foundation' ), $word ),
		/* translators: %s: the type word (gedig, storie or artikel). */
		'title' => sprintf( __( 'Gee jou %s ’n titel...', 'ink-foundation' ), $word ),
		/* translators: %s: the type word (gedig, storie or artikel). */
		'hint'  => sprintf( __( 'Merk enige uitdagings waarvoor jy hierdie %s wil inskryf.', 'ink-foundation' ), $word ),
	);
};
// Per-type icon (Lucide glyphs, matching the design's type-card
// icons exactly — feather/book-open/newspaper): theme presentation only, via
// the shared ink_foundation_icon() convention (§0.9).
$ink_skryf_icons = array(
	'gedig'   => '<path d="M12.67 19a2 2 0 0 0 1.416-.588l6.154-6.172a6 6 0 0 0-8.49-8.49L5.586 9.914A2 2 0 0 0 5 11.328V18a1 1 0 0 0 1 1z"/><path d="M16 8 2 22"/><path d="M17.5 15H9"/>',
	'storie'  => '<path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/>',
	'artikel' => '<path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 1-2 2Zm0 0a2 2 0 0 1-2-2v-9c0-1.1.9-2 2-2h2"/><path d="M18 14h-8"/><path d="M15 18h-5"/><path d="M10 6h8v4h-8V6Z"/>',
);
// Per-type icon-tile tone (gedig = terracotta, storie = sage, artikel = ink), the
// shared `ink-tone-*` modifiers on `ink-icon-tile--circle-lg` (primitives.css).
$ink_skryf_tones      = array(
	'gedig'   => 'ink-tone-primary',
	'storie'  => 'ink-tone-accent',
	'artikel' => 'ink-tone-ink',
);
$ink_skryf_first_slug = isset( $ink_skryf_types[0]['slug'] ) ? (string) $ink_skryf_types[0]['slug'] : 'gedig';
// ?tipe=storie|artikel|gedig pre-selects that type (display-only; allowlisted against the submittable types).
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only pre-selection; the value is matched against the allowlist and drives no write.
$ink_skryf_want = isset( $_GET['tipe'] ) && is_scalar( $_GET['tipe'] ) ? sanitize_key( wp_unslash( $_GET['tipe'] ) ) : '';
foreach ( $ink_skryf_types as $ink_skryf_t ) {
	if ( '' !== $ink_skryf_want && isset( $ink_skryf_t['slug'] ) && $ink_skryf_want === (string) $ink_skryf_t['slug'] ) {
		$ink_skryf_first_slug = $ink_skryf_want;
		break;
	}
}

// Edit mode (owner ruling D12, 2026-12-05): /skryf/?wysig=<id> opens one of the member's own works on
// this form. The model is empty when the work is not theirs to edit; the page then shows a notice.
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only: the id only selects what to prefill; the save is a nonce-checked POST that re-checks ownership.
$ink_skryf_wysig_id = isset( $_GET['wysig'] ) && is_scalar( $_GET['wysig'] ) ? absint( wp_unslash( $_GET['wysig'] ) ) : 0;
$ink_skryf_edit     = ( $ink_skryf_wysig_id > 0 && $ink_skryf_in && function_exists( 'ink_foundation_skryf_edit_model' ) ) ? ink_foundation_skryf_edit_model( $ink_skryf_wysig_id ) : array();
$ink_skryf_editing  = array() !== $ink_skryf_edit;
$ink_skryf_edit_no  = $ink_skryf_wysig_id > 0 && $ink_skryf_in && ! $ink_skryf_editing;
// A competition entry in the basket stays in the basket: only its text and media can change.
$ink_skryf_is_entry = $ink_skryf_editing && ! empty( $ink_skryf_edit['entry'] );
$ink_skryf_is_draft = $ink_skryf_editing && 'draft' === (string) $ink_skryf_edit['status'];
if ( $ink_skryf_editing ) {
	$ink_skryf_first_slug = (string) $ink_skryf_edit['type'];
}

// A refused save (owner ruling D61): the form comes back with what the member just typed, taken once
// from a short-lived stash, never the stored text and never from the URL. The edit form keeps its
// fixed type; a new form takes the typed type when it is one of the submittable ones.
$ink_skryf_typed = ( $ink_skryf_in && ( $ink_skryf_editing || 0 === $ink_skryf_wysig_id ) && function_exists( 'ink_foundation_skryf_typed' ) ) ? ink_foundation_skryf_typed( $ink_skryf_editing ? (int) $ink_skryf_edit['id'] : 0 ) : array();
$ink_val_title   = $ink_skryf_editing ? (string) $ink_skryf_edit['title'] : '';
$ink_val_body    = $ink_skryf_editing ? (string) $ink_skryf_edit['body'] : '';
$ink_val_toewyd  = $ink_skryf_editing ? (string) $ink_skryf_edit['dedication'] : '';
$ink_val_alt     = $ink_skryf_editing ? (string) $ink_skryf_edit['image_alt'] : '';
$ink_val_keuse   = '';
$ink_val_uitd    = $ink_skryf_editing && isset( $ink_skryf_edit['challenges'] ) && is_array( $ink_skryf_edit['challenges'] ) ? array_map( 'intval', $ink_skryf_edit['challenges'] ) : array();
if ( array() !== $ink_skryf_typed ) {
	$ink_val_title  = (string) $ink_skryf_typed['title'];
	$ink_val_body   = (string) $ink_skryf_typed['body'];
	$ink_val_toewyd = (string) $ink_skryf_typed['dedication'];
	$ink_val_alt    = (string) $ink_skryf_typed['image_alt'];
	$ink_val_keuse  = (string) $ink_skryf_typed['choice'];
	$ink_val_uitd   = array_map( 'intval', (array) $ink_skryf_typed['challenges'] );
	if ( ! $ink_skryf_editing ) {
		foreach ( $ink_skryf_types as $ink_skryf_t ) {
			if ( isset( $ink_skryf_t['slug'] ) && (string) $ink_skryf_typed['type'] === (string) $ink_skryf_t['slug'] ) {
				$ink_skryf_first_slug = (string) $ink_skryf_typed['type'];
				break;
			}
		}
	}
}

// Board SkryfWysigGeenToegang: not yours and gone look the same. The type word is only used when the
// work is public anyway (a published gedig, storie or artikel); otherwise "bydrae".
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only state from our own redirect.
$ink_skryf_denied = $ink_skryf_in && ( $ink_skryf_edit_no || ( isset( $_GET['ink_skryf'] ) && 'wysig-geen-toegang' === $_GET['ink_skryf'] ) );
$ink_denied_type  = $ink_skryf_denied && $ink_skryf_wysig_id > 0 && function_exists( 'ink_foundation_skryf_denied_type' ) ? ink_foundation_skryf_denied_type( $ink_skryf_wysig_id ) : '';

// Post-plaas success state (display-only; the marker comes from our own redirect).
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only state from our own wp_safe_redirect; values are allowlisted/absint'd and drive no write.
$ink_skryf_notice = isset( $_GET['ink_skryf'] ) && is_scalar( $_GET['ink_skryf'] ) ? sanitize_key( wp_unslash( $_GET['ink_skryf'] ) ) : '';
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only state from our own wp_safe_redirect; values are allowlisted/absint'd and drive no write.
$ink_skryf_done_id = isset( $_GET['id'] ) && is_scalar( $_GET['id'] ) ? absint( wp_unslash( $_GET['id'] ) ) : 0;
$ink_skryf_success = ( 'geplaas' === $ink_skryf_notice && $ink_skryf_done_id > 0 && function_exists( 'ink_foundation_skryf_success' ) )
	? ink_foundation_skryf_success( $ink_skryf_done_id )
	: array();
// Board SkryfBevestig: the work went into the competition basket, not onto the site.
$ink_skryf_mandjie = ( 'mandjie' === $ink_skryf_notice && $ink_skryf_done_id > 0 && function_exists( 'ink_foundation_kompetisie_bevestig' ) )
	? ink_foundation_kompetisie_bevestig( $ink_skryf_done_id )
	: array();
?>
<!-- wp:group {"tagName":"section","align":"full","className":"ink-skryf-shell","lock":{"move":true,"remove":true},"style":{"spacing":{"padding":{"left":"var:preset|spacing|s-16","right":"var:preset|spacing|s-16"}}},"layout":{"type":"constrained","contentSize":"768px"}} -->
<section class="wp-block-group alignfull ink-skryf-shell" data-audit-id="skryf-container" style="padding-right:var(--wp--preset--spacing--s-16);padding-left:var(--wp--preset--spacing--s-16)">
<?php if ( ! empty( $ink_skryf_mandjie ) ) : ?>
	<?php
	$ink_bev_tipe  = function_exists( 'ink_foundation_term' ) ? ink_foundation_term( (string) $ink_skryf_mandjie['type'], (string) $ink_skryf_mandjie['type'] ) : (string) $ink_skryf_mandjie['type'];
	$ink_bev_tipe  = function_exists( 'mb_strtolower' ) ? mb_strtolower( $ink_bev_tipe ) : strtolower( $ink_bev_tipe );
	$ink_bev_count = (int) $ink_skryf_mandjie['count'];
	?>
	<!-- wp:html -->
	<div class="ink-bevestig" data-audit-id="skryf-bevestig">
		<span class="ink-bevestig__vink" aria-hidden="true"><?php echo ink_foundation_icon( '<path d="M20 6 9 17l-5-5"/>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted inline SVG (§0.9). ?></span>
		<h1 class="ink-heading-h2-block"><?php /* translators: %s: the bydrae type (gedig/storie/artikel). */ echo esc_html( sprintf( __( 'Jou %s is in jou mandjie gestoor', 'ink-foundation' ), $ink_bev_tipe ) ); ?></h1>
		<p class="has-muted-text-color has-md-font-size"><?php /* translators: %s: the entry's title. */ echo esc_html( sprintf( __( '“%s” is nog nie ingedien nie. Dit tel eers nadat jy vir jou mandjie betaal het.', 'ink-foundation' ), (string) $ink_skryf_mandjie['title'] ) ); ?></p>
		<p class="ink-notice ink-notice--waarskuwing ink-bevestig__nota">
		<?php
		/* translators: 1: how many entries, 2: the basket's total. */
		echo esc_html( sprintf( _n( 'Jou mandjie het nou %1$d inskrywing (%2$s).', 'Jou mandjie het nou %1$d inskrywings (%2$s).', $ink_bev_count, 'ink-foundation' ), $ink_bev_count, (string) $ink_skryf_mandjie['total'] ) );
		if ( '' !== (string) $ink_skryf_mandjie['close'] ) {
			/* translators: %s: the closing date. */
			echo ' ' . esc_html( sprintf( __( 'Betaal voor %s sodat hulle vir die kompetisie oorweeg sal word.', 'ink-foundation' ), (string) $ink_skryf_mandjie['close'] ) );
		}
		?>
		</p>
		<div class="ink-bevestig__aksies">
			<a class="ink-btn ink-btn--lg ink-btn--primary" href="<?php echo esc_url( (string) $ink_skryf_mandjie['write'] ); ?>"><?php echo esc_html__( 'Skryf nog ’n inskrywing', 'ink-foundation' ); ?></a>
			<a class="ink-btn ink-btn--lg ink-btn--outline" href="<?php echo esc_url( (string) $ink_skryf_mandjie['basket'] ); ?>"><?php echo esc_html__( 'Gaan na betaling', 'ink-foundation' ); ?></a>
		</div>
		<p class="ink-bevestig__klein"><?php echo esc_html__( 'Jy kan jou inskrywings enige tyd in jou mandjie wysig of verwyder, totdat jy betaal het.', 'ink-foundation' ); ?></p>
	</div>
	<!-- /wp:html -->
<?php elseif ( ! empty( $ink_skryf_success ) ) : ?>
	<?php
	$ink_done_label = isset( $ink_skryf_success['type_label'] ) ? (string) $ink_skryf_success['type_label'] : '';
	$ink_done_label = function_exists( 'mb_strtolower' ) ? mb_strtolower( $ink_done_label ) : strtolower( $ink_done_label );
	$ink_done_title = isset( $ink_skryf_success['title'] ) ? (string) $ink_skryf_success['title'] : '';
	?>
	<!-- wp:group {"className":"ink-card ink-card--panel-lg ink-skryf-success","layout":{"type":"constrained"}} -->
	<div class="wp-block-group ink-card ink-card--panel-lg ink-skryf-success" data-audit-id="skryf-success">
		<!-- wp:html -->
		<span class="ink-icon-tile ink-icon-tile--circle-xl ink-skryf-success__icon" aria-hidden="true" data-audit-id="skryf-success-icon"><?php echo ink_foundation_icon( '<path d="M21.801 10A10 10 0 1 1 17 3.335"/><path d="m9 11 3 3L22 4"/>' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG (§0.9). ?></span>
		<!-- /wp:html -->

		<!-- wp:heading {"level":1,"textAlign":"center","className":"ink-heading-h2-section ink-skryf-success__heading"} -->
		<h1 class="wp-block-heading has-text-align-center ink-heading-h2-section ink-skryf-success__heading" data-audit-id="skryf-success-heading"><?php printf( /* translators: %s: bydrae type (gedig/storie/artikel). */ esc_html__( 'Jou %s is gepubliseer', 'ink-foundation' ), esc_html( $ink_done_label ) ); ?></h1>
		<!-- /wp:heading -->

		<!-- wp:paragraph {"align":"center","fontSize":"md","textColor":"muted-text","className":"ink-skryf-success__lead"} -->
		<p class="has-text-align-center has-muted-text-color has-text-color has-md-font-size ink-skryf-success__lead" data-audit-id="skryf-success-lead"><?php printf( /* translators: %s: the bydrae title. */ esc_html__( 'Dankie dat jy “%s” gedeel het. Skryf is ’n gesprek — die gemeenskap groei wanneer skrywers mekaar lees en op mekaar reageer.', 'ink-foundation' ), esc_html( $ink_done_title ) ); ?></p>
		<!-- /wp:paragraph -->

		<!-- wp:buttons {"className":"ink-skryf-success__cta","layout":{"type":"flex","justifyContent":"center"}} -->
		<div class="wp-block-buttons ink-skryf-success__cta" data-audit-id="skryf-success-cta">
			<!-- wp:button {"className":"is-style-ink-primary ink-btn--lg"} -->
			<div class="wp-block-button is-style-ink-primary ink-btn--lg"><a class="wp-block-button__link wp-element-button" href="/skryf" data-audit-id="skryf-success-write-another"><?php echo esc_html__( 'Skryf nog ’n stuk', 'ink-foundation' ); ?></a></div>
			<!-- /wp:button -->

			<!-- wp:button {"className":"is-style-ink-neutral ink-btn--lg"} -->
			<div class="wp-block-button is-style-ink-neutral ink-btn--lg"><a class="wp-block-button__link wp-element-button" href="/" data-audit-id="skryf-success-back-home"><?php echo esc_html__( 'Terug na tuis', 'ink-foundation' ); ?></a></div>
			<!-- /wp:button -->
		</div>
		<!-- /wp:buttons -->
	</div>
	<!-- /wp:group -->

	<!-- wp:html -->
	<p class="ink-eyebrow ink-skryf-success__eyebrow" data-audit-id="skryf-success-eyebrow"><?php echo ink_foundation_icon( '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>' ) . esc_html__( 'Lees en reageer', 'ink-foundation' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG (§0.9). ?></p>
	<!-- /wp:html -->

	<!-- wp:heading {"level":2,"className":"ink-heading-h2-sub ink-skryf-success__h2"} -->
	<h2 class="wp-block-heading ink-heading-h2-sub ink-skryf-success__h2" data-audit-id="skryf-success-h2"><?php echo esc_html__( 'Gee ’n skrywer vandag ’n hupstoot', 'ink-foundation' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:paragraph {"className":"ink-skryf-success__text","fontSize":"sm","textColor":"muted-text"} -->
	<p class="has-muted-text-color has-text-color has-sm-font-size ink-skryf-success__text" data-audit-id="skryf-success-text"><?php echo esc_html__( '’n Deurdagte opmerking kan iemand se week verander. Begin met een van hierdie.', 'ink-foundation' ); ?></p>
	<!-- /wp:paragraph -->

	<?php
	/*
	 * NOT BUILT — flagged, not guessed at (Epic-19 third-pass, skryf page): the design's
	 * the design success screen renders a 3-card "Lift another writer today" community-
	 * works recommendation grid here (title/excerpt/author/read-time/likes/comments per
	 * card), sourced from a static `communityWorks` demo array in the React source — not
	 * live data. No ink-core facade currently surfaces "N real published pieces to
	 * recommend right now" (the closest existing surfaces are Ontdek's Bydraes archive
	 * and the tuisblad trending feed, neither built as a reusable 3-card recommendation
	 * read-model). Building one is a real feature addition (a new query + facade), not a
	 * style fix — needs a product-owner decision on the selection rule (trending? most
	 * recent? excluding the author's own work?) before it's built.
	 */
	?>
<?php elseif ( $ink_skryf_denied ) : ?>
	<?php
	$ink_denied_word = $ink_skryf_woord[ $ink_denied_type ] ?? __( 'bydrae', 'ink-foundation' );
	?>
	<!-- wp:html -->
	<div class="ink-card ink-card--lg ink-auth-card ink-skryf-geen-toegang" data-audit-id="skryf-wysig-geen-toegang">
		<h1 class="ink-heading-h2-block"><?php /* translators: %s: the type word (gedig, storie, artikel or bydrae). */ echo esc_html( sprintf( __( 'Jy kan nie hierdie %s wysig nie', 'ink-foundation' ), $ink_denied_word ) ); ?></h1>
		<p class="ink-notice ink-notice--fout" role="alert"><?php /* translators: %s: the type word (gedig, storie, artikel or bydrae). */ echo esc_html( sprintf( __( 'Ons kan nie hierdie %s vir jou oopmaak nie.', 'ink-foundation' ), $ink_denied_word ) ); ?></p>
		<a class="ink-btn ink-btn--primary ink-btn--block" href="<?php echo esc_url( home_url( '/my-profiel/#bydraes' ) ); ?>"><?php echo esc_html__( 'Gaan na my bydraes', 'ink-foundation' ); ?></a>
	</div>
	<!-- /wp:html -->
<?php else : ?>
	<!-- wp:group {"align":"wide","className":"ink-skryf-hero","layout":{"type":"default"}} -->
	<div class="wp-block-group alignwide ink-skryf-hero">
		<!-- wp:heading {"level":1,"className":"ink-heading-h2-section ink-skryf-title"} -->
		<h1 class="wp-block-heading ink-heading-h2-section ink-skryf-title" data-audit-id="skryf-intro-h1">
		<?php
		if ( ! $ink_skryf_editing ) {
			echo esc_html__( 'Deel jou woorde', 'ink-foundation' );
		} elseif ( $ink_skryf_is_entry ) {
			echo esc_html__( 'Wysig inskrywing', 'ink-foundation' );
		} elseif ( $ink_skryf_is_draft ) {
			echo esc_html__( 'Wysig konsep', 'ink-foundation' );
		} else {
			/* translators: %s: the type word (gedig, storie or artikel). */
			echo esc_html( sprintf( __( 'Wysig jou %s', 'ink-foundation' ), $ink_skryf_woord[ $ink_skryf_first_slug ] ?? __( 'bydrae', 'ink-foundation' ) ) );
		}
		?>
		</h1>
		<!-- /wp:heading -->

		<?php if ( ! $ink_skryf_editing || $ink_skryf_is_draft || $ink_skryf_is_entry ) : // A published work's edit screen has no intro line (board SkryfWysig). ?>
		<!-- wp:paragraph {"className":"ink-skryf-lede","fontSize":"md","textColor":"muted-text"} -->
		<p class="has-muted-text-color has-text-color has-md-font-size ink-skryf-lede" data-audit-id="skryf-intro-lede">
			<?php
			if ( $ink_skryf_is_entry ) {
				echo esc_html__( 'Hierdie inskrywing is nog nie ingedien nie. Veranderinge word in jou mandjie gestoor.', 'ink-foundation' );
			} elseif ( $ink_skryf_is_draft ) {
				/* translators: %s: the type word (gedig, storie or artikel). */
				echo esc_html( sprintf( __( 'Hierdie %s is nog ’n konsep.', 'ink-foundation' ), $ink_skryf_woord[ $ink_skryf_first_slug ] ?? __( 'bydrae', 'ink-foundation' ) ) );
			} else {
				esc_html_e( 'Elke storie begin met ’n enkele woord. Begin joune hier.', 'ink-foundation' );
			}
			?>
		</p>
		<!-- /wp:paragraph -->
		<?php endif; ?>
	</div>
	<!-- /wp:group -->

	<?php if ( ! $ink_skryf_in ) : ?>
		<?php
		// Board SkryfUit: sign-in card, then the free-profile and membership benefit cards.
		$ink_vink = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20 6 9 17l-5-5"/></svg>';
		?>
	<!-- wp:html -->
	<div class="ink-card ink-card--lg ink-skryf-uit-aanmeld" data-audit-id="skryf-signin-notice">
		<h2 class="ink-heading-h3"><?php echo esc_html__( 'Meld aan om te skryf', 'ink-foundation' ); ?></h2>
		<p class="has-muted-text-color has-sm-font-size"><?php echo esc_html__( 'Het jy nog nie ’n profiel nie? Dit is gratis om een te skep.', 'ink-foundation' ); ?></p>
		<div class="ink-skryf-uit-aksies">
			<a class="ink-btn ink-btn--lg ink-btn--primary" href="<?php echo esc_url( add_query_arg( 'terug', rawurlencode( home_url( '/skryf/' ) ), home_url( '/meld-aan/' ) ) ); ?>"><?php echo esc_html( ink_foundation_term( 'teken_in', 'Meld aan' ) ); ?></a>
			<a class="ink-btn ink-btn--lg ink-btn--outline" href="<?php echo esc_url( home_url( '/registreer/' ) ); ?>"><?php echo esc_html__( 'Registreer gratis', 'ink-foundation' ); ?></a>
		</div>
	</div>
	<div class="ink-skryf-uit-rooster">
		<div class="ink-card ink-skryf-uit-kaart">
			<h2 class="ink-heading-h3"><?php echo esc_html__( 'Jou gratis INK-profiel', 'ink-foundation' ); ?></h2>
			<p class="has-muted-text-color has-sm-font-size"><?php echo esc_html__( 'Dit kos niks om aan te sluit. Jy kry:', 'ink-foundation' ); ?></p>
			<ul class="ink-lys-vink">
				<?php
				foreach ( array(
					__( '’n Persoonlike leeslys', 'ink-foundation' ),
					__( 'Inskrywing vir die INK-kompetisie, ook sonder lidmaatskap', 'ink-foundation' ),
					__( 'Toegang tot al die skryfwerk, die biblioteek en die opleidingsmateriaal', 'ink-foundation' ),
					__( 'Ondersteun Afrikaanse letterkunde', 'ink-foundation' ),
				) as $ink_item ) :
					?>
				<li><?php echo $ink_vink; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static inline SVG literal. ?><span><?php echo esc_html( $ink_item ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</div>
		<div class="ink-card ink-skryf-uit-kaart">
			<h2 class="ink-heading-h3"><?php echo esc_html__( 'Lidmaatskap', 'ink-foundation' ); ?></h2>
			<p class="has-muted-text-color has-sm-font-size"><?php echo esc_html__( 'Om jou eie werk buite die kompetisie te plaas, word jy lid en geniet ook:', 'ink-foundation' ); ?></p>
			<ul class="ink-lys-vink">
				<?php
				foreach ( array(
					__( 'Plasing van tot drie stukke per dag', 'ink-foundation' ),
					__( 'Toegang tot maandelikse uitdagings, met kanse om te wen en terugvoer van die beoordelaarspaneel te ontvang', 'ink-foundation' ),
					__( '’n Versorgde openbare profiel wat jy kan gebruik om jou werk te bevorder', 'ink-foundation' ),
					__( 'Verskeie statistieke oor jou skryfwerk en hoe dit op die werf vaar', 'ink-foundation' ),
				) as $ink_item ) :
					?>
				<li><?php echo $ink_vink; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static inline SVG literal. ?><span><?php echo esc_html( $ink_item ); ?></span></li>
				<?php endforeach; ?>
			</ul>
		</div>
	</div>
	<!-- /wp:html -->
	<?php else : ?>
		<?php if ( $ink_skryf_editing ) : ?>
			<?php
			// Board SkryfWysig: the line under the heading says where the work stands.
			if ( $ink_skryf_is_entry ) {
				/* translators: %s: the entry's fee, e.g. R40. */
				$ink_edit_stand = sprintf( __( 'In jou mandjie · %s', 'ink-foundation' ), (string) ( $ink_skryf_edit['entry_facts']['fooi'] ?? '' ) );
			} elseif ( $ink_skryf_is_draft ) {
				/* translators: %s: the date, e.g. 14 Nov 2026. */
				$ink_edit_stand = sprintf( __( 'Konsep, laas gestoor %s', 'ink-foundation' ), (string) ( $ink_skryf_edit['modified_text'] ?? '' ) );
			} else {
				/* translators: %s: the date, e.g. 14 Nov 2026. */
				$ink_edit_stand = sprintf( __( 'Gepubliseer op %s. Jou veranderinge verskyn dadelik.', 'ink-foundation' ), (string) ( $ink_skryf_edit['published_text'] ?? '' ) );
			}
			$ink_edit_leeg       = '' === trim( $ink_val_body );
			$ink_skryf_edit_word = $ink_skryf_woord[ $ink_skryf_first_slug ] ?? __( 'bydrae', 'ink-foundation' );
			?>
		<p class="ink-hint" style="margin:0 0 16px"><?php echo esc_html( (string) preg_replace( '/\s*·\s*$/u', '', $ink_edit_stand ) ); ?></p>
			<?php if ( 'gewysig' === $ink_skryf_notice ) : ?>
		<p class="ink-notice ink-notice--ok" role="status" style="margin-bottom:var(--wp--preset--spacing--s-16)"><?php echo esc_html__( 'Jou veranderinge is gestoor.', 'ink-foundation' ); ?>
				<?php
				if ( 'publish' === (string) $ink_skryf_edit['status'] && '' !== (string) $ink_skryf_edit['permalink'] ) :
					?>
			<a href="<?php echo esc_url( (string) $ink_skryf_edit['permalink'] ); ?>"><?php /* translators: %s: the type word (gedig, storie or artikel). */ echo esc_html( sprintf( __( 'Sien jou %s', 'ink-foundation' ), $ink_skryf_edit_word ) ); ?></a><?php endif; ?></p>
			<?php endif; ?>
			<?php if ( 'fout' === $ink_skryf_notice ) : ?>
		<p class="ink-notice ink-notice--fout" role="alert" style="margin-bottom:var(--wp--preset--spacing--s-16)"><?php echo esc_html__( 'Ons kon nie jou veranderinge stoor nie. Probeer weer; jou teks is nog hier.', 'ink-foundation' ); ?></p>
			<?php endif; ?>
			<?php if ( $ink_edit_leeg ) : ?>
		<p class="ink-notice ink-notice--waarskuwing" role="status" style="margin-bottom:var(--wp--preset--spacing--s-16)"><?php /* translators: %s: the type word (gedig, storie or artikel). */ echo esc_html( sprintf( __( 'Ons kon nie die teks van hierdie %s laai nie. Die titel is wel gelaai. Plak jou teks weer in en stoor.', 'ink-foundation' ), $ink_skryf_edit_word ) ); ?></p>
			<?php endif; ?>
			<?php if ( $ink_skryf_is_draft && ! empty( $ink_skryf['open_competitions'] ) ) : ?>
		<p class="ink-notice" role="status" style="margin-bottom:var(--wp--preset--spacing--s-16)"><?php echo esc_html__( 'Kies ’n kompetisie om hierdie konsep as ’n inskrywing in jou mandjie te sit. Dit word eers ingedien nadat jy betaal het.', 'ink-foundation' ); ?></p>
			<?php endif; ?>
		<?php endif; ?>
		<?php if ( 'kompetisie-fout' === $ink_skryf_notice ) : ?>
			<?php
			// Board SkryfKompetisieFout: the reason is a key in the URL; the Competitions module words it.
			$ink_skryf_rede = isset( $_GET['ink_rede'] ) && is_scalar( $_GET['ink_rede'] ) ? sanitize_key( wp_unslash( $_GET['ink_rede'] ) ) : '';
			$ink_skryf_komp = isset( $_GET['ink_komp'] ) && is_scalar( $_GET['ink_komp'] ) ? absint( wp_unslash( $_GET['ink_komp'] ) ) : 0;
			$ink_skryf_why  = '' === $ink_skryf_rede ? '' : (string) apply_filters( 'ink/skryf_enter_refusal_text', '', $ink_skryf_rede, $ink_skryf_komp ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound, WordPress.NamingConventions.ValidHookName.UseUnderscores -- INK ink/... event-surface convention.
			?>
	<p class="ink-notice ink-notice--fout ink-skryf-denial" role="alert"><?php echo esc_html__( 'Hierdie inskrywing kon nie gestoor word nie.', 'ink-foundation' ); ?><?php echo '' === $ink_skryf_why ? '' : ' ' . esc_html( $ink_skryf_why ); ?></p>
		<?php endif; ?>
		<?php if ( 'daglimiet' === $ink_skryf_notice ) : ?>
			<?php // Daily limit (owner, 2026-12-06): the work was kept as a konsep. No board text exists, so a copy-debt marker. ?>
	<p class="ink-notice ink-notice--fout ink-skryf-denial" role="alert" data-audit-id="skryf-daglimiet"><?php echo esc_html__( 'Ons hou van jou begeesterdheid, maar ons laat om verskeie redes net drie bydraes per dag toe. Jy kan steeds nuwe bydraes as konsepte stoor en later plaas.', 'ink-foundation' ); ?></p>
		<?php endif; ?>
		<?php if ( 'geen-toegang' === $ink_skryf_notice && function_exists( 'ink_foundation_skryf_denial' ) ) : ?>
	<!-- wp:paragraph {"className":"ink-notice ink-notice--waarskuwing ink-skryf-denial"} -->
	<p class="ink-notice ink-notice--waarskuwing ink-skryf-denial" data-audit-id="skryf-denial"><?php echo esc_html( ink_foundation_skryf_denial() ); ?> <a href="/lidmaatskap"><?php echo esc_html__( 'Sien aansluitingsopsies', 'ink-foundation' ); ?></a></p>
	<!-- /wp:paragraph -->
		<?php endif; ?>
	<!-- wp:html -->
		<?php
		if ( ! $ink_skryf_edit_no ) :
			?>
			<form class="ink-skryf-form" data-audit-id="skryf-form" method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<?php if ( $ink_skryf_editing ) : ?>
				<?php
				// Edit mode: the type is fixed (boards SkryfWysig / SkryfWysigKonsep / SkryfWysigInskrywing).
				// A hidden radio keeps the counter and the type-following strings working and posts the type.
				$ink_edit_type_label = $ink_skryf_first_slug;
				$ink_edit_counter    = 'words';
				foreach ( $ink_skryf_types as $ink_edit_type ) {
					if ( isset( $ink_edit_type['slug'] ) && (string) $ink_edit_type['slug'] === $ink_skryf_first_slug ) {
						$ink_edit_type_label = isset( $ink_edit_type['label'] ) ? (string) $ink_edit_type['label'] : $ink_skryf_first_slug;
						$ink_edit_counter    = isset( $ink_edit_type['counter_mode'] ) ? (string) $ink_edit_type['counter_mode'] : 'words';
					}
				}
				$ink_edit_per = $ink_skryf_per_type( $ink_skryf_first_slug );
				?>
				<?php if ( $ink_skryf_is_entry ) : ?>
			<div class="ink-card ink-card--panel-sm ink-skryf-inskrywing">
				<span class="ink-label"><?php echo esc_html__( 'Hierdie inskrywing', 'ink-foundation' ); ?></span>
				<dl class="ink-skryf-inskrywing__opsomming">
					<div><dt><?php echo esc_html__( 'Kompetisie', 'ink-foundation' ); ?></dt><dd><?php echo esc_html( (string) ( $ink_skryf_edit['entry_facts']['kompetisie'] ?? '' ) ); ?></dd></div>
					<?php if ( '' !== (string) ( $ink_skryf_edit['entry_facts']['afdeling'] ?? '' ) ) : ?>
					<div><dt><?php echo esc_html__( 'Afdeling', 'ink-foundation' ); ?></dt><dd><?php echo esc_html( (string) $ink_skryf_edit['entry_facts']['afdeling'] ); ?></dd></div>
					<?php endif; ?>
					<div><dt><?php echo esc_html__( 'Tipe', 'ink-foundation' ); ?></dt><dd><?php echo esc_html( $ink_edit_type_label ); ?></dd></div>
				</dl>
				<span class="ink-hint"><?php echo esc_html__( 'Kompetisie, afdeling en tipe kan nie verander word nie. Wil jy dit verander? Verwyder die inskrywing uit jou mandjie en skryf ’n nuwe een.', 'ink-foundation' ); ?></span>
				<input type="radio" name="<?php echo esc_attr( $ink_skryf['field_type'] ); ?>" value="<?php echo esc_attr( $ink_skryf_first_slug ); ?>" checked hidden data-counter-mode="<?php echo esc_attr( $ink_edit_counter ); ?>" data-placeholder="<?php echo esc_attr( $ink_skryf_ph[ $ink_skryf_first_slug ] ?? '' ); ?>" data-body-label="<?php echo esc_attr( $ink_edit_per['body'] ); ?>" data-title-placeholder="<?php echo esc_attr( $ink_edit_per['title'] ); ?>" data-challenge-hint="<?php echo esc_attr( $ink_edit_per['hint'] ); ?>" />
			</div>
			<?php else : ?>
			<p class="ink-skryf-field">
				<span class="ink-label"><?php echo esc_html__( 'Tipe', 'ink-foundation' ); ?></span>
				<span style="font-weight:600"><?php echo esc_html( $ink_edit_type_label ); ?></span>
				<span class="ink-hint"><?php echo $ink_skryf_is_draft ? esc_html__( 'Die tipe kan nie meer verander word nie.', 'ink-foundation' ) : esc_html__( 'Die tipe kan nie verander word nie.', 'ink-foundation' ); ?></span>
				<input type="radio" name="<?php echo esc_attr( $ink_skryf['field_type'] ); ?>" value="<?php echo esc_attr( $ink_skryf_first_slug ); ?>" checked hidden data-counter-mode="<?php echo esc_attr( $ink_edit_counter ); ?>" data-placeholder="<?php echo esc_attr( $ink_skryf_ph[ $ink_skryf_first_slug ] ?? '' ); ?>" data-body-label="<?php echo esc_attr( $ink_edit_per['body'] ); ?>" data-title-placeholder="<?php echo esc_attr( $ink_edit_per['title'] ); ?>" data-challenge-hint="<?php echo esc_attr( $ink_edit_per['hint'] ); ?>" />
			</p>
			<?php endif; ?>
		<?php else : ?>
		<fieldset class="ink-skryf-types" data-audit-id="skryf-types">
			<legend class="ink-label" data-audit-id="skryf-types-legend"><?php echo esc_html__( 'Kies ’n tipe', 'ink-foundation' ); ?></legend>
			<?php
			$ink_first = true;
			foreach ( $ink_skryf_types as $ink_type ) :
				$ink_slug  = isset( $ink_type['slug'] ) ? (string) $ink_type['slug'] : '';
				$ink_label = isset( $ink_type['label'] ) ? (string) $ink_type['label'] : $ink_slug;
				if ( '' === $ink_slug ) {
					continue;
				}
				$ink_per = $ink_skryf_per_type( $ink_slug );
				?>
				<label class="ink-card ink-card--selectable-lg ink-skryf-type ink-skryf-type--<?php echo esc_attr( $ink_slug ); ?>"<?php echo $ink_first ? ' data-audit-id="skryf-type-card"' : ''; ?>>
					<input type="radio" name="<?php echo esc_attr( $ink_skryf['field_type'] ); ?>" value="<?php echo esc_attr( $ink_slug ); ?>"<?php echo $ink_slug === $ink_skryf_first_slug ? ' checked' : ''; ?><?php echo $ink_first ? ' data-audit-id="skryf-type-card-radio"' : ''; ?> data-counter-mode="<?php echo esc_attr( isset( $ink_type['counter_mode'] ) ? (string) $ink_type['counter_mode'] : 'words' ); ?>" data-placeholder="<?php echo esc_attr( $ink_skryf_ph[ $ink_slug ] ?? '' ); ?>" data-body-label="<?php echo esc_attr( $ink_per['body'] ); ?>" data-title-placeholder="<?php echo esc_attr( $ink_per['title'] ); ?>" data-challenge-hint="<?php echo esc_attr( $ink_per['hint'] ); ?>" />
					<?php if ( isset( $ink_skryf_icons[ $ink_slug ] ) ) : ?>
						<span class="ink-icon-tile ink-icon-tile--circle-lg <?php echo esc_attr( $ink_skryf_tones[ $ink_slug ] ?? 'ink-tone-primary' ); ?> ink-skryf-type__icon" aria-hidden="true"<?php echo $ink_first ? ' data-audit-id="skryf-type-card-icon"' : ''; ?>><?php echo ink_foundation_icon( $ink_skryf_icons[ $ink_slug ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG (§0.9). ?></span>
					<?php endif; ?>
					<span class="ink-heading-h3 ink-skryf-type__label"<?php echo $ink_first ? ' data-audit-id="skryf-type-card-label"' : ''; ?>><?php echo esc_html( $ink_label ); ?></span>
					<?php if ( isset( $ink_skryf_desc[ $ink_slug ] ) ) : ?>
						<span class="ink-skryf-type__desc"<?php echo $ink_first ? ' data-audit-id="skryf-type-card-desc"' : ''; ?>><?php echo esc_html( $ink_skryf_desc[ $ink_slug ] ); ?></span>
					<?php endif; ?>
				</label>
				<?php
				$ink_first = false;
			endforeach;
			?>
		</fieldset>
		<?php endif; ?>

			<?php
			// Field order matches the design's exactly: type picker -> challenges
			// (optional) -> title -> body (Epic-19 third-pass re-audit finding — the prior
			// build placed challenges AFTER the body field, a real structural/Tier-0
			// mismatch never caught by property-diffing alone).
			$ink_skryf_challenges = isset( $ink_skryf['open_challenges'] ) && is_array( $ink_skryf['open_challenges'] ) ? $ink_skryf['open_challenges'] : array();
			$ink_skryf_linked     = $ink_val_uitd;
			if ( ! empty( $ink_skryf_challenges ) && ! $ink_skryf_is_entry ) :
				?>
		<fieldset class="ink-card ink-card--panel-sm ink-skryf-challenges<?php echo $ink_skryf_beperk ? ' ink-skryf-challenges--af' : ''; ?>" data-audit-id="skryf-challenges">
			<legend class="ink-label" data-audit-id="skryf-challenges-title"><?php echo ink_foundation_icon( '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.937A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/><path d="M4 17v2"/><path d="M5 18H3"/>' ) . esc_html__( 'Aktiewe uitdagings (opsioneel)', 'ink-foundation' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG; the label is esc_html__() (§0.9). ?></legend>
			<p class="ink-hint ink-skryf-challenges__hint" data-audit-id="skryf-challenges-hint"<?php echo ! $ink_skryf_beperk ? ' data-typed' : ''; ?>>
				<?php
				if ( 'verval' === $ink_skryf_state ) {
					echo esc_html__( 'Uitdagings is net vir lede met ’n aktiewe lidmaatskap.', 'ink-foundation' );
				} elseif ( 'geen' === $ink_skryf_state ) {
					echo esc_html__( 'Uitdagings is net vir lede.', 'ink-foundation' );
				} else {
					echo esc_html( $ink_skryf_per_type( $ink_skryf_first_slug )['hint'] );
				}
				?>
			</p>
			<p class="ink-hint ink-skryf-challenges__komp" hidden><?php echo esc_html__( '’n Kompetisie-inskrywing kan nie ook vir ’n uitdaging geplaas word nie.', 'ink-foundation' ); ?></p>
				<?php
				foreach ( $ink_skryf_challenges as $ink_ch_i => $ink_ch ) :
					$ink_ch_id    = isset( $ink_ch['id'] ) ? (int) $ink_ch['id'] : 0;
					$ink_ch_title = isset( $ink_ch['title'] ) ? (string) $ink_ch['title'] : '';
					if ( $ink_ch_id <= 0 ) {
						continue;
					}
					?>
				<label class="ink-choice ink-skryf-challenge"<?php echo 0 === $ink_ch_i ? ' data-audit-id="skryf-checkbox"' : ''; ?>>
					<input type="checkbox" class="ink-checkbox" name="<?php echo esc_attr( $ink_skryf['field_challenges'] ?? 'ink_submission_uitdagings' ); ?>[]" value="<?php echo esc_attr( (string) $ink_ch_id ); ?>"<?php echo 0 === $ink_ch_i ? ' data-audit-id="skryf-checkbox-input"' : ''; ?><?php echo in_array( $ink_ch_id, $ink_skryf_linked, true ) ? ' checked' : ''; ?><?php echo $ink_skryf_beperk ? ' disabled' : ''; ?> />
					<span<?php echo 0 === $ink_ch_i ? ' data-audit-id="skryf-checkbox-title"' : ''; ?>><?php echo esc_html( $ink_ch_title ); ?></span>
				</label>
				<?php endforeach; ?>
				<?php if ( $ink_skryf_editing && ! $ink_skryf_beperk ) : ?>
				<input type="hidden" name="<?php echo esc_attr( \Ink\Submission\ChallengeLinking::SYNC_FIELD ); ?>" value="1" />
			<?php endif; ?>
		</fieldset>
				<?php
		endif;
			?>

			<?php
			// Competition entries (board SkryfInKompetisie, owner 2026-12-05): one option per category of
			// each open competition, with its closing date and fee. "Plaas" with an option ticked puts the
			// work in the writer's basket (/mandjie/), unpaid and not yet submitted; a free profile is
			// enough. A work enters one category: ticking one unticks the others (skryf-counter.js), and
			// the server takes the first. ?kompetisie=<id>[&kategorie=<slot>] pre-ticks the option.
			$ink_skryf_competitions = isset( $ink_skryf['open_competitions'] ) && is_array( $ink_skryf['open_competitions'] ) ? $ink_skryf['open_competitions'] : array();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only pre-selection; matched against the offered choices and drives no write.
			$ink_komp_want = isset( $_GET['kompetisie'] ) && is_scalar( $_GET['kompetisie'] ) ? absint( wp_unslash( $_GET['kompetisie'] ) ) : 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only pre-selection; matched against the offered choices and drives no write.
			$ink_komp_kat  = isset( $_GET['kategorie'] ) && is_scalar( $_GET['kategorie'] ) ? absint( wp_unslash( $_GET['kategorie'] ) ) : 0;
			$ink_komp_pick = '';
			foreach ( $ink_skryf_competitions as $ink_komp ) {
				$ink_komp_tipe = isset( $ink_komp['tipe'] ) ? (string) $ink_komp['tipe'] : '';
				if ( $ink_komp_want > 0 && isset( $ink_komp['id'], $ink_komp['waarde'] ) && (int) $ink_komp['id'] === $ink_komp_want
				&& ( 0 === $ink_komp_kat || (string) $ink_komp['waarde'] === $ink_komp_want . ':' . $ink_komp_kat )
				&& ( '' === $ink_komp_tipe || $ink_komp_tipe === $ink_skryf_first_slug ) ) {
					$ink_komp_pick = (string) $ink_komp['waarde'];
					break;
				}
			}
			if ( '' !== $ink_val_keuse ) {
				$ink_komp_pick = $ink_val_keuse; // What the member ticked before the refused save.
			}
			$ink_komp_trofee = '<path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/><path d="M4 22h16"/><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.16 18.75 17 20.24 17 22"/><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>';
			// The competition hint and the mandjie note follow the state (boards SkryfIn / SkryfAktief and the
			// "kompetisie gekies" boards). Two hints print, one hidden; skryf-counter.js swaps them as a box
			// is ticked. The fee is the real fee of the offered competitions; when they differ, no amount is
			// promised (each card shows its own).
			$ink_komp_chosen = ! empty( $ink_skryf_competitions ) && '' !== $ink_komp_pick;
			$ink_komp_fooie  = array_values( array_unique( array_filter( array_map( static fn ( $c ) => is_array( $c ) ? (string) ( $c['fooi_teks'] ?? '' ) : '', $ink_skryf_competitions ) ) ) );
			$ink_komp_fooi   = 1 === count( $ink_komp_fooie ) ? $ink_komp_fooie[0] : '';
			if ( ! empty( $ink_skryf_competitions ) && ( ! $ink_skryf_editing || $ink_skryf_is_draft ) ) :
				?>
		<fieldset class="ink-card ink-card--panel-sm ink-skryf-bestemming" data-audit-id="skryf-kompetisie">
			<legend class="ink-label"><?php echo ink_foundation_icon( $ink_komp_trofee ) . esc_html__( 'Wil jy vir die kompetisie inskryf? (opsioneel)', 'ink-foundation' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- ink_foundation_icon() returns trusted, self-escaped inline SVG; the label is esc_html__() (§0.9). ?></legend>
				<?php
				if ( '' !== $ink_komp_fooi ) {
					/* translators: %s: the competition fee, e.g. R40. */
					$ink_komp_hint_lid = sprintf( __( 'Elke inskrywing kos %s. Jy kry dit eers in jou mandjie en betaal later vir almal saam.', 'ink-foundation' ), $ink_komp_fooi );
					/* translators: %s: the competition fee, e.g. R40. */
					$ink_komp_hint_vry = sprintf( __( 'Elke inskrywing kos %s. Jy hoef nie lid te wees nie. Jy kry dit eers in jou mandjie en betaal later vir almal saam.', 'ink-foundation' ), $ink_komp_fooi );
				} else {
					$ink_komp_hint_lid = __( 'Elke inskrywing het sy eie fooi, hieronder. Jy kry dit eers in jou mandjie en betaal later vir almal saam.', 'ink-foundation' ); // Copy debt: no board for competitions with different fees.
					$ink_komp_hint_vry = __( 'Elke inskrywing het sy eie fooi, hieronder. Jy hoef nie lid te wees nie. Jy kry dit eers in jou mandjie en betaal later vir almal saam.', 'ink-foundation' ); // Copy debt: no board for competitions with different fees.
				}
				?>
			<p class="ink-hint" data-komp-hint="kies"<?php echo $ink_komp_chosen ? ' hidden' : ''; ?>><?php echo esc_html( $ink_skryf_beperk ? $ink_komp_hint_vry : $ink_komp_hint_lid ); ?></p>
			<p class="ink-hint" data-komp-hint="gekies"<?php echo $ink_komp_chosen ? '' : ' hidden'; ?>><?php echo esc_html__( 'Hierdie inskrywing gaan in jou mandjie. Jy kan nog inskrywings byvoeg voordat jy betaal.', 'ink-foundation' ); ?></p>
			<div class="ink-komp-opsies">
				<?php
				foreach ( $ink_skryf_competitions as $ink_komp ) :
					$ink_komp_waarde = isset( $ink_komp['waarde'] ) ? (string) $ink_komp['waarde'] : '';
					$ink_komp_naam   = isset( $ink_komp['naam'] ) ? (string) $ink_komp['naam'] : '';
					$ink_komp_tipe   = isset( $ink_komp['tipe'] ) ? (string) $ink_komp['tipe'] : '';
					if ( '' === $ink_komp_waarde ) {
						continue;
					}
					$ink_komp_feite = array();
					if ( ! empty( $ink_komp['sluit_teks'] ) ) {
						/* translators: %s: the closing date. */
						$ink_komp_feite[] = sprintf( __( 'Sluit %s', 'ink-foundation' ), (string) $ink_komp['sluit_teks'] );
					}
					if ( ! empty( $ink_komp['woordlimiet'] ) ) {
						$ink_komp_feite[] = (string) $ink_komp['woordlimiet'];
					}
					$ink_komp_past = '' === $ink_komp_tipe || $ink_komp_tipe === $ink_skryf_first_slug;
					?>
				<label class="ink-komp-opsie" data-audit-id="skryf-komp-opsie"<?php echo $ink_komp_past ? '' : ' hidden'; ?>>
					<input type="checkbox" class="ink-checkbox" name="<?php echo esc_attr( $ink_skryf['field_competitions'] ?? 'ink_submission_kompetisies' ); ?>[]" value="<?php echo esc_attr( $ink_komp_waarde ); ?>" data-tipe="<?php echo esc_attr( $ink_komp_tipe ); ?>"<?php echo ! empty( $ink_komp['fooi_teks'] ) ? ' data-fooi="' . esc_attr( (string) $ink_komp['fooi_teks'] ) . '"' : ''; ?><?php echo $ink_komp_waarde === $ink_komp_pick ? ' checked' : ''; ?> />
					<span class="ink-komp-opsie__ikoon" aria-hidden="true"><?php echo ink_foundation_icon( $ink_komp_trofee ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- trusted inline SVG (§0.9). ?></span>
					<span class="ink-komp-opsie__inhoud">
						<span class="ink-komp-opsie__naam"><?php echo esc_html( $ink_komp_naam ); ?></span>
						<?php if ( array() !== $ink_komp_feite ) : ?>
						<span class="ink-komp-opsie__feite"><?php echo esc_html( implode( ' · ', $ink_komp_feite ) ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $ink_komp['fooi_teks'] ) ) : ?>
						<span class="ink-komp-opsie__feite"><strong><?php /* translators: %s: the fee, e.g. R40. */ echo esc_html( sprintf( __( '%s per inskrywing', 'ink-foundation' ), (string) $ink_komp['fooi_teks'] ) ); ?></strong></span>
						<?php endif; ?>
					</span>
				</label>
				<?php endforeach; ?>
			</div>
		</fieldset>
				<?php
		endif;
			?>

		<p class="ink-skryf-field" data-audit-id="skryf-title-field">
			<label class="ink-label" for="ink-skryf-title" data-audit-id="skryf-title-label"><?php echo esc_html__( 'Titel', 'ink-foundation' ); ?></label>
			<input type="text" class="ink-field" id="ink-skryf-title" name="<?php echo esc_attr( $ink_skryf['field_title'] ); ?>" placeholder="<?php echo esc_attr( $ink_skryf_per_type( $ink_skryf_first_slug )['title'] ); ?>" data-audit-id="skryf-title-input"<?php echo '' !== $ink_val_title ? ' value="' . esc_attr( $ink_val_title ) . '"' : ''; ?> required />
		</p>

		<div class="ink-skryf-field ink-skryf-field--body" data-audit-id="skryf-body-field">
			<label class="ink-label" for="ink-skryf-body" data-audit-id="skryf-body-label"><?php echo esc_html( $ink_skryf_per_type( $ink_skryf_first_slug )['body'] ); ?></label>
			<span class="ink-hint ink-skryf-counter" data-audit-id="skryf-body-counter" data-words-label="<?php echo esc_attr__( 'woorde', 'ink-foundation' ); ?>" data-lines-label="<?php echo esc_attr__( 'reëls', 'ink-foundation' ); ?>" aria-live="polite"></span>
			<textarea class="ink-field ink-field--textarea" id="ink-skryf-body" name="<?php echo esc_attr( $ink_skryf['field_body'] ); ?>" rows="16" placeholder="<?php echo esc_attr( $ink_skryf_ph[ $ink_skryf_first_slug ] ?? '' ); ?>" data-audit-id="skryf-body-textarea" required><?php echo esc_textarea( $ink_val_body ); ?></textarea>
		</div>

			<?php
			// Optional gedig dedication (owner-approved 2026-11-02): shown above the poem as
			// "— text —". Only a gedig keeps it, so skryf-counter.js hides the field for the other
			// types (and the server ignores it for them). The design has no such field.
			?>
		<p class="ink-skryf-field ink-skryf-field--toewyding" data-audit-id="skryf-dedication-field"<?php echo 'gedig' === $ink_skryf_first_slug ? '' : ' hidden'; ?>>
			<label class="ink-label" for="ink-skryf-toewyding" data-audit-id="skryf-dedication-label"><?php echo esc_html__( 'Opgedra aan', 'ink-foundation' ); ?></label>
			<input type="text" class="ink-field" id="ink-skryf-toewyding" name="<?php echo esc_attr( $ink_skryf['field_dedication'] ?? 'ink_submission_toewyding' ); ?>" maxlength="200" data-audit-id="skryf-dedication-input"<?php echo '' !== $ink_val_toewyd ? ' value="' . esc_attr( $ink_val_toewyd ) . '"' : ''; ?> />
		</p>

		<p class="ink-skryf-field" data-audit-id="skryf-image-field">
			<label class="ink-label" for="ink-skryf-image"><?php echo esc_html__( 'Hoofprent (opsioneel)', 'ink-foundation' ); ?></label>
			<input type="file" class="ink-field" id="ink-skryf-image" data-audit-id="skryf-image-input" name="<?php echo esc_attr( $ink_skryf['field_image'] ?? 'ink_submission_featured_image' ); ?>" accept="image/*" aria-describedby="ink-skryf-image-hint" />
			<?php if ( $ink_skryf_editing && '' !== (string) $ink_skryf_edit['image_url'] ) : ?>
			<img class="ink-skryf-huidig" src="<?php echo esc_url( (string) $ink_skryf_edit['image_url'] ); ?>" alt="" width="96" height="64" />
						<?php endif; ?>
			<span class="ink-hint" id="ink-skryf-image-hint" data-audit-id="skryf-image-hint"><?php echo esc_html__( 'Minstens 1200 × 800 px. Ons sny dit na 3:2 en wys dit onder jou titel.', 'ink-foundation' ); ?></span>
		</p>

		<p class="ink-skryf-field" data-audit-id="skryf-image-alt-field">
			<label class="ink-label" for="ink-skryf-image-alt"><?php echo esc_html__( 'Beskrywing van die prent', 'ink-foundation' ); ?></label>
			<input type="text" class="ink-field" id="ink-skryf-image-alt" data-audit-id="skryf-image-alt-input" name="<?php echo esc_attr( $ink_skryf['field_image_alt'] ?? 'ink_submission_featured_image_alt' ); ?>" maxlength="200" aria-describedby="ink-skryf-image-alt-hint"<?php echo '' !== $ink_val_alt ? ' value="' . esc_attr( $ink_val_alt ) . '"' : ''; ?> />
			<span class="ink-hint" id="ink-skryf-image-alt-hint" data-audit-id="skryf-image-alt-hint"><?php echo esc_html__( 'Kort beskrywing vir lesers wat nie die prent kan sien nie.', 'ink-foundation' ); ?></span>
		</p>

		<p class="ink-skryf-field" data-audit-id="skryf-media-field">
			<label class="ink-label" for="ink-skryf-media"><?php echo esc_html__( 'Klank/video (opsioneel)', 'ink-foundation' ); ?></label>
			<input type="file" class="ink-field" id="ink-skryf-media" data-audit-id="skryf-media-input" name="<?php echo esc_attr( $ink_skryf['field_media'] ?? 'ink_submission_media' ); ?>" accept="audio/*,video/*" />
			<?php if ( $ink_skryf_editing && '' !== (string) $ink_skryf_edit['media_name'] ) : ?>
			<span class="ink-hint"><?php echo esc_html( (string) $ink_skryf_edit['media_name'] ); ?></span>
			<?php endif; ?>
		</p>

			<?php
			if ( function_exists( 'ink_foundation_skryf_form_fields' ) ) {
				ink_foundation_skryf_form_fields( $ink_skryf_editing ? (int) $ink_skryf_edit['id'] : 0 );
			}
			?>

			<?php if ( ! empty( $ink_skryf_competitions ) && ( ! $ink_skryf_editing || $ink_skryf_is_draft ) ) : // Boards SkryfInKompetisie / SkryfAktiefKompetisie: with a competition ticked, this note replaces the membership note. ?>
		<p class="ink-notice ink-notice--waarskuwing" role="note" data-audit-id="skryf-mandjie-nota" data-komp-nota<?php echo $ink_komp_chosen ? '' : ' hidden'; ?>><?php echo esc_html( $ink_skryf_beperk ? __( 'Hierdie inskrywing gaan in jou mandjie en sal eers oorweeg word nadat jy vir jou mandjie betaal het. Jy hoef nie lid te wees om in die kompetisie in te skryf nie.', 'ink-foundation' ) : __( 'Hierdie inskrywing gaan in jou mandjie en sal eers oorweeg word nadat jy vir jou mandjie betaal het.', 'ink-foundation' ) ); ?></p>
			<?php endif; ?>
			<?php if ( $ink_skryf_editing && ! $ink_skryf_is_draft ) : // A published work or an entry in the basket needs no membership note. ?>
		<?php elseif ( 'geen' === $ink_skryf_state ) : ?>
		<p class="ink-notice ink-notice--waarskuwing ink-skryf-lidmaatskap-nota" role="note"<?php echo $ink_komp_chosen ? ' hidden' : ''; ?> data-audit-id="skryf-lidmaatskap-nota"><?php echo esc_html__( 'Jy kan jou werk nou al skryf en as konsep stoor. Om dit op INK te plaas of vir ’n uitdaging in te sluit, het jy ’n lidmaatskap nodig. Kompetisie-inskrywings is oop vir almal.', 'ink-foundation' ); ?> <a href="<?php echo esc_url( home_url( '/lidmaatskap/' ) ); ?>"><?php echo esc_html__( 'Sluit nou aan', 'ink-foundation' ); ?></a></p>
		<?php elseif ( 'verval' === $ink_skryf_state ) : ?>
		<p class="ink-notice ink-notice--waarskuwing ink-skryf-lidmaatskap-nota" role="note"<?php echo $ink_komp_chosen ? ' hidden' : ''; ?> data-audit-id="skryf-lidmaatskap-nota"><?php echo esc_html__( 'Jou lidmaatskap het verstryk. Jy kan jou werk as konsep stoor. Om dit op INK te plaas of vir ’n uitdaging in te sluit, moet jy eers', 'ink-foundation' ); ?> <a href="<?php echo esc_url( home_url( '/lidmaatskap/' ) ); ?>"><?php echo esc_html__( 'jou lidmaatskap hernieu', 'ink-foundation' ); ?></a>. <?php echo esc_html__( 'Kompetisie-inskrywings bly oop vir almal.', 'ink-foundation' ); ?></p>
		<?php endif; ?>

			<?php
			$ink_skryf_intent_field = (string) ( $ink_skryf['intent_field'] ?? 'ink_submission_intent' );
			$ink_skryf_intent_draft = (string) ( $ink_skryf['intent_draft'] ?? 'konsep' );
			$ink_skryf_has_komp     = ! empty( $ink_skryf_competitions );
			?>
		<p class="ink-skryf-actions" data-audit-id="skryf-actions">
			<?php if ( $ink_skryf_editing && ! $ink_skryf_is_draft ) : // A published work stays published and an entry stays in the basket: one save button, never "plaas" again (boards SkryfWysig / SkryfWysigInskrywing). ?>
			<a class="ink-btn ink-btn--lg ink-btn--subtle" href="<?php echo esc_url( $ink_skryf_is_entry ? home_url( '/mandjie/' ) : home_url( '/my-profiel/#bydraes' ) ); ?>"><?php echo esc_html__( 'Kanselleer', 'ink-foundation' ); ?></a>
			<button type="submit" name="<?php echo esc_attr( $ink_skryf_intent_field ); ?>" value="<?php echo esc_attr( $ink_skryf_intent_draft ); ?>" class="ink-btn ink-btn--lg ink-btn--primary ink-skryf-submit" data-audit-id="skryf-save-btn"><?php echo $ink_skryf_is_entry ? esc_html__( 'Stoor en terug na mandjie', 'ink-foundation' ) : esc_html__( 'Stoor veranderinge', 'ink-foundation' ); ?></button>
			<?php elseif ( $ink_skryf_editing && $ink_skryf_beperk ) : // A konsep of a member who cannot publish: save, or put it in the basket (board SkryfWysigKonsep). ?>
			<button type="submit" name="<?php echo esc_attr( $ink_skryf_intent_field ); ?>" value="<?php echo esc_attr( $ink_skryf_intent_draft ); ?>" class="ink-btn ink-btn--lg ink-btn--neutral" data-audit-id="skryf-draft-btn"><?php echo esc_html__( 'Stoor konsep', 'ink-foundation' ); ?></button>
				<?php if ( $ink_skryf_has_komp ) : ?>
			<button type="submit" name="<?php echo esc_attr( $ink_skryf_intent_field ); ?>" value="<?php echo esc_attr( (string) ( $ink_skryf['intent_basket'] ?? 'mandjie' ) ); ?>" class="ink-btn ink-btn--lg ink-btn--primary ink-skryf-mandjie" data-label="<?php echo esc_attr__( 'Sit in mandjie', 'ink-foundation' ); ?>" disabled><?php echo esc_html__( 'Sit in mandjie', 'ink-foundation' ); ?></button>
			<?php endif; ?>
			<?php else : ?>
			<button type="submit" name="<?php echo esc_attr( $ink_skryf_intent_field ); ?>" value="<?php echo esc_attr( $ink_skryf_intent_draft ); ?>" class="ink-btn ink-btn--lg ink-btn--neutral ink-skryf-draft" data-audit-id="skryf-draft-btn"><?php echo esc_html__( 'Stoor konsep', 'ink-foundation' ); ?></button>
				<?php if ( $ink_skryf_is_draft && $ink_skryf_has_komp ) : // Board SkryfWysigKonsep: "Sit in mandjie (R40)" puts the konsep in the mandjie of the competition ticked above. ?>
			<button type="submit" name="<?php echo esc_attr( $ink_skryf_intent_field ); ?>" value="<?php echo esc_attr( (string) ( $ink_skryf['intent_basket'] ?? 'mandjie' ) ); ?>" class="ink-btn ink-btn--lg ink-btn--primary ink-skryf-mandjie" data-label="<?php echo esc_attr__( 'Sit in mandjie', 'ink-foundation' ); ?>" disabled><?php echo esc_html__( 'Sit in mandjie', 'ink-foundation' ); ?></button>
			<?php endif; ?>
			<button type="submit" name="<?php echo esc_attr( $ink_skryf['intent_field'] ?? 'ink_submission_intent' ); ?>" value="<?php echo esc_attr( $ink_skryf['intent_publish'] ?? 'plaas' ); ?>" class="ink-btn ink-btn--lg ink-btn--primary ink-skryf-submit" data-audit-id="skryf-publish-btn"<?php echo $ink_skryf_beperk ? ' disabled' : ''; ?>><?php echo esc_html__( 'Plaas', 'ink-foundation' ); ?></button>
			<?php endif; ?>
		</p>
	</form><?php endif; ?>
	<!-- /wp:html -->
	<?php endif; ?>
<?php endif; ?>
</section>
<!-- /wp:group -->
