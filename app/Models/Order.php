<?php

namespace App\Models;

use App\Services\Picking;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $reference
 * @property string $status
 * @property int $user_id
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
 * @property numeric-string $total
 * @property int $item_count
 * @property int $line_count
 * @property string $device_type
 * @property string|null $user_agent
 * @property Carbon $placed_at
 * @property Carbon|null $paid_at
 * @property Carbon|null $packed_at
 * @property int|null $packed_weight Grams, as weighed at packing.
 * @property int|null $packaging_id
 * @property string|null $label_path The shipping label PDF on the local disk.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'status', 'user_id', 'session_id', 'customer_name', 'email', 'phone',
    'address_line_1', 'address_line_2', 'city', 'county', 'postcode', 'country',
    'currency', 'subtotal', 'total', 'item_count', 'line_count',
    'device_type', 'user_agent', 'placed_at', 'paid_at',
    'packed_at', 'packed_weight', 'packaging_id', 'label_path',
])]
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    // How an order moves through the factory: paid → picking → consolidated → packed → dispatched.
    public const STATUS_PAID = 'paid';

    public const STATUS_PICKING = 'picking';

    public const STATUS_CONSOLIDATED = 'consolidated';

    public const STATUS_PACKED = 'packed';

    public const STATUS_DISPATCHED = 'dispatched';

    // Ways out of the flow. Their waiting units are no longer held back from customers.
    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_FAILED = 'failed';

    /** @var list<string> */
    public const RELEASING_STATUSES = [self::STATUS_CANCELLED, self::STATUS_FAILED];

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

        // A cancelled or failed order's unpicked units come off open pick lists, so nobody walks to them.
        // (Customers get the stock back on their own: only units of live orders are held back.)
        // Mass updates like Order::where(...)->update() skip this: call Picking::dropOrder() there.
        static::updated(function (Order $order) {
            if ($order->wasChanged('status') && in_array($order->status, self::RELEASING_STATUSES, true)) {
                app(Picking::class)->dropOrder($order);
            }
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
            'total' => 'decimal:2',
            'item_count' => 'integer',
            'line_count' => 'integer',
            'placed_at' => 'datetime',
            'paid_at' => 'datetime',
            'packed_at' => 'datetime',
            'packed_weight' => 'integer',
        ];
    }

    /**
     * The packaging it was packed in, once packed.
     *
     * @return BelongsTo<Packaging, $this>
     */
    public function packaging(): BelongsTo
    {
        return $this->belongsTo(Packaging::class);
    }

    /**
     * Get the account that placed this order.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
     * Get the physical garments in this order, one per unit of quantity.
     *
     * @return HasMany<Unit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /**
     * The delivery address as lines for a label, empty ones skipped.
     *
     * @return list<string>
     */
    public function addressLines(): array
    {
        return array_values(array_filter([
            $this->address_line_1, $this->address_line_2, $this->city,
            $this->county, $this->postcode, $this->country,
        ]));
    }

    /**
     * How many of this order's garments are in (scanned in at consolidation, or already packed),
     * out of how many. One query; used by consolidation and packing alike.
     *
     * @return array{in: int, total: int}
     */
    public function unitProgress(): array
    {
        $statuses = $this->units()->pluck('status');

        return [
            'in' => $statuses->filter(fn (string $status) => in_array($status, [Unit::CONSOLIDATED, Unit::PACKED], true))->count(),
            'total' => $statuses->count(),
        ];
    }

    /**
     * The pigeonhole holding this order's units while it's being consolidated, if any.
     *
     * @return HasOne<Pigeonhole, $this>
     */
    public function pigeonhole(): HasOne
    {
        return $this->hasOne(Pigeonhole::class);
    }
}
