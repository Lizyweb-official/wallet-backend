<?php

namespace App\Http\Controllers\Api\V1\Recharge;

use App\Http\Controllers\Controller;
use App\Http\Requests\Recharge\RechargeLoginRequest;
use App\Http\Resources\RechargeCenterResource;
use App\Services\RechargeCenterAuthService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RechargeAuthController extends Controller
{
    use ApiResponse;

    public function __construct(protected RechargeCenterAuthService $authService)
    {
    }

    public function login(RechargeLoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->username, $request->password);

        return $this->success([
            'recharge_center' => new RechargeCenterResource($result['recharge_center']),
            'token' => $result['token'],
        ], 'Authenticated successfully.');
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return $this->success(null, 'Logged out successfully.');
    }

    public function me(Request $request): JsonResponse
    {
        return $this->success(new RechargeCenterResource($request->user()));
    }
}
