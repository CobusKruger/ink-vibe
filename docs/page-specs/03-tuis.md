# 03 Tuis (home)

Current state, written 2026-12-06 from the Claude Design canvas "INK Site Design" and the code as built (owner ruling D46). Canvas wins for visuals; Afrikaans copy in code and the rulings wins over board text.

## Purpose

Front door: introduce INK, show the live challenge, the latest notice, the latest InkPols issue, the latest winners and recent writing, and send visitors to read or to write.

## Address

`/` (static front page, ID 37; `SystemPages` route `front-page` = core). Template `templates/front-page.html`. Page is code, not `post_content`.

## Board

**Tuis** (`Main.dc.html`, signed-out capture). Header and footer are the chrome spec's (`06-chrome.md`); the footer is deferred.

## Sections, in order

Order is the owner's (2026-10-30; `ink-vibe/CLAUDE.md` "Tuis order"). Each ink-core block owns its band and renders nothing when it has nothing to show. The template pins block gap to 0, so sections sit edge to edge.

| # | Section | Block / pattern | Data |
|---|---|---|---|
| 1 | **Hero.** Left: badge `Waar woorde lesers vind`, h1 `Stories wat verdien om gelees en gekoester te word` (gradient phrase), paragraph, buttons `Begin lees` (to `/ontdek/`) and `Deel jou werk` (to `/skryf/` when a member is signed in, else `/meld-aan/?terug=...`). Right: current-challenge card | `patterns/hero.php` + `ink/huidige-uitdaging` (variant `kompak`) | `Challenges\CurrentChallenge` |
| 2 | **Notice banner**: `Kennisgewing · 14 Nov 2026`, notice title, `Lees die kennisgewing`; the whole panel links to the notice's destination | `ink/kennisgewing-banier` | `Notices\Notices::latest()`; hidden with no notice |
| 3 | **InkPols**: cover, eyebrow `InkPols · {naam}`, titel (h2), teaser, `In hierdie uitgawe` with three featured items, `Lees aanlyn`, `Alle uitgawes` | `ink/inkpols-tuis` | `InkPols\Api::latestPublishedIssue()`; hidden with no published issue. Spec: `04-inkpols.md` |
| 4 | **Winners**: eyebrow `{Maand}-uitdaging · "{tema}"`, h2 `Onlangse wenners`, five cards, link tile `Lees vorige wenners →` | `ink/wenner-kollig` | Latest results announcement's round (`WinnersPost::featured()`, filter `ink_home_featured_winner`); hidden with no winner |
| 5 | **In die kollig** (eyebrow `Die redakteur se keuse`, link `Sien alle skrywes` to `/ontdek/`, repeated under the grid on mobile as `Sien alle skrywes →`): eight cards, then `Leer verder →` to `/opleiding/` | `patterns/featured-grid.php` -> `ink/uitgesoekte-bydraes` | `Discovery\FeaturedStream`: newest published gedig/storie/artikel (QA fixtures skipped), read time, hearts, response count; hidden when empty |
| 6 | **Borge** (eyebrow `Ons borge`, h2 `Moontlik gemaak deur`, chips per tier, `Word ’n borg` to the contact page) | `patterns/borg-strook.php` -> `ink/borg-strook` | `Sponsors\HomepageStrip`: active `borg` posts (campaign window open); hidden with none |
| 7 | **CTA band**: h2 `Jou woorde verdien lesers`, text, `Begin vandag skryf` (same destination rule as the hero button) and `Ontdek stories` (`/ontdek/`) | `patterns/cta-band.php` | none |

### Hero card (section 1)

- Round: the open round, else the newest (owner, 2026-11-01: if there is no new challenge yet the site keeps showing the last one). A monthly round runs from the first to the last day of its month; the month comes from the title, verified against the post date (`Challenges\Cadence`). Never treat the missing deadline as missing data.
- Open: badge `{Maand}-uitdaging`, `Sluit 30 Nov` plus per-type counts (`2 gedigte · 2 artikels`, zero counts dropped), the theme in quotes, excerpt, button `Skryf in`. Closed (newest round, past its close): no `Sluit`, button `Lees meer`.
- Fixture-titled rounds (`QA FIXTURE — `) are skipped.

### Winner cards (section 4)

- Pairs, Gedig left: Goud Gedig + Storie; Silwer Gedig + Artikel; Brons Gedig + the link tile `Lees vorige wenners →` (`/ontdek/?werke_sorteer=wenners`). Each slot is rank 1 of its pool, ties by lowest post id; Meester counts as Goud (D11); Storie and Artikel ignore Gradering. A slot without a winner renders no card.
- Pill text is the category only (`Gedig`, `Storie`, `Artikel`); Silwer/Brons use their own surface and pill, all tiers use the crown watermark (`design-deviations.md` section 4). Buttons `Lees gedig`, `Lees storie`, `Lees artikel`.
- Footer line: avatar and author name, and `{n}ste/de wen` (count through that round; ordinals 1ste, 8ste, 20ste and up, otherwise -de). Only the Goud Gedig and Storie cards carry audit ids.

## States

The page is the same for signed-out visitors, members and lapsed members. Only the two write buttons (hero `Deel jou werk`, CTA `Begin vandag skryf`) differ: members go to `/skryf/`, signed-out visitors to `/meld-aan/` with a return address. Nothing on Tuis is "Net vir lede".

## Rulings that apply

- Order and "dev page is wrong where it differs": `ink-vibe/CLAUDE.md`.
- Monthly round period and "keep showing the last round": `rulings/owner-rulings-2026-10.md` (03 Tuis), `CLAUDE.md` "Current work".
- Owner 2026-11-06 (`owner-rulings-2026-10.md` "Tuis"; `design-deviations.md` section 3): eight cards in two equal columns plus `Leer verder →`; five winner cards plus link tile.
- Sponsors are hand-made `borg` posts (no feed). InkPols featured items are free text `glans-1..3` (owner 2026-11-03).
- Button rulings: serif font on all buttons; CTA `Ontdek stories` is transparent with a 2px white border (S2); CTA bottom padding is s-64 on purpose (comment in `cta-band.php`).
- Wins counter: the count at the time of that win (Chat 11-06).
- Spelling: "e-posadres" one word, "hernieu" never "hernu" (`rulings/e-posadres-2026-12.md`, `hernieu-2026-12.md`; no such string on this page).

## Deviations and gaps

- **Board has no sponsors section.** Code keeps `ink/borg-strook` per the Tuis order ruling; it renders nothing with no active sponsor.
- **Board ahead of code (winner cards):** the board shows the win date before the count (`14 Nov 2026 · 169ste wen`), titles without surrounding quotes, and the quote in small, upright text clamped to three lines; code prints the count only, wraps the title in quotes, sets the quote in the serif at `md` (italic on prose cards) and has no clamp.
- **Board ahead of code (In die kollig):** the board shows the post date under the author name (`ink-datum-stapel`); `FeaturedStream` prints author and counts only.
- Board banner target (`uitdaging-uitslae.html`) and sign-in links (`/teken-in/`) are the board's; the live addresses are the round's results or the notice's destination, and `/meld-aan/` (D52, 2026-12-06).
- Hero badge is not yet on `--tint-lg` everywhere (D40, open item in `ink-vibe/CLAUDE.md`).
- Footer: deferred.

## Code

- ink-core: `Challenges/{CurrentChallenge,Cadence,Deadline,FeaturedWinners,WinnersPost,WinRecords,RoundResults}.php`, `Notices/{Banner,Notices,ResultsNotice}.php`, `InkPols/{HomeSection,CurrentIssue}.php`, `Discovery/FeaturedStream.php`, `Sponsors/{HomepageStrip,Campaign}.php`. `Challenges/ResultsBanner.php` (`ink/uitslae-banier`) is no longer on Tuis; it serves the round page.
- Theme: `templates/front-page.html`, `patterns/{hero,featured-grid,borg-strook,cta-band}.php`, `assets/css/{home,wenners,inkpols}.css`. `home.css` and `wenners.css` load on the front page (and the QA gallery); `inkpols.css` also on the front page.

## Tests

Unit: `tests/Unit/Org/TuisbladTemplateTest` (template markup; asserts only hero, featured, sponsors, CTA order), `Challenges/{CurrentChallengeTest,CurrentChallengeRoundTest,FeaturedWinnersTest,WinnersPostTest}`, `Notices/NoticesTest`, `InkPols/HomeSectionTest`, `Discovery/FeaturedStreamTest`, `Sponsors/HomepageStripTest`, `Kernel/SystemPagesTest`. No visual gate; acceptance is the owner's review against the board on nuwe-ink.
