# VirtuoWorks AI skills

[![Skills on skills.sh](https://skills.sh/b/virtuoworks/virtuoworks-ai-skills)](https://skills.sh/virtuoworks/virtuoworks-ai-skills)
[![Codacy code quality](https://app.codacy.com/project/badge/Grade/d773846add594697aafe319b70fc4cde)](https://app.codacy.com/gh/VirtuoWorks/virtuoworks-ai-skills/dashboard)
[![Codacy code coverage](https://app.codacy.com/project/badge/Coverage/d773846add594697aafe319b70fc4cde)](https://app.codacy.com/gh/VirtuoWorks/virtuoworks-ai-skills/coverage)

Open-source agent skills from VirtuoWorks. Each skill is installed in its own directory under `skills/`.

## Skills

| Skill | What it does |
| --- | --- |
| [`agent-baseline`](skills/agent-baseline/README.md) | Install always-on operating rules for Cursor, Claude Code, Codex, Antigravity, and other coding agents. |
| [`bitbucket-pr-images`](skills/bitbucket-pr-images/README.md) | Upload local screenshots and embed them inline in Bitbucket Cloud pull requests with `twg`. |
| [`brand-identity`](skills/brand-identity/README.md) | Choose a name, design a visual identity, or run both with independent reviews. |
| [`ux-writing`](skills/ux-writing/README.md) | Write, audit, and fix interface copy in English and French, in a casual or professional register, with rules inspired by ASD-STE100 and NF ISO 24495-1. |
| [`drupal-sdc`](skills/drupal-sdc/README.md) | Scaffold, migrate, and audit Drupal Single-Directory Components. |

## Use a skill in your agent

Install a skill from your project root with Node.js 22.20 or later. Replace `ux-writing` with the skill you want. Leave out `--skill` to pick from the list.

| Agent | Install | Installed in | Use the skill |
| --- | --- | --- | --- |
| Claude Code | `npx skills add VirtuoWorks/virtuoworks-ai-skills --skill ux-writing --agent claude-code` | `.claude/skills/`, or `~/.claude/skills/` with `-g` | Claude loads it when your request matches its description. Type `/ux-writing` and your request to use the skill. Run `/reload-skills` if it does not appear. |
| Codex | `npx skills add VirtuoWorks/virtuoworks-ai-skills --skill ux-writing --agent codex` | `.agents/skills/`, or `~/.agents/skills/` with `-g` | Codex loads it when your request matches its description. Type `$ux-writing` and your request to use the skill, or pick it from `/skills`. Restart Codex if it does not appear. |
| Cursor | `npx skills add VirtuoWorks/virtuoworks-ai-skills --skill ux-writing --agent cursor` | `.agents/skills/`, or `~/.cursor/skills/` with `-g` | Cursor loads it when your request matches its description. Type `/` in the agent chat and choose the skill to use it. |
| Other agents | `npx skills add VirtuoWorks/virtuoworks-ai-skills --skill ux-writing`, then choose your agent when prompted | The skills directory of the agent you choose | Describe the task in your own words. Agents that support skills load the one that matches. Your agent’s documentation explains how to use a skill directly. |

Add `-g` to install a skill for all your projects instead of the current one. Add `-y` to skip the confirmation prompts. The [`skills` CLI documentation](https://github.com/vercel-labs/skills/blob/main/docs/agents.md) lists every supported agent and its directories.

Run a skill’s scripts from the directory where the skill is installed. The commands in each skill’s README use the Codex project path, `.agents/skills/`. Replace it with your agent’s skills directory.

## About each skill

Each skill has its own README with examples, requirements, and the list of its files.

- [agent-baseline](skills/agent-baseline/README.md) installs `AGENTS.md` and always-on rules for Cursor, Claude Code, Codex, Antigravity, and other agents. It merges with your existing files and never overwrites them.
- [bitbucket-pr-images](skills/bitbucket-pr-images/README.md) uploads local screenshots to Bitbucket Repository Downloads and embeds them inline in Bitbucket Cloud pull requests or comments. It needs Atlassian’s `twg` CLI and a Standard or Premium Bitbucket Cloud plan.
- [brand-identity](skills/brand-identity/README.md) interviews the user, screens names and tests visual directions. Its review and delivery tools need PHP 8.2 or later.
- [ux-writing](skills/ux-writing/README.md) has three commands: `write`, `audit`, and `fix`. Its copy checker needs PHP 8.2 or later.
- [drupal-sdc](skills/drupal-sdc/README.md) scaffolds typed components for Drupal 10.3 and later. Its scaffolder needs PHP 8.2 or later.

## Contribute

Read [CONTRIBUTING.md](CONTRIBUTING.md) to add or change a skill. It covers the repository layout, the Git hooks, the commit rules, and the 100% coverage requirement. [AGENTS.md](AGENTS.md) gives the same rules to AI agents.

This repository is public. Never commit secrets, client names, internal hostnames, or real project data. [SECURITY.md](SECURITY.md) lists what to keep out, how to report a vulnerability, and what to do if a secret was committed.

## License

[MIT](LICENSE)
