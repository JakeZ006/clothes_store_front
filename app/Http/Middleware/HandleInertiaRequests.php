<?php

namespace App\Http\Middleware;

use App\Services\Cart;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'cart' => fn () => app(Cart::class)->summary(),
            // The logged-in account, or null for a guest. Guests can fill a cart but not check out.
            'auth' => [
                'user' => $user ? $user->only(['id', 'name', 'email', 'role']) : null,
            ],
            // Which staff links to show. The routes check the same things: role and an allowed IP.
            // isStaff: pickers and admins (picking). isAdmin: admins only (products, analytics, accounts).
            'isStaff' => (bool) $user?->isStaff() && RestrictToAdminIps::allows($request),
            'isAdmin' => (bool) $user?->isAdmin() && RestrictToAdminIps::allows($request),
        ];
    }
}
