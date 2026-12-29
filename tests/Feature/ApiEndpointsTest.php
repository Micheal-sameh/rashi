<?php

namespace Tests\Feature;

use App\Enums\BonusPenaltyStatus;
use App\Models\BonusPenalty;
use App\Models\Competition;
use App\Models\FcmToken;
use App\Models\Group;
use App\Models\Quiz;
use App\Models\Reward;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class ApiEndpointsTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    // ---- users -------------------------------------------------------

    public function test_users_index_is_forbidden_for_non_admins(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/users')->assertStatus(403);
    }

    public function test_users_index_lists_users_for_admins(): void
    {
        $admin = $this->makeAdmin();
        $this->makeUser();
        Sanctum::actingAs($admin);

        $this->getJson('/api/users')->assertOk()->assertJsonStructure(['data']);
    }

    public function test_me_returns_current_user(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->getJson('/api/users/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id);
    }

    public function test_user_can_view_own_profile(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->getJson("/api/users/{$user->id}/show")->assertOk();
    }

    public function test_user_cannot_view_unrelated_profile(): void
    {
        $user = $this->makeUser(['membership_code' => 'E1C1F1NR1']);
        $stranger = $this->makeUser(['membership_code' => 'E1C1F2NR1']);
        Sanctum::actingAs($user);

        $this->getJson("/api/users/{$stranger->id}/show")->assertStatus(403);
    }

    public function test_family_member_profile_hides_private_fields(): void
    {
        $user = $this->makeUser(['membership_code' => 'E1C1F5NR1']);
        $relative = $this->makeUser(['membership_code' => 'E1C1F5NR2']);
        Sanctum::actingAs($user);

        $response = $this->getJson("/api/users/{$relative->id}/show")->assertOk();

        foreach (['phone', 'email', 'points', 'score'] as $key) {
            $this->assertArrayNotHasKey($key, $response->json('data'));
        }
    }

    public function test_admin_can_view_any_profile(): void
    {
        $other = $this->makeUser();
        Sanctum::actingAs($this->makeAdmin());

        $this->getJson("/api/users/{$other->id}/show")->assertOk();
    }

    public function test_profile_pic_requires_an_image(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/users/profile-pic', [])->assertStatus(422);
    }

    public function test_leaderboard_rejects_unknown_group(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/users/leaderboard?group_id=999999')
            ->assertStatus(422)
            ->assertJsonValidationErrors('group_id');
    }

    public function test_leaderboard_rejects_group_the_user_does_not_belong_to(): void
    {
        $group = Group::factory()->create();
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/users/leaderboard?group_id='.$group->id)->assertStatus(422);
    }

    public function test_leaderboard_returns_ok_for_own_group(): void
    {
        $group = Group::factory()->create();
        $user = $this->makeUser();
        $user->groups()->attach($group->id);
        Sanctum::actingAs($user);

        $this->getJson('/api/users/leaderboard?group_id='.$group->id)->assertOk();
    }

    // ---- competitions / quizzes / questions ---------------------------

    public function test_competitions_index_returns_ok(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/competitions')->assertOk();
    }

    public function test_quizzes_index_requires_competition_id(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/quizzes')
            ->assertStatus(422)
            ->assertJsonValidationErrors('competition_id');
    }

    public function test_quizzes_index_returns_ok_for_competition(): void
    {
        $competition = Competition::factory()->create();
        Quiz::factory()->create(['competition_id' => $competition->id]);
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/quizzes?competition_id='.$competition->id)->assertOk();
    }

    public function test_quiz_dropdown_returns_ok(): void
    {
        $competition = Competition::factory()->create();
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/quizzes/dropdown/'.$competition->id)->assertOk();
    }

    public function test_questions_index_requires_quiz_id(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/questions')->assertStatus(422);
    }

    // ---- user answers --------------------------------------------------

    public function test_user_answers_require_payload(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/user-answers', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['quiz_id', 'questions']);
    }

    public function test_user_answers_reject_unknown_quiz(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/user-answers', ['quiz_id' => 999999, 'questions' => []])
            ->assertStatus(422);
    }

    // ---- rewards & orders ------------------------------------------------

    public function test_rewards_index_returns_ok(): void
    {
        Reward::factory()->create();
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/rewards')->assertOk();
    }

    public function test_orders_create_requires_reward_and_quantity(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/orders', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['reward_id', 'quantity']);
    }

    public function test_orders_create_rejects_zero_quantity(): void
    {
        $reward = Reward::factory()->create();
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/orders', ['reward_id' => $reward->id, 'quantity' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors('quantity');
    }

    public function test_orders_create_rejects_insufficient_points(): void
    {
        $reward = Reward::factory()->create(['points' => 100]);
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/orders', ['reward_id' => $reward->id, 'quantity' => 1])
            ->assertStatus(422);
    }

    public function test_orders_create_happy_path_charges_points(): void
    {
        $reward = Reward::factory()->create(['points' => 100, 'quantity' => 5]);
        $user = $this->makeUser();
        $user->forceFill(['points' => 500])->save();
        Sanctum::actingAs($user);

        $this->postJson('/api/orders', ['reward_id' => $reward->id, 'quantity' => 2])->assertOk();

        $this->assertSame(300, $user->fresh()->points);
        $this->assertSame(3, $reward->fresh()->quantity);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_my_orders_only_lists_own_orders(): void
    {
        $reward = Reward::factory()->create(['points' => 10, 'quantity' => 5]);
        $user = $this->makeUser();
        $user->forceFill(['points' => 100])->save();
        Sanctum::actingAs($user);
        $this->postJson('/api/orders', ['reward_id' => $reward->id, 'quantity' => 1])->assertOk();

        $this->getJson('/api/orders/my-orders')
            ->assertOk()
            ->assertJsonPath('additional_data.count', 1);
    }

    // ---- bonus / penalties -------------------------------------------------

    public function test_bonus_penalty_index_blocks_peeking_at_other_users(): void
    {
        $user = $this->makeUser();
        $other = $this->makeUser();
        Sanctum::actingAs($user);

        $this->getJson('/api/bonus-penalties?user_id='.$other->id)->assertStatus(403);
    }

    public function test_bonus_penalty_index_for_own_user(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/bonus-penalties')->assertOk();
    }

    public function test_bonus_penalty_store_validates_input(): void
    {
        Sanctum::actingAs($this->makeAdmin());

        $this->postJson('/api/bonus-penalties', ['type' => 5, 'points' => 0])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['user_id', 'type', 'points', 'reason']);
    }

    public function test_bonus_penalty_store_happy_path(): void
    {
        $target = $this->makeUser();
        Sanctum::actingAs($this->makeAdmin());

        $this->postJson('/api/bonus-penalties', [
            'user_id' => $target->id, 'type' => 1, 'points' => 5, 'reason' => 'Helpful',
        ])->assertOk();

        $this->assertDatabaseHas('bonuses_penalties', ['user_id' => $target->id, 'points' => 5]);
    }

    public function test_only_admins_can_file_a_bonus_or_penalty(): void
    {
        $data = ['user_id' => $this->makeUser()->id, 'type' => 1, 'points' => 5, 'reason' => 'Helpful'];

        // A member, including for themselves, and a reward agent.
        $member = $this->makeUser();
        $agent = $this->makeUser();
        $agent->assignRole(Role::findOrCreate('reward_agent', 'web'));

        foreach ([$member, $agent] as $user) {
            Sanctum::actingAs($user);
            $this->postJson('/api/bonus-penalties', $data)->assertStatus(403);
            $this->postJson('/api/bonus-penalties', ['user_id' => $user->id] + $data)->assertStatus(403);
        }

        $this->assertDatabaseCount('bonuses_penalties', 0);
    }

    public function test_bonus_penalty_show_is_owner_or_admin_only(): void
    {
        $owner = $this->makeUser();
        $bp = BonusPenalty::factory()->create([
            'user_id' => $owner->id,
            'status' => BonusPenaltyStatus::APPLIED,
        ]);

        Sanctum::actingAs($this->makeUser());
        $this->getJson("/api/bonus-penalties/{$bp->id}")->assertStatus(403);

        Sanctum::actingAs($owner);
        $this->getJson("/api/bonus-penalties/{$bp->id}")->assertOk();

        Sanctum::actingAs($this->makeAdmin());
        $this->getJson("/api/bonus-penalties/{$bp->id}")->assertOk();
    }

    // ---- point transfers -----------------------------------------------------

    public function test_transfer_request_validates_input(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/point-transfers/request', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receiver_id', 'points']);
    }

    public function test_transfer_to_self_is_rejected(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/point-transfers/request', ['receiver_id' => $user->id, 'points' => 5])
            ->assertStatus(422)
            ->assertJsonValidationErrors('receiver_id');
    }

    public function test_transfer_validate_requires_fields(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/point-transfers/validate', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receiver_id', 'points']);
    }

    public function test_transfer_validate_does_not_expose_user_records(): void
    {
        $sender = $this->makeUser(['membership_code' => 'E1C1F7NR1']);
        $stranger = $this->makeUser(['membership_code' => 'E1C1F8NR1']);
        Sanctum::actingAs($sender);

        $this->postJson('/api/point-transfers/validate', ['receiver_id' => $stranger->id, 'points' => 5])
            ->assertOk()
            ->assertJsonPath('valid', false)
            ->assertJsonMissingPath('sender')
            ->assertJsonMissingPath('receiver');
    }

    public function test_my_transfers_returns_ok(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/point-transfers/my-transfers')->assertOk()->assertJsonPath('success', true);
    }

    public function test_family_members_lists_relatives(): void
    {
        $user = $this->makeUser(['membership_code' => 'E1C1F7NR1']);
        $this->makeUser(['membership_code' => 'E1C1F7NR2']);
        Sanctum::actingAs($user);

        $this->getJson('/api/point-transfers/family-members')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_family_members_rejects_malformed_membership_code(): void
    {
        Sanctum::actingAs($this->makeUser(['membership_code' => 'garbage']));

        $this->getJson('/api/point-transfers/family-members')->assertStatus(400);
    }

    public function test_unknown_transfer_returns_404(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/point-transfers/999999')->assertStatus(404);
    }

    // ---- fcm tokens ------------------------------------------------------------

    public function test_fcm_token_store_validates_input(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/fcm-tokens', ['device_type' => 'toaster'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['token', 'imei', 'device_type']);
    }

    public function test_fcm_token_store_and_destroy(): void
    {
        $user = $this->makeUser();
        Sanctum::actingAs($user);

        $this->postJson('/api/fcm-tokens', [
            'token' => 'tok-123', 'imei' => 'imei-1', 'device_type' => 'android',
        ])->assertOk();
        $this->assertSame(1, FcmToken::where('user_id', $user->id)->count());

        $this->deleteJson('/api/fcm-tokens', ['token' => 'tok-123'])->assertOk();
        $this->assertSame(0, FcmToken::where('user_id', $user->id)->count());
    }

    public function test_fcm_token_destroy_requires_token(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->deleteJson('/api/fcm-tokens', [])->assertStatus(422)->assertJsonValidationErrors('token');
    }

    // ---- notifications ------------------------------------------------------------

    public function test_notifications_index_and_mark_all_read(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->getJson('/api/notifications')->assertOk();
        $this->putJson('/api/notifications/mark-all-read')->assertOk();
    }

    public function test_marking_unknown_notification_read_returns_404(): void
    {
        Sanctum::actingAs($this->makeUser());

        $this->putJson('/api/notifications/999999/read')->assertStatus(404);
    }

    public function test_only_the_recipient_can_mark_a_notification_read(): void
    {
        $owner = $this->makeUser();
        $notification = \App\Models\Notification::create([
            'title' => 'Hello', 'message' => 'Hi', 'type' => 'info',
            'subject_type' => \App\Models\User::class, 'subject_id' => $owner->id,
        ]);
        $userNotification = \App\Models\UserNotification::create([
            'user_id' => $owner->id, 'notification_id' => $notification->id,
        ]);

        // Someone else's notification looks like it does not exist.
        Sanctum::actingAs($this->makeUser());
        $this->putJson("/api/notifications/{$userNotification->id}/read")->assertStatus(404);
        $this->assertFalse($userNotification->fresh()->is_read);

        Sanctum::actingAs($owner);
        $this->putJson("/api/notifications/{$userNotification->id}/read")->assertOk();
        $this->assertTrue($userNotification->fresh()->is_read);
    }

    public function test_admin_bonus_penalty_index_lists_every_user(): void
    {
        BonusPenalty::factory()->create(['user_id' => $this->makeUser()->id, 'status' => BonusPenaltyStatus::APPLIED]);
        BonusPenalty::factory()->create(['user_id' => $this->makeUser()->id, 'status' => BonusPenaltyStatus::APPLIED]);

        Sanctum::actingAs($this->makeAdmin());
        $this->getJson('/api/bonus-penalties')->assertOk()->assertJsonCount(2, 'data');
    }

    // ---- content ---------------------------------------------------------------------

    public function test_content_endpoints_return_ok(): void
    {
        Sanctum::actingAs($this->makeUser());

        foreach (['/api/about_us', '/api/terms', '/api/social-media', '/api/info-videos'] as $url) {
            $this->getJson($url)->assertOk();
        }
    }

    public function test_versions_endpoint_is_public_and_defaults(): void
    {
        $this->getJson('/api/versions')
            ->assertOk()
            ->assertJsonStructure(['data' => ['ios_version', 'android_version']]);
    }
}
