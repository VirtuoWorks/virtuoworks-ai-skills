# ux-writing

Write, review, and rewrite the text people read in an application: buttons, labels, errors, empty states, confirmations, notifications, and locale files. The skill works in English and in France French, in a casual or a professional register.

It removes robotic AI phrasing and literal translations, keeps every fact and placeholder, and corrects typography.

## Install

```sh
npx skills add VirtuoWorks/virtuoworks-ai-skills --skill ux-writing
```

The [repository README](../../README.md#use-a-skill-in-your-agent) explains how to install for a specific agent and how to use the skill.

## Commands

| Command | What it does | Changes files |
| --- | --- | --- |
| `write` | Drafts new copy from a brief, a screen, or a feature description. | Only the strings requested |
| `audit` | Reviews existing strings and reports each problem with a severity and a proposed rewrite. | Never |
| `fix` | Rewrites existing strings, applies typography fixes, and reports what changed. | Yes |

Name the command at the start of your request:

- `audit src/locales and report what reads like machine copy.`
- `fix the French checkout errors. The app uses vous.`
- `write the empty state for saved searches, casual tone, English and French.`

The agent settles four points before it writes anything: the language, the register, the audience, and the component. In French, casual copy uses “tu” and professional copy uses “vous”. A project style guide wins over the skill when they disagree.

## Copy checker

The checker finds mechanical faults: French spacing, straight quotes, three dots instead of an ellipsis, dashes used as pauses, text in capitals, mixed “tu” and “vous”, instructions that put the purpose before the action, sentences over 25 words in English or 30 in French, English semicolons, and known filler phrases and calques. It reads JSON locale files, PO and POT catalogues, and text files with one string per line.

It needs PHP 8.2 or later and nothing else. Its `--fix` option corrects typography only. The agent handles tone and clarity.

```sh
php .agents/skills/ux-writing/scripts/copy-check.php --help
```

This command uses the Codex project path. Replace `.agents/skills/` with your agent’s skills directory.

## Contents

| Path | What it holds |
| --- | --- |
| [SKILL.md](SKILL.md) | The entry point the agent reads first. |
| [references/voice.md](references/voice.md) | The two registers and the AI-cadence patterns to remove. |
| [references/patterns.md](references/patterns.md) | Guidance for each kind of component. |
| [references/english.md](references/english.md) | English capitalization, contractions, punctuation, and plain words. |
| [references/french.md](references/french.md) | “Tu” and “vous”, calques, typography, amounts, and inclusive phrasing. |
| [references/audit.md](references/audit.md) | The review procedure and the report format. |
| [references/fix.md](references/fix.md) | The rewrite procedure and what must never change. |
| [scripts/](scripts/) | The copy checker. |
