<?php

namespace App\Http\Controllers;

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;
use App\Services\SearchLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * List the products matching the search and filters in the query string, and log the search.
     */
    public function index(Request $request, SearchLogger $searchLogger): Response
    {
        // Only products a customer can buy: shelf stock minus units ordered but not yet picked.
        // Sold-out ones are left off the list (their page still works).
        $products = Product::with(['manufacturer', 'material'])
            ->available()
            ->withAvailableQuantity()
            ->when($request->filled('search'), fn ($query) => $query->search($request->string('search')->toString()))
            ->when($request->filled('manufacturer'), fn ($query) => $query->where('manufacturer_id', $request->integer('manufacturer')))
            ->when($request->filled('material'), fn ($query) => $query->where('material_id', $request->integer('material')))
            ->when($request->filled('colour'), fn ($query) => $query->where('colour', $request->string('colour')->toString()))
            ->when($request->filled('max_price'), fn ($query) => $query->where('price', '<=', $request->float('max_price')))
            ->orderBy('name')
            ->get();

        // Record the search for analytics (only when a search term was entered).
        $searchLogger->record($request, $products->count());

        return Inertia::render('ProductList', [
            'products' => $products,

            // Options for the filter dropdowns and price slider. Colours and the price range come
            // from products customers can buy, so they never lead to a list of hidden products.
            'manufacturers' => Manufacturer::orderBy('name')->get(['id', 'name']),
            'materials' => Material::orderBy('name')->get(['id', 'name']),
            'colours' => Product::available()->distinct()->orderBy('colour')->pluck('colour'),
            'maxPrice' => (int) ceil((float) Product::available()->max('price')),

            // The filters currently applied, so the form can show them as selected.
            'filters' => $request->only(['search', 'manufacturer', 'material', 'colour', 'max_price']),
        ]);
    }

    /**
     * Show the form for adding a product.
     */
    public function create(): Response
    {
        return Inertia::render('AddProducts', [
            'manufacturers' => Manufacturer::orderBy('name')->get(['id', 'name']),
            'materials' => Material::orderBy('name')->get(['id', 'name']),

            // Existing colours, suggested as you type.
            'colours' => Product::distinct()->orderBy('colour')->pluck('colour'),
        ]);
    }

    /**
     * Add a product, then show it.
     *
     * The manufacturer and material can each be an existing one (by id) or a new one (by name).
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'colour' => ['required', 'string', 'max:255'],
            'size' => ['required', 'string', 'max:255'],
            'weight' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'price' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
            'manufacturer_id' => ['nullable', 'required_without:manufacturer_name', 'prohibits:manufacturer_name', 'integer', 'exists:manufacturer,id'],
            'manufacturer_name' => ['nullable', 'required_without:manufacturer_id', 'string', 'max:255'],
            'material_id' => ['nullable', 'required_without:material_name', 'prohibits:material_name', 'integer', 'exists:material,id'],
            'material_name' => ['nullable', 'required_without:material_id', 'string', 'max:255'],
        ]);

        $product = DB::transaction(fn () => Product::create([
            'name' => $validated['name'],
            'colour' => $validated['colour'],
            'size' => $validated['size'],
            'price' => $validated['price'],
            'weight' => $validated['weight'],
            // A new name that matches an existing one reuses it rather than making a duplicate.
            'manufacturer_id' => $validated['manufacturer_id']
                ?? Manufacturer::firstOrCreate(['name' => $validated['manufacturer_name']])->id,
            'material_id' => $validated['material_id']
                ?? Material::firstOrCreate(['name' => $validated['material_name']])->id,
        ]));

        return to_route('products.show', $product);
    }

    /**
     * Show one product.
     */
    public function show(Product $product): Response
    {
        // Customers see what they can buy: shelf stock minus what's already ordered.
        return Inertia::render('ProductView', [
            'product' => Product::with(['manufacturer', 'material'])
                ->withAvailableQuantity()
                ->findOrFail($product->id),
        ]);
    }
}
