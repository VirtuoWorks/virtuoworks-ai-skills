---
name: ux-writing
description: Write, audit, and fix user-facing interface copy in English and French, in a casual or professional register. Use for buttons, labels, errors, empty states, confirmations, notifications, onboarding, and locale files, to remove robotic AI phrasing and literal translations and to correct typography.
metadata:
  author: VirtuoWorks
---

# UX writing

Write interface copy that sounds like a person who knows the product and respects the reader. This skill has three commands. Pick the one the request names, or infer it from the request.

| Command | Use it to | Changes files |
| --- | --- | --- |
| `write` | Draft new copy from a brief, a screen, or a feature description. | Only the strings requested |
| `audit` | Review existing strings and report what is wrong, with a proposed rewrite. | Never |
| `fix` | Rewrite existing strings, apply typography fixes, and report what changed. | Yes |

Typical requests read like “audit src/locales”, “fix the checkout errors”, or “write the empty state for saved searches”.

## Set the frame first

Settle these four points before writing a word. Read them from the brief, the existing copy, or the project’s own style guide. Ask the user when a point cannot be inferred.

1. **Language and locale.** English, French (France), or both. Treat each language as its own text, never as a translation of the other.
2. **Register.** Casual or professional. In French, casual means “tu” and professional means “vous”. Never mix them in one product.
3. **Audience.** Who reads the screen, what they know, and what state they are in.
4. **Surface.** The component the string lives in: a button, an error, an empty state, an e-mail. Each one follows its own pattern.

A project style guide or glossary wins over this skill when the two disagree. Report the disagreement.

## References

Read the references that the task needs.

- [Voice](references/voice.md) covers the two registers, the AI-cadence patterns to remove, sentence rules, model leakage, and facts.
- [Interface patterns](references/patterns.md) covers each component: buttons, labels, errors, empty states, confirmations, success, status, notifications, permissions, and legal text.
- [English](references/english.md) covers idiomatic English, capitalization, contractions, punctuation, and numbers.
- [French](references/french.md) covers France French, tu and vous, calques, typography, amounts, and inclusive phrasing.
- [Audit](references/audit.md) gives the read-only review procedure and the report format.
- [Fix](references/fix.md) gives the rewrite procedure and what must never change.

## Copy checker

The [checker script](scripts/copy-check.php) needs PHP 8.2 or later and no dependencies. It finds the mechanical faults that a reader misses: French spacing, straight quotes and apostrophes, three dots, doubled spaces, dashes used as pauses, shouting, mixed tu and vous, instructions that put the purpose before the action, and phrases that signal filler, vague errors, or calques.

```sh
php <skill-dir>/scripts/copy-check.php --help
php <skill-dir>/scripts/copy-check.php --format=json src/locales
php <skill-dir>/scripts/copy-check.php --fix src/locales/fr.json
```

It reads JSON locale files, PO and POT catalogues, and text files with one string per line. It skips placeholders, ICU blocks, markup, and URLs. Its `--fix` option applies typography fixes only. Wording is your job, guided by the references.

The checker cannot judge tone, cadence, clarity, or whether a sentence is a calque. Its silence does not mean the copy is good.

## Boundaries

- Keep keys, placeholders, plural and ICU forms, markup, and links exactly as they are.
- Keep every fact: numbers, limits, prices and their tax basis, dates, legal and privacy statements, safety warnings, and game or business rules.
- Never invent a feature, a figure, a testimonial, or a promise.
- In legal, privacy, pricing, and contract text, correct spelling, agreement, and typography only. Flag anything else for a human.
- During an audit, change nothing.

## Verification

Run the checker on every file you changed and report what it still finds. List the strings you rewrote, the terms you settled in the glossary, and the strings you left for human review with the reason.
