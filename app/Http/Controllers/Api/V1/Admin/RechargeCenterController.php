<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Enums\RechargeCenterStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CollectRechargeCenterCashRequest;
use App\Http\Requests\Admin\CreateRechargeCenterRequest;
use App\Http\Resources\RechargeCenterResource;
use App\Http\Resources\RechargeCollectionResource;
use App\Http\Resources\RechargeTransactionResource;
use App\Models\RechargeCenter;
use App\Services\RechargeCenterAdminService;
use App\Services\RechargeService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class RechargeCenterController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected RechargeCenterAdminService $adminService,
        protected RechargeService $rechargeService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        return $this->success(
            RechargeCenterResource::collection($this->adminService->paginateAll((int) $request->input('per_page', 20)))
        );
    }

    public function store(CreateRechargeCenterRequest $request): JsonResponse
    {
        $center = $this->adminService->create($request->name, $request->username, $request->password);

        return $this->success(new RechargeCenterResource($center), 'Recharge center created.', 201);
    }

    public function show(RechargeCenter $rechargeCenter): JsonResponse
    {
        return $this->success(new RechargeCenterResource($rechargeCenter));
    }

    public function history(RechargeCenter $rechargeCenter, Request $request): JsonResponse
    {
        return $this->success(
            RechargeTransactionResource::collection(
                $this->rechargeService->historyForCenter($rechargeCenter, (int) $request->input('per_page', 20))
            )
        );
    }

    public function collections(RechargeCenter $rechargeCenter): JsonResponse
    {
        return $this->success(
            RechargeCollectionResource::collection($this->adminService->collectionsForCenter($rechargeCenter))
        );
    }

    public function updateStatus(RechargeCenter $rechargeCenter, Request $request): JsonResponse
    {
        $request->validate(['status' => [Rule::enum(RechargeCenterStatus::class)]]);

        $center = $this->adminService->setStatus($rechargeCenter, RechargeCenterStatus::from($request->status));

        return $this->success(new RechargeCenterResource($center), 'Status updated.');
    }

    public function resetPassword(RechargeCenter $rechargeCenter, Request $request): JsonResponse
    {
        $request->validate(['password' => ['required', 'string', 'min:8']]);

        $this->adminService->resetPassword($rechargeCenter, $request->password);

        return $this->success(null, 'Password reset successfully.');
    }

    public function collect(RechargeCenter $rechargeCenter, CollectRechargeCenterCashRequest $request): JsonResponse
    {
        // Marking cash as collected is destructive/irreversible bookkeeping —
        // require the admin to re-confirm their own password, same as a
        // forced wallet debit.
        if (! Hash::check((string) $request->admin_password, (string) $request->user()->password)) {
            throw new ApiException('Invalid admin password.', 401);
        }

        $collection = $this->adminService->collect(
            $rechargeCenter,
            $request->user(),
            (float) $request->amount,
            $request->input('notes')
        );

        return $this->success([
            'recharge_center' => new RechargeCenterResource($rechargeCenter->fresh()),
            'collection' => [
                'amount' => (float) $collection->amount,
                'collected_by' => $collection->collectedBy->name,
                'notes' => $collection->notes,
                'created_at' => $collection->created_at->toIso8601String(),
            ],
        ], 'Collection recorded.');
    }
}
