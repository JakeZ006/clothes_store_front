<?php

namespace App\Models;

use Database\Factories\SearchLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * One product search, recorded for analytics.
 *
 * @property int $id
 * @property string $session_id
 * @property string $term
 * @property string $normalised_term
 * @property int $results_count
 * @property array<string, string>|null $filters
 * @property string $device_type
 * @property string|null $user_agent
 * @property Carbon $searched_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'session_id', 'term', 'normalised_term', 'results_count', 'filters',
    'device_type', 'user_agent', 'searched_at',
])]
class SearchLog extends Model
{
    /** @use HasFactory<SearchLogFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'search_logs';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'results_count' => 'integer',
            'filters' => 'array',
            'searched_at' => 'datetime',
        ];
    }

    /**
     * Lower case with single spaces, so "Navy  Hoodie" and "navy hoodie" count as the same search.
     */
    public static function normalise(string $term): string
    {
        // Collapse before trimming, so Unicode spaces (e.g. non-breaking) at the ends are removed too.
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $term)));
    }
}
