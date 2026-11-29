# INK: Project Brief for the Design Swap

*Written for: an agent helping replace the Lovable design with a Claude Design artifact.*

## What the site is

A WordPress community site for upcoming Afrikaans writers, replacing **ink.org.za**. It isn't a brochure site. Writers have accounts and tiers (membership and "Gradering"), and take part in monthly writing challenges. Their work is published, judged and ranked.

## Two custom pieces

### Theme: `ink-foundation`

Path: `wp-content/themes/ink-foundation`

- **It's a block theme.** It has `theme.json` (version 3) with a colour palette and tokens, HTML templates, and parts (header, footer, section). There's also `styles/dark.json`.
- Templates include `front-page.html`, `author.html`, `404.html` and archives for the custom post types.
- `patterns/` holds about 40 PHP block patterns, one per page or section. Examples: `hero`, `uitslae`, `inkpols`, `kompetisies*`, `reading-*`, `borg-strook`.
- **Pages are code, never stored `post_content`.** Each page is a template plus a pattern plus blocks, registered through `SystemPages` in the plugin, a custom post type, or a rewrite.
- Styling lives in `assets/css/`. Shared UI (buttons, cards, pills, forms, headings, bands) lives only in `primitives.css`, never page-scoped. There are also per-page CSS files, small per-feature JS files, and self-hosted Inter and Lora fonts.

### Plugin: `ink-core`

Path: `wp-content/plugins/ink-core`

- It holds all the business logic: content models, membership access, Gradering, submissions, reading engagement, challenges, sponsors and notifications. The theme only presents; it doesn't hold business rules.
- It's organised by domain under `src/`: Accounts, Challenges, Competitions, Content, Discovery, Engagement, Entitlement, Forms, InkPols, Kernel, Library, Migration, Notifications, Sponsors, Submission, Tiers, Training and others.
- Plugin UI strings are in Afrikaans.

## Content and behaviour

- **Challenges:** The new round runs from the 1st to the last day of the month. The homepage shows the active one.
- **Winners:** Wins come from parsing the old challenge-result posts. Competitions are separate and never counted as challenges.
- **InkPols:** The site's magazine, with issues and an archive.
- **Other content:** Articles, prose and poetry, a library (Biblioteek), training (Opleiding) and hand-made sponsor ("Borge") posts.
- **Homepage ("Tuis") order:** Hero (intro left, active challenge right), results banner, magazine, winner cards (five plus a link tile), featured writing, sponsors, CTA, footer.

## Constraints for the design swap

- **Language:** Afrikaans copy in the repo and the epics is the source of truth. Don't port or AI-translate design copy. Unknown copy gets a copy-debt marker.
- **Design source:** Today `../verse-haven` (Lovable) is the visual source of truth, matched at very high fidelity. The Claude Design artifact would replace it in that role.
- **Fidelity process:** Rules R1–R9 in `docs/fidelity-remediation/README.md` are binding. Style values come only from rendered captures. The acceptance gate is `tools/fidelity/accept/gate-all.sh`. Elements are joined on `data-audit-id`. This whole process is built around Lovable, so it will need rethinking.
- **Status:** Epics 1–18 are done. Epic 19 (fidelity to Lovable) is in progress.
- **Dev site:** `https://nuwe-ink.local` doesn't read the repo directly. Deploy with `node tools/deploy-to-local.mjs` (dry run first, then `--apply`), then purge the cache.
- **Launch rule:** After go-live the site runs with no CSV feeds. Everything that changes later must be a real feature built in code.
