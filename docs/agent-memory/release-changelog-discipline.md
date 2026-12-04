# Release changelog discipline

Durable rule for keeping Keep a Changelog usable with `main` (dev) and `release/0.x` (production line).

## On `main` (and feature branches merging into it)

User-visible or operator-relevant changes must update **`[Unreleased]`** in both:

- `CHANGELOG.md` (Italian)
- `CHANGELOG.en.md` (English)

Do this in the same task/PR as the change (or before merge), not only at release time. The bump script only **moves** Unreleased into a versioned section; it does not invent entries.

Skip pure internal noise (typos in comments, formatting-only, chore with no user/operator effect) unless the human asks to record them.

## At release

PR `main` → `release/0.x`, then run the bump (`.cursor/skills/bump-release` / `php scripts/bump-version.php`). After merge, tag `vX.Y.Z`. Details: `DEVELOPMENT.md` and ADR `2026-12-04-release-line-branch.md`.

## Agent checklist

- [ ] Meaningful change on `main`? → Unreleased IT + EN updated
- [ ] Cutting a release? → Non-empty Unreleased, then bump; do not invent notes
