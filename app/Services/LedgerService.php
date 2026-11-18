<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\LedgerEntry;
use App\Models\Party;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class LedgerService
{
    /**
     * Create a new posted ledger entry with idempotency check.
     */
    public function createEntry(Business $business, Party $party, array $data, ?User $user = null): LedgerEntry
    {
        $idempotencyKey = $data['idempotency_key'] ?? (string) Str::uuid();

        // Check idempotency
        $existing = LedgerEntry::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($business, $party, $data, $idempotencyKey, $user) {
            $entry = LedgerEntry::create([
                'business_id' => $business->id,
                'party_id' => $party->id,
                'direction' => strtoupper($data['direction']),
                'amount' => $data['amount'],
                'entry_date' => $data['entry_date'] ?? now(),
                'due_date' => $data['due_date'] ?? null,
                'notes' => $data['notes'] ?? null,
                'payment_mode' => $data['payment_mode'] ?? null,
                'attachment_url' => $data['attachment_url'] ?? null,
                'is_reversed' => false,
                'idempotency_key' => $idempotencyKey,
                'created_by' => $user?->id,
            ]);

            $party->touch();

            return $entry;
        });
    }

    /**
     * Reverse a posted entry (Cancel without replacement).
     */
    public function reverseEntry(LedgerEntry $entry, string $reason, ?User $user = null): LedgerEntry
    {
        if ($entry->is_reversed) {
            throw new \InvalidArgumentException('This entry has already been reversed.');
        }

        return DB::transaction(function () use ($entry, $reason, $user) {
            // Mark original as reversed
            $entry->update([
                'is_reversed' => true,
                'reversal_reason' => $reason,
            ]);

            // Create reversal entry (opposite direction)
            $reversalEntry = LedgerEntry::create([
                'business_id' => $entry->business_id,
                'party_id' => $entry->party_id,
                'direction' => $entry->direction === 'GAVE' ? 'GOT' : 'GAVE',
                'amount' => $entry->amount,
                'entry_date' => now(),
                'notes' => 'REVERSAL: ' . $reason,
                'payment_mode' => $entry->payment_mode,
                'is_reversed' => true,
                'reversal_of_entry_id' => $entry->id,
                'reversal_reason' => $reason,
                'idempotency_key' => 'REVERSAL_' . $entry->id . '_' . time(),
                'created_by' => $user?->id,
            ]);

            // Audit log using helper method
            AuditLog::record(
                action: 'LEDGER_ENTRY_REVERSED',
                actorType: $user ? 'user' : 'system',
                actorId: $user?->id,
                targetType: LedgerEntry::class,
                targetId: $entry->id,
                details: [
                    'original_entry_id' => $entry->id,
                    'reversal_entry_id' => $reversalEntry->id,
                    'reason' => $reason,
                ]
            );

            $entry->party?->touch();

            return $reversalEntry;
        });
    }

    /**
     * Correct a posted entry atomically (Reversal + Replacement).
     */
    public function correctEntry(LedgerEntry $originalEntry, array $correctedData, string $reason, ?User $user = null): array
    {
        if ($originalEntry->is_reversed) {
            throw new \InvalidArgumentException('Cannot correct an entry that is already reversed.');
        }

        return DB::transaction(function () use ($originalEntry, $correctedData, $reason, $user) {
            // 1. Mark original as reversed
            $originalEntry->update([
                'is_reversed' => true,
                'reversal_reason' => 'CORRECTION: ' . $reason,
            ]);

            // 2. Create reversal entry
            $reversalEntry = LedgerEntry::create([
                'business_id' => $originalEntry->business_id,
                'party_id' => $originalEntry->party_id,
                'direction' => $originalEntry->direction === 'GAVE' ? 'GOT' : 'GAVE',
                'amount' => $originalEntry->amount,
                'entry_date' => now(),
                'notes' => 'REVERSAL FOR CORRECTION: ' . $reason,
                'is_reversed' => true,
                'reversal_of_entry_id' => $originalEntry->id,
                'reversal_reason' => $reason,
                'idempotency_key' => 'CORRECTION_REV_' . $originalEntry->id . '_' . time(),
                'created_by' => $user?->id,
            ]);

            // 3. Create replacement entry
            $replacementEntry = LedgerEntry::create([
                'business_id' => $originalEntry->business_id,
                'party_id' => $originalEntry->party_id,
                'direction' => strtoupper($correctedData['direction'] ?? $originalEntry->direction),
                'amount' => $correctedData['amount'] ?? $originalEntry->amount,
                'entry_date' => $correctedData['entry_date'] ?? $originalEntry->entry_date,
                'due_date' => $correctedData['due_date'] ?? $originalEntry->due_date,
                'notes' => $correctedData['notes'] ?? $originalEntry->notes,
                'payment_mode' => $correctedData['payment_mode'] ?? $originalEntry->payment_mode,
                'attachment_url' => $correctedData['attachment_url'] ?? $originalEntry->attachment_url,
                'is_reversed' => false,
                'reversal_of_entry_id' => $originalEntry->id,
                'idempotency_key' => 'CORRECTION_REPL_' . $originalEntry->id . '_' . time(),
                'created_by' => $user?->id,
            ]);

            // 4. Audit Log
            AuditLog::record(
                action: 'LEDGER_ENTRY_CORRECTED',
                actorType: $user ? 'user' : 'system',
                actorId: $user?->id,
                targetType: LedgerEntry::class,
                targetId: $originalEntry->id,
                details: [
                    'original_entry_id' => $originalEntry->id,
                    'reversal_entry_id' => $reversalEntry->id,
                    'replacement_entry_id' => $replacementEntry->id,
                    'reason' => $reason,
                ]
            );

            $originalEntry->party?->touch();

            return [
                'original' => $originalEntry,
                'reversal' => $reversalEntry,
                'replacement' => $replacementEntry,
            ];
        });
    }

    /**
     * Get entries for a party with filtering & pagination.
     */
    public function getPartyEntries(Party $party, array $filters = []): LengthAwarePaginator
    {
        $query = LedgerEntry::where('party_id', $party->id);

        if (!empty($filters['direction']) && in_array(strtoupper($filters['direction']), ['GAVE', 'GOT'])) {
            $query->where('direction', strtoupper($filters['direction']));
        }

        if (!empty($filters['start_date'])) {
            $query->where('entry_date', '>=', $filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $query->where('entry_date', '<=', $filters['end_date']);
        }

        $query->orderBy('entry_date', 'desc')->orderBy('created_at', 'desc');

        $perPage = min((int) ($filters['per_page'] ?? 30), 100);

        return $query->paginate($perPage);
    }
}
