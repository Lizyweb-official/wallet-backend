<?php

namespace App\Repositories\Contracts;

use App\Models\RechargeCenter;
use Illuminate\Support\Collection;

interface RechargeCollectionRepositoryInterface extends BaseRepositoryInterface
{
    public function forCenter(RechargeCenter $center): Collection;
}
