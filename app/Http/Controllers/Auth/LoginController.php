<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class LoginController extends Controller
{
    /**
     * Show the login form.
     */
    public function create(Request $request): Response
    {
        // The basket pop-up links here with ?checkout=1, so the guest goes on to checkout afterwards.
        // Only a flag, never a URL from the query string, so this can't be used as an open redirect.
        if ($request->boolean('checkout')) {
            redirect()->setIntendedUrl(route('checkout'));
        }

        return Inertia::render('Auth/Login');
    }

    /**
     * Log in. The route is rate limited, so passwords can't be guessed quickly.
     */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'These details don’t match our records.',
            ]);
        }

        // A new session id (against session fixation). The data, including the cart, is kept.
        $request->session()->regenerate();

        return redirect()->intended(route('products.index'));
    }

    /**
     * Log out. This starts a fresh session, so the cart is emptied too.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('products.index');
    }
}
