# Contributing

This repository holds the agent skills that VirtuoWorks publishes as open source. Each skill is installed on its own with `npx skills add VirtuoWorks/virtuoworks-ai-skills --skill <name>`.

Read [SECURITY.md](SECURITY.md) before your first commit. The repository is public. Keep secrets, client names, internal hostnames, and real project data out of it.

## Set up

Enable the Git hooks once per clone.

```sh
git config core.hooksPath .githooks
```

The `pre-commit` hook scans staged changes for secrets. It needs [gitleaks](https://github.com/gitleaks/gitleaks#installing) or Docker. The `commit-msg` hook checks the commit rules below. Do not bypass the hooks with `--no-verify`. CI runs the same checks.

Install the PHP development dependencies with PHP 8.4.1 or later when working on PHP skills or PHPUnit tests. The PHP coverage command requires Xdebug.

```sh
composer install
```

Install [ShellCheck](https://www.shellcheck.net/) 0.10.0 or later (or Docker) and [Bats](https://bats-core.readthedocs.io/) when working on shell scripts or Bats tests.

## Layout

```text
skills/<name>/     What gets installed: SKILL.md, README.md, references, scripts, agent metadata
tests/<name>/      Tests for the skill, never installed
tests/hooks/       Tests for the Git hooks
.githooks/         pre-commit and commit-msg hooks
```

Shared development tooling and CI workflows stay at the repository root and cover every skill.

## Add a skill

1. Create `skills/<name>/SKILL.md`. Use a lowercase, hyphenated name. Set the frontmatter `name` to the directory name.
2. Write a frontmatter `description` that says what the skill does and when an agent should use it.
3. Keep `SKILL.md` focused on deciding what to do and which reference to read. Put detailed steps and examples in `skills/<name>/references/`.
4. Put executable code in `skills/<name>/scripts/` and tests in `tests/<name>/`. Choose the test runner that fits the skill: register PHPUnit suites in `phpunit.xml.dist`, write Bats suites as `tests/<name>/*.bats` (linted with ShellCheck), or wire another runner into CI.
5. Add a `README.md` to the skill’s directory for people who browse the repository: what the skill does, example requests, requirements, and a table of its files.
6. Add the skill to the catalog in [README.md](README.md).

Keep everything the skill needs at run time inside its directory. The installer copies only that directory.

## Change a skill

Cite the upstream documentation or source for version-sensitive guidance. Test a changed example against the oldest version it claims to support, when that runtime is available. Describe the checks and any version limits in the pull request.

## Tests and coverage

Skill tests do not have to be in PHP. Pick the linter and test runner that match the skill’s stack, and make sure CI runs them.

Cover every line of a skill’s executable code with unit tests and with end-to-end tests that run the script the way an agent would. Coverage-ignore annotations are disabled. Cover the code or remove it. Skills without executable code can still add structure tests in `tests/<name>/` to verify frontmatter, links, and placeholders.

### PHP

`composer test:coverage` and CI fail below 100% PHP line coverage.

```sh
composer phpcs
composer test
composer test:coverage
```

Run `composer phpcbf` to fix Drupal coding standards violations automatically, then rerun `composer phpcs`.

### Shell and Bats

CI runs ShellCheck on `.githooks/`, all `*.sh` scripts, and all `*.bats` files under `skills/` and `tests/`, and executes every `tests/**/*.bats` suite with Bats.

```sh
shellcheck .githooks/commit-msg .githooks/pre-commit
find skills tests -type f \( -name '*.sh' -o -name '*.bats' \) -exec shellcheck {} +
find tests -type f -name '*.bats' -exec bats {} +
```

### Git hooks

```sh
sh tests/hooks/commit-msg-test.sh
```

## Commits

- Write [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/). For example, use `fix: preserve cache metadata in migration example`. Allowed types are `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, and `revert`. A scope is optional and names the skill, as in `feat(drupal-sdc): add slot validation`.
- Keep the subject to 72 characters or fewer.
- Make each commit atomic: one logical change that passes the checks on its own.
- Add no AI attribution. Leave out `Co-Authored-By` trailers that name an AI tool and “Generated with” lines, in commits and in pull request descriptions. The author of a commit is the person responsible for it.
