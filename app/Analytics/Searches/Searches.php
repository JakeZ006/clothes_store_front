<?php

namespace App\Analytics\Searches;

use App\Analytics\Period;
use App\Models\SearchLog;
use Illuminate\Database\Eloquent\Builder;

/**
 * The searches in a period, shared by every search metric so they all agree.
 */
final class Searches
{
    /**
     * @return Builder<SearchLog>
     */
    public static function logs(Period $period): Builder
    {
        return $period->scope(SearchLog::query(), 'searched_at');
    }

    /**
     * Searches per term, most first, as ranked rows. The id is the term, so the page can link to its results.
     *
     * @param  Builder<SearchLog>  $query
     * @return list<array{id: string, label: string, value: int}>
     */
    public static function rankTerms(Builder $query): array
    {
        return array_values($query
            ->selectRaw('normalised_term, count(*) as value')
            ->groupBy('normalised_term')
            ->orderByDesc('value')
            ->orderBy('normalised_term')
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'id' => (string) $row->normalised_term,
                'label' => (string) $row->normalised_term,
                'value' => (int) $row->value,
            ])
            ->all());
    }
}
