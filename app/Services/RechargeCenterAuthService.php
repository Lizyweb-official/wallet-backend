<?php

namespace App\Services;

use App\Enums\RechargeCenterStatus;
use App\Exceptions\ApiException;
use App\Models\RechargeCenter;
use App\Repositories\Contracts\RechargeCenterRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class RechargeCenterAuthService
{
    public function __construct(protected RechargeCenterRepositoryInterface $centers)
    {
    }

    public function login(string $username, string $password): array
    {
        $center = $this->centers->findByUsername($username);

        if (! $center || ! Hash::check($password, $center->password)) {
            throw new ApiException('Invalid username or password.', 401);
        }

        if ($center->status !== RechargeCenterStatus::Active) {
            throw new ApiException('This recharge center account is not active.', 403);
        }

        $token = $center->createToken('recharge-center', ['*'], now()->addDays(30));

        return [
            'recharge_center' => $center->fresh(),
            'token' => $token->plainTextToken,
        ];
    }

    public function logout(RechargeCenter $center): void
    {
        $center->currentAccessToken()?->delete();
    }
}
