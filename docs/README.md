# INK Website Planning

## Purpose

This folder contains the working planning documents for the new INK website.

The goal of this document set is to move from discovery to implementation with a clear paper trail:

- understand the current site
- identify business-critical rules and content models
- compare implementation options
- make technology and UX decisions deliberately
- keep planning documents easy to find as the set grows

This `README.md` is the entry point and index for the planning work. As new planning documents are added, this index should be updated to include them.

## Current documents

### Entry point

- [initiation.md](./initiation.md)
  Master summary and project initiation document. Synthesises all planning work, indexes every other file, and gives step-by-step guidance for building the site using BMAD 6. **Start here** for planning context.
- [staging-setup-guide.md](./staging-setup-guide.md)
  **The definitive, step-by-step runbook for standing up a fully-functioning INK site in staging** — from empty WordPress to a working site: provision the environment, load a fresh production database, deploy `ink-core` + `ink-foundation`, install/prune the exact plugin set, run the 15-command migration toolkit in order, configure plugins, and verify. **Start here to build the site.**

### Core planning set

- [instructions.md](./instructions.md)
  Original planning brief and problem statement for the replacement site.
- [site-structure-audit.md](./site-structure-audit.md)
  Audit of the current WordPress site: structure, features, plugin roles, custom content, risks, and replacement requirements.
- [implementation-options.md](./implementation-options.md)
  Strategy document covering implementation options, plugin triage, architecture recommendations, and feature-specific approaches for all 13 feature areas.
- [migration-plan.md](./migration-plan.md)
  Detailed migration plan covering every data domain: users, tiers, subscriptions, posts, library, training, InkPols, challenges, sponsors, BuddyPress data, media, redirects, and the order of operations.
- [afrikaans-terms.md](./afrikaans-terms.md)
  Official Afrikaans terminology guide. Defines the correct UI terms, code identifiers, action language, status messages, and terms to avoid. The source of truth for all user-facing language on the new site.

### Design

- The design reference is the Claude Design canvas "INK Site Design" (https://claude.ai/artifact/Jt2Mu13Qg9kRu3V2wrQXkr). The work list is the doc "INK: implementation worklist for Claude Code" (https://claude.ai/artifact/PWorLTjnD2w78s4BqCEs4w).
- [page-specs/](./page-specs/)
  Per-page build specs (data and behaviour).
- [rulings/](./rulings/)
  Owner rulings (`owner-rulings-2026-10.md`, `stage-2-rulings.md`).
- [design-deviations.md](./design-deviations.md)
  Deliberate deviations from the earlier design, with owner rulings.

### Content and copy

- [ui-copy-translations.md](./ui-copy-translations.md)
  Working translation document for the UI strings of the earlier mockup. Maps English placeholder copy to approved Afrikaans equivalents, page by page.
- [Biblioteek organisasie.md](./Biblioteek%20organisasie.md)
  Content structure planning for the Biblioteek section — archive depth, date browsing, pagination, and author filtering requirements.

### Plugin and infrastructure

- [plugin-transition-guide.md](./plugin-transition-guide.md)
  Survey of all 25 active and 8 inactive plugins on the staging site. Documents which plugins stay, which are replaced, and which are removed.
- [testing-and-quality-harness.md](./testing-and-quality-harness.md)
  Installation and configuration guide for the automated test + quality harness (AD-8 / NFR-9): toolchain install, the four PHP gates (Pest unit, PHPStan, PHPCS/WPCS, Deptrac), every config file explained, how agents run the suite in this folder, the CI pipeline, and the deferred integration/E2E (Story 18.8).

## Suggested document flow

The current documents roughly answer these questions:

1. What are we trying to solve?
   See [instructions.md](./instructions.md).
2. What exists today and what must not be lost?
   See [site-structure-audit.md](./site-structure-audit.md).
3. What are the viable implementation paths?
   See [implementation-options.md](./implementation-options.md).
4. How do we migrate existing data to the new structure?
   See [migration-plan.md](./migration-plan.md).
5. What is the correct Afrikaans term for every concept in the site?
   See [afrikaans-terms.md](./afrikaans-terms.md).
6. What does the design require, and what has the owner ruled?
  See the Claude Design canvas, [page-specs/](./page-specs/) and [rulings/](./rulings/).

## Next likely planning documents

As the planning process continues, useful follow-up documents will likely include:

- data model and content types
- membership and subscription workflow
- submission workflow
- community engagement strategy

## Maintenance note

Whenever a new planning markdown file is added to this folder, update this index so the README remains the canonical starting point.