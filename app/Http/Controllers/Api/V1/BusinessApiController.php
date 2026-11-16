<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\BaseApiController;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessMember;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
            'gstin' => ['nullable', 'string', 'regex:/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z]{1}[1-9A-Z]{1}Z[0-9A-Z]{1}$/i'],
            'email' => 'nullable|email|max:255',
            'address' => 'nullable|string|max:500',
            'city' => 'nullable|string|max:100',
            'state' => 'nullable|string|max:100',
            'pincode' => ['nullable', 'string', 'regex:/^[0-9]{6}$/'],
        ], [
            'gstin.regex' => 'Please provide a valid 15-character GSTIN format (e.g. 07AAAAA0000A1Z5).',
            'pincode.regex' => 'Please provide a valid 6-digit Pincode.',
        ]);

        // Duplicate / Idempotency protection: if business with this name already exists for user, return it safely
        $existing = $user->businesses()
            ->where('name', $validated['business_name'])
            ->first();

        if ($existing) {
            return $this->respondSuccess([
                'id' => $existing->id,
                'name' => $existing->name,
                'category' => $existing->category,
                'gstin' => $existing->gstin,
                'address' => $existing->address,
                'city' => $existing->city,
                'state' => $existing->state,
                'pincode' => $existing->pincode,
            ], 'Business profile already exists.', 200);
        }

        $business = DB::transaction(function () use ($user, $validated) {
            if (!empty($validated['merchant_name']) && empty($user->name)) {
                $user->update(['name' => $validated['merchant_name']]);
            }

            $business = Business::create([
                'name' => $validated['business_name'],
                'category' => $validated['category'] ?? 'Kirana & Grocery',
                'gstin' => !empty($validated['gstin']) ? strtoupper(trim($validated['gstin'])) : null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'pincode' => $validated['pincode'] ?? null,
                'currency' => 'INR',
                'created_by' => $user->id,
            ]);

            BusinessMember::firstOrCreate([
                'business_id' => $business->id,
                'user_id' => $user->id,
            ], [
                'role' => 'owner',
                'status' => 'active',
            ]);

            AuditLog::record('business.created', 'user', $user->id, 'business', $business->id, [
                'name' => $business->name,
                'category' => $business->category,
            ]);

            return $business;
        });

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
