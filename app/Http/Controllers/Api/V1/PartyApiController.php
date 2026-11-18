<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Http\Requests\CreatePartyRequest;
use App\Http\Requests\UpdatePartyRequest;
use App\Http\Resources\PartyResource;
use App\Models\Party;
use App\Services\LedgerService;
use App\Services\PartyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartyApiController extends BaseApiController
{
    public function __construct(
        protected PartyService $partyService,
        protected LedgerService $ledgerService
    ) {}

    /**
     * Get active business from user or header.
     */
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
     * List parties.
     * GET /api/v1/parties
     */
    public function index(Request $request): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $parties = $this->partyService->getParties($business, $request->all());

        return $this->respondSuccess([
            'parties' => PartyResource::collection($parties->items()),
            'pagination' => [
                'current_page' => $parties->currentPage(),
                'last_page' => $parties->lastPage(),
                'per_page' => $parties->perPage(),
                'total' => $parties->total(),
            ],
        ]);
    }

    /**
     * Create a new party.
     * POST /api/v1/parties
     */
    public function store(CreatePartyRequest $request): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $validated = $request->validated();
        $mobile = $validated['mobile'] ?? null;
        $allowDuplicate = filter_var($validated['allow_duplicate_phone'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($mobile && !$allowDuplicate) {
            $normalized = $this->partyService->normalizePhone($mobile);
            if ($normalized) {
                $existing = $this->partyService->findDuplicatePhone($business->id, $normalized);
                if ($existing) {
                    return $this->respondError(
                        "A party '{$existing->name}' with phone {$normalized} already exists in your Khata.",
                        'DUPLICATE_PHONE',
                        ['existing_party' => new PartyResource($existing)],
                        409
                    );
                }
            }
        }

        $party = $this->partyService->createParty($business, $validated, $request->user());

        return $this->respondSuccess(new PartyResource($party), 'Party created successfully.', 201);
    }

    /**
     * Show a party by ID.
     * GET /api/v1/parties/{id}
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $party = Party::where('business_id', $business->id)->where('id', $id)->first();
        if (!$party) {
            return $this->respondError('Party not found.', 'NOT_FOUND', null, 404);
        }

        return $this->respondSuccess(new PartyResource($party));
    }

    /**
     * Update a party.
     * PUT /api/v1/parties/{id}
     */
    public function update(UpdatePartyRequest $request, string $id): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $party = Party::where('business_id', $business->id)->where('id', $id)->first();
        if (!$party) {
            return $this->respondError('Party not found.', 'NOT_FOUND', null, 404);
        }

        $validated = $request->validated();
        $mobile = $validated['mobile'] ?? null;
        $allowDuplicate = filter_var($validated['allow_duplicate_phone'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($mobile && !$allowDuplicate) {
            $normalized = $this->partyService->normalizePhone($mobile);
            if ($normalized) {
                $existing = $this->partyService->findDuplicatePhone($business->id, $normalized, $party->id);
                if ($existing) {
                    return $this->respondError(
                        "A party '{$existing->name}' with phone {$normalized} already exists in your Khata.",
                        'DUPLICATE_PHONE',
                        ['existing_party' => new PartyResource($existing)],
                        409
                    );
                }
            }
        }

        $updated = $this->partyService->updateParty($party, $validated);

        return $this->respondSuccess(new PartyResource($updated), 'Party updated successfully.');
    }

    /**
     * Archive a party.
     * POST /api/v1/parties/{id}/archive
     */
    public function archive(Request $request, string $id): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $party = Party::where('business_id', $business->id)->where('id', $id)->first();
        if (!$party) {
            return $this->respondError('Party not found.', 'NOT_FOUND', null, 404);
        }

        $archived = $this->partyService->archiveParty($party);

        return $this->respondSuccess(new PartyResource($archived), 'Party archived successfully.');
    }

    /**
     * Restore an archived party.
     * POST /api/v1/parties/{id}/restore
     */
    public function restore(Request $request, string $id): JsonResponse
    {
        $business = $this->getBusiness($request);
        if (!$business) {
            return $this->respondError('No active business context found.', 'NO_BUSINESS', null, 403);
        }

        $party = Party::where('business_id', $business->id)->where('id', $id)->first();
        if (!$party) {
            return $this->respondError('Party not found.', 'NOT_FOUND', null, 404);
        }

        $restored = $this->partyService->restoreParty($party);

        return $this->respondSuccess(new PartyResource($restored), 'Party restored successfully.');
    }
}
