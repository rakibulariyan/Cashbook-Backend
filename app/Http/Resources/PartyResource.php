<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PartyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'name' => $this->name,
            'mobile' => $this->mobile,
            'normalized_mobile' => $this->normalized_mobile,
            'email' => $this->email,
            'type' => $this->type,
            'address' => $this->address,
            'gstin' => $this->gstin,
            'notes' => $this->notes,
            'tags' => $this->tags,
            'opening_balance' => (float) $this->opening_balance,
            'opening_balance_type' => $this->opening_balance_type,
            'opening_balance_date' => $this->opening_balance_date?->toIso8601String(),
            'is_archived' => (bool) $this->is_archived,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
