# Daily receipts register — local tracking + CSV export

Status: Accepted

## Context

Users who sell at retail need a simple daily receipts register (`corrispettivi`) to send to their accountant. Fatturino already tracks F24 payments manually without AdE filing. Electronic corrispettivi (RT / Server-RT / AdE-approved software) are a separate fiscal channel from SDI and are out of product scope for now.

Fatturino exposes only `RF01` (ordinario) and `RF19` (forfettario) as selectable company regimes.

Code and schema use English names (`DailyReceipt`, `daily_receipts`, `/receipts`). Italian UI copy keeps the fiscal term “Corrispettivi”.

## Decision

1. Daily receipt entries are **local tracking records only**. The product never transmits corrispettivi to AdE, never acts as RT/Server-RT/MF1-MF2, and never claims telematic compliance.
2. One daily closure per calendar date. Persist `regime_at_save` (`RF01` or `RF19`) so history stays readable after a regime change.
3. Intake is **one row per sale** (gross amount the customer paid). Optional description. **RF01** also requires a VAT rate; Fatturino derives taxable + VAT via `VatSplit`. **RF19** stores only gross (no VAT columns). Day `total_cents` is the sum of sale gross amounts.
4. CSV export for the accountant stays **aggregated** (RF01 by date + VAT rate; RF19 one row per day). No automatic email.
5. UI lives under **Fisco → Corrispettivi** with a permanent disclaimer that this register does not replace telematic obligations.

## Consequences

- Tables `daily_receipts` / `daily_receipt_lines` (sale lines with `gross_cents`, optional `description`, nullable `vat_rate`).
- Sidebar entry next to Versamenti F24.
- Future AdE / A-Cube Smart Receipts / RT integrations remain a separate ADR and must not reuse this module as a silent “send” path without an explicit product decision.
