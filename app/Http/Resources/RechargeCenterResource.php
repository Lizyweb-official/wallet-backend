<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RechargeCenterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'status' => $this->status?->value,
            'total_recharged' => (float) $this->total_recharged,
            'total_collected' => (float) $this->total_collected,
            'outstanding_balance' => (float) $this->outstanding_balance,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
