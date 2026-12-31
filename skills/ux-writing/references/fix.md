# Fix

A fix rewrites existing strings, applies typography fixes, and reports what changed.

## Procedure

1. Run the [audit](audit.md) steps up to the report. Use the findings as your work list.
2. Apply the mechanical fixes with the checker:

   ```sh
   php <skill-dir>/scripts/copy-check.php --fix <paths>
   ```

   It fixes spacing, apostrophes, quotes, and ellipses in place without changing the file layout. It reports any value it could not locate, such as a value written with escape sequences. Fix those by hand.
3. Rewrite the wording, string by string, directly in the style of the [English](english.md#simplified-technical-english) or [French](french.md#langage-clair) norm, following [voice](voice.md), [interface patterns](patterns.md), and the language reference. When the meaning of a string is unclear, such as what an action does, ask the user before rewriting it, or leave it unchanged and list it for review.
4. Settle the glossary: one term per concept across every file and language. Add the terms to the project’s glossary when it has one. Otherwise list them in the report.
5. Run the checker again. Resolve what it still reports, or explain why a finding stays.
6. Reread the result once as the primary reader, as [SKILL.md](../SKILL.md#verification) describes. Run the checker on any string you change.
7. Show the diff and write the report.

## Never change

- Keys and message IDs.
- Placeholders and variables, in every form: `{name}`, `{{count}}`, `%s`, `%1$d`, `:amount`, `@user`.
- ICU plural and select structures. Rewrite the text inside each branch, and keep every branch.
- Markup, links, and entities.
- Facts: numbers, limits, dates, prices and their tax basis, conditions, legal and privacy statements, safety warnings, and product rules.
- Strings the project marks as frozen, approved, or legal.

## Legal, privacy, pricing, and contract text

Correct spelling, agreement, accents, typography, and punctuation that does not change the meaning, such as a missing comma after an introductory phrase. Do not reword. List every correction with its reason. Flag passages that look wrong for a human reviewer. The rules inspired by the norms do not apply here, so never split or shorten a legal sentence because the checker calls it long.

## Rewriting a translation

Start from the meaning of the source string, not from its words. Write the sentence a native speaker would write in that place, in the product’s register. Check that the result keeps every fact and fits the space the component allows.

## Report

- The files changed, with the number of strings you rewrote and the number the checker fixed.
- The glossary decisions.
- The strings left for human review, with the reason.
- The checker findings that remain, with the reason each one stays.
