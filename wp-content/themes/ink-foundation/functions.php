<?php
/**
 * INK Foundation — theme bootstrap (presentation only).
 *
 * Per the architecture (FSE theme tree): this file registers PATTERNS / BLOCK
 * STYLES ONLY — no business logic. All INK business rules, content models,
 * tier/submission/follow logic, and data access live in the `ink-core` plugin
 * (Story 1.7), never in the theme.
 *
 * @package ink-foundation
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	exit; // No direct access.
}

require_once __DIR__ . '/inc/header-nav.php';
require_once __DIR__ . '/inc/lidmaatskap-state.php';
require_once __DIR__ . '/inc/kompetisie-inskrywings.php';
require_once __DIR__ . '/inc/stelsel-skerms.php';

/**
 * The QA/component-gallery page slug (Phase 2, Theme Visual-Fidelity rework —
 * `docs/theme-fidelity-rework-plan.md`, workstream B).
 *
 * A single source for the page-template auto-match (`templates/page-{slug}.html`),
 * the fixture-data filter gate ({@see ink_foundation_is_qa_gallery()}) and the
 * home-asset enqueue condition below — every place that needs to know "is this
 * the QA gallery page" reads this one constant. See `patterns/qa-bloks.php` for
 * the full extensibility pattern future fidelity-pass agents should follow.
 */
if ( ! defined( 'INK_FOUNDATION_QA_GALLERY_SLUG' ) ) {
	define( 'INK_FOUNDATION_QA_GALLERY_SLUG', 'qa-bloks' );
}

/**
 * Load the `ink-foundation` text domain so the theme's own presentation strings
 * resolve (Story 1.10 — theme half of the i18n scaffolding).
 *
 * The theme's user-facing labels (pattern-category + block-style names below) are
 * authored in Afrikaans as the gettext SOURCE language, sentence case (Gate D),
 * in the `ink-foundation` domain. Like `ink-core`, the theme ships NO English
 * `.mo` — Afrikaans is the source, so gettext returns it directly. This call is
 * the documented theme i18n entry point; it makes the domain loadable for any
 * future Afrikaans/community artifact under `/languages`. Loading the
 * presentation layer's OWN text domain is presentation infrastructure — it adds
 * no business logic to the theme (three-layer separation holds).
 */
function ink_foundation_load_textdomain(): void {
	load_theme_textdomain( 'ink-foundation', get_template_directory() . '/languages' );
}
add_action( 'init', 'ink_foundation_load_textdomain' );

/**
 * Register the INK building-block inserter category so the theme patterns group
 * together in the Site Editor inserter. Label is Afrikaans, sentence case (Gate D).
 */
function ink_foundation_register_pattern_categories(): void {
	register_block_pattern_category(
		'ink-foundation',
		array(
			'label'       => __( 'INK-boublokke', 'ink-foundation' ),
			'description' => __( 'Kern-boublokke vir die samestelling van bladsye.', 'ink-foundation' ),
		)
	);
}
add_action( 'init', 'ink_foundation_register_pattern_categories' );

/**
 * Enqueue the shared primitives stylesheet on EVERY front-end page (Fidelity
 * remediation Stage 3, `docs/fidelity-remediation/README.md` §4.7).
 *
 * `primitives.css` is the single home of every primitive recipe (buttons, cards,
 * pills, chips, tabs, form controls, headings, section bands …) — R8: a
 * page-scoped sheet may not define or redefine one. Deliberately UNGATED (no
 * is_page()/is_singular() condition), and hooked at priority 5 so it is enqueued
 * — and therefore printed — ahead of the page-scoped sheets (priority 10).
 * Presentation only (three-layer separation holds).
 */
function ink_foundation_enqueue_primitives(): void {
	$theme = wp_get_theme();

	wp_enqueue_style(
		'ink-foundation-primitives',
		get_theme_file_uri( 'assets/css/primitives.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_primitives', 5 );

/**
 * Load the same primitives into the block editor, so the registered block
 * styles (whose CSS now lives in `primitives.css`, not in an `inline_style`)
 * still preview correctly in the Site/Post Editor.
 */
function ink_foundation_editor_primitives(): void {
	add_editor_style( 'assets/css/primitives.css' );
}
add_action( 'after_setup_theme', 'ink_foundation_editor_primitives' );

/**
 * Enqueue the Afrikaans required-field message on every front-end page
 * (Stage 2 ruling NR-2).
 *
 * The browser's native "Please fill out this field." bubble ignores the page
 * language; `required-validity.js` sets the field's custom validity message to
 * "Vul hierdie veld in" when a `required` field is submitted empty, and clears it
 * on input. Site-wide because every form with `required` fields needs it; the
 * script is tiny, delegated at the document, and does nothing on a page without
 * forms.
 */
function ink_foundation_enqueue_required_validity(): void {
	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-required-validity',
		get_theme_file_uri( 'assets/js/required-validity.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_localize_script(
		'ink-foundation-required-validity',
		'inkRequiredValidity',
		array(
			'message' => __( 'Vul hierdie veld in', 'ink-foundation' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_required_validity' );

/**
 * Enqueue the header user-menu toggle for signed-in visitors.
 *
 * The header renders on every page, so the script is site-wide — but only a
 * signed-in visitor gets the avatar menu markup (`header-main` pattern), so it is
 * not loaded for anonymous traffic. Presentation only (show/hide + aria state).
 */
function ink_foundation_enqueue_user_menu(): void {
	if ( ! is_user_logged_in() ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-user-menu',
		get_theme_file_uri( 'assets/js/user-menu.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_user_menu' );

/**
 * Enqueue the header's mobile menu toggle. Site-wide and for every visitor: the
 * toggle renders on every page, logged in or out (06-chrome §4).
 */
function ink_foundation_enqueue_header_menu(): void {
	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-header-menu',
		get_theme_file_uri( 'assets/js/header-menu.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_header_menu' );

/**
 * Enqueue the Skryf live-counter enhancement + stylesheet on the Skryf page only
 * (Story 6.2; stylesheet added in the Theme Visual-Fidelity Phase 2 pass, page 8).
 *
 * Progressive enhancement: the script gives live line/word feedback and swaps the
 * per-type body placeholder. The authoritative counting rules live in `ink-core`
 * ({@see \Ink\Submission\Counters}); this is only the client mirror. With JS off,
 * the form still submits — no business logic in the theme.
 *
 * `skryf.css` carries the form's own presentation (type-selector cards, field
 * styling, challenge checkboxes, actions) — before this the page had NO CSS
 * anywhere and rendered as raw unstyled browser form chrome, mirroring the same
 * gap already found and fixed on opleiding/biblioteek/uitdagings-list.
 */
function ink_foundation_enqueue_skryf_assets(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'skryf' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-skryf-counter',
		get_theme_file_uri( 'assets/js/skryf-counter.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_enqueue_style(
		'ink-foundation-skryf',
		get_theme_file_uri( 'assets/css/skryf.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_skryf_assets' );

/**
 * Enqueue the Ontdek tab-toggle enhancement on the Ontdek page only
 * (Theme-Fidelity re-audit, page 11 — never previously started).
 *
 * Progressive enhancement over the `#bydraes`/`#skrywers` anchor-jump nav: both
 * panels are server-rendered up-front (AD-7, no REST for discovery), so with
 * this script disabled the two sections simply stack. See `ontdek-tabs.js`'s own
 * docblock. The bulk of this page's fidelity fix (card/tab/pill/search styling)
 * lives in `theme.json`'s global `styles.css` (the established `.ink-ontdek-*`
 * convention, not a dedicated stylesheet — this page never had one before).
 */
function ink_foundation_enqueue_ontdek_assets(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'ontdek' ) ) {
		return;
	}

	$theme = wp_get_theme();

	// The Wenners view shows the home winner cards, so it needs their stylesheet.
	wp_enqueue_style(
		'ink-foundation-wenners',
		get_theme_file_uri( 'assets/css/wenners.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);

	wp_enqueue_script(
		'ink-foundation-ontdek-tabs',
		get_theme_file_uri( 'assets/js/ontdek-tabs.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_ontdek_assets' );

/**
 * Enqueue the Kontak contact-form stylesheet on the Kontak page only
 * (Theme-Fidelity re-audit, page 15 — never previously started).
 *
 * `kontak.css` carries the form's own presentation (field/label/textarea/notice/
 * submit-button styling) — before this the `ink/kontak-vorm` block (Story 15.4)
 * had NO CSS anywhere and rendered as raw unstyled browser form chrome
 * (inputs computed `font-family: Arial`), mirroring the same gap already found
 * and fixed on skryf/lees-storie/my-profiel.
 */
function ink_foundation_enqueue_kontak_assets(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'kontak' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_style(
		'ink-foundation-kontak',
		get_theme_file_uri( 'assets/css/kontak.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_kontak_assets' );

/**
 * The notice page's layout (single `kennisgewing`): the hero lede, the body and list grid.
 */
function ink_foundation_enqueue_kennisgewing_assets(): void {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( 'kennisgewing' ) ) {
		return;
	}

	wp_enqueue_style(
		'ink-foundation-kennisgewing',
		get_theme_file_uri( 'assets/css/kennisgewing.css' ),
		array(),
		(string) wp_get_theme()->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_kennisgewing_assets' );

/**
 * InkPols layout and text: the archive, the single, and the home section, which shares the
 * current-issue renderer (`04-inkpols` §7). The year chips' script: the archive only.
 */
function ink_foundation_enqueue_inkpols_assets(): void {
	$is_archive = function_exists( 'is_post_type_archive' ) && is_post_type_archive( 'inkpols_uitgawe' );

	if ( ! $is_archive && ! is_singular( 'inkpols_uitgawe' ) && ! is_front_page() ) {
		return;
	}

	$version = (string) wp_get_theme()->get( 'Version' );

	wp_enqueue_style( 'ink-foundation-inkpols', get_theme_file_uri( 'assets/css/inkpols.css' ), array(), $version );

	if ( $is_archive ) {
		wp_enqueue_script( 'ink-foundation-inkpols-argief', get_theme_file_uri( 'assets/js/inkpols-argief.js' ), array(), $version, array( 'strategy' => 'defer' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_inkpols_assets' );

/**
 * Kompetisies layout, text and script: the four blocks live only in this page's pattern
 * (`05-kompetisies` §6).
 */
function ink_foundation_enqueue_kompetisies_assets(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'kompetisies' ) ) {
		return;
	}

	$version = (string) wp_get_theme()->get( 'Version' );

	wp_enqueue_style( 'ink-foundation-kompetisies', get_theme_file_uri( 'assets/css/kompetisies.css' ), array(), $version );
	wp_enqueue_script( 'ink-foundation-kompetisies', get_theme_file_uri( 'assets/js/kompetisies.js' ), array(), $version, array( 'strategy' => 'defer' ) );

	// The gala photos page's lightbox and "Deel foto" (board KompetisieGalaLightbox).
	if ( '' !== (string) get_query_var( 'ink_gala_jaar', '' ) ) {
		wp_enqueue_script( 'ink-foundation-gala-lightbox', get_theme_file_uri( 'assets/js/gala-lightbox.js' ), array(), $version, array( 'strategy' => 'defer' ) );
	}
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_kompetisies_assets' );

/**
 * Uitdagings list layout and text: the archive, and the QA gallery, which embeds the same
 * block (`07-uitdagings` §5).
 */
function ink_foundation_enqueue_uitdagings_assets(): void {
	$is_archive = function_exists( 'is_post_type_archive' ) && is_post_type_archive( 'uitdaging' );

	if ( ! $is_archive && ! ( function_exists( 'is_page' ) && is_page( INK_FOUNDATION_QA_GALLERY_SLUG ) ) ) {
		return;
	}

	wp_enqueue_style( 'ink-foundation-uitdagings', get_theme_file_uri( 'assets/css/uitdagings.css' ), array(), (string) wp_get_theme()->get( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_uitdagings_assets' );

/**
 * Enqueue the Auth (meld-aan / registreer / herstel-wagwoord) stylesheet on
 * those three pages only (Theme-Fidelity re-audit, page 16 — the last page).
 *
 * `auth.css` carries the three forms' shared presentation (field/label/hint/
 * remember-me/submit-button styling, the auth card's own padding/hover
 * overrides). Before this file `meld-aan` rendered the core `wp:loginout`
 * block's raw, unstyled `wp_login_form()` markup, and `registreer` /
 * `wagwoord-herstel` already carried `.ink-auth-*` classes with ZERO matching
 * CSS anywhere — the same "zero CSS" gap already found and fixed on kontak/
 * skryf. See `assets/css/auth.css`'s own docblock for the design-reference
 * note (the live preview returned Internal Server Error site-wide this
 * session).
 */
function ink_foundation_enqueue_auth_assets(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( array( 'meld-aan', 'registreer', 'herstel-wagwoord', 'staak-kennisgewings', 'privaatheid-bevestig', 'geen-toegang', 'skakel-verval', 'betaal' ) ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_style(
		'ink-foundation-auth',
		get_theme_file_uri( 'assets/css/auth.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_auth_assets' );

/**
 * Enqueue the Registreer as-you-type "already in use" check (board RegistreerFout)
 * on /registreer/ only. It asks ink-core's `ink/v1/registreer/beskikbaar`; the
 * server-side per-field errors on submit remain the no-JS fallback.
 */
function ink_foundation_enqueue_registreer_beskikbaar(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'registreer' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-registreer-beskikbaar',
		get_theme_file_uri( 'assets/js/registreer-beskikbaar.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_localize_script(
		'ink-foundation-registreer-beskikbaar',
		'inkRegistreerBeskikbaar',
		array(
			'restUrl' => esc_url_raw( rest_url( 'ink/v1/registreer/beskikbaar' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_registreer_beskikbaar' );

/**
 * The password rule's messages for the theme's forms, from ink-core's PasswordPolicy
 * (owner rulings D22 / D27: one copy everywhere). Empty strings without ink-core, so the
 * forms fall back to their plain hints.
 *
 * @return array{leeg: string, swak: string}
 */
function ink_foundation_password_messages(): array {
	if ( ! class_exists( 'Ink\\Accounts\\PasswordPolicy' ) ) {
		return array(
			'leeg' => '',
			'swak' => '',
		);
	}

	return array(
		'leeg' => \Ink\Accounts\PasswordPolicy::message( \Ink\Accounts\PasswordPolicy::ERROR_EMPTY ),
		'swak' => \Ink\Accounts\PasswordPolicy::message( \Ink\Accounts\PasswordPolicy::ERROR_WEAK ),
	);
}

/**
 * Enqueue the as-you-type password check (owner ruling D28) on Registreer and Herstel
 * wagwoord (its new-password step carries the marked field) — never on Meld aan. The rule
 * itself comes from ink-core's PasswordPolicy::clientRules(); nothing is sent anywhere.
 */
function ink_foundation_enqueue_wagwoord_reel(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( array( 'registreer', 'herstel-wagwoord' ) ) || ! class_exists( 'Ink\\Accounts\\PasswordPolicy' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-wagwoord-reel',
		get_theme_file_uri( 'assets/js/wagwoord-reel.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	wp_add_inline_script(
		'ink-foundation-wagwoord-reel',
		'window.inkWagwoordReel = ' . wp_json_encode( \Ink\Accounts\PasswordPolicy::clientRules() ) . ';',
		'before'
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_wagwoord_reel' );

/**
 * Enqueue the reading-page engagement stylesheet on a single gedig, storie OR
 * artikel (Theme-Fidelity re-audit, page 3 — lees-gedig — extended to
 * lees-storie in the third pass, and to lees-artikel in the fourth pass once
 * `reading-artikel.php` was rebuilt onto storie's exact shape, sticky
 * engagement bar included).
 *
 * `reading.css` carries the floating engagement bar's `position:sticky`
 * treatment (the sticky-bottom pill matching the design's "Floating
 * Action Bar", a component shared unconditionally between poetry and prose) —
 * before this file there was NO dedicated reading-page stylesheet anywhere
 * (the `.ink-reaksie-bar` pill styling itself lives in theme.json's global
 * CSS, shared across all three reading patterns; only the sticky positioning
 * is scoped here). See `patterns/reading-gedig.php`/`patterns/reading-storie.php`/
 * `patterns/reading-artikel.php`'s own docblocks for why `.ink-reaksie-bar`
 * had to move to a top-level block for `sticky` to actually have room to float.
 */
function ink_foundation_enqueue_reading_engagement_assets(): void {
	// A biblioteek item shares the page layout and the share button (board BiblioteekItem).
	if ( ! function_exists( 'is_singular' ) || ! is_singular( array( 'gedig', 'storie', 'artikel', 'biblioteek_item' ) ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_style(
		'ink-foundation-reading-engagement',
		get_theme_file_uri( 'assets/css/reading.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);

	// The engagement bar's share button (inc/reading-parts.php).
	wp_enqueue_script(
		'ink-foundation-lees-deel',
		get_theme_file_uri( 'assets/js/lees-deel.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		array( 'strategy' => 'defer' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_reading_engagement_assets' );

/**
 * Enqueue the results page's layout sheet and tab script, on a round's results view only:
 * the block `ink/uitslae` renders nowhere else (`01-uitslae` §8). `load_scope` = `used_in`.
 */
function ink_foundation_enqueue_uitslae_assets(): void {
	if ( ! class_exists( 'Ink\\Challenges\\ResultsRoute' ) || ! \Ink\Challenges\ResultsRoute::isResultsView() ) {
		return;
	}

	$theme = wp_get_theme();

	// The podium cards are the winner cards (watermark + tier layout), so they need their stylesheet.
	wp_enqueue_style(
		'ink-foundation-wenners',
		get_theme_file_uri( 'assets/css/wenners.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);

	wp_enqueue_style(
		'ink-foundation-uitslae',
		get_theme_file_uri( 'assets/css/uitslae.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);

	wp_enqueue_script(
		'ink-foundation-uitslae-tabs',
		get_theme_file_uri( 'assets/js/uitslae-tabs.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_uitslae_assets' );

/**
 * Stamp `data-audit-id="gedig-title"`/`"storie-title"` onto the rendered
 * `core/post-title` block on a single gedig, storie OR artikel
 * (Theme-Fidelity re-audit, page 3, Tier-1 measurement anchor — extended to
 * storie in the third pass, and to artikel in the fourth once
 * `reading-artikel.php` was rebuilt onto storie's shape). `wp:post-title` is a
 * dynamic core block with no static markup in the reading patterns to
 * hand-edit (unlike the badge/hint pills, which are plain `wp:paragraph`
 * blocks and carry the attribute directly in the pattern file) — this is
 * core's own per-block-name render filter (`render_block_core/{name}`).
 *
 * Artikel deliberately gets the literal string `"storie-title"`, NOT a new
 * `"artikel-title"` value — mirrors the design's own
 * `data-audit-id={isPoetry ? "gedig-title" : "storie-title"}` ternary, which
 * has no third branch: Article and Short Story share the identical id in
 * the design's own source.
 */
function ink_foundation_audit_id_reading_title( string $block_content ): string {
	if ( ! function_exists( 'is_singular' ) ) {
		return $block_content;
	}

	if ( is_singular( 'gedig' ) ) {
		$audit_id = 'gedig-title';
	} elseif ( is_singular( array( 'storie', 'artikel' ) ) ) {
		$audit_id = 'storie-title';
	} else {
		return $block_content;
	}

	$with_audit_id = preg_replace( '/<h1\b/', '<h1 data-audit-id="' . $audit_id . '"', $block_content, 1 );

	return null !== $with_audit_id ? $with_audit_id : $block_content;
}
add_filter( 'render_block_core/post-title', 'ink_foundation_audit_id_reading_title' );

/**
 * Stamp `data-audit-id="storie-paragraph"` onto the FIRST rendered paragraph
 * of a storie/artikel's `core/post-content` output (Theme-Fidelity third pass,
 * lees-storie, Tier-1 measurement anchor — extended to artikel in the fourth
 * pass, same "reuse storie's literal id" rationale as the title filter above).
 * `wp:post-content` is a dynamic core block with no static per-paragraph
 * markup to hand-edit.
 */
function ink_foundation_audit_id_reading_paragraph( string $block_content ): string {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( array( 'storie', 'artikel' ) ) ) {
		return $block_content;
	}

	$with_audit_id = preg_replace( '/<p\b/', '<p data-audit-id="storie-paragraph"', $block_content, 1 );

	return null !== $with_audit_id ? $with_audit_id : $block_content;
}
add_filter( 'render_block_core/post-content', 'ink_foundation_audit_id_reading_paragraph' );

/**
 * Stamp the reading-page byline (dynamic `core/avatar`, `core/post-author-name`,
 * `core/post-date`) and the storie/artikel prose wrapper (`core/post-content`'s
 * own `<div>`) with their fidelity-audit join keys
 * (docs/fidelity-remediation/maps/lees-storie.csv). The byline ids are generic
 * (`reading-*`, not page-prefixed) so every reading page that renders the same
 * byline shares them; the prose wrapper keeps the `storie-` literal of
 * {@see ink_foundation_audit_id_reading_paragraph()} (the design's
 * `.prose-literary` exists on the prose branch only).
 *
 * @param string              $block_content The rendered block.
 * @param array<string,mixed> $block         The parsed block.
 */
function ink_foundation_audit_id_reading_byline( string $block_content, array $block ): string {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( array( 'gedig', 'storie', 'artikel' ) ) ) {
		return $block_content;
	}

	$targets = array(
		'core/avatar'           => array( '/<img\b/', '<img data-audit-id="reading-byline-avatar"' ),
		'core/post-author-name' => array( '/<div\b/', '<div data-audit-id="reading-byline-name"' ),
		'core/post-date'        => array( '/<div\b/', '<div data-audit-id="reading-byline-date"' ),
	);

	if ( is_singular( array( 'storie', 'artikel' ) ) ) {
		$targets['core/post-content'] = array( '/<div\b/', '<div data-audit-id="storie-prose"' );
	}

	$name = $block['blockName'] ?? '';

	if ( ! is_string( $name ) || ! isset( $targets[ $name ] ) || str_contains( $block_content, $targets[ $name ][1] ) ) {
		return $block_content;
	}

	$with_audit_id = preg_replace( $targets[ $name ][0], $targets[ $name ][1], $block_content, 1 );

	return null !== $with_audit_id ? $with_audit_id : $block_content;
}
add_filter( 'render_block_core/avatar', 'ink_foundation_audit_id_reading_byline', 10, 2 );
add_filter( 'render_block_core/post-author-name', 'ink_foundation_audit_id_reading_byline', 10, 2 );
add_filter( 'render_block_core/post-date', 'ink_foundation_audit_id_reading_byline', 10, 2 );
add_filter( 'render_block_core/post-content', 'ink_foundation_audit_id_reading_byline', 10, 2 );

/**
 * Stamp the single-uitdaging title and the FIRST paragraph of its authored
 * opdrag (`core/post-content`) with their fidelity-audit join keys
 * (docs/fidelity-remediation/maps/uitdaging-enkel.csv). Both are dynamic core
 * blocks with no static markup in `reading-uitdaging.php` to hand-edit — same
 * mechanism as the reading-page filters above.
 *
 * @param string              $block_content The rendered block.
 * @param array<string,mixed> $block The parsed block.
 */
function ink_foundation_audit_id_uitdaging( string $block_content, array $block ): string {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( 'uitdaging' ) ) {
		return $block_content;
	}

	$targets = array(
		'core/post-title'   => array( '/<h1\b/', '<h1 data-audit-id="uitdaging-title"' ),
		'core/post-content' => array( '/<p\b/', '<p data-audit-id="uitdaging-prompt-body"' ),
	);
	$name    = $block['blockName'] ?? '';

	if ( ! is_string( $name ) || ! isset( $targets[ $name ] ) ) {
		return $block_content;
	}

	$with_audit_id = preg_replace( $targets[ $name ][0], $targets[ $name ][1], $block_content, 1 );

	return null !== $with_audit_id ? $with_audit_id : $block_content;
}
add_filter( 'render_block_core/post-title', 'ink_foundation_audit_id_uitdaging', 10, 2 );
add_filter( 'render_block_core/post-content', 'ink_foundation_audit_id_uitdaging', 10, 2 );

/**
 * Stamp the header `<nav>` with its fidelity-audit join key (maps/tuisblad.csv).
 * `wp:navigation` is dynamic. The theme has exactly one navigation block
 * (header-main.php); the menu toggle is our own button there (06-chrome §4).
 *
 * @param string $block_content The rendered block.
 */
function ink_foundation_audit_id_navigation( string $block_content ): string {
	$with_audit_id = preg_replace( '/<nav\b/', '<nav data-audit-id="header-nav"', $block_content, 1 );

	return null !== $with_audit_id ? $with_audit_id : $block_content;
}
add_filter( 'render_block_core/navigation', 'ink_foundation_audit_id_navigation' );

/**
 * Stamp the header template part's `<header>` with its join key: it is the design's
 * `<header>`. Template parts print their own wrapper, so a filter does it.
 *
 * @param string              $block_content The rendered block.
 * @param array<string,mixed> $block         The parsed block.
 */
function ink_foundation_audit_id_header_part( string $block_content, array $block ): string {
	if ( 'header' !== ( $block['attrs']['slug'] ?? '' ) ) {
		return $block_content;
	}

	$with_audit_id = preg_replace( '/<header\b/', '<header data-audit-id="header"', $block_content, 1 );

	return null !== $with_audit_id ? $with_audit_id : $block_content;
}
add_filter( 'render_block_core/template-part', 'ink_foundation_audit_id_header_part', 10, 2 );

/**
 * Stamp each header nav link's `<a>` with its fidelity-audit join key, keyed by
 * the link's authored URL, trailing slash included (06-chrome §2,
 * inc/header-nav.php). `/biblioteek/` pairs with the design's "Library"; `/opleiding/`
 * has no design nav counterpart (D1: SCOPE).
 *
 * @param string              $block_content The rendered block.
 * @param array<string,mixed> $block         The parsed block.
 */
function ink_foundation_audit_id_navigation_link( string $block_content, array $block ): string {
	$url      = $block['attrs']['url'] ?? '';
	$audit_id = is_string( $url ) ? ink_foundation_header_nav_audit_id( $url ) : null;

	if ( null === $audit_id ) {
		return $block_content;
	}

	$with_audit_id = preg_replace( '/<a\b/', '<a data-audit-id="' . $audit_id . '"', $block_content, 1 );

	return null !== $with_audit_id ? $with_audit_id : $block_content;
}
add_filter( 'render_block_core/navigation-link', 'ink_foundation_audit_id_navigation_link', 10, 2 );

/**
 * Auto-link bare URLs in a storie/artikel's prose body (Theme-Fidelity fourth
 * pass, docs/theme-fidelity-audit-handoff.md, 2026-09-05, item 10 — a genuine
 * product-owner-requested NEW feature, not a design fidelity fix; the design's
 * own sample prose bodies never contain a bare URL to diff against).
 *
 * Styled like the site footer's own nav-link recipe — confirmed live via
 * `getComputedStyle()` on a real footer link, NOT assumed: the footer's own
 * links render in `muted-text` (`#6B7280`, a genuine gray), never the sitewide
 * `elements.link` primary/brand-red default that every bare `<a>` gets
 * otherwise. `.ink-prose-link` sets `color:muted-text` explicitly (it can't
 * rely on inheriting the footer's color the way the footer's own links do,
 * since it isn't scoped inside the footer template part) PLUS a traditional
 * underline on top (the footer's own links carry no underline, so this is a
 * NEW class, not a reuse) PLUS a trailing "opens in new tab" icon glyph (the
 * same inline-SVG house style already used in `reading-storie.php`/
 * `reading-gedig.php`'s hint pills). `target="_blank" rel="noopener
 * noreferrer"` per the request.
 *
 * An earlier version of this feature let the primary/brand-red color bleed
 * through from `elements.link` (never overridden), which is also what made
 * the reading pages' avatar+name byline link render brand-red/underlined
 * once `isLink:true` was added to `wp:avatar`/`wp:post-author-name` in the
 * same pass — flagged by the product owner and fixed alongside this: the
 * byline link resets to `ink-text`/no-underline (`.wp-block-post-author-
 * name__link`/`.wp-block-avatar__link` in `theme.json`), matching what it
 * looked like before it became a link at all, while `.ink-prose-link` gets
 * its own explicit `muted-text` instead of quietly inheriting brand-red.
 *
 * Deliberately NOT applied to gedig: poetry has no free-form prose paragraphs
 * beyond a short dedication, and this filter is gated to storie/artikel only
 * (never fires on `wp:ink/gedig-body`'s own separate render path anyway, but
 * gated explicitly for clarity and defence-in-depth).
 *
 * Skips text already inside an `<a>` (split-and-rejoin on existing anchor
 * tags, only linkifying the non-anchor segments) so a URL a writer already
 * hand-linked is never double-wrapped.
 */
function ink_foundation_autolink_prose_urls( string $block_content ): string {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( array( 'storie', 'artikel' ) ) ) {
		return $block_content;
	}

	$segments = preg_split( '/(<a\b[^>]*>.*?<\/a>)/is', $block_content, -1, PREG_SPLIT_DELIM_CAPTURE );

	if ( ! is_array( $segments ) ) {
		return $block_content;
	}

	foreach ( $segments as $index => $segment ) {
		// Leave existing anchors (the odd-indexed capture groups) untouched.
		if ( 0 === strpos( $segment, '<a ' ) || 0 === strpos( $segment, '<a>' ) ) {
			continue;
		}

		// Only linkify text nodes. Tags (`<img src="https://…" srcset="…">`,
		// `<figure>`, `<iframe src>`, …) are split off and left untouched;
		// otherwise a URL inside an attribute gets wrapped in `<a>` and the
		// tag (e.g. every page-builder image block) renders as broken markup.
		$parts = preg_split( '/(<[^>]*>)/', $segment, -1, PREG_SPLIT_DELIM_CAPTURE );

		if ( ! is_array( $parts ) ) {
			continue;
		}

		foreach ( $parts as $part_index => $part ) {
			if ( '' === $part || '<' === $part[0] ) {
				continue;
			}

			$linked = preg_replace_callback(
				'/\bhttps?:\/\/[^\s<>"\']+/i',
				'ink_foundation_prose_link_markup',
				$part
			);

			if ( null !== $linked ) {
				$parts[ $part_index ] = $linked;
			}
		}

		$segments[ $index ] = implode( '', $parts );
	}

	return implode( '', $segments );
}
add_filter( 'render_block_core/post-content', 'ink_foundation_autolink_prose_urls' );

/**
 * Build one auto-linked `<a>` for {@see ink_foundation_autolink_prose_urls()}.
 * Trailing sentence punctuation (`.`, `,`, `)`, etc.) is peeled off the URL and
 * placed back outside the anchor, so "See https://ink.example." doesn't pull
 * the full stop into the link.
 *
 * @param array<int, string> $matches The regex match (index 0 = the raw URL).
 * @return string
 */
function ink_foundation_prose_link_markup( array $matches ): string {
	$url     = $matches[0];
	$trailer = '';

	if ( preg_match( '/^(.*?)([.,;:!?)\]]+)$/', $url, $trim_matches ) ) {
		$url     = $trim_matches[1];
		$trailer = $trim_matches[2];
	}

	$icon = '<svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false" aria-hidden="true" style="display:inline;vertical-align:-1px;margin-left:2px"><path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/></svg>';

	return '<a href="' . esc_url( $url ) . '" class="ink-prose-link" target="_blank" rel="noopener noreferrer">'
		. esc_html( $url ) . $icon . '</a>' . $trailer;
}

/**
 * Re-skin (not replace) WordPress core's OWN `wp-login.php?action=resetpass`
 * screen — the one auth screen this theme deliberately leaves as WordPress's
 * native `login_header()` markup rather than a custom page, because it carries
 * real WP-native interactive machinery (password-strength meter, "Generate
 * password") with no cheap equivalent to reproduce (Theme-Fidelity re-audit,
 * page 16 — the last page). See `assets/css/wp-login-brand.css`'s own
 * docblock for the full rationale + the hand-copied token values (this screen
 * renders standalone, no `wp_head`, so no `--wp--preset--*` custom properties
 * exist to `var()` against here).
 */
function ink_foundation_enqueue_wp_login_brand(): void {
	// Fidelity remediation Stage 4 (row 11): every core `wp-login.php` screen a
	// visitor can reach by GET — `lostpassword`, the plain login screen,
	// `checkemail=confirm`, `rp`/`resetpass` — is skinned, not just the reset
	// screen. The old `rp`/`resetpass`-only gate left `?action=lostpassword`
	// rendering stock admin chrome. `login_enqueue_scripts` fires only on
	// `wp-login.php`, so no further scope check is needed.
	$theme = wp_get_theme();

	wp_enqueue_style(
		'ink-foundation-wp-login-brand',
		get_theme_file_uri( 'assets/css/wp-login-brand.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);
}
add_action( 'login_enqueue_scripts', 'ink_foundation_enqueue_wp_login_brand' );

/**
 * Favicon: the ink-splat logo (assets/img/favicon.svg, primary colour), on the
 * front end, wp-login and wp-admin. A site icon set in Customizer/Settings wins.
 */
function ink_foundation_favicon(): void {
	if ( function_exists( 'has_site_icon' ) && has_site_icon() ) {
		return;
	}
	printf(
		'<link rel="icon" href="%s" type="image/svg+xml" />' . '
',
		esc_url( get_theme_file_uri( 'assets/img/favicon.svg' ) )
	);
}
add_action( 'wp_head', 'ink_foundation_favicon', 99 );
add_action( 'login_head', 'ink_foundation_favicon', 99 );
add_action( 'admin_head', 'ink_foundation_favicon', 99 );

/**
 * Swap WordPress core's own logo link/title on `wp-login.php` for INK's
 * (same screen as above) — `login_headerurl`/`login_headertext` are core's
 * own, documented seam for exactly this, no core markup touched.
 */
function ink_foundation_login_headerurl(): string {
	return home_url( '/' );
}
add_filter( 'login_headerurl', 'ink_foundation_login_headerurl' );

/**
 * Use the site name as the login logo text (matches the `login_headerurl` link above).
 */
function ink_foundation_login_headertext(): string {
	return get_bloginfo( 'name' );
}
add_filter( 'login_headertext', 'ink_foundation_login_headertext' );

/**
 * Enqueue the line-resonance client on a single gedig, storie or artikel (Story 7.3,
 * FR-26; extended 2026-09-06 to also drive the floating single-heart toggle).
 *
 * The reading-surface resonance widget attaches to the `[data-ink-line]` anchors
 * the ink/gedig-body block renders (gedig only) AND to the floating "enkel"
 * heart button `Ink\Engagement\ReactionTotals::toHtmlEnkel()` renders (gedig +
 * storie — a no-op `querySelector` miss wherever the relevant markup is absent),
 * writing both through the same `ink/v1/reaksie` REST endpoint. Business logic
 * stays server-side; this only ships the thin client + its config (REST root,
 * nonce, post id, the Afrikaans control label, the login URL for a guest's
 * floating-heart click).
 *
 * Post-Epic-19 fidelity pass: the design's gives each line ONE
 * heart toggle, not a picker of reaction types — so the client always sends the
 * single `hartjie` enum case (a safe, already-valid `Ink\Kernel\Reaction` case
 * for this write path, confirmed against `Ink\Engagement\ReactionController`) and
 * this config carries no `duim_op`/`wow` entries; that type choice never existed
 * in the design this control now matches. `reactedLines` is the aggregate list of
 * line/paragraph indexes that already carry a reaction from ANY reader — mirrors
 * `ink_foundation_enqueue_text_highlight_reactions()`'s `reactedParagraphs` — so
 * the persisted filled-heart state renders on page load for every visitor, not
 * just the ephemeral click that just resonated; the floating heart's initial
 * `is-active` state is seeded from this SAME list (its anchor is just another
 * index in it), not a second read.
 */
function ink_foundation_enqueue_line_reactions(): void {
	// Fidelity Stage 4 (rows 07/22 live bug): artikel renders the same `enkel`
	// floating heart (`reading-artikel.php`) and `ReactionTotals::firstAnchorFor()`
	// resolves its paragraph anchor, but this client was scoped to gedig/storie
	// only — the button was clickable and did nothing. Same scope as the heart.
	if ( ! function_exists( 'is_singular' ) || ! is_singular( array( 'gedig', 'storie', 'artikel', 'biblioteek_item' ) ) ) {
		return;
	}

	$theme   = wp_get_theme();
	$post_id = get_the_ID();

	wp_enqueue_script(
		'ink-foundation-line-reactions',
		get_theme_file_uri( 'assets/js/line-reactions.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-line-reactions',
		'inkLineReactions',
		array(
			'restUrl'      => esc_url_raw( rest_url( 'ink/v1/reaksie' ) ),
			// The work's own hartjie (one per member): the bottom heart, and implied by any line heart.
			'likeUrl'      => esc_url_raw( rest_url( 'ink/v1/hartjie' ) ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'postId'       => $post_id,
			'label'        => __( 'Merk hierdie reël', 'ink-foundation' ),
			'reactedLines' => ( $post_id && class_exists( '\\Ink\\Engagement\\ReactionStore' ) )
				? array_values( \Ink\Engagement\ReactionStore::indexesWithReactions( (int) $post_id ) )
				: array(),
			'loginUrl'     => esc_url_raw( home_url( \Ink\Accounts\AuthRedirects::LOGIN_URL_PATH ) ),
			'isGuest'      => ! is_user_logged_in(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_line_reactions' );

/**
 * Enqueue the text-selection highlighting client on a single storie OR artikel
 * (Theme-Fidelity fourth pass, docs/theme-fidelity-audit-handoff.md,
 * 2026-09-05, item 9 — REPLACES the removed
 * `ink_foundation_enqueue_text_highlight_reactions()`/`text-highlight-
 * reactions.js`, which reused gedig's whole-paragraph hartjie/duim_op/wow
 * REST-backed "resonance" mechanism — confirmed, on a fresh read of
 * the design's highlight component and panel, to be architecturally wrong:
 * The design's real storie/artikel interaction is select-text → "Highlight"
 * tooltip → confirm → add to an in-memory, session-local highlight list/
 * counter. No REST call, no login gate, no persistence — see
 * `highlightable-text.js`'s own docblock for the full citation).
 *
 * Now extended to artikel (the third pass had deliberately scoped this to
 * storie only, reasoning "no page-map row for lees-artikel" — moot now that
 * `reading-artikel.php` was rebuilt onto storie's exact shape, prose body
 * included).
 *
 * The Afrikaans control labels localised here (`highlightLabel`/
 * `panelTitleLabel`/`emptyLabel`/`removeLabel`) are NEW copy with no existing
 * `docs/ui-copy-translations.md` row — hand-authored in this pass, matching
 * this reading surface's established tone (e.g. gedig's "Merk hierdie reël"),
 * not run through the formal copy-debt translation-sheet pipeline. Flagged as
 * copy-debt for a future authoring pass, same as other minor new strings
 * logged elsewhere in `docs/theme-fidelity-rework-plan.md`.
 */
function ink_foundation_enqueue_highlightable_text(): void {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( array( 'storie', 'artikel', 'biblioteek_item' ) ) ) {
		return;
	}

	// Highlighting is a signed-in feature; a guest gets no tool and no hint.
	if ( ! is_user_logged_in() ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-highlightable-text',
		get_theme_file_uri( 'assets/js/highlightable-text.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-highlightable-text',
		'inkHighlightableText',
		array(
			'containerSelector' => '.ink-lees-storie__prose',
			'highlightLabel'    => __( 'Merk uit', 'ink-foundation' ),
			'panelTitleLabel'   => __( 'Jou uitgeligte gedeeltes', 'ink-foundation' ),
			'emptyLabel'        => __( 'Kies enige teks in die stuk om onvergeetlike gedeeltes uit te lig.', 'ink-foundation' ),
			'removeLabel'       => __( 'Verwyder hooglig', 'ink-foundation' ),
			'restUrl'           => esc_url_raw( rest_url( 'ink/v1/hooglig' ) ),
			'nonce'             => wp_create_nonce( 'wp_rest' ),
			'postId'            => (int) get_the_ID(),
			// The member's saved highlights on this piece, re-applied on load.
			'saved'             => class_exists( '\\Ink\\Engagement\\HighlightStore' )
				? \Ink\Engagement\HighlightStore::forUserPost( get_current_user_id(), (int) get_the_ID() )
				: array(),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_highlightable_text' );

/**
 * Enqueue the Gemeenskapsreaksie form client on a single work (Story 7.4, FR-27).
 *
 * The ink/gemeenskapsreaksies block renders the typed response form server-side;
 * this thin client posts it through the `ink/v1/gemeenskapsreaksie` REST endpoint
 * (the only feedback path). Loaded on the reading surfaces (gedig/storie/artikel).
 */
function ink_foundation_enqueue_gemeenskapsreaksie(): void {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( array( 'gedig', 'storie', 'artikel' ) ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-gemeenskapsreaksie',
		get_theme_file_uri( 'assets/js/gemeenskapsreaksie.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-gemeenskapsreaksie',
		'inkGemeenskapsreaksie',
		array(
			'restUrl'   => esc_url_raw( rest_url( 'ink/v1/gemeenskapsreaksie' ) ),
			'upvoteUrl' => esc_url_raw( rest_url( 'ink/v1/gemeenskapsreaksie/0/opstem' ) ),
			'nonce'     => wp_create_nonce( 'wp_rest' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_gemeenskapsreaksie' );

/**
 * Enqueue the leeslys save-toggle client on a single work (Story 7.7, FR-29).
 *
 * The ink/leeslys-knoppie block server-renders the toggle in its saved state;
 * this thin client flips it through the `ink/v1/leeslys` REST endpoint and shows
 * the human-authored confirmation toast. The two toast strings are authored
 * Afrikaans (ui-copy-translations.md 155/156), localised verbatim. Already
 * enqueued regardless of login state (gated on post type only) — the block now
 * renders for guests too (product-owner decision, post-Epic-19 follow-up), so
 * `loginUrl` (the shared `Ink\Accounts\AuthRedirects::LOGIN_URL_PATH`, never a
 * new hardcoded path) is always localised; the client only uses it for a guest's
 * `data-ink-guest` click. `errorText` (2026-09-06, the optimistic-UI fix — see
 * `leeslys.js`'s docblock) is new, hand-authored copy with no existing
 * `docs/ui-copy-translations.md` row; flagged as copy-debt for a future
 * authoring pass, same as other minor new strings logged elsewhere in
 * `docs/theme-fidelity-rework-plan.md`.
 */
function ink_foundation_enqueue_leeslys(): void {
	if ( ! function_exists( 'is_singular' ) || ! is_singular( array( 'gedig', 'storie', 'artikel', 'biblioteek_item' ) ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-leeslys',
		get_theme_file_uri( 'assets/js/leeslys.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-leeslys',
		'inkLeeslys',
		array(
			'restUrl'     => esc_url_raw( rest_url( 'ink/v1/leeslys' ) ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			'savedText'   => __( 'Gestoor na jou leeslys', 'ink-foundation' ),
			'removedText' => __( 'Verwyder van jou leeslys', 'ink-foundation' ),
			'errorText'   => __( 'Kon nie stoor nie. Probeer weer.', 'ink-foundation' ),
			'loginUrl'    => esc_url_raw( home_url( \Ink\Accounts\AuthRedirects::LOGIN_URL_PATH ) ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_leeslys' );

/**
 * Enqueue the vasgespelde-werke pin/unpin client on My Profiel (Story 9.5, FR-41).
 *
 * Root-cause fix (Phase-2 fidelity pass): `ink/vasgespel-bestuur` server-rendered
 * `.ink-vasgespel__knoppie` buttons with no client ever wired to flip them through
 * `ink/v1/vasgespel` — clicking fired no REST request at all. Loaded only on My
 * Profiel, mirroring the leeslys enqueue above.
 */
function ink_foundation_enqueue_vasgespel(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'my-profiel' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-vasgespel',
		get_theme_file_uri( 'assets/js/vasgespel.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-vasgespel',
		'inkVasgespel',
		array(
			'restUrl'      => esc_url_raw( rest_url( 'ink/v1/vasgespel' ) ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'pinnedText'   => __( 'Vasgespeld', 'ink-foundation' ),
			'unpinnedText' => __( 'Speld vas', 'ink-foundation' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_vasgespel' );

/**
 * Enqueue the volg/unfollow client on My Profiel + the public Skrywerprofiel
 * (Story 9.2, FR-38).
 *
 * Root-cause fix (Phase-2 fidelity pass, found while wiring the "Wie ek volg"
 * tab): `ink/volg-knoppie` server-renders `.ink-volg-knoppie` buttons with no
 * client ever wired to flip them through `ink/v1/volg` — the same missing-JS
 * shape as the vasgespel pin toggle above, just never previously caught because
 * My Profiel had no "Wie ek volg" list to click an unfollow button from.
 */
function ink_foundation_enqueue_volg(): void {
	$on_my_profiel     = function_exists( 'is_page' ) && is_page( 'my-profiel' );
	$on_skrywerprofiel = function_exists( 'is_author' ) && is_author();
	// The writer cards (Ontdek skrywers tab, Ledegids) carry a Volg toggle.
	$on_skrywer_cards = function_exists( 'is_page' ) && is_page( array( 'ontdek', 'ledegids' ) );

	if ( ! $on_my_profiel && ! $on_skrywerprofiel && ! $on_skrywer_cards ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-volg',
		get_theme_file_uri( 'assets/js/volg.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-volg',
		'inkVolg',
		array(
			'restUrl'       => esc_url_raw( rest_url( 'ink/v1/volg' ) ),
			'nonce'         => wp_create_nonce( 'wp_rest' ),
			'followText'    => __( 'Volg', 'ink-foundation' ),
			'followingText' => __( 'Volg tans', 'ink-foundation' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_volg' );

/**
 * Enqueue the "Wysig profiel" edit-modal client on My Profiel (My Profiel
 * rebuild §5.1).
 *
 * `ink/profiel-redigeer` server-renders the hidden modal + form, but nothing
 * ever wires the open/close interaction or the `ink/v1/profiel` save request —
 * the same missing-JS shape as the vasgespel/volg enqueues above. Loaded only
 * on My Profiel. Safe to load ahead of the identity-strip step embedding the
 * modal's trigger: `profiel-edit.js` no-ops entirely when `#ink-profiel-redigeer`
 * isn't present in the DOM.
 */
function ink_foundation_enqueue_profiel_edit(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'my-profiel' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-profiel-edit',
		get_theme_file_uri( 'assets/js/profiel-edit.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-profiel-edit',
		'inkProfielEdit',
		array(
			'restUrl'    => esc_url_raw( rest_url( 'ink/v1/profiel' ) ),
			'nonce'      => wp_create_nonce( 'wp_rest' ),
			// Copy-debt: the transient saving/error status text has no ratified
			// Afrikaans yet — flagged per the standard afrikaans-copy-debt-process
			// (docs/afrikaans-translation-sheet.md PROFIEL-REDIGEER-BESIG /
			// PROFIEL-REDIGEER-FOUT, docs/afrikaans-copy-worklist.md) rather than
			// invented here.
			'savingText' => __( 'Aan die werk...', 'ink-foundation' ),
			'errorText'  => __( 'Dit het nie gewerk nie. Probeer weer.', 'ink-foundation' ),
		)
	);

	// Shared ImageCrop dialog (profile photo round, cover image 3:1) + its My Profiel wiring
	// (pencil on the avatar and the "Foto en omslag" rows of "Wysig profiel").
	wp_enqueue_script(
		'ink-foundation-image-crop',
		get_theme_file_uri( 'assets/js/image-crop.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_enqueue_script(
		'ink-foundation-profiel-foto',
		get_theme_file_uri( 'assets/js/profiel-foto.js' ),
		array( 'ink-foundation-image-crop' ),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-profiel-foto',
		'inkProfielFoto',
		array(
			'fotoUrl'     => esc_url_raw( rest_url( 'ink/v1/profiel/foto' ) ),
			'omslagUrl'   => esc_url_raw( rest_url( 'ink/v1/profiel/omslag' ) ),
			'nonce'       => wp_create_nonce( 'wp_rest' ),
			// Copy from the design board "My profiel · Foto en omslag" (ImageCrop).
			'fotoTitle'   => __( 'Sny profielfoto', 'ink-foundation' ),
			'fotoHint'    => __( 'Sleep om te posisioneer.', 'ink-foundation' ),
			'omslagTitle' => __( 'Sny omslagfoto', 'ink-foundation' ),
			'omslagHint'  => __( 'Sleep om te posisioneer. Dit verskyn bo-aan jou openbare bladsy.', 'ink-foundation' ),
			'zoomText'    => __( 'Zoem', 'ink-foundation' ),
			'removeText'  => __( 'Verwyder foto', 'ink-foundation' ),
			'cancelText'  => __( 'Kanselleer', 'ink-foundation' ),
			'saveText'    => __( 'Stoor', 'ink-foundation' ),
			// Copy-debt: transient status text, not yet ratified Afrikaans.
			'savingText'  => __( 'Aan die werk...', 'ink-foundation' ),
			'errorText'   => __( 'Dit het nie gewerk nie. Probeer weer.', 'ink-foundation' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_profiel_edit' );

/**
 * Enqueue the "Merk alles as gelees" client on My Profiel (My Profiel rebuild
 * §5.8). `KennisgewingsSurface::toHtml()` server-renders the button + list, but
 * nothing wires the click through `ink/v1/kennisgewings` — the same
 * missing-JS shape as the vasgespel/volg/profiel-edit enqueues above. Loaded
 * only on My Profiel.
 */
function ink_foundation_enqueue_kennisgewings(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'my-profiel' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-kennisgewings',
		get_theme_file_uri( 'assets/js/kennisgewings.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	wp_localize_script(
		'ink-foundation-kennisgewings',
		'inkKennisgewings',
		array(
			'restUrl' => esc_url_raw( rest_url( 'ink/v1/kennisgewings' ) ),
			'nonce'   => wp_create_nonce( 'wp_rest' ),
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_kennisgewings' );

/**
 * Enqueue the My Profiel tab-toggle enhancement on My Profiel only (My Profiel
 * rebuild §5.2 — the 7-tab shell had no JS toggle before this).
 *
 * Progressive enhancement over the 7 stacked `[data-ink-profiel-panel]`
 * sections, mirroring `ink_foundation_enqueue_ontdek_assets()` above exactly —
 * see `profiel-tabs.js`'s own docblock. With this script disabled the 7
 * sections simply stack in ratified order.
 */
function ink_foundation_enqueue_profiel_tabs(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'my-profiel' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-profiel-tabs',
		get_theme_file_uri( 'assets/js/profiel-tabs.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	// The Lidmaatskap tab's "Skakel oor na …" label follows the picked term (cancel flow).
	wp_enqueue_script(
		'ink-foundation-lidmaatskap',
		get_theme_file_uri( 'assets/js/lidmaatskap.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_profiel_tabs' );

/**
 * Enqueue the My Profiel identity-strip + tab-shell stylesheet on My Profiel
 * only (My Profiel rebuild §6).
 *
 * `profiel.css` carries the identity strip's and tab shell's presentation —
 * before this file `my-profiel.php` rendered bare block markup with no
 * dedicated stylesheet at all, mirroring `reading.css`'s narrow,
 * single-page-scoped enqueue pattern. Deliberately near-empty for now (see the
 * file's own docblock) — the full design-fidelity styling pass is a later
 * build step.
 */
function ink_foundation_enqueue_profiel_assets(): void {
	if ( ! function_exists( 'is_page' ) || ! is_page( 'my-profiel' ) ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_style(
		'ink-foundation-profiel',
		get_theme_file_uri( 'assets/css/profiel.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_profiel_assets' );

/**
 * Enqueue the Skrywerprofiel "Deel" (share) client on an author archive.
 *
 * The button + its ratified Afrikaans labels are server-rendered by
 * {@see \Ink\Social\SkrywerProfiel::toHtml()} on `data-ink-deel-*` attributes;
 * this thin client only performs the clipboard write. Loaded only on the
 * public skrywer profile (`is_author()`), mirroring the pattern above.
 */
function ink_foundation_enqueue_skrywer_deel(): void {
	if ( ! function_exists( 'is_author' ) || ! is_author() ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_script(
		'ink-foundation-skrywer-deel',
		get_theme_file_uri( 'assets/js/skrywer-deel.js' ),
		array(),
		(string) $theme->get( 'Version' ),
		true
	);

	// The profile's page-scoped layout (fidelity Stage 4, row 06 — moved out of
	// theme.json `styles.css`); loads after the primitives it composes.
	wp_enqueue_style(
		'ink-foundation-skrywer',
		get_theme_file_uri( 'assets/css/skrywer.css' ),
		array( 'ink-foundation-primitives' ),
		(string) $theme->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_skrywer_deel' );

/**
 * Enqueue the home (Tuisblad) stylesheet on the front page only (Epic 19, §0.8).
 *
 * The file home.css holds ONLY the home page's own layout and decoration (the hero grid
 * and plus-pattern texture, the .ink-text-gradient accent, fade-up / hover-scale
 * motion, the card corner tints and crown watermark, the grids and per-element
 * rhythm, the CTA panel, and the prefers-reduced-motion base). Every primitive the
 * home markup uses — buttons and their sizes, cards, pills, headings, bands — is a
 * class from primitives.css, enqueued site-wide (Fidelity remediation Stage 3, R8).
 * Gated to the front page, versioned to the theme so cache-busting rides the theme
 * version. Presentation only — no business logic (three-layer separation holds).
 *
 * Also loads on the QA/component gallery page ({@see INK_FOUNDATION_QA_GALLERY_SLUG})
 * — that page renders the SAME home-page dynamic blocks (`ink/huidige-uitdaging`,
 * `ink/wenner-kollig`, `ink/uitgesoekte-bydraes`, `ink/borg-strook`) with fixture
 * data, so it needs the same stylesheet those blocks' markup is styled by. Any
 * future gallery addition that needs a DIFFERENT page's conditionally-enqueued
 * CSS must extend that page's own enqueue condition the same way (see
 * `patterns/qa-bloks.php` for the pattern).
 */
function ink_foundation_enqueue_home_assets(): void {
	$is_front = function_exists( 'is_front_page' ) && is_front_page();
	$is_qa    = function_exists( 'is_page' ) && is_page( INK_FOUNDATION_QA_GALLERY_SLUG );

	if ( ! $is_front && ! $is_qa ) {
		return;
	}

	$theme = wp_get_theme();

	wp_enqueue_style(
		'ink-foundation-home',
		get_theme_file_uri( 'assets/css/home.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);

	// The winner cards (ink/wenner-kollig) share their stylesheet with the Ontdek Wenners view.
	wp_enqueue_style(
		'ink-foundation-wenners',
		get_theme_file_uri( 'assets/css/wenners.css' ),
		array(),
		(string) $theme->get( 'Version' )
	);
}
add_action( 'wp_enqueue_scripts', 'ink_foundation_enqueue_home_assets' );

/**
 * === QA/component gallery — fixture-data pattern ===
 *
 * (Phase 2, Theme Visual-Fidelity rework — `docs/theme-fidelity-rework-plan.md`,
 * workstream B.) Several of INK's dynamic blocks need real WordPress content/data
 * to render anything — but nothing was seeded on the live site, so their visual
 * fidelity could never be checked. The QA gallery page
 * (`/` . INK_FOUNDATION_QA_GALLERY_SLUG, template `templates/page-qa-bloks.html`,
 * content `patterns/qa-bloks.php`) is a persistent, repo-tracked page that embeds
 * those blocks and feeds them realistic fixture data — a real committed template,
 * reusable by every future fidelity pass, not a throwaway.
 *
 * TWO fixture techniques are used, depending on whether the block's `ink-core`
 * class exposes a data-seam filter:
 *
 * 1. FILTER SEAM (preferred). Several blocks already read their payload through an
 *    `apply_filters()` seam with a live-query fallback (house style — see e.g.
 *    {@see \Ink\Challenges\CurrentChallenge::DATA_FILTER}). Hook that filter here,
 *    gated by {@see ink_foundation_is_qa_gallery()} so the fixture data can NEVER
 *    leak into a real page's rendering of the same block — every callback below
 *    returns the untouched `$data` argument (falling through to the block's own
 *    live/default behaviour) on every OTHER page. This is the pattern to reach for
 *    first: check the block's PHP class for a `*_FILTER` constant before seeding
 *    real content.
 * 2. REAL SEEDED WP CONTENT. When a block has no filter seam (e.g. the sponsor
 *    strip, `ink/borg-strook`, reads directly from `Campaign::activeSponsors()`
 *    with no seam to hook), the only option is real fixture posts living in this
 *    site's database — NOT tracked by git. Each such fixture is titled with the
 *    `QA FIXTURE — ` prefix so it is unmistakable in wp-admin lists and can never
 *    be confused with real editorial content. See the commit/session notes for
 *    exactly what was seeded. Epic-19 theme-fidelity rework finding: a live query
 *    has no way to tell such a fixture apart from real content, so it silently
 *    leaked onto every real page rendering the same block — see
 *    {@see \Ink\Kernel\QaFixture}, which every affected `ink-core` live-query class
 *    now consults to exclude fixtures by default. `ink/borg-strook` has no filter
 *    seam to gate a fixture-only PAYLOAD, so its exclusion is instead gated the
 *    other way round: {@see ink_foundation_qa_fixture_include_sponsors()} turns the
 *    exclusion back OFF, but only on this gallery page.
 *
 * TO ADD YOUR OWN PAGE'S HARD-TO-REACH BLOCK to this gallery in a future fidelity
 * pass: (a) check its `ink-core` class for a `*_FILTER` data seam — if one exists,
 * add a gated callback here following the three examples below; (b) if none
 * exists, seed real fixture WP content via wp-admin (browser), title-prefixed
 * `QA FIXTURE — `, and note it in your session report (it's DB state, not
 * git-tracked, and future sessions need to know it exists); (c) add your block to
 * `patterns/qa-bloks.php` with a clear section heading identifying it; (d) if your
 * block's styling lives in a conditionally-enqueued stylesheet (like `home.css`
 * below), extend that stylesheet's enqueue condition to also fire on the QA
 * gallery page, exactly as {@see ink_foundation_enqueue_home_assets()} does.
 */

/**
 * Whether the current request is rendering the QA/component gallery page.
 *
 * The single gate every fixture-filter callback below checks FIRST — fixture data
 * must never leak into a real page's rendering of these blocks. `is_page()` is
 * safe to call here: every callback only runs from inside block rendering
 * (`do_blocks()`/`render_block()`), which happens well after the main query has
 * resolved.
 */
function ink_foundation_is_qa_gallery(): bool {
	return function_exists( 'is_page' ) && is_page( INK_FOUNDATION_QA_GALLERY_SLUG );
}

/**
 * Fixture payload for `ink/huidige-uitdaging` (the weekly-challenge card, both the
 * compact hero-aside variant and the larger feature variant — same payload, the
 * block's own `variant` attribute picks the markup). Hooks
 * `Ink\Challenges\CurrentChallenge::DATA_FILTER`; shape per that class's
 * {@see \Ink\Challenges\CurrentChallenge::resolveCurrent()} payload.
 *
 * @param mixed $data The filter's incoming value (null unless another filter
 *                     already supplied a payload).
 * @return mixed
 */
function ink_foundation_qa_fixture_current_challenge( mixed $data ): mixed {
	if ( ! ink_foundation_is_qa_gallery() ) {
		return $data;
	}

	return array(
		'title'       => 'QA FIXTURE — Skryf ’n brief aan jou toekomstige self',
		'url'         => '#qa-fixture-huidige-uitdaging',
		'excerpt'     => 'Hierdie week nooi ons jou om ’n brief te skryf aan wie jy oor tien jaar hoop om te wees. Verken hoop, vrees en die pad wat voorlê — enige genre werk.',
		'deadline'    => '30 September 2026',
		'eyebrow'     => 'September-uitdaging',
		'entry_count' => 24,
	);
}
add_filter( 'ink_home_current_challenge', 'ink_foundation_qa_fixture_current_challenge' ); // Ink\Challenges\CurrentChallenge::DATA_FILTER.

/**
 * Fixture payload for `ink/wenner-kollig` (the winner spotlight). Hooks
 * `Ink\Challenges\FeaturedWinners::FEATURED_FILTER`; shape per that class's
 * {@see \Ink\Challenges\WinnersPost::featuredPayload()}.
 *
 * @param mixed $data The filter's incoming value (null unless another filter
 *                     already supplied a payload).
 * @return mixed
 */
function ink_foundation_qa_fixture_featured_winner( mixed $data ): mixed {
	if ( ! ink_foundation_is_qa_gallery() ) {
		return $data;
	}

	return array(
		'month' => 'Augustus',
		'theme' => 'Die Laaste Reën',
		'slots' => array(
			'goud-gedig' => array(
				'title'     => 'Die Laaste Reën',
				'url'       => '#qa-fixture-winner-1',
				'author'    => 'M. van der Merwe',
				'quote'     => 'Elke druppel het ’n storie gedra',
				'win_label' => '2de wen',
			),
			'storie'     => array(
				'title'  => 'Skadu’s van Somer',
				'url'    => '#qa-fixture-winner-2',
				'author' => 'J. Botha',
				'quote'  => 'Elke druppel het ’n storie gedra wat ek nooit geweet het ek moes vertel nie.',
			),
		),
	);
}
add_filter( 'ink_home_featured_winner', 'ink_foundation_qa_fixture_featured_winner' ); // Ink\Challenges\FeaturedWinners::FEATURED_FILTER.

/**
 * Fixture payload for `ink/uitgesoekte-bydraes` ("Die redakteur se keuse" featured
 * stream — one spanning featured card + three standard cards). Hooks
 * `Ink\Discovery\FeaturedStream::DATA_FILTER`; shape per that class's
 * {@see \Ink\Discovery\FeaturedStream::resolveStream()} payload.
 *
 * @param mixed $data The filter's incoming value (null unless another filter
 *                     already supplied a payload).
 * @return mixed
 */
function ink_foundation_qa_fixture_featured_stream( mixed $data ): mixed {
	if ( ! ink_foundation_is_qa_gallery() ) {
		return $data;
	}

	return array(
		array(
			'title'          => 'QA FIXTURE — Die Wind Onthou',
			'url'            => '#qa-fixture-bydrae-1',
			'category'       => 'Gedig',
			'read_minutes'   => 3,
			'excerpt'        => '’n Meditasie oor herinnering, geskryf in die stilte tussen twee reënseisoene.',
			'author'         => 'Anika Pretorius',
			'avatar_url'     => '',
			'hart_count'     => 128,
			'response_count' => 14,
		),
		array(
			'title'          => 'QA FIXTURE — Ligte in die Karoo',
			'url'            => '#qa-fixture-bydrae-2',
			'category'       => 'Storie',
			'read_minutes'   => 7,
			'excerpt'        => 'ʼn Reisende musikant vind onverwagte vriendskap in ’n klein Karoo-dorpie.',
			'author'         => 'Dawid Coetzee',
			'avatar_url'     => '',
			'hart_count'     => 76,
			'response_count' => 9,
		),
		array(
			'title'          => 'QA FIXTURE — Vaders en Seuns',
			'url'            => '#qa-fixture-bydrae-3',
			'category'       => 'Artikel',
			'read_minutes'   => 5,
			'excerpt'        => 'ʼn Eerlike blik op drie generasies mans en die woorde wat hulle nooit vir mekaar gesê het nie.',
			'author'         => 'Zanele Khumalo',
			'avatar_url'     => '',
			'hart_count'     => 54,
			'response_count' => 6,
		),
		array(
			'title'          => 'QA FIXTURE — Die Klavier wat Nooit Speel Nie',
			'url'            => '#qa-fixture-bydrae-4',
			'category'       => 'Storie',
			'read_minutes'   => 4,
			'excerpt'        => 'ʼn Erfstuk in die sitkamer word die stille getuie van ’n gesin se opgekropte hartseer.',
			'author'         => 'Pieter Human',
			'avatar_url'     => '',
			'hart_count'     => 39,
			'response_count' => 3,
		),
	);
}
add_filter( 'ink_home_featured_stream', 'ink_foundation_qa_fixture_featured_stream' ); // Ink\Discovery\FeaturedStream::DATA_FILTER.

/**
 * Fixture override for `ink/borg-strook` (the sponsor strip) — the "REAL SEEDED WP
 * CONTENT" technique's other half. This block has no `*_FILTER` data seam (it reads
 * `Campaign::activeSponsors()` directly), so `Ink\Sponsors\HomepageStrip` itself
 * EXCLUDES `QA FIXTURE — ` titled sponsors from every real page by default
 * (Epic-19 theme-fidelity rework finding: they were leaking onto the real Tuisblad).
 * This callback is the one place that turns that exclusion back OFF, gated to the
 * QA gallery page only, so the three real seeded fixture `borg` posts described in
 * `patterns/qa-bloks.php` stay visible there — their whole purpose.
 *
 * @param mixed $include The filter's incoming value (false unless another filter
 *                        already overrode it).
 * @return mixed
 */
function ink_foundation_qa_fixture_include_sponsors( mixed $include ): mixed {
	return ink_foundation_is_qa_gallery() ? true : $include;
}
add_filter( 'ink_borg_strook_include_fixtures', 'ink_foundation_qa_fixture_include_sponsors' ); // Ink\Sponsors\HomepageStrip::INCLUDE_FIXTURES_FILTER.

/**
 * Fixture override for `ink/borg-erkenning` (the Oor INK sponsor recognition
 * section) — same shape as {@see ink_foundation_qa_fixture_include_sponsors()},
 * added during the Epic-19 theme-fidelity re-audit (page 14, oor-ink). This block
 * has no `*_FILTER` data seam either (it also reads `Campaign::activeSponsors()`
 * directly), and — unlike the homepage strip — had NO exclusion at all before this
 * pass, so the same three real seeded `QA FIXTURE — ` `borg` posts leaked onto the
 * real `/oor-ink/` page (confirmed live). `Ink\Sponsors\RecognitionSection` now
 * excludes them the same way; this callback turns that exclusion back OFF, gated to
 * the QA gallery page only, reusing the SAME three seeded fixture posts (no new
 * fixture content needed — they already exist for the homepage strip).
 *
 * @param mixed $include The filter's incoming value (false unless another filter
 *                        already overrode it).
 * @return mixed
 */
function ink_foundation_qa_fixture_include_sponsors_erkenning( mixed $include ): mixed {
	return ink_foundation_is_qa_gallery() ? true : $include;
}
add_filter( 'ink_borg_erkenning_include_fixtures', 'ink_foundation_qa_fixture_include_sponsors_erkenning' ); // Ink\Sponsors\RecognitionSection::INCLUDE_FIXTURES_FILTER.

/**
 * Fixture override for `ink/opleiding-argief` (the Opleiding hub) — same
 * "turn the exclusion back on for this page only" shape as
 * {@see ink_foundation_qa_fixture_include_sponsors()}. This block has no
 * `*_FILTER` data seam either (a live paginated `WP_Query`,
 * {@see \Ink\Training\Hub::runQuery()}), so `Ink\Training\Hub` itself EXCLUDES
 * `QA FIXTURE — ` titled `opleiding_artikel` posts from every real page by
 * default (Epic-19 theme-fidelity rework finding: with only fixture-titled
 * `opleiding_artikel` posts existing on this dev site, 100% of the real
 * `/opleiding/` page's content was fixture data). This callback turns that
 * exclusion back OFF, gated to the QA gallery page only, so the three real
 * seeded fixture `opleiding_artikel` posts stay visible here for the featured
 * shelf + card-grid fidelity check.
 *
 * @param mixed $include The filter's incoming value (false unless another
 *                        filter already overrode it).
 * @return mixed
 */
function ink_foundation_qa_fixture_include_opleiding( mixed $include ): mixed {
	return ink_foundation_is_qa_gallery() ? true : $include;
}
add_filter( 'ink_opleiding_argief_include_fixtures', 'ink_foundation_qa_fixture_include_opleiding' ); // Ink\Training\Hub::INCLUDE_FIXTURES_FILTER.

/**
 * Fixture override for `ink/biblioteek-argief` (the Biblioteek archive) — same
 * "turn the exclusion back on for this page only" shape as
 * {@see ink_foundation_qa_fixture_include_opleiding()}. This block has no
 * `*_FILTER` data seam either (a live paginated `WP_Query`,
 * {@see \Ink\Library\Archive::runQuery()}), so `Ink\Library\Archive` itself
 * EXCLUDES `QA FIXTURE — ` titled `biblioteek_item` posts from every real page by
 * default (Epic-19 theme-fidelity rework finding, re-found during the biblioteek
 * re-audit: with only fixture-titled `biblioteek_item` posts existing on this dev
 * site, 100% of the real `/biblioteek/` page's content — including the "Uitgelig"
 * featured strip — was fixture data). This callback turns that exclusion back OFF,
 * gated to the QA gallery page only, so the three real seeded fixture
 * `biblioteek_item` posts stay visible here for the featured shelf + card-grid
 * fidelity check.
 *
 * @param mixed $include The filter's incoming value (false unless another
 *                        filter already overrode it).
 * @return mixed
 */
function ink_foundation_qa_fixture_include_biblioteek( mixed $include ): mixed {
	return ink_foundation_is_qa_gallery() ? true : $include;
}
add_filter( 'ink_biblioteek_argief_include_fixtures', 'ink_foundation_qa_fixture_include_biblioteek' ); // Ink\Library\Archive::INCLUDE_FIXTURES_FILTER.

/**
 * Fixture override for `ink/uitdaging-argief` (the Uitdagings list) — same
 * "turn the exclusion back on for this page only" shape as
 * {@see ink_foundation_qa_fixture_include_biblioteek()}. This block has no
 * `*_FILTER` data seam either (a live paginated `WP_Query`,
 * {@see \Ink\Challenges\Archive::runQuery()}), so `Ink\Challenges\Archive` itself
 * EXCLUDES `QA FIXTURE — ` titled `uitdaging` posts from every real page by
 * default (Epic-19 theme-fidelity re-audit finding: the archive query had NO
 * exclusion at all, so the real `/uitdaging/` page showed 3 QA FIXTURE cards
 * alongside the one real published challenge). This callback turns that
 * exclusion back OFF, gated to the QA gallery page only, so the three real
 * seeded fixture `uitdaging` posts stay visible here for the card-grid fidelity
 * check.
 *
 * @param mixed $include The filter's incoming value (false unless another
 *                        filter already overrode it).
 * @return mixed
 */
function ink_foundation_qa_fixture_include_uitdagings( mixed $include ): mixed {
	return ink_foundation_is_qa_gallery() ? true : $include;
}
add_filter( 'ink_uitdaging_argief_include_fixtures', 'ink_foundation_qa_fixture_include_uitdagings' ); // Ink\Challenges\Archive::INCLUDE_FIXTURES_FILTER.

/**
 * Register the core block style variations (card / button / emphasis / header /
 * footer).
 *
 * Fidelity remediation Stage 3 (README §4.7 step 5): a registered style's
 * `inline_style` must not restate a recipe that lives in
 * `assets/css/primitives.css`. The card and button variations are therefore
 * registered WITHOUT an inline_style — their CSS is the primitives recipe, bound
 * to the `.is-style-*` selector there (and loaded into the editor via
 * {@see ink_foundation_editor_primitives()}). The registrations stay so the
 * styles remain pickable in the editor and existing block markup keeps its
 * class. Header / footer / emphasis keep the composition-specific CSS that is
 * not a primitive recipe. Labels are Afrikaans, sentence case (Gate D).
 */
function ink_foundation_register_block_styles(): void {
	// Card: primitives `card` base (surface, border, radius 8, shadow-sm, p-6).
	register_block_style(
		'core/group',
		array(
			'name'  => 'card',
			'label' => __( 'Kaart', 'ink-foundation' ),
		)
	);

	// Card (details): the same card surface for core/details (FAQ accordions,
	// Lidmaatskap-blad, Story 4.4) — the group selector does not match a details block.
	register_block_style(
		'core/details',
		array(
			'name'  => 'card',
			'label' => __( 'Kaart', 'ink-foundation' ),
		)
	);

	// INK button variants (Epic 19, §0.1 / §9; Stage 3). All button recipes —
	// the shared base (inline-flex, gap 8, weight 500, radius 6, serif per
	// BTN-FONT), the four sizes, the colour layer, :hover, the :focus-visible ring
	// and :disabled — live in primitives.css, bound to
	// `.wp-block-button.is-style-<name> > .wp-block-button__link`. Size stays a
	// wrapper class (`ink-btn-sm|lg|xl`), because a block style is a single radio
	// axis and size x variant can't combine.
	// BTN-2 (no pill buttons): the legacy `pill` style is no longer registered.
	// The two on-dark variants are for the brand-gradient CTA band and the dark
	// community CTA band (primitives `button-primary on-dark` / `button-outline
	// on-dark`, LEG-1).
	$button_styles = array(
		'ink-primary'         => __( 'INK primêr', 'ink-foundation' ),
		'ink-outline'         => __( 'INK omlyn', 'ink-foundation' ),
		'ink-ghost'           => __( 'INK skim', 'ink-foundation' ),
		'ink-sage'            => __( 'INK salie', 'ink-foundation' ),
		'ink-sage-outline'    => __( 'INK salie omlyn', 'ink-foundation' ),
		'ink-on-dark'         => __( 'INK op donker', 'ink-foundation' ),
		'ink-outline-on-dark' => __( 'INK omlyn op donker', 'ink-foundation' ),
	);

	foreach ( $button_styles as $name => $label ) {
		register_block_style(
			'core/button',
			array(
				'name'  => $name,
				'label' => $label,
			)
		);
	}

	// INK card (Epic 19, §0.5): primitives `card feature` — radius 12, no shadow at
	// rest, reduced-motion-safe hover lift (translateY(-4px) + shadow.lg).
	register_block_style(
		'core/group',
		array(
			'name'  => 'ink-card',
			'label' => __( 'INK-kaart', 'ink-foundation' ),
		)
	);

	// INK header (Epic 19, §1) — the site-wide sticky header treatment. Applied
	// to the header pattern's outer group. Header CSS CANNOT live in home.css
	// (front-page-only); the header renders on every page, so its sticky /
	// translucent-surface / backdrop-blur / bottom-border / 64px-row treatment
	// ships here as a block-style inline_style (loads site-wide); the nav links
	// themselves are the primitives `nav-link` recipe (primitives.css). Token-only (Gate A); the surface/95 translucency uses
	// the color-mix convention with an opaque `surface` fallback first (§0.7).
	//
	// The `<header>` template part is the design's `<header>`: sticky, tint,
	// blur and border; the inner group is its `.container`. A `backdrop-filter` makes a
	// containing block for any `position:fixed` descendant. None exists since 06-chrome
	// retired core's overlay; a future one must not sit inside the header, or it sizes
	// against the row.
	register_block_style(
		'core/group',
		array(
			'name'         => 'ink-header',
			'label'        => __( 'INK kopstuk', 'ink-foundation' ),
			// `position:sticky` needs the template part: its parent, `.wp-site-blocks`, spans the
			// document, while the group's parent is only as tall as the group.
			'inline_style' => 'header.wp-block-template-part{'
				. 'position:sticky;'
				. 'top:0;'
				. 'z-index:50;'
				. 'border-bottom:1px solid var(--wp--preset--color--border);'
				. 'background-color:var(--wp--preset--color--surface);'
				. 'background-color:color-mix(in srgb, var(--wp--preset--color--surface) 95%, transparent);'
				. '-webkit-backdrop-filter:blur(4px);'
				. 'backdrop-filter:blur(4px);'
				. '}'
				// Tailwind's preflight, for the header only: the design's boxes are all border-box.
				. 'header.wp-block-template-part,header.wp-block-template-part *{box-sizing:border-box;}'
				// Now that the header genuinely sticks, it must clear WordPress's own
				// admin bar for signed-in users — the admin bar is `position:fixed` at
				// 32px tall above 782px, so a `top:0` sticky header slides underneath
				// it. Below 782px the admin bar is `position:absolute` (it scrolls
				// away), so the offset goes back to 0 there. Logged-out visitors are
				// unaffected: no `.admin-bar` class, no offset.
				. 'body.admin-bar header.wp-block-template-part{top:32px;}'
				. '@media screen and (max-width:782px){'
				. 'body.admin-bar header.wp-block-template-part{top:0;}'
				. '}'
				// The group is the design's `.container mx-auto px-4`; the row fills it.
				. '.wp-block-group.is-style-ink-header{'
				. 'max-width:1400px;'
				. 'margin-inline:auto;'
				. '}'
				. '.wp-block-group.is-style-ink-header .ink-header-row{'
				. 'flex-wrap:nowrap;'
				. 'gap:normal;'
				. 'width:100%;'
				. 'max-width:none;'
				. 'height:4rem;'
				. 'margin-inline:0;'
				. '}'
				. '.wp-block-group.is-style-ink-header .ink-header-row > .wp-block-navigation{'
				. 'position:static;'
				. 'flex-wrap:nowrap;'
				. '}'
				. '.wp-block-group.is-style-ink-header .ink-header-actions{'
				. 'display:flex;'
				. 'align-items:center;'
				. 'gap:var(--wp--preset--spacing--s-12);'
				. '}'
				. '.wp-block-group.is-style-ink-header .ink-header-brand{'
				. 'display:flex;'
				. 'align-items:center;'
				. 'gap:.625rem;'
				. 'color:var(--wp--preset--color--ink-text);'
				. 'text-decoration:none;'
				. '}'
				// Stage 4 (fidelity): the design's `<main>` starts flush under the sticky
				// header; WP's root blockGap put 24px between them on every page.
				. '.wp-site-blocks > header.wp-block-template-part + *{margin-block-start:0;}'
				// Wordmark: the design two-line lockup, fixed sizes (0.7rem / 1.3rem)
				// whatever the wrapper's font-size. Shared with the footer (both render on every page).
				. '.ink-wordmark{display:inline-flex;flex-direction:column;}'
				. '.ink-wordmark__small,.ink-wordmark__big{'
				. 'display:block;'
				. 'color:var(--wp--preset--color--ink-text);'
				. 'font-family:var(--wp--preset--font-family--display);'
				. 'font-weight:600;'
				. 'line-height:1.05;'
				. '}'
				. '.ink-wordmark__small{font-size:.7rem;}'
				. '.ink-wordmark__big{font-size:1.3rem;}'
				// Below 1024 the row is the logo and the menu toggle (the design;
				// 06-chrome H1, H2). ACCEPTED DIVERGENCE (owner, 2026-11-02): the design
				// switches at 768; INK's longer link list needs one clean row at every
				// width, so 1024 here, in primitives.css and in header-menu.js.
				. '@media (max-width:1023.98px){'
				. '.wp-block-group.is-style-ink-header .ink-header-row > .wp-block-navigation,'
				. '.wp-block-group.is-style-ink-header .ink-header-row > .ink-header-actions{display:none;}'
				. '}'
				. '@media (min-width:1024px){'
				. '.wp-block-group.is-style-ink-header .ink-header-row > .ink-icon-btn--menu{display:none;}'
				. '}'
				// The panel sits flush under the row. The header is sticky, so a panel
				// taller than a short screen scrolls inside itself or its end is
				// unreachable. The design has no such rule; disclosed, no effect at 390x844.
				. '.wp-block-group.is-style-ink-header > .ink-mobile-menu{max-width:none;margin:0;}'
				. '@media (max-width:1023.98px) and (max-height:640px){'
				. '.wp-block-group.is-style-ink-header > .ink-mobile-menu{box-sizing:border-box;max-height:calc(100dvh - 65px);overflow-y:auto;}'
				. '}'
				// Logo hover (the design: `transition-transform group-hover:rotate-12`
				// on the feather icon, triggered by hovering the whole logo Link).
				// The feather icon here is a sibling of — not wrapped by — the
				// site-title's own <a>, so there is no single link to hover; target
				// the shared `.ink-header-brand` lockup group instead (hovering
				// anywhere in the lockup, icon or text, rotates the icon).
				// DELIBERATE DIVERGENCE (owner, 2026-11-06): the logo tilts the other
				// way, anticlockwise (-12deg); the design tilts clockwise (rotate-12).
				. '.wp-block-group.is-style-ink-header .ink-header-feather{'
				. 'transition:transform .2s ease;'
				. '}'
				. '.wp-block-group.is-style-ink-header .ink-header-brand:hover .ink-header-feather{'
				. 'transform:rotate(-12deg);'
				. '}'
				// The nav links' muted colour, hover/focus colour, underline-slide and
				// focus ring are the primitives `nav-link` recipe (primitives.css binds
				// it to `.is-style-ink-header .wp-block-navigation-item__content`).
				. '@media (prefers-reduced-motion:reduce){'
				. '.wp-block-group.is-style-ink-header .ink-header-feather{transition:none;}'
				. '}',
		)
	);

	// INK footer (Epic 19, §10) — the site-wide footer treatment. Like the header,
	// the footer renders on EVERY page, so its treatment CANNOT live in home.css
	// (front-page-only): the secondary/30 band, 1px top border, 80px top margin, the
	// 4-column grid that collapses to one column < 768px, the brand row, and the
	// bottom bar + filled-terracotta heart all ship here as a block-style
	// inline_style (loads site-wide); the column links are the primitives
	// `nav-link footer` recipe (primitives.css). Token-only (Gate A);
	// the secondary/30 tint uses the color-mix convention with an opaque `secondary`
	// fallback first (§0.7).
	register_block_style(
		'core/group',
		array(
			'name'         => 'ink-footer',
			'label'        => __( 'INK voetstuk', 'ink-foundation' ),
			'inline_style' => '.wp-block-group.is-style-ink-footer{'
				. 'background-color:var(--wp--preset--color--secondary);'
				. 'background-color:color-mix(in srgb, var(--wp--preset--color--secondary) 30%, transparent);'
				. 'border-top:1px solid var(--wp--preset--color--border);'
				. 'margin-top:var(--wp--preset--spacing--s-80);'
				. '}'
				. '.wp-block-group.is-style-ink-footer .ink-footer-kolomme{'
				. 'display:grid;'
				. 'grid-template-columns:1fr;'
				. 'gap:var(--wp--preset--spacing--s-32);'
				. '}'
				. '@media (min-width:768px){'
				. '.wp-block-group.is-style-ink-footer .ink-footer-kolomme{grid-template-columns:repeat(4, 1fr);}'
				. '}'
				// Stage 4 (fidelity): the grid's default-layout blockGap pushed columns
				// 2–4 down 24px; the design's columns are top-aligned.
				. '.wp-block-group.is-style-ink-footer .ink-footer-kolomme > *{margin-block-start:0;}'
				// Wordmark: the design `text-lg` is 18/28; 14px text is 14/20 (`text-sm`).
				. '.wp-block-group.is-style-ink-footer .ink-footer-logo-link{display:flex;align-items:center;gap:.625rem;color:var(--wp--preset--color--ink-text);text-decoration:none;}'
				. '.wp-block-group.is-style-ink-footer .has-sm-font-size{line-height:1.25rem;}'
				. '.wp-block-group.is-style-ink-footer .ink-footer-handelsmerk{'
				. 'display:flex;'
				. 'flex-direction:column;'
				. 'gap:var(--wp--preset--spacing--s-16);'
				. '}'
				. '.wp-block-group.is-style-ink-footer .ink-footer-veer{'
				. 'display:inline-flex;'
				. 'color:var(--wp--preset--color--primary);'
				. '}'
				. '.wp-block-group.is-style-ink-footer .ink-footer-blurb{'
				. 'margin:0;'
				. 'line-height:1.625;' // The design `leading-relaxed`.
				. '}'
				. '.wp-block-group.is-style-ink-footer .ink-footer-kolom h3{'
				. 'margin:0 0 var(--wp--preset--spacing--s-16);'
				. '}'
				. '.wp-block-group.is-style-ink-footer .ink-footer-lys{'
				. 'list-style:none;'
				. 'margin:0;'
				. 'padding:0;'
				. 'display:flex;'
				. 'flex-direction:column;'
				. 'gap:var(--wp--preset--spacing--s-8);'
				// The design `text-sm text-muted-foreground` on the list (14/20 rows).
				. 'font-size:var(--wp--preset--font-size--sm);'
				. 'line-height:1.25rem;'
				. 'color:var(--wp--preset--color--muted-text);'
				. '}'
				// The column links are the primitives `nav-link footer` recipe
				// (primitives.css binds it to `.is-style-ink-footer .ink-footer-lys a`).
				. '.wp-block-group.is-style-ink-footer .ink-footer-onderbalk{'
				. 'margin-top:var(--wp--preset--spacing--s-40);'
				. 'padding-top:var(--wp--preset--spacing--s-24);'
				. 'border-top:1px solid var(--wp--preset--color--border);'
				. 'gap:var(--wp--preset--spacing--s-16);'
				. '}'
				// The design `flex-col items-center md:flex-row`: stacked and centred < 768px.
				. '@media (max-width:767px){'
				. '.wp-block-group.is-style-ink-footer .ink-footer-onderbalk{flex-direction:column;align-items:center;}'
				. '}'
				. '.wp-block-group.is-style-ink-footer .ink-footer-hart{'
				. 'display:inline-flex;'
				. 'align-items:center;'
				. 'gap:var(--wp--preset--spacing--s-4);'
				. 'margin:0;'
				. '}'
				. '.wp-block-group.is-style-ink-footer .ink-footer-hart__ikoon{'
				. 'color:var(--wp--preset--color--primary);'
				. '}',
		)
	);

	// Emphasis: an accented call-out treatment (left rule + tinted background).
	register_block_style(
		'core/group',
		array(
			'name'         => 'emphasis',
			'label'        => __( 'Klem', 'ink-foundation' ),
			'inline_style' => '.wp-block-group.is-style-emphasis{'
				. 'background-color:var(--wp--preset--color--secondary);'
				. 'border-left:var(--wp--preset--spacing--s-4) solid var(--wp--preset--color--primary);'
				. 'border-radius:var(--wp--custom--radius--md);'
				. 'padding:var(--wp--preset--spacing--s-24);'
				. '}'
				. '.wp-block-group.is-style-emphasis :where(p){'
				. 'font-family:var(--wp--preset--font-family--body);'
				. '}',
		)
	);
}
add_action( 'init', 'ink_foundation_register_block_styles' );

if ( ! function_exists( 'ink_foundation_term' ) ) {
	/**
	 * Theme-side bridge to the `ink-core` terminology registry (AD-10, Story 2.0).
	 *
	 * PHP patterns (`patterns/*.php`) render glossary labels through this bridge so
	 * they read from the same single source as `ink-core` — without hardcoding the
	 * Afrikaans literal in the theme. It is `function_exists`-guarded so the theme
	 * never fatals when `ink-core` is inactive (it returns the provided fallback).
	 * This is presentation infrastructure — a label lookup with a graceful degrade,
	 * not business logic (three-layer separation holds).
	 *
	 * Static block-template HTML (`templates/*.html`) cannot call PHP — it binds to
	 * the `ink/term` Block Bindings source registered by `ink-core` instead.
	 *
	 * @param string $key      Glossary concept key (e.g. 'gradering').
	 * @param string $fallback Returned when `ink-core` is not active.
	 * @return string The Afrikaans label, or the fallback.
	 */
	function ink_foundation_term( string $key, string $fallback = '' ): string {
		if ( function_exists( 'Ink\\ink_term' ) ) {
			return \Ink\ink_term( $key );
		}

		return $fallback;
	}
}

if ( ! function_exists( 'ink_foundation_uitdaging_cta_subtitel' ) ) {
	/**
	 * Presentation glue: the uitdaging closing-CTA subtitle ("Sluit aan by N
	 * skrywers…"), sourced from {@see \Ink\Challenges\SinglePage::ctaSubtitleHtml()}
	 * (Post-Epic-19 fidelity pass, workstream 6). Reads the round's entry count via
	 * {@see \Ink\Challenges\SinglePage::entryCount()} — no business logic in the
	 * theme (three-layer separation holds).
	 *
	 * @param int $uitdaging_id The uitdaging post id (`get_the_ID()` in the pattern).
	 * @return string Self-escaped HTML (a `<p>`), or '' when ink-core is inactive
	 *                or the round has no entries yet.
	 */
	function ink_foundation_uitdaging_cta_subtitel( int $uitdaging_id ): string {
		if ( ! class_exists( '\\Ink\\Challenges\\SinglePage' ) ) {
			return '';
		}

		return \Ink\Challenges\SinglePage::ctaSubtitleHtml(
			\Ink\Challenges\SinglePage::writerCount( $uitdaging_id )
		);
	}
}

if ( ! function_exists( 'ink_foundation_onboarding_complete' ) ) {
	/**
	 * Whether the current lid has completed/dismissed onboarding (Story 3.3).
	 *
	 * A thin presentation gate so the onboarding template can decide whether to
	 * show the flow — driving AC-1's one-time / no-re-nag behaviour without any
	 * business logic in the theme (it merely reads the `ink-core`-owned flag
	 * through the module's read surface). `class_exists`-guarded so the theme
	 * never fatals when `ink-core` is inactive — it then reports "not complete"
	 * (false), which is harmless presentation degradation.
	 *
	 * @return bool True once the lid has finished or skipped onboarding.
	 */
	function ink_foundation_onboarding_complete(): bool {
		if ( ! class_exists( 'Ink\\Accounts\\Onboarding' ) || ! function_exists( 'get_current_user_id' ) ) {
			return false;
		}

		return \Ink\Accounts\Onboarding::hasCompleted( get_current_user_id() );
	}
}

if ( ! function_exists( 'ink_foundation_onboarding_form_fields' ) ) {
	/**
	 * Echo the hidden form fields the onboarding skip/complete POST needs.
	 *
	 * Presentation glue only: the nonce field + the `admin-post` action hidden
	 * input, sourced from the `ink-core` {@see \Ink\Accounts\Onboarding} single
	 * source (never a duplicated literal). State-change discipline (nonce +
	 * own-record capability + sanitise) lives in the `ink-core` handler, not the
	 * theme. `class_exists`-guarded so the theme degrades to no fields (the form
	 * simply will not authorise) when `ink-core` is inactive — never fatals.
	 */
	function ink_foundation_onboarding_form_fields(): void {
		if ( ! class_exists( 'Ink\\Accounts\\Onboarding' ) ) {
			return;
		}

		wp_nonce_field(
			\Ink\Accounts\Onboarding::nonceAction(),
			\Ink\Accounts\Onboarding::nonceName()
		);

		printf(
			'<input type="hidden" name="action" value="%s" />',
			esc_attr( \Ink\Accounts\Onboarding::postAction() )
		);
	}
}

if ( ! function_exists( 'ink_foundation_skryf_model' ) ) {
	/**
	 * The Skryf submission-form view-model for the Skryf page pattern (Story 6.1).
	 *
	 * Presentation glue only: a read-through to the `ink-core` Submission facade
	 * ({@see \Ink\Submission\Api::formModel()}) so the Skryf pattern can render the
	 * DYNAMIC bits — the submittable bydrae types (with their Afrikaans nouns) and
	 * the form wiring (post action, field names) — WITHOUT any submission logic in
	 * the theme (three-layer separation). `class_exists`-guarded so the theme
	 * degrades to an empty model when `ink-core` is inactive — never a fatal.
	 *
	 * @return array<string, mixed> The form view-model, or an empty array.
	 */
	function ink_foundation_skryf_model(): array {
		if ( ! class_exists( 'Ink\\Submission\\Api' ) ) {
			return array();
		}

		return \Ink\Submission\Api::formModel();
	}
}

if ( ! function_exists( 'ink_foundation_skryf_form_fields' ) ) {
	/**
	 * Echo the hidden form fields the Skryf submission POST needs.
	 *
	 * Presentation glue only: the nonce field + the `admin-post` action hidden
	 * input, sourced from the `ink-core` {@see \Ink\Submission\SubmissionForm}
	 * single source. State-change discipline (nonce + logged-in + sanitise) lives
	 * in the `ink-core` handler, not the theme. `class_exists`-guarded so the theme
	 * degrades to no fields (the form simply will not authorise) when `ink-core` is
	 * inactive — never fatals.
	 */
	function ink_foundation_skryf_form_fields( int $edit_id = 0 ): void {
		if ( ! class_exists( 'Ink\\Submission\\SubmissionForm' ) ) {
			return;
		}

		wp_nonce_field(
			\Ink\Submission\SubmissionForm::nonceAction(),
			\Ink\Submission\SubmissionForm::nonceName()
		);

		// Edit mode (owner ruling D12): the work being edited and its own nonce.
		if ( $edit_id > 0 ) {
			wp_nonce_field(
				\Ink\Submission\SubmissionForm::editNonceAction( $edit_id ),
				\Ink\Submission\SubmissionForm::EDIT_NONCE_NAME,
				false
			);

			printf(
				'<input type="hidden" name="%s" value="%d" />',
				esc_attr( \Ink\Submission\SubmissionForm::FIELD_EDIT ),
				$edit_id
			);
		}

		printf(
			'<input type="hidden" name="action" value="%s" />',
			esc_attr( \Ink\Submission\SubmissionForm::postAction() )
		);
	}
}

if ( ! function_exists( 'ink_foundation_skryf_edit_model' ) ) {
	/**
	 * The edit-mode view-model for `/skryf/?wysig=<id>` (owner ruling D12): one of the viewer's own
	 * works, via {@see \Ink\Submission\Api::editModel()}. Empty when the work is not theirs to edit
	 * (the pattern then shows a notice and no form). `class_exists`-guarded.
	 *
	 * @param int $post_id The work.
	 * @return array<string, mixed>
	 */
	function ink_foundation_skryf_edit_model( int $post_id ): array {
		if ( ! class_exists( 'Ink\\Submission\\Api' ) ) {
			return array();
		}

		$model = \Ink\Submission\Api::editModel( $post_id );

		return is_array( $model ) ? $model : array();
	}
}

if ( ! function_exists( 'ink_foundation_skryf_typed' ) ) {
	/**
	 * What the member typed on a Skryf save that was refused (owner ruling D61), taken once so the
	 * form shows it again instead of the stored text. Empty when there is none. `class_exists`-guarded.
	 *
	 * @param int $edit The id of the work the form is opened for, 0 for a new work.
	 * @return array<string, mixed>
	 */
	function ink_foundation_skryf_typed( int $edit = 0 ): array {
		return class_exists( 'Ink\\Submission\\Api' ) ? \Ink\Submission\Api::typedText( $edit ) : array();
	}
}

if ( ! function_exists( 'ink_foundation_skryf_denied_type' ) ) {
	/**
	 * The type word source for the "you cannot edit this" screen (board SkryfWysigGeenToegang).
	 *
	 * Presentation glue: a read-through to {@see \Ink\Submission\Api::deniedType()}. The type slug
	 * of a published gedig, storie or artikel; '' for anything else (the screen then says "bydrae"),
	 * so the refusal never reveals what a draft or missing work is.
	 *
	 * @param int $post_id The work from `/skryf/?wysig=<id>`.
	 * @return string The type slug, or ''.
	 */
	function ink_foundation_skryf_denied_type( int $post_id ): string {
		if ( ! class_exists( 'Ink\\Submission\\Api' ) ) {
			return '';
		}

		return \Ink\Submission\Api::deniedType( $post_id );
	}
}

if ( ! function_exists( 'ink_foundation_skryf_success' ) ) {
	/**
	 * The success-screen view-model for a freshly published bydrae (Story 6.7).
	 *
	 * Presentation glue: a read-through to {@see \Ink\Submission\Api::successModel()}
	 * so the Skryf pattern can render "Jou [gedig/storie/artikel] is gepubliseer"
	 * after a plaas, without any logic in the theme. `class_exists`-guarded; returns
	 * an empty array when `ink-core` is inactive or the id is not a published bydrae
	 * (the pattern then just shows the form) — never a fatal.
	 *
	 * @param int $post_id The published bydrae id (from the post-plaas redirect).
	 * @return array<string, mixed> The success model, or an empty array.
	 */
	function ink_foundation_skryf_success( int $post_id ): array {
		if ( ! class_exists( 'Ink\\Submission\\Api' ) ) {
			return array();
		}

		$model = \Ink\Submission\Api::successModel( $post_id );

		return is_array( $model ) ? $model : array();
	}
}

if ( ! function_exists( 'ink_foundation_skryf_denial' ) ) {
	/**
	 * The Afrikaans publish-denial message for the Skryf gate (Story 6.8).
	 *
	 * Presentation glue: a read-through to {@see \Ink\Submission\Api::denialMessage()}
	 * (the Entitlement 4.7 access-denied copy) so the pattern can show the denial
	 * after a non-entitled plaas, without any gate logic in the theme.
	 * `class_exists`-guarded; empty string when `ink-core` is inactive.
	 *
	 * @return string The denial message, or ''.
	 */
	function ink_foundation_skryf_denial(): string {
		if ( ! class_exists( 'Ink\\Submission\\Api' ) ) {
			return '';
		}

		return \Ink\Submission\Api::denialMessage();
	}
}

if ( ! function_exists( 'ink_foundation_skryf_access_state' ) ) {
	/**
	 * The Skryf gating state for the viewer: 'uit', 'geen', 'verval' or 'aktief'
	 * (boards SkryfUit / SkryfIn / SkryfVerval / SkryfAktief).
	 *
	 * Presentation glue: a read-through to {@see \Ink\Submission\Api::accessState()}.
	 * Without ink-core it falls back to logged in/out only ('aktief' keeps the old
	 * behaviour of showing the form; the handler still gates a plaas).
	 *
	 * @return string The state.
	 */
	function ink_foundation_skryf_access_state(): string {
		if ( class_exists( 'Ink\\Submission\\Api' ) ) {
			return \Ink\Submission\Api::accessState();
		}

		return function_exists( 'is_user_logged_in' ) && is_user_logged_in() ? 'aktief' : 'uit';
	}
}

if ( ! function_exists( 'ink_foundation_membership_plans' ) ) {
	/**
	 * The lidmaatskap plan rows for the Lidmaatskap page pattern (Story 4.4, FR-7).
	 *
	 * Presentation glue only: a read-through to the `ink-core` Entitlement facade
	 * ({@see \Ink\Entitlement\Api::planRows()}) so the pricing-table pattern can
	 * surface DYNAMIC plan data — term label, the WooCommerce-resolved price, the
	 * sellability flag, and the WC/PayFast purchase URL — WITHOUT any plan business
	 * logic living in the theme (three-layer separation). The theme iterates the
	 * rows it is handed and renders them with token-only locked blocks; it computes
	 * nothing, hardcodes no price, and never re-queries WooCommerce. All plan
	 * shaping lives in `ink-core`'s `PlanPresenter` read-model.
	 *
	 * `class_exists`-guarded so the theme degrades gracefully to an empty list when
	 * `ink-core` is inactive — the pattern then renders its static labels without a
	 * live price/CTA, never a fatal.
	 *
	 * @return array<int, array{months:int, term_label:string, price:string|null, is_available:bool, purchase_url:string|null}>
	 */
	function ink_foundation_membership_plans(): array {
		if ( ! class_exists( 'Ink\\Entitlement\\Api' ) ) {
			return array();
		}

		return \Ink\Entitlement\Api::planRows();
	}
}

if ( ! function_exists( 'ink_foundation_renewal_plans' ) ) {
	/**
	 * The lidmaatskap renewal rows for the My Profiel renewal section (Story 4.5, FR-8).
	 *
	 * Presentation glue only: a read-through to the `ink-core` Entitlement facade
	 * ({@see \Ink\Entitlement\Api::renewalRows()}) so the renewal section pattern can
	 * surface DYNAMIC renewal data — term label, the WooCommerce-resolved price, the
	 * sellability flag, and the WC/PayFast purchase URL (the RENEW CTA target) — WITHOUT
	 * any plan business logic living in the theme (three-layer separation). The rows are
	 * the same 4.4 plan-row shape REUSED for renewal: "renew" at launch is the manual
	 * fixed-term purchase (renew = buy another fixed term via the 4.2 hand-off), with the
	 * default-on automatic-renewal box on the picker (ink-core RecurringBilling); there is
	 * no discount/savings field. The theme
	 * iterates the rows it is handed and renders token-only locked blocks; it computes
	 * nothing, hardcodes no price, and never re-queries WooCommerce.
	 *
	 * `class_exists`-guarded so the theme degrades gracefully to an empty list when
	 * `ink-core` is inactive — the section then renders its static term labels without a
	 * live price/CTA, never a fatal.
	 *
	 * @return array<int, array{months:int, term_label:string, price:string|null, price_display:string|null, is_available:bool, purchase_url:string|null}>
	 */
	function ink_foundation_renewal_plans(): array {
		if ( ! class_exists( 'Ink\\Entitlement\\Api' ) ) {
			return array();
		}

		return \Ink\Entitlement\Api::renewalRows();
	}
}

if ( ! function_exists( 'ink_foundation_gradering_badge' ) ) {
	/**
	 * The accessible writer-Gradering badge for the profile templates (Story 5.4, FR-14).
	 *
	 * Presentation glue only: reads the typed display view from the `ink-core`
	 * Tiers facade ({@see \Ink\Tiers\Api::gradingView()}) and renders a token-only
	 * badge. The grade LABEL is always rendered as text (a11y — never colour-only);
	 * the leading mark is decorative (`aria-hidden`). Meester carries the
	 * `ink-gradering--meester` modifier, which the theme maps to the brand
	 * `primary` (#EC3B13) token (NOT `danger`). Story 9.4 embeds this on the public
	 * Skrywerprofiel + private My Profiel.
	 *
	 * `class_exists`-guarded so the theme degrades to an empty string when
	 * `ink-core` is inactive — never a fatal. Computes nothing; all grade logic
	 * lives in `ink-core` (three-layer separation).
	 *
	 * @param int $user_id The writer (0 → current user).
	 * @return string The badge HTML, or '' when ink-core is inactive.
	 */
	function ink_foundation_gradering_badge( int $user_id = 0 ): string {
		if ( ! class_exists( 'Ink\\Tiers\\Api' ) ) {
			return '';
		}

		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		$view    = \Ink\Tiers\Api::gradingView( $user_id );

		return sprintf(
			'<span class="ink-gradering ink-gradering--%1$s"><span class="ink-gradering__mark" aria-hidden="true">&#9733;</span><span class="ink-gradering__label">%2$s</span></span>',
			esc_attr( $view->cssModifier() ),
			esc_html( $view->label )
		);
	}
}

if ( ! function_exists( 'ink_foundation_wenner_banier' ) ) {
	/**
	 * The accessible winner banner for a placed work (Story 12A.6, C9).
	 *
	 * Presentation glue only: reads the placement + per-tier banner markup from the
	 * `ink-core` Challenges presenter ({@see \Ink\Challenges\WinnerBanner::forPost()}),
	 * which carries the algehele-wenner/wenner variant + the `ink-gradering--{tier}`
	 * colour convention (Meester → `primary` #EC3B13) and pairs colour with a real text
	 * label (a11y — never colour-only). A non-placed work yields ''.
	 *
	 * `class_exists`-guarded so the theme degrades to '' when `ink-core` is inactive —
	 * never a fatal. All placement logic lives in `ink-core` (three-layer separation).
	 *
	 * @param int $post_id The entry (bydrae) post id (0 → current post).
	 * @return string The banner HTML, or '' when ink-core is inactive / the work didn't place.
	 */
	function ink_foundation_wenner_banier( int $post_id = 0 ): string {
		if ( ! class_exists( 'Ink\\Challenges\\WinnerBanner' ) ) {
			return '';
		}

		$post_id = $post_id > 0 ? $post_id : (int) get_the_ID();

		return \Ink\Challenges\WinnerBanner::forPost( $post_id );
	}
}

if ( ! function_exists( 'ink_foundation_gradering_wins_needed' ) ) {
	/**
	 * The private-My-Profiel "wins needed" subtext (Story 5.9, FR-14 / R3).
	 *
	 * Presentation glue only: reads the composed Afrikaans subtext from the
	 * `ink-core` Tiers facade ({@see \Ink\Tiers\Api::winsNeededSubtext()}) — e.g.
	 * "4 top 3 uitslae nodig om Silwer te bereik". Returns '' for a Goud/Meester
	 * writer (no next grade — hidden) or when ink-core is inactive. The threshold
	 * math + the `_n()` copy live in `ink-core`; the theme computes nothing. Story
	 * 9.4 places this near the 5.4 badge on the private My Profiel.
	 *
	 * @param int $user_id The writer (0 → current user).
	 * @return string The subtext (escaped), or '' when hidden/inactive.
	 */
	function ink_foundation_gradering_wins_needed( int $user_id = 0 ): string {
		if ( ! class_exists( 'Ink\\Tiers\\Api' ) ) {
			return '';
		}

		$user_id = $user_id > 0 ? $user_id : get_current_user_id();
		$subtext = \Ink\Tiers\Api::winsNeededSubtext( $user_id );

		return null === $subtext ? '' : esc_html( $subtext );
	}
}

if ( ! function_exists( 'ink_foundation_is_member_logged_in' ) ) {
	/**
	 * Whether the current viewer is a logged-in lid (Story 4.5 renewal-section gate).
	 *
	 * A thin presentation gate so the renewal section (and its interim host) renders the
	 * renew options only for a logged-in lid, and a "Teken in om te hernieu" fallback
	 * otherwise. This is NOT the submission-entitlement gate (that is Story 4.3/6.8,
	 * `Api::can_submit()`) — the renewal surface is open to any logged-in lid wishing to
	 * extend access; no entitlement logic lives in the theme. `function_exists`-guarded
	 * so the theme degrades to "logged out" (false) outside a WordPress runtime — never
	 * fatals.
	 *
	 * @return bool True when a logged-in lid is viewing.
	 */
	function ink_foundation_is_member_logged_in(): bool {
		if ( ! function_exists( 'is_user_logged_in' ) ) {
			return false;
		}

		return is_user_logged_in();
	}
}

if ( ! function_exists( 'ink_foundation_social_login_available' ) ) {
	/**
	 * Whether the social-login section should render on the auth surfaces (Story 3.5).
	 *
	 * Reads the `ink-core` R6 seam ({@see \Ink\Accounts\SocialLogin::isAvailable()})
	 * so the auth patterns can decide whether to paint the social section. R6 social
	 * login is a vetted-plugin seam — the theme carries NO OAuth, only this
	 * presentation gate. `class_exists`-guarded so the theme degrades to "no social
	 * section" (false) when `ink-core` is inactive — never fatals.
	 *
	 * @return bool True when a vetted social-login plugin is available.
	 */
	function ink_foundation_social_login_available(): bool {
		if ( ! class_exists( 'Ink\\Accounts\\SocialLogin' ) ) {
			return false;
		}

		return \Ink\Accounts\SocialLogin::isAvailable();
	}
}

if ( ! function_exists( 'ink_foundation_social_login_buttons' ) ) {
	/**
	 * Fire the render action the active social-login plugin hooks for its buttons.
	 *
	 * Presentation seam only: when a vetted plugin is available it paints its
	 * provider buttons by hooking {@see \Ink\Accounts\SocialLogin::BUTTONS_ACTION};
	 * when absent this emits nothing (graceful degradation — the e-mail auth path
	 * stays usable). The theme owns NO OAuth and reimplements no provider logic.
	 * `class_exists`-guarded so it never fatals when `ink-core` is inactive.
	 */
	function ink_foundation_social_login_buttons(): void {
		if ( ! class_exists( 'Ink\\Accounts\\SocialLogin' ) ) {
			return;
		}

		if ( ! \Ink\Accounts\SocialLogin::isAvailable() ) {
			return;
		}

		// The active vetted plugin hooks this action to paint its provider buttons.
		// Seam contract: a deploy-time integration must flip the availability filter
		// AND hook this action — with the filter true but nothing hooked (a
		// misconfiguration) the divider/consent chrome shows without buttons.
		do_action( \Ink\Accounts\SocialLogin::BUTTONS_ACTION );
	}
}

if ( ! function_exists( 'ink_foundation_icon' ) ) {
	/**
	 * Render an inline SVG icon — the shared theme icon convention (Epic 19, §0.9).
	 *
	 * The design carries a Lucide icon on nearly every button and card.
	 * The theme has no icon *system*: icons are hand-placed inline `<svg>` inside
	 * the button/card flex row (locked static patterns), or emitted by the
	 * `ink-core` block PHP in the dynamic sections. This helper standardises the
	 * markup so every hand-placed icon follows the same rules:
	 *
	 * - 16px (`size-4`), `stroke:currentColor` (Lucide icons are stroke-drawn, so
	 *   they inherit the button/link text colour), `fill:none`, viewBox `0 0 24 24`.
	 * - **Decorative by default** — `aria-hidden="true"` + `focusable="false"` so
	 *   assistive tech skips it (the adjacent visible label carries the meaning).
	 * - **Meaning-bearing icons** (a reaction count with no adjacent text, an
	 *   icon-only control) pass a non-empty `$label`; the icon then gets
	 *   `role="img"` + a `<title>` and is exposed to AT.
	 *
	 * This is presentation infrastructure — inert markup, no business logic
	 * (three-layer separation holds). `$paths` is trusted theme-authored SVG inner
	 * markup (path/circle/line elements), NOT user input.
	 *
	 * @param string $paths Inner SVG markup (e.g. Lucide `<path .../>` elements).
	 * @param string $label Accessible label; empty (default) = decorative.
	 * @return string The inline `<svg>` string.
	 */
	function ink_foundation_icon( string $paths, string $label = '' ): string {
		$open  = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="ink-icon"';
		$open .= '' !== $label
			? sprintf( ' role="img" aria-label="%1$s"><title>%1$s</title>', esc_attr( $label ) )
			: ' aria-hidden="true" focusable="false">';

		return $open . $paths . '</svg>';
	}
}

/**
 * Share image (Open Graph + Twitter card) on a reading page: the bydrae's main image, else the
 * site default (the site icon, the only site-wide raster INK has; none is emitted without one).
 * Worklist section 5.
 */
function ink_foundation_share_image_meta(): void {
	if ( ! is_singular( array( 'gedig', 'storie', 'artikel' ) ) ) {
		return;
	}

	$url = '';
	$id  = (int) get_post_thumbnail_id( (int) get_queried_object_id() );

	if ( $id > 0 ) {
		$src = wp_get_attachment_image_src( $id, 'full' );
		$url = is_array( $src ) ? (string) $src[0] : '';
	}

	if ( '' === $url && function_exists( 'get_site_icon_url' ) ) {
		$url = (string) get_site_icon_url( 512 );
	}

	if ( '' === $url ) {
		return;
	}

	printf(
		'<meta property="og:image" content="%1$s" />' . "\n" . '<meta name="twitter:card" content="summary_large_image" />' . "\n" . '<meta name="twitter:image" content="%1$s" />' . "\n",
		esc_url( $url )
	);
}
add_action( 'wp_head', 'ink_foundation_share_image_meta', 5 );
