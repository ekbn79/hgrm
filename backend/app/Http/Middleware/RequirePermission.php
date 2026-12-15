<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Route guard: `permission:cases.create|cases.view_all` passes if the user holds any listed permission. */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        $user = $request->user();
        foreach (explode('|', $permissions) as $p) {
            if ($user?->hasPermission($p)) {
                return $next($request);
            }
        }
        abort(403, 'You do not have permission to perform this action.');
    }
}
