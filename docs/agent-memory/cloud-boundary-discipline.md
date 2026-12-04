# Cloud boundary discipline

Durable review rule for keeping managed Cloud and self-hosted on one AGPL codebase without polluting fiscal domain logic.

## Product stance

- One application product. Cloud is opt-in via `FATTURINO_CLOUD` (default off).
- Control-plane / operator tooling lives in `fatturino-cloud`, not as a private fork of the app.
- Do not introduce a private cloud branch of Fatturino to hide Cloud checks.

## Boundary rule

Cloud decides **who / where / when** (access, tenancy, storage roots, managed-by-env, schedule wiring).

Fiscal domain decides **what** (documents, XML, SDI, tax math, payments). No `config('cloud.enabled')`, `FATTURINO_CLOUD`, or `tenant()` in that layer.

### Allowed locations for `cloud.enabled` / Cloud tenancy gates

- Providers (e.g. `CloudTenancyServiceProvider`)
- HTTP middleware (e.g. `EnforceCloudEntitlement`, `ShareSystemNotices`)
- Cloud edge support under `app/Cloud/` (e.g. system notice collector reading central announcements)
- Routes (`web`/`api`/`ai`/`console` schedule branches)
- Seeders used for Cloud onboarding
- Tenancy bootstrappers and tenant-queued schedule jobs

### Review smell

Any new `if (config('cloud.enabled'))` / `FATTURINO_CLOUD` / direct `tenant()` usage **outside** the allowed locations is a review smell. Stop and move the gate to a boundary, or justify an ADR update before merging.

Orthogonal knobs such as `*_MANAGED_BY_ENV` are not Cloud checks; they may apply to self-hosted managed installs too.

## Test safety net (required for Cloud-touching PRs)

Existing coverage to keep green / extend when behavior changes:

- Cloud tenancy activation and self-hosted isolation (central DB not required when Cloud is off)
- Setup returns 404 when Cloud is on
- Entitlement blocks with 402 when billing access is expired
- Queue config defaults for Cloud vs self-hosted

When adding Cloud surface area, add or update tests that prove the same fiscal flow still works with Cloud off, and that unreachable central DB does not break self-hosted.

## Related decisions

- [2026-10-22 cloud tenancy activation](../decisions/2026-10-22-cloud-tenancy-activation.md)
- [2026-12-01 restore in-app cloud tenancy](../decisions/2026-12-01-restore-in-app-cloud-tenancy.md)
