# drupal-sdc

Build and review Drupal Single-Directory Components (SDCs). The skill scaffolds typed components for Drupal 10.3 and later, migrates legacy Twig templates, finds duplicate components, and checks assets and compatibility across Drupal versions.

## Install

```sh
npx skills add VirtuoWorks/virtuoworks-ai-skills --skill drupal-sdc
```

The [repository README](../../README.md#use-a-skill-in-your-agent) explains how to install for a specific agent and how to use the skill.

## Examples

- `Scaffold a teaser card in my theme for Drupal 10.3 using our Sass build.`
- `Migrate the article teaser to an SDC and preserve field rendering, caching, and behavior.`
- `Audit the custom theme for duplicate components and redundant asset attachments.`

## Scaffolder

The scaffolder generates the component metadata, Twig template, and asset files from a short JSON declaration. Add `--with-unit-test` to include a PHPUnit test for the component’s metadata and Twig. It needs PHP 8.2 or later. Run it from your Drupal project.

```sh
php .agents/skills/drupal-sdc/scripts/scaffold.php --help
```

This command uses the Codex project path. Replace `.agents/skills/` with your agent’s skills directory. For a global install in Codex, use `~/.agents/skills/drupal-sdc/scripts/scaffold.php`.

## Contents

| Path | What it holds |
| --- | --- |
| [SKILL.md](SKILL.md) | The entry point the agent reads first. |
| [references/authoring.md](references/authoring.md) | Authoring, scaffolding, tests, assets, and version differences. |
| [references/migration.md](references/migration.md) | Moving a legacy template to an SDC without losing caching or behavior. |
| [references/auditing.md](references/auditing.md) | Inventories, duplicate checks, assets, and how to report findings. |
| [scripts/](scripts/) | The scaffolder. |
