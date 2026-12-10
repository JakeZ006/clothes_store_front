<?php

use App\Analytics\Catalogue\CatalogueSummary;
use App\Analytics\Catalogue\PriceRanges;
use App\Analytics\Catalogue\ProductsPerColour;
use App\Analytics\Catalogue\ProductsPerManufacturer;
use App\Analytics\Catalogue\ProductsPerMaterial;
use App\Analytics\Period;
use App\Analytics\Sales\BestSellingProducts;
use App\Analytics\Sales\OrdersByCity;
use App\Analytics\Sales\OrdersByDevice;
use App\Analytics\Sales\RevenueByManufacturer;
use App\Analytics\Sales\RevenueByMaterial;
use App\Analytics\Sales\RevenueOverTime;
use App\Analytics\Sales\SalesSummary;
use App\Analytics\Searches\NoResultSearches;
use App\Analytics\Searches\SearchesOverTime;
use App\Analytics\Searches\SearchSummary;
use App\Analytics\Searches\TopSearchTerms;
use App\Http\Controllers\AnalyticsController;
use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SearchLog;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Tiles keyed by their key, as [value, previous], for short assertions.
 *
 * @param  list<array<string, mixed>>  $tiles
 * @return array<string, array{0: mixed, 1: mixed}>
 */
function tileValues(array $tiles): array
{
    return collect($tiles)->mapWithKeys(fn (array $tile) => [$tile['key'] => [$tile['value'], $tile['previous']]])->all();
}

beforeEach(function () {
    // Analytics is an admin page: admins only, from an allowed IP.
    asAdmin();

    // "Now" for every test: the last 30 days run from 10 Nov 00:00; the previous 30 from 11 Oct 12:00.
    $this->travelTo(CarbonImmutable::parse('2026-12-09 12:00:00'));
    $this->period = Period::fromKey('30d');

    $this->acme = Manufacturer::factory()->create(['name' => 'Acme']);
    $this->zenith = Manufacturer::factory()->create(['name' => 'Zenith']);
    $this->wool = Material::factory()->create(['name' => 'Wool']);
    $this->linen = Material::factory()->create(['name' => 'Linen']);

    $this->jacket = Product::factory()->for($this->acme)->for($this->wool)->create(['name' => 'Alpine Jacket', 'colour' => 'navy', 'price' => 10]);
    $this->shirt = Product::factory()->for($this->zenith)->for($this->linen)->create(['name' => 'Breezy Shirt', 'colour' => 'white', 'price' => 10]);
    $this->hoodie = Product::factory()->for($this->acme)->for($this->wool)->create(['name' => 'Cosy Hoodie', 'colour' => 'navy', 'price' => 15]);

    // An order with the given [product, quantity] lines; its totals match its lines.
    $this->order = function (string $placedAt, array $lines, array $attributes = []): Order {
        $total = collect($lines)->sum(fn (array $line) => $line[0]->price * $line[1]);
        $order = Order::factory()->create([
            'placed_at' => $placedAt,
            'subtotal' => $total,
            'total' => $total,
            'item_count' => collect($lines)->sum(fn (array $line) => $line[1]),
            'line_count' => count($lines),
            ...$attributes,
        ]);

        foreach ($lines as [$product, $quantity]) {
            OrderItem::factory()->for($order)->forProduct($product, $quantity)->create();
        }

        return $order;
    };
});

describe('route registration', function () {
    test('the analytics route resolves to /analytics', function () {
        expect(route('analytics', absolute: false))->toBe('/analytics');
    });

    test('the analytics page only accepts GET and HEAD', function (string $method) {
        $this->call($method, '/analytics')->assertMethodNotAllowed();
    })->with(['POST', 'PUT', 'PATCH', 'DELETE']);
});

describe('GET /analytics', function () {
    test('renders the page and the period straight away, without waiting for the metrics', function () {
        $this->get('/analytics')
            ->assertOk()
            ->assertInertia(function (Assert $page) {
                $page->component('Analytics')
                    ->where('period.key', '30d')
                    ->where('period.label', 'Last 30 days')
                    ->where('period.bucket', 'day')
                    ->has('period.options', 5);

                foreach (AnalyticsController::SECTIONS as $metrics) {
                    foreach (array_keys($metrics) as $prop) {
                        $page->missing($prop);
                    }
                }
            });
    });

    test('the period comes from the query string, and unknown values fall back to 30 days', function (string $query, string $key) {
        $this->get("/analytics?period={$query}")
            ->assertInertia(fn (Assert $page) => $page->where('period.key', $key));
    })->with([
        ['7d', '7d'],
        ['12m', '12m'],
        ['all', 'all'],
        ['forever', '30d'],
        ['', '30d'],
    ]);

    test('each section loads all of its metrics in one request', function (string $section) {
        ($this->order)('2026-12-08 10:00', [[$this->jacket, 1]]);
        SearchLog::factory()->term('hoodie', 1)->create(['searched_at' => '2026-12-08 09:00']);

        $this->get('/analytics')
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps($section, function (Assert $reload) use ($section) {
                    foreach (AnalyticsController::SECTIONS as $other => $metrics) {
                        foreach (array_keys($metrics) as $prop) {
                            $other === $section ? $reload->has($prop) : $reload->missing($prop);
                        }
                    }
                }));
    })->with(array_keys(AnalyticsController::SECTIONS));

    test('the time series has one point per day of the period', function () {
        $this->get('/analytics?period=7d')
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps('sales', fn (Assert $reload) => $reload
                    ->has('revenueOverTime', 7)
                    ->where('revenueOverTime.6.key', '2026-12-09')));
    });
});

describe('Period', function () {
    test('each period starts at the beginning of a day or month and ends now', function (string $key, ?string $start, string $bucket) {
        $period = Period::fromKey($key);

        expect($period->start?->toDateTimeString())->toBe($start)
            ->and($period->end->toDateTimeString())->toBe('2026-12-09 12:00:00')
            ->and($period->bucket)->toBe($bucket);
    })->with([
        ['7d', '2026-12-03 00:00:00', 'day'],
        ['30d', '2026-11-10 00:00:00', 'day'],
        ['90d', '2026-09-11 00:00:00', 'week'],
        ['12m', '2026-01-01 00:00:00', 'month'],
        ['all', null, 'month'],
    ]);

    test('the last 12 months covers 12 calendar months, even from the end of a long month', function () {
        $period = Period::fromKey('12m', CarbonImmutable::parse('2027-03-31 12:00:00'));

        expect($period->start->toDateTimeString())->toBe('2026-04-01 00:00:00');
    });

    test('the previous period is the same length, just before', function () {
        $previous = Period::fromKey('7d')->previous();

        expect($previous->start->toDateTimeString())->toBe('2026-11-26 12:00:00')
            ->and($previous->end->toDateTimeString())->toBe('2026-12-02 23:59:59');
    });

    test('all time has no previous period', function () {
        expect(Period::fromKey('all')->previous())->toBeNull();
    });
});

describe('sales', function () {
    beforeEach(function () {
        // In the last 30 days.
        ($this->order)('2026-12-08 10:00', [[$this->jacket, 2], [$this->shirt, 1]], ['device_type' => 'desktop', 'city' => 'Bristol', 'session_id' => 'sess-a']);
        ($this->order)('2026-11-20 09:00', [[$this->hoodie, 1]], ['device_type' => 'mobile', 'city' => 'Leeds']);
        // In the previous 30 days.
        ($this->order)('2026-10-20 09:00', [[$this->hoodie, 2]], ['session_id' => 'sess-c']);
        // Never counted: cancelled, or too old.
        ($this->order)('2026-12-01 09:00', [[$this->jacket, 5]], ['status' => 'cancelled']);
        ($this->order)('2026-01-01 09:00', [[$this->jacket, 9]]);
    });

    test('the summary has the period\'s figures and the previous period\'s', function () {
        expect(tileValues(app(SalesSummary::class)->data($this->period)))->toBe([
            'revenue' => [45.0, 30.0],
            'orders' => [2, 1],
            'averageOrderValue' => [22.5, 30.0],
            'unitsSold' => [4, 2],
            'unsoldProducts' => [0, 2],
        ]);
    });

    test('all time counts every order except cancelled ones, with nothing to compare', function () {
        expect(tileValues(app(SalesSummary::class)->data(Period::fromKey('all')))['revenue'])->toBe([165.0, null]);
    });

    test('revenue over time puts each order on its day, with empty days as zero', function () {
        $series = collect(app(RevenueOverTime::class)->data($this->period))->keyBy('key');

        expect($series)->toHaveCount(30)
            ->and($series['2026-12-08'])->toMatchArray(['value' => 30.0, 'orders' => 1, 'label' => 'Tue 8 Dec', 'short' => '8 Dec'])
            ->and($series['2026-11-20'])->toMatchArray(['value' => 15.0, 'orders' => 1])
            ->and($series['2026-12-01'])->toMatchArray(['value' => 0.0, 'orders' => 0]);
    });

    test('ranked sales metrics', function (string $metric, array $expected) {
        $rows = app($metric)->data($this->period);

        expect(array_map(fn (array $row) => [$row['label'], $row['value']], $rows))->toBe($expected);
    })->with([
        'best-selling products' => [BestSellingProducts::class, [['Alpine Jacket', 2], ['Breezy Shirt', 1], ['Cosy Hoodie', 1]]],
        'revenue by manufacturer' => [RevenueByManufacturer::class, [['Acme', 35.0], ['Zenith', 10.0]]],
        'revenue by material' => [RevenueByMaterial::class, [['Wool', 35.0], ['Linen', 10.0]]],
        'orders by device' => [OrdersByDevice::class, [['Desktop', 1], ['Mobile', 1]]],
        'orders by city' => [OrdersByCity::class, [['Bristol', 1], ['Leeds', 1]]],
    ]);

    test('a deleted product keeps its sales, under its old name and without a link id', function () {
        $this->shirt->delete();

        expect(app(BestSellingProducts::class)->data($this->period))
            ->toContain(['id' => 'deleted:Breezy Shirt', 'label' => 'Breezy Shirt', 'value' => 1]);
    });
});

describe('searches', function () {
    beforeEach(function () {
        // In the last 30 days. sess-a also placed an order in the period; sess-b didn't.
        SearchLog::factory()->term('hoodie', 3)->create(['session_id' => 'sess-a', 'searched_at' => '2026-12-08 09:00']);
        SearchLog::factory()->term('Hoodie ', 3)->create(['session_id' => 'sess-b', 'searched_at' => '2026-12-02 09:00']);
        SearchLog::factory()->term('kilt', 0)->create(['session_id' => 'sess-b', 'searched_at' => '2026-12-02 09:05']);
        // In the previous 30 days, by a browser that ordered then.
        SearchLog::factory()->term('jeans', 0)->create(['session_id' => 'sess-c', 'searched_at' => '2026-10-20 08:00']);

        ($this->order)('2026-12-08 10:00', [[$this->jacket, 1]], ['session_id' => 'sess-a']);
        ($this->order)('2026-10-20 09:00', [[$this->jacket, 1]], ['session_id' => 'sess-c']);
    });

    test('the summary has the period\'s figures and the previous period\'s', function () {
        expect(tileValues(app(SearchSummary::class)->data($this->period)))->toBe([
            'searches' => [3, 1],
            'uniqueTerms' => [2, 1],
            'noResultRate' => [33.3, 100.0],
            'searchToOrderRate' => [50.0, 100.0],
        ]);
    });

    test('rates are empty, not zero, when there were no searches', function () {
        $tiles = tileValues(app(SearchSummary::class)->data(Period::fromKey('7d', CarbonImmutable::parse('2025-01-01'))));

        expect($tiles['noResultRate'])->toBe([null, null])
            ->and($tiles['searchToOrderRate'])->toBe([null, null]);
    });

    test('a higher no-result rate is bad news', function () {
        $tile = collect(app(SearchSummary::class)->data($this->period))->firstWhere('key', 'noResultRate');

        expect($tile['upIsGood'])->toBeFalse()->and($tile['format'])->toBe('percent');
    });

    test('searches over time count each day\'s searches and those with no results', function () {
        $series = collect(app(SearchesOverTime::class)->data($this->period))->keyBy('key');

        expect($series['2026-12-02'])->toMatchArray(['value' => 2, 'noResults' => 1])
            ->and($series->sum('value'))->toBe(3);
    });

    test('top terms group different capitals and spacing together', function () {
        expect(app(TopSearchTerms::class)->data($this->period))->toBe([
            ['id' => 'hoodie', 'label' => 'hoodie', 'value' => 2],
            ['id' => 'kilt', 'label' => 'kilt', 'value' => 1],
        ]);
    });

    test('no-result searches only include searches that found nothing', function () {
        expect(app(NoResultSearches::class)->data($this->period))->toBe([
            ['id' => 'kilt', 'label' => 'kilt', 'value' => 1],
        ]);
    });
});

describe('catalogue', function () {
    test('the summary describes the catalogue now, with nothing to compare', function () {
        expect(tileValues(app(CatalogueSummary::class)->data($this->period)))->toBe([
            'products' => [3, null],
            'manufacturers' => [2, null],
            'materials' => [2, null],
            'colours' => [2, null],
            'averagePrice' => [11.67, null],
        ]);
    });

    test('products per manufacturer includes manufacturers with none, most first, then by name', function () {
        $empty = Manufacturer::factory()->create(['name' => 'Empty Co']);

        expect(app(ProductsPerManufacturer::class)->data($this->period))->toBe([
            ['id' => $this->acme->id, 'label' => 'Acme', 'value' => 2],
            ['id' => $this->zenith->id, 'label' => 'Zenith', 'value' => 1],
            ['id' => $empty->id, 'label' => 'Empty Co', 'value' => 0],
        ]);
    });

    test('products per material and per colour', function () {
        expect(app(ProductsPerMaterial::class)->data($this->period))->toBe([
            ['id' => $this->wool->id, 'label' => 'Wool', 'value' => 2],
            ['id' => $this->linen->id, 'label' => 'Linen', 'value' => 1],
        ])->and(app(ProductsPerColour::class)->data($this->period))->toBe([
            ['id' => 'navy', 'label' => 'navy', 'value' => 2, 'swatch' => 'navy'],
            ['id' => 'white', 'label' => 'white', 'value' => 1, 'swatch' => 'white'],
        ]);
    });

    test('price ranges count products per band, cheapest first', function () {
        Product::factory()->for($this->acme)->for($this->wool)->create(['price' => 25]);
        Product::factory()->for($this->acme)->for($this->wool)->create(['price' => 150]);

        expect(array_map(fn (array $band) => [$band['label'], $band['value']], app(PriceRanges::class)->data($this->period)))->toBe([
            ['£0–25', 3],
            ['£25–50', 1],
            ['£50–75', 0],
            ['£75–100', 0],
            ['£100+', 1],
        ]);
    });
});
