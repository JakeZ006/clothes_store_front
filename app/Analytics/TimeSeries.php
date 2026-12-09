<?php

namespace App\Analytics;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use Illuminate\Support\Collection;

/**
 * Groups dated rows into the period's day, week or month buckets, with empty buckets kept as zero,
 * so a chart shows quiet days as gaps rather than skipping them.
 *
 * Grouping is done here rather than in SQL, so it works the same on SQLite and MySQL.
 */
final class TimeSeries
{
    /**
     * @param  Collection<int, mixed>  $rows
     * @param  callable(mixed): DateTimeInterface  $date  The row's date.
     * @param  array<string, callable(Collection<int, mixed>): (int|float)>  $measures  Name => total of a bucket's rows.
     *                                                                                  The first one is the bar's value.
     * @return list<array<string, mixed>> [{key, label, short, value, ...other measures}]
     */
    public static function build(Period $period, Collection $rows, callable $date, array $measures): array
    {
        $grouped = $rows->groupBy(fn ($row) => self::bucketStart(CarbonImmutable::instance($date($row)), $period->bucket)->toDateString());

        // "All time" starts at the earliest row; with no rows there is nothing to chart.
        $start = $period->start ?? ($rows->isEmpty() ? null : CarbonImmutable::instance($rows->map($date)->min()));

        if ($start === null) {
            return [];
        }

        $series = [];
        $bucket = self::bucketStart($start, $period->bucket);

        while ($bucket <= $period->end) {
            $bucketRows = $grouped->get($bucket->toDateString(), collect());
            $point = [
                'key' => $bucket->toDateString(),
                'label' => self::label($bucket, $period->bucket),
                'short' => self::shortLabel($bucket, $period->bucket),
            ];

            foreach ($measures as $name => $total) {
                $point[$name] = $total($bucketRows);
            }

            $series[] = $point;
            $bucket = self::next($bucket, $period->bucket);
        }

        return $series;
    }

    private static function bucketStart(CarbonImmutable $date, string $bucket): CarbonImmutable
    {
        return match ($bucket) {
            'week' => $date->startOfWeek(),
            'month' => $date->startOfMonth(),
            default => $date->startOfDay(),
        };
    }

    private static function next(CarbonImmutable $date, string $bucket): CarbonImmutable
    {
        return match ($bucket) {
            'week' => $date->addWeek(),
            'month' => $date->addMonth(),
            default => $date->addDay(),
        };
    }

    /**
     * For the chart's x-axis, where space is tight.
     */
    private static function shortLabel(CarbonImmutable $date, string $bucket): string
    {
        return $bucket === 'month' ? $date->format('M y') : $date->format('j M');
    }

    /**
     * For tooltips and the table view.
     */
    private static function label(CarbonImmutable $date, string $bucket): string
    {
        return match ($bucket) {
            'week' => 'Week of '.$date->format('j M'),
            'month' => $date->format('M Y'),
            default => $date->format('D j M'),
        };
    }
}
