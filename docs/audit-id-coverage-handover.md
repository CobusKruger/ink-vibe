# Handover: `data-audit-id` coverage, ink-vibe and Lovable

*Written for: an agent working on the design swap (Lovable to Claude Design artifact) who needs to know which pages carry audit ids and how far they were verified.*

*Status as of 2026-11-15. Compiled from `tools/fidelity/accept/gates.json`, `docs/fidelity-remediation/stage-1-progress.md` and a file-level grep. The gate was **not** re-run for this doc.*

## What `data-audit-id` is

The join key between the Lovable design and the INK build. The fidelity harness (`tools/fidelity/`) captures rendered styles from both sides and pairs elements by id. Ids were assigned Lovable-first. Rules R1–R9 in `docs/fidelity-remediation/README.md` are binding; start there before any visual work.

Per R1, a grep hit is not proof an element is tagged or paired. Pairing is proven by a capture and diff. Where this doc says "tagged", it relies on the audit docs, not on grep alone.

## Pages accepted at the gate (strongest evidence)

Every page/state/viewport here passed with `MISSING=0 STRUCTURE=0 DRIFT=0` (390 / 768 / 1440 px). The list lives in `gates.json`.

| Page | Lovable | ink-vibe | States |
|---|---|---|---|
| Header/chrome | `Header.tsx`, `Footer.tsx` | `patterns/header-main.php`, `footer-main.php`, `inc/header-nav.php` | default, mobile menu (390 only) |
| Tuis | `pages/Index.tsx` + `components/home/*` | `patterns/hero.php`, `cta-band.php` + plugin renderers (`Challenges/CurrentChallenge`, `ResultsBanner`, `FeaturedWinners`, `InkPols/HomeSection`, `Sponsors/HomepageStrip`) | default |
| Uitdagings archive | `/challenges` | `/uitdaging/` (`Challenges/Archive.php`) | default |
| Uitslae | `/challenges/:slug/results` | `/uitdaging/<round>/uitslae/` (`Challenges/ResultsPage.php`) | default, short-story tab, article tab |
| Lees: storie | `/read/s3` | `reading-storie.php` | default |
| Lees: gedig | `/read/s4` | `reading-gedig.php` | default |
| Lees: artikel | `/read/s5` | `reading-artikel.php` | default |
| InkPols archive | `/magazine` | `/inkpols/` (`InkPols/Archive.php`) | default, year1, year2 |
| InkPols issues | `/magazine/issue-14`, `-13`, `-9` | `InkPols/SingleIssue.php` (newest, mid, oldest) | default |
| Kompetisies | `/competitions` | `/kompetisies/` (`Competitions/Markup.php`, `GalaPage.php`) | default, gala-2024, empty |

## Pages tagged and paired in the Stage 1 audit (not all re-gated)

Ids pair, per `stage-1-progress.md` (counts are ids that paired).

| Page | Lovable | ink-vibe pattern | Paired ids / caveat |
|---|---|---|---|
| Gemeenskap | `/community` | `gemeenskap.php` | 63. Stats and spotlight sections are disclosed deferrals. |
| My profiel | `/profile` | `my-profiel.php`, `Social/SkrywerProfiel.php` | 46. **Partial:** populated states unmeasured because `fidelity-capture` has no data. |
| Ontdek | `/browse` | `ontdek.php`, `Discovery/*` | 70. **Partial:** 19 `writers-*` ids unpaired (Lovable writers tab is React state, no URL). |
| Skryf | `/write` | `skryf.php` | Authenticated capture. Success screen not captured. |
| Uitdaging-enkel | `/challenges/:slug` | `reading-uitdaging.php`, `Challenges/SinglePage.php` | 64. Closed state not captured. |
| Skrywer | `/writer/:id` | `Social/SkrywerProfiel.php` | 44. Follow buttons and rating form are logged-in only, not captured. |
| Biblioteek | `/library` | `biblioteek.php`, `Library/Archive.php` | 31. Card ids measured via the `/qa-bloks/` fixture page. |
| Opleiding | `/library` | `opleiding.php`, `Training/Hub.php` | 35. Card ids measured via `/qa-bloks/`. |
| Teken-in | `/auth` | `auth-login.php` | 12 |
| Registreer | `/auth` | `auth-register.php` | 8 |
| Wagwoord-herstel | `ForgotPassword.tsx` | `auth-forgot-password.php` | 11 |
| Wagwoord-terugstel | `ResetPassword.tsx` | WP core `action=rp` screen | Core screen styled by `wp-login-brand.css`. Branded screen needs a reset key to audit. |

## Tagged on ink-vibe only (no Lovable page)

oor-ink (`oor-ink.php`), kontak (`kontak.php`, `Forms/ContactForm.php`), lidmaatskap (`lidmaatskap.php`, `lidmaatskap-hernu.php`), ledegids (`ledegids.php`) and vier-nul-vier (`vier-nul-vier.php`). Lovable has no page for the first four. Lovable's `NotFound.tsx` carries no ids.

## Known gaps

- **Lovable:** `NotFound.tsx` is the only Lovable page file with no ids.
- **lees-storie:** `reading-author-follow` can't pair. `FollowToggle` stamps the fixed id `skrywer-follow-btn` everywhere, so it would also duplicate on a populated following list.
- **Duplicate ids:** `diff.mjs` exits 2 on a duplicate id, and `capture` warns. At last check no capture on disk had duplicates.
- **Not captured anywhere:** hover and focus states, logged-in follow, highlight mark (needs a selection), some success and error notices.
- **Not gated:** pages in the Stage 1 table that have no entry in `gates.json` (for example gemeenskap, skryf, skrywer, biblioteek, opleiding, the auth pages). Their pairing was verified at Stage 1 and may have drifted since.

## How to verify or extend

- **Re-run the gate:** `tools/fidelity/accept/gate-all.sh` (Git Bash on Windows). Prerequisites are in `docs/fidelity-remediation/README.md` §9. Do not rebuild it in `tmp/`.
- **Capture and diff:** `tools/fidelity/run.sh`. The deploy to the dev site must come first: `node tools/deploy-to-local.mjs` (dry run, then `--apply`), then purge the cache. The dev site `https://nuwe-ink.local` does not read the repo directly.
- **Maps:** per-page id maps are in `docs/fidelity-remediation/maps/` (Stage 1) and `docs/lovable-delta-2026-10/maps/` (October delta).
- **Auth captures:** use the `fidelity-capture` user, never `admin`. It is recreated after every refresh. Run `run.sh login` first.
- **New pages:** follow the inverted method in `docs/lovable-delta-2026-10/README.md`. Ratify the spec and the audit-ids before writing code, and treat the capture/diff harness as the acceptance test.

## Implication for the design swap

The whole id and gate system is keyed to Lovable. A Claude Design artifact needs either:

1. its own `data-audit-id` assignment, with maps and gate paths re-pointed, or
2. a deliberate decision to retire the gate for the swapped pages.

That choice is still open (see the comment on the earlier brief, `docs/design-swap-brief.md`).
