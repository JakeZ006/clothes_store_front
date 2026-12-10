<?php

namespace App\Services;

use App\Models\SearchLog;
use App\Support\DeviceType;
use Illuminate\Http\Request;

/**
 * Records product searches for analytics.
 *
 * The product list is reloaded with the same search after adding to cart, changing a filter
 * or refreshing, so a term the same browser searched in the last REPEAT_MINUTES isn't stored again.
 */
class SearchLogger
{
    /**
     * How long a repeat of the browser's previous search is ignored for.
     */
    public const REPEAT_MINUTES = 30;

    /**
     * The other product list filters stored alongside a search.
     */
    private const FILTERS = ['manufacturer', 'material', 'colour', 'max_price'];

    private const SESSION_KEY = 'last_search';

    /**
     * Store the request's search, if it has one and it isn't a repeat.
     */
    public function record(Request $request, int $resultsCount): ?SearchLog
    {
        $term = mb_substr($request->string('search')->trim()->toString(), 0, 255);

        if ($term === '') {
            return null;
        }

        // Lower-casing can lengthen some letters (İ becomes i + a combining dot), so cut this to fit too.
        $normalised = mb_substr(SearchLog::normalise($term), 0, 255);
        $previous = $request->session()->get(self::SESSION_KEY);

        if (is_array($previous)
            && $previous['term'] === $normalised
            && $previous['at'] > now()->subMinutes(self::REPEAT_MINUTES)->getTimestamp()) {
            return null;
        }

        $request->session()->put(self::SESSION_KEY, ['term' => $normalised, 'at' => now()->getTimestamp()]);

        return SearchLog::create([
            'session_id' => $request->session()->getId(),
            'term' => $term,
            'normalised_term' => $normalised,
            'results_count' => $resultsCount,
            'filters' => array_filter($request->only(self::FILTERS), fn ($value) => filled($value)) ?: null,
            'device_type' => DeviceType::fromUserAgent($request->userAgent()),
            'user_agent' => $request->userAgent(),
            'searched_at' => now(),
        ]);
    }
}
