<?php

namespace Tests\Feature;

use App\Events\UserPointsUpdated;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class RealtimePointsTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    public function test_every_way_of_changing_the_balance_announces_it(): void
    {
        $user = $this->makeUser();
        Event::fake([UserPointsUpdated::class]);
        Cache::put('auth_user_'.$user->id, $user);

        $user->increment('points', 10);
        $user->decrement('points', 3);
        $user->increment('score', 5);
        $user->forceFill(['points' => 100])->save();

        Event::assertDispatchedTimes(UserPointsUpdated::class, 4);
        $this->assertFalse(Cache::has('auth_user_'.$user->id), '/users/me must not answer with the old balance');
    }

    public function test_other_changes_and_rolled_back_ones_are_silent(): void
    {
        $user = $this->makeUser();
        Event::fake([UserPointsUpdated::class]);

        $user->update(['name' => 'Renamed']);
        try {
            DB::transaction(function () use ($user) {
                $user->increment('points', 10);
                throw new \RuntimeException('rolled back');
            });
        } catch (\RuntimeException) {
        }

        Event::assertNotDispatched(UserPointsUpdated::class);
    }

    public function test_the_message_is_the_one_the_app_reads(): void
    {
        $user = $this->makeUser();
        $user->forceFill(['points' => 40, 'score' => 70])->save();
        $event = new UserPointsUpdated($user->id);

        $this->assertSame('private-App.Models.User.'.$user->id, $event->broadcastOn()->name);
        $this->assertSame('points.updated', $event->broadcastAs());
        $this->assertSame(['points' => 40, 'score' => 70], $event->broadcastWith());
    }

    public function test_the_app_can_join_only_its_own_channel_with_its_token(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'key',
            'broadcasting.connections.reverb.secret' => 'secret',
            'broadcasting.connections.reverb.app_id' => 'id',
        ]);
        require base_path('routes/channels.php');

        $user = $this->makeUser();
        $other = $this->makeUser();
        $token = $user->createToken('phone')->plainTextToken;
        $join = fn (int $id) => $this->withToken($token)->post('/broadcasting/auth', [
            'socket_id' => '1.2', 'channel_name' => 'private-App.Models.User.'.$id,
        ], ['Accept' => 'application/json']);

        $join($user->id)->assertOk()->assertJsonStructure(['auth']);
        $join($other->id)->assertForbidden();
    }

    public function test_websocket_accepts_the_app_but_not_other_websites(): void
    {
        $allowed = config('reverb.apps.apps.0.allowed_origins');

        $this->assertContains('', $allowed);
        $this->assertNotContains('*', $allowed);
    }
}
