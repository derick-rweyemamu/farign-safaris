<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStaffAccess
{
    /**
     * Block client-only accounts from accessing admin routes.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user || ($user->client && $user->roles()->where('name', '!=', 'client')->doesntExist())) {
            abort(403, 'Unauthorized.');
        }

        return $next($request);
    }
}
