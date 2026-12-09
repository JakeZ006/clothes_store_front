<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only the IP addresses in config('admin.allowed_ips') reach a route.
 *
 * Everyone else gets a 404 rather than a 403, so the admin pages don't reveal they exist.
 */
class RestrictToAdminIps
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(self::allows($request), 404);

        return $next($request);
    }

    /**
     * Whether the request comes from an allowed address. Also used to decide whether to show the Admin menu.
     */
    public static function allows(Request $request): bool
    {
        /** @var list<string> $allowed */
        $allowed = config('admin.allowed_ips', []);
        $ip = $request->ip();

        return $ip !== null && $allowed !== [] && IpUtils::checkIp($ip, $allowed);
    }
}
