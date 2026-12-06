# Page specs

One file per page family, written from the Claude Design canvas "INK Site Design" (https://claude.ai/artifact/Jt2Mu13Qg9kRu3V2wrQXkr, boards `project/*.dc.html`, grouping in `project/canvas.json`) and from the code as built (owner ruling D46, 2026-12-06). The specs written against the retired Lovable design were removed rather than kept stale. Canvas wins for visuals; Afrikaans copy in the code, the worklist and the rulings wins over board text (`docs/rulings/`, `docs/open-decisions.md`).

Each spec: purpose, addresses, boards, sections or states in order with their data, who sees what, flows and rulings, deviations from the boards, where the code lives, how it is tested. No changelog sections.

## Index

| File | Pages (address) | Canvas boards (canvas page) |
|---|---|---|
| `01-uitslae.md` | Results of a challenge round, `/uitdaging/<slug>/uitslae/` | `Uitdaging · uitslae (gedigte / artikels / stories)` (Challenges) |
| `02-lees-wenner.md` | Reading pages: Gedig, Storie, Artikel, Biblioteek item, winner aside; the Net vir lede card in a reading context | `Gedig (lees)`, `Storie (lees)`, `Artikel (lees)`, `Biblioteek · item` (Reading pages), `Prent A` to `D` (Prent-opsies), `Net vir lede`, `Beskermde werk` |
| `03-tuis.md` | Tuis, `/` | `Tuis` (Main pages) |
| `04-inkpols.md` | InkPols archive and issues, `/inkpols/`, `/inkpols/<slug>/` | `InkPols` (Info and contact) |
| `05-kompetisies.md` | Kompetisies, announcements, results, gala; the competition-entry rules | `Kompetisies`, `Kompetisies · held in elke staat`, `Kompetisie · aankondiging (nuwe kompetisie / 2025-argief)`, `Kompetisie · uitslae (wenner-rekords / ou jare)`, `Kompetisie · gala`, `· gala · lightbox en deel` (Main pages, Competition) |
| `06-chrome.md` | Header, user menu, mobile menu, mandjie pill, footer (deferred), notices | `Kop · uit`, `Kop · in`, `Gebruikerskieslys · oop`, `Mobiele kieslys · uit`, `Mobiele kieslys · in` (Menus and headers) |
| `07-uitdagings.md` | Challenges list and round page, `/uitdaging/`, `/uitdaging/<slug>/` | `Uitdagings` (Main pages), `Uitdaging · aktief`, `Uitdaging · gesluit` (Challenges) |
| `08-skryf.md` | Skryf: new work, edit mode, competition entry, daily limit of 3, konsepte, `/skryf/`, `/skryf/?wysig=<id>` | all 18 boards of the canvas page "Write" (`Skryf · …`) |
| `09-betaal-mandjie.md` | Mandjie `/mandjie/`, Betaal `/betaal/`, pay-for-order `/betaal/bestelling-betaal/<id>/`, thank-you and status screens `/betaal/bestelling-ontvang/<id>/` | the 18 boards of "Checkout and basket" (`Mandjie · …`, `Betaal · …`, `Bestelling · …`, `Meld aan · om te betaal`) |
| `10-lidmaatskap.md` | `/lidmaatskap/` offer page, My profiel Lidmaatskap tab states, automatic renewal, renewal grace, renewal e-mails | the 15 boards of "Membership" except `Onboarding · ingeteken` (`Lidmaatskap · …`, `My profiel · Lidmaatskap · …`, `e-posse (hernuwing)`) |
| `11-konto.md` | Meld aan `/meld-aan/`, Registreer, Herstel wagwoord, Kennisgewings gestaak, Onboarding, My profiel (tabs overview) | the 17 boards of "Sign in and account", `Onboarding · ingeteken`, `My profiel · Foto en omslag` |
| `12-stelselskerms.md` | 404, Geen toegang, Skakel het verval, Net vir lede, Privaatheidsversoek, date archives, attachment redirect, stock-screen redirects | the 6 boards of "Errors and system screens" |

`06-chrome.md` §7 holds the notice classes the other specs use. `05-kompetisies.md` §5 summarises entering and the mandjie; the full behaviour of the mandjie, payment and thank-you screens is in `09-betaal-mandjie.md`, and the form itself in `08-skryf.md`. `04-inkpols.md` (older file) is superseded by `04-inkpols.md` and should be deleted.

## Canvas boards with no dedicated spec

Compared against `project/canvas.json` (128 boards). Boards below have no spec of their own; a one-line mention elsewhere is noted.

| Canvas page | Boards | Status in the code |
|---|---|---|
| Main pages | `Ontdek`, `Biblioteek`, `Opleiding`, `Gemeenskap`, `Skrywer (openbaar)` | pages exist (`ontdek`, `biblioteek`, `opleiding`, `gemeenskap`, author archive); no spec (the boards are mentioned in 02, 03, 07) |
| Reading pages | `Opleiding · artikel`, `Kennisgewing (lees)` | built (`reading-opleiding.php`, `single-kennisgewing.html`); no spec |
| Prent-opsies | `Prent B`, `Prent C` | alternatives for the story image; `02-lees-wenner.md` names the chosen layout |
| Info and contact | `Kontak`, `Kontak · fout`, `Kontak · gestuur`, `Oor INK` | built (`page-kontak.html`, `page-oor-ink.html`); no spec |
| My profile | the 12 tab boards `My profiel · Aktiwiteit / Bydraes / Kennisgewings / Leeslys / Oorsig / Wie ek volg` and their six `(leeg)` empty-state twins (`Foto en omslag` is in 11) | built (`my-profiel.php`); `11-konto.md` §7 gives only the tab overview and data sources; per-tab states and empty states are not specified |
| Membership | profile tab boards are in `10-lidmaatskap.md`; none uncovered | |

Pages with code but no board: `/ledegids/` (`page-ledegids.html`), the dev-only `qa-bloks` gallery (not a live page), the `Onboarding` entry path (no inbound link found in the PHP), the draft-saved and new-work-failed notices on Skryf, date archives and attachment redirects (by decision), and the footer (drawn only inside other boards).

Boards with no code by decision: `Beskermde werk · wagwoordvorm` (D60, no password-protected posts).
