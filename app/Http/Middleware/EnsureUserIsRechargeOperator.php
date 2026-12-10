<?php

namespace App\Http\Middleware;

use App\Enums\RechargeCenterStatus;
use App\Exceptions\ApiException;
use App\Models\RechargeCenter;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsRechargeOperator
{
    /**
     * Sanctum resolves $request->user() from whatever model type actually
     * issued the bearer token (see RechargeCenterAuthService::login(), which
     * mints tokens directly on the RechargeCenter model) - a customer or
     * admin User token simply won't resolve to a RechargeCenter here, so
     * this instanceof check alone is enough to keep the two auth realms
     * fully separate.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $center = $request->user();

        if (! $center instanceof RechargeCenter) {
            throw new ApiException('You are not authorized to access this resource.', 403);
        }

        if ($center->status !== RechargeCenterStatus::Active) {
            throw new ApiException('This recharge center account is not active.', 403);
        }

        return $next($request);
    }
}
