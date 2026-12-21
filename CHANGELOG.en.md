# Changelog

[Versione italiana](CHANGELOG.md)

All notable changes to the Fatturino project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en-US/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/).

---

## [Unreleased]

### Added

- German locale (`de`) for germanophone operators (South Tyrol): `lang/de/*` catalogs, IT/EN/DE switcher in the company menu, DE flag.
- Language switcher (Italian / English / Deutsch) in the company navbar menu; preference is stored on the user profile.
- Sanctum API keys (Bearer) with `fatt_` prefix, name, expiry, and abilities, managed under Settings → API keys.
- Ability checks on `/api/v1` endpoints; first-party session auth stays unrestricted by abilities.
- REST MCP-parity endpoints: contact search/create (`contacts:read` / `contacts:write`) and self-invoice list/get/create-draft (`self-invoices:read` / `self-invoices:write`), alongside `ateco:read` and `sales-invoices:write`.
- MCP OAuth consent lets users pick domain abilities (same strings as API keys); tools are filtered accordingly.
- Rate limit on `/api/v1` (120 req/min per token/user; 30/min per unauthenticated IP).

### Changed

- EN i18n inventory closed (controller flashes, Alpine islands, Livewire document/contact/setup/settings pages, fiscal enums, in-app notifications, document components): user-facing copy via `__()` with IT+EN+DE catalogs.
- Dashboard (Today page + components, including the Alpine payment-reminder modal) uses `__()` / IT+EN+DE catalogs.
- i18n foundation: Italian as source locale (`APP_LOCALE=it` in `.env.example`); EN and DE catalogs keyed to match IT; status in `docs/agent-memory/i18n-foundation.md`.
- MCP tokens with only `mcp:use` no longer expose tools: re-authorize and select at least one ability.

### Security

- Bumped `phpseclib/phpseclib` (4.0.4 → 4.0.5) to address recent advisories (SFTP, AES-GCM, ReDoS, and related).

## [0.2.1] - 2026-12-16

### Fixed

- ATECO code search in Company settings no longer returns 401: it uses the authenticated web session instead of Sanctum SPA cookie auth.

## [0.2.0] - 2026-12-16

### Added

- Local receipts register under Tax (flat register): one row per sale with automatic Fatturino progressive number, SaaS transaction number, notes; full-width form; detail CSV for the accountant (date, progressive, description, taxable, rate, VAT, total, transaction, notes). RF01 with automatic VAT split, RF19 amount only. Does not send anything to the Italian Revenue Agency.

### Changed

- Upgraded to Laravel 13 (PHP 8.3+): request-forgery middleware, JSON session serialization, and cache that does not unserialize arbitrary classes. Existing sessions require a fresh login after deploy.

## [0.1.2] - 2026-12-04

### Changed

- In Cloud, when email/OpenAPI/backup are platform-managed, settings no longer show environment-variable or infrastructure notices; sender/templates, SDI status, and archive downloads remain available.
- In Cloud, browser visits to an unknown host redirect to `fatturino.it` instead of raising a tenancy identification error.

## [0.1.1] - 2026-12-04

### Added

- In platform-managed backup mode: separate download of current documents and logos, in addition to the database backup download.
- Contributors section in the README, with the first recognized contribution.
- Pinned sidebar footer with Codebits branding (site link) and the current app version.

### Changed

- Runtime version (`config('app.version')`) is read from the `VERSION` file instead of `APP_VERSION`.

## [0.1.0] - 2026-12-04

### Changed

- Alignment release for SemVer and Docker/GHCR version pins against the already shipped product state.

## [0.0.1] - 2026-12-04

First public product baseline. Before this version there was no real versioning: the current product state is treated as already released here.

### Added

- Italian electronic invoicing application: sales invoices, self-invoices, credit notes, pro formas, purchase invoices, and configurable sequences.
- Fattura Elettronica XML generation, local validation, and download, with courtesy PDFs for supported documents.
- SDI submission and reception through the integrated OpenAPI provider.
- Payments on sales and purchase documents, with manually initiated, server-validated payment reminders.
- Customer/supplier contacts, company fiscal data, VAT settings, invoicing settings, and email templates.
- ATECO 2025 catalog with forfettario profitability coefficients.
- Fattura24 contact CSV import and XML import for sales, purchase, and self-invoice documents.
- Reversal of sent TD17, TD18, and TD19 self-invoices via a linked negative draft, without automatic SDI submission.
- MCP server with OAuth authentication (Laravel Passport) for AI integrations.
- Operations dashboard with fiscal-year overview and indicators.
- Scheduled S3-compatible backups, including listing and download of managed archives.
- Guided setup wizard for self-hosted instances.
- Opt-in Cloud mode on the same AGPL codebase (tenancy, entitlement, system notices), without requiring the Cloud control plane for self-hosting.
- Open-source contribution, conduct, security, issue, and pull-request guidance.

### Changed

- TD17, TD18, and TD19 self-invoice reversals now link the erroneous communication number/date and IdSdI separately; the official IdSdI is saved from SDI notifications and recovered from historical logs when available.
- Standardized frontend dependency installation on Bun and removed the npm lockfile.

### Security

- Restricted SMTP and S3 connection tests using the existing environment capabilities.
- Prevented provider exception details from being returned to browsers during email, reminder, SMTP, and S3 failures.
- Added locked dependency audits to continuous integration.
