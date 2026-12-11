---
name: drupal-sdc
description: Scaffold, migrate, and audit Drupal Single-Directory Components (SDCs). Use for new components, typed props and slots, legacy Twig migrations, duplicate detection, and component asset or compatibility reviews.
metadata:
  author: VirtuoWorks
---

# Drupal Single-Directory Components

Find the Drupal web root, owning theme or module, and supported core versions. Check existing components, caller conventions, and the asset build. Reuse a component when its contract fits.

Use the [scaffolder](scripts/scaffold.php) with PHP 8.2+ and `--with-unit-test` to create a new component on Drupal 10.3+. Run `php <skill-dir>/scripts/scaffold.php --help` to read its input contract. Pass it a compact JSON declaration. Implement the markup, behavior, and feature assertions in the files at the paths it returns. Follow the [authoring reference](references/authoring.md) when PHP is unavailable or the project needs a contract that the scaffolder does not generate.

Read only the reference that matches the task.

- [Authoring and scaffolding](references/authoring.md) covers a worked example, caller integration, test selection, assets, and version gates.
- [Legacy theme migration](references/migration.md) covers extraction, adapters, cacheability, and removal of old code.
- [Audits and architecture](references/auditing.md) covers inventory, duplicate verification, performance, and evidence for findings.

## Component boundaries

Keep presentation in the SDC. Prepare entity data, translations, access decisions, and cache dependencies at the call site. Pass typed values as props and renderable content as slots. Preserve caller attributes and attachments. Use the target core’s schema and the project’s asset pipeline.

## Verification

Write unit tests that cover the features of every SDC you create or update. Add an end-to-end test that verifies its rendered output on a Drupal page. Add or update assertions in the project’s existing suites. Choose the page assertions and the accessibility, asset, and cache checks from the [testing guidance](references/authoring.md#test-the-component).

Run the unit and end-to-end tests, metadata validation, and the project’s build and lint commands on the lowest supported core version available. Report affected callers, test commands and outcomes, and any check blocked by the environment.

During an audit, keep the project read-only unless the user requests changes. Report confirmed findings separately from candidates that need runtime or consumer evidence.
