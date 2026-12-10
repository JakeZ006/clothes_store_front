<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\PlaceOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OrderController extends Controller
{
    /**
     * Place an order for everything in the cart, then show its receipt.
     */
    public function store(Request $request, PlaceOrder $placeOrder): RedirectResponse
    {
        $details = $request->validate([
            'customer_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'county' => ['nullable', 'string', 'max:255'],
            'postcode' => ['required', 'string', 'max:10'],
            'country' => ['required', 'string', 'size:2', 'alpha'],
        ]);

        $details['country'] = strtoupper($details['country']);

        $order = $placeOrder->handle($details, $request);

        return to_route('orders.show', $order);
    }

    /**
     * Show an order's receipt: to the customer who placed it, or to an admin. Pickers can't see
     * other people's orders.
     */
    public function show(Request $request, Order $order): Response
    {
        $user = $request->user();

        // 404 rather than 403, so a reference doesn't confirm that someone else's order exists.
        abort_unless($user->id === $order->user_id || $user->isAdmin(), 404);

        return Inertia::render('OrderReceipt', [
            'order' => $order->load('items'),
        ]);
    }
}
