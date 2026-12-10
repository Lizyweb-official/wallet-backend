<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RechargeCollectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'amount' => (float) $this->amount,
            'notes' => $this->notes,
            'collected_by' => $this->whenLoaded('collectedBy', fn () => $this->collectedBy->name),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
