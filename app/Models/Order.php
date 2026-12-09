<?php

namespace App\Models;

use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference
 * @property string $status
 * @property int|null $user_id
 * @property string|null $session_id
 * @property string $customer_name
 * @property string $email
 * @property string|null $phone
 * @property string $address_line_1
 * @property string|null $address_line_2
 * @property string $city
 * @property string|null $county
 * @property string $postcode
 * @property string $country
 * @property string $currency
 * @property numeric-string $subtotal
 * @property numeric-string $shipping
 * @property numeric-string $discount
 * @property numeric-string $total
 * @property int $item_count
 * @property int $line_count
 * @property string $device_type
 * @property string|null $user_agent
 * @property Carbon $placed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'status', 'user_id', 'session_id', 'customer_name', 'email', 'phone',
    'address_line_1', 'address_line_2', 'city', 'county', 'postcode', 'country',
    'currency', 'subtotal', 'shipping', 'discount', 'total', 'item_count', 'line_count',
    'device_type', 'user_agent', 'placed_at',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * The table associated with the model. Plural because "order" is a reserved SQL word.
     *
     * @var string
     */
    protected $table = 'orders';

    /**
     * Never sent to pages: only used for analytics.
     *
     * @var list<string>
     */
    protected $hidden = ['session_id', 'user_agent'];

    /**
     * Give every new order an unguessable reference, used in its receipt URL.
     */
    protected static function booted(): void
    {
        static::creating(function (Order $order) {
            $order->reference ??= 'ORD-'.Str::ulid();
        });
    }

    /**
     * Find orders in URLs by reference rather than id.
     */
    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'shipping' => 'decimal:2',
            'discount' => 'decimal:2',
            'total' => 'decimal:2',
            'item_count' => 'integer',
            'line_count' => 'integer',
            'placed_at' => 'datetime',
        ];
    }

    /**
     * Get the products in this order.
     *
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the user who placed this order, if they were logged in.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
