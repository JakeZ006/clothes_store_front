<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Packing;
use App\Services\ShippingLabel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * The packing station: orders ready to pack, one order's garments, expected weight and
 * recommended packaging, packing it and printing its label. Packing logic is in
 * App\Services\Packing; labels in App\Services\ShippingLabel.
 */
class PackingController extends Controller
{
    /**
     * Show the orders ready to pack and, with ?order=42, that order. A GET, so a looked-up order
     * keeps its URL.
     */
    public function index(Request $request, Packing $packing): Response
    {
        return Inertia::render('Packing', [
            'ready' => $packing->ready(),
            ...$this->lookup(trim((string) $request->query('order', '')), $packing),
            // Flashed by pack(): the order just packed, with its label to print.
            'packed' => $request->session()->get('packed'),
        ]);
    }

    /**
     * The order typed or scanned, ready to pack; or why not, with its label to print again if
     * it's already packed (e.g. the printer jammed).
     *
     * @return array{order: array<string, mixed>|null, error: string|null, reprint: string|null}
     */
    private function lookup(string $id, Packing $packing): array
    {
        $result = ['order' => null, 'error' => null, 'reprint' => null];

        if ($id === '') {
            return $result;
        }

        if (! ctype_digit($id)) {
            return [...$result, 'error' => 'An order ID is a number.'];
        }

        try {
            return [...$result, 'order' => $packing->prepare((int) $id)];
        } catch (ValidationException $exception) {
            // The same test as label(): a packed order always has a label to print.
            $packed = Order::whereKey((int) $id)->whereNotNull('packed_at')->exists();

            return [
                ...$result,
                'error' => $exception->validator->errors()->first(),
                'reprint' => $packed ? route('packing.label', ['order' => (int) $id]) : null,
            ];
        }
    }

    /**
     * Pack an order at the weight the packer has weighed its garments at, in the packaging they
     * chose (or the recommended one), then come back to the packing page with its label ready
     * to print.
     */
    public function pack(Request $request, Order $order, Packing $packing): RedirectResponse
    {
        $validated = $request->validate([
            'weight' => ['required', 'integer', 'min:1', 'max:100000'],
            // Optional: left out, the server picks the smallest that fits.
            'packaging_id' => ['nullable', 'integer'],
        ], [
            'weight.required' => 'Weigh the garments and enter the weight.',
            'weight.integer' => 'Enter the weight in whole grams.',
            'weight.min' => 'Enter the weight in whole grams.',
            'weight.max' => 'That weight is too high to be right: check the scale.',
            'packaging_id.integer' => 'Choose packaging from the list.',
        ]);

        $packed = $packing->pack(
            $order->id,
            (int) $validated['weight'],
            isset($validated['packaging_id']) ? (int) $validated['packaging_id'] : null,
        );

        return to_route('packing.index')->with('packed', [
            'id' => $packed->id,
            'packaging' => $packed->packaging?->name,
            'weight' => $packed->packed_weight,
            'label_url' => route('packing.label', ['order' => $packed->id]),
        ]);
    }

    /**
     * A packed order's shipping label, to open in the browser and print.
     */
    public function label(Order $order, ShippingLabel $labels): HttpResponse
    {
        abort_unless($order->packed_at !== null, 404);

        return $labels->response($order);
    }
}
