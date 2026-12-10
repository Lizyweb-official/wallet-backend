<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // Sanctum resolves $request->user() from whichever model type issued
        // the bearer token - a RechargeCenter-issued token would otherwise
        // hit hasAnyRole() below (a Spatie method that only exists on User)
        // and blow up with a fatal error instead of a clean 403.
        if (! $user instanceof User || ! $user->hasAnyRole(['super-admin', 'admin', 'support'])) {
            throw new ApiException('You are not authorized to access the admin panel.', 403);
        }

        return $next($request);
    }
}
