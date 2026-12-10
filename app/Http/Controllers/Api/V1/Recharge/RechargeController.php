<?php

namespace App\Http\Controllers\Api\V1\Recharge;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recharge\RechargeRequest;
use App\Http\Resources\RechargeTransactionResource;
use App\Services\RechargeService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class RechargeController extends Controller
{
    use ApiResponse;

    public function __construct(protected RechargeService $rechargeService)
    {
    }

    public function summary(Request $request): JsonResponse
    {
        return $this->success($this->rechargeService->summaryForCenter($request->user()));
    }

    public function history(Request $request): JsonResponse
    {
        return $this->success(
            RechargeTransactionResource::collection(
                $this->rechargeService->historyForCenter($request->user(), (int) $request->input('per_page', 20))
            )
        );
    }

    public function lookup(Request $request): JsonResponse
    {
        $request->validate(['phone' => ['required', 'string']]);

        $result = $this->rechargeService->lookupByPhone((string) $request->input('phone'));

        return $this->success($result);
    }

    public function recharge(RechargeRequest $request): JsonResponse
    {
        // Re-confirm the operator's own password before handing out cash —
        // whoever is physically at the terminal must know it, same as any
        // other destructive/irreversible money-moving confirmation elsewhere
        // in the app.
        if (! Hash::check((string) $request->password, (string) $request->user()->password)) {
            throw new ApiException('Invalid password.', 401);
        }

        $transaction = $this->rechargeService->recharge($request->user(), $request->phone, (float) $request->amount);

        return $this->success(new RechargeTransactionResource($transaction), 'Recharge successful.');
    }
}
