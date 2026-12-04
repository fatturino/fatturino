---
name: bump-release
description: >-
  Bumps Fatturino SemVer across VERSION, bilingual changelogs, Docker APP_VERSION
  pins, and related docs so GHCR image tags match the release. Use when the user
  asks to bump version, cut a release, prepare vX.Y.Z, or update changelog for a
  versioned release in the fatturino app repo.
---

# Fatturino release bump

## Scope

Only the **fatturino** application repo (`./fatturino`). Do not bump `fatturino-cloud`.

## What a bump updates

Run the project script (do not hand-edit these unless the script fails):

```sh
php scripts/bump-version.php [--dry-run] <X.Y.Z|patch|minor|major>
```

It updates, in lockstep:

| File | Change |
| ---- | ------ |
| `VERSION` | New `X.Y.Z` |
| `CHANGELOG.md` / `CHANGELOG.en.md` | Move `[Unreleased]` body under `## [X.Y.Z] - YYYY-MM-DD`, leave empty `[Unreleased]` |
| `.env.example` | `APP_VERSION` |
| `Dockerfile` | default `ARG APP_VERSION` |
| `docker-compose.yml` | default `${APP_VERSION:-…}` |
| `README.md` | current version link |

## Docker / GHCR tags

Image tags come from the **git tag** `vX.Y.Z` via `.github/workflows/build.yml` (`docker/metadata-action` semver patterns + `latest-stable` on version tags). `APP_VERSION` baked into the image is the SemVer (from the tag or `VERSION` file), not the commit SHA.

After the bump commit is on `release/0.x`, create and push `vX.Y.Z` so CI publishes:

- `ghcr.io/fatturino/fatturino:X.Y.Z` (and major/minor variants)
- `ghcr.io/fatturino/fatturino:latest-stable`
- related `vX.Y.Z` / sha tags from metadata

## Workflow

1. Confirm target: explicit `X.Y.Z` or `patch` / `minor` / `major`. Prefer working from (or preparing a PR into) `release/0.x` per `DEVELOPMENT.md`.
2. Ensure both changelogs have a non-empty `[Unreleased]` body; if empty, stop and ask for notes.
3. Dry-run first: `php scripts/bump-version.php --dry-run <spec>`.
4. Apply: `php scripts/bump-version.php <spec>`.
5. Show `git diff` for the seven files; do not touch unrelated paths.
6. **Do not** commit, push, or create the git tag unless the user explicitly asks.
7. After merge onto `release/0.x`, when asked to tag: `git tag vX.Y.Z` on that commit and push the tag (triggers release notes + image publish).

## Guards

- Refuse if `VERSION` is not `X.Y.Z`.
- Refuse if the new version is not greater than current.
- Refuse if either changelog already has `## [X.Y.Z]` or empty Unreleased.
- Never update a populated `.env` (only `.env.example`).
- Never invent changelog entries; only relocate existing Unreleased text.
