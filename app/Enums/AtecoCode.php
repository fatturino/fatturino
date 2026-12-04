<?php

namespace App\Enums;

/**
 * Provides access to the full ATECO 2025 classification loaded from the JSON resource file.
 *
 * Not a PHP enum: the 3257 entries (six hierarchical levels) make a backed enum impractical.
 * The JSON source is resources/data/ateco-2025.json (ISTAT ATECO 2025 via A35G/Codici-ATECO-2025).
 *
 * Flat-rate (forfettario) profitability coefficients live on Sottocategoria leaves only
 * (Allegato 4 via ATECO 2007 ↔ 2025 correspondence). Ambiguous leaves store every possible value.
 */
class AtecoCode
{
    // Classificazione levels from the JSON source
    public const LEVEL_SEZIONE = 'Sezione';

    public const LEVEL_DIVISIONE = 'Divisione';

    public const LEVEL_GRUPPO = 'Gruppo';

    public const LEVEL_CLASSE = 'Classe';

    public const LEVEL_CATEGORIA = 'Categoria';

    public const LEVEL_SOTTOCATEGORIA = 'Sottocategoria';

    /** Allowed Allegato 4 coefficient percentages. */
    public const COEFFICIENTI_AMMESSI = [40, 54, 62, 67, 78, 86];

    /** @var array<int, array{codice: string, titolo: string, classificazione: string, coefficienti_redditivita?: array<int, int>}>|null */
    private static ?array $cache = null;

    /**
     * Returns all ATECO 2025 entries from the JSON resource.
     *
     * @return array<int, array{codice: string, titolo: string, classificazione: string, coefficienti_redditivita?: array<int, int>}>
     */
    public static function all(): array
    {
        if (self::$cache === null) {
            $path = resource_path('data/ateco-2025.json');

            if (! is_file($path) || ! is_readable($path)) {
                logger()->error('ATECO dataset unavailable', ['path' => $path]);
                self::$cache = [];

                return self::$cache;
            }

            $decoded = json_decode((string) file_get_contents($path), true);
            if (! is_array($decoded)) {
                logger()->error('ATECO dataset is invalid JSON', ['path' => $path]);
                self::$cache = [];

                return self::$cache;
            }

            self::$cache = $decoded;
        }

        return self::$cache;
    }

    /**
     * Returns all entries filtered by classificazione level.
     *
     * @return array<int, array{codice: string, titolo: string, classificazione: string, coefficienti_redditivita?: array<int, int>}>
     */
    public static function byLevel(string $level): array
    {
        return array_values(
            array_filter(self::all(), fn (array $e) => $e['classificazione'] === $level)
        );
    }

    /**
     * Finds a single entry by its codice, or null if not found.
     *
     * @return array{codice: string, titolo: string, classificazione: string, coefficienti_redditivita?: array<int, int>}|null
     */
    public static function find(string $codice): ?array
    {
        foreach (self::all() as $entry) {
            if ($entry['codice'] === $codice) {
                return $entry;
            }
        }

        return null;
    }

    /**
     * Forfettario profitability coefficients for a code (percent integers).
     *
     * Exact leaf values when present; otherwise the unique set from descendant
     * Sottocategoria entries whose codice starts with the given prefix.
     * Ambiguous codes return every possible value, sorted ascending.
     *
     * @return array<int, int>
     */
    public static function coefficienti(string $codice): array
    {
        $entry = self::find($codice);
        if ($entry === null) {
            return [];
        }

        $direct = self::normalizeCoefficienti($entry['coefficienti_redditivita'] ?? null);
        if ($direct !== []) {
            return $direct;
        }

        $prefix = $codice;
        $collected = [];

        foreach (self::all() as $candidate) {
            if (($candidate['classificazione'] ?? null) !== self::LEVEL_SOTTOCATEGORIA) {
                continue;
            }

            $childCode = $candidate['codice'];
            if ($childCode === $prefix || ! self::isDescendantCode($childCode, $prefix)) {
                continue;
            }

            foreach (self::normalizeCoefficienti($candidate['coefficienti_redditivita'] ?? null) as $value) {
                $collected[$value] = $value;
            }
        }

        $values = array_values($collected);
        sort($values);

        return $values;
    }

    /**
     * Single profitability coefficient when unambiguous; null if missing or ambiguous.
     */
    public static function coefficiente(string $codice): ?int
    {
        $values = self::coefficienti($codice);

        return count($values) === 1 ? $values[0] : null;
    }

    /**
     * Returns options for multi-select dropdowns, optionally filtered by search string.
     * Each option has 'id' (codice) and 'name' (codice + titolo).
     *
     * @param  string|null  $search  Case-insensitive substring filter applied to codice and titolo
     * @param  string|null  $level  Optional classificazione level filter
     * @return array<int, array{id: string, name: string}>
     */
    public static function options(?string $search = null, ?string $level = null): array
    {
        $entries = self::all();

        if ($level !== null) {
            $entries = array_filter($entries, fn (array $e) => $e['classificazione'] === $level);
        }

        if ($search !== null && $search !== '') {
            $needle = mb_strtolower($search);
            $entries = array_filter(
                $entries,
                fn (array $e) => str_starts_with(mb_strtolower($e['codice']), $needle)
                    || str_contains(mb_strtolower($e['titolo']), $needle)
            );
        }

        return array_values(array_map(
            fn (array $e) => ['id' => $e['codice'], 'name' => $e['codice'].' - '.$e['titolo']],
            $entries
        ));
    }

    /**
     * Returns a human-readable label for a stored codice value, or the raw codice if unknown.
     */
    public static function label(string $codice): string
    {
        $entry = self::find($codice);

        return $entry !== null ? $entry['codice'].' - '.$entry['titolo'] : $codice;
    }

    /** @internal */
    public static function clearCache(): void
    {
        self::$cache = null;
    }

    /**
     * @return array<int, int>
     */
    private static function normalizeCoefficienti(mixed $raw): array
    {
        if (! is_array($raw) || $raw === []) {
            return [];
        }

        $values = [];
        foreach ($raw as $item) {
            if (! is_int($item) && ! (is_string($item) && ctype_digit($item))) {
                continue;
            }
            $value = (int) $item;
            if (! in_array($value, self::COEFFICIENTI_AMMESSI, true)) {
                continue;
            }
            $values[$value] = $value;
        }

        $sorted = array_values($values);
        sort($sorted);

        return $sorted;
    }

    /**
     * True when $child is under $prefix in the ATECO hierarchy.
     * Matches a new dot segment (01 → 01.11.00) or an extension of the last segment (01.11.0 → 01.11.00).
     */
    private static function isDescendantCode(string $child, string $prefix): bool
    {
        if ($prefix === '' || $child === $prefix || strlen($child) <= strlen($prefix)) {
            return false;
        }

        // Letter sections (e.g. "J") do not share a string prefix with numeric divisions.
        if (preg_match('/^[A-Z]$/', $prefix) === 1) {
            return false;
        }

        if (str_starts_with($child, $prefix.'.')) {
            return true;
        }

        $next = $child[strlen($prefix)];

        return str_starts_with($child, $prefix) && ctype_digit($next);
    }
}
