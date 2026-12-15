<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Staff portal language: the user's saved choice, else the one picked on the sign-in page (English or Chichewa). */
class SetLocale
{
    public const LOCALES = ['en' => 'English', 'ny' => 'Chichewa'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->session()->get('locale');
        if ($locale && array_key_exists($locale, self::LOCALES)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
