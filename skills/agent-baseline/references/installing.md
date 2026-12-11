# Installing the baseline

The skill’s `assets/` directory holds the `AGENTS.md` template and the rule text to install. Paths below that start with `assets/` are relative to the skill directory. Every other path is relative to the project root.

| Asset | Content |
| --- | --- |
| `assets/AGENTS.template.md` | The baseline `AGENTS.md`, with an empty “Project context” section. |
| `assets/rules/agent-behavior.md` | Tool use, exploration, modes, communication style, session closure. |
| `assets/rules/plan-constraints.md` | Universal and conditional constraints for every plan. |
| `assets/rules/version-pinning.md` | No `latest` and no unversioned dependency or image. |
| `assets/tool-rules/cursor.md` | Cursor tool and mode names, for Cursor only. |

Each rule asset starts with frontmatter that holds one key, `description`. Do not copy this frontmatter. Replace it with the target agent’s wrapper, as [targets](targets.md) describes. The rule body runs from the asset’s first heading to its end.

## 1. Inspect the project

Find the project root, which is normally the Git root. List the instruction and rule files that already exist. The **Detect** field of each section in [targets](targets.md) names the files and directories to look for.

Tell the user which agents you detected. Ask which other agents to install for. Install only for the agents you detected or the user requested.

Look for an earlier install before going further. `agent-baseline` markers in `AGENTS.md` mean an inline install. Rule files named after the three rule sets in an agent’s rules directory mean a rules-directory install. When you find either, follow “Updating an earlier install” below instead of steps 2 to 5.

## 2. Choose where the rule sets go

Give every selected agent the three rule sets exactly once.

- **Rules-directory mode.** Use it when [targets](targets.md) gives a rules directory for every selected agent. Write one rule file per rule set and per agent. Do not add the rule sets to `AGENTS.md`.
- **Inline mode.** Use it when at least one selected agent has no rules directory, or has no section in [targets](targets.md). Add the three rule sets to `AGENTS.md`, as step 3 describes. Write no rule files for agents that read `AGENTS.md`, because they would load the rules twice.

In inline mode, an agent that does not read `AGENTS.md` still needs the rules. Add a pointer to `AGENTS.md` in that agent’s own instruction file, as the **Pointer** field of its section in [targets](targets.md) describes.

## 3. Install AGENTS.md

When the project has no `AGENTS.md`, copy `assets/AGENTS.template.md` to `AGENTS.md`.

When the project has an `AGENTS.md`, merge instead:

1. Match sections by title and ignore the section numbers. “Project context” in the project matches “11. Project context” in the template.
2. Keep every section the project wrote, with its heading and text unchanged. That includes “Project context” and “Project Learnings”.
3. Add the baseline sections that the file lacks. Copy their headings, their numbers, and the horizontal rules between them from the template. Put sections 0 to 10 before the project’s “Project context” section. Keep the project’s own introduction instead of the template’s.
   When the file has no “Project context” or “Project Learnings” section, add the template’s.
4. Where the project’s text and the baseline disagree, keep the project’s text and list the disagreement for the user.
5. Show the diff before writing.

In inline mode, add the three rule sets to `AGENTS.md` between markers. Put them directly before the “Project context” heading, or at the end of the file when there is no such heading. Use the order `agent-behavior`, `plan-constraints`, `version-pinning`, with one blank line between blocks.

Transform the rule body in two ways before you put it in its block. Demote every heading by one level, so that the title becomes a second-level heading. Remove each horizontal rule together with the blank line after it.

```markdown
<!-- agent-baseline:version-pinning:start -->
## Version Pinning
...
<!-- agent-baseline:version-pinning:end -->
```

Put each marker on its own line, directly above and below the block. Leave one blank line between the last end marker and the heading that follows.

## 4. Install rule files

Skip this step in inline mode, except for the tool rule described at the end of the step.

For each selected agent that has a rules directory, write the three rule sets to the path in [targets](targets.md). Name each file after its rule set, such as `version-pinning`, with the extension the agent requires. Replace the asset frontmatter with the agent’s always-on wrapper. Copy the body unchanged.

When a file of that name exists and differs, show the diff and ask before replacing it.

A tool rule extends one agent only. It is the single exception to “skip this step in inline mode”. When Cursor is selected, write `assets/tool-rules/cursor.md` to `.cursor/rules/agent-baseline-cursor.mdc` with the always-on wrapper, in both modes.

## 5. Connect agents that need a pointer

Some agents load `AGENTS.md` only under conditions, or not at all. The **Pointer** field of their section in [targets](targets.md) gives the line to add to the agent’s own instruction file. Add the pointer once. Keep the rest of that file as the project wrote it.

## 6. Fill the project context

Fill the “Project context” section of `AGENTS.md` from evidence in the repository:

- Read manifests and lockfiles for the language, framework, and package manager.
- Read the manifest scripts, the task runner, and the CI workflows for the install, build, test, lint, and typecheck commands.
- Read the directory layout for source, tests, and generated or vendored code.

Write only what a file in the repository confirms. Leave `TODO` for the rest. List those entries for the user. Delete a line or subsection only when it cannot apply to the project, such as “Typecheck” for a language without a type checker. Otherwise leave `TODO`.

Fill only `TODO` entries. When the project wrote its own “Project context” section, leave it unchanged. Offer the template’s missing subsections to the user.

## 7. Check sizes

Compare each installed file with the limits in [targets](targets.md). When a file exceeds a hard limit, tell the user and propose which conditional rule groups to drop, as [customizing](customizing.md) describes. When a file exceeds an advisory limit, report it and change nothing. Do not truncate a rule set silently.

## Updating an earlier install

Identify the agents of an earlier install by the rule files and pointers that are present. Tell the user which ones you found and ask whether to add others.

1. In inline mode, build each block from the current asset as step 3 describes. Replace the text between each pair of markers when it differs. Leave everything outside the markers alone.
2. In rules-directory mode, build each rule file from the current asset as step 4 describes. When an installed file differs, show the diff and replace the file if the user agrees.
3. Update the Cursor tool rule like a rule file, in both modes.
4. Compare the baseline sections of `AGENTS.md` with the template. Propose the changes as a diff. Never touch “Project context” or “Project Learnings”.
5. Check that each pointer from step 5 is still in place.

When nothing differs, change nothing and say so.

When the project edited a rule on purpose, keep the edit and tell the user that the file now differs from the baseline.

## What not to write

Do not write agent settings, permission files, MCP configuration, credentials, or ignore files. Do not create instruction files for agents the user did not select. Do not use symbolic links unless the user asks, because they break on some platforms and in some archives.
