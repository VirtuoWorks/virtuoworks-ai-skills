---
description: Controlled versioning for packages, containers, and dependency manifests. Never use latest or unversioned refs.
---

# Version Pinning

## Non-negotiable

1. **Never use `latest`, `@latest`, bare image names, or unversioned tags** — even if the user requests it. Refuse, explain, pick a numbered version.
2. **Every new or updated dependency must have a concrete version number** recorded in the manifest, lockfile, or image tag.
3. **Never invent version numbers.** Resolve from lockfiles, registry queries, or existing project deps.

## Package managers

- **npm / pnpm / yarn**: pin with project convention; update lockfile.
- **pip / poetry / uv**: use `==` or project-equivalent exact pin when project uses pins.
- **cargo / go / composer / etc.**: match manifest style already in repo.
- **When adding a dep**: query registry for current stable release, pin that number, state it in the plan or summary.

## Docker and Compose

- `FROM image:1.2.3` — not `FROM image:latest`.
- `image: repo/name:1.2.3` in compose — no floating tags.
- Prefer digest pinning only if project already uses digests.

## User override

If user says "use latest": decline, pick a numbered version, note choice in response.

## Updates

Bump to a specific newer version (e.g. `1.2.3` → `1.2.4`), never "update to latest".
