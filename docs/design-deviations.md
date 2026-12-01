# Intentional deviations from the earlier design

Compiled 2026-11-15 from owner statements only: `docs/rulings/stage-2-rulings.md`,
`docs/rulings/owner-rulings-2026-10.md`, `docs/page-specs/06-chrome.md` §11, and the owner's
messages in the Claude Code sessions of 2026-11-05 to 2026-11-15. No code was compared.

The earlier design (retired 2026-12-01) is no longer a reference; the Claude Design canvas "INK Site
Design" is. These are **disclosed, owner-approved** differences from that earlier design. Check each
against the canvas before changing it, and do not "fix" one back without an owner ruling. Copy is
separate: Afrikaans always wins over the design's English.

Source tags: **S2** = stage-2-rulings · **OR** = owner-rulings · **CH** = 06-chrome · **Chat** = owner
message, date given.

---

## 1. Site-wide

| # | Deviation | Source |
|---|---|---|
| 1.1 | Every button uses the serif font (primary, outline, ghost, sage-outline, subtle, search, CTA). Chips, tabs, the bare "Reply" text and count icon buttons keep the design's font | S2 |
| 1.2 | CTA buttons: 18px, 48px high | S2 |
| 1.3 | Home CTA "Explore stories": transparent, 2px white border, white text, inverts on hover (the earlier design's was illegible) | S2 |
| 1.4 | "Read Full Story" hover: filled `bg-gold text-ink border-gold` (the earlier design's label vanished) | S2 |
| 1.5 | Home hero and community hero stay different from each other | S2 HR-3 |
| 1.6 | Reading pages have tighter section padding than the design's per-section padding | S2 SB-1 |
| 1.7 | Both eyebrow styles are kept (left-aligned and centred) | S2 EB-1 |
| 1.8 | Forms with no design equivalent (contact form, others) use the `/auth` field and button recipe | S2 |
| 1.9 | Ontdek date filter and the "Soek" button are kept | S2 CHIP-1, SRCH-1 |
| 1.10 | Required-field bubble reads "Vul hierdie veld in" (script sets the custom validity message) | S2 NR-2 |
| 1.11 | Pills are not uppercase. Applies to winner-card pills, the Kompetisies hero pill and the Digkuns pill | Chat 11-07, 11-08 |

## 2. Header and chrome

| # | Deviation | Source |
|---|---|---|
| 2.1 | Mobile menu below **1024px**, not 768px (one clean row at every width) | CH, OR 11-02 |
| 2.2 | "My profiel" is not on the desktop header row; the user menu has it | CH, OR 11-02 |
| 2.3 | No Magazine link | CH D1 |
| 2.4 | Extra Opleiding link | CH D1 |
| 2.5 | Closing "contribution" CTA removed on Opleiding and Biblioteek | CH, OR 11-01 |
| 2.6 | The new logo and "Skryf in Afrikaans" text follow the design, but the logo's hover tilt goes the **other way**. The logo is also the favicon | Chat 11-06 |

## 3. Tuis (home)

| # | Deviation | Source |
|---|---|---|
| 3.1 | **In die kollig:** 8 cards in two equal columns at every width from 768 (earlier design: 4, first spans), plus a centred "Leer verder →" link to `/opleiding/` | OR 11-06, Chat 11-06 |
| 3.2 | **Wenners:** 5 cards (adds Brons Gedig) plus a link tile "Lees vorige wenners →" to `/ontdek/?werke_sorteer=wenners` (earlier design: 2 cards, no link) | OR 11-06 |
| 3.3 | Section order as in `CLAUDE.md`. Where the dev page differs, the dev page is wrong | CLAUDE.md |
| 3.4 | InkPols featured items are `glans-1..3` with a free-text `tipe` (not fixed Gedig, Storie, Artikel) | OR 11-03 |
| 3.5 | If a month has no round yet, the hero keeps showing the last one. A round runs from the 1st to the last day of its month | OR 11-01 |
| 3.6 | Sponsor strip: hand-made Borge posts | CLAUDE.md |

## 4. Winner cards (Tuis, Ontdek, Uitslae)

The earlier design's 2026-11-07 tier changes were adopted, then the owner overrode parts of them. Current rule:

| # | Deviation | Source |
|---|---|---|
| 4.1 | Stories and Artikels do not use Gradering. They always use the **Goud** styling | Chat 11-07 |
| 4.2 | Goud, Silwer and Brons **all use the crown** as the watermark; only the colour differs (earlier design: crown, award, feather) | Chat 11-07 |
| 4.3 | The pill matches its card: gold for Goud, Stories and Artikels; silver for Silwer; bronze for Brons. No gold pill on a bronze card | Chat 11-07 |
| 4.4 | Pill text is the category only ("Gedig", "Storie", "Artikel"), never "Goud Gedig". The pill styling is unchanged. "Wenner" and "Algehele wenner" use sentence case | Chat 11-06, 11-07 |
| 4.5 | The same card styling is applied to the winner cards on the results page | Chat 11-06 |
| 4.6 | Wins counter ("16de wen") must be the count at the time of that win, or omitted. Ordinals: 1ste, 8ste, 20ste and up, otherwise -de | Chat 11-06, OR 11-02 |

## 5. Pages

**Uitslae / Uitdagings**
- Round page links to its results, as a banner like the home one. The design has no link (OR 11-01, **approved divergence**).
- Stories and Artikels sit behind their own tabs (OR 11-01).
- "Skryf in" on the results page reads "Skryf in vir ons nuutste uitdaging" (Chat 11-07).
- Closed Uitdagings have no "Skryf in" header button. An open one says "Lees meer" (Chat 11-07, 11-08).
- Optional "Nuttig vir hierdie uitdaging" block with up to two Opleiding items and a "Lees meer in die opleidings-afdeling" link (Chat 11-08).
- Challenges archive: the design's heading and featured current-round card are kept. Past rounds use INK's standard cards in the standard wide container, not the design's rows or its 896px width. Countdown is kept for now (OR 11-01, 11-02).

**Kompetisies**
- Dark hero kept: the annual competition is a momentous occasion (OR 11-01). "Dark is the only difference": padding, spacing and font sizes match the standard.
- Hero and "Three categories, one annual prize" are always present with editable default text, and are overridden when a competition is loaded. The hero is never empty (Chat 11-08).
- The Annual Awards Gala block always shows, using the last gala when there is none new. Photos take the right half (Chat 11-08).
- One wide and four portrait feature photos, **admin-picked with captions** (earlier design: 3 small plus a gap). Random order is not used (Chat 11-08, 11-11).
- Each gala year shows 4 photos, then "Sien alles" to a gallery page with infinite scroll. Only "Sien alles" is shown below the photos on `/kompetisies/`. The gala page's link reads "Klik hier om al die wenners te sien" (OR 11-02, Chat 11-11).
- Gala year chips scroll sideways, not wrap (OR 11-01).
- "Submit a listing" opens an email to `skryfafrikaans@ink.org.za` with the subject "Nuwe kompetisie kennisgewing".
- Enter buttons go to `/skryf/` (OR 11-01).
- "LET WEL" disclaimer deferred (OR 11-01).
- Old announcements, gala announcements, results and reminders stay reachable at their own addresses, so there are no 404s. Old photo and result pages redirect to the new structure. A competition is not a challenge (Chat 11-10).

**Biblioteek:** the page, its menu link and the Gedigte-first pills stay. The "Editor's shelf" is left out (OR 11-01).

**Ontdek**
- Fourth sort control "Wenners" after "Mees geliefd" (OR 11-06).
- Skrywers tab:
  - Each card gets "Sien Profiel" and "Volg" buttons.
  - The full-row gradering pill is replaced by a tier-coloured **Digkuns** pill. It only shows for poets.
  - A new "Onlangs aktief" filter sits after "Nuwe stemme".
  - Categories read "Gedigte", "Stories", "Artikels".
  - The dedicated sections under the search box are removed.
- Search shows matching writers first, using the standard writer cards without a filter bar. The standard Bydraes cards and filters follow, hiding filters that don't apply. A "Keer terug" button resets the search (Chat 11-07, 11-08).
- Tab item counts are not shown (Stage 4 default).

**Lees (stories, poems, articles)**
- Response upvote is built. Reply is removed.
- Poem dedication field is added.
- Poem lines are member-only.
- Two or more blank lines in a poem collapse to one stanza break.
- Marking text hearts the piece on Artikel and Storie as well as Gedig. The markup tool is off for plain Posts and Pages (Chat 11-11).
- Heart-line highlight uses 80% muted instead of 40%, recorded as an acceptable divergence (Chat 11-06).

**My profiel and profile pages (2026-11-09)**
- Readers (nobody who has posted yet) see a centred prompt on Bydraes with the buttons "Begin skryf", "Uitdagings" and "Opleiding". Leeslys is their first tab.
- Gradering pill and wins-needed show only for writers with at least one Gedig. Win and bydrae counts show only when non-zero.
- Avatar upload is available without "Wysig profiel", with a pen icon. The Following tab reuses the shared writer card. The Kennisgewings tab uses site styling.
- Gradering badge is a tier pill: crown for Goud, medal for Silwer and Brons (Chat 11-15).
- Tabs match the Ontdek tabs. "Onlangse aktiwiteit" covers at least three months and hides when empty.
- Avatar and header-image crop with zoom and pan (Chat 11-15; the header image is also editable).

**Auth**
- The sign-in button reads "Teken in", not "Meld aan" (Chat 11-06).
- Registreer is not the unstyled BuddyPress page.
- "Onthou my" is kept, but is still marked unconfirmed (Stage 4 M10).

## 6. Not yet ruled (do not treat as accepted)

About 60 items were left open when the earlier design was retired. Examples:
- The footer social links and the footer clean-up.
- The auth page layout: tabs versus separate pages, and the header on auth and 404 pages.
- Skryf: one form versus the earlier design's two steps.
- Biblioteek 16:9 card covers.
- The home hero stats row and the community "By the numbers" band.
- Registreer asking for username and e-mail with no password.

Several divergences were disclosed by an implementer, not ruled by the owner. They are still marked "owner to confirm": the Onthou my checkbox, the Biblioteek covers and the h1 weight on forgot-password.
