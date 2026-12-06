# Open decisions (owner)

Maintained in this one file. Numbers are stable. Each item has the default I will apply if you just say "defaults".
Last updated 2026-12-06 (after the design-board round and the /meld-aan/ move).

## A. Needs something from you (copy, files, designs)

Copy and files still needed (everything supplied so far is built and listed under Closed):

| # | What | Where it is used |
|---|---|---|
| D15 | Payfast logo file | Mandjie and Betaal payment method (word "Payfast" stands in) |

## B. Choices (reply with the number, or "defaults")

| # | Question | My default |
|---|---|---|
| D72 | Member-facing letters still switched OFF (staff tick them on in the e-mails admin): the 7-day expiry warning, membership activated, membership deactivated, account approved, account rejected, win e-mail, winners post, line-reaction e-mail, Silwer and Goud promotion e-mails, and the three mandjie reminders (day after, a week before, two weeks before, the day before: four with the one already counted). Which go ON at go-live? | ON at go-live: 7-day expiry warning, activated, deactivated, approved, rejected, the mandjie reminders. Leave win, winners post, reaksie and promotion letters OFF until you confirm their copy. |
| D46 | Rewrite `docs/page-specs/` from the canvas? | No. They stay marked as history. |
| D49 | WooCommerce Memberships' "membership note" e-mail. It goes to the MEMBER (not staff), in English, only when staff add a note to a membership and tick "notify the member". Question: keep it (English, so it breaks the Afrikaans-only rule), replace it with an Afrikaans INK letter, or switch it off? | Replace with an Afrikaans INK letter (same mechanism as D50), so staff can still notify a member. |

## C. I will settle these myself (from the boards or data); I only come back if they conflict

- D39 cover band height, D40 hero badges on `--tint-lg`, D44 user menu links, D45 "Begin skryf" header button style: read the boards and match them.
- D41 Gedigte podium 8 or 9: data check.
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
  - A real membership purchase (needs the product map `ink_membership_plan_products` and the WooCommerce pages).

## Closed (for reference)

D1–D14, D16–D19, D21–D36, D67 (mandjie reminder admin names supplied), D69 ("Jy kan enige tyd weer by ons aansluit op die My profiel-bladsy." supplied), D54 (one membership per cart, a second one is refused or replaces), D55 (BuddyPress components all off), D61 (a failed Skryf edit-save keeps the member's new text), D62 (keep the "Plaas" button on a draft edit), D63 (failed entry payments go back to the mandjie), D64 (Verwyder in the mandjie only takes the entry out of the competition; it stays a draft), D65 (keep), D70 (the five renewal letters are on by default), D71 (rare; staff send manual e-mails), D68 (week and two-week reminder texts supplied), D37 (admin texts supplied; the two whole-rand admin notices and the product-price refusal were dropped, a competition fee with cents is rounded to the nearest rand), D38, D43 (keep the Gala link), D47 (keep; the admin gets an e-mail), D48 (after the 3-day grace no renewal option is presented), D50 (Afrikaans WooCommerce e-mails, default text, configurable), D51 (logout requires the token again), D52 (all URLs Afrikaans; WooCommerce's own `pay_for_order`/`key` arguments cannot be renamed; `/page/N/` becomes `/bladsy/N/`), D53 (signing in is required to buy a membership; visitors are sent to Meld aan and back), D59 (failed cancel/switch notice text supplied), D60 (dropped: INK has no password-protected posts; the form is removed and post passwords are blocked), D66 (daily-limit notice text supplied), D20 (surname stays required; text follows the first-name error), D56–D58 (D11 closed 2026-12-06: no limit on competition entries). D14 is folded into D56. D17 (unpaid entries become drafts when the competition closes) was confirmed 2026-12-06. D15, D46 and D49 stay open above.
