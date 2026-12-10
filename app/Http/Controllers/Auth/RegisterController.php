<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class RegisterController extends Controller
{
    /**
     * Show the sign-up form.
     */
    public function create(Request $request): Response
    {
        // The basket pop-up links here with ?checkout=1, so the guest goes on to checkout afterwards.
        // Only a flag, never a URL from the query string, so this can't be used as an open redirect.
        if ($request->boolean('checkout')) {
            redirect()->setIntendedUrl(route('checkout'));
        }

        return Inertia::render('Auth/Register');
    }

    /**
     * Create a customer account and log it in.
     *
     * Always a customer: role isn't fillable, so a "role" field in the request is ignored.
     * Pickers and admins are made with `php artisan user:role` or on the admin Users page.
     */
    public function store(Request $request): RedirectResponse
    {
        $details = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create($details);

        Auth::login($user);

        // A new session id (against session fixation). The data, including the cart, is kept.
        $request->session()->regenerate();

        // Back to wherever the login was asked for, usually checkout.
        return redirect()->intended(route('products.index'));
    }
}
