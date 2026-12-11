# Customizing the baseline

Apply a customization to the source the project keeps, then to every agent’s copy. In inline mode that source is `AGENTS.md`. In rules-directory mode each agent has a rule file, and all of them must change together.

Record each customization in the “Project Learnings” section of `AGENTS.md`, in one line. A later update then keeps the change instead of restoring the baseline.

## Dropping conditional plan constraints

`plan-constraints` has 11 universal constraints and 26 conditional ones. A conditional constraint applies only when its condition is true, so an unused one costs context and nothing else. Drop a group when the project will never meet its condition, or when a file exceeds a size limit.

| Group | Constraints | Drop when |
| --- | --- | --- |
| Governance | 12–13 | Never. |
| Testing | 14–18 | The project has no automated tests and will not add any. |
| Security & Authorization | 19–21 | The project has no users, roles, or tenants. |
| Internationalization | 22–23 | The project has one locale and no translation system. |
| API & Schema | 24–25 | The project exposes no API and generates no client types. |
| Code Quality | 26–28 | The project has no linter, type checker, or formatter. |
| UX Conventions | 29–31 | The project has no user interface. |
| Documentation | 32–33 | Never. |
| Infrastructure | 34–36 | The project has no database, container, or dependency. |
| Framework & Library Documentation | 37 | Never. |

Remove a whole group, heading included. Keep the numbers of the remaining constraints unchanged, because other rules and earlier plans refer to them.

## Changing the communication style

`agent-behavior` rules 12 to 17 ask for a terse, fragment-based style. To use the plainer style of `AGENTS.md` section 7 alone, remove the “Communication style” section from `agent-behavior`. To use another style, replace those rules and keep the section heading.

## Dropping the commit message suggestion

Remove the “Session closure” section from `agent-behavior` when the project does not want a suggested commit message at the end of a task.

## Relaxing version pinning

Do not remove the rule against `latest`. When the project pins by digest or uses a version range on purpose, say so in the “Conventions specific to this repo” part of `AGENTS.md`. The rule set already tells the agent to follow the project’s existing pinning convention.

## Porting the project’s own Cursor rules

A project may already have rules in `.cursor/rules/`. Port them so that other agents obey them too.

1. Read each `.mdc` file and classify it by its frontmatter, as the table below shows.
2. Move Cursor-specific tool or mode names into a Cursor-only note. Keep the rest tool-neutral.
3. Write the rule for each selected agent with the equivalent activation from [targets](targets.md).
4. Leave the original `.mdc` file in place, with its body updated to the tool-neutral text.

| Cursor frontmatter | Meaning | Port as |
| --- | --- | --- |
| `alwaysApply: true` | Loaded in every session. | The agent’s always-on setting, or a marked section of `AGENTS.md`. |
| `alwaysApply: false` with `globs` | Loaded for matching files. | The agent’s path filter. Without one, a section of `AGENTS.md` headed by the paths it covers. |
| `alwaysApply: false` with `description` only | Loaded when the agent judges it relevant. | The agent’s on-demand setting. Without one, always-on with a first line that says when the rule applies. |
| `alwaysApply: false` with neither | Loaded only when the user mentions it. | The agent’s manual setting. Without one, do not port it and tell the user. |

Tell the user about every rule whose activation changed in the port.
