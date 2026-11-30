<?php

namespace Tests\Feature;

use App\Http\Resources\LeaderBoardResource;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeaderboardPrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_leaderboard_resource_hides_sensitive_fields()
    {
        $user = User::factory()->create();
        $user->rank = 1;

        $data = (new LeaderBoardResource($user))->toArray(request());

        foreach (['email', 'phone', 'points', 'membership_code', 'role', 'groups'] as $key) {
            $this->assertArrayNotHasKey($key, $data);
        }
        $this->assertSame($user->name, $data['name']);
        $this->assertSame(1, $data['rank']);
    }

    public function test_user_without_groups_does_not_error()
    {
        $user = User::factory()->create();
        \Laravel\Sanctum\Sanctum::actingAs($user);

        $response = $this->getJson('/api/users/leaderboard');

        $this->assertLessThan(500, $response->getStatusCode());
    }
}
