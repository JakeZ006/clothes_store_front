<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Support\DeviceType;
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
     * @throws ValidationException When the cart is empty.
     */
    public function handle(array $details, Request $request): Order
    {
        $quantities = $this->cart->items();
        $products = Product::with(['manufacturer', 'material'])
            ->findMany(array_keys($quantities))
            ->sortBy('name');

        if ($products->isEmpty()) {
            throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
        }

        $lines = $products->map(fn (Product $product) => [
            'product' => $product,
            'quantity' => $quantities[$product->id],
            'line_pence' => Cart::toPence($product->price) * $quantities[$product->id],
        ]);

        $subtotalPence = $lines->sum('line_pence');
        $shippingPence = 0;
        $discountPence = 0;

        $order = DB::transaction(function () use ($details, $request, $lines, $subtotalPence, $shippingPence, $discountPence) {
            $order = Order::create([
                ...$details,
                'user_id' => $request->user()?->id,
                'session_id' => $request->session()->getId(),
                'currency' => 'GBP',
                'subtotal' => Cart::fromPence($subtotalPence),
                'shipping' => Cart::fromPence($shippingPence),
                'discount' => Cart::fromPence($discountPence),
                'total' => Cart::fromPence($subtotalPence + $shippingPence - $discountPence),
                'item_count' => $lines->sum('quantity'),
                'line_count' => $lines->count(),
                'device_type' => DeviceType::fromUserAgent($request->userAgent()),
                'user_agent' => $request->userAgent(),
                'placed_at' => now(),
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
                'unit_price' => $line['product']->price,
                'quantity' => $line['quantity'],
                'line_total' => Cart::fromPence($line['line_pence']),
            ])->values()->all());

            return $order;
        });

        $this->cart->clear();

        return $order;
    }
}
