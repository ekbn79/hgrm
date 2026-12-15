<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Shared-secret check for gateway callbacks that are not signed (USSD / SMS aggregators). */
class VerifyChannelToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('services.africastalking.webhook_token');
        if ($expected === '' || ! hash_equals($expected, (string) $request->query('token'))) {
            abort(403, 'Invalid channel token');
        }

        return $next($request);
    }
}
