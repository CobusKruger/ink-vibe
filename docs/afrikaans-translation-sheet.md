# Afrikaans translation sheet

> **2026-11-06:** all are now authored: see `ui-copy-translations.md` › "Kopieskuld ingevul (2026-11-06)". Entries below are history.

Fill in the `AF:` lines. That's the only thing you do here.

- The `EN:` text is a **sample to translate** — adjust the wording freely; your
  Afrikaans is what becomes authoritative, not the English.
- Leave any `AF:` line blank if you're unsure — I'll leave that one as a tracked
  gap rather than guess.
- `{skrywer}` is a name-merge token — keep it as-is in your Afrikaans.
- House rules: sentence case, "jy"-voice, **no auto-renew framing**, **no
  savings / %-off framing**.

When you're done, hand it back and I'll wire every line into
`ui-copy-translations.md`, `afrikaans-terms.md`, and the code, then re-run the
leak scan and lower the baseline. The `ID` ties each line back to its home —
ignore it, it's for me.

---

## 1. Lidmaatskap page — HIGHEST PRIORITY (public page, leaks to visitors today)

LID-INTRO
EN: Choose the access term that suits you.
AF: Vir hoe lank wil jy vandag aansluit?

LID-PLAN-1MO
EN: Full access for one month.
AF: Volle toegang vir 'n maand.

LID-PLAN-6MO
EN: Full access for six months.
AF: Volle toegang vir ses maande.

LID-PLAN-12MO
EN: Full access for twelve months.
AF: Volle toegang vir 'n jaar.

LID-BENEFIT-2
EN: Submit your writing to INK. *(sample — replace with the real benefit)*
AF: Laat jou skryfwerk op INK pryk.

LID-BENEFIT-3
EN: Take part in challenges and the community. *(sample — replace with the real benefit)*
AF: Neem deel aan kompetisies en maandelikse uitdagings.

LID-FAQ-A1
EN: A membership lasts for the term you choose — 1, 6, or 12 months.
AF: Jou lidmaatskap duur vir die termyn wat jy gekies het — 'n maand, ses maande, of 'n jaar.

LID-FAQ-A2
EN: No. Memberships do not renew automatically. When your term ends you choose whether to renew.
AF: Nee. Lidmaatskap hernieu nie outomaties nie. Ons sal jou laat weet 'n week voordat dit verval.

LID-FAQ-A3
EN: You pay securely with PayFast, in South African rand.
AF: Betaling word veilig hanteer deur PayFast. Ons sien nooit jou kaartbesonderhede nie.

LID-CTA
EN: Choose a plan above to start your membership.
AF: Kies 'n opsie hierbo om 'n lid te word.

---

## 2. Onboarding (after registration — currently shows interim copy)

ONBOARD-WELCOME
EN: Your account is ready as a free member. Complete your profile and take a first step — you can skip this any time.
AF: Jy is nou 'n gratis lid. Welkom! Vertel ons asseblief meer van jou op die "My Profiel" bladsy.

ONBOARD-PROFILE
EN: Add a name and a short description so others can get to know you.
AF: Gee jou naam en 'n kort beskrywing, sodat ander jou kan leer ken.

---

## 3. Social sign-in (only shows if a social-login plugin is enabled)

SOCIAL-DIVIDER
EN: Or continue with
AF: Of gebruik eerder

SOCIAL-CONSENT
EN: By continuing with a social account, you share basic profile information with INK.
AF: As jy 'n sosiale media-rekening gebruik, sien INK jou basiese besonderhede.

SOCIAL-PRIVACY-LINK
EN: Privacy policy
AF: Privaatheidsbeleid

---

## 4. Membership lifecycle emails (send-toggles are OFF until copy lands)

EMAIL-ACTIVATE-SUBJECT
EN: Your membership is active
AF: Jou lidmaatskap is nou aktief

EMAIL-ACTIVATE-BODY
EN: Hello {skrywer}, your membership is now active. Thank you for supporting INK.
AF: Hallo {skrywer}! Jou lidmaatskap is nou aktief. Dankie dat jy vir INK ondersteun.

EMAIL-1MONTH-SUBJECT
EN: Your membership expires soon
AF: Jou lidmaatskap verval binnekort

EMAIL-1MONTH-BODY
EN: Hello {skrywer}, your membership expires in one month.
AF: Hallo {skrywer}. Jou lidmaatskap verval oor een maand.

EMAIL-1WEEK-SUBJECT
EN: Your membership expires soon
AF: Jou lidmaatskap verval binnekort

EMAIL-1WEEK-BODY
EN: Hello {skrywer}, your membership expires in one week.
AF: Hallo {skrywer}. Jou lidmaatskap verval oor een week.

---

## 5. Account-welcome email (subject "Welkom by INK" is already approved — body only)

REG-WELCOME-BODY
EN: Hello {skrywer}, your account has been created. Welcome to INK.
AF: Hallo {skrywer}, en welkom by INK! Jou rekening is pas geskep.

---

## 6. Approval backstop (OFF by default — only used if an editor turns on the approval queue)

APPROVAL-LOGIN-PENDING
EN: Your account is awaiting approval by an editor.
AF: Jou rekening wag vir goedkeuring. Ons kyk binnekort daarna.

APPROVAL-LOGIN-REJECTED
EN: Your account application was declined.
AF: Jou rekening is ongelukkig afgekeur.

APPROVAL-RESULT-APPROVE
EN: The account has been approved.
AF: Jou rekening is goedgekeur.

APPROVAL-RESULT-REJECT
EN: The account has been declined.
AF: Jou rekening is afgekeur.

APPROVAL-RESULT-ERROR
EN: The action could not be completed.
AF: Iets het foutgegaan.

APPROVAL-EMAIL-APPROVE-SUBJECT
EN: Your INK account has been approved
AF: Jou INK rekening is goedgekeur

APPROVAL-EMAIL-APPROVE-BODY
EN: Hello {skrywer}, your account has been approved. You can now sign in and start writing.
AF: Hallo {skrywer}. Jou rekening is goedgekeur. Jy kan nou inteken en begin skryf.

APPROVAL-EMAIL-REJECT-SUBJECT
EN: About your INK account application
AF: Aangaande jou INK rekeningaansoek

APPROVAL-EMAIL-REJECT-BODY
EN: Hello {skrywer}, your account application was not approved.
AF: Hallo {skrywer}. Jou rekeningaansoek is ongelukkig afgekeur.

---

## 7. Glossary terms — confirm, don't translate

These single words are already drafted in the terminology registry and just need
your sign-off (or a correction). Edit the `AF:` if you want a different word.

APPROVAL-BTN-APPROVE
EN: Approve *(button)*
AF: Keur goed

APPROVAL-BTN-REJECT
EN: Reject *(button)*
AF: Verwerp

CADENCE-FIELD-LABEL
EN: Cadence *(admin field label on a uitdaging — monthly vs annual competition)*
AF: Kadens

CADENCE-OPT-MONTHLY
EN: Monthly *(cadence option)*
AF: Maandeliks

CADENCE-OPT-ANNUAL
EN: Annual *(cadence option — the yearly competition)*
AF: Jaarliks

---

## 8. Auth & Kontak microcopy — ✅ WIRED (2026-06-30)

Your approved `AF:` lines below are now live: wired into the form code, recorded in
`docs/ui-copy-translations.md` (Sync 2026-06-30), and the leak-scan baseline lowered
to **empty** (all 8 markers cleared — `composer copy:scan` reports zero placeholders).
Kept here as the record of what was authored.

### 8a. Kontak form (`Ink\Forms\ContactForm`, Story 15.4)

KONTAK-SUBJECT-OPTIONAL
EN: Subject (optional)
AF: Onderwerp (opsioneel)

KONTAK-MSG-HINT
EN: Tell us how we can help.
AF: Hoe ons kan help?

KONTAK-PRIVACY
EN: We use your details only to reply to this message.
AF: Ons gebruik jou besonderhede net om op hierdie boodskap te antwoord.

KONTAK-ERR-NAME
EN: Please enter your name.
AF: Vul asseblief jou naam in.

KONTAK-ERR-EMAIL
EN: Please enter a valid email address.
AF: Vul asseblief 'n geldige e-posadres in.

KONTAK-ERR-MESSAGE
EN: Please enter a message.
AF: Vul asseblief 'n boodskap in.

### 8b. Register form (`auth-register.php`)

AUTH-REG-USERNAME-HINT
EN: Choose a username — other members will see this.
AF: Kies 'n gebruikersnaam — ander lede sal dit sien.

AUTH-REG-EMAIL-HINT
EN: We'll send your sign-in details to this address.
AF: Ons stuur jou intekenbesonderhede na hierdie adres.

### 8c. Password-reset form (`auth-forgot-password.php`)

AUTH-FORGOT-HINT
EN: Enter the email or username linked to your account.
AF: Vul die e-pos of gebruikersnaam in wat aan jou rekening gekoppel is.

---

## 9. My Profiel — Leeslys tab empty-state body (heading already ratified)

The empty-state heading ("Nothing saved yet") is already ratified as **"Nog niks
gestoor nie."** — nothing to do there. Only the line below it, shown under that
heading, still needs your Afrikaans.

LEESLYS-LEEG-BODY
EN: Tap the bookmark on any story or poem and it will land here for later.
AF:

---

## 10. My Profiel — "Wysig profiel" edit modal (new field/button copy, not in the ratified sheet)

The modal itself ("Wysig profiel" heading, "Naam", "Oor my") reuses copy already
ratified elsewhere on this page. These five strings are new — the modal's tagline
field, its Save/Cancel buttons, and its transient saving/error status text — and
have no ratified Afrikaans yet.

PROFIEL-REDIGEER-LEUSE-LABEL
EN: Tagline *(short field label, under the field for the writer's own one-line tagline shown in the identity strip)*
AF:

PROFIEL-REDIGEER-STOOR
EN: Save *(button)*
AF:

PROFIEL-REDIGEER-KANSELLEER
EN: Cancel *(button)*
AF:

PROFIEL-REDIGEER-BESIG
EN: Saving… *(transient status text shown while the save request is in flight)*
AF:

PROFIEL-REDIGEER-FOUT
EN: Couldn't save. Please try again. *(transient status text shown if the save request fails)*
AF:

---

## 11. My Profiel — Oorsig/Bydraes tabs (new empty-state copy, not in the ratified sheet)

Two more empty-state strings from the Oorsig-tab and Bydraes-tab build, neither
covered by the existing ratified sheet.

OORSIG-BIO-LEEG
EN: (No earlier equivalent — a fallback line shown in the "Oor my" card when the
member hasn't written a bio yet, in place of the bio text itself.)
AF:

BYDRAES-LEEG
EN: (No earlier equivalent — shown in the Bydraes tab when the member has no
published works yet, in place of the post list.)
AF:

---

## 12. My Profiel — Aktiwiteit tab activity-row action phrase (new copy, not in the ratified sheet)

`FollowingFeed`'s Aktiwiteit-tab card gained a connecting phrase between the author
name and the (already-ratified) type label + days-ago timing — the English
reference reads "published a new {type} · {N}d ago"; only the connecting verb
phrase itself is new copy (the type label and the days-ago timing either side of
it already have ratified Afrikaans sources elsewhere and are reused, not
retranslated here).

VOLG-VOER-AKSIE
EN: published a new {type} *(connecting phrase in the activity-feed row, between
the author name and the type label + relative "Nd ago" timing, e.g. "Anja
published a new gedig · 3d ago" — the {type}/timing either side are already
ratified/established sources, only this phrase is new)*
AF:
AF:

---

## 13. 404 page (new template)

The 404 page has a "404" heading (no copy
needed), a one-line message and a link home. The English is placeholder
only — author the Afrikaans fresh.

404-BOODSKAP
EN: Oops! Page not found *(muted one-line message under the "404" heading)*
AF:

404-TUIS-SKAKEL
EN: Return to Home *(underlined link to the home page under the message)*
AF:

---

## Header (step F, 2026-11-01)

Every visitor on a phone gets this; screen readers read it aloud. The code shows `[NEEDS HUMAN AFRIKAANS] CHROME-MENU` until it's filled.

CHROME-MENU
EN: Label of the button that opens and closes the mobile menu: "Menu"
AF:

---

## Admin screens: results, InkPols, Kompetisies (step E, 2026-11-01)

Only editors see these; the code shows `[NEEDS HUMAN AFRIKAANS] <ID>` until they're filled.

INKPOLS-ADMIN-ONVOLLEDIG
EN: Notice when an issue goes back to draft: "This issue was not published. These fields are still blank"
AF:

UITSLAE-ADMIN-BRIEF
EN: Round: judges' letter (a blank line starts a new paragraph)
AF:

UITSLAE-ADMIN-VERMELDINGS
EN: Round: honourable mentions, one per line, Title | Writer
AF:

KOMP-ADMIN-JAAR
EN: Year
AF:

KOMP-ADMIN-UITGAWE
EN: Edition
AF:

KOMP-ADMIN-BESKRYWING
EN: Description
AF:

KOMP-ADMIN-INSKRYWING
EN: Entry note
AF:

KOMP-ADMIN-NAASWENNER
EN: Runner-up note
AF:

KOMP-ADMIN-KAT
EN: Category
AF:

KOMP-ADMIN-IKOON
EN: Icon
AF:

KOMP-ADMIN-IKOON-FEATHER
EN: Icon option: feather
AF:

KOMP-ADMIN-IKOON-BOOK
EN: Icon option: book
AF:

KOMP-ADMIN-IKOON-PEN
EN: Icon option: pen
AF:

KOMP-ADMIN-WOORDLIMIET
EN: Word limit
AF:

KOMP-ADMIN-RIGLYNE
EN: Guidelines, one per line
AF:

KOMP-ADMIN-GALA-NAAM
EN: Gala name
AF:

KOMP-ADMIN-GALA-DATUM
EN: Gala date
AF:

KOMP-ADMIN-GALA-DEURE
EN: Gala doors
AF:

KOMP-ADMIN-GALA-PLEK
EN: Gala venue
AF:

KOMP-ADMIN-GALA-DRAG
EN: Gala dress
AF:

KOMP-ADMIN-GALA-PROGRAM
EN: Gala programme, one item per line
AF:

KOMP-ADMIN-KAARTJIE
EN: Ticket
AF:

KOMP-ADMIN-PRYS
EN: Ticket price (fictional until payments exist)
AF:

KOMP-ADMIN-HOOGTEPUNT
EN: Gala highlight
AF:

KOMP-ADMIN-FOTOS
EN: Gala photos
AF:

KOMP-ADMIN-ORGANISEERDER
EN: Organiser
AF:

KOMP-ADMIN-STREEK
EN: Region
AF:

KOMP-ADMIN-PRYS-EKSTERN
EN: Prize
AF:

KOMP-ADMIN-FOOI
EN: Entry fee (blank means free)
AF:

KOMP-ADMIN-GENRE
EN: Genre
AF:

KOMP-ADMIN-NOTA
EN: Note
AF:

KOMP-ADMIN-MEDIA-KIES
EN: Choose (media button)
AF:

KOMP-ADMIN-MEDIA-VERWYDER
EN: Remove (media button)
AF:

KOMP-GENRE-POETRY
EN: Poetry
AF:

KOMP-GENRE-FICTION
EN: Fiction
AF:

KOMP-GENRE-NON-FICTION
EN: Non-fiction
AF:

KOMP-GENRE-MIXED
EN: Mixed
AF:

## Uitslae and Tuis (step F, 2026-11-01)

UITSLAE-H1
EN: Results page title, after the theme: "“Theme” — the winners"
AF:

UITSLAE-META-KATEGORIE
EN: Results hero, end of the meta line: "Poetry, stories and articles"
AF:

UITSLAE-BRIEF-H2
EN: Heading: "A note from the judges"
AF:

UITSLAE-BRIEF-NOTA
EN: Below the letter: "Entries are judged anonymously. The panel does not see writers' names until results are final."
AF:

UITSLAE-PODIUM-H2
EN: Heading: "The podium"
AF:

UITSLAE-AFDELING
EN: After the grade: "Gold section"
AF:

UITSLAE-GEEN-SKAKEL
EN: A win with no post on the site: "Coming to Inkwell soon"
AF:

UITSLAE-VERMELDING-REEL
EN: Joins title and writer in a mention: "“Title” by Writer"
AF:

UITSLAE-DANKIE
EN: Closing thanks: "And to all {n} writers who entered — thank you. Every piece was read in full."
AF:

TUIS-UITSLAE-TITEL
EN: Results banner, after the theme: "“Theme” — meet the winners in poetry, stories and articles"
AF:

TUIS-UITSLAE-CTA
EN: Results banner link: "Read the announcement"
AF:

TUIS-WENNERS-H2
EN: Tuis winners heading: "Last month's winners"
AF:

TUIS-WENNER-LEES-ARTIKEL
EN: Tuis Artikel card button; the others are "Lees storie" and "Lees gedig"
AF:

---

## Public pages: InkPols and Kompetisies (step F, 2026-11-02)

The code shows `[NEEDS HUMAN AFRIKAANS] <ID>` until they're filled.

INKPOLS-HUIDIGE
EN: Current issue
AF:

INKPOLS-TERUG
EN: Back to Archive
AF:

KOMP-HERO-BADGE
EN: Our flagship competition
AF:

KOMP-HERO-SLUIT
EN: Entries close
AF:

KOMP-HERO-INSKRYF
EN: Enter the Competition
AF:

KOMP-HERO-RIGLYNE
EN: Read the Guidelines
AF:

KOMP-KAT-H2
EN: Three categories, one annual prize
AF:

KOMP-KAT-INTRO
EN: Judged blind, in every category.
AF:

KOMP-KAT-INSKRYF
EN: Enter (followed by the category name)
AF:

KOMP-GALA-KICKER
EN: One evening a year
AF:

KOMP-GALA-DEURE
EN: doors from
AF:

KOMP-GALA-PROGRAM
EN: Evening programme
AF:

KOMP-GALA-BESPREEK
EN: Reserve Your Seat
AF:

KOMP-GALA-VERLEDE-H3
EN: Evenings Past
AF:

KOMP-GALA-VERLEDE-TEKS
EN: A look back at the galas that came before.
AF:

KOMP-GALA-ALLES-H1
EN: (no design source) heading of /kompetisies/gala/<jaar>/, every photo of one gala, e.g. "Photos of the gala"
AF:

KOMP-GIDS-KICKER
EN: Beyond Inkwell
AF:

KOMP-GIDS-H2
EN: Other writing competitions
AF:

KOMP-GIDS-TEKS
EN: A vetted list of contests from further afield. We check each listing before it appears here — always confirm details on the organiser's own site before entering.
AF:

KOMP-GIDS-SOEK
EN: Search competitions, organisers, regions…
AF:

KOMP-FOOI-ALL
EN: Any entry fee
AF:

KOMP-FOOI-FREE
EN: Free to enter
AF:

KOMP-FOOI-PAID
EN: Paid entry
AF:

KOMP-TELLING
EN: competition / competitions (needs singular and plural; the number stands before it)
AF:

KOMP-EKS-SLUIT
EN: Closes
AF:

KOMP-EKS-SKAKEL
EN: Visit organiser
AF:

KOMP-LEEG-TITEL
EN: No competitions match that search.
AF:

KOMP-LEEG-TEKS
EN: Try clearing the filters or searching for something broader.
AF:

KOMP-INDIEN-H3
EN: Run a writing competition?
AF:

KOMP-INDIEN-TEKS
EN: We list vetted contests that treat writers fairly — clear rights, real judges, honest deadlines. Send us yours and we will take a look.
AF:

KOMP-INDIEN-KNOP
EN: Submit a listing
AF:

---

## Public page: Uitdagings (step F, 2026-11-02)

The code shows `[NEEDS HUMAN AFRIKAANS] <ID>` until they're filled.

UITDAGINGS-H1
EN: One prompt, every month
AF:

UITDAGINGS-INTRO
EN: Each month we set a single theme for stories, poems and articles. Entries are judged anonymously and the top three in each category are announced early the following month.
AF:

UITDAGINGS-VORIGE-H2
EN: Past challenges
AF:

## Reading pages: response upvote and poem dedication (step F, 2026-11-02)

Owner-approved features. The code shows `[NEEDS HUMAN AFRIKAANS] <ID>` until they're filled.

REAKSIE-OPSTEM
EN: (accessible name of the upvote button on a response; the button shows a chevron and a count, so this is read by screen readers only)
AF:

REAKSIE-OPSTEM-FOUT
EN: (error text when an upvote is refused: not signed in, not a response, or your own response; the page never offers a control that triggers it)
AF:

GEDIG-TOEWYDING-LABEL
EN: (label of the optional dedication field on the Skryf form, shown for a gedig only; the dedication shows above the poem as an em-dash-framed line)
AF:

GEDIG-TOEWYDING-ADMIN
EN: (label of the dedication field in the gedig's admin box)
AF:

## Lidmaatskap: automatic renewal and whole-rand prices (owner rulings 2026-12-05)

Owner-approved features (recurring billing in for launch; D8 14-day reminder; D10 whole rands). The code shows `[NEEDS HUMAN AFRIKAANS] <ID>` until they're filled. E-mail letters start switched off; staff can also edit them in the Notifications screen.

EPOS-VERVAL-TWEE-WEKE
EN: (body of the reminder e-mail to 6- and 12-month members, now sent 14 days before the membership expires; greeting token {skrywer}. Replaces "Hallo {skrywer}. Jou lidmaatskap verval oor een maand.")
AF: Jy het outomatiese hernieuwing afgeskakel, daarom verval jou lidmaatskap oor twee weke. Hernieu om jou lidmaatskapvoordele te behou. (board "Lidmaatskap · e-posse (hernieuwing)", e-pos 4; subject "Jou lidmaatskap verval oor twee weke")

EPOS-VERVAL-TWEE-WEKE-ETIKET
EN: (admin name of that e-mail in the Notifications screen: "Membership expires in two weeks")
AF: Twee weke voordat ’n lidmaatskap verval

EPOS-HERNUWING-BINNEKORT-ONDERWERP / EPOS-HERNUWING-BINNEKORT / EPOS-HERNUWING-BINNEKORT-ETIKET
EN: (subject, body and admin name of the e-mail to a member on automatic renewal before the next charge: "your membership renews automatically on {datum} for {bedrag}; you can cancel any time in My profiel". Tokens {skrywer}, {datum}, {bedrag})
AF: Onderwerp: Jou lidmaatskap word binnekort hernieu. Inhoud: Jou {duur}-lidmaatskap word op {datum} outomaties hernieu vir {bedrag}. Jy hoef niks te doen nie. Wil jy nie hernieu nie? Kanselleer voor daardie datum. Etiket: Voor ’n outomatiese hernieuwing

EPOS-HERNIEU-ONDERWERP / EPOS-HERNIEU / EPOS-HERNIEU-ETIKET
EN: (subject, body and admin name of the e-mail after an automatic renewal payment went through: "thank you, your membership was renewed; next renewal {datum}, {bedrag}". Tokens {skrywer}, {datum}, {bedrag})
AF: Onderwerp: Jou lidmaatskap is hernieu. Inhoud: Ons het jou betaling van {bedrag} ontvang. Jou lidmaatskap is aktief tot {datum}. Etiket: Hernieuwingsbetaling ontvang

EPOS-BETALING-MISLUK-ONDERWERP
EN: (subject of the e-mail when Payfast could not collect a renewal; the body already uses "Hallo {skrywer}. Jou betaling het misluk of is gekanselleer.")
AF: Ons kon nie jou lidmaatskap hernieu nie (body: Die hernieuwingsbetaling van {bedrag} het nie deurgegaan nie. Betaal asseblief self sodat jou lidmaatskap aktief bly.)

LID-HERNUWING-FOUT
EN: (notice in the Lidmaatskap tab when cancelling, revoking the cancellation or switching term did not go through at Payfast: "That did not work. Please try again, or contact us.")
AF:

LID-HERNUWING-GESKAKEL
EN: (notice after switching term: "Done. From your next renewal your membership runs for the new term at the new price.")
AF: Jou hernieuwing is na jou nuwe termyn verskuif. Die volgende hernieuwing is op {datum}.

ADMIN-HERNUWING-BETALING-MISLUK
EN: (admin only: Users list / profile label when the last automatic renewal payment failed)
AF:

ADMIN-FOOI-HEEL-RAND
EN: (admin only: error after saving a competition with an entry fee in cents: "Entry fees are whole rands only. The fee with cents was not saved; the previous fee was kept.")
AF:

ADMIN-PRYS-HEEL-RAND
EN: (admin only: error on the WooCommerce product screen: "Prices are whole rands only. The price with cents was not saved; the previous price was kept.")
AF:

## Default texts written by the agent (owner-authorised, D47)

Admin alert when a Payfast renewal payment lands but the membership is not extended (`RecurringBilling::adminAlert()`, plain `wp_mail` to `admin_email`, once per payment id). Written by the agent, owner-authorised 2026-12-06; owner to review.

| Where | Text |
|---|---|
| Subject | INK: hernieuwingsbetaling ontvang, maar lidmaatskap nie verleng nie (bestelling {nommer}) |
| Body | ’n Lid se hernieuwingsbetaling het by Payfast deurgegaan, maar die lidmaatskap is nie verleng nie. Dit moet met die hand nagegaan word. Bestelling / Lid / Payfast-betaling / Wat het skeef geloop. Die betaling is onthou en word nie weer verwerk nie. Maak asseblief die lidmaatskap reg, of betaal die geld terug. |
| Reason: amount | Die bedrag wat Payfast gehef het ({bedrag}) stem nie ooreen met die verwagte bedrag ({bedrag}) nie. |
| Reason: term unknown | Die lidmaatskaptermyn van die hernieuwing kon nie bepaal word nie. |
| Reason: switch | Die lidmaatskap kon nie na die nuwe termyn geskuif word nie (termynwissel). |
| Reason: order | Die hernieuwingsbestelling kon nie gemaak word nie, so die lidmaatskap is nie verleng nie. |

## Default texts written by the agent (owner-authorised, D50)

WooCommerce's English customer e-mails are replaced by INK form letters (Notifications screen, group "Bestellings"; the note letter under "Lidmaatskap", the welcome letter under "Rekeninge"). All are ON by default and staff can edit the copy or switch each off. Written by the agent; for the owner to review. Tokens: {skrywer} name, {bestelnommer}, {datum}, {totaal} (R600), {reels} the lines ("Naam (R600)"), {boodskap} a sentence that differs per order (see below), {skakel} the order's INK page (/betaal/...). Each letter ends with "Jy kry hierdie e-pos omdat jy ’n bestelling op INK geplaas het."

| Letter (admin name) | Subject | Heading and body |
|---|---|---|
| Bestelling: betaling ontvang | Ons het jou betaling ontvang | **Dankie vir jou bestelling.** Hallo {skrywer}, Ons het jou betaling vir bestelling {bestelnommer} van {datum} ontvang. {boodskap} Jy het betaal vir: {reels}. Totaal: {totaal}. Link: Sien my bestelling |
| Bestelling: voltooi | Jou bestelling is voltooi | **Jou bestelling is voltooi.** Hallo {skrywer}, Bestelling {bestelnommer} van {datum} is betaal en voltooi. {boodskap} Jy het betaal vir: {reels}. Totaal: {totaal}. Link: Sien my bestelling |
| Bestelling: betaling het nie deurgegaan nie | Jou betaling het nie deurgegaan nie | **Jou betaling het nie deurgegaan nie.** Hallo {skrywer}, Die betaling vir bestelling {bestelnommer} van {datum} het nie deurgegaan nie. Jy kan dit weer probeer by die skakel hieronder. Die bestelling is vir: {reels}. Totaal: {totaal}. Link: Betaal nou (the order's pay page) |
| Bestelling: wag vir betaling | Ons wag vir jou betaling | **Jou bestelling wag vir betaling.** Hallo {skrywer}, Bestelling {bestelnommer} van {datum} wag vir bevestiging van jou betaling. Ons stuur vir jou ’n e-pos sodra dit bevestig is. Die bestelling is vir: {reels}. Totaal: {totaal}. Link: Sien my bestelling |
| Bestelling: nota van ons | ’n Nota oor jou bestelling | **Daar is ’n nota by jou bestelling.** Hallo {skrywer}, Ons het ’n nota by bestelling {bestelnommer} gevoeg: {nota}. Link: Sien my bestelling |
| Welkom (nuwe profiel) (existing letter, now ON and sent when WooCommerce creates an account) | Welkom by INK | **Welkom by INK.** Hallo {skrywer}, en welkom by INK! Jou profiel is pas geskep. {wagwoord} Link: Gaan na my profiel. ({wagwoord} is empty, or "Stel eers jou wagwoord by hierdie skakel: <INK address>" when WooCommerce made the password.) |
| Nota oor jou lidmaatskap (Lidmaatskap; D49, staff note with "notify" ticked) | ’n Nota oor jou INK-lidmaatskap | **Daar is ’n nota by jou lidmaatskap.** Hallo {skrywer}, Ons het ’n nota by jou {plan}-lidmaatskap gevoeg: {nota}. Link: Sien my lidmaatskap (/my-profiel/). Footer: Jy kry hierdie e-pos omdat jy ’n INK-lid is. |

{boodskap} (the one sentence that makes a letter read for both kinds of order):

| Order | Text |
|---|---|
| Lidmaatskap | Jou lidmaatskap is nou aktief. |
| Kompetisie-inskrywings (mandjie) | Jou inskrywings is ingedien en tel nou vir die kompetisie. |
| Anything else | Dankie dat jy by INK bestel het. |

Password reset: the mailed text is the existing Afrikaans reset letter (subject "Wagwoord-herstel vir jou INK-profiel"); only the link changed, from wp-login.php to INK's Herstel wagwoord address.
