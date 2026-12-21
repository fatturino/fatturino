<?php

namespace App\Support;

use DateTimeInterface;

class FiscalRegimePolicy
{
    public const FORFETTARIO_VAT_RATE = 'N2.2';

    /** @deprecated Use VatNormativeReferences::forfettarioVatNotice() with document date */
    public const FORFETTARIO_VAT_NOTICE = VatNormativeReferences::FORFETTARIO_VAT_NOTICE_LEGACY;

    /** @deprecated Use VatNormativeReferences::forfettarioWithholdingNotice() with document date */
    public const FORFETTARIO_WITHHOLDING_NOTICE = VatNormativeReferences::FORFETTARIO_WITHHOLDING_NOTICE_LEGACY;

    public const STAMP_DUTY_DESCRIPTION = 'Marca da bollo';

    public const STAMP_DUTY_AMOUNT_CENTS = 200;

    public const STAMP_DUTY_THRESHOLD = 77.47;

    public const STAMP_DUTY_VAT_RATE = 'N1';

    /** @deprecated Use VatNormativeReferences::stampDutyReference() with document date */
    public const STAMP_DUTY_REFERENCE = VatNormativeReferences::STAMP_DUTY_REFERENCE_LEGACY;

    public static function supportsWithholdingTax(?string $fiscalRegime): bool
    {
        return $fiscalRegime !== 'RF19';
    }

    public static function supportsVatOperations(?string $fiscalRegime): bool
    {
        return $fiscalRegime !== 'RF19';
    }

    public static function supportsSelfInvoices(?string $fiscalRegime, bool $rf19SelfInvoicesEnabled): bool
    {
        if ($fiscalRegime !== 'RF19') {
            return true;
        }

        return $rf19SelfInvoicesEnabled;
    }

    public static function requiresForfettarioLegalNotice(?string $fiscalRegime): bool
    {
        return $fiscalRegime === 'RF19';
    }

    public static function normalizeDocumentPayload(array $payload, ?string $fiscalRegime): array
    {
        if ($fiscalRegime !== 'RF19') {
            return $payload;
        }

        $payload['withholding_tax_enabled'] = false;
        $payload['withholding_tax_percent'] = null;
        $payload['split_payment'] = false;
        $payload['vat_payability'] = 'I';
        $payload['notes'] = self::appendForfettarioLegalNotices(
            $payload['notes'] ?? null,
            $payload['date'] ?? null,
        );

        return $payload;
    }

    public static function normalizeStampDutyPayload(array $payload, array $lines, ?string $fiscalRegime): array
    {
        $applied = (bool) ($payload['stamp_duty_applied'] ?? false);

        if ($fiscalRegime === 'RF19') {
            $operationsTotal = array_sum(array_map(function (array $line): float {
                $gross = (float) ($line['quantity'] ?? 0) * (float) ($line['unit_price'] ?? 0);
                $discount = (float) ($line['discount_percent'] ?? 0);

                return $gross * (1 - ($discount / 100));
            }, $lines));

            $applied = $operationsTotal > self::STAMP_DUTY_THRESHOLD;
        }

        $payload['stamp_duty_applied'] = $applied;
        $payload['stamp_duty_charged_to_customer'] = $applied
            && (bool) ($payload['stamp_duty_charged_to_customer'] ?? true);

        return $payload;
    }

    public static function normalizeInvoiceSettingsPayload(array $payload, ?string $fiscalRegime): array
    {
        if ($fiscalRegime !== 'RF19') {
            return $payload;
        }

        $payload['withholding_tax_enabled'] = false;
        $payload['default_split_payment'] = false;
        $payload['default_vat_payability'] = 'I';
        $payload['auto_stamp_duty'] = true;

        return $payload;
    }

    public static function normalizeLinesForForfettario(array $lines, ?string $fiscalRegime): array
    {
        if ($fiscalRegime !== 'RF19') {
            return $lines;
        }

        return array_map(function (array $line): array {
            $line['vat_rate'] = self::FORFETTARIO_VAT_RATE;

            return $line;
        }, $lines);
    }

    public static function appendForfettarioLegalNotices(
        ?string $notes,
        DateTimeInterface|string|null $documentDate = null,
    ): string {
        $base = trim((string) $notes);
        $lines = $base === '' ? [] : preg_split('/\r\n|\r|\n/', $base);
        $lines = array_values(array_filter(array_map('trim', $lines), fn (string $line): bool => $line !== ''));

        $known = array_map('mb_strtolower', VatNormativeReferences::forfettarioNoticeVariants());
        $lines = array_values(array_filter(
            $lines,
            fn (string $line): bool => ! in_array(mb_strtolower($line), $known, true),
        ));

        self::appendMissingNoticeLine($lines, VatNormativeReferences::forfettarioVatNotice($documentDate));
        self::appendMissingNoticeLine($lines, VatNormativeReferences::forfettarioWithholdingNotice($documentDate));

        return implode("\n", $lines);
    }

    public static function stampDutyVatRate(?string $fiscalRegime): string
    {
        if (self::requiresForfettarioLegalNotice($fiscalRegime)) {
            return self::FORFETTARIO_VAT_RATE;
        }

        return self::STAMP_DUTY_VAT_RATE;
    }

    public static function shouldWriteVatSummaryReference(float $vatRate, ?string $vatNature, ?string $fiscalRegime): bool
    {
        return $vatRate === 0.0 && (
            $vatNature === self::STAMP_DUTY_VAT_RATE
            || self::requiresForfettarioLegalNotice($fiscalRegime)
        );
    }

    public static function vatSummaryReference(
        ?string $vatNature,
        DateTimeInterface|string|null $documentDate = null,
    ): string {
        return $vatNature === self::STAMP_DUTY_VAT_RATE
            ? VatNormativeReferences::stampDutyReference($documentDate)
            : VatNormativeReferences::forfettarioVatNotice($documentDate);
    }

    private static function appendMissingNoticeLine(array &$lines, string $notice): void
    {
        foreach ($lines as $line) {
            if (mb_strtolower($line) === mb_strtolower($notice)) {
                return;
            }
        }

        $lines[] = $notice;
    }
}
