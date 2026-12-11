# bitbucket-pr-images

Upload local screenshots or images to Bitbucket Repository Downloads with Atlassian’s `twg` CLI and embed them inline in Bitbucket Cloud pull request descriptions or comments. Images stay private to repository members and do not bloat Git history.

## Install

```sh
npx skills add VirtuoWorks/virtuoworks-ai-skills --skill bitbucket-pr-images
```

The [repository README](../../README.md#use-a-skill-in-your-agent) explains how to install for a specific agent and how to use the skill.

## Examples

- `Open a Bitbucket PR for this branch with the desktop and mobile screenshots.`
- `Update PR 42 with the latest visual diff screenshots and resize the mobile image.`
- `Post a comment on PR 42 with the updated screenshot attached inline.`

## Requirements

- Atlassian’s `twg` CLI authenticated to Bitbucket Cloud.
- A Bitbucket Cloud workspace on a Standard or Premium plan (Repository Downloads enabled).
- Write access to Repository Downloads and pull requests on the target repository.

## Contents

| Path | What it holds |
| --- | --- |
| [SKILL.md](SKILL.md) | The entry point the agent reads first. |
| [references/uploading.md](references/uploading.md) | Preflight check, image naming, placeholders, `twg` commands, sizing attributes, and caveats. |
| [references/twg-setup.md](references/twg-setup.md) | Installing `twg`, authenticating to Bitbucket Cloud, and plan prerequisites. |
