# 04 InkPols (magazine archive and issues)

Current state, written 2026-12-06 from the Claude Design canvas "INK Site Design" and the code as built (owner ruling D46). This file also holds what used to be `04-inkpols.md` (the owner's 2026-10-26 requirements and the migration), merged here. Canvas wins for visuals; the owner-supplied Afrikaans below wins over any board text.

## Purpose

INK's bimonthly magazine. Anyone can browse the archive and read an issue online in a page-turning viewer; there is no download. Issues are added by an editor in admin.

## Addresses

| Page | Address | Template -> pattern |
|---|---|---|
| Archive | `/inkpols/` (CPT archive of `inkpols_uitgawe`) | `archive-inkpols_uitgawe.html` -> `patterns/inkpols.php` |
| Issue | `/inkpols/<slug>/`, slug from the naam (`Julie/Augustus 2026` gives `julie-augustus-2026`) | `single-inkpols_uitgawe.html` -> `patterns/reading-inkpols.php` |
| Tuis section | `/` | `ink/inkpols-tuis`, see `03-tuis.md` |

InkPols is reachable only from the Tuis section: not in the header (D1) and not in the footer code (the Tuis board's footer lists an `InkPols` link; the footer is deferred).

## Boards

- **InkPols** (`Inkpols.dc.html`): the archive. The Tuis board (**Tuis**) holds the home section.
- **No board for a single issue.** The issue page (bar, viewer, contents, older/newer links) is built from the requirements below and the archive board's elements.

## Archive, in order (`ink/inkpols-argief`)

| # | Section | Data |
|---|---|---|
| 1 | Hero: eyebrow `InkPols`, h1 `Die Argief`, text `Al ons uitgawes, gratis beskikbaar om aanlyn te lees` | Terms |
| 2 | Current issue: tilted A4 cover (links to the issue), eyebrow `Nuutste uitgawe · {naam}`, titel (h2), teaser, three featured items (`tipe`, title, writer), `Lees aanlyn` | newest published issue by `datum` |
| 3 | Past issues: h2 `Alle uitgawes`, year chips (`Alles` first, then each year, newest first), card grid. Card: cover, naam, titel, three items, `Lees aanlyn` | all other published issues |

- Hidden past band with only one issue; with none, hero plus an empty card `Geen Uitgawes gevind nie.`
- Chips work in the browser (`inkpols-argief.js` toggles `hidden` and `aria-pressed` on cards by `data-jaar`); without JS every card shows.
- Order is by `ink_inkpols_issue_date`, never by publish date. At most 500 issues are read.

## Issue page, in order

1. Bar: `Terug na die argief`, naam (eyebrow), titel (h1) (`ink/inkpols-besonderhede`).
2. Reader (`ink/inkpols-leser`): the PDF in a Real3D Flipbook inside `ink-reader-frame`. Without the plugin: a read link `Lees die uitgawe` to the PDF; with no PDF nothing.
3. Contents (`ink/inkpols-inhoud`): `In hierdie uitgawe` with the three items, then `Vorige` (next-older, left) and `Volgende` (next-newer, right); on the oldest issue the left slot is an empty spacer.

## Tuis section

`ink/inkpols-tuis`: cream band, cover, eyebrow `InkPols · {naam}`, titel, teaser, `In hierdie uitgawe` list, `Lees aanlyn`, `Alle uitgawes` (to `/inkpols/`). Shares `CurrentIssue::toHtml()` with the archive (context `home`). Hidden with no published issue.

## States

Everything is open: signed out, member and lapsed members see the same pages and the viewer is not gated (`InkPols` code has no entitlement reference). Draft issues are not public.

## Data (one issue)

Required to publish, enforced in admin by `InkPols/PublishGuard.php` (a publish with any blank goes back to draft with an admin notice naming what is missing; skipped under WP-CLI):

| Field | Meta | Use |
|---|---|---|
| naam | post title | eyebrow everywhere; replaces issue number and season (none exist) |
| datum | `ink_inkpols_issue_date` | order, year chips |
| cover (A4) | `ink_inkpols_cover_id` | cover; also set as the featured image (social image) on save |
| PDF | `ink_inkpols_pdf_id` | the viewer |
| titel | `ink_inkpols_titel` | the h2 |
| beskrywing | `ink_inkpols_teaser` | teaser text |
| glans-1, 2, 3: titel, skrywer, tipe | `ink_inkpols_glans_{1,2,3}_{titel,skrywer,tipe}` | plain text describing something in the PDF; `tipe` is the editor's free text and is the kind label; not linked; order 1, 2, 3 (owner, 2026-11-03); a blank-titel item is left out |

The post type supports only title and thumbnail, so admin uses the classic screen with the field box (one save request) and the single has no body section. Cover and PDF use the media picker.

## Migration (before go-live only)

`wp ink migrate-inkpols` (step of `migrate-all`; `InkPols/Migration.php`) reads `../migration-data/inkpols-uitgawes.csv` (`docs/migration-data.md`) once and creates one issue per row: `naam`, `slug` (set explicitly), `datum` (also the publish date), `pdf`, `voorblad`, `titel`, `beskrywing`, nine glans cells, `ou_url` (feeds the 301 from the old root Page). A row missing a required field becomes a draft with a warning; unusable rows are skipped. Old issue Pages are trashed once their issue is published; the old `/inkpols/` Page is trashed on every run. After the cutover the CSV is finished: every new issue is added and edited in admin under InkPols, and `--force` is for rehearsals only (it would overwrite site edits). The dev refresh currently holds seven issues with "Toets..." dummy text until the owner replaces the CSV.

## Copy (owner-supplied, final)

`InkPols`, `Die Argief`, `Al ons uitgawes, gratis beskikbaar om aanlyn te lees`, `Nuutste uitgawe`, `Lees aanlyn`, `Alle uitgawes`, `In hierdie uitgawe`, `Vorige`, `Volgende`, `Alles`, `Terug na die argief`, `Lees die uitgawe`. All are in `ink-core/src/I18n/Terms.php` except `Nuutste uitgawe` (`CurrentIssue`) and `Terug na die argief` (`SingleIssue`).

## Deviations from the boards

Disclosed in code (`CurrentIssue`, `HomeSection`, `SingleIssue`): A4 covers instead of 3:4; no download or PDF button anywhere (owner); naam instead of issue number and season; real Real3D viewer where the design had a placeholder.

## Code

`ink-core/src/InkPols/{Api,Archive,CurrentIssue,HomeSection,Issue,Migration,Module,PublishGuard,SingleIssue,Viewer}.php`; `Content/{PostTypes,FieldSets}.php`; theme `patterns/{inkpols,reading-inkpols}.php`, `assets/css/inkpols.css` and `assets/js/inkpols-argief.js` (css on the archive, the single and the front page; js on the archive only; `functions.php` `ink_foundation_enqueue_inkpols_assets`).

## Tests

`tests/Unit/InkPols/{ApiTest,ArchiveTest,HomeSectionTest,InkPolsTemplateTest,IssueTest,MigrationTest,PublishGuardTest,SingleIssueTest,ViewerTest}`, plus `Content/FieldSetsTest`. Browser check for a new issue: add one through admin, confirm it is current on `/inkpols/` and Tuis with no CLI step, and that a blank field keeps it a draft. Visual acceptance is the owner's review against the board on nuwe-ink.
