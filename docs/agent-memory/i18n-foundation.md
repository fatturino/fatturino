# i18n foundation

Durable rules and residual inventory for Fatturino localization (European expansion / non-Italian operators working in Italy).

## Policy

- **Mechanism:** native Laravel only — `__('app…')` and PHP arrays under `lang/{locale}/`. No `laravel-lang`, no JS i18n packages (UI is Blade + Livewire SFC + Alpine inline).
- **Source of truth:** Italian (`it`). English (`en`) follows. When adding a key, add it to `lang/it/…` first, then mirror in `lang/en/…`.
- **Default locale:** `config/app.php` → `env('APP_LOCALE', 'it')`; fallback `en`. `.env.example` must match (`APP_LOCALE=it`, `APP_FALLBACK_LOCALE=en`).
- **Fiscal AdE wording:** official code labels (RF/MP/TC, regime names, etc.) may stay Italian in EN catalogs when translation would confuse operators or compliance.
- **Per-user language switcher:** authenticated users set `users.preferred_locale` (`it` / `en`) from the company menu; `SetLocale` middleware applies it on the web stack. Guest/login stays on `APP_LOCALE`.
- **Out of scope (until a later decision):** tenant-level locale, new locales (fr/de/es), mass extraction PRs beyond this inventory.

## Current state (verified)

| Area | Status |
| --- | --- |
| Catalogs | `lang/it/` and `lang/en/` (`app`, `auth`, `pagination`, `passwords`, `validation`) plus `lang/vendor/fe-openapi/` |
| `lang/it/app.php` | ~1300+ leaf keys (incl. current dashboard page keys under `app.dashboard.*`) |
| `lang/en/app.php` | All IT keys present; ~13 EN-only orphans under `proforma.*` / `dashboard.payments_overdue` (harmless; do not delete without a usage audit) |
| `__()` usage | Shell nav, dashboard page + components (incl. payment-reminder Alpine island), F24, receipts, API keys, many enums/status labels |
| Runtime switching | Per-user `preferred_locale` via `SetLocale` middleware; default still env/config |
| Switcher UI | Company menu (`shell/user-menu`) → `POST locale.update` |
| Frontend JS bundle | No UI strings (`resources/js/posthog.js` only); Alpine copy lives inside Blade (`@js(__())` for dashboard reminders) |

## Residual inventory (extract in later PRs)

Order is suggested priority (user impact / centralization), not a commitment to one mega-PR.

### P1 — Controllers / Actions flash and validation (~50–80)

Hardcoded Italian toasts, `ValidationException`, `abort_unless` messages. Almost no `__()` under `app/Http/` today.

Notable paths:

- `app/Http/Controllers/Concerns/HandlesXmlSdiWorkflow.php`
- `app/Http/Controllers/Concerns/HandlesDocumentEmail.php`
- `app/Http/Controllers/SalesInvoicesController.php`
- `app/Http/Controllers/SelfInvoicesController.php`
- `app/Http/Controllers/CreditNotesController.php`
- `app/Http/Controllers/ProformaInvoicesController.php`
- `app/Http/Controllers/ServicesController.php`
- `app/Http/Controllers/EmailSettingsController.php`
- `app/Actions/Save*Invoice.php`, `CreateSelfInvoiceReversal.php`, `ManageOpenApiSettings.php` (mix of `__('fe-openapi::…')` and literals)

### P2 — Alpine islands in Blade (~80–150)

Highest concentration: `resources/views/components/documents/document-action-center.blade.php`.

Also check: `resources/views/mcp/authorize.blade.php`, parts of `settings/openapi.blade.php`, `settings/sequences.blade.php`, `invoice-form/action-bar.blade.php`.

### P3 — Livewire page SFCs still without `__()` (12)

Under `resources/views/pages/` (dashboard done — `pages/dashboard.blade.php` + `components/dashboard/*`):

- `documents/sales/form.blade.php`
- `documents/purchase/form.blade.php`
- `documents/self-invoice/form.blade.php`
- `documents/credit-note/form.blade.php`
- `documents/proforma/form.blade.php`
- `documents/index.blade.php`
- `contacts/index.blade.php`, `contacts/create.blade.php`, `contacts/edit.blade.php`
- `setup.blade.php`
- `settings/advanced.blade.php`, `settings/invoice.blade.php`, `settings/mcp.blade.php`

Include `#[Title('…')]` attributes and PHP-block user messages in the same files.

### P4 — Fiscal enums still hardcoded (~80–100)

Prefer `__()` where labels are UI chrome; keep official AdE strings Italian when intentional.

Examples: `FiscalRegime`, `FundType`, `PaymentMethod`, `PaymentTerms`, `SalesDocumentType`, `VatPayability`.

Already partly translated: `InvoiceStatus`, `SdiStatus`, `PaymentStatus`, `ProformaStatus`, daily-receipt / F24 enums, `ApiAbility`.

### P5 — In-app notifications (~10–20)

`app/Services/InAppNotificationDispatcher.php` (and related job paths): titles/bodies such as SDI accepted, purchase received, email sent.

### P6 — Sweep leftovers

Remaining Blade literals outside dashboard, mail branding already mostly under `app.email.*`.

## How to extend safely

1. Add keys under the matching section in `lang/it/app.php`.
2. Mirror in `lang/en/app.php` (English when ready; Italian stub acceptable temporarily).
3. Replace the literal with `__('app.section.key')` (or nested key path).
4. Prefer small PRs by layer (P1, then P2, …) so diffs stay reviewable.
5. After catalog edits, confirm every IT leaf key exists in EN (flatten-and-diff both `app.php` files).

## Related

- Locale config: `config/app.php` (`locale`, `fallback_locale`, `available_locales`)
- Middleware: `App\Http\Middleware\SetLocale`
- Locale-aware UI smoke: `tests/Feature/SidebarTest.php`, `tests/Feature/UserMenuTest.php`, `tests/Feature/LocalePreferenceTest.php`, `tests/Feature/DashboardTest.php` (EN chrome)
