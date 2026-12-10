<?php

namespace App\Repositories\Eloquent;

use App\Models\RechargeCenter;
use App\Models\RechargeCollection;
use App\Repositories\Contracts\RechargeCollectionRepositoryInterface;
use Illuminate\Support\Collection;

class RechargeCollectionRepository extends BaseRepository implements RechargeCollectionRepositoryInterface
{
    public function __construct(RechargeCollection $model)
    {
        parent::__construct($model);
    }

    public function forCenter(RechargeCenter $center): Collection
    {
        return $this->model->newQuery()
            ->where('recharge_center_id', $center->id)
            ->with('collectedBy:id,name')
            ->latest('id')
            ->get();
    }
}
