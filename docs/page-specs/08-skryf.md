# 08 Skryf: new work, edit mode, competition entry, drafts

The one form on which a writer saves a konsep, publishes a gedig, storie or artikel, edits it later, or places it in a competition's mandjie. Written from the Claude Design canvas and the code as built (D46).

## 1. Address and boards

- `/skryf/` (system Page `skryf`, template `page-skryf.html`, pattern `ink-foundation/skryf`). Edit mode: `/skryf/?wysig=<id>` (`Ink\Kernel\SkryfEdit::url()`). Notice markers ride on `?ink_skryf=<key>` (`geplaas`, `mandjie`, `gewysig`, `fout`, `kompetisie-fout`, `daglimiet`, `geen-toegang`, `wysig-geen-toegang`, `konsep-gestoor`).
- **Boards, canvas page "Write":** `Skryf · uitgeteken` (SkryfUit), `Skryf · ingeteken (geen lidmaatskap)` (SkryfIn), `Skryf · geen lidmaatskap · kompetisie gekies` (SkryfInKompetisie), `Skryf · verval lid` (SkryfVerval), `Skryf · aktiewe lid (gedig)` (SkryfAktief), `Skryf · gedig · kompetisie gekies` (SkryfAktiefKompetisie), `Skryf · storie` (SkryfStorie), `Skryf · storie · kompetisie gekies` (SkryfStorieKompetisie), `Skryf · artikel` (SkryfArtikel), `Skryf · inskrywing in mandjie gestoor` (SkryfBevestig), `Skryf · inskrywing geweier` (SkryfKompetisieFout), and the edit boards `Skryf · wysig gepubliseerde werk` (SkryfWysig), `· wysig · gestoor` (SkryfWysigGestoor), `· stoor het misluk` (SkryfWysigFout), `· teks kon nie laai nie` (SkryfWysigLeeg), `· geen toegang` (SkryfWysigGeenToegang), `· inskrywing in mandjie` (SkryfWysigInskrywing), `Skryf · wysig konsep · maak inskrywing` (SkryfWysigKonsep). The published-work success screen has no board.

## 2. Who sees what (access state)

`Ink\Submission\AccessState` picks what the page shows; the publish-time check in `SubmissionForm` stays the gate.

| State | Who | Page |
|---|---|---|
| `uit` | signed out | card "Meld aan om te skryf" (`Meld aan`, `Registreer gratis`), then the cards "Jou gratis INK-profiel" and "Lidmaatskap" with their benefit lists. No form. |
| `geen` | signed in, no membership | full form; "Aktiewe uitdagings" disabled with "Uitdagings is net vir lede."; note "Jy kan jou werk nou al skryf en as konsep stoor. Om dit op INK te plaas of vir ’n uitdaging in te sluit, het jy ’n lidmaatskap nodig. Kompetisie-inskrywings is oop vir almal." with `Sluit nou aan` |
| `verval` | membership lapsed | same, note "Jou lidmaatskap het verstryk. …" with the link "jou lidmaatskap hernieu"; challenges "Uitdagings is net vir lede met ’n aktiewe lidmaatskap." |
| `aktief` | active member | full form |

A free profile is enough to save a konsep and to enter a competition (worklist ruling; `SkryfInKompetisie`). Publishing needs an active membership (`SubmissionGate`; D48: the renewal option shows only inside the 3-day grace, see 10). The Gradering never gates anything (AD-1).

## 3. New work: sections in order

1. Heading "Deel jou woorde" and the line "Elke storie begin met ’n enkele woord. Begin joune hier."
2. Notices (one at a time, from `ink_skryf`): `kompetisie-fout`, `daglimiet`, `geen-toegang`.
3. **Type** fieldset "Kies ’n tipe": Gedig, Storie, Artikel (radio cards with the lines "Druk emosies uit deur vers, ritme en beelding.", "Skep ’n vertelling met karakters, intrige en betekenis.", "Deel ’n essay, besinning of joernalistieke stuk."). The type drives everything below by JS (`assets/js/skryf-counter.js`) from words the server rendered on each radio: body label ("Skryf jou gedig/storie/artikel"), title placeholder ("Gee jou gedig ’n titel..."), body placeholder, the challenge hint, the counter mode (reëls and woorde for a gedig, woorde for the others).
4. **Competition box** "Wil jy vir die kompetisie inskryf? (opsioneel)", one checkbox card per open competition offered by `EntryLinking::choices()` (name, "Sluit <datum>", word limit, "R40 per inskrywing"). Cards whose competition takes another type are hidden for the chosen type. Hint: "Hierdie inskrywing gaan in jou mandjie. Jy kan nog inskrywings byvoeg voordat jy betaal."
5. **Aktiewe uitdagings (opsioneel)**: open challenges as checkboxes; hint "Merk enige uitdagings waarvoor jy hierdie [gedig/storie/artikel] wil inskryf." A ticked competition disables the challenge boxes and shows "’n Kompetisie-inskrywing kan nie ook vir ’n uitdaging geplaas word nie." (an entry is never also a challenge entry).
6. Titel; body (label above); live counter "N reëls · N woorde"; "Opgedra aan"; "Hoofprent (opsioneel)" (min 1200 × 800 px, cropped to 3:2) with "Beskrywing van die prent"; "Klank/video (opsioneel)".
7. Membership note (states `geen`/`verval`) and the buttons: `Stoor konsep` (neutral) and `Plaas` (primary).

## 4. Flows

**Konsep.** `Stoor konsep` always saves (no gate). The member is sent back to `/skryf/?ink_skryf=konsep-gestoor`.

**Plaas.** Order of checks in `SubmissionForm::handlePost()`:
1. Competition chosen and offered for the type: the work becomes an **entry** (status `pending`, never public) and goes to the mandjie (section 5).
2. Not entitled (`canPublish`): saved as a konsep, notice `geen-toegang` ("Sien aansluitingsopsies" to `/lidmaatskap`); challenges are not linked.
3. **Daily limit** (owner 2026-12-06, D66 notice text): a member publishes at most **3 non-competition works per SAST day** (`Submission\DailyLimit::MAX_PER_DAY`). Competition entries, konsepte, edits and moderators (`edit_others_posts`) never count; a konsep counts only once published. A refused publish is kept as a konsep and the member lands on its edit screen with the notice "Ons hou van jou begeesterdheid, maar ons laat om verskeie redes net drie bydraes per dag toe. Jy kan steeds nuwe bydraes as konsepte stoor en later plaas." Moving a konsep to published from edit mode is checked the same way.
4. Otherwise: published, challenges linked (cap 3 entries per type per round, `ChallengeLinking::MAX_ENTRIES_PER_TYPE`), redirect to the success screen.

**Success screen** (`geplaas`): heading "Jou [gedig/storie/artikel] is gepubliseer", the line "Dankie dat jy “<titel>” gedeel het. …", `Skryf nog ’n stuk`, `Terug na tuis`, and a card "Gee ’n skrywer vandag ’n hupstoot". No board.

**Failed save of a new work** redirects with `fout`, but the pattern shows the `fout` notice only in edit mode; a failed new-work save currently shows no message (see section 9). The typed text is kept (D61, `redirectKeepingTyped`).

## 5. Competition entry

- Offered competitions: published editions in state `open` (not the default announcement), newest year first. Entries have **no count limit** (D11 closed 2026-12-06); the fee is the edition's (R40 on the boards, whole rand).
- `finishEntry()`: accepted: redirect to `?ink_skryf=mandjie&id=<id>` (screen `SkryfBevestig`: "Jou gedig is in jou mandjie gestoor", "“<titel>” is nog nie ingedien nie. Dit tel eers nadat jy vir jou mandjie betaal het.", the running total "Jou mandjie het nou N inskrywings (R…)" with "Betaal voor <datum> sodat hulle vir die kompetisie oorweeg sal word.", `Skryf nog ’n inskrywing`, `Gaan na betaling`, "Jy kan jou inskrywings enige tyd in jou mandjie wysig of verwyder, totdat jy betaal het.").
- Refused (competition closed, type or category not accepted): the work is turned back into a konsep and the member lands on its edit screen with `kompetisie-fout`: "Hierdie inskrywing kon nie gestoor word nie." plus the reason when there is one ("Die kompetisie het op <datum> gesluit."). A type mismatch gets the general sentence with no reason (`SKRYF-KOMP-FOUT-TIPE` dropped, 2026-12-06).
- Payment, the mandjie and what happens when a competition closes: see 09 and 05 (Kompetisies). An unpaid entry turns into a konsep at closing (D17).

## 6. Edit mode (`?wysig=<id>`; D12 and the 2026-12-06 board round)

`SubmissionForm::mayEdit()`: only the author's own gedig, storie or artikel; status published, konsep, or an unpaid entry (`pending` with the entry meta and not paid). Never someone else's, never trashed or private, never a paid entry. Lapsed members may edit their own published work. The type is fixed (shown as text) in every edit state.

| State | Heading and intro | Buttons |
|---|---|---|
| Published work | "Wysig jou gedig/storie/artikel", no intro; "Gepubliseer op <datum>. Jou veranderinge verskyn dadelik." | `Kanselleer` (to `/my-profiel/#bydraes`), `Stoor veranderinge`. No competition box, no konsep button. |
| Entry in the mandjie | "Wysig inskrywing"; "Hierdie inskrywing is nog nie ingedien nie. Veranderinge word in jou mandjie gestoor."; read-only block "Hierdie inskrywing" with Kompetisie, Afdeling, Tipe and "Kompetisie, afdeling en tipe kan nie verander word nie. Wil jy dit verander? Verwyder die inskrywing uit jou mandjie en skryf ’n nuwe een." | `Kanselleer` (to `/mandjie/`), `Stoor en terug na mandjie`. No "Aktiewe uitdagings" box (an entry is never a challenge entry). |
| Konsep | "Wysig konsep"; "Hierdie [gedig/storie/artikel] is nog ’n konsep."; "Konsep, laas gestoor <datum>"; competition box shown with "Kies ’n kompetisie om hierdie konsep as ’n inskrywing in jou mandjie te sit. Dit word eers ingedien nadat jy betaal het." | `Stoor konsep`, `Sit in mandjie (R40)` (live only once a competition is ticked; D62 keeps `Plaas` on a konsep) |
| Not yours or gone | heading "Jy kan nie hierdie [gedig/storie/artikel/bydrae] wysig nie", red notice "Ons kan nie hierdie … vir jou oopmaak nie." (same text for "not yours" and "does not exist"), button `Gaan na my bydraes` | n/a |

Result notices: `gewysig` "Jou veranderinge is gestoor." with "Sien jou [gedig/storie/artikel]"; `fout` "Ons kon nie jou veranderinge stoor nie. Probeer weer; jou teks is nog hier." (D61: the new text is kept); body could not be loaded: warning "Ons kon nie die teks van hierdie [gedig/storie/artikel] laai nie. Die titel is wel gelaai. Plak jou teks weer in en stoor." with an empty text area. After a publish in edit mode the status never changes for a published work or an entry (`statusAfterEdit`).

## 7. Links in from other pages

- Mandjie `Wysig` and Bydraes tab edit links use `SkryfEdit::url()`; the header `Begin skryf` and the mobile panel link to `/skryf`; competition pages link with `EntryLinking::enterUrl()` (preselects a competition, category and type).

## 8. Rulings

D11 (no limit on competition entries), D12 (edit on Skryf, never in the WordPress editor), D17, D61, D62, D64 (Verwyder in the mandjie keeps the work as a konsep), D66 (daily-limit text), D48 (renewal grace). 2026-12-06 board round: the body label follows the type; "gedig/storie/artikel" instead of "werk" where the type is known and "bydrae" where it is not; the challenge hint follows the type; edit keeps the work's type; the entry edit hides the challenge box; lapsed members may edit.

## 9. Deviations and gaps

- Board SkryfIn/SkryfInKompetisie word the competition hint "Elke inskrywing kos R40. Jy hoef nie lid te wees nie. Jy kry dit eers in jou mandjie en betaal later vir almal saam." (SkryfAktief: "…Jy kry dit eers in jou mandjie…"); the code always prints the SkryfAktiefKompetisie sentence "Hierdie inskrywing gaan in jou mandjie. …".
- Boards with a competition ticked show a note above the buttons, "Hierdie inskrywing gaan in jou mandjie en sal eers oorweeg word nadat jy vir jou mandjie betaal het."; the code has no such note.
- Konsep saved (new work) and failed save (new work) have no board and no visible notice in the pattern (the markers `konsep-gestoor` and `fout` are set but only edit mode shows `fout`).
- The membership benefit line is "Ondersteuning van Afrikaanse letterkunde" in code and in several boards; the worklist ruling says "Ondersteun Afrikaanse letterkunde" (board LidmaatskapVerval uses it).
- The user menu in the SkryfIn/SkryfVerval boards is the older three-link one (see 06).

## 10. Where the code lives and tests

- Plugin: `Submission/SubmissionForm.php` (handler, edit, entry), `DailyLimit.php`, `AccessState.php`, `ChallengeLinking.php`, `Counters.php`, `FeaturedImage.php`, `Kernel/SkryfEdit.php`, `Competitions/EntryLinking.php`, `Entries.php`.
- Theme: `patterns/skryf.php`, `templates/page-skryf.html`, `inc/kompetisie-inskrywings.php`, bridges `ink_foundation_skryf_*` in `functions.php`, `assets/js/skryf-counter.js`, `assets/css/skryf.css`.
- Tests: `tests/Unit/Submission/` (`SubmissionFormTest`, `CompetitionEntryTest`, `DailyLimitTest`, `AccessStateTest`, `ChallengeLinkingTest`, `CountersTest`, `FeaturedImage*`), `tests/Unit/Kernel/SkryfEditTest.php`, `tests/Unit/Competitions/EntryLinkingTest.php`, `tests/Integration/Entitlement/SubmissionGateTest.php`. The Playwright smoke `tests/e2e/critical-journey.spec.js` runs register, buy, submit, read, renew against the sandbox.
