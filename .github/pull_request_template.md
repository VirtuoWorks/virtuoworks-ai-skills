## What and why

## Checks

- [ ] No secrets, client or project names, internal hostnames, or real data, in the files, the commit messages, and this description ([SECURITY.md](../blob/main/SECURITY.md)).
- [ ] Git hooks are enabled (`git config core.hooksPath .githooks`) and were not bypassed.
- [ ] Commits are atomic Conventional Commits with no AI attribution.
- [ ] Relevant linters and test suites pass (`composer phpcs` and `composer test:coverage` for PHP, `shellcheck` and `bats` for shell), with 100% line coverage for skill executable code.
- [ ] The README catalog, the skill’s README, and its references match the change.
