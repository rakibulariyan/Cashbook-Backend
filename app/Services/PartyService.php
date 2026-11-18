<?php

namespace App\Services;

use App\Models\Business;
use App\Models\Party;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PartyService
{
    /**
     * Normalize a phone number to 10 digits.
     */
    public function normalizePhone(?string $phone): ?string
    {
        if (empty($phone)) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            return substr($digits, 2);
        }

        return strlen($digits) === 10 ? $digits : null;
    }

    /**
     * Find an existing party by normalized phone number in a business.
     */
    public function findDuplicatePhone(string $businessId, string $normalizedPhone, ?string $excludePartyId = null): ?Party
    {
        $query = Party::where('business_id', $businessId)
            ->where('normalized_mobile', $normalizedPhone)
            ->where('is_archived', false);

        if ($excludePartyId) {
            $query->where('id', '!=', $excludePartyId);
        }

        return $query->first();
    }

    /**
     * Create a new party.
     */
    public function createParty(Business $business, array $data, ?User $user = null): Party
    {
        $mobile = $data['mobile'] ?? null;
        $normalized = $this->normalizePhone($mobile);

        return Party::create([
            'business_id' => $business->id,
            'name' => trim($data['name']),
            'mobile' => $mobile,
            'normalized_mobile' => $normalized,
            'email' => strtolower(trim($data['email'] ?? '')) ?: null,
            'type' => strtoupper($data['type'] ?? 'CUSTOMER'),
            'address' => $data['address'] ?? null,
            'gstin' => strtoupper(trim($data['gstin'] ?? '')) ?: null,
            'notes' => $data['notes'] ?? null,
            'tags' => $data['tags'] ?? null,
            'opening_balance' => $data['opening_balance'] ?? 0.00,
            'opening_balance_type' => strtoupper($data['opening_balance_type'] ?? 'SETTLED'),
            'opening_balance_date' => $data['opening_balance_date'] ?? now(),
            'is_archived' => false,
            'created_by' => $user?->id,
        ]);
    }

    /**
     * Update an existing party.
     */
    public function updateParty(Party $party, array $data): Party
    {
        $mobile = $data['mobile'] ?? $party->mobile;
        $normalized = $this->normalizePhone($mobile);

        $party->update([
            'name' => isset($data['name']) ? trim($data['name']) : $party->name,
            'mobile' => $mobile,
            'normalized_mobile' => $normalized,
            'email' => isset($data['email']) ? (strtolower(trim($data['email'])) ?: null) : $party->email,
            'type' => isset($data['type']) ? strtoupper($data['type']) : $party->type,
            'address' => $data['address'] ?? $party->address,
            'gstin' => isset($data['gstin']) ? (strtoupper(trim($data['gstin'])) ?: null) : $party->gstin,
            'notes' => $data['notes'] ?? $party->notes,
            'tags' => $data['tags'] ?? $party->tags,
        ]);

        return $party;
    }

    /**
     * Archive a party.
     */
    public function archiveParty(Party $party): Party
    {
        $party->update(['is_archived' => true]);
        return $party;
    }

    /**
     * Restore an archived party.
     */
    public function restoreParty(Party $party): Party
    {
        $party->update(['is_archived' => false]);
        return $party;
    }

    /**
     * Get paginated parties for a business with filters.
     */
    public function getParties(Business $business, array $filters = []): LengthAwarePaginator
    {
        $query = Party::where('business_id', $business->id);

        $isArchived = filter_var($filters['is_archived'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $query->where('is_archived', $isArchived);

        if (!empty($filters['type']) && in_array(strtoupper($filters['type']), ['CUSTOMER', 'SUPPLIER', 'BOTH'])) {
            $query->where('type', strtoupper($filters['type']));
        }

        if (!empty($filters['search'])) {
            $search = '%' . trim($filters['search']) . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('mobile', 'like', $search)
                    ->orWhere('normalized_mobile', 'like', $search);
            });
        }

        $sortBy = $filters['sort_by'] ?? 'name';
        $sortDir = strtolower($filters['sort_dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';

        if ($sortBy === 'recently_updated') {
            $query->orderBy('updated_at', 'desc');
        } else {
            $query->orderBy('name', $sortDir);
        }

        $perPage = min((int) ($filters['per_page'] ?? 20), 100);

        return $query->paginate($perPage);
    }
}
