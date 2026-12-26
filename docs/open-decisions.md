# Open decisions (owner)

Maintained in this one file. Numbers are stable. Each item has the default I will apply if you just say "defaults".
Last updated 2026-12-08 (D73 settled, D75 scrapped, D74 explained).

## A. Needs something from you (copy, files, designs)

Copy and files still needed (everything supplied so far is built and listed under Closed):

| # | What | Where it is used |
|---|---|---|
| D15 | Payfast logo file. The owner will supply it later; the word "Payfast" stands in until then. | Mandjie and Betaal payment method |

## B. Choices (reply with the number, or "defaults")

| # | Question | My default |
|---|---|---|

## C. I will settle these myself (from the boards or data); I only come back if they conflict

- Done 2026-12-06: D44 user menu (board MenuGebruiker), the Gradering pill, the Biblioteek item page, the Tuis winner and In die kollig cards, the hero announced and partner states.
- D39 cover band height, D40 hero badges on `--tint-lg`, D45 "Begin skryf" header button style: read the boards and match them.
- D40 hero badge, competition section: closed (owner, 2026-12-20). Every competition hero badge (Kompetisies, Aankondiging, Uitslae, gala) is the solid gold pill with dark text, one shared rule in `kompetisies.css` (`.ink-komp-held__kenteken.ink-pill--gold`). The 15% gold tint on the Aankondiging and Uitslae boards is superseded. Other pages' hero badges: no `--tint-lg` on any board except Tuis.
- D41 Gedigte podium 8 or 9: closed (owner, 2026-12-20). The podium lists the entries that placed: 9 with three winners per Gradering, more when entries share a position, fewer when a Gradering has fewer than three. No code change.
- D42 `SectionHeader` adoption: adopt it where a board uses it.
- **Still to build (mine, no decision needed):**
  - Singular wording in the reminder e-mails ("1 inskrywing", not "1 inskrywings"); check the e-mail text against the MandjieHerinnering board.
  - Clear the competition link on an entry that closing turned back into a draft (D17: unpaid entries become drafts when the competition closes, already built), so it can be entered elsewhere.
  - The thank-you entry line shows "storie · Kortverhale"; the board says "kortverhaal".
  - The Betaal board's "E-pos" label becomes "E-posadres".
  - Profile Bydraes tab: show drafts and entries as the ProfielBydraes board does.
  -
- **Built as, settled by me (2026-12-06 board round):**
  - Plain `.ink-notice` is green in code but the "wag vir Payfast" board wants neutral, so `ink-notice--neutraal` is used on that screen only.
  - The boards' sender addresses (`profiel@`, `lidmaatskap@`, `kompetisie@`) are ignored in favour of the single `ink_mail_sender` setting. Set a real one before go-live (for example `no-reply@ink.org.za`).
  - The TekenInFout board's "e-posadress" typo is not copied.
  - Skryf entry edit hides the "Aktiewe uitdagings" box (an entry cannot also be a challenge entry).
  - The renewal letters keep our real schedule (7 days before the end; 14 days for 6- and 12-month terms) instead of the board's fixed "7".
  - Competition reminder e-mails list titles in one line; four unpaid-entry reminders: a day after the last entry, then 14, 7 and 1 day before closing; the closing sweep is hourly; the closed announcement keeps the old board view.
  - Edit mode: lapsed members may edit their own published work; an edit always keeps the work's type (shown as fixed text); basket entries keep type, competition and category; a draft can be entered into the mandjie.
- **Done 2026-12-06:** competition entries have no limit (D11 closed; the 3-per-type cap and its messages are gone; the challenge cap of 3 per type stays). A daily limit of 3 non-competition posts per member per day is built (`Submission/DailyLimit.php`; competition entries, drafts, edits and moderators never count). A refused publish is kept as a draft. Type mismatch gets the general refusal, no reason (`SKRYF-KOMP-FOUT-TIPE` dropped). The sign-in page moved from `/teken-in/` to `/meld-aan/` (old address redirects). Date archives and attachment pages are built (attachments redirect to their work).
- **To verify on nuwe-ink (not decisions):**
  - One real cancel at Payfast (the Payfast plugin is not in the repo, so the cancel-link rewrite is untested).
  - The new screens in a browser.
  - A real membership purchase (needs the three lidmaatskap products, which `wp ink provision-lidmaatskap` creates and links to the plans, and the WooCommerce pages).

## Closed (for reference)

D74 (the switch-term card shows all three terms as the board draws them; the member's own term is shown but cannot be picked, because switching to it does nothing), D73 (the onboarding page is `/welkom/`; a self-registered member is sent there once, at their first sign-in after verifying, until they finish or skip; `/onboarding/` redirects), D75 (scrapped: no hint line for open competitions with different fees), D1–D14, D16–D19, D21–D36, D67 (mandjie reminder admin names supplied), D69 ("Jy kan enige tyd weer by ons aansluit op die My profiel-bladsy." supplied), D46 (rewrite `docs/page-specs/` from the canvas and the code; no stale specs kept: in progress 2026-12-06), D72 (letters ON at go-live: 7-day expiry warning, membership activated and deactivated, account approved and rejected, and the four mandjie reminders; the win, winners-post, reaksie and Silwer/Goud promotion letters stay OFF until their copy is confirmed), D49 (the Memberships staff-note e-mail is switched off; staff e-mail members by hand), D54 (one membership per cart, a second one is refused or replaces), D55 (BuddyPress components all off), D61 (a failed Skryf edit-save keeps the member's new text), D62 (keep the "Plaas" button on a draft edit), D63 (failed entry payments go back to the mandjie), D64 (Verwyder in the mandjie only takes the entry out of the competition; it stays a draft), D65 (keep), D70 (the five renewal letters are on by default), D71 (rare; staff send manual e-mails), D68 (week and two-week reminder texts supplied), D37 (admin texts supplied; the two whole-rand admin notices and the product-price refusal were dropped, a competition fee with cents is rounded to the nearest rand), D38, D43 (keep the Gala link), D47 (keep; the admin gets an e-mail), D48 (after the 3-day grace no renewal option is presented), D50 (Afrikaans WooCommerce e-mails, default text, configurable), D51 (logout requires the token again), D52 (all URLs Afrikaans; WooCommerce's own `pay_for_order`/`key` arguments cannot be renamed; `/page/N/` becomes `/bladsy/N/`), D53 (signing in is required to buy a membership; visitors are sent to Meld aan and back), D59 (failed cancel/switch notice text supplied), D60 (dropped: INK has no password-protected posts; the form is removed and post passwords are blocked), D66 (daily-limit notice text supplied), D20 (surname stays required; text follows the first-name error), D56–D58 (D11 closed 2026-12-06: no limit on competition entries). D14 is folded into D56. D17 (unpaid entries become drafts when the competition closes) was confirmed 2026-12-06. D15 stay open above.
