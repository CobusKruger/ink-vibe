# 09 Betaal and Mandjie: basket, checkout, pay-for-order, thank-you, status screens

How a writer pays on INK: competition entries from the **Mandjie**, and memberships through **Betaal**. WooCommerce and the WooCommerce Payfast gateway own the cart, the order, the nonce, the Payfast hand-off and the ITN; INK only presents. Written from the Claude Design canvas and the code as built (D46).

## 1. Addresses (all Afrikaans, D52)

| Address | What | Code |
|---|---|---|
| `/mandjie/` | The competition-entry basket (system Page `mandjie`) | `Ink\Competitions\Basket` (block `ink/kompetisie-mandjie`) |
| `/betaal/` | Checkout (system Page `betaal` is WooCommerce's checkout page) | `Ink\Checkout\Page` (block `ink/betaal`) |
| `/betaal/bestelling-betaal/<id>/` | Pay for an order left unpaid, and the Payfast hand-off | `Page::renderPay()` |
| `/betaal/bestelling-ontvang/<id>/` | Thank-you, and the waiting/failed screens | `Page::renderReceived()` |

WooCommerce's own `?key=` and `pay_for_order` arguments cannot be renamed (D52). The old English endpoints (`order-pay`, `order-received`, at the root or under `/betaal/`) and the cart page redirect 301 to the Afrikaans ones (`StockScreens::target()`); there is no cart page: "view cart" lands on `/betaal/`. Template `page-betaal.html` is put ahead of WooCommerce's own checkout template (`Module::templateHierarchy()`).

## 2. Boards

Canvas page "Checkout and basket": `Mandjie · kompetisie-inskrywings` (Mandjie), `Mandjie · uitgeteken` (MandjieUitgeteken), `Mandjie · leeg` (MandjieLeeg), `Mandjie · inskrywing verwyder` (MandjieVerwyder), `Mandjie · betaling misluk of gekanselleer` (MandjieBetaalFout), `Mandjie · herinnering (e-pos)` (MandjieHerinnering); `Betaal (checkout)` (Betaal), `Betaal · niks om te betaal` (BetaalLeeg), `Betaal · foutboodskappe` (BetaalFoute), `Meld aan · om te betaal` (MeldAanBetaal); `Bestelling · betaal` (BestellingBetaal), `· ontvang` (BestellingOntvang), `· ontvang (kompetisie-inskrywings)` (BestellingKompetisie), `· ongeldige skakel` (BestellingOngeldig), `· reeds betaal` (BestellingReedsBetaal), `· wag vir Payfast` (BestellingWag), `· betaling misluk` (BestellingMislukt), `Betaal · gekanselleer by Payfast` (BetaalGekanselleer). The refused-entry board `Skryf · inskrywing geweier` is on "Write" (see 08).

## 3. Mandjie (`/mandjie/`)

Hero "Jou inskrywingsmandjie" with the name of the newest open competition as lede. States, from `Basket::render()`:

| State | Content |
|---|---|
| Signed out | card "Meld aan om jou mandjie te sien": "Jou inskrywings word aan jou profiel gekoppel. Meld aan om te sien wat vir betaling wag.", `Meld aan` (returns to `/mandjie/` through `?terug=`), `Registreer gratis` |
| Empty | "Jou mandjie is leeg": "Wanneer jy vir ’n kompetisie inskryf, wag jou inskrywings hier totdat jy betaal het.", `Skryf ’n inskrywing`, `Meer oor die kompetisie` (to the competition's announcement page) |
| With entries | per open competition: warning notice "Hierdie inskrywings is gestoor maar nog nie ingedien nie. Hulle word eers vir die kompetisie oorweeg nadat jy betaal het. Die kompetisie sluit op <datum>."; a card of category groups (heading per category, for example "Gedigte: Volwassenes", "Kortverhale"), one row per entry: title, facts ("6 reëls · 31 woorde"), fee ("R40"), `Wysig` (to Skryf edit mode) and `Verwyder`; a summary card "Opsomming" ("7 inskrywings × R40"), "Totaal", "Betaalmetode Payfast", "Jy word na Payfast gestuur om veilig te betaal.", `Betaal R280` and `Skryf nog ’n inskrywing` |
| After Verwyder | green notice "“<titel>” is uit jou mandjie verwyder." (shown only to the entry's owner), list and totals updated |
| After a failed or cancelled payment (`?ink_mandjie=fout`) | red notice "Jou betaling het nie deurgegaan nie. Jou inskrywings is nog in die mandjie; probeer weer wanneer jy gereed is." |

Rules:
- Only editions in state `open` appear; once a competition closes its unpaid entries cannot be paid and become konsepte (D17, hourly sweep `EntryClosing`).
- **Verwyder** (D64): no confirmation step; it only takes the work out of the competition (`Entries::releaseToDraft()`); the work stays as the writer's konsep, with its competition link and entry meta cleared, so it can be entered again from Skryf (`Entries::releaseToDraft()`, also used by the closing sweep). Only the author's own unpaid entry can be removed (`Basket::mayRemove()`).
- **Betaal** (`ink_mandjie_betaal`, nonce `ink_mandjie`): `EntryPayment::checkout()` makes one WooCommerce order per competition (a fee line per entry at the edition's fee, whole rand; D37 rounds a fee with cents) and sends the writer to that order's pay page. A refusal returns to the mandjie with `fout`.
- A paid entry stays `pending` (never public) with `ink_inskrywing_betaal = ja`; only the Payfast gateway's `woocommerce_payment_complete` (the ITN) marks entries paid (`EntryPayment::onPaymentComplete()`); an order completed by hand or by another gateway pays for nothing.
- Header pill and mobile entry: see 06.
- **Reminder e-mails** (board MandjieHerinnering, D13, D67, D68, D72): four letters to a writer with unpaid entries in an open competition: a day after the last entry was added, then two weeks, one week and one day before closing; Action Scheduler per writer and edition, re-read live on send so a paid or emptied basket sends nothing. Letters are ON at go-live (D72). Singular wording ("1 inskrywing") is still to be built (open-decisions section C).

## 4. Betaal (`/betaal/`)

`Page::renderCheckout()`. Hero "Betaal", lede "Net een laaste stap. Maak jou betaling om jou lidmaatskap te aktiveer." Cards:

1. "Jou besonderhede": Voornaam, Van, "Land of streek" (Suid-Afrika, Namibië, Botswana, Nederland, Verenigde Koninkryk, Verenigde State van Amerika, Ander land; the country is optional, "Ander land" posts none), "E-posadres". The checkout form is trimmed to these four fields (`Module::checkoutFields()`): no address, phone, note or shipping.
2. "Jou bestelling": table Produk/Totaal with the lines, Subtotaal, Totaal; for a membership the box "Hernieu my lidmaatskap outomaties" ("Jy kan enige tyd kanselleer. Jou lidmaatskap bly aktief tot die volgende hernieuwingsdatum."), ticked by default (see 10).
3. "Betaalmetode" Payfast ("Jy word na Payfast gestuur om veilig te betaal. Ons sien nooit jou kaartbesonderhede nie."), button `Betaal R600`. The Payfast logo is the word "Payfast" until the owner supplies the file (D15, open).

States: **empty cart** "Daar is niks om te betaal nie." / "Jou bestelling is leeg" with `Kyk na lidmaatskap` and `Sien kompetisies`; **signed out** the "Meld aan om jou betaling te voltooi." card (D53: signing in is required to buy a membership; after signing in the visitor returns to Betaal or the pay page); **errors** (board BetaalFoute): red list "Daar is iets om reg te stel voordat jy kan betaal:" with lines per failed field (for example "Vul asseblief jou voornaam in.", "Vul asseblief jou van in.", "Gee ’n geldige e-posadres.", "Payfast is tans nie beskikbaar nie. Probeer weer oor ’n paar minute."), hints under the fields ("Voornaam is nodig.", "Van is nodig.", "Dit lyk nie soos ’n geldige e-posadres nie."), a red border on the Payfast row for a payment-method error; other WooCommerce errors (stock, gateway) stay in the list as worded. One membership per cart (D54): adding a second replaces the first (`SingleMembership`).

## 5. Pay for an order (`/betaal/bestelling-betaal/<id>/`)

`Page::renderPay()`, for an order left unpaid (membership or entries; the mandjie sends writers here).

- Wrong order, someone else's, or no capability: the same "Bestelling nie gevind nie" screen ("Ons kon nie hierdie bestelling vind nie." / "Hierdie skakel is ongeldig of het verval." / "Maak seker dat jy aangemeld is met die profiel waarmee jy bestel het, en dat jy die volledige skakel gebruik."; `Gaan na my profiel`, `Kontak ons`). It never says whether the order exists. Access: the order key in the URL, or being the order's customer (`Page::mayView()`).
- Signed out: the Meld aan card (the same one as on Betaal).
- Unpaid: hero "Betaal jou bestelling" ("Maak jou betaling vir bestelling <nr>."), card "Bestelling <nr>" with the lines, `Betaal R…`. Pressing it posts WooCommerce's `woocommerce_pay` form and shows the Payfast hand-off (an auto-submitting form dressed as INK's button; the gateway's English cancel link is left out).
- Already paid: "Bestelling <nr>" / "Hierdie bestelling is reeds betaal." / "Jou betaling is ontvang. Daar is niks meer om te doen nie." with `Sien bestelling` and `Gaan na my profiel`.
- Cancelled at Payfast (`?gekanselleer=1`, from the cancel link rewritten by `Module::cancelUrl()`): "Betaling gekanselleer" / "Jy het die betaling by Payfast gekanselleer. Niks is gehef nie." / warning "Jou bestelling wag nog. Jy kan enige tyd terugkom om te betaal." with `Betaal nou`, `Gaan na my profiel`. The order stays payable.

## 6. Thank-you and status screens (`/betaal/bestelling-ontvang/<id>/`)

`payState()` maps the order status: `processing`/`completed` is paid; `failed`/`cancelled` is failed; anything else waits.

| State | Screen |
|---|---|
| Paid, membership | "Bestelling ontvang", lede "Jou lidmaatskap is nou aktief.", green "Dankie! Jou bestelling is ontvang.", summary list (Bestelnommer, Datum, Totaal, E-posadres), "Bestellingsbesonderhede" table, the auto-renew line ("Jou lidmaatskap word outomaties hernieu op <datum>. Jy kan enige tyd kanselleer."), `Gaan na my profiel`, `Begin skryf` |
| Paid, competition entries | "Bestelling ontvang", "Jou inskrywings is ingedien.", "Dankie! Jou inskrywings is betaal en tel nou vir die kompetisie.", card "Ingediende inskrywings" (competition and closing date, each entry with type and category, for example "gedig · Volwassenes"), "Jy kan jou inskrywings enige tyd onder My profiel, Bydraes sien.", `Gaan na my profiel`, `Skryf nog ’n inskrywing` |
| Waiting | "Ons wag vir Payfast", neutral notice (`ink-notice--neutraal`, because nothing has succeeded yet) "Jy hoef niks te doen nie. Hierdie bladsy herlaai vanself sodra Payfast jou betaling bevestig."; status "Wag vir bevestiging"; "Het dit langer as 15 minute geneem? Kontak ons met jou bestelnommer."; `Herlaai nou`, `Gaan na my profiel`. The page reloads itself every 10 seconds, at most 90 times (15 minutes), counted in `sessionStorage`. |
| Failed | "Betaling misluk", red "Payfast het nie jou betaling aanvaar nie. Probeer asseblief weer.", "Dink jy ons het jou reeds gehef? Kontak ons met jou bestelnommer." (it never claims the member was not charged); `Probeer weer`, `Gaan na my profiel` |
| Failed or cancelled **competition-entry order**, viewer is its customer | not shown: redirect to `/mandjie/?ink_mandjie=fout` (D63; `Module::entriesBackToBasket()`) |
| Wrong or foreign order | "Bestelling nie gevind nie" (as in 5) |

## 7. E-mails (D50)

WooCommerce's English customer e-mails are switched off in code. `Checkout\OrderEmails` sends Afrikaans Notifications letters (processing, completed, failed, on hold, customer note), one letter for both a membership and an entry order, linking only to INK pages (`StockScreens::viewOrderUrl()`: a paid order opens the thank-you page, an unpaid one the pay page). An automatic renewal order gets no order letter; the "renewed" letter replaces it (see 10). Sender: the single `ink_mail_sender` setting (the boards' `kompetisie@`/`lidmaatskap@` addresses are ignored; set a real one before go-live).

## 8. Rulings

D13 (reminders), D15 (Payfast logo open), D16 (pill), D17 and D63 and D64 (closing, failed payment, Verwyder), D30 (no stock screens), D37, D50, D52 (Afrikaans addresses), D53, D54, D67, D68, D72. Prices are whole rand everywhere (`PriceFormat`). Notice classes: see 06.

## 9. Deviations

- Betaal board label "E-pos"; code "E-posadres" (ruling, and open-decisions section C).
- Betaal board and renewal copy use "hernuwing"; code "hernieuwing" (ruling `hernieu-2026-12.md`).
- The Betaal lede always speaks of "jou lidmaatskap" (board copy), also when the cart holds only entries; entries normally never reach `/betaal/` (the mandjie goes straight to the pay page).
- The board BetaalGekanselleer is drawn on Betaal; the code shows it on the pay page of the order (`?gekanselleer=1`).
- Not verified on a real Payfast cancel (the Payfast plugin is not in the repo; open-decisions "To verify").

## 10. Where the code lives and tests

- `ink-core/src/Checkout/` (`Module`, `Page`, `StockScreens`, `OrderEmails`), `src/Competitions/` (`Basket`, `BasketReminders`, `Entries`, `EntryPayment`, `EntryClosing`, `EntryFacts`), `src/Entitlement/SingleMembership.php`, `RecurringBilling::checkoutChoiceHtml()`; theme `templates/page-betaal.html`, `page-mandjie.html`, `patterns/betaal.php`, `patterns/mandjie.php`, `assets/css/betaal.css`, `mandjie.css`.
- Tests: `tests/Unit/Checkout/CheckoutPagesTest.php`, `OrderEmailsTest.php`; `tests/Unit/Competitions/MandjieLifecycleTest.php`, `CompetitionEntriesTest.php`; `tests/Unit/Entitlement/SingleMembershipTest.php`. Checking in a browser on nuwe-ink is still open.
