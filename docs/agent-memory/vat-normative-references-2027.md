# VAT normative references (Testo Unico 2027)

From **2027-01-01**, invoice wording follows the Testo Unico IVA (**D.Lgs. 10/2026**) and, for RF19 forfettario, the TUIR (**D.Lgs. 117/2026** artt. 232–243). Natura/TD **codes** stay the same; only legal citations in free text change.

## Implementation

- Catalog: `App\Support\VatNormativeReferences` (cutoff `2027-01-01`, selected by **document date**).
- Wired through: `FiscalRegimePolicy` (RF19 notes + `RiferimentoNormativo`), XML services, `VatRate::label()`, PDF disclaimers (`app.pdf.*_tu`).
- Official Natura/RF19 descriptions: AdE **Specifiche tecniche 1.10** Allegato A (published 20/11/2026, usable from 11/01/2027). Tracciato remains retrocompatible; old citations are a formal (non-sanctionable) issue per AdE FAQ 27/11/2026 if the VAT treatment is correct.

## Out of scope (current product)

- **RF21** (ODV/APS forfettario art. 86 D.Lgs. 117/2017): not enabled in `FiscalRegime`.
- Writing `RiferimentoNormativo` for every Natura (only bollo N1 + RF19 today).
- Forced upgrade of the FatturaPA PHP library XSD to 1.2.4.

## Watch: reverse charge N6.5 / N6.6 / N6.8

Sector analysis flags that reverse charge for mobile phones, consumer electronics, and energy (**N6.5, N6.6, N6.8**) may apply only through **31/12/2026** unless Italy extends it nationally. Separate from wording updates; revisit before offering those rates as defaults in 2027+.
