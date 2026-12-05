<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $defaultLocale = \App\Models\Language::getDefaultCode();
        $locale = session('locale', $defaultLocale);

        if (array_key_exists($locale, \App\Models\Language::getSupportedMap())) {
            app()->setLocale($locale);
        } else {
            app()->setLocale($defaultLocale);
        }

        return $next($request);
    }
}
