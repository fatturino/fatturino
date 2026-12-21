<?php

namespace App\Support;

use App\Enums\VatRate;
use Carbon\Carbon;
use DateTimeInterface;

/**
 * Date-aware fiscal wording for invoices around the Testo Unico IVA cutoff.
 *
 * From 2027-01-01: D.Lgs. 10/2026 (TU IVA) and D.Lgs. 117/2026 (TUIR forfettario).
 * Source for Natura/RF19 descriptions: AdE Specifiche tecniche 1.10 (Allegato A, 24/11/2026).
 */
class VatNormativeReferences
{
    public const CUTOFF_DATE = '2027-01-01';

    public const STAMP_DUTY_REFERENCE_LEGACY = 'Escluso art. 15 DPR 633/72';

    public const STAMP_DUTY_REFERENCE_TU = 'Escluso art. 29 D.Lgs. 10/2026';

    public const FORFETTARIO_VAT_NOTICE_LEGACY = "Operazione in franchigia da IVA ai sensi dell'art. 1, commi 54-89, Legge 190/2014";

    public const FORFETTARIO_VAT_NOTICE_TU = 'Operazione in franchigia da IVA ai sensi degli artt. 232-243, D.Lgs. 117/2026';

    public const FORFETTARIO_WITHHOLDING_NOTICE_LEGACY = "Compenso non soggetto a ritenuta d'acconto ai sensi dell'art. 1, comma 67, Legge 190/2014";

    public const FORFETTARIO_WITHHOLDING_NOTICE_TU = "Compenso non soggetto a ritenuta d'acconto ai sensi dell'art. 235, comma 4, D.Lgs. 117/2026";

    public static function usesTestoUnico(DateTimeInterface|string|null $documentDate = null): bool
    {
        $date = self::normalizeDate($documentDate);

        return $date->gte(Carbon::parse(self::CUTOFF_DATE)->startOfDay());
    }

    public static function stampDutyReference(DateTimeInterface|string|null $documentDate = null): string
    {
        return self::usesTestoUnico($documentDate)
            ? self::STAMP_DUTY_REFERENCE_TU
            : self::STAMP_DUTY_REFERENCE_LEGACY;
    }

    public static function forfettarioVatNotice(DateTimeInterface|string|null $documentDate = null): string
    {
        return self::usesTestoUnico($documentDate)
            ? self::FORFETTARIO_VAT_NOTICE_TU
            : self::FORFETTARIO_VAT_NOTICE_LEGACY;
    }

    public static function forfettarioWithholdingNotice(DateTimeInterface|string|null $documentDate = null): string
    {
        return self::usesTestoUnico($documentDate)
            ? self::FORFETTARIO_WITHHOLDING_NOTICE_TU
            : self::FORFETTARIO_WITHHOLDING_NOTICE_LEGACY;
    }

    /**
     * @return list<string>
     */
    public static function forfettarioNoticeVariants(): array
    {
        return [
            self::FORFETTARIO_VAT_NOTICE_LEGACY,
            self::FORFETTARIO_VAT_NOTICE_TU,
            self::FORFETTARIO_WITHHOLDING_NOTICE_LEGACY,
            self::FORFETTARIO_WITHHOLDING_NOTICE_TU,
        ];
    }

    public static function vatRateLabel(VatRate $rate, DateTimeInterface|string|null $documentDate = null): string
    {
        $tu = self::usesTestoUnico($documentDate);

        return match ($rate) {
            VatRate::R22 => '22% - Aliquota Ordinaria',
            VatRate::R10 => '10% - Aliquota Ridotta',
            VatRate::R5 => '5% - Aliquota Ridotta Speciale',
            VatRate::R4 => '4% - Aliquota Minima',
            VatRate::N1 => $tu
                ? '0% N1 - Escluse ex art. 29 D.Lgs. 10/2026'
                : '0% N1 - Escluse ex art. 15',
            VatRate::N2_1 => $tu
                ? '0% N2.1 - Non soggette ex artt. 2, 15, 17-20, 22 D.Lgs. 10/2026'
                : '0% N2.1 - Non soggette ex artt. da 7 a 7-septies',
            VatRate::N2_2 => '0% N2.2 - Non soggette - altri casi',
            VatRate::N3_1 => '0% N3.1 - Non imponibili - esportazioni',
            VatRate::N3_2 => $tu
                ? '0% N3.2 - Non imponibili - cessioni intraunionali'
                : '0% N3.2 - Non imponibili - cessioni intracomunitarie',
            VatRate::N3_3 => '0% N3.3 - Non imponibili - cessioni verso San Marino',
            VatRate::N3_4 => '0% N3.4 - Non imponibili - operazioni assimilate alle esportazioni',
            VatRate::N3_5 => '0% N3.5 - Non imponibili - a seguito di dichiarazioni d\'intento',
            VatRate::N3_6 => '0% N3.6 - Non imponibili - altre operazioni che non concorrono alla formazione del plafond',
            VatRate::N4 => '0% N4 - Esenti',
            VatRate::N5 => '0% N5 - Regime del margine',
            VatRate::N6_1 => '0% N6.1 - Inversione contabile - cessione di rottami',
            VatRate::N6_2 => '0% N6.2 - Inversione contabile - cessione di oro e argento',
            VatRate::N6_3 => '0% N6.3 - Inversione contabile - subappalto settore edile',
            VatRate::N6_4 => '0% N6.4 - Inversione contabile - cessione di fabbricati',
            VatRate::N6_5 => '0% N6.5 - Inversione contabile - cessione di telefoni cellulari',
            VatRate::N6_6 => '0% N6.6 - Inversione contabile - cessione di prodotti elettronici',
            VatRate::N6_7 => '0% N6.7 - Inversione contabile - prestazioni settore edile',
            VatRate::N6_8 => '0% N6.8 - Inversione contabile - operazioni settore energetico',
            VatRate::N6_9 => '0% N6.9 - Inversione contabile - altri casi',
            VatRate::N7 => $tu
                ? '0% N7 - IVA assolta in altro stato UE e regimi OSS/IOSS'
                : '0% N7 - IVA assolta in altro stato UE',
        };
    }

    public static function sdiDisclaimer(DateTimeInterface|string|null $documentDate = null): string
    {
        return self::usesTestoUnico($documentDate)
            ? __('app.pdf.sdi_disclaimer_tu')
            : __('app.pdf.sdi_disclaimer');
    }

    public static function proformaDisclaimer(DateTimeInterface|string|null $documentDate = null): string
    {
        return self::usesTestoUnico($documentDate)
            ? __('app.pdf.proforma_disclaimer_tu')
            : __('app.pdf.proforma_disclaimer');
    }

    private static function normalizeDate(DateTimeInterface|string|null $documentDate): Carbon
    {
        if ($documentDate === null || $documentDate === '') {
            return Carbon::now()->startOfDay();
        }

        if ($documentDate instanceof Carbon) {
            return $documentDate->copy()->startOfDay();
        }

        if ($documentDate instanceof DateTimeInterface) {
            return Carbon::instance($documentDate)->startOfDay();
        }

        return Carbon::parse($documentDate)->startOfDay();
    }
}
