<?php

namespace App\Services;

use App\Enums\LedgerCategory;
use App\Enums\UserStatus;
use App\Exceptions\ApiException;
use App\Models\RechargeCenter;
use App\Models\RechargeTransaction;
use App\Repositories\Contracts\RechargeCenterRepositoryInterface;
use App\Repositories\Contracts\RechargeTransactionRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RechargeService
{
    public function __construct(
        protected RechargeCenterRepositoryInterface $centers,
        protected RechargeTransactionRepositoryInterface $rechargeTransactions,
        protected UserRepositoryInterface $users,
        protected AccountService $accountService,
    ) {
    }

    /**
     * A recharge center hands out cash top-ups to any customer by phone
     * number - the money doesn't come from anywhere inside the app (the
     * center has no balance of its own to draw down), it's tracked purely as
     * a running "cash the center owes us" total until our staff physically
     * collect it (see RechargeCenterAdminService::collect()).
     */
    public function recharge(RechargeCenter $center, string $phone, float $amount): RechargeTransaction
    {
        if ($amount <= 0) {
            throw new ApiException('Enter a valid amount.', 422);
        }

        $user = $this->users->findByPhone($phone);

        if (! $user || $user->status !== UserStatus::Active) {
            throw new ApiException('No active account found for this phone number.', 404);
        }

        $account = $this->accountService->getForUser($user);

        return DB::transaction(function () use ($center, $user, $account, $amount) {
            $reference = $this->generateReferenceNumber();

            $rechargeTransaction = $this->rechargeTransactions->create([
                'recharge_center_id' => $center->id,
                'user_id' => $user->id,
                'reference_number' => $reference,
                'amount' => $amount,
            ]);

            $this->accountService->credit(
                $account,
                $amount,
                LedgerCategory::RechargeCashIn,
                $reference,
                $rechargeTransaction,
                "Cash recharge via {$center->name}"
            );

            $locked = $this->centers->lockForUpdate($center->id);
            $locked->update(['total_recharged' => round((float) $locked->total_recharged + $amount, 2)]);

            return $rechargeTransaction->load('user:id,name,phone');
        });
    }

    /**
     * Lets the operator confirm they've got the right person before handing
     * out cash, by showing the account holder's name for a phone number as
     * they type it in.
     */
    public function lookupByPhone(string $phone): ?array
    {
        $user = $this->users->findByPhone($phone);

        if (! $user || $user->status !== UserStatus::Active) {
            return null;
        }

        return ['name' => $user->name, 'phone' => $user->phone];
    }

    public function historyForCenter(RechargeCenter $center, int $perPage = 20): LengthAwarePaginator
    {
        return $this->rechargeTransactions->paginateForCenter($center, $perPage);
    }

    public function summaryForCenter(RechargeCenter $center): array
    {
        $center = $center->fresh();

        return [
            'name' => $center->name,
            'username' => $center->username,
            'total_recharged' => (float) $center->total_recharged,
            'total_collected' => (float) $center->total_collected,
            'outstanding_balance' => (float) $center->outstanding_balance,
        ];
    }

    protected function generateReferenceNumber(): string
    {
        return 'RCH'.now()->format('YmdHis').Str::upper(Str::random(4));
    }
}
