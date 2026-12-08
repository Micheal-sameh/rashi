<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiErrorHandlingTest extends TestCase
{
    use RefreshDatabase;

    public function test_unauthenticated_request_without_accept_header_returns_json_401(): void
    {
        $response = $this->call('GET', '/api/rewards');

        $response->assertStatus(401);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonStructure(['status_code', 'message']);
    }

    public function test_invalid_payload_without_accept_header_returns_json_422(): void
    {
        $response = $this->call('POST', '/api/auth/sso/login', []);

        $response->assertStatus(422);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonStructure(['errors']);
    }

    public function test_unknown_api_path_returns_json_404(): void
    {
        $response = $this->call('GET', '/api/this-route-does-not-exist');

        $response->assertStatus(404);
        $response->assertHeader('Content-Type', 'application/json');
        $response->assertJsonStructure(['status_code', 'message']);
    }
}
