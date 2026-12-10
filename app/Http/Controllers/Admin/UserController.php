<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin-only page for managing accounts: set anyone else's role to customer, picker or admin.
 */
class UserController extends Controller
{
    /**
     * Accounts per page.
     */
    private const PER_PAGE = 25;

    /**
     * List accounts, optionally filtered by name or email.
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $users = User::query()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")))
            ->withCount('orders')
            ->orderBy('name')
            ->paginate(self::PER_PAGE, ['id', 'name', 'email', 'role', 'created_at'])
            ->withQueryString();

        return Inertia::render('Admin/Users', [
            'users' => $users,
            'search' => $search,
            'roles' => array_column(UserRole::cases(), 'value'),
        ]);
    }

    /**
     * Change an account's role.
     */
    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        // Nobody changes their own role, so the last admin can't lock everyone out.
        if ($request->user()->is($user)) {
            return back()->withErrors(['role' => 'You can’t change your own role.']);
        }

        $user->role = UserRole::from($validated['role']);
        $user->save();

        return back();
    }
}
