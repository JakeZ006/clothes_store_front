<?php

namespace App\Http\Controllers;

use App\Models\PickList;
use App\Models\Unit;
use App\Services\Consolidation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The consolidation station: scan a picked garment, be told where it goes. Every change is made
 * by App\Services\Consolidation.
 */
class ConsolidationController extends Controller
{
    /**
     * Show the scan box, the last scan's answer and every pigeonhole with how full it is.
     */
    public function index(Request $request, Consolidation $consolidation): Response
    {
        return Inertia::render('Consolidation', [
            'pigeonholes' => $consolidation->pigeonholes(),
            // Flashed by scan(): where the last garment goes.
            'scan' => $request->session()->get('scan'),
            'recentList' => $this->recentList($request),
        ]);
    }

    /**
     * The logged-in user's most recent pick list with anything picked on it, so they can see the
     * IDs of the garments they've just brought over and scan them in. Null if they haven't
     * picked anything.
     *
     * @return array<string, mixed>|null
     */
    private function recentList(Request $request): ?array
    {
        $list = PickList::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('cancelled_at')
            ->whereHas('units', fn ($query) => $query->where('units.status', '!=', Unit::WAITING))
            ->latest('id')
            ->first();

        if ($list === null) {
            return null;
        }

        return [
            'id' => $list->id,
            'units' => $list->walkOrder(['orderItem', 'order', 'pigeonhole'])->values()->map(fn (Unit $unit) => [
                'id' => $unit->id,
                'status' => $unit->status,
                'product_name' => $unit->orderItem->product_name,
                'colour' => $unit->orderItem->colour,
                'size' => $unit->orderItem->size,
                'order_reference' => $unit->order->reference,
                // Where it went, once scanned in: its pigeonhole's code, or null for packing.
                'pigeonhole' => $unit->pigeonhole?->code,
            ]),
        ];
    }

    /**
     * Scan a unit in. A barcode scanner types the unit's ID and presses Enter.
     */
    public function scan(Request $request, Consolidation $consolidation): RedirectResponse
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'integer', 'min:1'],
        ], [
            'unit_id.required' => 'Scan or type a unit ID.',
            'unit_id.integer' => 'A unit ID is a number.',
            'unit_id.min' => 'A unit ID is a number.',
        ]);

        $result = $consolidation->scan((int) $validated['unit_id']);

        return to_route('consolidation.index')->with('scan', $result);
    }
}
