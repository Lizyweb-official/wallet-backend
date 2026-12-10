<?php

namespace App\Services;

use App\Enums\RechargeCenterStatus;
use App\Exceptions\ApiException;
use App\Models\RechargeCenter;
use App\Models\RechargeCollection;
use App\Models\User;
use App\Repositories\Contracts\RechargeCenterRepositoryInterface;
use App\Repositories\Contracts\RechargeCollectionRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RechargeCenterAdminService
{
    public function __construct(
        protected RechargeCenterRepositoryInterface $centers,
        protected RechargeCollectionRepositoryInterface $collections,
    ) {
    }

    public function create(string $name, string $username, string $password): RechargeCenter
    {
        if ($this->centers->findByUsername($username)) {
            throw new ApiException('This username is already taken.', 422);
        }

        return $this->centers->create([
            'name' => $name,
            'username' => $username,
            'password' => $password,
            'status' => RechargeCenterStatus::Active->value,
        ]);
    }

    public function paginateAll(int $perPage = 20): LengthAwarePaginator
    {
        return $this->centers->paginateAll($perPage);
    }

    public function setStatus(RechargeCenter $center, RechargeCenterStatus $status): RechargeCenter
    {
        return $this->centers->update($center, ['status' => $status->value]);
    }

    public function resetPassword(RechargeCenter $center, string $newPassword): RechargeCenter
    {
        return $this->centers->update($center, ['password' => $newPassword]);
    }

    /**
     * Records cash our staff physically took back from the center. Capped at
     * the center's current outstanding balance - collecting more than that
     * would mean marking cash as collected that was never handed out.
     */
    public function collect(RechargeCenter $center, User $admin, float $amount, ?string $notes = null): RechargeCollection
    {
        if ($amount <= 0) {
            throw new ApiException('Enter a valid amount.', 422);
        }

        return DB::transaction(function () use ($center, $admin, $amount, $notes) {
            $locked = $this->centers->lockForUpdate($center->id);
            $outstanding = round((float) $locked->total_recharged - (float) $locked->total_collected, 2);

            if ($amount > $outstanding) {
                throw new ApiException("Amount exceeds the outstanding balance of {$outstanding}.", 422);
            }

            $collection = $this->collections->create([
                'recharge_center_id' => $locked->id,
                'collected_by_id' => $admin->id,
                'amount' => $amount,
                'notes' => $notes,
            ]);

            $locked->update(['total_collected' => round((float) $locked->total_collected + $amount, 2)]);

            return $collection->load('collectedBy:id,name');
        });
    }

    public function collectionsForCenter(RechargeCenter $center): Collection
    {
        return $this->collections->forCenter($center);
    }
}
