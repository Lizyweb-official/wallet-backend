<?php

namespace App\Repositories\Eloquent;

use App\Models\RechargeCenter;
use App\Repositories\Contracts\RechargeCenterRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;

class RechargeCenterRepository extends BaseRepository implements RechargeCenterRepositoryInterface
{
    public function __construct(RechargeCenter $model)
    {
        parent::__construct($model);
    }

    public function findByUsername(string $username): ?RechargeCenter
    {
        return $this->model->newQuery()->where('username', $username)->first();
    }

    public function lockForUpdate(int $id): RechargeCenter
    {
        return $this->model->newQuery()->lockForUpdate()->findOrFail($id);
    }

    public function paginateAll(int $perPage = 20): LengthAwarePaginator
    {
        return $this->model->newQuery()->latest('id')->paginate($perPage);
    }
}
