# MCP ↔ REST ability parity

Durable rule: machine-facing **domain abilities** on MCP and on Sanctum `/api/v1` move together.

## Rule

- If you add, change, or remove a product ability for integrations (contacts, self-invoices, later document types, …), ship **both** channels in the same change: MCP tool(s) and matching `/api/v1` route(s) + `ApiAbility` + settings UI + tests.
- Keep the same safety posture on both sides (e.g. draft-only create, no validate-XML / send-SDI / email unless both channels get that ability on purpose).
- Prefer shared domain actions/presenters (`SaveSelfInvoice`, `App\Support\SelfInvoicePresenter`, …) so MCP and REST do not drift.
- Register MCP-selectable cases on `ApiAbility::mcpCases()` / `mcpToolMap()` and merge them into Passport `tokensCan` (in addition to `mcp:use`).

## Not the same as auth stacks

| Channel | Auth | Permission grain |
| --- | --- | --- |
| MCP | Passport OAuth, floor `mcp:use` + domain ability scopes chosen at consent | Tools filtered/gated by those scopes |
| REST | Sanctum PAT + `ApiAbility` + `ability:` middleware | Per-route abilities |

Parity means **same domain capability strings** (`contacts:read`, …), not identical token formats. `ateco:read` and `sales-invoices:write` stay REST-only until deliberately promoted to MCP.

## Exceptions

- First-party-only or legacy REST helpers that are not MCP product surface (today: `ateco:read`, and REST-only `sales-invoices:write` until MCP gains a sales tool) may exist on one side until deliberately promoted.
- OpenAPI/SDI webhooks and browser session auth are out of this parity rule.

## Review smell

A PR that adds an MCP tool without a REST twin (or a new `ApiAbility`/endpoint without the MCP tool for the same domain action), without an explicit exception in the PR, is incomplete.

## Sources

- [2026-12-14 Sanctum API keys](../decisions/2026-12-14-sanctum-api-keys.md)
- [2026-11-16 MCP OAuth Passport](../decisions/2026-11-16-mcp-oauth-passport.md)
- [2026-12-15 MCP consent abilities](../decisions/2026-12-15-mcp-consent-abilities.md)
