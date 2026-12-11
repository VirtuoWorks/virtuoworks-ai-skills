---
name: bitbucket-pr-images
description: Upload local screenshots or images and embed them inline in Bitbucket Cloud pull request descriptions or comments using the twg CLI via Bitbucket Repository Downloads. Use when creating or updating a Bitbucket PR with screenshots, visual diffs, or multiple inline images, or when asked to attach inline images to a Bitbucket pull request.
compatibility: Requires a shell environment with the Atlassian twg CLI authenticated to Bitbucket Cloud and a Bitbucket Cloud workspace plan that supports Repository Downloads (Standard or Premium).
metadata:
  author: VirtuoWorks
---

# Bitbucket PR inline images

Bitbucket Cloud’s public REST API v2 has no endpoint for uploading images directly to pull requests. This skill uses Atlassian’s `twg` CLI (`--image` and `--image-name`) to upload local images to Bitbucket Repository Downloads and embed them inline in PR descriptions or comments. Images stay private to repository members and do not bloat Git history.

## Procedure

1. Read [uploading and embedding](references/uploading.md) and run its preflight check to locate `twg` and verify Bitbucket Cloud authentication.
2. Read [setting up twg](references/twg-setup.md) and give the user the terminal commands to run when `twg` is missing or Bitbucket authentication is invalid.
3. Follow [uploading and embedding](references/uploading.md) to validate image formats and sizes, assign unique filenames, place `{{image}}` placeholders in a description file or comment text, and run `twg` to upload and embed the images.
4. Apply the second-pass Markdown attribute update in [uploading and embedding](references/uploading.md#5-optional-width-alignment-and-captions) when explicit image widths, alignment, or captions are needed.

## Boundaries

Never run interactive installers or login prompts (`twg setup`, `twg login`) from an agent shell. Hand setup commands to the user to run in their own terminal.

Always pass unique, lowercase ASCII `--image-name` values. Bitbucket Downloads overwrites files with the same name.

Read an existing PR description before updating it so existing sections stay intact unless the user asked to replace the whole description. Never embed raw HTML `<img>` tags; Bitbucket Cloud strips them.

## Verification

Inspect `.summary.html` in the `twg` JSON response to confirm `<img ... src="https://bitbucket.org/<workspace>/<repo>/downloads/...">` and any `data-width`, `data-layout`, or `data-caption` attributes rendered cleanly. Report the PR or comment URL, the uploaded filenames, and any caveats that apply, such as private visibility in email notifications or obsolete files in Repository Downloads.
