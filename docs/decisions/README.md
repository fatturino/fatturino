# Architecture Decision Records

This directory is the canonical, versioned location for Fatturino Architecture Decision Records (ADRs). Each ADR documents a durable decision already implemented or explicitly approved.

| ADR                                                         | Status   | Decision                                                         |
| ----------------------------------------------------------- | -------- | ---------------------------------------------------------------- |
| [2026-09-04](2026-09-04-daisyui-shell-redesign.md)          | Accepted | daisyUI application shell                                        |
| [2026-09-29](2026-09-29-postgresql-single-container-aio.md) | Accepted | PostgreSQL in the single-container AIO deployment                |
| [2026-10-01](2026-10-01-document-snapshot-storage.md)       | Accepted | Immutable XML and PDF snapshots on the documents disk            |
| [2026-10-02](2026-10-02-manual-payment-reminders.md)        | Accepted | Manual, scenario-bound payment reminders                         |
| [2026-10-04](2026-10-04-open-source-release-baseline.md)    | Accepted | Bun lockfile, CI release baseline, and public-repository hygiene |
| [2026-10-14](2026-10-14-sdi-outbound-driver-neutrality.md)  | Accepted | Provider-neutral, fail-closed outbound SDI submission            |
| [2026-10-22](2026-10-22-cloud-tenancy-activation.md)        | Accepted | Cloud tenancy opt-in with self-hosted isolation                  |
| [2026-11-05](2026-11-05-company-logo-durable-storage.md)    | Accepted | Company logo on durable logos disk (DOCUMENTS_DISK)              |
| [2026-11-05](2026-11-05-sdi-outbound-enqueue.md)            | Accepted | Queue outbound SDI send; notify provider results in-app          |
| [2026-11-16](2026-11-16-mcp-oauth-passport.md)              | Accepted | Product MCP server with Passport OAuth (self-hosted + cloud)     |
| [2026-12-01](2026-12-01-restore-in-app-cloud-tenancy.md)    | Accepted | Restore in-app cloud tenancy after premature removal             |
| [2026-12-01](2026-12-01-mcp-contacts-and-self-invoice-read.md) | Accepted | MCP create contact + list/get self-invoices (no SDI)          |
| [2026-03-04](2026-03-04-system-notices-bar.md) | Accepted | System notices bar: central announcements + billing warning |
| [2026-12-04](2026-12-04-release-line-branch.md) | Accepted | Long-lived `release/0.x` for production; tags remain release identity |
| [2026-12-14](2026-12-14-daily-receipts-local-tracking.md) | Accepted | Local daily receipts register + CSV export (no AdE) |
| [2026-12-14](2026-12-14-sanctum-api-keys.md) | Accepted | Sanctum PATs for `/api/v1` integrations; Passport remains MCP-only |
| [2026-12-15](2026-12-15-mcp-consent-abilities.md) | Accepted | MCP OAuth consent selects domain abilities; API rate limits |

Do not edit or add decision records outside this directory. When a decision changes, create a new ADR that references the prior record and marks it superseded; do not rewrite historical rationale.
