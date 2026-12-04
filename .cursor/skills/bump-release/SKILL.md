---
name: bump-release
description: >-
  Cuts a Fatturino release on the local release line: SemVer bump, commit, tag,
  push for GHCR, cherry-pick the bump onto main, then leave the checkout on main.
  Use when the user asks to bump version, cut a release, prepare or ship vX.Y.Z,
  or run bump-release in the fatturino app repo. Not for feature PRs.
---

# Fatturino release bump

## Scope

Only the **fatturino** application repo (`./fatturino`). Do not bump `fatturino-cloud`.

Releases are **local and operator-driven**. PRs are for product advancements into `main`, not for cutting releases. Do not open a release PR.

## Human prep (before invoking this skill)

1. Finish meaningful work on `main` (PRs as usual); keep `[Unreleased]` filled in both changelogs.
2. When ready to ship: update `release/0.x` with what should ship (merge/ff from `main` yourself).
3. Check out `release/0.x` and start this skill with the target (`X.Y.Z` or `patch` / `minor` / `major`).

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

Pushing `vX.Y.Z` publishes:

- `ghcr.io/fatturino/fatturino:X.Y.Z` (and major/minor variants)
- `ghcr.io/fatturino/fatturino:latest-stable`
- related `vX.Y.Z` / sha tags from metadata

## Workflow (agent)

When the user asks to release / bump with this skill, execute end-to-end (no release PR):

1. **Preflight**
   - Confirm target: explicit `X.Y.Z` or `patch` / `minor` / `major`.
   - Require current branch `release/0.x` (or `release/N.x` when that line exists). If not, stop and ask the human to check it out.
   - Require a clean working tree. If dirty, stop and report; do not mix unrelated changes into the release commit.
   - If `main` has commits not in the current release branch, stop and ask the human to bring those commits onto the release branch first.
   - Ensure both changelogs have a non-empty `[Unreleased]` body; if empty, stop and ask for notes.
2. **Bump**
   - Dry-run: `php scripts/bump-version.php --dry-run <spec>`.
   - Apply: `php scripts/bump-version.php <spec>`.
   - Show `git diff` for the seven files; do not touch unrelated paths.
3. **Package on the release branch**
   - Commit only those files. Message: `chore(release): bump version to X.Y.Z` (Conventional Commits, English).
   - Create annotated tag `vX.Y.Z` on that commit: `git tag -a vX.Y.Z -m "vX.Y.Z"`.
   - Push the release branch and the tag: `git push origin HEAD` and `git push origin vX.Y.Z` (triggers GitHub Release notes + GHCR publish).
4. **Sync `main` and leave the human there**
   - `git checkout main`.
   - Cherry-pick the bump commit onto `main`. If Git reports the change already present / empty, skip and say so.
   - Push `main` so the remote matches (`git push origin main`).
   - End on `main` with a short report: version, bump SHA, tag, what was pushed, cherry-pick result.

Invoking this skill **is** authorization to commit, tag, and push for that release. Do not wait for a second “please commit” unless a preflight guard failed or the human cancelled.

## Guards

- Refuse if not on the release line branch.
- Refuse if the working tree is dirty.
- Refuse if `main` is ahead of the release branch (human must update the release line first).
- Refuse if `VERSION` is not `X.Y.Z`.
- Refuse if the new version is not greater than current.
- Refuse if either changelog already has `## [X.Y.Z]` or empty Unreleased.
- Refuse if tag `vX.Y.Z` already exists locally or on `origin`.
- Never update a populated `.env` (only `.env.example`).
- Never invent changelog entries; only relocate existing Unreleased text.
- Never open a release PR; never squash the whole release line into `main`.
