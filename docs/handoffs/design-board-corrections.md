# Handoff to the design agent: board corrections and missing boards

Written 2026-12-06. Audience: the agent that owns the Claude Design canvas "INK Site Design". The code follows the owner's rulings where they differ from a board; please correct these boards so the canvas and the site agree.

## A. Corrections to existing boards

| # | What the board shows | It should show (ruling) | Boards |
|---|---|---|---|
| 1 | `R60,00` style prices | Whole rand: `R60` | LidmaatskapUit, LidmaatskapIn, LidmaatskapAktief, ProfielLidmaatskapGeen, ProfielLidmaatskapBinnekort (and any other with `,00`) |
| 2 | "hernuwing", "hernu" | **"hernieu" / "hernieuwing"** everywhere (owner, 2026-12-06; `docs/rulings/hernieu-2026-12.md`) | Membership boards, the renewal e-mails board, FAQ text, board names |
| 3 | "Ondersteuning van …" benefit line | "Ondersteun Afrikaanse letterkunde" | Lidmaatskap boards, SkryfIn/SkryfAktief, Registreer |
| 4 | Sign-in address `/teken-in/` (links) | `/meld-aan/` | Every board with a Meld aan link (Main, KompetisieUitslae, …) |
| 5 | "E-pos" field label | "E-posadres" (one word) | Betaal, Registreer |
| 6 | "e-posadress" typo in the error text | "e-posadres" | TekenInFout |
| 7 | Old three-link user menu (My profiel, Opleiding, Teken uit) | The `MenuGebruiker` menu: My profiel, My bydraes, Leeslys, Kennisgewings (badge), Lidmaatskap, Teken uit | KopIn, SkryfIn, MenuMobielIn and any board that embeds the header |
| 8 | Notice class `ink-notice--waarsku` | `ink-notice--waarskuwing` | Mandjie, SkryfInKompetisie, SkryfAktiefKompetisie, SkryfStorieKompetisie, others |
| 9 | Mobile menu label order older than the worklist's desktop order | Follow the worklist section 9 order; label "Mandjie · 3 inskrywings" | MenuMobielIn, MenuMobielUit |
| 10 | Competition hint wording varies between SkryfIn, SkryfAktief and the competition-chosen boards | One agreed wording per state (the code now follows the boards state by state; please confirm each) | Skryf boards |
| 11 | Tuis shows no Borge (sponsors) section | The owner keeps it (Tuis order: … featured writing → sponsors → CTA); it renders only when a sponsor is active. Please draw it, or mark it as optional | Main |
| 12 | "Lees die reëls" button with no target | Link to the competition rules page | KompetisieHeldeStaat |
| 13 | Footer Gemeenskap column: InkPols | The code has Geleenthede and Nuusbrief; the footer is deferred, so tell the owner which is right | Footer on all boards |
| 14 | Gradering pill drawn with Silwer only | Brons and Goud variants (the code has them, using the darker `brons-text` and `goud-text` tokens) | Gedig |

## B. Boards that are missing

| # | Screen | Notes |
|---|---|---|
| 1 | Skryf: "konsep gestoor" | The notice after saving a draft. No board shows it; the code shows nothing visible today. |
| 2 | Skryf: a failed save of a new work | A red notice above the form with the member's text kept. Only the edit-mode failure is drawn. |
| 3 | The winner aside on a reading page | Exists in code (owner-approved, D6/D11) with no board. |
| 4 | A single InkPols issue page | Built from requirements; no board. |
| 5 | `/welkom/` entry point | The board OnboardingIn exists (the page is now `/welkom/`); a new member lands on it once, at their first sign-in after verifying. That redirect is not drawn. |

## C. Not for you

Admin (wp-admin) screens need no board.
