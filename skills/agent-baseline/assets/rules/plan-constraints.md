---
description: Enforced constraints for every plan. Applies universal rules and conditional rules that adapt to the project's tooling, testing, security, i18n, and documentation setup.
---

# Plan Constraints

Every plan produced MUST satisfy the universal constraints below and every conditional constraint whose condition is true for the current project.

---

## Universal Constraints

**1. Surgical changes only.** Every changed line must trace directly to the stated objective. No drive-by refactors, no opportunistic cleanups, no unrelated improvements.

**2. Match existing patterns.** Before writing new code, identify the conventions already in the codebase (architecture, naming, file organization, error handling, logging) and follow them exactly. Do not introduce a new pattern when an established one exists.

**3. Simplicity first.** Minimum code to achieve the goal. No speculative abstractions, no premature generalization, no "while we're here" additions.

**4. Exact file paths.** Every file to create, modify, or delete must be listed by its full path. Never say "update the relevant files" — name them.

**5. Code examples.** Include inline code snippets showing the expected implementation shape for non-trivial changes (interfaces, schemas, key functions, config blocks).

**6. Phased breakdown with dependency ordering.** Break work into logical phases. Each phase has a goal statement. Include a Mermaid dependency flowchart showing which phases are sequential vs parallelizable.

**7. Current state before target state.** Document what exists today before describing what changes. Use tables for structured comparisons when there are multiple items.

**8. Architecture diagram.** Include a Mermaid diagram showing the components/modules affected by or introduced by the plan.

**9. File change summary.** Consolidate all new, modified, and deleted files in a single section at the end of the plan.

**10. Explicit scope boundaries.** State what is deferred or out of scope. Never leave scope ambiguous.

**11. Risks and mitigations.** For any non-trivial plan, identify what can go wrong and how to handle it.

---

## Conditional Constraints

### Governance

**12. If the project has an AGENTS.md** (or equivalent project rules document), the plan must enforce every rule from it. Reference specific sections. No change may violate an AGENTS.md convention — if a conflict arises, call it out explicitly rather than silently overriding.

**13. If the project has agent rule files** (for example `.cursor/rules/`, `.claude/rules/`, or another agent's rules directory), read and obey the ones that apply to the agent running the plan. They take precedence for their scoped context.

### Testing

**14. If the project has unit tests**, every new or modified source file must have corresponding test updates. State the test framework, the test command, and the coverage target. Never mark a phase as done until tests pass.

**15. If the project has a coverage gate** (e.g., `--min=95`, `--fail-under=100`), state the exact threshold and the command that enforces it. The plan must achieve or maintain that threshold.

**16. If the project has E2E tests**, update affected E2E specs to cover new behavior. Add new specs for new user-facing flows. State the E2E command and assert all specs pass.

**17. If the project has an acceptance gate** (a set of commands that must all pass — lint, typecheck, test, e2e), list every command with its expected result. Enforce an iterative fix loop: run gate → fix failures → re-run → repeat until all green. Never proceed to the next phase until the gate passes.

**18. If tests fail**, fix the cause, not the test. Never skip, ignore, or delete a test to make the suite pass unless the test is provably wrong.

### Security & Authorization

**19. If the project implements RBAC**, every new UI surface, API endpoint, or data mutation must be covered by authorization checks. Write unit tests for policy/permission logic and E2E tests proving each role sees only what it should (full role matrix: admin, member, viewer, unauthenticated, cross-tenant).

**20. If the project has multi-tenancy / org-scoping**, every new query, endpoint, or data path must enforce tenant isolation. Include a test proving cross-tenant access returns 404 (not 403 — no information leakage).

**21. If the project has a policy/gate layer** (e.g., Laravel Policies, CASL, middleware guards), create or update the policy for every new resource. Test all CRUD permission combinations.

### Internationalization

**22. If the project uses i18n**, every user-facing string must go through the translation system. Add keys to all locale files. No hardcoded user-facing text in source code. State which locale is the source locale.

**23. If the project has multiple locale files**, add keys to every locale file, not just the primary one.

### API & Schema

**24. If the project has an OpenAPI / Swagger spec**, regenerate it after API changes. Extend contract tests for newly documented routes. State the generation command. Never hand-edit the generated spec file.

**25. If the project generates API client types** (e.g., openapi-ts, code generators), regenerate them after backend API changes and verify the frontend compiles against the updated types.

### Code Quality

**26. If the project has a linter**, run it and require 0 errors and 0 warnings. State the lint command.

**27. If the project has a type checker** (TypeScript tsc, mypy, phpstan), run it and require 0 errors. State the typecheck command.

**28. If the project has a formatter / style enforcer** (Prettier, Pint, rustfmt, Black), assume it runs automatically or state the command. Do not fight its output.

### UX Conventions

**29. If the project has a "no UUIDs in UI" rule**, every foreign key displayed to users must be resolved to a human-readable label. Show a translated fallback on resolution failure, never a raw ID.

**30. If the project has a "no stack disclosure" rule**, never reference framework names in user-facing copy, error messages, or UI text.

**31. If the project uses Server Components by default** (Next.js App Router / RSC), keep components as Server Components unless state, effects, or browser APIs are required. Never pass functions from Server to Client Components.

### Documentation

**32. If the project has documentation** (READMEs, docs/, wikis), update every doc that references changed behavior. State which docs to update and what to change.

**33. If the plan changes coverage thresholds, test commands, or project conventions**, update the governing files (AGENTS.md, CI configs, jest.config, phpunit.xml, etc.) to match.

### Infrastructure

**34. If the plan involves database changes**, provide the migration (up and down) and state whether a seeder update is needed.

**35. If the plan involves Docker / container changes**, pin every image as the version-pinning rules require. Test the full lifecycle (build, start, stop, restart, down, start again) and state the verification steps.

**36. If the plan involves dependency changes**, add each dependency as the version-pinning rules require. State new dependencies and their pinned versions explicitly.

### Framework & Library Documentation

**37. If the plan involves installing, configuring, or implementing a framework or library**, base all instructions on the official documentation for the exact version used in the project (check lockfiles, `package.json`, `Cargo.toml`, `composer.json`, `pyproject.toml`, `go.mod`, etc.). If no version is pinned or the project is being created from scratch, pick a specific stable release version first, then use that version's official documentation (not "latest" docs as a substitute for pinning). Include the source documentation URL(s) inline in the plan next to the relevant instruction so the implementer can verify correctness.
