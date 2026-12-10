<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Support\DeviceType;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Turns the session cart into a saved order, then empties the cart.
 *
 * Proof of concept: no payment is taken.
 */
class PlaceOrder
{
    public function __construct(private Cart $cart) {}

    /**
     * @param  array<string, mixed>  $details  The validated customer and address fields.
     *
     * @throws AuthenticationException When nobody is logged in.
     * @throws ValidationException When the cart is empty, or a product doesn't have enough stock.
     */
    public function handle(array $details, Request $request): Order
    {
        // The checkout routes need a login; this catches a route that's lost its auth middleware.
        $user = $request->user() ?? throw new AuthenticationException('Log in to place an order.');

        $quantities = $this->cart->items();

        // Checked and reserved in one transaction, so two checkouts can't both take the last units.
        $order = DB::transaction(function () use ($details, $request, $quantities, $user) {
            $products = Product::with(['manufacturer', 'material'])
                ->withAvailableQuantity()
                ->findMany(array_keys($quantities))
                ->sortBy('name');

            if ($products->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            // Nothing is ordered unless every product has enough for the quantity wanted. Units someone
            // else has ordered but nobody has picked yet aren't for sale, even though they're still on the shelf.
            foreach ($products as $product) {
                if ($product->available_quantity < $quantities[$product->id]) {
                    throw ValidationException::withMessages(['cart' => $product->available_quantity === 0
                        ? "Sorry, {$product->name} is out of stock. Remove it from your cart to continue."
                        : "Sorry, only {$product->available_quantity} of {$product->name} left in stock."]);
                }
            }

            $lines = $products->map(fn (Product $product) => [
                'product' => $product,
                'quantity' => $quantities[$product->id],
                'line_pence' => Cart::toPence($product->price) * $quantities[$product->id],
            ]);

            $subtotalPence = $lines->sum('line_pence');

            $order = Order::create([
                ...$details,
                'user_id' => $user->id,
                'session_id' => $request->session()->getId(),
                'currency' => 'GBP',
                'subtotal' => Cart::fromPence($subtotalPence),
                'total' => Cart::fromPence($subtotalPence),
                'item_count' => $lines->sum('quantity'),
                'line_count' => $lines->count(),
                'device_type' => DeviceType::fromUserAgent($request->userAgent()),
                'user_agent' => $request->userAgent(),
                'placed_at' => now(),
                // Proof of concept: no payment is taken, so the order counts as paid when it's placed.
                'status' => Order::STATUS_PAID,
                'paid_at' => now(),
            ]);

            $order->items()->createMany($lines->map(fn (array $line) => [
                'product_id' => $line['product']->id,
                'product_name' => $line['product']->name,
                'manufacturer_id' => $line['product']->manufacturer_id,
                'manufacturer_name' => $line['product']->manufacturer->name,
                'material_id' => $line['product']->material_id,
                'material_name' => $line['product']->material->name,
                'colour' => $line['product']->colour,
                'size' => $line['product']->size,
                'weight' => $line['product']->weight,
                'unit_price' => $line['product']->price,
                'quantity' => $line['quantity'],
                'line_total' => Cart::fromPence($line['line_pence']),
            ])->values()->all());

            // Each order item makes its units (OrderItem::booted), which hold the stock until picked.

            return $order;
        });

        $this->cart->clear();

        return $order;
    }
}
