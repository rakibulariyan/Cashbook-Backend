<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\CorrectLedgerEntryRequest;
use App\Http\Requests\CreateLedgerEntryRequest;
use App\Http\Requests\ReverseLedgerEntryRequest;
use App\Http\Resources\LedgerEntryResource;
use App\Models\LedgerEntry;
use App\Models\Party;
use App\Services\LedgerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LedgerEntryApiController extends BaseApiController
{
    public function __construct(
        protected LedgerService $ledgerService
    ) {}

    protected function getBusiness(Request $request)
    {
        $user = $request->user();
        $businessHeader = $request->header('X-Business-ID');
        if ($businessHeader) {
            $business = $user->businesses()->where('businesses.id', $businessHeader)->first();
            if ($business) return $business;
        }
        return $user->activeBusiness();
    }

    /**
     * Get entries for a party.
     * GET /api/v1/parties/{partyId}/entries
     */
    public function indexPartyEntries(Request $request, string $partyId): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $party = Party::where('business_id', $business->id)->where('id', $partyId)->first();
        if (!$party) {
            return $this->respondError('Party not found.', 'NOT_FOUND', null, 404);
        }

        $entries = $this->ledgerService->getPartyEntries($party, $request->all());

        return $this->respondSuccess([
            'entries' => LedgerEntryResource::collection($entries->items()),
            'pagination' => [
                'current_page' => $entries->currentPage(),
                'last_page' => $entries->lastPage(),
                'per_page' => $entries->perPage(),
                'total' => $entries->total(),
            ],
        ]);
    }

    /**
     * Create a new ledger entry for a party.
     * POST /api/v1/parties/{partyId}/entries
     */
    public function storePartyEntry(CreateLedgerEntryRequest $request, string $partyId): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $party = Party::where('business_id', $business->id)->where('id', $partyId)->first();
        if (!$party) {
            return $this->respondError('Party not found.', 'NOT_FOUND', null, 404);
        }

        $entry = $this->ledgerService->createEntry($business, $party, $request->validated(), $request->user());

        return $this->respondSuccess(new LedgerEntryResource($entry), 'Ledger entry posted successfully.', 201);
    }

    /**
     * Show entry by ID.
     * GET /api/v1/entries/{id}
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $entry = LedgerEntry::where('business_id', $business->id)->where('id', $id)->first();
        if (!$entry) {
            return $this->respondError('Ledger entry not found.', 'NOT_FOUND', null, 404);
        }

        return $this->respondSuccess(new LedgerEntryResource($entry));
    }

    /**
     * Reverse an entry.
     * POST /api/v1/entries/{id}/reverse
     */
    public function reverse(ReverseLedgerEntryRequest $request, string $id): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $entry = LedgerEntry::where('business_id', $business->id)->where('id', $id)->first();
        if (!$entry) {
            return $this->respondError('Ledger entry not found.', 'NOT_FOUND', null, 404);
        }

        try {
            $reversal = $this->ledgerService->reverseEntry($entry, $request->validated()['reason'], $request->user());
            return $this->respondSuccess(new LedgerEntryResource($reversal), 'Ledger entry reversed successfully.');
        } catch (\InvalidArgumentException $e) {
            return $this->respondError($e->getMessage(), 'INVALID_OPERATION', null, 422);
        }
    }

    /**
     * Correct an entry atomically (reversal + replacement).
     * POST /api/v1/entries/{id}/correct
     */
    public function correct(CorrectLedgerEntryRequest $request, string $id): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $entry = LedgerEntry::where('business_id', $business->id)->where('id', $id)->first();
        if (!$entry) {
            return $this->respondError('Ledger entry not found.', 'NOT_FOUND', null, 404);
        }

        try {
            $validated = $request->validated();
            $reason = $validated['reason'];
            unset($validated['reason']);

            $result = $this->ledgerService->correctEntry($entry, $validated, $reason, $request->user());

            return $this->respondSuccess([
                'original' => new LedgerEntryResource($result['original']),
                'reversal' => new LedgerEntryResource($result['reversal']),
                'replacement' => new LedgerEntryResource($result['replacement']),
            ], 'Ledger entry corrected successfully.');
        } catch (\InvalidArgumentException $e) {
            return $this->respondError($e->getMessage(), 'INVALID_OPERATION', null, 422);
        }
    }
}
