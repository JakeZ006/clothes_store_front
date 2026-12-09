<?php

namespace App\Analytics;

/**
 * Builds the headline figures shown as stat tiles.
 *
 * Each figure is worked out for the period and, when there is one, the previous period,
 * so the page can show the change.
 */
final class Tiles
{
    /**
     * @param  'money'|'number'|'percent'  $format
     * @param  callable(Period): (int|float|null)  $value  The figure for a period; null when it can't be worked out (e.g. 0 ÷ 0).
     * @return array{key: string, label: string, value: int|float|null, previous: int|float|null, format: string, upIsGood: bool}
     */
    public static function make(Period $period, string $key, string $label, string $format, callable $value, bool $upIsGood = true): array
    {
        $previous = $period->previous();

        return [
            'key' => $key,
            'label' => $label,
            'value' => $value($period),
            'previous' => $previous ? $value($previous) : null,
            'format' => $format,
            'upIsGood' => $upIsGood,
        ];
    }

    /**
     * A tile for something that doesn't change with the period, e.g. the number of products.
     *
     * @param  'money'|'number'|'percent'  $format
     * @return array{key: string, label: string, value: int|float|null, previous: null, format: string, upIsGood: bool}
     */
    public static function current(string $key, string $label, string $format, int|float|null $value): array
    {
        return ['key' => $key, 'label' => $label, 'value' => $value, 'previous' => null, 'format' => $format, 'upIsGood' => true];
    }

    /**
     * $part as a percentage of $whole, to one decimal place; null when $whole is 0.
     */
    public static function percent(int|float $part, int|float $whole): ?float
    {
        return $whole > 0 ? round($part / $whole * 100, 1) : null;
    }
}
