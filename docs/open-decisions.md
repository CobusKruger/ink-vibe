# Open decisions (owner)

Maintained in this one file. Numbers are stable. Each item has the default I will apply if you just say "defaults".
Last updated 2026-12-06.

## A. Needs something from you (copy, files, designs)

| # | What | Where it is used |
|---|---|---|
| D15 | Payfast logo file | Mandjie and Betaal payment method (word "Payfast" stands in) |
| D20 | Afrikaans for 6 competition/mandjie messages (`MANDJIE-UITGETEKEN`, `MANDJIE-LEEG`, `MANDJIE-VERWYDER-GEDOEN`, `MANDJIE-BETAAL-FOUT`, `UITSLAE-OP-DIE-WEBWERF-TEKS`, `SKRYF-KOMP-FOUT`) | Mandjie, Skryf, results page |
| D21 | Afrikaans for the verification e-mail (subject, body); 5 Meld aan messages (verified, link invalid, not yet verified, resend text, resend button); the empty-e-mail error on Registreer | Registreer, Meld aan, e-mail |
| D36 | Afrikaans for ~12 renewal texts (renewal e-mails, a few membership notices, two whole-rand admin errors, "Jou lidmaatskap het verander" body); list in `docs/afrikaans-translation-sheet.md` | Membership |
| D37 | Name of the Users-page link that lists unverified accounts (placeholder `ADMIN-GEBRUIKERS-ONBEVESTIG-AANSIG`) | wp-admin |
| D56 | Designs for 15 screens that have no board: (1) Betaal empty cart, (2) Betaal and pay page when signed out, (3) invalid or someone else's order link, (4) pay page for an already-paid order, (5) thank-you while Payfast hasn't confirmed, (6) thank-you after failed or cancelled payment, (7) thank-you for competition-entry orders, (8) checkout error messages, (9) return or cancel from Payfast, (10) privacy-request confirmation, (11) password-protected post form, (12) generic error screens (expired token, not allowed), (13) date archives, (14) attachment pages, (15) Memberships "restricted content" and members area. Items 1–9 and 12 are the ones members actually hit. | Checkout and misc |
| D57 | Afrikaans for 6 checkout messages (`BETAAL-LEEG`, `BETAAL-UITGETEKEN`, `BESTELLING-ONGELDIG`, `BESTELLING-BETAAL-KLAAR`, `BESTELLING-WAG`, `BESTELLING-MISLUK`) | Betaal, order pages |

| D58 | Afrikaans for 7 Skryf edit-mode texts (`SKRYF-WYSIG-TITEL`, `-STOOR`, `-GESTOOR`, `-FOUT`, `-GEEN-TOEGANG`, `-HUIDIG-LEER`, and a "saved" notice after editing a published work) | Skryf edit mode |

## B. Choices (reply with the number, or "defaults")

| # | Question | My default |
|---|---|---|
| D11 | Competition entry limit: 3 per type was inherited from the old page spec (copied from the challenge rule), not from a board or from you. | Optional per-competition limit set in the admin; empty means no limit. |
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

## C. I will settle these myself (from the boards or data); I only come back if they conflict

- D39 cover band height, D40 hero badges on `--tint-lg`, D44 user menu links, D45 "Begin skryf" header button style: read the boards and match them.
- D41 Gedigte podium 8 or 9: data check.
- D42 `SectionHeader` adoption: adopt it where a board uses it.
- Competition reminder e-mails and closing (built as: e-mail lists titles in one line; sender comes from the site-wide setting; the closing sweep is hourly; the closed announcement keeps the old board view). To fix on my side: singular wording ("1 inskrywing" not "1 inskrywings"); clear the competition link on an entry that was turned back into a draft so it can be entered elsewhere. The "Onbeperkte inskrywings" hero pill and the "Inskrywings" overview row follow D11.
- Edit mode (built as: lapsed members may edit their own published work; type changeable among gedig/storie/artikel; basket entries keep type, competition and category; a draft can be entered into the mandjie). Whether drafts and entries show on the profile Bydraes tab: follow the ProfielBydraes board.

## Closed (for reference)

D1–D10, D12–D14, D16–D19, D22–D35, D38. D14 is folded into D56.
