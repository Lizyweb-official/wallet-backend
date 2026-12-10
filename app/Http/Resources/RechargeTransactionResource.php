<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RechargeTransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'reference_number' => $this->reference_number,
            'amount' => (float) $this->amount,
            'user' => $this->whenLoaded('user', fn () => [
                'name' => $this->user->name,
                'phone' => $this->user->phone,
            ]),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
