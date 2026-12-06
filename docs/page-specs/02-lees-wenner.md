# 02 Lees: work pages and the winner aside

Current state, written 2026-12-06 from the Claude Design canvas "INK Site Design" and the code as built (owner ruling D46). Visual source of truth is the canvas; Afrikaans copy in code and the rulings wins over any board text.

## Purpose

Read one work. Gedig, Storie and Artikel are the members' works; a Biblioteek item is curated reading. A work that won its round carries a small winner aside under the byline (`ink/lees-wenner`), linking to that round's results.

## Addresses

| Page | Address | Template |
|---|---|---|
| Gedig | `/gedig/<slug>/` | `single-gedig.html` -> `patterns/reading-gedig.php` |
| Storie | `/storie/<slug>/` | `single-storie.html` -> `patterns/reading-storie.php` |
| Artikel | `/artikel/<slug>/` | `single-artikel.html` -> `patterns/reading-artikel.php` |
| Biblioteek item | `/biblioteek/...` (the board links `/biblioteek/gedigte/ad-keet/`) | `single-biblioteek_item.html` -> `patterns/reading-biblioteek.php` |

CPTs and rewrites: `ink-core/src/Content/PostTypes.php`. Opleiding articles have their own pattern (`reading-opleiding.php`) and are not covered here.

## Boards

- **Gedig (lees)**, **Storie**, **Artikel (lees)**: the three reading pages. `StoriePrentA` to `StoriePrentD` are four alternatives for the story's main image; `Storie` itself uses the B layout (`ink-prent` + `ink-prent-figuur`).
- **Biblioteek · item**.
- **Net vir lede** (`SlegsLede`) and **Beskermde werk** (`BeskermdeWerk`): gate cards. See "States".
- No board shows the winner aside (see "Deviations").

## Sections, in order (Gedig, Storie, Artikel)

| # | Section | Data |
|---|---|---|
| 1 | Header band: type badge (`Gedig`, `Storie`, `Artikel`, genre tone), title (h1), byline (avatar and author name linking to the author page, bullet, read time), winner aside (when placed), hint line | Post; `ReadingTime`; `inc/reading-parts.php` |
| 2 | Body: optional main image (alt from the author's "Beskrywing van die prent"), then the text. Gedig: `ink/gedig-body` (stanzas, per-line heart, optional dedication "— text —"). Storie and Artikel: `post-content` at the 768px measure | `Engagement\GedigBody`, `ProseBody` |
| 3 | Engagement bar: hearts (`ink/reaksie-tellers`), comment count, `Leeslys` bookmark, share button | `Engagement\*`; `lees-deel.js`, `leeslys.js` |
| 4 | Author card (`ink/outeur-kaart`): avatar, name, bio, `Volg`, `Sien alle skrywes` | `Social\ReadingAuthorCard` |
| 5 | `Gemeenskapsreaksies`: types `Lof`, `Insig`, `Voorstel`, field, `Plaas`, list with upvote | `Engagement\ResponsesList`, `ResponseController`, `ResponseUpvoteController`, `gemeenskapsreaksie.js` |

Biblioteek item (`reading-biblioteek.php`): centred pill (`Biblioteek`), title, avatar byline `deur <name> · <date>`, the link to the challenge it belongs to (`ink/biblioteek-uitdaging-skakel`), then `post-content`. No hint, engagement bar, author card or responses.

## Winner aside (`ink/lees-wenner`)

- Inserted after the byline in the three work patterns. Code: `ink-core/src/Challenges/ReadingAward.php`.
- Shown only when the work has a valid placement (`Placements::placementFor`) **and** its round resolves (`uitdagingsrondte` term to round post). Otherwise nothing is rendered, because the aside's purpose is the link.
- Link (to the round's `/uitslae/` page, `ResultsRoute::urlFor`): `{Algehele wenner|Wenner} · {type} · {Maand jaar}-uitdaging`. Type: `Storie`/`Artikel` use the Terms plurals; a Gedig carries its grade in lower-case plural, Meester shown as Goud (D11), e.g. `Goud gedigte`. Placement label from `Placements::placementLabel` (sentence case).
- Citation: first item of `ModeratorFeedback::feedbackFor()`, followed by `— Terugvoer van die moderator`. Absent without the author's opt-in (D6); `commentsFor()` is never called.

## States (who sees what)

- Published works and their asides are open to everyone. No ink-core code gates gedig/storie/artikel reading; where content is restricted, WooCommerce Memberships decides and the theme prints the **Net vir lede** card (`inc/stelsel-skerms.php`: "Hierdie inhoud is net vir lede", "Word ’n INK-lid om dit te lees.", `Kyk na lidmaatskap` (to `/lidmaatskap/`), `Meld aan` only for a signed-out visitor). Post passwords do not exist on INK (D60), so the Beskermde werk board has no code.
- **Members-only on the page**: the reading hint ("Merk jou gunsteling reëls met ’n hartjie" on a Gedig, "Merk jou gunsteling dele" otherwise) and the per-line heart and text highlights (owner, 2026-11-02, `rulings/owner-rulings-2026-10.md` "Lees decisions"). The boards are captured signed in.
- Writing a response, upvoting (never your own response; logged-out visitors and the author see a disabled button with the count) and the bookmark write need a signed-in user (`ResponseController::permission`, `ResponseUpvoteController`, `ReadingListToggle`; a guest still sees the bookmark icon).

## Rulings that apply

- Poem lines are member-only and persisted; two or more blank lines collapse to one stanza break; poem dedication field (`ink_gedig_toewyding`, 200 characters, set on `/skryf/`); response upvote built, Reply removed: `rulings/owner-rulings-2026-10.md`, `design-deviations.md` section 5 "Lees".
- Marking text hearts the piece on Artikel and Storie as well as Gedig; heart-line highlight at 80% muted (Chat 11-06, 11-11).
- D6 (citation opt-in), D11 (Meester shows as Goud; "algehele wenner"/"wenner" labels).
- Tighter section padding than the design (S2 SB-1).

## Deviations and gaps

- **Aside: code, no board.** None of the boards shows `reading-award`. It is an owner-approved addition (N7, labels per D11/D6).
- **Gradering pill: board, no code.** The Gedig board shows a `gradering-pill` ("Silwer") beside the badge. `reading-gedig.php` does not render one. See report.
- **Biblioteek item: board ahead of code.** The board has the Storie-style header (avatar byline with date, hint) and the engagement bar (likes, `Leeslys`, share); the pattern has neither.
- **Hint logged out:** the board shows the hint; code hides it for signed-out visitors (ruling above).
- Byline shows read time, not the date (Biblioteek: date).

## Code

`ink-core/src/Challenges/{ReadingAward,Placements,ModeratorFeedback,ResultsRoute,RoundResults}.php`; `ink-core/src/Engagement/*`; `ink-core/src/Social/ReadingAuthorCard.php`; theme `patterns/reading-{gedig,storie,artikel,biblioteek}.php`, `inc/reading-parts.php`, `inc/stelsel-skerms.php`, `assets/css/reading.css` (loaded on `is_singular( gedig, storie, artikel )`), `assets/js/{lees-deel,leeslys,line-reactions,highlightable-text,gemeenskapsreaksie}.js`.

## Tests

Unit (`tests/Unit/`): `Challenges/ResultsPageTest` (`ReadingAward::toHtml`/`label`), `PlacementsTest`, `ModeratorFeedbackTest`, `Engagement/ReadingTemplatesTest`. Acceptance is the owner's review against the boards on nuwe-ink.
