<?php

namespace App\Analytics;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * The time range the analytics page reports on, chosen with ?period=.
 *
 * Each range ends now and starts at the beginning of a day or month, so the first chart bucket is whole.
 * previous() is the same length immediately before it, for "vs previous period" comparisons.
 */
final class Period
{
    public const DEFAULT = '30d';

    /**
     * @var array<string, string> key => label
     */
    public const OPTIONS = [
        '7d' => 'Last 7 days',
        '30d' => 'Last 30 days',
        '90d' => 'Last 90 days',
        '12m' => 'Last 12 months',
        'all' => 'All time',
    ];

    /**
     * @param  'day'|'week'|'month'  $bucket  How the charts group this period.
     */
    private function __construct(
        public readonly string $key,
        public readonly ?CarbonImmutable $start,
        public readonly CarbonImmutable $end,
        public readonly string $bucket,
    ) {}

    /**
     * The period for a ?period= value; anything unknown falls back to the default.
     */
    public static function fromKey(?string $key, ?CarbonImmutable $now = null): self
    {
        $now ??= CarbonImmutable::now();
        $key = array_key_exists((string) $key, self::OPTIONS) ? (string) $key : self::DEFAULT;

        return match ($key) {
            '7d' => new self($key, $now->subDays(6)->startOfDay(), $now, 'day'),
            '30d' => new self($key, $now->subDays(29)->startOfDay(), $now, 'day'),
            '90d' => new self($key, $now->subDays(89)->startOfDay(), $now, 'week'),
            // Start of month first: subMonths() from the 29th–31st can overflow into the next month.
            '12m' => new self($key, $now->startOfMonth()->subMonths(11), $now, 'month'),
            default => new self($key, null, $now, 'month'),
        };
    }

    public function label(): string
    {
        return self::OPTIONS[$this->key];
    }

    /**
     * The same length of time just before this period, or null for "all time".
     */
    public function previous(): ?self
    {
        if ($this->start === null) {
            return null;
        }

        $length = $this->start->diffInSeconds($this->end);

        return new self($this->key, $this->start->subSeconds((int) ceil($length)), $this->start->subSecond(), $this->bucket);
    }

    /**
     * Limit a query to rows whose $column falls in this period.
     *
     * @template TModel of Model
     *
     * @param  Builder<TModel>  $query
     * @return Builder<TModel>
     */
    public function scope(Builder $query, string $column): Builder
    {
        if ($this->start !== null) {
            $query->where($column, '>=', $this->start);
        }

        return $query->where($column, '<=', $this->end);
    }

    /**
     * What the page needs to show and change the period.
     *
     * @return array{key: string, label: string, start: string|null, end: string, bucket: string, options: list<array{key: string, label: string}>}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label(),
            'start' => $this->start?->toIso8601String(),
            'end' => $this->end->toIso8601String(),
            'bucket' => $this->bucket,
            'options' => array_map(
                fn (string $key, string $label) => ['key' => $key, 'label' => $label],
                array_keys(self::OPTIONS),
                self::OPTIONS,
            ),
        ];
    }
}
