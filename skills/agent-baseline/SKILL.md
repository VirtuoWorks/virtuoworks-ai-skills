---
name: agent-baseline
description: Install or update a baseline of always-on operating rules for coding agents in a project. Use to set up AGENTS.md, to add agent rules for Cursor, Claude Code, Codex, Antigravity, or another agent, to port Cursor rules to other agents, or to refresh an earlier install.
metadata:
  author: VirtuoWorks
---

# Agent baseline

Install a shared set of operating rules that every coding agent in the project loads in every session. The baseline is an `AGENTS.md` file plus three rule sets: agent behavior, plan constraints, and version pinning.

This skill’s `assets/` directory holds the only copy of the rule text. Install it for each agent in the file and format that the agent loads natively.

## Procedure

1. Read [installing](references/installing.md). It gives the steps for a first install, a merge into existing files, and an update of an earlier install.
2. Read [targets](references/targets.md) alongside it. It gives each agent’s detection signs, destination path, wrapper, and activation setting. It also gives a fallback for agents it does not list.
3. Follow the steps in [installing](references/installing.md) in order.
4. Read [customizing](references/customizing.md) when the user wants to drop a rule group, change the communication style, or port the project’s own Cursor rules.

## Boundaries

Never overwrite an existing instruction or rule file. Merge into it instead, show the diff, and keep the project’s own content. Ask before replacing a rule the project already defines differently.

Write only instruction and rule files. Do not write agent settings, MCP configuration, credentials, or ignore files.

Install the same rule text from `assets/` for every selected agent. In rules-directory mode, when you change one agent’s rule file, change the matching file of every other installed agent in the same edit.

## Verification

List every file you created or changed, with the agent it serves. Confirm that each file sits at the path in [targets](references/targets.md) and carries the always-on setting for its agent. Then run the update procedure once and confirm that it proposes no change. Report any agent whose format you could not confirm.
