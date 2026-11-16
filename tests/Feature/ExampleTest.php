<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Test the public landing page loads with HTTP 200.
     */
    public function test_the_public_landing_page_loads(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('CashBook One');
        $response->assertSee('Digital Khata Built for Indian Businesses');
    }

    /**
     * Test public authentication pages load.
     */
    public function test_public_auth_pages_load(): void
    {
        $login = $this->get('/login');
        $login->assertStatus(200);
        $login->assertSee('Sign In to Your Khata');

        $register = $this->get('/register');
        $register->assertStatus(200);
        $register->assertSee('Create Your Digital Khata');
    }

    /**
     * Test API health check endpoint returns JSON.
     */
    public function test_api_health_endpoint_returns_json(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'status' => 'healthy',
                'service' => 'CashBook One API',
                'domain' => 'cashbook.barakwebsoft.com',
            ]);
    }

    /**
     * Test unauthenticated API requests return 401 JSON and NOT a redirect.
     */
    public function test_unauthenticated_api_request_returns_401_json(): void
    {
        $response = $this->getJson('/api/v1/user');

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error' => [
                    'code' => 'UNAUTHENTICATED',
                ],
            ]);
    }
}
