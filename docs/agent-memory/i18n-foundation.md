# i18n foundation

Durable rules for Fatturino localization (Italian fiscal operators; EN for non-Italian speakers; DE for Südtirol / germanophone operators in Italy).

## Policy

- **Mechanism:** native Laravel only — `__('app…')` and PHP arrays under `lang/{locale}/`. No `laravel-lang`, no JS i18n packages (UI is Blade + Livewire SFC + Alpine inline).
- **Source of truth:** Italian (`it`). English (`en`) and German (`de`) follow. When adding a key, add it to `lang/it/…` first, then mirror in `lang/en/…` and `lang/de/…`.
- **Default locale:** `config/app.php` → `env('APP_LOCALE', 'it')`; fallback `en`. `.env.example` must match (`APP_LOCALE=it`, `APP_FALLBACK_LOCALE=en`).
- **Available locales:** `it`, `en`, `de` (`config('app.available_locales')`).
- **Fiscal AdE wording:** official code labels (RF/MP/TC, regime names, fund institute names, etc.) may stay Italian in EN/DE catalogs when translation would confuse operators or compliance.
- **Per-user language switcher:** authenticated users set `users.preferred_locale` (`it` / `en` / `de`) from the company menu; `SetLocale` middleware applies it on the web stack. Guest/login stays on `APP_LOCALE`.
- **Livewire `#[Title]`:** attribute values must be constant expressions — never `__()` inside `#[Title(…)]`. Use a `title(): string` method that returns `__()` instead.
- **Out of scope (until a later decision):** tenant-level locale, French (`fr`) and other locales, marketing rewrite.

## Current state (verified)

| Area | Status |
| --- | --- |
| Catalogs | `lang/it/`, `lang/en/`, `lang/de/` (`app`, `auth`, `pagination`, `passwords`, `validation`) plus `lang/vendor/fe-openapi/{it,en,de}/` |
| `lang/it/app.php` | ~1948 leaf keys (source of truth) |
| `lang/en/app.php` | All IT keys present; ~13 EN-only orphans under `proforma.*` / `dashboard.payments_overdue` (harmless) |
| `lang/de/app.php` | All IT keys present; same ~13 EN-only orphans mirrored; UI chrome in German |
| `__()` usage | Shell, dashboard, documents (pages + action center + invoice-form components), contacts, setup, settings, F24, receipts, API keys, flash/workflow, fiscal enums, in-app notifications |
| Runtime switching | Per-user `preferred_locale` via `SetLocale`; default still env/config |
| Switcher UI | Company menu (`shell/user-menu`) → `POST locale.update`; flags via `x-locale-flag` (`it` / `en` / `de`) |
| Frontend JS bundle | No UI strings (`resources/js/posthog.js` only); Alpine copy from Blade (`@js(__())` / i18n objects) |

## Inventory status

EN residual inventory (P1–P6) is **closed** for the surfaces listed above:

| Slice | Scope |
| --- | --- |
| P1 | Controllers / Actions flash, validation, abort / JSON messages → `app.flash.*` + domain keys |
| P2 | Alpine islands (`document-action-center`, MCP authorize, openapi/sequences settings, action-bar) |
| P3 | Livewire document/contact/setup/settings pages |
| P4 | Fiscal enums (`FiscalRegime`, `FundType`, `PaymentMethod`, `PaymentTerms`, `SalesDocumentType`, `VatPayability`) → `app.enums.*` |
| P5 | `InAppNotificationDispatcher` → `app.notifications.in_app.*` |
| P6 | Document form components, history, SDI banners, import dropzone; IT/EN leaf parity |

Minor leftovers may remain (country name lists, brand `alt`, raw DB event names). Prefer `__()` + catalog keys when touching those areas later.

## How to extend safely

1. Add keys under the matching section in `lang/it/app.php`.
2. Mirror in `lang/en/app.php` and `lang/de/app.php`.
3. Replace the literal with `__('app.section.key')` (or nested key path).
4. Prefer small PRs by layer so diffs stay reviewable.
5. After catalog edits, confirm every IT leaf key exists in EN and DE (flatten-and-diff).
6. Prefer assertions via `__('…')` in feature tests so locale-safe copy changes do not break suites.

## Related

- Locale config: `config/app.php` (`locale`, `fallback_locale`, `available_locales`)
- Middleware: `App\Http\Middleware\SetLocale`
- Locale-aware UI smoke: `tests/Feature/SidebarTest.php`, `tests/Feature/UserMenuTest.php`, `tests/Feature/LocalePreferenceTest.php`, `tests/Feature/DashboardTest.php` (EN + DE chrome)
