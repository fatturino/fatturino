<?php

use App\Enums\AtecoCode;

beforeEach(function () {
    AtecoCode::clearCache();
});

it('returns a single forfettario coefficient for an unambiguous leaf', function () {
    expect(AtecoCode::coefficienti('62.10.00'))->toBe([67])
        ->and(AtecoCode::coefficiente('62.10.00'))->toBe(67);
});

it('returns every possible coefficient for an ambiguous leaf', function () {
    expect(AtecoCode::coefficienti('18.12.00'))->toBe([67, 78])
        ->and(AtecoCode::coefficiente('18.12.00'))->toBeNull();
});

it('returns an empty list for an unknown code', function () {
    expect(AtecoCode::coefficienti('unknown-code'))->toBe([])
        ->and(AtecoCode::coefficiente('unknown-code'))->toBeNull();
});

it('aggregates descendant leaf coefficients for a non-leaf code', function () {
    expect(AtecoCode::coefficienti('62'))->toBe([67])
        ->and(AtecoCode::coefficiente('62'))->toBe(67);
});

it('stores allowed coefficients on every sottocategoria leaf', function () {
    $leaves = AtecoCode::byLevel(AtecoCode::LEVEL_SOTTOCATEGORIA);
    $allowed = AtecoCode::COEFFICIENTI_AMMESSI;

    expect($leaves)->toHaveCount(1290);

    foreach ($leaves as $leaf) {
        $coeffs = $leaf['coefficienti_redditivita'] ?? null;
        expect($coeffs)->toBeArray()->not->toBeEmpty();
        foreach ($coeffs as $value) {
            expect($allowed)->toContain($value);
        }
    }
});
