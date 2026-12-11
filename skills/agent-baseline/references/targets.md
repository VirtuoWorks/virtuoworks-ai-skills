# Targets

Each section describes one agent: how to detect it, whether it reads `AGENTS.md`, where its rule files go, and how to mark a rule as always applied. Each fact matches the agent’s official documentation on the date in the section’s **Checked** field. Agents change these conventions often. When a project’s agent behaves differently, read the page in the section’s **Source** field again and follow it.

In the wrappers below, `<description>` is the `description` value from the asset’s frontmatter. `<rule body>` is the asset from its first heading to its end, without the frontmatter and the blank line after it.

An existing `AGENTS.md` does not identify an agent. Create an agent’s rules directory when it does not exist yet.

## Cursor

- **Detect:** `.cursor/` directory, or `.cursorrules` file.
- **AGENTS.md:** read natively, in the project root and in subdirectories. The more specific file wins.
- **Rule files:** `.cursor/rules/<rule>.mdc`. The `.mdc` extension is required.
- **Always-on wrapper:**

  ```markdown
  ---
  description: <description>
  alwaysApply: true
  ---

  <rule body>
  ```

- **Tool rule:** also write `assets/tool-rules/cursor.md` to `.cursor/rules/agent-baseline-cursor.mdc` with the same wrapper, in both modes.
- **Other activations:** `alwaysApply: false` with `globs` for matching files, with `description` alone for on-demand use, or with neither for manual use.
- **Pointer:** none needed.
- **Limits:** the documentation advises keeping each rule under 500 lines.
- **Avoid:** `.cursorrules`. The current documentation no longer describes it. Leave an existing one alone and tell the user.
- **Source:** <https://cursor.com/docs/context/rules>
- **Checked:** 2026-12-10

## Claude Code

- **Detect:** `CLAUDE.md`, `.claude/CLAUDE.md`, or `.claude/` directory.
- **AGENTS.md:** read natively in recent versions, but by default only when the project has no `CLAUDE.md`. Some sessions cannot read it. Use the pointer in every case.
- **Rule files:** `.claude/rules/<rule>.md`.
- **Always-on wrapper:** no frontmatter. Write the rule body alone. A rule without a `paths` key loads in every session.
- **Other activations:** a `paths` key with glob patterns loads the rule for matching files. On-demand and manual activation are not available for rules.
- **Pointer:** a line that reads `@AGENTS.md` in `CLAUDE.md`. Create `CLAUDE.md` with that single line when the project has none. The import does not make the agent read `AGENTS.md` twice.
- **Limits:** the documentation advises keeping each instruction file under 200 lines.
- **Source:** <https://code.claude.com/docs/en/memory>
- **Checked:** 2026-12-10

## Codex

- **Detect:** `.codex/` directory, or `AGENTS.override.md` file.
- **AGENTS.md:** the native instruction file. Codex reads one file per directory from the project root down to the working directory. `AGENTS.override.md` replaces `AGENTS.md` in the same directory.
- **Rule files:** none. Use inline mode.
- **Always-on wrapper:** marked sections in `AGENTS.md`.
- **Pointer:** none needed. When the project has an `AGENTS.override.md`, tell the user that it hides `AGENTS.md` in that directory.
- **Limits:** 32 KiB for all instruction files combined, by default.
- **Avoid:** `.codex/rules/`. That directory holds command-execution policy, not instructions.
- **Source:** <https://developers.openai.com/codex/guides/agents-md>
- **Checked:** 2026-12-10

## Antigravity

- **Detect:** `.agents/rules/` or `.agent/rules/` directory.
- **AGENTS.md:** read natively from the workspace folder and its parent folders up to the repository root.
- **Rule files:** `.agents/rules/<rule>.md`. Antigravity reads only the files directly in that directory.
- **Always-on wrapper:**

  ```markdown
  ---
  trigger: always_on
  ---

  <rule body>
  ```

- **Other activations:** `trigger: glob` with `globs`, `trigger: model_decision` with `description`, or `trigger: manual`.
- **Pointer:** none needed.
- **Limits:** 24,000 bytes per rule file. Always-on rules share a budget of 20,000 tokens. Beyond it, Antigravity reduces the largest files to pointers.
- **Avoid:** `.agent/rules/`, which is the legacy location. Leave existing files there alone and tell the user.
- **Source:** <https://antigravity.google/docs/rules-workflows>
- **Checked:** 2026-12-10

## GitHub Copilot

- **Detect:** `.github/copilot-instructions.md` file, or `.github/instructions/` directory.
- **AGENTS.md:** read by the cloud agent, code review, VS Code chat, and Copilot CLI. Chat on GitHub.com, in Visual Studio, and in JetBrains IDEs does not read it.
- **Rule files:** `.github/instructions/<rule>.instructions.md`.
- **Always-on wrapper:**

  ```markdown
  ---
  applyTo: "**"
  ---

  <rule body>
  ```

- **Other activations:** `applyTo` with narrower glob patterns.
- **Pointer:** none needed for the surfaces that read `AGENTS.md`.
- **Limits:** the documentation advises about 1,000 lines at most per file.
- **Source:** <https://docs.github.com/en/copilot/reference/custom-instructions-support>
- **Checked:** 2026-12-10

## Devin Desktop

Devin Desktop was formerly named Windsurf.

- **Detect:** `.devin/` or `.windsurf/` directory, or `.windsurfrules` file.
- **AGENTS.md:** read natively at the workspace root and in each directory down to the working directory.
- **Rule files:** `.devin/rules/<rule>.md`.
- **Always-on wrapper:**

  ```markdown
  ---
  trigger: always_on
  ---

  <rule body>
  ```

- **Other activations:** `trigger: glob` with `globs`, `trigger: model_decision`, or `trigger: manual`.
- **Pointer:** none needed.
- **Limits:** none documented.
- **Avoid:** `.windsurf/rules/` and `.windsurfrules`, which are legacy locations. Leave existing files there alone and tell the user.
- **Source:** <https://docs.devin.ai/desktop/cascade/memories>
- **Checked:** 2026-12-10

## Cline

- **Detect:** `.clinerules/` or `.cline/` directory.
- **AGENTS.md:** read natively.
- **Rule files:** `.clinerules/<rule>.md`.
- **Always-on wrapper:** no frontmatter. Write the rule body alone.
- **Other activations:** a `paths` key with an array of glob patterns loads the rule for matching files.
- **Pointer:** none needed.
- **Limits:** none documented.
- **Source:** <https://docs.cline.bot/features/cline-rules>
- **Checked:** 2026-12-10

## Gemini CLI

- **Detect:** `GEMINI.md` file, or `.gemini/` directory.
- **AGENTS.md:** not read by default. A project setting can change that. This skill does not write settings.
- **Rule files:** none. Use inline mode.
- **Always-on wrapper:** marked sections in `AGENTS.md`.
- **Pointer:** a line that reads `@./AGENTS.md` in `GEMINI.md`. Create `GEMINI.md` with that single line when the project has none.
- **Limits:** none documented.
- **Source:** <https://geminicli.com/docs/cli/gemini-md/>
- **Checked:** 2026-12-10

## Any other agent

Use this fallback for an agent without a section above. Its format is unverified, so do not guess a rules directory.

- **Detect:** ask the user which agent they use.
- **AGENTS.md:** check the agent’s documentation, or the list of supporting agents on the standard’s site.
- **Rule files:** none. Use inline mode.
- **Always-on wrapper:** marked sections in `AGENTS.md`.
- **Pointer:** when the agent does not read `AGENTS.md`, add one line to the agent’s own instruction file that tells it to read `AGENTS.md` before every task. Use the agent’s import syntax when its documentation gives one.
- **Limits:** unknown. Tell the user that you could not verify the format.
- **Source:** <https://agents.md/>
- **Checked:** 2026-12-10

## Loading rules once

An agent that reads both `AGENTS.md` and its own rule files would load an inlined rule twice. The two modes in [installing](installing.md) prevent that. Rules-directory mode puts the rule sets in rule files for every selected agent. Inline mode puts them in `AGENTS.md` only.

## Sizes

The baseline `AGENTS.md` with the three rule sets inlined is about 22 KiB before you fill the project context. That fits the Codex default of 32 KiB. It is close to the 24,000 bytes that Antigravity allows for a rule file. Prefer rules-directory mode when Antigravity is the only agent.
