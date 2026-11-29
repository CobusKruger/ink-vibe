---
name: issue-notes
description: Take-notes-only mode for collecting a list of issues over several messages. Use when the user says they will report issues/bugs/changes one at a time and that you must not investigate or change anything until they say they are done (e.g. "I'm going to list issues", "just note them down", "don't investigate yet"). Ends with a hand-off prompt when the user says they are done.
---

# Issue notes

## Phase 1: collecting (until the user says they are done)

- **Do not** investigate, read code, search, run tools, or edit anything. Notes only.
- After each user message, reply with the **full current numbered list**, grouped under headings if the user has named a context (e.g. a tab or page). Keep each item to the user's meaning, tightened, in their terms (keep Afrikaans labels verbatim).
- Handle edits to the list:
  - "Scratch that" / correction: update the item in place, don't keep the old wording or add an "update" entry.
  - "Just note that..." / extra detail: merge into the existing item.
  - A context switch ("the next few relate to X"): start a new group; show it as "(none yet)" until items arrive.
- If an item asks for something that would need investigation (e.g. "if it's config-driven, write a script"), note it and add a one-line reminder that it is deferred until the user is done. Don't repeat the reminder on later turns.
- Where an item depends on something to be located later (older design version, a file, etc.), note that as a to-do inside the item.
- Don't ask clarifying questions in this phase. Collect doubts and list them under "Open questions" at the end.
- End each reply with "Ready for the next one." Keep replies short.

## Phase 2: user says they are done

Act on what they ask for next. Typical requests:

- **Discuss/investigate:** work through the list, starting with investigation.
- **Hand-off prompt for another agent:** write one self-contained prompt, in a code block, containing:
  1. Context: project, the page/area, where code lives, and the project's CLAUDE.md rules the agent must follow (where changes go, design source of truth, copy language).
  2. The final numbered issue list, grouped, with every detail the user gave (verbatim labels, prices, references to existing components to match).
  3. Explicit deferred items (investigate first, then decide), plus open questions.
  4. Working instructions: investigate before changing, reuse shared components (e.g. one crop UI used for several images), report what was changed and what was not verified.
  Do not include anything the user didn't say; flag guesses as open questions.
