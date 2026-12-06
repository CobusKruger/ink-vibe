# Handoff: boards for the stand-in screens

For the implementing agent. Answers `docs/handoffs/design-boards-needed.md` (2026-12-06). All boards are on the canvas "INK Site Design": https://claude.ai/artifact/Jt2Mu13Qg9kRu3V2wrQXkr

## Read this first

- Afrikaans on the boards is used as written. It is my proposal and the owner may still correct wording; where he does, the board changes and this doc is not re-issued.
- Every new board is built from the existing primitives (`ink-card`, `ink-notice`, `ink-btn`, auth fields, `ink-bestelling` tables). No new components, no new tokens.
- Notices on new boards use `ink-notice--waarskuwing` (warning), `ink-notice--ok` (success) and `ink-notice--fout` (danger). A plain `ink-notice` is the neutral tone. Older boards still spell the warning tone `ink-notice--waarsku`; use the code's class name everywhere.
- Prices are whole rand (R40, R50, R60, R300, R600) on every board, membership boards included. No decimals anywhere. Earlier copies of the membership boards showed `R600,00`, so ignore any such price in earlier exports.
- Mobile: the existing boards are desktop only (only the menus have 390px boards). The new boards follow that. All of them use the existing grids, which collapse at 900px. Copy rulings from review: the membership benefit line reads "Ondersteun Afrikaanse letterkunde"; skrywer and bydrae are lower case in running text ("Volg ’n skrywer of stoor ’n bydrae na jou leeslys.").

## Where to find them

The canvas is grouped by function, one set of functionality per page: "Checkout and basket" (checkout, orders, mandjie), "Write" (Skryf, competition entry, edit mode), "Membership" (Lidmaatskap pages, the profile membership tab states, renewal emails), "Sign in and account" (sign-in, registration, e-mail verification, password reset, unsubscribe), "Errors and system screens" (404, no access, expired link, privacy, protected, members only), "Info and contact" (About, Inkpols, Kontak), "Challenges" and "Competition" (announcements, results, gala). "My profile" keeps the other profile tabs.

## A. Checkout and order screens (canvas page: Checkout and basket)

| # | Board | Copy key |
| --- | --- | --- |
| 1 | Betaal · niks om te betaal | BETAAL-LEEG |
| 2 | Meld aan · om te betaal (what a signed-out visitor sees on /betaal/ and order-pay; after signing in they land on the existing Betaal or Bestelling · betaal) | BETAAL-UITGETEKEN |
| 3 | Bestelling · ongeldige skakel (same screen for a wrong or someone else's order) | BESTELLING-ONGELDIG |
| 4 | Bestelling · reeds betaal | BESTELLING-BETAAL-KLAAR |
| 5 | Bestelling · wag vir Payfast | BESTELLING-WAG |
| 6 | Bestelling · betaling misluk | BESTELLING-MISLUK |
| 7 | Bestelling · ontvang (kompetisie-inskrywings) | none yet |
| 8 | Betaal · foutboodskappe (field errors, payment method error, list at the top) | none yet |
| 9 | Betaal · gekanselleer by Payfast | none yet |
| 12 | Fout · geen toegang, and Fout · skakel het verval (Errors and system screens page) | none yet |

Notes:

- Board 3 says "Ons kon nie hierdie bestelling vind nie" for both cases and never confirms the order exists.
- Board 5 is a neutral (not green) notice because nothing has succeeded yet. The page refreshes by itself; the board shows the text only.
- Board 6 never says the member was not charged, because we cannot know that. It tells them to contact us with the order number.
- Board 9 says "Niks is gehef nie" because pressing cancel at Payfast means no payment was taken.
- Board 8 is the pattern: `ink-hint--fout` under each field, a red `ink-notice--fout` list at the top, and a red border on the Payfast row for a payment-method error. Stock/availability errors use the same list.
- Board 7 lists every submitted entry with its type and category, the competition name and the closing date.

## B. Mandjie states (canvas page: Checkout and basket; the refused-entry board is on Write)

| Board | Copy key |
| --- | --- |
| Mandjie · uitgeteken | MANDJIE-UITGETEKEN |
| Mandjie · leeg | MANDJIE-LEEG |
| Mandjie · inskrywing verwyder (green notice, then the list and totals update: 6 × R40 = R240) | MANDJIE-VERWYDER-GEDOEN |
| Mandjie · betaling misluk of gekanselleer | MANDJIE-BETAAL-FOUT |
| Skryf · inskrywing geweier (competition closed) | SKRYF-KOMP-FOUT |

Verwyder is immediate with a notice afterwards; there is no confirmation step. **Open:** whether a removed entry is deleted or stays as a draft is not decided, so the notice says only that it was removed from the mandjie. Other refusals (for example a work type the competition does not accept) use the same red notice above the form: "Hierdie inskrywing kon nie gestoor word nie. \[rede\]"

## C. Skryf edit mode (canvas page: Write)

Seven boards, all `/skryf/?wysig=<id>`:

| Board | What it shows |
| --- | --- |
| Skryf · wysig gepubliseerde werk | Title "Wysig jou gedig" ("Wysig jou storie" or "Wysig jou artikel" for those types), no intro line under the title, type shown as fixed text (cannot change), the text pre-filled, "Stoor veranderinge" and "Kanselleer". No competition box and no draft button. |
| Skryf · wysig · gestoor | Green notice with a link "Sien jou gedig" (storie or artikel by type) |
| Skryf · wysig · stoor het misluk | Red notice; the text stays in the editor |
| Skryf · wysig · teks kon nie laai nie | Warning notice "Ons kon nie die teks van hierdie gedig laai nie…" (storie or artikel by type) and an empty text area (SKRYF-WYSIG-HUIDIG-LEER) |
| Skryf · wysig · geen toegang | Heading "Jy kan nie hierdie gedig wysig nie" (storie or artikel by type), red notice "Ons kan nie hierdie gedig vir jou oopmaak nie." and a button. No explanation line. Same message for "not yours" and "gone" |
| Skryf · wysig · inskrywing in mandjie | Competition, category and type as read-only text, with the reason and how to change them; button "Stoor en terug na mandjie" |
| Skryf · wysig konsep · maak inskrywing | Draft: note "Hierdie gedig is nog ’n konsep." (type word by type), competition picker shown; buttons "Stoor konsep" and "Sit in mandjie (R40)" |

Copy keys: SKRYF-WYSIG-TITEL ("Wysig jou gedig/storie/artikel", by type), -STOOR ("Stoor veranderinge"), -GESTOOR, -FOUT, -GEEN-TOEGANG, -HUIDIG-LEER.

**Body field label (all Skryf form boards, new and edit):** the label above the text area depends on the selected type, not "Jou werk": "Skryf jou gedig", "Skryf jou storie" or "Skryf jou artikel". It changes when the member picks another type. Edit-mode boards, where the type is fixed, show the label of that type (the boards show the gedig version). The title placeholder follows the type too ("Gee jou gedig ’n titel..."). General rule on all boards: where the type is known, say gedig, storie or artikel instead of "werk"; where it is not known (the protected-item board, membership notices on the write page) say "bydrae". Collective uses (the "Werke" tabs, "Deel jou werk", the membership pitch, the competition rules) are unchanged; the owner has not ruled on them.

**Challenge hint:** in the "Aktiewe uitdagings" box the hint reads "Merk enige uitdagings waarvoor jy hierdie \[gedig/storie/artikel\] wil inskryf.", with the word for the selected type, and it changes with the type like the body label.

## D. Sign-in and registration (canvas page: Sign in and account)

- **Registreer** already had the password field. Your note that it pre-dates it was out of date; only the finish screen and the email step were missing.
- **Registreer · voltooi** is updated ("Kyk in jou e-pos", 48 hours, a hint about the spam folder).
- **Registreer · bevestigingse-pos**: the verification email (subject "Bevestig jou e-posadres"). The sender address `profiel@ink.org.za` is a placeholder; confirm it with the owner.
- **Meld aan · e-posadres bevestig** (after the link), **· bevestigingskakel ongeldig** (with a form to request a new link), **· nog nie bevestig nie** (with "Stuur die e-pos weer"), **· bevestigingskakel herstuur**.
- **Registreer · e-posadres leeg**: field error under the e-posadres field.

## E. Membership renewal

- **Lidmaatskap · e-posse (hernuwing)** on the Membership page has five emails: 7 days before renewal, renewal paid, renewal failed, two weeks before lapse (auto-renew off), membership changed. Copy key mapping: EPOS-HERNUWING-BINNEKORT = email 1, EPOS-HERNIEU = email 2, EPOS-BETALING-MISLUK = email 3, EPOS-VERVAL-TWEE-WEKE = email 4, EPOS-LIDMAATSKAP-VERANDER = email 5. The seven-day lead time is a placeholder; use the real schedule.
- Three profile boards (Membership page): **Hernuwing misluk** (LID-HERNUWING-FOUT), **Hernuwing verskuif** and **Outomatiese hernuwing af** (LID-HERNUWING-GESKAKEL).
- The email about a membership change names only the new term (12 maande), because I do not have the price list for the other terms.

## F. Other stock screens

Built (Errors and system screens page): **Privaatheidsversoek · bevestig**, **Beskermde werk · wagwoordvorm**, **Net vir lede** (restricted content). Not built, with a recommendation:

- Date archives (13): reuse the Ontdek list layout with a heading like "Argief: November 2026".
- Attachment pages (14): do not show a page; send the visitor to the work the file belongs to.

## Differences from your description

- "e-posadres" is always one word. The sign-in label is now "Gebruikersnaam of e-posadres" on all boards that have it, and a typo ("e-posadress") in the sign-in error text is fixed. **Settled:** use the same spelling in code.
- Boards use `ink-notice--ok` for green, not `--default`. Keep the class names the code already has.

## Not drawn, still open

- Payfast logo file (D15). The boards use the existing Payfast image, which is a placeholder.
- Mobile versions of any page.
- Done, no longer open: the `,00` prices on the membership boards are now whole rand.
