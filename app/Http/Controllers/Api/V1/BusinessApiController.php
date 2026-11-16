<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BusinessApiController extends BaseApiController
{
    /**
     * Create onboarding business profile.
     * POST /api/v1/onboarding/business
     */
    public function createBusiness(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'merchant_name' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:100',
            'gstin' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => 'nullable|string|max:20',
        ]);

        if (!empty($validated['merchant_name']) && empty($user->name)) {
            $user->update(['name' => $validated['merchant_name']]);
        }

        $business = Business::create([
            'name' => $validated['business_name'],
            'category' => $validated['category'] ?? 'General Store',
            'gstin' => $validated['gstin'] ?? null,
            'address' => $validated['address'] ?? null,
            'city' => $validated['city'] ?? null,
            'state' => $validated['state'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'currency' => 'INR',
            'created_by' => $user->id,
        ]);

        BusinessMember::create([
            'business_id' => $business->id,
            'user_id' => $user->id,
            'role' => 'owner',
            'status' => 'active',
        ]);

        AuditLog::record('business.created', 'user', $user->id, 'business', $business->id, [
            'name' => $business->name,
            'category' => $business->category,
        ]);

        return $this->respondSuccess([
            'id' => $business->id,
            'name' => $business->name,
            'category' => $business->category,
            'gstin' => $business->gstin,
            'address' => $business->address,
            'city' => $business->city,
            'state' => $business->state,
            'pincode' => $business->pincode,
        ], 'Business profile created successfully.', 201);
    }

    /**
     * Get currently active business profile.
     * GET /api/v1/business/active
     */
    public function getActiveBusiness(Request $request): JsonResponse
    {
        $user = $request->user();
        $business = $user->activeBusiness();

        if (!$business) {
            return $this->respondError(
                'No active business found for this account.',
                'NOT_FOUND',
                null,
                404
            );
        }

        return $this->respondSuccess([
            'id' => $business->id,
            'name' => $business->name,
            'category' => $business->category,
            'gstin' => $business->gstin,
            'address' => $business->address,
            'city' => $business->city,
            'state' => $business->state,
            'pincode' => $business->pincode,
        ]);
    }
}
