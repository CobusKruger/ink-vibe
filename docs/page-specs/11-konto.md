# 11 Konto: Meld aan, Registreer, Herstel wagwoord, Kennisgewings gestaak, My profiel

Account screens. WordPress owns the mechanism (users, hashing, sessions, reset keys); the INK pages are the only ones a member ever sees: `wp-login.php` screens are forwarded (D30). Written from the Claude Design canvas and the code as built (D46).

## 1. Addresses

| Address | Page | Template and pattern |
|---|---|---|
| `/meld-aan/` | Meld aan (sign in) and its confirmation states | `page-meld-aan.html`, `auth-login.php` |
| `/registreer/` | Registreer and the "Kyk in jou e-pos" screen | `page-registreer.html`, `auth-register.php` (page owned by `Accounts`, `SystemPages::MANAGED_ELSEWHERE`) |
| `/herstel-wagwoord/` | Herstel wagwoord and the new-password step (`?stap=nuut`) | `page-herstel-wagwoord.html`, `auth-forgot-password.php` |
| `/staak-kennisgewings/` | Kennisgewings gestaak (e-mail unsubscribe link) | `page-staak-kennisgewings.html`, `staak-kennisgewings.php` |
| `/my-profiel/` | My profiel (private, seven tabs) | `page-my-profiel.html`, `my-profiel.php` |
| `/welkom/` | Welcome screen after registering (was `/onboarding/`, which redirects) | `page-welkom.html`, `onboarding.php` |

Moved: the sign-in page was `/teken-in/` and is now `/meld-aan/` (2026-12-06); `/teken-in/` and `/wagwoord-herstel/` redirect 301 (`SystemPages::RENAMED`, `AuthRedirects::redirectLegacyLost()`). The word "Teken in" is not used for the action; the buttons say "Meld aan" (`Terms::teken_in`) and "Sluit aan".

**Forwarded stock screens** (`Accounts\AuthRedirects`): `wp-login.php` login, lost-password, register, check-your-email, logged-out and password-changed screens (GET) go to the INK page or one of its states; POSTs still reach core (auth is used, never reimplemented). `action=logout` signs out only with a valid token (`wp_logout_url()` carries it, D51) and lands on Meld aan; a bare link does nothing. A privacy-request confirmation link is confirmed with core's own key check and lands on `/privaatheid-bevestig/` (see 12). A post-password form never exists (D60). WooCommerce and BuddyPress addresses (`/register/`, `/lost-password/`, `/my-account/…`, `/members/`, `/activity/`…) redirect 301 to INK pages (`Checkout\StockScreens`; see 12). A signed-out visit to My profiel goes to Meld aan with `?terug=` (`guardProfile()`).

## 2. Boards (canvas page "Sign in and account")

`Meld aan` (TekenIn), `Meld aan · fout` (TekenInFout), `Registreer`, `Registreer · fout`, `Registreer · e-posadres leeg` (RegistreerEposLeeg), `Registreer · voltooi`, `Registreer · bevestigingse-pos` (BevestigEposEpos), `Meld aan · e-posadres bevestig` (MeldAanBevestig), `· bevestigingskakel ongeldig` (MeldAanBevestigOngeldig), `· nog nie bevestig nie` (MeldAanOnbevestig), `· bevestigingskakel herstuur` (MeldAanHerstuur), `Herstel wagwoord`, `· fout`, `· gestuur`, `Wagwoord · nuut` (WagwoordNuut), `Kennisgewings gestaak (e-pos-skakel)` (KennisgewingsGestaak), `Kennisgewings staak · ongeldige skakel` (KennisgewingsGestaakOngeldig). Onboarding: `Onboarding · ingeteken` (canvas page "Membership"). My profiel: canvas page "My profile" (section 7). All are desktop only; no mobile boards exist.

## 3. Meld aan (`/meld-aan/`)

Centred auth card. Heading "Meld aan", lede "Meld aan by jou profiel met jou e-pos en wagwoord." Fields "Gebruikersnaam of e-posadres" and "Wagwoord" (with "Wagwoord vergeet?" to Herstel wagwoord), checkbox "Onthou my", button `Meld aan`, "Nog nie ’n profiel nie? Registreer". Optional social buttons ("Of gebruik eerder …", "As jy ’n sosiale media-profiel gebruik, sien INK jou basiese besonderhede." and a link to the privacy policy) appear only when a vetted social-login plugin is wired (`SocialLogin`, default off).

`?terug=<url>` (or core's `redirect_to`) is where a successful sign-in returns (Mandjie, Betaal, My profiel and membership purchase use it, D53). Notice keys on `?meld_aan=`:

| Key | Notice |
|---|---|
| `fout` (failed sign-in) | "Ons kon nie jou aanmelding met daardie besonderhede verwerk nie. Gaan jou gebruikersnaam/e-pos en wagwoord na." The board TekenInFout has a longer wording ("Dit het ongelukkig nie gewerk nie. …"). |
| `uit` | "Jy is uitgeteken." |
| `nuut` | "Jou wagwoord is verander. Meld nou aan." |
| `bevestig` | "Jou e-posadres is bevestig. Jy kan nou aanmeld." |
| `onbevestig` | "Jy het nog nie jou e-posadres bevestig nie. Klik die skakel in die e-pos wat ons jou gestuur het." and `Stuur die e-pos weer` |
| `herstuur` | "Ons het ’n nuwe skakel gestuur. Dit is geldig vir 48 uur." |
| `bevestig-ongeldig` | page becomes "Skakel ongeldig" / "Ons kon nie jou e-posadres bevestig nie." / "Hierdie skakel werk nie. Dit is ongeldig of het verval. Vra ’n nuwe een hieronder." with a form "E-posadres" ("Gebruik die e-posadres waarmee jy geregistreer het."), `Stuur nuwe skakel`, "Reeds bevestig? Meld aan" |
| `wag`, `afgekeur` | "Jou profiel wag vir goedkeuring. Ons kyk binnekort daarna." / "Jou profiel is ongelukkig afgekeur." (only when manual approval is switched on; off by default, R6) |

## 4. Registreer (`/registreer/`)

Heading "Skep jou profiel", lede "Registreer om gratis te lees, te reageer en skrywers te volg." Fields, each with its hint:
- Gebruikersnaam: "Elke gebruikersnaam kan net een keer gebruik word, en ander lede sal dit sien." Availability is checked live (`registreer-beskikbaar.js`, `AvailabilityController`).
- E-pos (label as in the board): "Ons gebruik hierdie adres om jou profiel te bevestig. ’n E-pos kan net aan een profiel gekoppel word."
- Wagwoord: "Minstens 10 karakters, met ’n mengsel van letters en syfers. Kies iets wat jy nie elders gebruik nie." One rule everywhere a password is set (`PasswordPolicy`, min 10 characters with letters and digits; D1, D27, D28): Registreer, the reset step, wp-admin profile and WooCommerce account details; the live browser check reads the same rule (`wagwoord-reel.js`).
- A hidden honeypot ("Los hierdie veld leeg"); button `Registreer`; "Reeds ’n profiel? Meld aan"; beside the form the card "Jou gratis profiel" ("Dit kos niks om aan te sluit. Jy kry:", free benefit list, "Wil jy ook jou eie werk plaas? Jy kan enige tyd later lid word.").

Field errors come back as `?registreer=fout&velde=<codes>&gebruiker=<retyped name>` with a red notice "Registrasie het misluk. Gaan jou besonderhede na en probeer weer." and a hint under the field: "Hierdie gebruikersnaam is reeds in gebruik.", "Die gebruikersnaam is ongeldig.", "Spesifiseer asseblief ’n gebruikersnaam.", "Hierdie e-posadres is reeds in gebruik.", "Die e-posadres is ongeldig.", "Vul asseblief jou e-posadres in. Ons stuur ’n skakel daarheen om jou profiel te bevestig.", and the password rule's own message. Anti-abuse (`RegistrationGuard`, always on): honeypot, a minimum of 3 seconds between render and submit, at most 5 attempts per IP per 900 seconds, a Turnstile verdict through the filter `ink_registration_challenge_passed` (passes when no provider is wired).

**Done screen** (`?registreer=voltooi`): "Kyk in jou e-pos", "Ons het ’n skakel gestuur na jou e-posadres.", green "Klik die skakel binne 48 uur om jou profiel te bevestig. Daarna kan jy aanmeld.", "Nie ontvang nie? Kyk in jou gemorspos. Jy kan op die aanmeldbladsy ook ’n nuwe skakel vra."

## 5. E-mail verification (owner D1, D25; `Accounts\EmailVerification`)

- A self-registered account is marked unverified (`ink_email_unverified`) and gets one letter, subject "Bevestig jou e-posadres": "Welkom by INK, <naam>", "Dankie dat jy ’n gratis INK-profiel geskep het.", button "Bevestig my e-posadres", "Die skakel werk 48 uur lank en net een keer. Het jy nie by INK geregistreer nie? Dan kan jy hierdie e-pos ignoreer." The link is single use and expires after 172 800 seconds (48 hours); only a hash of the key is stored. Core's own "set your password" mail is suppressed for these accounts.
- An unverified account cannot sign in, but only once the password is right (a wrong guess never learns the account state). Verification runs before approval. Meld aan offers a resend (`admin-post`, throttled to one per 120 seconds per account; the answer is the same whether or not the account exists). A completed password reset also verifies the account.
- Every account that existed before the cutover (all migrated users) has no flag and counts as verified. wp-admin Users screen lists unverified accounts (`VerificationAdmin`, D25).
- The sender is the single `ink_mail_sender` setting; the board's `profiel@ink.org.za` is a placeholder and ignored.

## 6. Herstel wagwoord and Kennisgewings gestaak

**Herstel wagwoord (`/herstel-wagwoord/`).** Heading "Herstel wagwoord"; field "Gebruikersnaam of e-posadres" with the hint "Vul die e-pos of gebruikersnaam in wat aan jou profiel gekoppel is."; button `Herstel wagwoord`; "Onthou jy jou wagwoord? Meld aan". States on `?wagwoord=`: `gestuur` green "As daar ’n profiel met daardie besonderhede bestaan, is ’n herstelskakel op pad per e-pos."; `fout` "Ons kon nie jou versoek verwerk nie. Gaan jou e-pos of gebruikersnaam na."; `onbekend` (D6) "Ons kon nie ’n profiel met daardie besonderhede vind nie. Gaan jou e-pos of gebruikersnaam na."; `ongeldig` "Hierdie herstelskakel is ongeldig of het verval. Vra gerus ’n nuwe een." The mailed link is `/herstel-wagwoord/?key=…&login=…`, never a `wp-login.php` address (`ResetLink`, D50); it is checked with core's `check_password_reset_key()` and sends the member to `?stap=nuut`: heading "Kies ’n nuwe wagwoord", "Kies ’n nuwe wagwoord vir jou INK-profiel.", fields "Nuwe wagwoord" and "Bevestig wagwoord" ("Tik dieselfde wagwoord weer in."; mismatch "Die twee wagwoorde stem nie ooreen nie."), button `Stoor wagwoord`; success lands on Meld aan with `nuut`.

**Kennisgewings gestaak (`/staak-kennisgewings/?kategorie=<slug>`).** Reached from the unsubscribe link in an e-mail (`Notifications\Preferences`). Done: heading "Kennisgewings gestaak", "Jy sal nie meer e-posse kry oor: <kategorie> nie. Jy kan dit enige tyd weer aanskakel op My profiel." (without a category: "Jy sal nie meer hierdie e-posse kry nie. …"), button `Gaan na Tuis`. Invalid (`?status=ongeldig`): "Skakel ongeldig" / "Hierdie skakel werk nie. Dit is ongeldig of het verval." / `Bestuur my kennisgewings` (to `/my-profiel/#kennisgewings`). Account, membership and results e-mails are always sent and cannot be switched off.

## 7. My profiel (`/my-profiel/`) overview

Private page of the signed-in member. Identity band: avatar (with "Verander profielfoto"), name, tagline, Gradering, and the actions `Wysig profiel`, `Nuwe bydrae`, `Sien openbare bladsy`. Seven tabs in one order for every profile (`profiel-tabs.js`, hash `#<tab>`): **Oorsig, Bydraes, Leeslys, Wie ek volg, Aktiwiteit, Kennisgewings, Lidmaatskap**.

| Tab | Content and data source |
|---|---|
| Oorsig | "Oor my" (bio, `Wysig`), "In ’n oogopslag" (Bydraes, Wie ek volg, Ongelees counts; membership one-liner "INK-lid · outomatiese hernieuwing/verstryk/eindig <datum>"), "Onlangse aktiwiteit" (first three notifications); empty profile gets "Begin skryf / Uitdagings / Opleiding" |
| Bydraes | one list of the member's works: published, konsepte and unpaid competition entries, each with edit (Skryf edit mode, 08), view, pin and read count (`Social\BydraesSurface`) |
| Leeslys | the saved works (`Engagement`, `ink/leeslys`) |
| Wie ek volg | the writers followed, with unfollow (`Social`) |
| Aktiwiteit | the feed of new work by followed writers |
| Kennisgewings | in-app list with `Merk alles as gelees`, and the "E-poskennisgewings" preferences (`Notifications\KennisgewingsSurface`, `Preferences`) |
| Lidmaatskap | see 10 |

Photo and cover editing: board `My profiel · Foto en omslag` (ProfielWysig; `profiel-foto.js`, `image-crop.js`, `Social\CoverImage`, `ImageCrop`).

**Welkom (`/welkom/`):** welcome card "Welkom by INK" with "Voltooi jou profiel" (`Wysig profiel`) and "Neem ’n eerste stap" (suggested writers to follow or a work to save), buttons `Slaan oor` and `Klaar`; completing or skipping sets `ink_onboarding_complete` and it is never shown again (`Accounts\Onboarding`). A member who signed themselves up (or was created by WooCommerce checkout) is sent here once, at their first sign-in (owner D73; marker `ink_onboarding_due`, cleared on that redirect). Migrated members never get it.

## 8. Rulings

D1 (verify e-mail, password rule from the board), D6 (unknown profile on Herstel wagwoord is said), D25, D27, D28 (one password rule, live check), D30 (no stock screens), D50 (reset link on INK's address), D51 (logout token), D53 (sign in to buy), D55 (BuddyPress components all off), D60. "e-posadres" is one word (`docs/rulings/e-posadres-2026-12.md`): the boards' "e-pos adres", "e-posadress" and TekenInFout typo are not copied.

## 9. Deviations

- Registreer label "E-pos" in code and on the main Registreer board; the board RegistreerEposLeeg and the ruling say "E-posadres". Open: the label has not been changed.
- TekenInFout board wording differs from the code's fixed message (see 3).
- Kennisgewings gestaak board: "Klaar. Jy sal nie meer e-posse kry oor: … My Profiel." The code omits "Klaar." and writes "My profiel".
- The boards' sender addresses are ignored (single sender setting).

## 10. Where the code lives and tests

- Plugin `ink-core/src/Accounts/` (`AuthRedirects`, `Registration`, `RegistrationGuard`, `EmailVerification`, `VerificationAdmin`, `ResetLink`, `PasswordPolicy`, `Approval`, `SocialLogin`, `AvailabilityController`, `Onboarding`), `src/Notifications/Preferences.php`, `KennisgewingsSurface.php`, `src/Social/`, `Kernel/SystemPages.php`.
- Theme: `patterns/auth-login.php`, `auth-register.php`, `auth-forgot-password.php`, `staak-kennisgewings.php`, `onboarding.php`, `my-profiel.php`, `assets/css/auth.css`, `profiel.css`, `assets/js/registreer-beskikbaar.js`, `wagwoord-reel.js`, `profiel-tabs.js`.
- Tests: `tests/Unit/Accounts/` (`AuthRedirectsTest`, `RegistrationTest`, `RegistrationGuardTest`, `EmailVerificationTest`, `VerificationAdminTest`, `ResetLinkTest`, `PasswordPolicyTest`, `ApprovalTest`, `SocialLoginTest`, `AvailabilityControllerTest`, `OnboardingTest`), `tests/Unit/Social/AuthPageReleaseTest.php`, `tests/Unit/Notifications/KennisgewingsSurfaceTest.php`, `tests/Unit/Kernel/SystemPagesTest.php`; Playwright `tests/e2e/critical-journey.spec.js` (reach registration, register).
