<?php

namespace App\Http\Controllers;

use App\Analytics\Catalogue\CatalogueSummary;
use App\Analytics\Catalogue\PriceRanges;
use App\Analytics\Catalogue\ProductsPerColour;
use App\Analytics\Catalogue\ProductsPerManufacturer;
use App\Analytics\Catalogue\ProductsPerMaterial;
use App\Analytics\Metric;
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
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AnalyticsController extends Controller
{
    /**
     * The page's sections and their metrics, keyed by the prop name the page reads.
     *
     * Each section is loaded in its own request after the page appears, so a slow section
     * doesn't hold up the others. To add a widget: write a Metric class, list it here,
     * and add a card for it in Analytics.vue.
     *
     * @var array<string, array<string, class-string<Metric>>>
     */
    public const SECTIONS = [
        'sales' => [
            'salesSummary' => SalesSummary::class,
            'revenueOverTime' => RevenueOverTime::class,
            'bestSellingProducts' => BestSellingProducts::class,
            'revenueByManufacturer' => RevenueByManufacturer::class,
            'revenueByMaterial' => RevenueByMaterial::class,
            'ordersByDevice' => OrdersByDevice::class,
            'ordersByCity' => OrdersByCity::class,
        ],
        'searches' => [
            'searchSummary' => SearchSummary::class,
            'searchesOverTime' => SearchesOverTime::class,
            'topSearchTerms' => TopSearchTerms::class,
            'noResultSearches' => NoResultSearches::class,
        ],
        'catalogue' => [
            'catalogueSummary' => CatalogueSummary::class,
            'productsPerManufacturer' => ProductsPerManufacturer::class,
            'productsPerMaterial' => ProductsPerMaterial::class,
            'productsPerColour' => ProductsPerColour::class,
            'priceRanges' => PriceRanges::class,
        ],
    ];

    /**
     * Show the analytics page for the period in ?period= (default: the last 30 days).
     */
    public function index(Request $request): Response
    {
        $period = Period::fromKey($request->string('period')->toString());

        $props = ['period' => $period->toArray()];

        foreach (self::SECTIONS as $section => $metrics) {
            foreach ($metrics as $prop => $metric) {
                $props[$prop] = Inertia::defer(fn () => app($metric)->data($period), $section);
            }
        }

        return Inertia::render('Analytics', $props);
    }
}
