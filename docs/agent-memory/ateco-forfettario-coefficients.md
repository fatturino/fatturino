# ATECO 2025 and forfettario profitability coefficients

## Where the catalog lives

ATECO codes are **not** in the database. The catalog is the static file `resources/data/ateco-2025.json`, read by `App\Enums\AtecoCode`. Deploying a new app build updates every Cloud tenant and self-hosted install; no `tenants:migrate` / `tenants:seed` is required for coefficient changes.

Company settings still store only ATECO **2025** code strings (`company_ateco_codes`). UI and API never expose ATECO 2007 codes.

## How coefficients are attached

Official flat-rate coefficients come from Allegato 4 of L. 190/2014 (still keyed to ATECO **2007**). Until a new table based on ATECO 2025 is approved, D.Lgs. 81/2025 art. 1 requires using the ISTAT correspondence to the matching 2007 activity.

On each `Sottocategoria` leaf the JSON field `coefficienti_redditivita` holds one or more percent integers from `{40, 54, 62, 67, 78, 86}`:

- one value when the 2007 mapping is unambiguous;
- several values when one 2025 leaf maps to 2007 activities in different Allegato 4 groups (~191 leaves).

Helpers: `AtecoCode::coefficienti($codice)` (list) and `AtecoCode::coefficiente($codice)` (single value or `null` if missing/ambiguous). Non-leaf codes aggregate unique values from descendant leaves.

Company settings UI search uses the authenticated web route `GET /company-settings/ateco/search` (session `auth`), so the Alpine picker does not depend on Sanctum SPA stateful domains. Token/API clients keep `GET /api/v1/ateco/search` behind `auth:sanctum`. Both endpoints return `coefficienti` and `coefficiente` alongside `code` / `description` (title only). Selected ATECO chips show the percentage(s) so flat-rate users always see the coefficient next to each code.

## Provenance

Leaf coefficients were generated from the open dataset published by Lieve (CC BY 4.0), which reformats ISTAT ATECO 2025 / correspondence tables and Allegato 4 without changing codes or coverage. Attribution: “Lieve, dati aperti sul regime forfettario” (https://lieveforfettario.com/dati-aperti/) and ISTAT.

## Out of scope here

Spannometric tax estimation UI and any automatic pick among ambiguous coefficients stay separate; ambiguous leaves must not silently pick a “primary” percentage.
