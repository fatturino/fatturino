# Daily receipts register — local tracking + CSV export

Status: Accepted

## Context

Users who sell digitally (e.g. multiple SaaS) need a simple receipts register (`corrispettivi`) to send to their accountant. Fatturino already tracks F24 payments manually without AdE filing. Electronic corrispettivi (RT / Server-RT / AdE-approved software) are a separate fiscal channel from SDI and are out of product scope for now.

Fatturino exposes only `RF01` (ordinario) and `RF19` (forfettario) as selectable company regimes.

Code and schema use English names (`DailyReceipt`, `daily_receipts`, `/receipts`). Italian UI copy keeps the fiscal term “Corrispettivi”.

## Decision

1. Daily receipt entries are **local tracking records only**. The product never transmits corrispettivi to AdE, never acts as RT/Server-RT/MF1-MF2, and never claims telematic compliance.
2. The register is **flat**: one database row per sale, each with its own `date`. There is no “one closure per calendar day” constraint.
3. Fatturino assigns an immutable **`progressive_number`** per `progressive_year` (year of the sale date) on insert (`max+1`, order of arrival). SaaS `transaction_number` values may collide across platforms; the progressive number is Fatturino’s unique sequence.
4. Intake fields per sale: date, description (free text), gross total, optional transaction number, optional notes. **RF01** also requires a VAT rate; Fatturino derives taxable + VAT via `VatSplit`. **RF19** stores only gross (VAT columns empty in CSV).
5. CSV export for the accountant is **one Excel row per sale**: `data;numero_progressivo;descrizione;imponibile;aliquota;importo_iva;totale;numero_transazione;note`. No automatic email.
6. UI lives under **Fisco → Corrispettivi** with a permanent disclaimer that this register does not replace telematic obligations. Create form is full-width multi-row; edit is a single sale.

## Consequences

- Table `daily_receipts` only (no `daily_receipt_lines`).
- Sidebar entry next to Versamenti F24.
- Future AdE / A-Cube Smart Receipts / RT integrations remain a separate ADR and must not reuse this module as a silent “send” path without an explicit product decision.
