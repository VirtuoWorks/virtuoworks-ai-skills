# VirtuoWorks AI skills

[![Skills on skills.sh](https://skills.sh/b/virtuoworks/virtuoworks-ai-skills)](https://skills.sh/virtuoworks/virtuoworks-ai-skills)
[![Codacy code quality](https://app.codacy.com/project/badge/Grade/d773846add594697aafe319b70fc4cde)](https://app.codacy.com/gh/VirtuoWorks/virtuoworks-ai-skills/dashboard)
[![Codacy code coverage](https://app.codacy.com/project/badge/Coverage/d773846add594697aafe319b70fc4cde)](https://app.codacy.com/gh/VirtuoWorks/virtuoworks-ai-skills/coverage)

Open-source agent skills from VirtuoWorks. Each skill is a directory under `skills/` that you install on its own.

## Skills

| Skill | What it does |
| --- | --- |
| [`agent-baseline`](skills/agent-baseline/SKILL.md) | Install always-on operating rules for Cursor, Claude Code, Codex, Antigravity, and other coding agents. |
| [`ux-writing`](skills/ux-writing/SKILL.md) | Write, audit, and fix interface copy in English and French, in a casual or professional register. |
| [`drupal-sdc`](skills/drupal-sdc/SKILL.md) | Scaffold, migrate, and audit Drupal Single-Directory Components. |

## Install

With Node.js 22.20 or later, run the following from your project root and select your agent when prompted. Replace `drupal-sdc` with the skill you want.

```sh
npx skills add VirtuoWorks/virtuoworks-ai-skills --skill drupal-sdc
```

Add `-g` to make the skill available across your projects.

```sh
npx skills add VirtuoWorks/virtuoworks-ai-skills --skill drupal-sdc -g
```

Pass `--agent codex` to select Codex directly. Leave out `--skill` to choose from the list of skills.

### Moving from `drupal-sdc-skill`

This repository was named `drupal-sdc-skill` and held one skill of the same name. The skill is now called `drupal-sdc`. Remove the old skill from your agent's skills directory, install `drupal-sdc` with the command above, and call it as `$drupal-sdc`.

## agent-baseline

An agent skill that installs a shared baseline of operating rules in a project. The baseline is an `AGENTS.md` file and three rule sets: agent behavior, plan constraints, and version pinning. The skill writes each rule set in the format your agent loads on every session, so one source serves all of them.

It covers Cursor, Claude Code, Codex, Antigravity, GitHub Copilot, Devin Desktop, Cline, and Gemini CLI. Any other agent receives the rules inside `AGENTS.md`.

- `$agent-baseline Set up AGENTS.md and agent rules for this project. We use Cursor and Claude Code.`
- `$agent-baseline Port our Cursor rules so that Codex and Antigravity follow them too.`
- `$agent-baseline Update the baseline we installed earlier and keep our project learnings.`

Read [SKILL.md](skills/agent-baseline/SKILL.md) for the entry point. The references cover [installing and updating](skills/agent-baseline/references/installing.md), [the file format of each agent](skills/agent-baseline/references/targets.md), and [customizing the rules](skills/agent-baseline/references/customizing.md).

The skill never overwrites an existing instruction file. It merges, shows the diff, and keeps your project's own content.

## ux-writing

An agent skill for interface copy: buttons, labels, errors, empty states, confirmations, notifications, and locale files. It writes in English and in France French, in a casual or a professional register. It removes robotic AI phrasing and literal translations, keeps every fact and placeholder, and corrects typography.

The skill has three commands. `write` drafts new copy, `audit` reports findings without changing anything, and `fix` rewrites the strings.

- `$ux-writing audit src/locales and report what reads like machine copy.`
- `$ux-writing fix the French checkout errors. The app uses vous.`
- `$ux-writing write the empty state for saved searches, casual tone, English and French.`

Read [SKILL.md](skills/ux-writing/SKILL.md) for the entry point. The references cover [voice](skills/ux-writing/references/voice.md), [interface patterns](skills/ux-writing/references/patterns.md), [English](skills/ux-writing/references/english.md), [French](skills/ux-writing/references/french.md), [audits](skills/ux-writing/references/audit.md), and [fixes](skills/ux-writing/references/fix.md).

Its copy checker needs PHP 8.2+ and no dependencies. It reads JSON locale files, PO and POT catalogues, and text files.

```sh
php .agents/skills/ux-writing/scripts/copy-check.php --help
```

## drupal-sdc

An agent skill for building and reviewing Drupal Single-Directory Components. Its PHP scaffolder generates typed component starters for Drupal 10.3+. The skill also covers legacy theme migration, duplicate detection, and Drupal version differences.

- `$drupal-sdc Scaffold a teaser card in my theme for Drupal 10.3 using our Sass build.`
- `$drupal-sdc Migrate the article teaser to an SDC and preserve field rendering, caching, and behavior.`
- `$drupal-sdc Audit the custom theme for duplicate components and redundant asset attachments.`

Read [SKILL.md](skills/drupal-sdc/SKILL.md) for the entry point. The references cover [authoring and scaffolding](skills/drupal-sdc/references/authoring.md), [legacy migration](skills/drupal-sdc/references/migration.md), and [audits and architecture](skills/drupal-sdc/references/auditing.md).

For a project install in Codex, run the scaffolder from your Drupal project with PHP 8.2+.

```sh
php .agents/skills/drupal-sdc/scripts/scaffold.php --help
```

For a global install in Codex, use `~/.agents/skills/drupal-sdc/scripts/scaffold.php` as the script path.

Use `--with-unit-test` to include a PHPUnit test for the generated component's metadata and Twig.

## Contribute

Read [CONTRIBUTING.md](CONTRIBUTING.md) to add or change a skill. It covers the repository layout, the Git hooks, the commit rules, and the 100% coverage requirement. [AGENTS.md](AGENTS.md) gives the same rules to AI agents.

This repository is public. Never commit secrets, client names, internal hostnames, or real project data. [SECURITY.md](SECURITY.md) lists what to keep out, how to report a vulnerability, and what to do if a secret was committed.

## License

[MIT](LICENSE)
