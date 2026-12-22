<?php

use App\Enums\VatRate;
use App\Support\VatNormativeReferences;

test('uses testo unico from cutoff date inclusive', function () {
    expect(VatNormativeReferences::usesTestoUnico('2026-12-31'))->toBeFalse();
    expect(VatNormativeReferences::usesTestoUnico('2027-01-01'))->toBeTrue();
    expect(VatNormativeReferences::usesTestoUnico('2027-06-15'))->toBeTrue();
});

test('stamp duty and forfettario notices switch on cutoff', function () {
    expect(VatNormativeReferences::stampDutyReference('2026-06-01'))
        ->toBe(VatNormativeReferences::STAMP_DUTY_REFERENCE_LEGACY);
    expect(VatNormativeReferences::stampDutyReference('2027-01-01'))
        ->toBe(VatNormativeReferences::STAMP_DUTY_REFERENCE_TU);

    expect(VatNormativeReferences::forfettarioVatNotice('2026-06-01'))
        ->toBe(VatNormativeReferences::FORFETTARIO_VAT_NOTICE_LEGACY);
    expect(VatNormativeReferences::forfettarioVatNotice('2027-01-01'))
        ->toBe(VatNormativeReferences::FORFETTARIO_VAT_NOTICE_TU);

    expect(VatNormativeReferences::forfettarioWithholdingNotice('2026-06-01'))
        ->toBe(VatNormativeReferences::FORFETTARIO_WITHHOLDING_NOTICE_LEGACY);
    expect(VatNormativeReferences::forfettarioWithholdingNotice('2027-01-01'))
        ->toBe(VatNormativeReferences::FORFETTARIO_WITHHOLDING_NOTICE_TU);
});

test('vat rate labels cite testo unico articles from 2027', function () {
    expect(VatRate::N1->label('2026-12-31'))->toContain('art. 15');
    expect(VatRate::N1->label('2027-01-01'))->toContain('art. 29');

    expect(VatRate::N2_1->label('2026-12-31'))->toContain('7-septies');
    expect(VatRate::N2_1->label('2027-01-01'))->toContain('D.Lgs. 10/2026');

    expect(VatRate::N3_2->label('2026-12-31'))->toContain('intracomunitarie');
    expect(VatRate::N3_2->label('2027-01-01'))->toContain('intraunionali');
});

test('forfettario notices stay within riferimento normativo length', function () {
    expect(mb_strlen(VatNormativeReferences::FORFETTARIO_VAT_NOTICE_TU))->toBeLessThanOrEqual(100);
    expect(mb_strlen(VatNormativeReferences::STAMP_DUTY_REFERENCE_TU))->toBeLessThanOrEqual(100);
});
