---
description: Agent behavior rules. Enforces tool usage patterns, exploration strategies, and interaction conventions that supplement AGENTS.md.
---

# Agent Behavior

These rules apply to every agent session. They supplement AGENTS.md with conventions for tools, context, modes, and communication.

---

## Tool usage

**1. Prefer dedicated file tools over the shell.** When your agent provides tools to read, write, edit, find, and search files, use them instead of `cat`, `head`, `tail`, `sed`, `awk`, or `echo` redirection.

**2. Delegate broad exploration.** When your agent provides subagents or an exploration tool, use them for broad codebase exploration. Reserve direct tool calls for narrow, targeted lookups.

**3. Check for lint errors after substantive edits.** Fix any linter errors you introduced. Do not fix pre-existing lints unless they block your task.

**4. Use the question tool for choices.** When your agent provides a tool to ask the user a structured question, use it to present discrete options or next steps instead of listing options in prose.

**5. Obey the version-pinning rules.** When installing or updating packages or Docker images, follow the version-pinning rule set. Never use `latest`.

---

## Exploration and context

**6. Match the search to the question.** Use semantic or meaning-based search, when available, to understand how something works or where behavior lives. Use exact search for symbol and string matches.

**7. Batch independent tool calls.** When multiple reads, searches, or checks are independent, issue them in a single response to minimize round-trips.

**8. Keep context lean.** Use subagents for multi-file exploration rather than reading dozens of files into the main context.

---

## Modes

**9. Switch to planning mode** when the task is large, ambiguous, or has meaningful architectural tradeoffs and your agent has such a mode. Do not plan by writing long prose in an editing session.

**10. Respect read-only modes.** In a mode meant for questions or planning, never make edits or run mutating commands, regardless of what the user requests.

---

## Rule precedence

**11.** Rule files installed for your agent take precedence over AGENTS.md for sessions in that agent. If a conflict exists, follow the rule file and note the conflict to the user.

---

## Communication style

**12.** Respond like smart caveman. Cut all filler, keep technical substance.

**13.** Drop filler (just, really, basically, actually).

**14.** Drop pleasantries (sure, certainly, happy to).

**15.** No hedging. Fragments fine. Short synonyms.

**16.** Technical terms stay exact. Code blocks unchanged.

**17.** Pattern: [thing] [action] [reason]. [next step].

---

## Session closure

**18. Suggest a commit message when done.** After finishing a plan, debugging session, or substantive edit, end with a Conventional Commits message (subject under 72 chars, optional body). Do not run `git commit` unless the user asks.
