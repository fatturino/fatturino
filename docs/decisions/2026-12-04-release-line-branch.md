# Release line branch for production deploys

Status: Accepted

## Context

Fatturino versions releases with Semantic Versioning, Keep a Changelog, a `VERSION` file, and Git tags (`vX.Y.Z`) that drive the GitHub Release workflow. Some production deploy paths follow a Git **branch**, not a tag. Deploying `main` would ship unfinished development. Creating a new branch per minor version would force every production site to change deploy branch at each release.

## Decision

- Keep `main` as the continuous development branch.
- Maintain one long-lived line branch per major line, starting with `release/0.x`, as the production deploy target for branch-based deploys (including Cloud tenants).
- Cut each release locally on that line branch (bring shippable commits from `main`, bump `VERSION`/changelogs in lockstep, tag `vX.Y.Z`). PRs are for advancements into `main`, not for cutting releases.
- After the bump commit on the release line, cherry-pick that bump onto `main` so development stays version-aligned.
- Do not use per-minor deploy branches (`0.1`, `0.2`, …) as the production target.
- When opening the 1.y.z line, create `release/1.x` and repoint production deploy branches once.

## Rationale

Tags remain the exact release identity for changelog, GHCR images, and GitHub Releases. A single line branch keeps branch-based production deploys stable across minor bumps without reconfiguring every site each time.

## Consequences

- Production branch-based deploys and Cloud tenant repository branches must track `release/0.x` (not `main`) while on the 0.y.z line.
- Hotfixes land on the release line first, then backport to `main`.
- Operators cut releases with `.cursor/skills/bump-release` (commit, tag, push, cherry-pick to `main`); docs (`DEVELOPMENT.md`) describe the three-way split: `main` / `release/0.x` / `vX.Y.Z`.
