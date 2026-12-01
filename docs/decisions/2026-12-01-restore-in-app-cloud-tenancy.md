# Restore in-app cloud tenancy

**Status:** Accepted  
**Restores:** [2026-10-22-cloud-tenancy-activation.md](2026-10-22-cloud-tenancy-activation.md)

## Context

Commit `90f9b35` removed in-app cloud tenancy (`FATTURINO_CLOUD`, `stancl/tenancy`,
central DB wiring) in favour of self-hosted-only images. Managed cloud instances
had not been migrated off tenancy yet, so that removal was premature.

## Decision

- Revert `90f9b35` and keep in-app cloud tenancy as specified in ADR 2026-10-22.
- Keep the Livewire SFC formatter fix from `472c193` (string-interpolation braces).
- MCP remains available; cloud mode may wrap MCP routes with domain tenancy again.

## Consequences

- The application image again supports opt-in `FATTURINO_CLOUD=true`.
- A future self-hosted-only cutover requires migrating existing cloud instances
  first, then a new ADR and removal change.
