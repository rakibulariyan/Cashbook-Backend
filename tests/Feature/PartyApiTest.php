<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMember;
use App\Models\Party;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartyApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Business $business;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'email' => 'merchant@example.com',
            'phone' => '9876543210',
            'status' => 'active',
        ]);
        $this->token = $this->user->createToken('test')->plainTextToken;

        $this->business = Business::create([
            'name' => 'Kirana Store',
            'created_by' => $this->user->id,
        ]);

        BusinessMember::create([
            'business_id' => $this->business->id,
            'user_id' => $this->user->id,
            'role' => 'owner',
            'status' => 'active',
        ]);
    }

    public function test_can_create_customer_party(): void
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/parties', [
                'name' => 'Rahul Verma',
                'mobile' => '9876543210',
                'type' => 'CUSTOMER',
                'opening_balance' => 500.00,
                'opening_balance_type' => 'GET',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'Rahul Verma',
                    'mobile' => '9876543210',
                    'type' => 'CUSTOMER',
                    'opening_balance' => 500.00,
                    'opening_balance_type' => 'GET',
                ],
            ]);

        $this->assertDatabaseHas('parties', [
            'name' => 'Rahul Verma',
            'business_id' => $this->business->id,
            'normalized_mobile' => '9876543210',
        ]);
    }

    public function test_detects_duplicate_phone_number_unless_allowed(): void
    {
        Party::create([
            'business_id' => $this->business->id,
            'name' => 'Rahul Stores',
            'mobile' => '9876543210',
            'normalized_mobile' => '9876543210',
            'type' => 'CUSTOMER',
        ]);

        // Second creation attempt with same mobile should fail with 409
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/parties', [
                'name' => 'Rahul Duplicate',
                'mobile' => '9876543210',
                'type' => 'CUSTOMER',
            ]);

        $response->assertStatus(409)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'DUPLICATE_PHONE',
                ],
            ]);

        // Should succeed when allow_duplicate_phone = true
        $allowedResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/parties', [
                'name' => 'Rahul Duplicate',
                'mobile' => '9876543210',
                'type' => 'CUSTOMER',
                'allow_duplicate_phone' => true,
            ]);

        $allowedResponse->assertStatus(201);
    }

    public function test_can_list_and_filter_parties(): void
    {
        Party::create(['business_id' => $this->business->id, 'name' => 'Amit Kumar', 'type' => 'CUSTOMER']);
        Party::create(['business_id' => $this->business->id, 'name' => 'Sharma Traders', 'type' => 'SUPPLIER']);
        Party::create(['business_id' => $this->business->id, 'name' => 'Verma Both', 'type' => 'BOTH']);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/parties?type=CUSTOMER');

        $response->assertStatus(200)
            ->assertJsonCount(1, 'data.parties');

        $searchResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/parties?search=Sharma');

        $searchResponse->assertStatus(200)
            ->assertJsonCount(1, 'data.parties');
    }

    public function test_can_archive_and_restore_party(): void
    {
        $party = Party::create(['business_id' => $this->business->id, 'name' => 'To Archive', 'type' => 'CUSTOMER']);

        $archiveResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/v1/parties/{$party->id}/archive");

        $archiveResponse->assertStatus(200)
            ->assertJsonPath('data.is_archived', true);

        $restoreResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/v1/parties/{$party->id}/restore");

        $restoreResponse->assertStatus(200)
            ->assertJsonPath('data.is_archived', false);
    }
}
