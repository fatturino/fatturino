<?php

use App\Enums\VatRate;
use App\Support\VatSplit;

it('splits a gross amount into taxable and VAT for 22 percent', function () {
    expect(VatSplit::fromGross(12200, VatRate::R22))->toBe([
        'taxable_cents' => 10000,
        'vat_cents' => 2200,
    ]);
});

it('splits a one-cent gross amount without losing the cent', function () {
    $split = VatSplit::fromGross(1, VatRate::R22);

    expect($split['taxable_cents'] + $split['vat_cents'])->toBe(1)
        ->and($split['taxable_cents'])->toBeGreaterThanOrEqual(0)
        ->and($split['vat_cents'])->toBeGreaterThanOrEqual(0);
});

it('keeps the full gross as taxable when the rate has no percent', function () {
    expect(VatSplit::fromGross(5000, VatRate::N4))->toBe([
        'taxable_cents' => 5000,
        'vat_cents' => 0,
    ]);
});
