# Sanctum API keys for external REST integrations

## Context

Third-party software needs machine access to `/api/v1` without a browser session.
MCP already uses Passport OAuth (browser consent). Sanctum was already guarding
`/api/v1` for first-party session use, and `personal_access_tokens` existed unused.
`User` cannot use both Passport and Sanctum `HasApiTokens` traits (method and
`$accessToken` conflicts).

## Decision

- Ship Sanctum personal access tokens for REST integrations: multiple keys per
  user, optional `expires_at`, abilities from `App\Enums\ApiAbility`.
- Keep Passport exclusively for MCP OAuth; do not use Passport PATs for `/api/v1`.
- Add `App\Models\Concerns\HasSanctumApiTokens` on `User` (`apiTokens()`,
  `createApiToken()`, `withSanctumAccessToken`) and register
  `App\Auth\SanctumGuard` so Sanctum recognizes that concern without breaking
  Passport's `OAuthenticatable::withAccessToken(?ScopeAuthorizable)`.
- Enforce abilities with `ability:` middleware on API routes. Session /
  TransientToken first-party auth keeps full access (no ability checklist).
- Manage keys in settings UI (`settings.api-keys`), secret shown once at create.
- UI lists only abilities wired to live endpoints. Current REST surface (MCP
  parity plus prior endpoints): `ateco:read`, `contacts:read`,
  `contacts:write`, `sales-invoices:write`, `self-invoices:read`,
  `self-invoices:write`. Broader domain map (other document types, SDI, email)
  stays roadmap, not selectable yet.

## Consequences

- External clients use `Authorization: Bearer fatt_{secret}` (Sanctum
  `token_prefix` default `fatt_`; plain token has no `id|` prefix).
- New ADR-related docs: this record; MCP ADR remains authoritative for OAuth.
- Expanding `/api/v1` requires new `ApiAbility` cases, route middleware, UI
  checkboxes, and tests in the same change.
- Cloud tenancy continues to wrap the `api` middleware group; no fiscal-domain
  Cloud gates introduced.
