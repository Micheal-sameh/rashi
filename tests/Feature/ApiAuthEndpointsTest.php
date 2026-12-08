<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class ApiAuthEndpointsTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    public function test_qr_code_login_endpoints_are_gone(): void
    {
        $this->postJson('/api/auth/login', ['qr_code' => 'anything'])->assertNotFound();
        $this->post('/auth/login/qr', ['qr_code' => 'anything'])->assertNotFound();
        $this->assertGuest();
    }

    public function test_refresh_requires_token(): void
    {
        $this->postJson('/api/auth/refresh', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('refresh_token');
    }

    public function test_refresh_rejects_unknown_token(): void
    {
        $this->postJson('/api/auth/refresh', ['refresh_token' => str_repeat('a', 64)])
            ->assertStatus(401);
    }

    public function test_sso_login_requires_access_token(): void
    {
        $this->postJson('/api/auth/sso/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('access_token');
    }

    public function test_sso_login_rejects_oversized_token(): void
    {
        $this->postJson('/api/auth/sso/login', ['access_token' => str_repeat('a', 5000)])
            ->assertStatus(422)
            ->assertJsonValidationErrors('access_token');
    }

    public function test_logout_revokes_the_access_token(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_user_endpoint_returns_authenticated_user(): void
    {
        $user = $this->makeUser();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_invalid_bearer_token_is_rejected(): void
    {
        $this->withToken('999|nonsense')->getJson('/api/users/me')->assertStatus(401);
    }
}
