<?php

namespace App\Repositories\Contracts;

use App\Models\RechargeCenter;
use Illuminate\Pagination\LengthAwarePaginator;

interface RechargeTransactionRepositoryInterface extends BaseRepositoryInterface
{
    public function paginateForCenter(RechargeCenter $center, int $perPage = 20): LengthAwarePaginator;
}
