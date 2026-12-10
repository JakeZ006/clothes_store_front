<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only the given roles reach a route, e.g. `role:admin` or `role:picker,admin`.
 * Use after the auth middleware.
 *
 * Everyone else gets a 404 rather than a 403, like RestrictToAdminIps, so they can't tell
 * the page exists.
 */
class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = array_map(fn (string $role) => UserRole::from($role), $roles);

        abort_unless($request->user()?->hasRole(...$allowed), 404);

        return $next($request);
    }
}
