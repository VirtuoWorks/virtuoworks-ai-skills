# Contributing

This repository holds the agent skills that VirtuoWorks publishes as open source. Each skill is installed on its own with `npx skills add VirtuoWorks/virtuoworks-ai-skills --skill <name>`.

Read [SECURITY.md](SECURITY.md) before your first commit. The repository is public, so no secret, client name, internal hostname, or real project data may enter it.

## Set up

Enable the Git hooks once per clone.

```sh
git config core.hooksPath .githooks
```

The `pre-commit` hook scans staged changes for secrets. It needs [gitleaks](https://github.com/gitleaks/gitleaks#installing) or Docker. The `commit-msg` hook checks the commit rules below. Do not bypass the hooks with `--no-verify`. CI runs the same checks.

Install the development dependencies with PHP 8.4.1 or later. The coverage command requires Xdebug.

```sh
composer install
```

## Layout

```text
skills/<name>/     What gets installed: SKILL.md, references, scripts, agent metadata
tests/<name>/      Tests for the skill's scripts, never installed
tests/hooks/       Tests for the Git hooks
.githooks/         pre-commit and commit-msg hooks
```

Development tooling (Composer, PHPUnit, PHP_CodeSniffer, workflows) stays at the repository root and covers every skill.

## Add a skill

1. Create `skills/<name>/SKILL.md`. Use a lowercase, hyphenated name, and set the frontmatter `name` to the directory name.
2. Write a frontmatter `description` that says what the skill does and when an agent should use it.
3. Keep `SKILL.md` focused on deciding what to do and which reference to read. Put detailed steps and examples in `skills/<name>/references/`.
4. Put executable code in `skills/<name>/scripts/` and its tests in `tests/<name>/`. Add a test suite for the skill to `phpunit.xml.dist`.
5. Add a `README.md` to the skill’s directory for people who browse the repository: what the skill does, example requests, requirements, and a table of its files.
6. Add the skill to the catalog in [README.md](README.md).

Keep everything the skill needs at run time inside its directory, because only that directory is installed.

## Change a skill

Cite the upstream documentation or source for version-sensitive guidance. When you change an example, test it against the oldest version it claims to support when that runtime is available. Describe the checks and any version limits in the pull request.

## Tests and coverage

Every skill’s executable code requires 100% line coverage, from unit tests and from end-to-end tests that run the script the way an agent would. `composer test:coverage` fails below 100%, and so does CI. Coverage-ignore annotations are disabled, so cover the code or remove it.

```sh
composer phpcs
composer test
composer test:coverage
sh tests/hooks/commit-msg-test.sh
```

Run `composer phpcbf` to fix Drupal coding standards violations automatically, then rerun `composer phpcs`.

## Commits

- Write [Conventional Commits](https://www.conventionalcommits.org/en/v1.0.0/). For example, use `fix: preserve cache metadata in migration example`. Allowed types are `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, and `revert`. A scope is optional and names the skill, as in `feat(drupal-sdc): add slot validation`.
- Keep the subject to 72 characters or fewer.
- Make each commit atomic: one logical change that passes the checks on its own.
- Add no AI attribution. Leave out `Co-Authored-By` trailers that name an AI tool and “Generated with” lines, in commits and in pull request descriptions. The author of a commit is the person responsible for it.
