# 01 Uitslae of a challenge round

Current state, verified against the code and the Claude Design canvas "INK Site Design" (2026-12-06, D46). This is the results page of one monthly challenge round. The results of a competition are a different page (`05-kompetisies.md` §4); the list and the round page are in `07-uitdagings.md`.

## 1. Address and boards

| Address | Board(s) | Code |
|---|---|---|
| `/uitdaging/<slug>/uitslae/` | `Uitdaging · uitslae (gedigte)`, `Uitdaging · uitslae (artikels)`, `Uitdaging · uitslae (stories)` (one page, three tab states) | `ink-core/src/Challenges/{ResultsRoute,ResultsPage,RoundResults}.php`; template `single-uitdaging-uitslae.html`; pattern `uitslae.php`; `assets/css/uitslae.css`, `assets/js/uitslae-tabs.js` |

Route: endpoint `uitslae` on `uitdaging` (`EP_PERMALINK`, flushed once per `VERSION` option). Because the endpoint mask also matches other post types, `/gedig/x/uitslae/` is a 404, and so is a round with no results (`RoundResults::hasResults()`: a linked announcement post or at least one result row). Core's 404 guess redirect is turned off for these URLs. Each old result post (`WinnersPost::UITDAGING_META`) 301s to its own round's page (D5); the post stays stored because it holds the announced date.

## 2. Sections in order

| # | Section | Data | Notes |
|---|---|---|---|
| 1 | Hero (`deel` = `kop`) | `RoundResults::{periodFor,themeFor,announcedOn}`, `SinglePage::entryCount()` | Eyebrow "Uitslae · <Maand jaar>-uitdaging"; H1 "“<tema>” — Uitslae"; meta "Aangekondig <datum> · N inskrywings · Gedigte, stories en artikels". Theme = `ink_uitdaging_theme`, else the round title. Month = from the title, verified against the post date (`Cadence`). Announced = newest linked post's date |
| 2 | Judges' letter (`brief`) | `ink_uitdaging_brief` (round admin box; blank line = new paragraph) | "’n Nota van die moderator" plus "Alle inskrywings word anoniem beoordeel. Die moderator sien nie skrywers se name nie."; renders nothing without a letter. Old rounds have none |
| 3 | "Die podium" (`podium`) | `RoundResults::forRound()`: `Placements` rows, plus stored wins without a post (`WinRecords`), filter `ink_uitslae_rows` | Tabs Gedigte, Stories, Artikels (Terms `gedig_plural`, `storie_plural`, `artikel_plural`), all always shown; panels are server-rendered, the inactive two `hidden`, swapped by `uitslae-tabs.js`. Gedigte: tiers Goud, Silwer, Brons, each heading shown even when empty; a Meester row shows under Goud (D11); a win with no grade follows below the tiers. Stories and Artikels: a plain podium list. First row by position is the lead card |
| 4 | Mentions and closing (`vermeldings`) | `ink_uitdaging_vermeldings` (one `Titel \| Skrywer` per line), the current round | "Eervolle vermeldings" list (hidden without mentions); "Baie dankie aan almal wat aan hierdie uitdaging deelgeneem het."; button "Skryf in vir ons nuutste uitdaging" to the current open round, absent when none is open |

Award card: pill "Algehele wenner" (position 1) or "Wenner" (D11, from Terms), title, author with avatar, excerpt (a poem keeps its first four lines and breaks), moderator citation only when present, button "Lees" to the work only when the win has a post (the card is otherwise shown without a link). Stories, Artikels and ungraded work always use the Goud styling; the card follows the winner-card styling used on Tuis and Ontdek (`docs/design-deviations.md` §4).

## 3. Who sees what and states

Public for everyone, signed out included. A citation shows only when the author opted in (`ink_wys_moderator_terugvoer`, D6) and a moderator comment (`ink_mod_terugvoer`) exists, so the block is often absent. Empty tab: the heading and tabs stay, the panel is empty. A round without results has no page (404) and no banner.

## 4. How a round gets its results (after go-live, no CSV)

An editor creates the round and pastes the results into the ingestion screen (`Challenges/IngestionPage`, `Ingestion::commit()`): placements, Gradering and mentions are written there; the letter and corrections are typed in the round's admin box. Old wins before the cutover come from the old result posts through `LegacyResultsParser` (`wp ink derive-tiers`, once); category to tab goes through `PostReclassifier::cptForCategorySlugs()` (artikels, rubrieke, prosa and algemeengorrel give Artikels; verhale gives Stories).

## 5. Results banner

`ink/uitslae-banier` (`ResultsBanner.php`), shown on the round page (`konteks` = `rondte`) and on Tuis (`tuis`): eyebrow "Uitslae aangekondig · <Maand jaar>", "“<tema>” — sien die wenners in gedigte, stories en artikels", "Lees die aankondiging". Only when results exist. The canvas has no banner on the round page (approved divergence, owner 2026-11-01).

## 6. Known deviations from the boards

- The boards show no judges' letter, no mentions list and no citations; the code has all three (owner rulings D6, D8). The letter and mentions render only when filled.
- The board's podium cards show a type label, the work's post date and an excerpt; code shows the placement pill (D11), author and excerpt, and no date.

## 7. Rulings

D5 (301 from old result posts), D6 (citation opt-in), D8 (letter and mentions), D11 (labels, Meester under Goud), D13 (ungraded wins); 2026-11-01 (tabs, banner); 2026-11-07 (button wording, tier styling). Wins come only from the old challenge result posts; competitions are never counted as challenges (`CLAUDE.md`).

## 8. Tests

`tests/Unit/Challenges/{ResultsPageTest,ResultsRouteTest,RoundResultsTest,ResultsParserTest,IngestionTest,ModeratorFeedbackTest,PlacementsTest,WinnerBannerTest}.php`. Acceptance is the owner's review against the boards on nuwe-ink.
