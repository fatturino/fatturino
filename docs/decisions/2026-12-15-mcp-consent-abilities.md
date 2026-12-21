# MCP OAuth consent selects domain abilities

## Context

MCP access used a single Passport scope `mcp:use`, so every authorized client
received every registered tool. REST `/api/v1` already exposes per-ability
Sanctum scopes (`ApiAbility`). Third-party and AI integrations need the same
least-privilege selection at MCP consent time.

## Decision

- Keep Passport floor scope `mcp:use` (required by laravel/mcp discovery/DCR).
- At OAuth consent, show switches for MCP domain abilities aligned with
  `ApiAbility::mcpCases()` (`contacts:read|write`, `self-invoices:read|write`).
- Approve writes `mcp:use` plus the selected abilities onto the access token.
- Always show consent (no silent re-approve) so abilities can be changed by
  revoking and re-authorizing.
- Filter `tools/list` and gate `tools/call` with `tokenCan` on those abilities.
- Tokens with only `mcp:use` expose no tools until re-authorization.
- Rate-limit `/api/v1` (120/min per token/user, 30/min per IP); keep MCP at
  60/min per token and 10/min per IP.

## Consequences

- Existing MCP connections must re-authorize and pick at least one ability.
- MCP ↔ REST parity now includes matching Passport scope strings for domain
  abilities (auth stacks remain separate).
- Settings → Connessioni MCP shows domain abilities and warns on legacy tokens.

## Sources

- [mcp-rest-ability-parity](../agent-memory/mcp-rest-ability-parity.md)
- [2026-11-16 MCP OAuth Passport](2026-11-16-mcp-oauth-passport.md)
- [2026-12-14 Sanctum API keys](2026-12-14-sanctum-api-keys.md)
