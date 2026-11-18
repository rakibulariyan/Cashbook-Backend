<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LedgerEntryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'business_id' => $this->business_id,
            'party_id' => $this->party_id,
            'direction' => $this->direction,
            'amount' => (float) $this->amount,
            'entry_date' => $this->entry_date?->toIso8601String(),
            'due_date' => $this->due_date?->toIso8601String(),
            'notes' => $this->notes,
            'payment_mode' => $this->payment_mode,
            'attachment_url' => $this->attachment_url,
            'is_reversed' => (bool) $this->is_reversed,
            'reversal_of_entry_id' => $this->reversal_of_entry_id,
            'reversal_reason' => $this->reversal_reason,
            'idempotency_key' => $this->idempotency_key,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
