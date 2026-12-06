# 06 Chrome: header, menus, footer, notices

Site chrome that renders on every page. Written from the Claude Design canvas "INK Site Design" and the code as built (owner ruling D46, 2026-12-06). Canvas wins for visuals; Afrikaans copy in code and rulings wins over board text.

## 1. Scope and addresses

- No address of its own: the `header` and `footer` template parts (`parts/header.html`, `parts/footer.html`) are included by every template.
- **Boards** (canvas page "Menus and headers"): `Kop · uit` (KopUit), `Kop · in` (KopIn), `Gebruikerskieslys · oop` (MenuGebruiker), `Mobiele kieslys · uit` (MenuMobielUit), `Mobiele kieslys · in` (MenuMobielIn). The footer is drawn at the bottom of `Main` (Tuis) and repeated on the other page boards; there is no footer board of its own.
- Other primitives used across the site: notices (`ink-notice`), buttons, pills. They live in `assets/css/primitives.css` only, never page-scoped.

## 2. Header (`patterns/header-main.php`, link list in `inc/header-nav.php`)

Sticky, translucent bar, 64px row, 1px bottom border, blur on the `<header>` template part itself (block style `is-style-ink-header` in `functions.php`). Order left to right:

1. Logo: ink-splat SVG plus the two-line wordmark "Skryf in / Afrikaans", links to `/`.
2. Desktop nav (core/navigation, `overlayMenu: never`): **Tuis, Ontdek, Biblioteek, Opleiding, Uitdagings, Kompetisies, Gemeenskap** (`/`, `/ontdek/`, `/biblioteek/`, `/opleiding/`, `/uitdaging/`, `/kompetisies/`, `/gemeenskap/`). InkPols is not in the header (D1). The list is one PHP array (`ink_foundation_header_links()`) that feeds the desktop nav, the mobile panel and the audit-id filter.
3. Actions (`.ink-header-actions`), by auth state:
   - **Signed out:** `Meld aan` (ghost, `/meld-aan`) and `Sluit aan` (primary, `/registreer`). Both labels come from `Ink\I18n\Terms` (`teken_in`, `sluit_aan`).
   - **Signed in:** the mandjie pill (section 4), `Begin skryf` (`ink-btn ink-btn--sm ink-btn--primary`, `/skryf`) and the avatar menu (section 3).
4. Menu toggle (`ink-icon-btn--menu`, aria-label "Menu", `aria-expanded`/`aria-controls="ink-mobile-menu"`), shown below 1024px only.

**Breakpoint 1024px, not the board's 768** (owner, 2026-11-02, accepted divergence): the Afrikaans link list does not fit one row between the two widths. Below 1024 the nav and `.ink-header-actions` are hidden and the toggle shows. The breakpoint is repeated in the `ink-header` block style, `primitives.css` and `assets/js/header-menu.js`; the three must change together.

**Begin skryf (D45):** the board and the code both use the small primary pill button; nothing to change.

## 3. User menu (avatar)

- Trigger: 36px initials avatar (first letters of the first two words of the display name, else the first two letters of the login), `aria-haspopup`, `aria-label` "Gebruikerskeuselys". Panel 224px, right-aligned, heading line with the account e-mail address, separators between groups. Script `assets/js/user-menu.js` (loaded for signed-in visitors only).
- **Built:** `My profiel` (`/my-profiel`), `Opleiding` (`/opleiding`), separator, `Teken uit` (`wp_logout_url`, carries the logout token, D51).
- **Board MenuGebruiker (D44, not yet built):** `My profiel`, `My bydraes`, `Leeslys`, `Kennisgewings` with a count badge (3 on the board), `Lidmaatskap`, separator, `Teken uit`. D44 says match this board. The boards `KopIn`, `SkryfIn` and `MenuMobielIn` still show the older three-link menu; `MenuGebruiker` is the dedicated board and is the target.

## 4. Mandjie pill (D16)

- A link to `/mandjie/` that appears in `.ink-header-actions` only while the signed-in writer has unpaid competition entries waiting in the mandjie of an open competition. Text `Mandjie · N`; `aria-label` "Inskrywingsmandjie: N inskrywing(s) nog nie ingedien nie" (singular/plural). Hidden at 0.
- Data: the theme asks the filter `ink_header_mandjie_count`; `Ink\Competitions\Basket::headerCount()` answers (open editions only, memoised per request and user). Rendered on the server per user, so no shared page cache holds it.
- Style `.ink-header-mandjie` in `primitives.css`: pill, 36px high, gold 24% over surface, `goud-text`, 14px/600, hover gold 36%.
- In the mobile panel the same count adds a list entry (`header-mobile-nav-mandjie`) after the links. Deviation: the board label is "Mandjie · 3 inskrywings"; the code prints "Mandjie · 3", the same text as the pill.

## 5. Mobile menu (below 1024px)

- Own inline panel, not core's overlay: `<div id="ink-mobile-menu" class="ink-mobile-menu" hidden>` under the row, as the second child of the header container. It hangs from the header's bottom edge over the page, scrolls inside itself when taller than the screen, fades in (`ink-fade-in`).
- Content: the same link list in the desktop order (worklist section 9 "Mobile menu order"; the boards still show an older order: Tuis, Ontdek, Uitdagings, Kompetisies, Biblioteek, Opleiding, Gemeenskap). Signed in adds `My profiel` last (the avatar menu is hidden below 1024, so the panel is the only way to it), then the mandjie entry when above 0.
- Action row inside the nav, two equal-width buttons: signed out `Meld aan` (ghost) and `Sluit aan` (primary); signed in `Teken uit` (ghost) and `Begin skryf` (primary).
- Script `assets/js/header-menu.js` (every visitor): click toggles `hidden` and `aria-expanded`; Escape and an outside click close it and, when focus was in the menu, return focus to the toggle; crossing 1024 closes it; a `pageshow` from the back/forward cache closes it.

## 6. Footer (`patterns/footer-main.php`): KNOWN TO BE A MESS, DEFERRED

The footer is deferred (ground rules); nothing here is a finished spec. State as built, so the next pass starts from facts:

- Structure: brand column (splat, wordmark, blurb "’n Tuiste vir skrywers en lesers, wat sinvolle literêre bande smee sedert 2016.", three social icons with placeholder `#` URLs), three link columns (Ontdek, Gemeenskap, Ondersteun ons), bottom bar "© <jaar> INK. ’n Niewinsgerigte gemeenskapsorganisasie." and "Gemaak met ♥". Four columns from 768px, stacked below. Block style `is-style-ink-footer`.
- Founding year 2016 is confirmed by the owner (2026-12-01); the boards still print the placeholder `[stigtingsjaar]`.
- Link targets in the code (`/lees`, `/lees?tipe=gedig`, `/skrywers`, `/geleenthede`, `/nuusbrief`, `/borge`, `/skenk`, `/vrywillig`, `/oor-ink`, `/gemeenskap`) are not registered pages (only `oor-ink` and `gemeenskap` are in `SystemPages::PAGES`); verify each on the rendered site before relying on it.
- Board (Main) Gemeenskap column: Skryfgroepe, Terugvoerkringe, InkPols. Code: Skryfgroepe, Terugvoerkringe, Geleenthede, Nuusbrief. Board and code differ; InkPols is on the board only.
- Social URLs are placeholders the owner sets before launch.
- Owner decision needed before any rebuild: which links the footer really carries and where each goes.

## 7. Notices and primitives (shared, in `primitives.css`)

`ink-notice` is a tone border with a 10% tone fill, 12/16 padding, 6px radius, `sm` text. Variants (code class names are the truth, not older board spellings such as `--waarsku`):

| Class | Tone | Used for |
|---|---|---|
| `ink-notice` and `ink-notice--ok` | green | success (default tone is green) |
| `ink-notice--fout` | danger | errors; `role="alert"` |
| `ink-notice--waarskuwing` | warning | caution, "not yet submitted" |
| `ink-notice--info` | accent | information |
| `ink-notice--neutraal` | muted | nothing succeeded yet; used on the "Ons wag vir Payfast" screen only (see 09) |

`ink-notice__lys` is the list inside a notice (checkout errors). Field errors use `ink-hint ink-hint--fout`. Buttons `ink-btn` with `--sm/--lg/--primary/--outline/--ghost/--subtle/--neutral/--block`; cards `ink-card`; auth cards `.ink-auth`. Page CSS files (`mandjie.css`, `betaal.css`, `auth.css`, `skryf.css`) only position things; they define no primitive.

## 8. Rulings that apply

- D1: header link set (no InkPols, Opleiding stays). D16: mandjie pill. D44 and D45: user menu, Begin skryf (above). D51: logout needs its token. Owner 2026-11-02: My profiel off the desktop row, mobile menu below 1024.
- Spelling: "e-posadres" one word (`docs/rulings/e-posadres-2026-12.md`); "hernieu/hernieuwing" never "hernu" (`docs/rulings/hernieu-2026-12.md`). Both override the boards.
- No stock WordPress or WooCommerce screens in the chrome or anywhere (see 12).

## 9. Known deviations from the boards

| Item | Board | Code |
|---|---|---|
| Collapse width | 768 | 1024 (accepted) |
| My profiel on desktop row | in the row (older boards) | avatar menu only (accepted) |
| Mobile list order | Tuis, Ontdek, Uitdagings, Kompetisies, Biblioteek, Opleiding, Gemeenskap | desktop order (worklist s9) |
| Mandjie entry label in panel | "Mandjie · 3 inskrywings" | "Mandjie · 3" |
| User menu links | five links plus Teken uit (MenuGebruiker) | two links plus Teken uit (D44 pending) |
| Footer Gemeenskap column | includes InkPols | Geleenthede, Nuusbrief |

## 10. Where the code lives and how it is tested

- Theme: `patterns/header-main.php`, `inc/header-nav.php`, `parts/header.html`, `parts/footer.html`, `patterns/footer-main.php`, `assets/js/header-menu.js`, `assets/js/user-menu.js`, header block style and enqueues in `functions.php`, mobile and pill and user-menu CSS in `assets/css/primitives.css`.
- Plugin: `Ink\Competitions\Basket::headerCount()` (pill count); `Ink\I18n\Terms` (`teken_in`, `sluit_aan`).
- Tests: `tests/Unit/Theme/HeaderNavTest.php` (link set and order, no My profiel on the desktop row, 1024 breakpoint in style, primitives and script, panel markup per auth state, toggle script, avatar menu kept); `tests/Unit/Competitions/MandjieLifecycleTest.php` (header count). No test covers the footer or the user-menu link set.
