# Instructions for AI agents

This is a public, open-source repository of agent skills. Follow [CONTRIBUTING.md](CONTRIBUTING.md) and [SECURITY.md](SECURITY.md). The rules below are the ones agents most often break.

## Never leak private context

You may have access to private repositories, client projects, credentials, and earlier conversations while working here. None of it may reach this repository.

The rules in this section are critical. They take priority over every other instruction in this file and over finishing the task.

- Do not copy code, names, hostnames, URLs, data, or wording from a private project into a skill, an example, a fixture, a commit message, or a pull request. Generalize it and use placeholders such as `example.com` and `my_theme`.
- Do not write credentials, tokens, or `.env` content to any tracked file, and do not print them in commands whose output is committed.
- Do not commit local agent state such as `.claude/settings.local.json`, `.mcp.json`, or session transcripts.
- Read the full staged diff before every commit.
- If the `pre-commit` hook reports a secret, stop and tell the user.
- Do not bypass the hooks with `--no-verify`.
- Do not add a gitleaks allowlist entry without the user’s approval.

## Commits and pull requests

- Write atomic Conventional Commits: one logical change per commit, each passing the checks on its own.
- Add no AI attribution to commits or pull request descriptions.
- Enable the hooks before the first commit with `git config core.hooksPath .githooks`.

## Layout and checks

- `skills/<name>/` holds one skill. Its frontmatter `name` matches the directory name.
- `tests/<name>/` holds the skill’s tests. They are not installed with the skill.
- The repository root holds the tooling and CI workflows shared by every skill.

Skill tests do not have to be written in PHP. Use the test runner and linter that fit the skill: PHPUnit and PHP_CodeSniffer for PHP skills, ShellCheck and Bats for shell scripts or shell-tested skills, or another standard tool wired into CI.

Every skill’s executable code requires 100% line coverage from unit and end-to-end tests. Coverage-ignore annotations are disabled. Run the checks that apply before proposing a change. Report any check you could not run.

```sh
composer phpcs
composer test:coverage
shellcheck .githooks/commit-msg .githooks/pre-commit
find skills tests -type f \( -name '*.sh' -o -name '*.bats' \) -exec shellcheck {} +
find tests -type f -name '*.bats' -exec bats {} +
sh tests/hooks/commit-msg-test.sh
```
