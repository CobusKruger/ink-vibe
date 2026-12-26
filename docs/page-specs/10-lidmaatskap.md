# 10 Lidmaatskap: offer page, My profiel Lidmaatskap tab, automatic renewal, renewal e-mails

Membership is what lets a writer publish their own work outside competitions (see 08). WooCommerce, WooCommerce Memberships and the WooCommerce Payfast gateway own products, prices, orders, the membership record and the ITN; `ink-core` adds the plan seam, the renewal engine and the letters; the theme presents. Written from the Claude Design canvas and the code as built (D46).

## 1. Addresses and boards

- `/lidmaatskap/` (system Page, template `page-lidmaatskap.html`, pattern `ink-foundation/lidmaatskap`). Forms post to `/betaal/` (see 09).
- My profiel, tab Lidmaatskap: `/my-profiel/#lidmaatskap`, cancel steps `?ink-lid=kanselleer` and `?ink-lid=bevestig` (`RenewalActions::STEP_ARG`), result notice `?ink-lid-kennis=<fout|geskakel>`.
- Interim template `page-my-profiel-lidmaatskap.html` hosts `lidmaatskap-hernu` for tests only; it has no system Page (`SystemPages::EXCLUDED`).
- **Boards, canvas page "Membership":** `Lidmaatskap · uitgeteken` (LidmaatskapUit), `· ingeteken` (LidmaatskapIn), `· aktief` (LidmaatskapAktief), `· verval` (LidmaatskapVerval); profile tab `My profiel · Lidmaatskap ·` `geen` (ProfielLidmaatskapGeen), `aktief`, `verstryk binnekort` (Binnekort), `gekanselleer`, `kanselleer · 1` (Kanselleer), `kanselleer · 2` (KanselleerBevestig), `verval`; `Lidmaatskap · hernuwing misluk` (…HernuwingMislukt), `· hernuwing verskuif` (…HernuwingVerskuif), `· outomatiese hernuwing af` (…HernuwingAf); `Lidmaatskap · e-posse (hernuwing)` (LidmaatskapEposse); `Onboarding · ingeteken` (OnboardingIn, see 11). The board names say "hernuwing"; the ruling is "hernieu/hernieuwing" (section 9).

## 2. Plans and prices

- Three fixed terms: **1, 6 and 12 months** (`Entitlement\LidmaatskapTerm`). Prices are not in code: they are read from the WooCommerce products at runtime (`MembershipPlans` takes each term's product from the WooCommerce Memberships plan of that length, so linking a product to a plan is the only setup; no option or map exists; `wp ink provision-lidmaatskap`, the `lidmaatskap-produkte` step of `migrate-all`, creates the three products once at cutover at R70, R400 and R700, and never touches a linked product again); an unmapped or priceless plan shows "Prys binnekort beskikbaar" and a disabled "Binnekort beskikbaar" button. Prices show in whole rand with a per-month line ("R60 per maand", "R50 per maand"; boards: R60, R300, R600). No savings or percent-off framing anywhere (FR-4).
- Every plan can be bought with automatic renewal. The default card is the 6-month one when sellable, else the first sellable.
- One membership per cart (D54): choosing another term just replaces the line; quantity never exceeds 1 (`SingleMembership`).
- Signing in is required to buy (D53): a visitor who picks a term is sent to Meld aan and back.

## 3. /lidmaatskap/: states in order

The hero lede and the body depend on `MembershipView::state()` (`Api::membershipSummary()`), the same body that the profile tab uses (`ink_foundation_lid_state_body()` in `inc/lidmaatskap-state.php`, argument `bladsy` or `profiel`).

| State | Lede | Body |
|---|---|---|
| `uit` signed out | "Skep eers ’n gratis profiel. Daarna kan jy lid word om jou eie werk te plaas." | card "Begin met ’n gratis profiel" (free benefit list, `Registreer gratis`, `Meld aan`); card "Lidmaatskap" with the member benefit list and the three term cards, button `Registreer om aan te sluit` (to `/registreer`), "Kies hoe lank jy wil aansluit; jy betaal eers nadat jy geregistreer het. Jou lidmaatskap hernieu by verstek outomaties, en jy kan enige tyd kanselleer." |
| `in` signed in, no membership (also a lapsed member after the grace) | "Sluit aan en plaas jou eie werk op INK." | "Jou gratis profiel" ("Jy het tans toegang tot:"), "Lidmaatskap" ("Sluit aan as lid en geniet ook:"), "Sluit nou aan" with the term picker, the box "Hernieu my lidmaatskap outomaties" and `Sluit nou aan` |
| `aktief` | "Jou lidmaatskap is aktief." | status card and, by renewal kind, the auto-renew card or the renew picker (section 4) |
| `binnekort` active, manual renewal, inside the window | "Jou lidmaatskap is aktief." | as aktief plus warning "Jou lidmaatskap verstryk binnekort. Hernieu nou om al jou voordele te behou." and the renew picker "Hernieu lidmaatskap" ("Kies hoe lank jy jou INK-lidmaatskap wil hernieu. Jou nuwe tydperk begin nadat die huidige een eindig.") |
| `verval` lapsed, inside the grace | "Hernieu jou lidmaatskap om weer jou eie werk te plaas." | "Jou lidmaatskap het op <datum> verstryk.", "Jy het tans toegang tot:" (free list), "Hernieu nou jou lidmaatskap om weer die volgende bykomende voordele te geniet:", picker "Hernieu lidmaatskap" with `Hernieu nou` |

Below every state: the FAQ "Vrae oor lidmaatskap" (four questions: duration, automatic renewal, how to pay, can I cancel). The three prices, benefit lines and FAQ answers are written copy, not data.

**Windows (owner rulings):**
- "Binnekort": the last **7 days** of a 1-month term, the last **14 days** of a 6- or 12-month term, measured from the end date and the **last term purchased** (D9; `MembershipView::SOON_DAYS_SHORT/LONG`). A member whose membership renews automatically (or was cancelled out of it) is never "binnekort".
- **Renewal grace of 3 days** (D48; `RecurringBilling::GRACE_SECONDS`): a lapsed member is offered renewal only within 3 days after the end date; after that the member sees the ordinary `in` offer and no renewal option is shown anywhere (`MembershipView::renewableAfterLapse()`). The same 3 days keep an automatically renewing membership alive for Payfast's charge, which can land hours after Memberships' exact expiry (`RecurringBilling::filterExpire()`).

## 4. My profiel, tab Lidmaatskap

The same state body, with these tab boards:

| Board | State and content |
|---|---|
| Geen | the `in` body (free list, member list, picker) |
| Aktief, automatic renewal | status card (Status "Aktief", Duur "12 maande", Hernieuwing "Outomaties", Volgende hernieuwing, Lid sedert) and ghost button `Kanselleer lidmaatskap`; card "Outomatiese hernieuwing": "Jou lidmaatskap word outomaties hernieu op <datum> vir <bedrag> (<duur>). Jy hoef niks te doen nie." and "Jy kan enige tyd kanselleer. Jou lidmaatskap bly aktief tot die volgende hernieuwingsdatum."; card "Jou voordele" |
| Binnekort / manual | status card with Hernieuwing "Handmatig" and Verstryk <datum>; warning; renew picker (with the auto-renew box, so the member can move to automatic renewal) |
| Kanselleer, step 1 (`?ink-lid=kanselleer`) | "Jou skryfreis op INK is nog maar aan die begin", the member's published count ("Sedert jy lid geword het, het jy N stukke op INK gepubliseer. …"), "As jy kanselleer, verloor jy ná <datum> hierdie voordele:", `Hou my lidmaatskap` and `Gaan voort om te kanselleer` |
| Kanselleer, step 2 (`?ink-lid=bevestig`) | card "Kies eerder ’n korter duur" (term switch, section 5; lists 1, 6 and 12 maande, the member's own disabled, the shortest other one picked: owner D74); card "Kanselleer lidmaatskap": "Jou lidmaatskap bly aktief tot <datum> en word nie weer outomaties hernieu nie. Jy kan die kansellasie tot dan herroep.", optional reasons (Dit is te duur / Ek skryf nie genoeg om dit te regverdig nie / Ek het nie die voordele gebruik nie / Iets anders; free note up to 1000 characters), `Hou my lidmaatskap`, `Kanselleer lidmaatskap` |
| Gekanselleer | status card "Gekanselleerde lidmaatskap" (Status "Gekanselleer", Toegang tot <datum>, Hernieuwing "Geen"); green notice "Jou lidmaatskap is gekanselleer. Dit bly aktief tot <datum> en sal nie weer outomaties hernieu word nie."; "Het jy van plan verander?" with `Herroep kansellasie` ("Herroep die kansellasie voor <datum> en jou lidmaatskap hernieu weer outomaties soos voorheen."); "Jy behou tot <datum>" with the benefit list and "Daarna bly jou gratis profiel aktief." |
| Verval | the `verval` body (inside the grace; after it the Geen board) |
| Hernieuwing misluk | notice above the grid (red) "Die hernieuwingsbetaling het nie deurgegaan nie. Betaal nou om jou lidmaatskap aktief te hou." (`Betaal nou` jumps to the picker) |
| Hernieuwing verskuif | green "Jou hernieuwing is na jou nuwe termyn verskuif. Die volgende hernieuwing is op <datum>." (`?ink-lid-kennis=geskakel`) |
| Outomatiese hernieuwing af | warning "Outomatiese hernieuwing is afgeskakel. Jou lidmaatskap verval op <datum>." |
| Action failed | red "Dit het nie gewerk nie. Jou lidmaatskap het nie verander nie. Probeer asseblief of kontak ons indien dit weer gebeur." (`?ink-lid-kennis=fout`; Payfast refused the call, nothing changed here; D59) |

The Oorsig tab's "In 'n oogopslag" card carries a one-line membership summary ("INK-lid · outomatiese hernuwing <datum>" on the boards).

## 5. Automatic renewal (Payfast subscriptions, no WooCommerce Subscriptions)

Owner ruling 2026-12-05 (Story 4.9): recurring billing is in for launch; the choice "Hernieu my lidmaatskap outomaties" is **ticked by default**.

1. **Choice.** The picker posts `ink_outo` with add-to-cart; it rides the cart item onto the order line; the classic checkout shows the box, which wins (`RecurringBilling`, order meta `_ink_outo_hernu` `ja`/`nee`).
2. **Hand-off.** For an order that is exactly one membership and says `ja`, the gateway's `woocommerce_gateway_payfast_payment_data_to_send` filter adds Payfast's recurring fields (`subscription_type=1`, the term's frequency, `recurring_amount`, `cycles=0`, until cancelled).
3. **First payment.** The gateway completes the order and Memberships grants the membership; the subscription token starts the member's `Renewal` record (user meta, statuses `aktief`, `gekanselleer`, `beeindig`). Card data is never stored.
4. **Each renewal.** Payfast posts an ITN to the same notify URL. `RecurringBilling::onItn()` runs first: recognises it by the stored token and an unseen payment id, verifies signature, Payfast's validation call and source IP, then COMPLETE makes a paid renewal order for the term's product (Memberships extends from the end date; created via `ink-hernuwing`), FAILED records it and sends the "payment failed" letter (access runs to the end of the paid term), CANCELLED ends renewal.
5. **Cancel, revoke, switch** (`RenewalActions`, nonce `ink_lid_hernuwing`, own record only): `Kanselleer lidmaatskap` **pauses** the Payfast subscription and marks the record cancelled with the optional reasons (D29: the real cancel happens at term end, so the member can take it back; the daily sweep keeps retrying until Payfast is closed); `Herroep kansellasie` unpauses (only while still active); `Skakel oor na <duur>` (shorter terms only) changes the amount and frequency of later charges (`ink_lid_skakel`, offered in cancel step 2). A member holds one membership (D34): the switch takes effect only at the end of the current term, when the same membership moves to the new term's plan and the single "changed" letter goes out.
6. **Manual renewal** still works: the picker buys the next term; the new period begins after the current one ends.

## 6. E-mails (Notifications form letters; staff edit copy and toggles)

All letters are ON at go-live (D72, D70); the sender is the single `ink_mail_sender` setting, not the boards' `lidmaatskap@` address. Board `Lidmaatskap · e-posse (hernuwing)` numbers five letters:

| # | Letter (subject) | Sent when | Class and key |
|---|---|---|---|
| 1 | "Jou lidmaatskap word binnekort hernieu" ("Jou lidmaatskap word oor {dae} dae hernieu") | before an automatic renewal, in place of the expiry warning, same schedule | `RenewalEmails::UPCOMING_KEY` |
| 2 | "Jou lidmaatskap is hernieu" | a renewal payment came in | `RENEWED_KEY` |
| 3 | "Ons kon nie jou lidmaatskap hernieu nie" (`Betaal nou`) | Payfast could not collect | `FAILED_KEY` |
| 4 | "Jou lidmaatskap verval oor twee weke" (`Hernieu my lidmaatskap`) | automatic renewal is off, two weeks before lapse | `LifecycleEmails` |
| 5 | "Jou lidmaatskap het verander" (names only the new term) | a switch took effect (D34) | `CHANGED_KEY` |

Other letters: membership activated (thank-you, `PurchaseActivation`); expiry warnings for manual members, **7 days before for every term and 14 days before for 6- and 12-month terms** (D8, the same day counts as the "binnekort" window), scheduled with Action Scheduler off the membership end (SAST end of day), rescheduled when a renewal moves the end date, re-checked on send so a renewed member is never warned; membership deactivated. The seven-day lead on board letter 1 is a placeholder; the real schedule above is used (open-decisions "Built as"). D49: the Memberships staff-note e-mail is off.

## 7. Rulings

D8, D9, D29, D34, D48, D49, D53, D54, D59, D70, D72; owner 2026-12-05 (recurring billing in, default ticked). Board copy rulings (2026-12-06 round): benefit line "Ondersteun Afrikaanse letterkunde"; skrywer and bydrae lower case in running text; whole-rand prices everywhere. THE conflation rule (AD-1): membership never touches the writer Gradering (`Ink\Tiers`) and the reverse.

## 8. Deviations and contradictions

- Boards LidmaatskapUit/In/Aktief and the profile Geen/Binnekort boards still draw prices as "R60,00"; the handoff says whole rand is ruled and "R600,00" is to be ignored. Code prints whole rand.
- The benefit line in code (`ink_foundation_lid_voordele()`, also in `skryf.php` and `auth-register.php`) is "Ondersteuning van Afrikaanse letterkunde"; the ruling says "Ondersteun Afrikaanse letterkunde" (board LidmaatskapVerval). Not yet changed in code.
- Board labels "Hernuwing", "Volgende hernuwing", FAQ "hernuwingsdatum" and the board names say "hernuwing"; the code says "hernieuwing". The code follows the ruling.
- The switch card (`ink_foundation_lid_switch_card()`) offers only terms shorter than the member's current one, as radios with one button "Skakel oor na <duur>" that follows the choice; the card is omitted when no shorter term is sellable. The board draws all three terms.

## 9. Where the code lives and tests

- Plugin `ink-core/src/Entitlement/`: `Api` (facade), `MembershipPlans`, `PlanPresenter`, `MembershipView`, `MembershipDates`, `MembershipStatus`, `StatusMessages`, `PurchaseActivation`, `RecurringBilling`, `PayfastSubscriptions`, `Renewal`, `RenewalStore`, `RenewalActions`, `RenewalAdmin`, `RenewalEmails`, `LifecycleEmails`, `SingleMembership`, `StorefrontSuppression`, `SubmissionGate`.
- Theme: `patterns/lidmaatskap.php`, `patterns/lidmaatskap-hernu.php`, `inc/lidmaatskap-state.php`, `assets/js/lidmaatskap.js`, `.ink-lid` rules in `primitives.css`, templates `page-lidmaatskap.html`, `page-my-profiel.html`.
- Tests: `tests/Unit/Entitlement/` (`MembershipViewTest`, `MembershipPlansTest`, `PlanPresenterTest`, `RecurringBillingTest`, `RenewalPresenterTest`, `LifecycleEmailsTest`, `SingleMembershipTest`, `PurchaseActivationTest`, `StatusMessagesTest`, `PriceFormatTest` and others); `tests/Integration/Entitlement/SubmissionGateTest.php`. A real membership purchase on nuwe-ink needs the product map and the WooCommerce pages and is still to be verified (open-decisions "To verify").
