# Sitemap: new INK site (ink-vibe)

Built 2026-11-16 from the code (`SystemPages`, `PostTypes`, `Taxonomies`, rewrite rules, theme templates/patterns) and checked against `https://nuwe-ink.local`. Capture status updated 2026-11-17.

**Bundle** = the Claude Design handoff, `tmp/design-baseline/2026-11-15/claude-design/pages/` (133 files). File names: `<page>.html` signed out, `<page>-logged-in.html` signed in. Out = signed out, In = signed in.

How it was made: `tmp/design-baseline/2026-11-15/_tools/sitemap/` (`pages.mjs` lists every state, `run.mjs` captures, `verify.sh` checks). Membership, checkout, order and reset-password states used local fixtures (`_tools/fixtures/fixtures.php`), removed afterwards.

## Global chrome

| Part | State | Bundle |
|---|---|---|
| Header | Out / In | `header.html`, `header-logged-in.html` |
| User menu open | In, 1440 | `tuis-user-menu-logged-in` |
| Mobile menu open | Out / In, **390 px** | `tuis-mobile-menu`, `-logged-in` |
| Footer | both | `footer.html` |

## Main pages (all in both states)

| URL | Page | Bundle |
|---|---|---|
| `/` | Tuis | `tuis` |
| `/ontdek/` | Ontdek, Werke / Skrywers tab | `ontdek`, `ontdek-tab-skrywers` |
| `/ontdek/?werke_sorteer=wenners` | Ontdek, winners | `ontdek-wenners` |
| `/biblioteek/`, `/opleiding/`, `/uitdaging/` | Archives | `biblioteek`, `opleiding`, `uitdagings` |
| `/kompetisies/`, `/gemeenskap/` | | `kompetisies`, `gemeenskap` |
| `/inkpols/` | InkPols archive | `inkpols` |
| `/ledegids/`, `/oor-ink/` (incl. Ons borge) | | `ledegids`, `oor-ink` |
| `/kontak/` (+ `?ink_kontak=gestuur` / `fout`) | Kontak + notices | `kontak`, `kontak-gestuur`, `kontak-fout` |
| `/lidmaatskap/` | Lidmaatskap | `lidmaatskap` |
| `/gedig/`, `/storie/`, `/artikel/` | Work-type archives | `gedig-argief`, `storie-argief`, `artikel-argief` |
| `/?s=…` | Search, results / none | `soek`, `soek-leeg` |
| unknown URL | 404 | `404` |

## Detail pages (both states)

| URL | Page | Bundle |
|---|---|---|
| `/gedig/<slug>/` (+ `?ink_rapporteer=ontvang`) | Gedig (+ report received) | `gedig`, `gedig-rapporteer` |
| `/storie/<slug>/`, `/artikel/<slug>/` | | `storie`, `artikel` |
| `/biblioteek/<slug>/`, `/opleiding/<slug>/` | | `biblioteek-item`, `opleiding-artikel` |
| `/uitdaging/<slug>/` | Round, open / closed | `uitdaging-aktief`, `uitdaging-gesluit` |
| `/uitdaging/<slug>/uitslae/` | Challenge results | `uitdaging-uitslae` |
| `/inkpols/<slug>/` | InkPols issue | `inkpols-uitgawe` |
| `/kompetisies/<jaar>/`, `/<jaar>/uitslae/`, `/gala/<jaar>/` | Competition year (2025) | `kompetisie-aankondiging`, `kompetisie-uitslae`, `kompetisie-gala` |
| `/genre/<term>/`, `/vaardigheid/<term>/`, `/uitdagingsrondte/<term>/` | Taxonomy archives | `genre`, `vaardigheid`, `uitdagingsrondte` |
| `/lede/<naam>/` | Public writer page | `lede-cobus` |

## Member area

| URL | State | Bundle |
|---|---|---|
| `/my-profiel/` | Out | `my-profiel-afgemeld` |
| `/my-profiel/` + 7 tabs | In, empty and populated account | `my-profiel*`, `my-profiel-seeded*` |
| `/my-profiel/` Lidmaatskap tab | In: no membership (priced plans), active, expired | `my-profiel-lidmaatskap-{geen,aktief,verval}-tab-membership-logged-in` |
| `/lidmaatskap/` | In: active / expired | `lidmaatskap-{aktief,verval}-logged-in` |
| `/skryf/` | Out (sign-in notice); In (form); In with active / expired membership; `?tipe=storie` / `artikel` | `skryf`, `skryf-logged-in`, `skryf-{aktief,verval}-logged-in`, `skryf-aktief-{storie,artikel}-logged-in` |
| `/welkom/` | Out / In | `welkom` (was `/onboarding/`) |
| `/checkout/` | In, 12-month membership in cart | `betaal-logged-in` |
| `/checkout/order-pay/…` | In, pending order | `bestelling-betaal-logged-in` |
| `/checkout/order-received/…` | In | `bestelling-ontvang-logged-in` |

## Auth

| URL | State | Bundle |
|---|---|---|
| `/teken-in/` (+ `?meld_aan=fout`) | Form / login failed; also signed in | `teken-in`, `teken-in-fout` |
| `/registreer/` (+ `?registreer=fout` / `voltooi`) | Form / failed / done | `registreer`, `registreer-fout`, `registreer-voltooi` |
| `/wagwoord-herstel/` (+ `?wagwoord=gestuur` / `fout`) | Request / sent / failed | `wagwoord-herstel`, `-gestuur`, `-fout` |
| `wp-login.php?checkemail=registered` / `confirm` | Core screens | `wp-login-checkemail-registered`, `-confirm` |
| `wp-login.php?action=rp` | Set new password (core) | `wp-login-nuwe-wagwoord` |
| `wp-login.php?action=lostpassword&error=invalidkey` | Redirects to `/wagwoord-herstel/?wagwoord=fout` | `wp-login-invalidkey` |
| `/teken-in/?meld_aan=wag` / `afgekeur` | Login blocked: pending approval / rejected (manual approval on) | not captured (added 2026-11-17, same layout as `teken-in-fout`) |
| Log out | Redirect only | n/a |

## Utility

| URL | What | Bundle |
|---|---|---|
| `/?ink_unsub=…` | Unsubscribe done / invalid link (wp_die) | `uitskryf`, `uitskryf-ongeldig` |
| Legacy URLs, `/winkel/`, product, cart | Redirects | n/a |
| `/qa-bloks/`, `/wp-admin/` | Dev gallery, admin | not captured (not a design surface) |

## Verification

The bundle is checked from `file://` against the live captures: computed styles of every `data-audit-id` element, `MISSING/STRUCTURE/DRIFT = 0`, at 1440 px (390 for the mobile-menu pages). Results: `_tools/sitemap/verify-claude-design-pages.txt`.

- Known drift: `inkpols-uitgawe` (both states), 4 margins on the flipbook reader (live 0, file 20/172 px), probably the flipbook script's doing.
- No audit-ids, so this check can't pair anything: the core WordPress screens and WooCommerce checkout. `wp-login-checkemail-*` and `uitskryf-ongeldig` were compared pixel for pixel instead (0 differing pixels). `wp-login-nuwe-wagwoord`, `uitskryf`, `betaal` and `bestelling-betaal` are unverified: their fixtures are gone.
- The core screens each have their own stylesheet (`css/core-<page>.css`); their `body` rules would restyle every INK page.

## Notes from capturing

- ~~Pending approval loses its message.~~ Fixed 2026-11-17: `AuthRedirects::loginFailed()` now sends Approval's pending/rejected errors to `?meld_aan=wag` / `afgekeur`.
- Skryf shows the full form to any signed-in member, whatever their membership; the membership check happens on publish.
- An expired membership shows no status card on the Lidmaatskap tab (by design: the card is for active members only), so it looks like no membership.
- Checkout and order screens show WooCommerce's own English copy.
