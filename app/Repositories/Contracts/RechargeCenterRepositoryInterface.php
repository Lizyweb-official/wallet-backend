<?php

namespace App\Repositories\Contracts;

use App\Models\RechargeCenter;
use Illuminate\Pagination\LengthAwarePaginator;

interface RechargeCenterRepositoryInterface extends BaseRepositoryInterface
{
    public function findByUsername(string $username): ?RechargeCenter;

    public function lockForUpdate(int $id): RechargeCenter;

    public function paginateAll(int $perPage = 20): LengthAwarePaginator;
}
