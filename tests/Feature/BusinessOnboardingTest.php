<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessOnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_business_profile_with_required_fields_only(): void
    {
        $user = User::create([
            'email' => 'merchant@example.com',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/onboarding/business', [
                'business_name' => 'Mahadev Traders',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Mahadev Traders',
                    'category' => 'Kirana & Grocery',
                ],
            ]);

        $this->assertDatabaseHas('businesses', [
            'name' => 'Mahadev Traders',
            'created_by' => $user->id,
        ]);

        $this->assertDatabaseHas('business_members', [
            'user_id' => $user->id,
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    public function test_can_create_business_profile_with_all_optional_fields(): void
    {
        $user = User::create([
            'email' => 'merchant_full@example.com',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/onboarding/business', [
                'merchant_name' => 'Ramesh Kumar',
                'business_name' => 'Mahadev Enterprises',
                'category' => 'Wholesale / Distributor',
                'gstin' => '07AAAAA0000A1Z5',
                'address' => 'Shop 42, Main Wholesale Market',
                'city' => 'New Delhi',
                'state' => 'Delhi',
                'pincode' => '110001',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Mahadev Enterprises',
                    'category' => 'Wholesale / Distributor',
                    'gstin' => '07AAAAA0000A1Z5',
                    'city' => 'New Delhi',
                    'pincode' => '110001',
                ],
            ]);

        $this->assertEquals('Ramesh Kumar', $user->fresh()->name);
    }

    public function test_cannot_create_business_with_invalid_gstin(): void
    {
        $user = User::create([
            'email' => 'bad_gstin@example.com',
            'status' => 'active',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/onboarding/business', [
                'business_name' => 'Shop Name',
                'gstin' => 'INVALID_GSTIN_123',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['gstin']);
    }

    public function test_cannot_create_business_with_invalid_pincode(): void
    {
        $user = User::create([
            'email' => 'bad_pin@example.com',
            'status' => 'active',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/onboarding/business', [
                'business_name' => 'Shop Name',
                'pincode' => '1234', // Must be 6 digits
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['pincode']);
    }

    public function test_duplicate_submission_with_same_name_returns_existing_business_safely(): void
    {
        $user = User::create([
            'email' => 'duplicate@example.com',
            'status' => 'active',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        // First creation
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/onboarding/business', [
                'business_name' => 'Idempotent Shop',
            ])->assertStatus(201);

        // Immediate duplicate submission with same name
        $secondResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/onboarding/business', [
                'business_name' => 'Idempotent Shop',
            ]);

        $secondResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Idempotent Shop',
                ],
            ]);

        // Exactly one business should exist
        $this->assertEquals(1, Business::where('created_by', $user->id)->count());
    }

    public function test_unauthenticated_user_cannot_create_business(): void
    {
        $response = $this->postJson('/api/v1/onboarding/business', [
            'business_name' => 'Unauthorized Shop',
        ]);

        $response->assertStatus(401);
    }

    public function test_can_get_active_business(): void
    {
        $user = User::create([
            'email' => 'active_biz@example.com',
            'status' => 'active',
        ]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/onboarding/business', [
                'business_name' => 'Active Kirana',
            ])->assertStatus(201);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/business/active');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Active Kirana',
                ],
            ]);
    }
}
