---
description: Cursor tool and mode names for the agent behavior rules.
---

# Cursor Tools and Modes

These notes name the Cursor tools and modes that the agent behavior rules refer to in general terms.

- **File operations:** use Read, Write, StrReplace, Glob, Grep, and Delete.
- **Search:** use Grep for exact matches and SemanticSearch for meaning-based lookups. The built-in Grep respects Cursor's file restrictions. Fall back to `rg` in the shell only when Grep cannot express the query.
- **Exploration:** use Task with `subagent_type="explore"` for broad codebase exploration.
- **Lint:** run ReadLints after substantive edits.
- **Choices:** use AskQuestion to present discrete options.
- **Modes:** switch to Plan mode for large or ambiguous tasks. In Ask mode, make no edits and run no mutating commands.
