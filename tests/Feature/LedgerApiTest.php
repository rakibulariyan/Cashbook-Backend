<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\BusinessMember;
use App\Models\LedgerEntry;
use App\Models\Party;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LedgerApiTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Business $business;
    protected Party $party;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::create([
            'email' => 'merchant@example.com',
            'status' => 'active',
        ]);
        $this->token = $this->user->createToken('test')->plainTextToken;

        $this->business = Business::create([
            'name' => 'General Store',
            'created_by' => $this->user->id,
        ]);

        BusinessMember::create([
            'business_id' => $this->business->id,
            'user_id' => $this->user->id,
            'role' => 'owner',
            'status' => 'active',
        ]);

        $this->party = Party::create([
            'business_id' => $this->business->id,
            'name' => 'Sharma Retail',
            'type' => 'CUSTOMER',
        ]);
    }

    public function test_can_post_gave_entry_with_idempotency_key(): void
    {
        $idempotencyKey = 'TEST_IDEMPOTENCY_123';

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/v1/parties/{$this->party->id}/entries", [
                'direction' => 'GAVE',
                'amount' => 2500.50,
                'notes' => 'Kirana stock on credit',
                'idempotency_key' => $idempotencyKey,
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data' => [
                    'direction' => 'GAVE',
                    'amount' => 2500.50,
                    'notes' => 'Kirana stock on credit',
                ],
            ]);

        // Duplicate submission with same idempotency key returns same entry
        $duplicateResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/v1/parties/{$this->party->id}/entries", [
                'direction' => 'GAVE',
                'amount' => 2500.50,
                'idempotency_key' => $idempotencyKey,
            ]);

        $duplicateResponse->assertStatus(201);
        $this->assertEquals(1, LedgerEntry::where('idempotency_key', $idempotencyKey)->count());
    }

    public function test_can_reverse_posted_entry(): void
    {
        $entry = LedgerEntry::create([
            'business_id' => $this->business->id,
            'party_id' => $this->party->id,
            'direction' => 'GAVE',
            'amount' => 1000.00,
            'entry_date' => now(),
            'idempotency_key' => 'ORIGINAL_123',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/v1/entries/{$entry->id}/reverse", [
                'reason' => 'Duplicate transaction entered by mistake',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'direction' => 'GOT',
                    'amount' => 1000.00,
                    'is_reversed' => true,
                    'reversal_of_entry_id' => $entry->id,
                ],
            ]);

        $this->assertTrue($entry->fresh()->is_reversed);
    }

    public function test_cannot_reverse_already_reversed_entry(): void
    {
        $entry = LedgerEntry::create([
            'business_id' => $this->business->id,
            'party_id' => $this->party->id,
            'direction' => 'GAVE',
            'amount' => 1000.00,
            'entry_date' => now(),
            'is_reversed' => true,
            'idempotency_key' => 'ORIGINAL_REV',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/v1/entries/{$entry->id}/reverse", [
                'reason' => 'Second attempt',
            ]);

        $response->assertStatus(422);
    }

    public function test_atomic_entry_correction_creates_reversal_and_replacement(): void
    {
        $entry = LedgerEntry::create([
            'business_id' => $this->business->id,
            'party_id' => $this->party->id,
            'direction' => 'GAVE',
            'amount' => 5000.00,
            'entry_date' => now(),
            'notes' => 'Wrong amount entered',
            'idempotency_key' => 'TO_CORRECT_123',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson("/api/v1/entries/{$entry->id}/correct", [
                'reason' => 'Correcting amount from 5000 to 4500',
                'amount' => 4500.00,
                'direction' => 'GAVE',
                'notes' => 'Corrected amount bill #102',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'original' => [
                        'id' => $entry->id,
                        'is_reversed' => true,
                    ],
                    'reversal' => [
                        'direction' => 'GOT',
                        'amount' => 5000.00,
                        'is_reversed' => true,
                        'reversal_of_entry_id' => $entry->id,
                    ],
                    'replacement' => [
                        'direction' => 'GAVE',
                        'amount' => 4500.00,
                        'is_reversed' => false,
                        'reversal_of_entry_id' => $entry->id,
                    ],
                ],
            ]);
    }
}
