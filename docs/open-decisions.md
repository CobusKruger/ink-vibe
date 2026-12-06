# Open decisions (owner)

Maintained in this one file. Numbers are stable. Each item has the default I will apply if you just say "defaults".
Last updated 2026-12-06 (after the design-board round and the /meld-aan/ move).

## A. Needs something from you (copy, files, designs)

Copy and files still needed (everything supplied so far is built and listed under Closed):

| # | What | Where it is used |
|---|---|---|
| D15 | Payfast logo file | Mandjie and Betaal payment method (word "Payfast" stands in) |
| D68 | Afrikaans for the two new unpaid-entry reminder e-mails, "a week before" and "two weeks before" the competition closes (owner, 2026-12-06). Each needs a subject, a bold heading line and an admin name: `EPOS-MANDJIE-WEEK-ONDERWERP`, `-KOP`, `-ETIKET`; `EPOS-MANDJIE-TWEE-WEKE-ONDERWERP`, `-KOP`, `-ETIKET`. The rest of the body is the first reminder's. English: subject "Your entries are waiting for payment: the competition closes in a week" / "...in two weeks"; heading "The competition closes in a week" / "in two weeks"; admin name "Reminder: entries are still unpaid (a week before closing)" / "(two weeks before closing)". Like the other reminders, the send tick stays OFF until staff enable it. | wp-admin, e-mail |

## B. Choices (reply with the number, or "defaults")

| # | Question | My default |
|---|---|---|
| D43 | Does the Gala results link stay? | Keep it. |
| D46 | Rewrite `docs/page-specs/` from the canvas? | No. They stay marked as history. |
| D47 | If a renewal payment lands but the plan move fails, the member has paid and isn't extended until staff fix it. | Keep, and e-mail the admin address when it happens. |
| D48 | A renewal charge arriving after the 3-day grace is a real lapse (ended + activated e-mails). | Accept. |
| D49 | WooCommerce Memberships' staff "membership note" e-mail (English, only when staff tick "notify"). | Keep it on. |
| D50 | WooCommerce's English order e-mails (processing, completed, failed, new account, reset password). | Replace with INK Afrikaans e-mails (needs copy, adds to section A). |
| D51 | Logout now works without a security token, so a forged link can log someone out. | Require the token again. Our own header links carry it. |
| D52 | Checkout addresses are English (`/betaal/order-pay/ID/`). | Afrikaans names (needs a rewrite flush). |
| D53 | Can a signed-out visitor buy a membership? | They are sent to Meld aan and back. |
| D54 | Adding the same membership twice raises the quantity and breaks auto-renew. | Sell each membership product one per order. |
| D55 | BuddyPress Activity, Groups, Messages and Friends are now really off. | Confirm off. |
| D61 | A failed edit-save in Skryf: keep the member's unsaved text? (Board says "Jou teks is nog hier"; today the form reloads the stored text.) | No: show stored text, use the board copy. |
| D62 | A draft opened in edit mode keeps a "Plaas" button for active members (not on the boards). | Keep. |
| D63 | A failed or cancelled payment for competition entries goes back to the mandjie with the red notice (membership orders get the order boards). | As built. |
| D64 | Verwyder in the mandjie moves the entry to the WordPress trash (staff can restore it); it does not become a draft. | Keep. |
| D65 | "Net vir lede" for signed-in non-members shows only "Kyk na lidmaatskap" (no "Meld aan"). | Keep. |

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

D1–D14, D16–D19, D21–D36, D67 (mandjie reminder admin names supplied), D37 (admin texts supplied; the two whole-rand admin notices and the product-price refusal were dropped, a competition fee with cents is rounded to the nearest rand), D38, D59 (failed cancel/switch notice text supplied), D60 (dropped: INK has no password-protected posts; the form is removed and post passwords are blocked), D66 (daily-limit notice text supplied), D20 (surname stays required; text follows the first-name error), D56–D58 (D11 closed 2026-12-06: no limit on competition entries). D14 is folded into D56. D17 (unpaid entries become drafts when the competition closes) was confirmed 2026-12-06. D15, D43–D55 and D61–D65 stay open above.
