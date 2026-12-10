<?php

namespace App\Repositories\Eloquent;

use App\Models\RechargeCenter;
use App\Models\RechargeTransaction;
use App\Repositories\Contracts\RechargeTransactionRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class RechargeTransactionRepository extends BaseRepository implements RechargeTransactionRepositoryInterface
{
    public function __construct(RechargeTransaction $model)
    {
        parent::__construct($model);
    }

    public function paginateForCenter(RechargeCenter $center, int $perPage = 20): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->where('recharge_center_id', $center->id)
            ->with('user:id,name,phone')
            ->latest('id')
            ->paginate($perPage);
    }
}
