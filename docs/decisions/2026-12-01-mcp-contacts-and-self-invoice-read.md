# MCP tools: create contacts and read self-invoices

## Context

The product MCP server shipped with Passport OAuth and two tools: search
contacts and create draft self-invoices (`2026-11-16-mcp-oauth-passport`). Agents
could not create a missing supplier contact or inspect existing autofatture
before drafting a new one. Expanding the tool surface required a deliberate
review; SDI send remains out of scope.

## Decision

Add three MCP tools on `FatturinoServer`, still under scope `mcp:use`:

- `CreateContactTool` — same validation as the UI contact form (`name` +
  `country` required; optional tax/address fields); always stores
  `is_supplier = true`.
- `ListSelfInvoicesTool` — filterable list (year, status, document type,
  contact, search, limit); header fields only; money in euros.
- `GetSelfInvoiceTool` — one self-invoice by id with lines; money in euros.

Do not add validate-XML or send-SDI tools. Do not change the existing create
self-invoice response shape in this decision (create still returns stored
cent totals as before).

## Consequences

- Agents can resolve a missing supplier, review past autofatture, then create a
  draft without opening the UI.
- Public MCP contract grows; clients must reload tools after deploy.
- User docs (`fatturino-cloud` MCP docs) and the OAuth consent copy mention the
  wider capability set.
- Further MCP writes (update/delete contacts or documents, SDI) need a new ADR.
