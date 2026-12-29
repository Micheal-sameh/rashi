<?php

namespace Tests\Feature;

use App\Enums\BonusPenaltyStatus;
use App\Enums\RewardStatus;
use App\Models\BonusPenalty;
use App\Models\Group;
use App\Models\InfoVideo;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/**
 * Admin (session-authenticated) web panel: page rendering, validation errors and happy paths.
 */
class AdminWebTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = $this->makeAdmin();
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin);
    }

    // ---- login / logout ----------------------------------------------------

    public function test_login_page_is_public(): void
    {
        $this->get('/admin/auth/login')->assertOk();
    }

    public function test_the_root_opens_the_web_app(): void
    {
        $this->get('/')->assertRedirect(route('webapp'));
        $this->get('/app')->assertOk();
    }

    public function test_slash_admin_opens_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect(route('competitions.index'));
        $this->get(route('competitions.index'))->assertRedirect(route('loginPage'));
        $this->asAdmin()->followingRedirects()->get('/admin')->assertOk();
    }

    public function test_the_old_sign_in_address_redirects(): void
    {
        $this->get('/auth/login')->assertRedirect(route('loginPage'));
        $this->assertStringEndsWith('/admin/auth/login', route('loginPage'));
        $this->assertStringEndsWith('/auth/login/avarewase/callback', route('avarewase.callback'));
        $this->assertStringNotContainsString('/admin/', route('avarewase.callback'));
    }

    public function test_old_dashboard_addresses_forward_under_admin(): void
    {
        $this->get('/competitions')->assertRedirect('/admin/competitions');
        $this->get('/users/5/show?tab=1')->assertRedirect('/admin/users/5/show?tab=1');
        $this->get('/nothing-here')->assertNotFound();
    }

    public function test_login_requires_credentials(): void
    {
        $this->post('/admin/auth/login', [])->assertSessionHasErrors(['membership_code', 'password']);
    }

    public function test_login_rejects_unknown_membership_code(): void
    {
        $this->post('/admin/auth/login', ['membership_code' => 'nope', 'password' => 'x'])
            ->assertSessionHasErrors('membership_code');
        $this->assertGuest();
    }

    public function test_login_rejects_wrong_password(): void
    {
        $this->post('/admin/auth/login', [
            'membership_code' => $this->admin->membership_code,
            'password' => 'wrong',
        ])->assertSessionHasErrors('membership_code');
        $this->assertGuest();
    }

    public function test_admin_can_log_in_and_is_sent_to_competitions(): void
    {
        $this->post('/admin/auth/login', [
            'membership_code' => $this->admin->membership_code,
            'password' => 'password',
        ])->assertRedirect(route('competitions.index'));

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_non_admin_cannot_log_in_to_the_panel(): void
    {
        $user = $this->makeUser();

        $this->post('/admin/auth/login', [
            'membership_code' => $user->membership_code,
            'password' => 'password',
        ])->assertSessionHasErrors('membership_code');

        $this->assertGuest();
    }

    public function test_logout_ends_the_session(): void
    {
        $this->asAdmin()->post('/admin/auth/logout')->assertRedirect(route('loginPage'));

        $this->assertGuest();
    }

    public function test_language_switch_only_accepts_supported_languages(): void
    {
        $this->from('/')->get('/lang/ar')->assertRedirect('/');
        $this->assertSame('ar', session('lang'));

        $this->get('/lang/xx')->assertNotFound();
    }

    // ---- forgot password -------------------------------------------------------

    public function test_forgot_password_form_renders(): void
    {
        $this->get('/admin/auth/forgot-password')->assertOk();
    }

    public function test_forgot_password_requires_valid_email(): void
    {
        $this->post('/admin/auth/forgot-password', ['email' => 'not-an-email'])->assertSessionHasErrors('email');
    }

    public function test_reset_password_requires_fields(): void
    {
        $this->post('/admin/auth/reset-password', [])->assertSessionHasErrors();
    }

    // ---- index pages render for admins ---------------------------------------------

    public function test_admin_pages_render(): void
    {
        $this->seed(\Database\Seeders\SettingDatabaseSeeder::class);
        $group = Group::factory()->create();
        $user = $this->makeUser(['membership_code' => 'E1C1F9NR1']);

        $pages = [
            '/admin/users', '/admin/users/admins', "/admin/users/{$user->id}/show", '/admin/users/leaderboard',
            '/admin/competitions', '/admin/competitions/create',
            '/admin/quizzes', '/admin/quizzes/create',
            '/admin/questions', '/admin/questions/create',
            '/admin/settings',
            '/admin/groups', '/admin/groups/create', "/admin/groups/{$group->id}/edit", "/admin/groups/{$group->id}/users-edit",
            '/admin/groups/competitions',
            '/admin/services', '/admin/services/'.\App\Models\Service::create(['sso_id' => 1, 'name' => 'Primary'])->id,
            '/admin/rewards', '/admin/rewards/create',
            '/admin/orders',
            '/admin/bonus-penalties', '/admin/bonus-penalties/pending', '/admin/bonus-penalties/create',
            '/admin/point-transfers', '/admin/point-transfers/create',
            '/admin/notifications', '/admin/notifications/create',
            '/admin/about_us/show', '/admin/about_us/edit', '/admin/terms/show', '/admin/terms/edit',
            '/admin/audit-logs',
            '/admin/social-media',
            '/admin/info-videos', '/admin/info-videos/create',
            '/admin/families', '/admin/families/E1C1F9',
            '/admin/user-history',
        ];

        foreach ($pages as $page) {
            $response = $this->asAdmin()->get($page);

            $this->assertLessThan(400, $response->getStatusCode(), "GET {$page} returned {$response->getStatusCode()}");
        }
    }

    // ---- users --------------------------------------------------------------------

    public function test_update_role_validates_role_name(): void
    {
        $user = $this->makeUser();

        $this->asAdmin()->put("/admin/users/{$user->id}/update-role", ['role' => 'superhero'])
            ->assertSessionHasErrors('role');
        $this->assertTrue($user->fresh()->hasRole('user'));
    }

    public function test_admin_can_promote_a_user(): void
    {
        $user = $this->makeUser();

        $this->asAdmin()->put("/admin/users/{$user->id}/update-role", ['role' => 'admin'])->assertRedirect();

        $this->assertTrue($user->fresh()->hasRole('admin'));
    }

    public function test_admin_can_update_user_groups(): void
    {
        $user = $this->makeUser();
        $group = Group::factory()->create();

        $this->asAdmin()->put("/admin/users/{$user->id}/update-groups", ['groups' => [$group->id]])->assertRedirect();

        $this->assertTrue($user->fresh()->groups->contains($group));
    }

    // ---- groups ---------------------------------------------------------------------

    public function test_group_store_validates_input(): void
    {
        $this->asAdmin()->post('/admin/groups', [])->assertSessionHasErrors(['name', 'abbreviation']);
    }

    public function test_group_store_requires_unique_name(): void
    {
        $existing = Group::factory()->create();

        $this->asAdmin()->post('/admin/groups', ['name' => $existing->name, 'abbreviation' => 'ZZZ'])
            ->assertSessionHasErrors('name');
    }

    public function test_group_store_creates_group_with_users(): void
    {
        $member = $this->makeUser();

        $this->asAdmin()->post('/admin/groups', [
            'name' => 'Brand New', 'abbreviation' => 'BNW', 'users' => [$member->id],
        ])->assertRedirect(route('groups.index'));

        $group = Group::where('name', 'Brand New')->firstOrFail();
        $this->assertTrue($group->users->contains($member));
    }

    public function test_group_update_changes_name(): void
    {
        $group = Group::factory()->create();

        $this->asAdmin()->put("/admin/groups/{$group->id}", ['name' => 'Renamed', 'abbreviation' => 'RNM'])
            ->assertRedirect(route('groups.index'));

        $this->assertSame('Renamed', $group->fresh()->name);
    }

    public function test_group_update_users_validates_user_ids(): void
    {
        $group = Group::factory()->create();

        $this->asAdmin()->put("/admin/groups/{$group->id}/update-users", ['users' => [999999]])
            ->assertSessionHasErrors('users.0');
    }

    public function test_group_competitions_pdf_requires_group(): void
    {
        $this->asAdmin()->get('/admin/groups/competitions/export-pdf')->assertStatus(422);
    }

    // ---- rewards -----------------------------------------------------------------------

    public function test_the_reward_list_is_searched_and_filtered_and_sold_out_stock_can_be_refilled(): void
    {
        Reward::factory()->create(['name' => 'Blue Kite', 'status' => RewardStatus::ACTIVE]);
        Reward::factory()->create(['name' => 'Red Drum', 'status' => RewardStatus::FINISHED, 'quantity' => 0]);

        $this->asAdmin()->get('/admin/rewards?search=kite')->assertOk()->assertSee('Blue Kite')->assertDontSee('Red Drum');
        $this->asAdmin()->get('/admin/rewards?status='.RewardStatus::FINISHED)->assertOk()
            ->assertSee('Red Drum')->assertDontSee('Blue Kite')->assertSee('data-action="add"', false);
        $this->asAdmin()->get('/admin/rewards?search=100%25')->assertOk()->assertDontSee('Blue Kite');
    }

    public function test_reward_store_validates_input(): void
    {
        $this->asAdmin()->post('/admin/rewards', [])
            ->assertSessionHasErrors(['name', 'quantity', 'points', 'status', 'image']);
    }

    public function test_reward_add_quantity_validates_and_updates(): void
    {
        $reward = Reward::factory()->create(['quantity' => 5]);

        $this->asAdmin()->putJson("/admin/rewards/{$reward->id}/add-quantity", ['quantity' => 0])
            ->assertStatus(422);

        $this->asAdmin()->putJson("/admin/rewards/{$reward->id}/add-quantity", ['quantity' => 3])
            ->assertOk()->assertJsonPath('success', true);
        $this->assertSame(8, $reward->fresh()->quantity);
    }

    public function test_reward_can_be_cancelled_and_reactivated(): void
    {
        $reward = Reward::factory()->create();

        $this->asAdmin()->putJson("/admin/rewards/{$reward->id}/cancel")->assertOk();
        $cancelled = $reward->fresh()->status;
        $this->asAdmin()->putJson("/admin/rewards/{$reward->id}/activate")->assertOk();

        $this->assertNotEquals($cancelled, $reward->fresh()->status);
    }

    // ---- competitions ---------------------------------------------------------------------

    public function test_competition_store_validates_input(): void
    {
        $this->asAdmin()->post('/admin/competitions', [])
            ->assertSessionHasErrors(['name', 'start_at', 'end_at', 'image', 'groups']);
    }

    public function test_competition_store_rejects_past_start_and_reversed_dates(): void
    {
        $group = Group::factory()->create();

        $this->asAdmin()->post('/admin/competitions', [
            'name' => 'Bad dates',
            'start_at' => now()->subWeek()->toDateString(),
            'end_at' => now()->subWeeks(2)->toDateString(),
            'groups' => [$group->id],
        ])->assertSessionHasErrors(['start_at', 'end_at']);
    }

    public function test_upload_quizzes_requires_file(): void
    {
        $competition = \App\Models\Competition::factory()->create();

        $this->asAdmin()->postJson("/admin/competitions/{$competition->id}/upload-quizzes", [])->assertStatus(422);
    }

    // ---- quizzes / questions --------------------------------------------------------------

    public function test_quiz_store_validates_input(): void
    {
        $this->asAdmin()->post('/admin/quizzes', [])
            ->assertSessionHasErrors(['name', 'date', 'competition_id', 'questions']);
    }

    public function test_question_store_validates_input(): void
    {
        $this->asAdmin()->post('/admin/questions', [])->assertSessionHasErrors();
    }

    // ---- bonus / penalties ------------------------------------------------------------------

    public function test_bonus_penalty_store_validates_input(): void
    {
        $this->asAdmin()->post('/admin/bonus-penalties', ['type' => 7])
            ->assertSessionHasErrors(['user_id', 'type', 'points', 'reason']);
    }

    public function test_bonus_penalty_store_creates_record(): void
    {
        $target = $this->makeUser();

        $this->asAdmin()->post('/admin/bonus-penalties', [
            'user_id' => $target->id, 'type' => 1, 'points' => 10, 'reason' => 'Great',
        ])->assertRedirect(route('bonus-penalties.index'));

        $this->assertDatabaseHas('bonuses_penalties', ['user_id' => $target->id, 'points' => 10]);
    }

    public function test_pending_bonus_can_be_approved_then_not_again(): void
    {
        $target = $this->makeUser(['points' => 50]);
        $bonus = BonusPenalty::factory()->create([
            'user_id' => $target->id,
            'points' => 10,
            'status' => BonusPenaltyStatus::PENDING_APPROVAL,
        ]);

        $this->asAdmin()->post("/admin/bonus-penalties/{$bonus->id}/approve")->assertSessionHas('success');
        $this->assertSame(60, $target->fresh()->points);

        $this->asAdmin()->post("/admin/bonus-penalties/{$bonus->id}/approve")->assertSessionHas('error');
        $this->assertSame(60, $target->fresh()->points);
    }

    public function test_pending_list_renders_with_several_rows(): void
    {
        // Lazy loading is only reported when a collection holds more than one model.
        foreach (range(1, 2) as $i) {
            BonusPenalty::factory()->create([
                'user_id' => $this->makeUser()->id,
                'status' => BonusPenaltyStatus::PENDING_APPROVAL,
            ]);
        }

        $this->asAdmin()->get('/admin/bonus-penalties/pending')->assertOk();
    }

    public function test_pending_bonus_can_be_rejected(): void
    {
        $target = $this->makeUser(['points' => 50]);
        $bonus = BonusPenalty::factory()->create([
            'user_id' => $target->id,
            'points' => 10,
            'status' => BonusPenaltyStatus::PENDING_APPROVAL,
        ]);

        $this->asAdmin()->delete("/admin/bonus-penalties/{$bonus->id}/reject")->assertSessionHas('success');

        $this->assertSame(50, $target->fresh()->points);
    }

    // ---- point transfers (admin) -----------------------------------------------------------------

    public function test_admin_transfer_store_validates_input(): void
    {
        $this->asAdmin()->postJson('/admin/point-transfers', [])->assertStatus(422);
    }

    public function test_admin_transfer_validate_endpoint_validates_input(): void
    {
        $this->asAdmin()->postJson('/admin/point-transfers/validate', [])->assertStatus(422);
    }

    public function test_transfer_show_is_forbidden_for_uninvolved_users(): void
    {
        $this->actingAs($this->makeUser())->get('/admin/point-transfers/1')->assertStatus(403);
    }

    // ---- notifications ------------------------------------------------------------------------------

    public function test_notification_store_validates_input(): void
    {
        $this->asAdmin()->post('/admin/notifications', [])->assertSessionHasErrors(['target_type', 'message']);
    }

    public function test_notification_store_requires_user_for_user_target(): void
    {
        $this->asAdmin()->post('/admin/notifications', ['target_type' => 'user', 'message' => 'hi'])
            ->assertSessionHasErrors('user_id');
    }

    public function test_notification_sent_to_a_user(): void
    {
        $target = $this->makeUser();

        $this->asAdmin()->post('/admin/notifications', [
            'target_type' => 'user', 'user_id' => $target->id, 'message' => 'Hello there',
        ])->assertRedirect(route('notifications.index'));

        $this->assertSame(1, \App\Models\UserNotification::where('user_id', $target->id)->count());
    }

    // ---- content pages ------------------------------------------------------------------------------------

    public function test_content_page_editors_show_the_saved_content(): void
    {
        $this->seed(\Database\Seeders\SettingDatabaseSeeder::class);
        \App\Models\Setting::where('name', 'about_us')->update(['value' => 'About body marker']);
        \App\Models\Setting::where('name', 'terms')->update(['value' => 'Terms body marker']);

        $this->asAdmin()->get('/admin/about_us/edit')->assertOk()->assertSee('About body marker');
        $this->asAdmin()->get('/admin/terms/edit')->assertOk()->assertSee('Terms body marker');
    }

    public function test_content_pages_are_updated_and_sanitized(): void
    {
        $this->seed(\Database\Seeders\SettingDatabaseSeeder::class);

        $this->asAdmin()->put('/admin/about_us/update', ['value' => '<p>Hi</p><script>alert(1)</script>'])
            ->assertRedirect(route('about_us.show'));
        $this->asAdmin()->put('/admin/terms/update', ['value' => '<p>Rules</p>'])
            ->assertRedirect(route('terms.show'));

        $this->assertSame('<p>Hi</p>', \App\Models\Setting::where('name', 'about_us')->value('value'));
        $this->assertSame('<p>Rules</p>', \App\Models\Setting::where('name', 'terms')->value('value'));
    }

    public function test_content_page_update_requires_value(): void
    {
        $this->asAdmin()->put('/admin/about_us/update', [])->assertSessionHasErrors('value');
        $this->asAdmin()->put('/admin/terms/update', [])->assertSessionHasErrors('value');
    }

    public function test_content_page_update_validates_before_unknown_setting(): void
    {
        $this->asAdmin()->put('/admin/settings', [])->assertSessionHasErrors();
    }

    public function test_delete_all_tokens_validates_input(): void
    {
        $this->asAdmin()->post('/admin/settings/delete-all-tokens', [])->assertSessionHasErrors();
    }

    // ---- info videos -----------------------------------------------------------------------------------------

    public function test_info_video_store_validates_input(): void
    {
        $this->asAdmin()->post('/admin/info-videos', [])->assertSessionHasErrors(['name', 'link', 'appear']);
    }

    public function test_info_video_crud(): void
    {
        $this->asAdmin()->post('/admin/info-videos', [
            'name' => 'Intro', 'link' => 'https://example.com/v', 'appear' => 1,
        ])->assertRedirect(route('info-videos.index'));

        $video = InfoVideo::where('name', 'Intro')->firstOrFail();

        $this->asAdmin()->get("/admin/info-videos/{$video->id}/edit")->assertOk();

        $this->asAdmin()->put("/admin/info-videos/{$video->id}", [
            'name' => 'Intro 2', 'link' => 'https://example.com/v2', 'appear' => 0,
        ])->assertRedirect(route('info-videos.index'));
        $this->assertSame('Intro 2', $video->fresh()->name);

        $this->asAdmin()->delete("/admin/info-videos/{$video->id}")->assertRedirect(route('info-videos.index'));
        $this->assertNull(InfoVideo::find($video->id));
    }

    public function test_info_video_rank_update_validates_input(): void
    {
        $this->asAdmin()->postJson('/admin/info-videos/update-rank', [])->assertStatus(422);
    }

    // ---- social media / families --------------------------------------------------------------------------------

    public function test_social_media_update_requires_link(): void
    {
        $this->seed(\Database\Seeders\SocialMediaSeeder::class);
        $social = \App\Models\SocialMedia::firstOrFail();

        $this->asAdmin()->put("/admin/social-media/{$social->id}", [])->assertSessionHasErrors('link');
    }

    public function test_social_media_update_changes_link(): void
    {
        $this->seed(\Database\Seeders\SocialMediaSeeder::class);
        $social = \App\Models\SocialMedia::firstOrFail();

        $this->asAdmin()->put("/admin/social-media/{$social->id}", ['link' => 'https://example.com/profile'])
            ->assertRedirect(route('social-media.index'));

        $this->assertSame('https://example.com/profile', $social->fresh()->link);
    }

    public function test_family_search_renders(): void
    {
        $this->makeUser(['membership_code' => 'E1C1F42NR1']);

        $this->asAdmin()->get('/admin/families?search=F42')->assertOk();
    }

    public function test_a_competition_can_be_for_a_service(): void
    {
        $service = \App\Models\Service::create(['sso_id' => 5, 'name' => 'Prep']);
        $group = Group::factory()->create();
        $inService = $this->makeUser();
        $inService->services()->attach($service, ['role' => 'student']);
        $inGroup = $this->makeUser();
        $inGroup->groups()->attach($group);
        $outsider = $this->makeUser();
        $outsider->groups()->attach(Group::factory()->create());

        $competition = \App\Models\Competition::factory()->create();
        $this->asAdmin()->put("/admin/competitions/{$competition->id}", ['name' => 'For Prep', 'services' => [$service->id]])
            ->assertSessionHasNoErrors();

        $this->assertSame([$service->id], $competition->services()->pluck('services.id')->all());
        $this->assertSame([$inService->id], $competition->audience()->pluck('users.id')->all());
        $this->assertFalse(\App\Models\Competition::openTo($outsider->groups()->pluck('groups.id'), [])->whereKey($competition->id)->exists());

        // Groups and services together: a match on either is enough.
        $competition->groups()->sync([$group->id]);
        $this->assertEqualsCanonicalizing([$inService->id, $inGroup->id], $competition->audience()->pluck('users.id')->all());
    }
}
