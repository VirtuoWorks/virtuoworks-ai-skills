# agent-baseline

Install a shared set of operating rules that every coding agent in a project loads on each session. The baseline is an `AGENTS.md` file and three rule sets: agent behavior, plan constraints, and version pinning.

The skill writes each rule set in the file and format that each agent loads, so one source serves them all. It covers Cursor, Claude Code, Codex, Antigravity, GitHub Copilot, Devin Desktop, Cline, and Gemini CLI. Any other agent receives the rules inside `AGENTS.md`.

## Install

```sh
npx skills add VirtuoWorks/virtuoworks-ai-skills --skill agent-baseline
```

The [repository README](../../README.md#use-a-skill-in-your-agent) explains how to install for a specific agent and how to call the skill.

## Examples

- `Set up AGENTS.md and agent rules for this project. We use Cursor and Claude Code.`
- `Port our Cursor rules so that Codex and Antigravity follow them too.`
- `Update the baseline we installed earlier and keep our project learnings.`

The skill never overwrites an existing instruction file. It merges the rules, shows you the diff, and keeps your project’s own content.

## Contents

| Path | What it holds |
| --- | --- |
| [SKILL.md](SKILL.md) | The entry point the agent reads first. |
| [references/installing.md](references/installing.md) | First install, merging into existing files, and updates. |
| [references/targets.md](references/targets.md) | The file, format, and always-on setting of each agent. |
| [references/customizing.md](references/customizing.md) | Removing a rule group, changing the communication style, and porting your own Cursor rules. |
| [assets/](assets/) | The rule text the skill installs. |
