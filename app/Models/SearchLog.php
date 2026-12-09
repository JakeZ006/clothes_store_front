<?php

namespace App\Models;

use Database\Factories\SearchLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One product search, recorded for analytics.
 *
 * @property int $id
 * @property int|null $user_id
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
    'user_id', 'session_id', 'term', 'normalised_term', 'results_count', 'filters',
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
        return mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($term)));
    }

    /**
     * Get the user who searched, if they were logged in.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
