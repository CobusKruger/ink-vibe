# Handoff to the design agent: screens built without a board

Written 2026-12-06. Audience: the agent that owns the Claude Design canvas "INK Site Design".

## Why this exists

The site is a full end-to-end theme (owner ruling D30, 2026-12-05): a visitor or member never sees a standard WordPress or WooCommerce screen. While building the worklist, Claude Code reached screens that no board draws. Each one is currently built from the existing primitives (`.ink-card`, `.ink-notice`, `.ink-btn`, the auth form fields) so nothing stock is shown. These are stand-ins. **The owner wants real boards for them.** Please design each one, add it to the canvas, and say which board names you used.

When a board arrives, Claude Code replaces the stand-in layout and the copy. Where a board carries Afrikaans wording, that wording is used as written. Where it carries none, the screen keeps a `[NEEDS HUMAN AFRIKAANS] KEY` marker until the owner supplies copy.

## Rules to design against

- Match the existing boards: same header and footer, the same primitives (buttons, pills, cards, forms, `ink-notice`), the same spacing tokens.
- Notices: `ink-notice` has three tones (default green, `--waarskuwing`, danger). The boards currently spell the warning tone `ink-notice--waarsku`. The code uses `ink-notice--waarskuwing` (colour `--wp--preset--color--warning`, #D4A418), not gold. Please use the same class name on new boards.
- Afrikaans only. "e-posadres" is always one word. Use ’ for the apostrophe. Whole-rand prices (R40, not R40,00).
- Give every state its own board (or one board with labelled states). Show the page as a signed-in or signed-out member, whichever applies.
- Mobile as well as desktop, like the other boards.

## A. Checkout and order screens (highest priority; members hit these)

Boards that exist: **Betaal** (checkout), **BestellingBetaal** (pay for an order), **BestellingOntvang** (thank-you), **Mandjie**. Each draws only the happy path. Missing states:

| # | Screen | Address | Notes |
|---|---|---|---|
| 1 | Betaal with nothing to buy | `/betaal/` | The cart is empty. Give a way back (Lidmaatskap, Kompetisies). |
| 2 | Betaal and order-pay when signed out | `/betaal/`, `/betaal/order-pay/<id>/` | Visitor is sent to Meld aan and back. Show what they see before and on return. |
| 3 | Invalid order link, or someone else's order | `/betaal/order-pay/<id>/` | Same screen for both; it must not reveal that the order exists. |
| 4 | Pay page for an order that is already paid | `/betaal/order-pay/<id>/` | Link on to the thank-you or the profile. |
| 5 | Thank-you while Payfast has not confirmed yet | `/betaal/order-received/<id>/` | Payment is confirmed by a separate server call that can arrive after the member returns. Needs a calm "we are waiting" state. |
| 6 | Thank-you after a failed or cancelled payment | `/betaal/order-received/<id>/` | Offer "probeer weer". |
| 7 | Thank-you for competition-entry orders | `/betaal/order-received/<id>/` | Entries are paid through the mandjie. The thank-you should say which entries were submitted and for which competition. Membership orders use the existing thank-you. |
| 8 | Checkout error messages | `/betaal/` | Field errors, payment-method error, stock/availability errors. Show the pattern, not every message. |
| 9 | Return or cancel from Payfast | `/betaal/…` | What the member sees when they press "cancel" on Payfast. |
| 12 | Generic error screens | any | Expired link or token, "you are not allowed to see this". One shared design is fine. |

Copy keys waiting on boards: `BETAAL-LEEG`, `BETAAL-UITGETEKEN`, `BESTELLING-ONGELDIG`, `BESTELLING-BETAAL-KLAAR`, `BESTELLING-WAG`, `BESTELLING-MISLUK`.

## B. Mandjie states (board **Mandjie** shows only a full mandjie, 7 entries, signed in)

- Signed out (`MANDJIE-UITGETEKEN`).
- Empty (`MANDJIE-LEEG`).
- Notice after "Verwyder" (`MANDJIE-VERWYDER-GEDOEN`).
- Payment failed or cancelled (`MANDJIE-BETAAL-FOUT`).

Also: **Skryf, competition chosen, entry refused** (for example the competition has closed or the work type is not allowed): `SKRYF-KOMP-FOUT`. Boards SkryfInKompetisie, SkryfAktiefKompetisie and SkryfStorieKompetisie show only the mandjie note.

## C. Skryf edit mode (new feature, no board)

A member can edit a work they already published, a draft, or an entry in the mandjie. It opens at `/skryf/?wysig=<id>` and is reached from the **Wysig** buttons on the profile (My Profiel → Bydraes) and in the Mandjie. Currently it reuses the Skryf form with different texts. Please draw:

- The form in edit mode (title, saved-state, save button, how it differs from a new work).
- "Saved" notice after editing a published work.
- Save error.
- "You may not edit this work" (not the author, or the work is gone).
- Showing the current text when the editor opens (`SKRYF-WYSIG-HUIDIG-LEER` is the empty-text case).
- Edit a mandjie entry: type, competition and category stay fixed; show that.
- Turn a draft into a competition entry (it goes into the mandjie).

Copy keys: `SKRYF-WYSIG-TITEL`, `-STOOR`, `-GESTOOR`, `-FOUT`, `-GEEN-TOEGANG`, `-HUIDIG-LEER`.

## D. Sign-in and registration additions

Registreer now has a **password field** and a **verification step**: the member must click a link in an e-mail before they can sign in (48 hours, single use). Boards **Registreer**, **RegistreerFout**, **RegistreerVoltooi** and **TekenIn** exist but pre-date this. Please add:

- Registreer complete: "check your e-mail" (RegistreerVoltooi may need updating).
- **The verification e-mail** itself (subject and body), in the same layout as the MandjieHerinnering board.
- Meld aan after clicking the link: verified, link invalid or expired, "not verified yet" when someone signs in too early, with a "stuur weer" button.
- Registreer with an empty e-posadres (field error).

Copy keys: `BEVESTIG-EPOS-ONDERWERP`, `BEVESTIG-EPOS-INHOUD`, `MELD-AAN-BEVESTIG`, `MELD-AAN-BEVESTIG-ONGELDIG`, `MELD-AAN-ONBEVESTIG`, `MELD-AAN-HERSTUUR`, `MELD-AAN-HERSTUUR-KNOPPIE`, `REG-EPOS-LEEG`.

## E. Membership renewal (auto-renew)

Memberships renew automatically through Payfast subscriptions (ticked by default). Boards **ProfielLidmaatskap…** (Aktief, Binnekort, Gekanselleer, Kanselleer, KanselleerBevestig, Verval, Geen) exist. Missing:

- The **e-mails**: renewal reminder, "renewal failed", "two weeks before lapse", "your membership has changed" (when a member switches term), and "renewal payment received". Match the MandjieHerinnering board's style.
- Notices on the Lidmaatskap page for: renewal payment failed, renewal moved to the new term, auto-renew switched off.

Copy keys: `EPOS-HERNIEU*`, `EPOS-HERNUWING-BINNEKORT*`, `EPOS-VERVAL-TWEE-WEKE*`, `EPOS-LIDMAATSKAP-VERANDER*`, `EPOS-BETALING-MISLUK-ONDERWERP`, `LID-HERNUWING-FOUT`, `LID-HERNUWING-GESKAKEL`.

## F. Other stock screens (lower priority; few members see them)

| # | Screen |
|---|---|
| 10 | Privacy-request confirmation |
| 11 | Password-protected post form |
| 13 | Date archives |
| 14 | Attachment pages |
| 15 | Memberships "restricted content" and members area |

## G. Not for you

Admin screens (wp-admin) are exempt from the no-stock-screens rule and need no board: Users "E-pos bevestig" column, "E-pos afsender" settings, whole-rand price errors, the renewal-failure admin alert.

## Already settled; no board needed

- The Payfast logo is still wanted as an asset (`D15`); the word "Payfast" stands in until the owner supplies a file.
- Reminder e-mails for unpaid mandjie entries have a board (**MandjieHerinnering**) and follow it.
