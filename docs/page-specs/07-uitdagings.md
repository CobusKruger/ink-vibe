# 07 Uitdagings (the challenges list and the round page)

Current state, verified against the code and the Claude Design canvas "INK Site Design" (2026-12-06, D46). A challenge (`uitdaging` post, one per month) is not a competition (`05-kompetisies.md`). Results of a round: `01-uitslae.md`.

## 1. Addresses and boards

| Address | What | Board(s) | Code |
|---|---|---|---|
| `/uitdaging/` | Challenges list | `Uitdagings` | `ink-core/src/Challenges/Archive.php` (block `ink/uitdaging-argief`); pattern `uitdaging.php`; template `archive-uitdaging.html`; `assets/css/uitdagings.css` |
| `/uitdaging/<slug>/` | One round: brief, entries | `Uitdaging · aktief` (open), `Uitdaging · gesluit` (closed) | `Challenges/SinglePage.php` (block `ink/uitdaging-besonderhede`, variants `kop`, `opleiding`, `inskrywings`); pattern `reading-uitdaging.php`; template `single-uitdaging.html` |
| `/uitdaging/<slug>/uitslae/` | Results | see `01-uitslae.md` | |

Header and footer link to `/uitdaging/`. Browsing is public and never gated.

## 2. Rules of a round

- A monthly round runs from the first to the last day of its month (October: 1 to 31 October); there is no separate deadline field to fill. The month comes from the title, verified against the post date, through `Challenges/Cadence.php`. "Open" is end of day SAST on the last day (`Sast`).
- With no round yet for the new month, the site keeps showing the last one (`CurrentChallenge::current()`: the open round, else the newest).
- Challenge entries: at most 3 per content type per author per round (`Submission/ChallengeLinking::MAX_ENTRIES_PER_TYPE`). Only members tick challenges on Skryf; a competition entry cannot also be a challenge entry. This cap is separate from the daily limit of 3 non-competition posts and from competition entries (no limit, D11).
- Competitions are never counted as challenges.

## 3. List page `/uitdaging/`, sections in order

| # | Section | Feeds it | Notes |
|---|---|---|---|
| 1 | Heading band | static | Eyebrow "Maandelikse uitdagings", title "’n Nuwe uitdaging, elke maand", subtitle "Elke maand kies ons ’n opdrag vir gedigte, stories en artikels. Alle inskrywings word anoniem beoordeel en die top drie in elke kategorie word spoedig aangekondig." Shared list-page intro: flag icon, 48rem subtitle (`docs/rulings/owner-rulings-2026-10.md`). |
| 2 | Featured current round (page 1 only) | `CurrentChallenge::current()` | Pill "Oop · <Maand jaar>" or "Gesluit · <Maand jaar>" (Terms `uitdaging_oop`, `uitdaging_gesluit`); the theme (else the title) in quotes; the excerpt when there is one; meta "Nog N dae" (open only, "Nog 1 dag", "Sluit vandag") and the entry counts per type ("2 gedigte · 2 artikels"); button "Lees meer" to the round, open or closed |
| 3 | "Vorige uitdaging" | published `uitdaging` posts, newest first, the current round excluded on every page | INK's standard cards: month, status pill, theme, excerpt, "Sluitingsdatum", entry count ("%s inskrywing/inskrywings"), "Lees meer". 12 per page (`PER_PAGE`), query var `uitdaging_bladsy`, Vorige/Volgende pager only with more than one page |
| Empty | no rounds, or a page past the end | | "Geen Uitdagings gevind nie." |

## 4. Round page `/uitdaging/<slug>/`

Order: hero, results banner, brief, "Nuttig vir hierdie uitdaging" (optional), "Inskrywings", closing call to action.

- **Hero:** back link "← Terug na tuis", type pill, title, excerpt only if hand-written, status row (sluitingsdatum, Oop or Gesluit, "N skrywer(s) het ingeskryf" counting writers), buttons "Skryf in" (to `/skryf`; **open rounds only**, owner 2026-11-07) and "Lees inskrywings" (anchor to the list).
- **Results banner** (`ink/uitslae-banier`, `konteks` = `rondte`): between hero and brief; only when the round has results (`RoundResults::hasResults()`); links to `/uitdaging/<slug>/uitslae/`. Not on the boards (approved divergence, owner 2026-11-01).
- **Brief:** the post body, one authored blob (the boards' sign-off "Projekbestuurder" and closing lines are typed in it).
- **"Nuttig vir hierdie uitdaging":** up to two Opleiding items (`ink_uitdaging_opleiding_1`, `_2`) and "Lees meer in die opleidings-afdeling"; absent when none are set (owner 2026-11-08; not on the boards).
- **"Inskrywings":** published entries linked to the round through its `uitdagingsrondte` term, as the shared work card (title, type, excerpt, author), at most 500; fixtures excluded; empty text "Geen inskrywings nie.".
- **Closing call:** "Jou storie wag om geskryf te word", the line "Sluit aan by N skrywers wat reeds hierdie uitdaging verken. …", buttons "Begin skryf" (to `/skryf`) and "Ontdek ander uitdagings" (to the list).

## 5. Who sees what

Everyone sees both pages. "Skryf in" only on an open round; the Skryf form offers open rounds to members only ("Uitdagings is net vir lede." for signed-in non-members, signed-out visitors get the sign-in card).

## 6. Known deviations from the boards

- Board `Uitdagings` shows past rounds as cards with "Sluitingsdatum"; code does too (owner ruling 2026-11-01: standard cards, standard wide container). The featured card shows the countdown ("Nog N dae") in the date slot (owner, kept for now); a closed featured card has no date slot.
- The featured card button says "Lees meer" in both states (owner 2026-11-08); the board `Uitdaging · aktief` header button "Skryf in" is on the round page, not the card.
- Month labels read twice when the theme falls back to the title ("Oktober 2026 – Getal 10 projek").
- Results banner and the Opleiding block exist in code only. The boards' "Projekbestuurder" byline and the sample entries are data, not features.
## 7. Rulings and tests

Owner 2026-11-01 and 2026-11-02 (standard past cards, countdown kept); 2026-11-07 and 2026-11-08 (closed rounds have no "Skryf in"); `docs/design-deviations.md` §5. Round month rule: `CLAUDE.md` "Current work". Tests: `tests/Unit/Challenges/{ArchiveTest,SinglePageTest,CadenceTest,CurrentChallengeTest,CurrentChallengeRoundTest,UitdagingTemplateTest}.php`. Acceptance is the owner's review against the boards on nuwe-ink.
