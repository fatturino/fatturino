# Annual fiscal confirmation (no FiscalYear entity)

## Context

At calendar year rollover, company data that drives e-invoicing (regime, identity,
ATECO, related invoice defaults) may change. Past calendar years are already
consultative only; numbering resets from document date. There was no prompt to
re-check global company settings when a new year starts.

## Decision

- Store a single integer `company.fiscal_year_confirmed` on Spatie
  `CompanySettings` (global, not per-year snapshots).
- On authenticated web routes, middleware redirects to a blocking Livewire review
  when the confirmed year is not the current calendar year.
- The user must either confirm “unchanged” or update a short set of fiscal fields,
  then confirm. Logout remains available.
- Mid-year deploys default the flag to the current year so the gate starts on the
  next 1 January, not at deploy time.
- Self-hosted setup and Cloud onboarding set the flag to the current year.
- Do not introduce a `FiscalYear` model or versioned regime history.

## Consequences

- New invoices always use current global settings after confirmation.
- Documents issued in prior years keep their stored data; they are not rewritten.
- Demo / read-only capability environments can only confirm unchanged data.
- Fiscal domain stays Cloud-agnostic; the gate is HTTP middleware + settings.
