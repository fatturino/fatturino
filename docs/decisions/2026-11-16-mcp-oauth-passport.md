# MCP product server with Passport OAuth

## Context

AI agents need a first-party way to create draft autofatture on every Fatturino
instance (self-hosted and cloud) without sending documents to SDI. Manual
Sanctum personal access tokens would work for private tooling but force users to
paste secrets into clients. Product use needs a browser consent step that shows
which client is asking.

## Decision

Ship a web MCP server in the main `fatturino` app with `laravel/mcp`, protected
by Laravel Passport OAuth 2.1 (PKCE, dynamic client registration via
`Mcp::oauthRoutes()`, scope `mcp:use`).

- Endpoint: `POST /mcp` with middleware `auth:api` and `throttle:mcp`.
- Consent view: branded `mcp.authorize` showing client name, redirect URI, and
  logged-in user before Approva/Rifiuta.
- Settings page `settings.mcp` lists non-revoked tokens and supports revoke.
- First tools: `search_contacts` and `create_self_invoice` (draft only via
  `SaveSelfInvoice`; no validate-xml / send-sdi tools).
- Self-hosted is the primary path: one DB, Passport keys in `storage/oauth-*.key`,
  MCP at `{APP_URL}/mcp`.
- Cloud uses the same code; `InitializeTenancyByDomain` wraps MCP/OAuth discovery
  routes when `FATTURINO_CLOUD=true`. OAuth tables live in the tenant DB. Shared
  signing keys are acceptable because access-token rows are tenant-scoped.
- Passport `POST /oauth/token` is throttle-only (not `web`/`api`); Cloud must attach
  `InitializeTenancyByDomain` to `passport.token` (and `passport.device.code`) or
  the code exchange runs on the central connection and 500s after consent.
- Passport keys are pinned with `Passport::loadKeysFrom(storage_path())` at boot so
  Stancl's `suffix_storage_path` cannot make `/mcp` look under
  `storage/tenant{id}/oauth-*.key` and 500.
- Desktop MCP clients need private-use redirect schemes (`cursor`, `claude`,
  `vscode`) allowlisted in `config/mcp.php` `custom_schemes`.
- Sanctum remains for existing first-party `/api/v1` session/API use; MCP auth is
  Passport only.

## Consequences

- New production dependencies: `laravel/mcp`, `laravel/passport`.
- Operators must run Passport migrations and `passport:keys` (self-hosted) or
  equivalent provisioning for cloud tenants; keys stay in the central
  `storage/oauth-*.key` (or `PASSPORT_*_KEY` env), not per-tenant storage.
- MCP clients discover OAuth metadata and complete browser login/consent; users
  can revoke access without rotating a pasted PAT.
- Expanding MCP beyond draft autofatture requires new tools and renewed review;
  SDI send stays out of MCP by design for this decision.
- Domain capabilities on MCP and `/api/v1` stay in lockstep (same product
  abilities; separate auth). See Sanctum API keys ADR and
  [mcp-rest-ability-parity](../agent-memory/mcp-rest-ability-parity.md).
