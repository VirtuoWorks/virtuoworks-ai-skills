# Security

## Report a vulnerability

Report vulnerabilities privately through [GitHub security advisories](https://github.com/VirtuoWorks/virtuoworks-ai-skills/security/advisories/new). Do not open a public issue or pull request for a vulnerability. Describe the affected skill, the impact, and the steps to reproduce.

## Keep secrets and private data out

This repository is public, and skills are often distilled from private client work. Everything committed here is published permanently, including the history of every pushed branch.

Never commit any of the following, in skill files, examples, test fixtures, commit messages, or pull request text:

- Credentials: passwords, API keys, tokens, private keys, certificates, `.env` files, and connection strings.
- Client, project, and employee names that are not already public.
- Internal hostnames, URLs, IP addresses, and repository names.
- Real customer or production data, including database dumps, logs, and screenshots.
- Private email addresses and phone numbers.
- Agent session transcripts and local agent settings.

Use placeholders such as `example.com`, `my_theme`, and `teaser-card`. Generalize an example taken from a real project until the project can no longer be recognized.

Three guards back this up, and none of them replaces reading your own diff:

- The `pre-commit` hook scans staged changes with [gitleaks](https://github.com/gitleaks/gitleaks). Enable the hooks as described in [CONTRIBUTING.md](CONTRIBUTING.md#set-up).
- The "Secret scan" workflow scans the full history on every push and pull request.
- GitHub push protection rejects pushes that contain known token formats.

Scanners find token formats. They do not recognize a client name or an internal hostname.

## If a secret was committed

1. Revoke or rotate the secret immediately. Treat it as compromised from the moment it was pushed, even if the branch was deleted or the commit was rewritten.
2. Report it through a private security advisory, or to a maintainer if you are on the team.
3. Remove it from the branch. A maintainer decides whether to rewrite history.

Deleting the commit is not enough, because forks, caches, and scrapers may already hold a copy.
