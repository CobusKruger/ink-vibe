<?php
/**
 * Terminology label registry — glossary-backed, single-source UI labels.
 *
 * @package Ink\Core
 */

declare(strict_types=1);

namespace Ink\I18n;

defined( 'ABSPATH' ) || exit;

/**
 * The single source for every code-rendered INK UI display LABEL (AD-10).
 *
 * INK's controlled vocabulary lives in `docs/afrikaans-terms.md` (the human
 * source of truth). This class is its MACHINE PROJECTION of the UI-term column:
 * each glossary concept maps to one literal `__( '<Afrikaans>', 'ink-core' )`
 * definition, so re-deciding a term's wording is a one-file edit here, not a
 * codebase-wide search-and-replace.
 *
 * Relationship to the glossary (AC-6):
 *  - The glossary remains the human source of truth; a term change is made there
 *    FIRST, then reflected here.
 *  - This registry projects only the UI-term column (display labels).
 *  - DB content (page bodies, nav menus, migrated posts) is OUT OF SCOPE — those
 *    term changes remain a `wp search-replace` operation.
 *
 * gettext / make-pot contract (AC-3): the map values are LITERAL `__()` calls,
 * so `wp i18n make-pot` extracts every label — this file IS the extraction
 * surface. NEVER wrap `__()` around a variable (`__( $label )`): make-pot cannot
 * extract a dynamic string. Dynamic resolution happens by KEY (see
 * {@see Terms::label()}); the only `__()` literals for these concepts live here.
 *
 * Source language (Story 1.10 / §14.15): the literals are Afrikaans, the gettext
 * SOURCE. `ink-core` ships no English `.mo`, so gettext returns the Afrikaans
 * source unchanged — the literal IS what a member reads.
 *
 * Boundary (AC-4): this registry governs DISPLAY LABELS only. Code IDs, CPT and
 * taxonomy slugs, and enum backing values remain the existing enum/constant
 * single-source ({@see \Ink\Kernel\Tier} and the slug constants registered in
 * Stories 2.1/2.2). The registry complements — does not replace — that rule.
 *
 * @package Ink\Core
 */
final class Terms {

	/**
	 * Concept-key → literal-`__()` label map (the seed from the UI-term column).
	 *
	 * Rebuilt on every call (NOT memoized) so a runtime `switch_to_locale()` is
	 * honoured. Under the no-English-`.mo` policy the Afrikaans source is returned
	 * regardless of locale, but rebuilding keeps the lookup correct if a future
	 * Afrikaans/community `.mo` is ever added. The map is small and gettext caches
	 * its own lookups, so the cost is negligible.
	 *
	 * @return array<string, string> Concept key → translated (Afrikaans) label.
	 */
	private static function map(): array {
		return array(
			// Core people / access concepts (afrikaans-terms.md Deel 1).
			'lid'                           => __( 'Lid', 'ink-core' ),
			'skrywer'                       => __( 'Skrywer', 'ink-core' ),
			'skrywer_plural'                => __( 'Skrywers', 'ink-core' ),
			'skrywer_genre_digkuns'         => __( 'Gedigte', 'ink-core' ),
			'skrywer_genre_prosa'           => __( 'Stories', 'ink-core' ),
			'skrywer_genre_artikels'        => __( 'Artikels', 'ink-core' ),
			'membership'                    => __( 'Lidmaatskap', 'ink-core' ),
			'betaalde_lid'                  => __( 'Betaalde lid', 'ink-core' ),
			'gratis_lid'                    => __( 'Gratis lid', 'ink-core' ),

			// Auth CTAs (Epic 19 fourth-pass fidelity fix, 2026-09-05, direct
			// product-owner instruction): the two logged-out header actions, the design's
			// "Sign in"/"Join Inkwell". "Meld aan" was a competing, inconsistent label
			// for the same sign-in concept scattered across the auth pages, the write
			// gate and the membership-renewal fallback — the PO's instruction was that
			// it "should always be 'teken in'", so every one of those call sites was
			// switched to read this key rather than its own bare literal (single-source,
			// same fix shape as the "werke" -> "skrywes" correction earlier this pass).
			// The route is /meld-aan (it was /teken-in for a while, and /meld-aan before that;
			// the old address redirects); this registry governs DISPLAY LABELS only (AC-4).
			// 2026-12 (design worklist section 2): the DISPLAY label is now "Meld aan".
			// The key keeps its name (call sites + route /meld-aan unchanged).
			'teken_in'                      => __( 'Meld aan', 'ink-core' ),
			'sluit_aan'                     => __( 'Sluit aan', 'ink-core' ),

			// Lidmaatskap plans (Story 4.1 — the three fixed-term aansluitingsopsies).
			// The plan noun + the fixed term-length display labels. The PRICE
			// (R60/R300/R600) is owned by the WooCommerce product (admin-editable),
			// never a label here; only the term LENGTH is INK-held (the fixed value
			// set, afrikaans-terms.md line 44–45). The member-facing plan PROSE
			// (descriptions / CTA) is human-authored in ui-copy-translations.md.
			'membership_plan'               => __( 'Aansluitingsopsie', 'ink-core' ),
			'membership_plan_plural'        => __( 'Aansluitingsopsies', 'ink-core' ),
			'term_1_month'                  => __( '1 maand', 'ink-core' ),
			'term_6_months'                 => __( '6 maande', 'ink-core' ),
			'term_12_months'                => __( '12 maande', 'ink-core' ),

			// Account-approval backstop (R6, Story 3.6 — OFF by default). These
			// labels surface ONLY when a redakteur enables the optional approval
			// queue; until then no member ever sees them (the frictionless UJ-1
			// path). Controlled-vocabulary projection of afrikaans-terms.md
			// "Rekening-goedkeuring" (redakteur-ratified). The full member-facing
			// PROSE (notice sentences, result messages, email bodies) is
			// human-authored in ui-copy-translations.md.
			'account_pending'               => __( 'Wag vir goedkeuring', 'ink-core' ),
			'account_approve'               => __( 'Keur goed', 'ink-core' ),
			'account_reject'                => __( 'Verwerp', 'ink-core' ),
			'account_approval_queue'        => __( 'Rekening-goedkeuringstou', 'ink-core' ),

			// Lidmaatskap status messages (Story 4.7, FR-9 — the four lid-family
			// access-state messages). These are the MACHINE PROJECTION of
			// `docs/afrikaans-terms.md` Deel 3 ("Stelsel- en statusboodskappe",
			// the curated status copy) — HUMAN-AUTHORED, copied VERBATIM, never
			// AI-translated and never invented here (afrikaans-terms.md remains
			// the source of truth; this is its projection). The four AC states
			// map one-to-one to these keys via {@see \Ink\Entitlement\MembershipStatus}:
			// status_active → Deel 3 "Lidmaatskapbevestiging"; status_expired →
			// "Lidmaatskap verval"; status_access_denied → "Toegang geweier (betaalde
			// lidmaatskap nodig)"; status_payment_failed → "Betaling misluk of
			// gekanselleer".
			// Consumed BY KEY (never inlined) via `Ink\Entitlement\Api::statusMessage()`
			// at the publish-denial point (Story 6.8) + the My Profiel / Skrywerprofiel
			// status surface (Story 9.4). They are full SENTENCES (not single-word
			// labels), but they remain controlled-vocabulary lid-family copy, so the
			// single-source registry rule applies the same way.
			'status_active'                 => __( 'Jou lidmaatskap is aktief. Jy kan nou werk plaas.', 'ink-core' ),
			'status_expired'                => __( 'Jou lidmaatskap het verval. Hernieu om werk te plaas.', 'ink-core' ),
			'status_access_denied'          => __( 'Slegs betaalde lede kan werk plaas. Sien aansluitingsopsies.', 'ink-core' ),
			'status_payment_failed'         => __( 'Jou betaling het misluk of is gekanselleer.', 'ink-core' ),

			// Writer Gradering (the progression system + grades).
			'gradering'                     => __( 'Gradering', 'ink-core' ),
			// Story 12.7: the Gradering audit-trail (tier-history) heading.
			'graderingsgeskiedenis'         => __( 'Graderingsgeskiedenis', 'ink-core' ),
			'brons'                         => __( 'Brons', 'ink-core' ),
			'silwer'                        => __( 'Silwer', 'ink-core' ),
			'goud'                          => __( 'Goud', 'ink-core' ),
			'meester'                       => __( 'Meester', 'ink-core' ),
			// Competition (used by discovery/winner labels, Story 5.5). Lowercase per
			// the glossary UI-term (a common noun, e.g. "Oktober Goud-wenner").
			'wenner'                        => __( 'wenner', 'ink-core' ),
			// Story 12.6: 1st-place placement (vs 'wenner' for 2nd/3rd). Lowercase
			// common-noun phrase per the glossary (e.g. "Desember algehele wenner").
			'algehele_wenner'               => __( 'algehele wenner', 'ink-core' ),

			// Contribution (general noun + the CPTs).
			'bydrae'                        => __( 'Bydrae', 'ink-core' ),
			'bydrae_plural'                 => __( 'Bydraes', 'ink-core' ),
			'gedig'                         => __( 'Gedig', 'ink-core' ),
			'gedig_plural'                  => __( 'Gedigte', 'ink-core' ),
			'storie'                        => __( 'Storie', 'ink-core' ),
			'storie_plural'                 => __( 'Stories', 'ink-core' ),
			'artikel'                       => __( 'Artikel', 'ink-core' ),
			'artikel_plural'                => __( 'Artikels', 'ink-core' ),
			'skryfwerk'                     => __( 'Skryfwerk', 'ink-core' ),
			'skryfwerk_plural'              => __( 'Skrywes', 'ink-core' ),
			'biblioteek_item'               => __( 'Biblioteek', 'ink-core' ),
			'biblioteek_item_plural'        => __( 'Biblioteek', 'ink-core' ),
			'opleiding_artikel'             => __( 'Hulpbronartikel', 'ink-core' ),
			'opleiding_artikel_plural'      => __( 'Hulpbronartikels', 'ink-core' ),
			'uitdaging'                     => __( 'Uitdaging', 'ink-core' ),
			'uitdaging_plural'              => __( 'Uitdagings', 'ink-core' ),
			// Story 12.1: challenge single-page surface (glossary lines 124-125).
			'sluitingsdatum'                => __( 'Sluitingsdatum', 'ink-core' ),
			'inskrywing'                    => __( 'Inskrywing', 'ink-core' ),
			'inskrywing_plural'             => __( 'Inskrywings', 'ink-core' ),
			// Story 12.1: open/closed challenge state + entries-list heading.
			'uitdaging_oop'                 => __( 'Oop', 'ink-core' ),
			'uitdaging_gesluit'             => __( 'Gesluit', 'ink-core' ),
			// Story 12.2: challenge theme/tema + list-page countdown labels.
			'tema'                          => __( 'Tema', 'ink-core' ),
			'uitdaging_sluit_vandag'        => __( 'Sluit vandag', 'ink-core' ),
			// Story 13.2: the InkPols magazine brand (proper noun — "die naam bly soos
			// is, dit is ’n handelsmerk") single-sources the archive heading.
			'inkpols'                       => __( 'InkPols', 'ink-core' ),
			'inkpols_uitgawe'               => __( 'Uitgawe', 'ink-core' ),
			'inkpols_uitgawe_plural'        => __( 'Uitgawes', 'ink-core' ),
			// Story 13.3: the direct-PDF fallback button (glossary "lees die uitgawe").
			'inkpols_lees_uitgawe'          => __( 'Lees die uitgawe', 'ink-core' ),
			// N2/N3: owner-supplied, final (`04-inkpols.md` §2).
			'inkpols_argief'                => __( 'Die Argief', 'ink-core' ),
			'inkpols_argief_teks'           => __( 'Al ons uitgawes, gratis beskikbaar om aanlyn te lees', 'ink-core' ),
			'lees_aanlyn'                   => __( 'Lees aanlyn', 'ink-core' ),
			'alle_uitgawes'                 => __( 'Alle uitgawes', 'ink-core' ),
			'in_hierdie_uitgawe'            => __( 'In hierdie uitgawe', 'ink-core' ),
			'alles'                         => __( 'Alles', 'ink-core' ),
			'vorige'                        => __( 'Vorige', 'ink-core' ),
			'volgende'                      => __( 'Volgende', 'ink-core' ),
			// WP5: competitions are not challenges (owner). D1 and the prod menu label.
			'kompetisie'                    => __( 'Kompetisie', 'ink-core' ),
			'kompetisie_plural'             => __( 'Kompetisies', 'ink-core' ),
			'eksterne_kompetisie'           => __( 'Eksterne Kompetisie', 'ink-core' ),
			'eksterne_kompetisie_plural'    => __( 'Eksterne Kompetisies', 'ink-core' ),
			'borg'                          => __( 'Borg', 'ink-core' ),
			'borg_plural'                   => __( 'Borge', 'ink-core' ),
			'kennisgewing'                  => __( 'Kennisgewing', 'ink-core' ),
			'kennisgewing_plural'           => __( 'Kennisgewings', 'ink-core' ),
			// Story 14.3/14.4: the sponsor-strip eyebrow + recognition-section title
			// (glossary line 171 "Die borgskapsblad → Ons borge"; ui-copy line 103).
			'borge_blad_titel'              => __( 'Ons borge', 'ink-core' ),
			// Story 14.4: the Oor INK recognition-section heading, thank-you body and
			// CTA (ui-copy SponsorsSection lines 104-106; authored Afrikaans, source of truth).
			'borge_afdeling_titel'          => __( 'Moontlik gemaak deur', 'ink-core' ),
			'borge_beskrywing'              => __( "As ’n niewinsgerigte organisasie steun ons op die gulhartigheid van ons borge om hierdie gemeenskap te laat floreer. Dankie dat jy in die krag van woorde glo.", 'ink-core' ),
			'word_borg'                     => __( "Word ’n borg", 'ink-core' ),

			// Engagement — structured community responses (Story 7.4, glossary line 157).
			'gemeenskapsreaksie'            => __( 'Gemeenskapsreaksie', 'ink-core' ),
			'gemeenskapsreaksie_plural'     => __( 'Gemeenskapsreaksies', 'ink-core' ),
			'lof'                           => __( 'Lof', 'ink-core' ),
			'insig'                         => __( 'Insig', 'ink-core' ),
			'voorstel'                      => __( 'Voorstel', 'ink-core' ),
			// Epic 19 lees-storie re-audit: the form's authored instruction line, curated
			// in docs/ui-copy-translations.md ("Gemeenskapsreaksies" table, "Instruksieteks")
			// but never wired into the render — single-sourced here so it stops being
			// Afrikaans-copy debt sitting unused in a doc.
			'gemeenskapsreaksie_instruksie' => __( "Deel ’n deurdagte reaksie — wat jou geraak het, wat jou verras het, of wat nog sterker kon gewees het.", 'ink-core' ),
			// Epic 19 lees-gedig re-audit: the textarea placeholder, curated in
			// docs/ui-copy-translations.md ("Gemeenskapsreaksies" table, "Plekhouer")
			// but never wired into the render — single-sourced here, same pattern as
			// 'gemeenskapsreaksie_instruksie' above.
			'gemeenskapsreaksie_plekhouer'  => __( 'Jou gedagtes oor hierdie stuk...', 'ink-core' ),
			'plaas'                         => __( 'Plaas', 'ink-core' ), // Recurring authored submit verb (Skryf + Gemeenskapsreaksie).
			'nou_net'                       => __( 'Nou net', 'ink-core' ), // Relative-timestamp "just now" case (Epic 19 lees-gedig pass).
			'leeslys'                       => __( 'Leeslys', 'ink-core' ), // Story 7.7 (glossary line 151).

			// Social — follow graph (Story 9.2, glossary lines 152-154, 187-188).
			'volg'                          => __( 'Volg', 'ink-core' ),
			'volg_tans'                     => __( 'Volg tans', 'ink-core' ),
			'volg_nie_meer'                 => __( 'Volg nie meer nie', 'ink-core' ),

			// Social — reading-page author card (Epic 19 lees-gedig fidelity pass,
			// curated in docs/ui-copy-translations.md, "Outeur-afdeling" table).
			// "werke" -> "skrywes" on a direct product-owner terminology correction
			// (2026-09-05): "'Sien alle werke' should be 'Sien alle skrywes' and
			// 'werke' generally should be 'skrywes' globally." The KEY is left as
			// `sien_alle_werke` deliberately — it is a stable internal identifier
			// consumed by callers, not visible copy, and renaming it would churn
			// call sites for no reader-facing gain.
			'sien_alle_werke'               => __( 'Sien alle skrywes', 'ink-core' ),

			// Social — pinned works (Story 9.5, ui-copy lines 281/702 "Speld vas" / "Vasgespeld").
			'vasgespel'                     => __( 'Speld vas', 'ink-core' ),
			'vasgespeld'                    => __( 'Vasgespeld', 'ink-core' ),

			// Social — member directory (Story 9.7, glossary line 162).
			'ledegids'                      => __( 'Ledegids', 'ink-core' ),

			// Sections.
			'biblioteek'                    => __( 'Biblioteek', 'ink-core' ),
			'opleiding'                     => __( 'Opleiding', 'ink-core' ),

			// Biblioteek hub — page-specific prose (canvas board Biblioteek, 2026-12-12; the straight
			// apostrophe in ’n is the owner's rule (2026-12-12): never the straight one).
			'biblioteek_h1'                 => __( "’n Skat van legendes en rare vondse", 'ink-core' ),
			'biblioteek_intro'              => __( "’n Gekureerde versameling van gedigte, vertellings, oordrywings en allerlei plesiere in Afrikaans", 'ink-core' ),

			// Opleiding hub — page-specific prose (docs/ui-copy-translations.md, curated
			// Afrikaans, "Opleiding-bladsy" section). 'opleiding' above is the eyebrow-badge
			// label (the official section name); the H1 + intro paragraph are distinct copy.
			'opleiding_h1'                  => __( 'Artikels en gidse oor die skryfkuns.', 'ink-core' ),
			'opleiding_intro'               => __( "’n Groeiende rak vol kort, sorgvuldige stukke oor digkuns, prosa en die redigering. Lees in enige volgorde — daar is geen sillabus nie, net jy en die bladsy.", 'ink-core' ),

			// Taxonomies (singular / plural).
			'genre'                         => __( 'Genre', 'ink-core' ),
			'genre_plural'                  => __( 'Genres', 'ink-core' ),
			'vaardigheid'                   => __( 'Vaardigheidsarea', 'ink-core' ),
			'vaardigheid_plural'            => __( 'Vaardigheidsareas', 'ink-core' ),
			'uitdagingsrondte'              => __( 'Uitdagingsrondte', 'ink-core' ),
			'uitdagingsrondte_plural'       => __( 'Uitdagingsrondtes', 'ink-core' ),
		);
	}

	/**
	 * Return the Afrikaans display label for a glossary concept key.
	 *
	 * Callers pass the KEY and never inline the literal. An unknown key fails
	 * safe: it returns the key itself (never a fatal, never an English string to
	 * a visitor) and, under `WP_DEBUG`, emits a developer notice so the missing
	 * concept is caught in development rather than shipped silently.
	 *
	 * @param string $key Glossary concept key (e.g. 'membership', 'gradering').
	 * @return string The label, or the key itself if unregistered.
	 */
	public static function label( string $key ): string {
		// Called-before-`init` guard (Story 17.4): the controlled-vocabulary labels
		// are `__()` literals resolved via the text domain loaded on `init`; calling
		// before `init` returns the untranslated source and trips `_doing_it_wrong`
		// on WP 6.7+. Surface the misuse in dev/CI without fataling in production.
		if ( ! did_action( 'init' ) ) {
			_doing_it_wrong(
				__METHOD__,
				sprintf( 'terminology label "%s" requested before the `init` hook; labels resolve on init.', esc_html( $key ) ),
				'ink-core 17.4'
			);
		}

		$map = self::map();

		if ( ! array_key_exists( $key, $map ) ) {
			if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				wp_trigger_error(
					__METHOD__,
					sprintf( 'unknown terminology key "%s".', $key ),
					E_USER_NOTICE
				);
			}

			return $key;
		}

		return $map[ $key ];
	}

	/**
	 * Whether a concept key is registered.
	 *
	 * @param string $key Glossary concept key.
	 */
	public static function has( string $key ): bool {
		return array_key_exists( $key, self::map() );
	}

	/**
	 * The full key → label map.
	 *
	 * The inspectable surface for the NFR-1 English-leak scan (Story 17.4): a
	 * deterministic list of every registered label to assert is Afrikaans.
	 *
	 * @return array<string, string>
	 */
	public static function all(): array {
		return self::map();
	}
}
