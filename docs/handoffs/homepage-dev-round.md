# Handoff: homepage development round

**Written:** 2026-10-31. **For:** an agent with no knowledge of earlier sessions.

**Historical (round done).** The earlier design and the capture harness mentioned below were retired on 2026-12-01. The design reference is now the Claude Design canvas "INK Site Design". Process steps here that depend on the old design or harness are kept for history only.

**The job:** make the new site's homepage (Tuis) match the design, on real data, and keep it matching after a fresh migration.

**The one thing that matters most:** the owner has already paid for one full fidelity rework, because earlier agents built their own variations of the design and judged them by eye. **Do not build a variation. Do not improve on the design. Do not call anything "close enough".**

## Status after the round (2026-11-02): read this before §4 and §5

§4 "Where it stands now" and §5 describe the start of the round and are kept for history. What happened:

**Built** (code in `ink-core` and `ink-foundation`, all registered in code):
- Tuis in the owner's order: hero (challenge on the right, closed-round "Lees meer"), results banner (`ink/uitslae-banier`), InkPols (`ink/inkpols-tuis`), winner cards (`ink/wenner-kollig`), featured, sponsors, CTA. The old challenge/winner band is gone.
- Uitslae at `/uitdaging/<slug>/uitslae/` (endpoint, three tabs, judges' letter, honourable mentions, citation only with the author's opt-in) and the 301 from old result posts; the banner on the round page; the winner aside and response upvote and poem dedication on the reading pages.
- InkPols archive, issue page and admin (publish guard). Kompetisies (`kompetisie` and `eksterne_kompetisie` post types) and `/kompetisies/gala/<jaar>/`. Header with Kompetisies and the mobile menu below 1024. The Challenges page (`/uitdaging/`).
- Month-based round dates (a monthly round runs from the first to the last day of its month).

**Accepted** (capture gate: MISSING, STRUCTURE and DRIFT all 0, with accepted divergences disclosed in code): Tuis, Uitslae (all tabs), Lees (18 states, signed in and out), InkPols archive and issues, Kompetisies (all states), header, Challenges. The refresh proof passed on 2026-11-02: `migrate-all` clean, 54 URLs as expected, 68 of 68 gates (`migration-runbook.md`). **Acceptance of the winner cards and the podium is provisional: it was measured on test data that has since been removed** (the fixture scripts, `migration-runbook.md` "Test data"). Re-accept them on real data once the winner importer exists.

**Not accepted or still open:** the closed-round hero gate (fixture-driven) was removed, its last result was a failure at 768 (height only); `verify` is intermittent on `reading-response-author` width; sideways scroll at 390 on Kompetisies (526) and the issue page (422) should clear with real copy; Afrikaans copy-debt markers are unresolved; the footer is deferred; the owner still has to run `docs/migration-tools/tag-old-competitions.sql` on production before the next snapshot; the InkPols CSV holds dummy `Toets…` text that goes live (replace it before launch).

**Out of scope and still pending (separate work, `winner-cleanup.md`):** the winner cleanup, the **winner importer** (placements, Gradering snapshots and win records from the old result posts), the **Gradering fix** (Gedigte-only) and the competition exclusion are built (2026-11-03, `winner-cleanup.md` §2) and still to be proved on a real refresh. The demo winner filter in the theme's `functions.php` is to be deleted once real data flows. The 45 PHPCS errors are the last item in the worklist, to be triaged after everything else.

## 1. Read these first, in this order

1. `CLAUDE.md` in this repo and `../CLAUDE.md`: ground rules.
2. `docs/page-specs/`: the page build specs (especially `03-tuis.md`).
3. `docs/page-specs/04-inkpols.md`: for the InkPols section.
4. The `Main` board of the Claude Design canvas "INK Site Design": the design itself.

**Handover docs have been wrong about the design, including this one.** Read the code and the rendered page before stating what either side does. If the owner's description disagrees with anything, the owner wins.

## 2. Folders and words

| Name | What it is |
|---|---|
| Production, prod | ink.org.za, the live site. Never touched |
| `ink-vibe/` (this repo) | Theme `ink-foundation` and plugin `ink-core`. Not a running site. All changes go here |
| Claude Design canvas | "INK Site Design", the design. Source of truth for **visuals only** |
| dev, nuwe-ink | `https://nuwe-ink.local`, a Local by Flywheel site. It runs its own copy of the code and sees nothing until you deploy |
| `../migration-data/` | Migration inputs, outside the repo, read through `INK_MIGRATION_DATA_DIR`. Never copy them into the repo |

## 3. The fidelity rules, in practice

| Do | Never |
|---|---|
| Take style values from the rendered page | Take values from source files or screenshots |
| Read every file behind a section: template, parts, patterns, dynamic block classes | Conclude something is present or absent from a grep |
| Put buttons, cards, pills, forms, headings and bands in `primitives.css` only | Define or redefine a primitive in a page stylesheet |
| Respect in-code divergence comments | "Fix" a disclosed divergence, or add an undisclosed one |
| Report a genuinely new component to the owner | Invent a look for an element the design doesn't show |

**Routine mismatches: the design wins.** Don't ask the owner element by element. Escalate only real conflicts and scope questions.

**Copy is the exception.** The design's text is English and simplified. Afrikaans copy in this repo and the epics wins. Never ship the English and never translate it yourself. Copy you don't have gets a copy-debt marker (`docs/afrikaans-copy-worklist.md`, `docs/afrikaans-terms.md`).

### Permitted divergences from the design: this list is complete

1. **Four winner cards, not two** (D10): Goud Gedig + Storie, then Silwer Gedig + Artikel, as two side-by-side pairs. The second pair reuses the same card recipe. Disclose it in a code comment.
2. **Labels** (D11): "algehele wenner" / "wenner", from `Placements.php`. Not 1st/2nd/3rd. The actual position is still stored.
3. **Afrikaans copy** in place of the design's English.
4. **Real images only:** the design's placeholder magazine cover and `gala-*` photos don't ship.
5. **Divergences already disclosed in code comments** (for example the CTA band's bottom padding).
6. **InkPols** (`04-inkpols.md`): A4 covers instead of 3:4, no download buttons, naam instead of issue number and season.

Anything else you think should differ goes to the owner first.

## 4. What the homepage must be

Owner's ruling (2026-10-30), matching the canvas `Main` board:

**hero (intro left, active challenge right) → results banner → InkPols → four winner cards → featured writing (recent posts for now) → sponsors (the hand-made Borge posts) → CTA → footer**

Where dev differs, dev is wrong. The footer is known to be a mess and is deferred, so leave it alone.

### Where it stands now (read from the template and the rendered page, 2026-10-31)

| Section | State on dev |
|---|---|
| Hero | Exists (`patterns/hero.php`). Its right column holds `ink/huidige-uitdaging` (compact), but no challenge card rendered in the page I fetched, and that block collapses when no challenge is open. **Find out why** before assuming the markup is wrong: the migrated data may have no open round |
| Challenge + single winner band | Still in `templates/front-page.html` (`ink-feature-band`): the older design. **Remove it**; the challenge belongs in the hero only |
| Results banner | Missing |
| InkPols section | Missing. It is the only route to InkPols (D1) |
| Winner cards | One card, rendering nothing |
| Featured, sponsors, CTA | Present; not re-measured against the current design |

The data underneath: on dev there are **0 placements and 0 entry-Gradering snapshots**. `WinnersPost::featured()` returns a payload with no winners, so `FeaturedWinners::toHtml()` prints nothing. The theme's demo winner filter is already deleted (`ResultsPageTest` pins it).

**Dependency:** the Gradering fix and the winner importer are separate work, in `winner-cleanup.md` §7. They supply the placements and lifetime win counts. Until they land, the winner cards and the podium can't pass acceptance on real data.

**Test data (owner, 2026-11-01):** create test data on dev as needed to build and measure pages. Another refresh and cleanup round follows, which wipes it, so keep it out of the theme and plugin and list what you created. Acceptance on test data is provisional until step 7 passes.

## 5. The work, in order

Scope (owner, 2026-11-01): **WP1 Uitslae (without the Gradering fix), WP2 reading-page aside, WP3 Tuis, WP4 InkPols (archive, issue, home section), WP5 Kompetisies, WP6 header + Biblioteek/Opleiding headings** (specs in `docs/page-specs/`).

**Out of scope:** data cleanup, the Gradering fix and winner importer (`winner-cleanup.md`), and the footer (deferred). If something out of scope blocks you, tell the owner rather than widening the round.

1. **Write the build specs:** one per work package in `docs/page-specs/`: section spine, a data source per field, copy keys. **Give the owner all open design questions in one batch and wait for rulings before building.**
2. **Build the results page (N1, D5):** `/uitdaging/<slug>/uitslae/`, a rewrite endpoint and `templates/single-uitdaging-uitslae.html`, per the canvas. The old winners post 301s to it. Includes the judges' letter and honourable mentions (D8). Citations show only if the author opted in (D6). Reuse `Placements`, `ModeratorFeedback`, `WinnersPost`, `ResultPostLinker`; read them first.
3. **Build the homepage:** the section order in §4, new blocks `ink/uitslae-banier` and the InkPols section, four cards on real data, remove the old band. Pages are code: template + pattern + blocks, never `post_content`. Each new page stylesheet is layout only, with a load gate covering every consumer.
4. **Build the rest:** InkPols archive and issue per `page-specs/04-inkpols.md` (N2, N3; the home section shares the current-issue renderer, so build these first), the reading-page aside (N7), Kompetisies (N4; rulings D2–D4), then the header and Biblioteek/Opleiding headings (E4, E6).
5. **Accept** at 390, 768 and 1440: deploy, confirm with a cache-busted curl, and review against the canvas. Every difference is closed or recorded as an accepted divergence with a disclosure in code.
6. **Prove it survives a refresh:** restore the prod snapshot, run `migrate-all`, curl every new URL, and repeat step 5 with the same result. A page that only works on hand-edited data is not done.

## 6. Commands and environment (Windows 11)

- **Refresh PATH first in PowerShell:** `$env:Path = [Environment]::GetEnvironmentVariable('Path','Machine') + ';' + [Environment]::GetEnvironmentVariable('Path','User')`
- **WP-CLI and MySQL:** `node tools/local.mjs wp …`, `node tools/local.mjs mysql …`. Plain `wp` can't connect. Table prefix is `wpjj_`.
- **Deploy:** `node tools/deploy-to-local.mjs`, then `--apply`. Its LiteSpeed purge currently fails on the local SSL certificate, so purge by hand if the page looks stale.
- **Tests:** `composer test:unit`, `composer stan`, `composer cs`. PHPCS has 45 errors in total, a baseline older than the delta work (Accounts/AuthRedirects.php alone has 14: unslashed or unsanitised input and form data without a nonce check, probably false alarms). A re-run on 2026-11-02 counted 46, so treat the figure as about 45 and do not chase it. The old `MigrateAllTest` Windows quoting failure is fixed; the unit suite passes (1855 tests).
- **Temp files:** `./tmp/` only.
- **Git:** commit or push **only when the owner asks**. Commit message in `tmp/commit-msg.txt`, then `git commit -F`. **No `Co-Authored-By` trailers**, whatever your default says.

## 7. State of the repo

Run `git status` and `git log` first; nothing is pushed. Work on a branch.

The Gradering fix and the winner importer (`winner-cleanup.md`) are separate work; don't change `LegacyResultsParser.php` or the migration inputs from here.

## 8. Stale information to ignore

- Any mention of "1ste/2de/3de plek" as labels: withdrawn. Any mention of competitions as rounds: wrong. **Komps are not challenges** (owner, 2026-10-31); they work differently and have different prizes.
- (Stale: the 2026-11-02 refresh created 136 rounds, eight of them competition-like; see "Status after the round".)
- `inkpols-uitgawes.csv` holds the owner's real metadata (8 issues, 2026-11-03). Also, check whether CSS exists for `ink-inkpols*` classes before sharing renderers with the archive.

## 9. Mistakes already made, so you don't repeat them

- Agents repeated "the design drops the challenge card" from a handover. It was false, and the owner lost time correcting it. The challenge is in the hero.
- Agents presented differences from the design as open questions for the owner. They're bugs: fix them.
- Agents reported "done" from a partial check. **Say what you measured, on which viewports, and what you didn't.**
- The owner is direct and wants short answers: bullets or tables, no over-explaining. Make routine decisions yourself, and escalate only what's truly theirs.
