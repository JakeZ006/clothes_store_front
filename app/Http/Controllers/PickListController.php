<?php

namespace App\Http\Controllers;

use App\Enums\PickListCancelReason;
use App\Models\PickList;
use App\Models\Unit;
use App\Services\Picking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The pickers' pages. Every change is made by App\Services\Picking.
 */
class PickListController extends Controller
{
    /**
     * Completed lists shown below the open ones.
     */
    private const RECENT_COMPLETED = 20;

    /**
     * Cancelled lists shown above the open ones.
     */
    private const RECENT_CANCELLED = 10;

    /**
     * Show recently cancelled, open and recently completed pick lists, and a button to start a
     * new one.
     */
    public function index(Request $request, Picking $picking): Response
    {
        $withCounts = fn ($query) => $query->withCount([
            'units as unit_count',
            'units as picked_count' => fn ($query) => $query->where('units.status', '!=', Unit::WAITING),
            // Picked but not yet scanned in at consolidation: what cancelling puts back on the shelves.
            'units as in_hand_count' => fn ($query) => $query->where('units.status', Unit::PICKED),
        ]);

        $queue = $picking->queue();
        $openLists = $withCounts(PickList::open())->oldest()->get();

        return Inertia::render('Picking', [
            // Newest first, with why. Their units went back to the queue, so there's nothing to count.
            'cancelledLists' => PickList::cancelled()
                ->latest('cancelled_at')
                ->limit(self::RECENT_CANCELLED)
                ->get()
                ->map(fn (PickList $list) => [
                    'id' => $list->id,
                    'picker_name' => $list->picker_name,
                    'created_at' => $list->created_at,
                    'cancelled_at' => $list->cancelled_at,
                    'cancel_reason' => $list->cancel_reason?->label(),
                ]),
            'openLists' => $openLists->map(fn (PickList $list) => $this->summary($list)),
            'completedLists' => $withCounts(PickList::completed())
                ->latest('completed_at')
                ->limit(self::RECENT_COMPLETED)
                ->get()
                ->map(fn (PickList $list) => $this->summary($list)),
            'readyUnits' => $queue['ready'],
            'waitingForStockUnits' => $queue['waiting_for_stock'],
            // The logged-in picker's own open list, if they have one, so they can carry on with it.
            'myOpenListId' => $openLists->firstWhere('user_id', $request->user()->id)?->id,
            'cancelReasons' => PickListCancelReason::options(),
        ]);
    }

    /**
     * Generate a pick list for the logged-in picker (or admin) and take them to it. If they already
     * have an open list, they're taken back to that one instead.
     */
    public function store(Request $request, Picking $picking): RedirectResponse
    {
        $pickList = $picking->start($request->user());

        return to_route('picking.show', $pickList);
    }

    /**
     * Show a pick list's units in walking order, for the picker to work through one at a time.
     */
    public function show(PickList $pickList): Response
    {
        $units = $pickList->walkOrder(['orderItem', 'order']);

        return Inertia::render('PickList', [
            'pickList' => [
                'id' => $pickList->id,
                'picker_name' => $pickList->picker_name,
                'created_at' => $pickList->created_at,
                'completed_at' => $pickList->completed_at,
                'cancelled_at' => $pickList->cancelled_at,
                'cancel_reason' => $pickList->cancel_reason?->label(),
                'units' => $units->values()->map(fn (Unit $unit, int $index) => [
                    'id' => $unit->id,
                    'number' => $index + 1,
                    'status' => $unit->status,
                    'product_name' => $unit->orderItem->product_name,
                    'manufacturer_name' => $unit->orderItem->manufacturer_name,
                    'colour' => $unit->orderItem->colour,
                    'size' => $unit->orderItem->size,
                    'order_reference' => $unit->order->reference,
                    'customer_name' => $unit->order->customer_name,
                    'location' => $unit->location?->only(['aisle', 'bay', 'shelf']),
                ]),
            ],
            // For the Cancel pick button, while the list is open.
            'cancelReasons' => PickListCancelReason::options(),
        ]);
    }

    /**
     * Cancel an open pick list, with a reason: its units go back in the queue, picked ones back
     * on their shelves.
     */
    public function destroy(Request $request, PickList $pickList, Picking $picking): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', Rule::enum(PickListCancelReason::class)],
        ], [
            'reason.required' => 'Choose why the pick list is being cancelled.',
        ]);

        $picking->cancel($pickList, PickListCancelReason::from($validated['reason']));

        return to_route('picking.index');
    }

    /**
     * Admins only: delete a cancelled pick list from Recently cancelled.
     */
    public function remove(PickList $pickList, Picking $picking): RedirectResponse
    {
        $picking->removeCancelled($pickList);

        return to_route('picking.index');
    }

    /**
     * Mark one unit picked: records its shelf and takes 1 off that shelf's stock.
     */
    public function pick(Unit $unit, Picking $picking): RedirectResponse
    {
        $picking->pick($unit);

        return back();
    }

    /**
     * Undo a unit picked by mistake.
     */
    public function unpick(Unit $unit, Picking $picking): RedirectResponse
    {
        $picking->unpick($unit);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(PickList $list): array
    {
        return [
            'id' => $list->id,
            'picker_name' => $list->picker_name,
            'created_at' => $list->created_at,
            'completed_at' => $list->completed_at,
            'unit_count' => (int) $list->unit_count,
            'picked_count' => (int) $list->picked_count,
            'in_hand_count' => (int) $list->in_hand_count,
        ];
    }
}
