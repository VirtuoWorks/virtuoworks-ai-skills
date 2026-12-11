# Uploading and embedding images in Bitbucket Cloud PRs

Follow these steps in order to upload local images to Bitbucket Repository Downloads with `twg` and embed them inline in a Bitbucket Cloud pull request description or comment.

## 1. Preflight check

Locate `twg` and verify Bitbucket authentication before uploading:

```bash
TWG_BIN="$(command -v twg || true)"
if [ -z "$TWG_BIN" ] && [ -x "$HOME/.local/bin/twg" ]; then
  TWG_BIN="$HOME/.local/bin/twg"
fi
[ -n "$TWG_BIN" ] && TWG_AGENT_DEFAULTS=1 "$TWG_BIN" doctor -o json --output-summary none
```

Confirm `.data.bitbucket.ok` is `true`. On Windows PowerShell, check `Get-Command twg` or `$env:LOCALAPPDATA\Programs\twg\bin\twg.exe`.

- Read [setting up twg](twg-setup.md) and give the user the terminal commands to run if `twg` is missing or Bitbucket authentication is invalid. Never run interactive installers or login prompts (`twg login`, `twg setup`) yourself.
- Pass `--mode agent` to `twg` instead (for example, `twg --mode agent doctor -o json --output-summary none`) if the environment blocks inline environment assignments (`TWG_AGENT_DEFAULTS=1`).

## 2. Prepare images and unique names

- **Supported formats:** PNG, JPEG, GIF, and WebP, up to **10 MiB** per image.
- **Prevent filename collisions:** Bitbucket Downloads overwrites files with the same name. Always set `--image-name` with a unique prefix using lowercase ASCII letters, digits, and hyphens only (no spaces or special characters):
  - Existing PR: `pr-<pr-number>-01-<short-label>.png`
  - New PR (number not yet known): `<branch-slug>-<YYYYMMDD>-01-<short-label>.png`

## 3. Write the description file

Write the PR description to a UTF-8 Markdown file with real newlines (for example, `/tmp/pr-desc.md`).

Place one placeholder **on its own line** where each image should appear:

- `{{image}}` for the 1st `--image`
- `{{image:2}}` for the 2nd `--image`
- `{{image:3}}` for the 3rd `--image`, and so on

```markdown
## Summary

Describe the changes here.

## Screenshots

### Desktop

{{image}}

### Mobile

{{image:2}}
```

Read an existing PR’s current description before updating it so you preserve existing sections unless the user asked to replace the whole description:

```bash
TWG_AGENT_DEFAULTS=1 twg bb pull-requests get <id> -o json --output-summary none
```

## 4. Upload and embed with `twg`

Workspace and repository are inferred automatically from the local Bitbucket `origin` remote. Pass `--workspace <ws> --repo <repo>` (or `--repo <ws>/<repo>`) explicitly when running outside the checkout or targeting another repository.

### Create a new PR with images

```bash
TWG_AGENT_DEFAULTS=1 twg bb pull-requests create \
  --title "<PR title>" \
  --source "<source-branch>" \
  --dest "<target-branch>" \
  --description-file /tmp/pr-desc.md \
  --image /abs/path/to/desktop.png --image-name "<prefix>-01-desktop.png" \
  --image /abs/path/to/mobile.png  --image-name "<prefix>-02-mobile.png" \
  -o json --output-summary none
```

Add `--draft` to open a draft PR, or `--close-source-branch` to close the source branch on merge.

### Update an existing PR with images

```bash
TWG_AGENT_DEFAULTS=1 twg bb pull-requests update \
  --pull-request <id> \
  --description-file /tmp/pr-desc.md \
  --image /abs/path/to/desktop.png --image-name "pr-<id>-01-desktop.png" \
  --image /abs/path/to/mobile.png  --image-name "pr-<id>-02-mobile.png" \
  -o json --output-summary none
```

### Post a PR comment with images

`twg bb pull-requests comment create` supports the same `--image`, `--image-name`, and `{{image}}` / `{{image:2}}` placeholders via `--text`:

```bash
TWG_AGENT_DEFAULTS=1 twg bb pull-requests comment create \
  --pull-request <id> \
  --text "$(printf '### Updated screenshot\n\n{{image}}')" \
  --image /abs/path/to/desktop.png --image-name "pr-<id>-01-desktop.png" \
  -o json --output-summary none
```

## 5. Optional width, alignment, and captions

Plain `twg --image` output (`![<name>](https://bitbucket.org/<workspace>/<repo>/downloads/<name>)`) renders inline and centered at the image’s natural size in Bitbucket Cloud.

Follow up with `twg bb pull-requests update` (or `twg bb pull-requests comment update` for a comment) without `--image` flags when you need explicit widths (such as shrinking high-DPI mobile screenshots) or captions. The files are already uploaded. Use Bitbucket Cloud’s Markdown attribute syntax:

```markdown
![](https://bitbucket.org/<workspace>/<repo>/downloads/pr-<id>-01-desktop.png){: data-width='83.33' data-layout='center' data-caption='Desktop view' }

![](https://bitbucket.org/<workspace>/<repo>/downloads/pr-<id>-02-mobile.png){: data-width='33.33' data-layout='center' data-caption='Mobile view' }
```

- Bitbucket Cloud strips raw HTML (`<img>`); always use Markdown image syntax.
- `{{image}}` placeholders must appear alone on a line during upload, so apply `{: data-... }` in a second `update` pass after upload.

## 6. Verify and caveats

- **Verify rendered HTML:** Check `.summary.html` in the JSON response to confirm `<img ... src="https://bitbucket.org/<workspace>/<repo>/downloads/...">` (and any `data-width`, `data-layout`, or `data-caption` attributes) rendered cleanly.
- **Bitbucket plan:** Repository Downloads requires a paid Bitbucket Cloud plan (Standard or Premium).
- **Visibility:** Images stay private to repository members via Bitbucket session cookies; they will not render in unauthenticated contexts such as email notifications.
- **Cleanup:** Uploaded files appear on the repository’s **Downloads** page (`https://bitbucket.org/<workspace>/<repo>/downloads`). `twg` has no `downloads delete` command; remove obsolete screenshots from the Downloads UI or via `DELETE https://api.bitbucket.org/2.0/repositories/<workspace>/<repo>/downloads/<filename>`.
