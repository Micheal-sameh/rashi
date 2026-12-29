<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Models\AppleWalletRegistration;
use App\Models\Competition;
use App\Models\Group;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use Database\Seeders\UserDatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SecurityMediumFixesTest extends TestCase
{
    use RefreshDatabase;

    private Group $mine;

    private Group $other;

    protected function setUp(): void
    {
        parent::setUp();

        Group::create(['name' => 'General', 'abbreviation' => 'GN']);
        $this->mine = Group::factory()->create();
        $this->other = Group::factory()->create();
        foreach (['user', 'admin', 'reward_agent'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    // ---- quiz reads ------------------------------------------------------

    private function quiz(array $competition = [], ?Group $group = null, $date = null): Quiz
    {
        $competition = Competition::factory()->create($competition);
        $competition->groups()->attach($group ?? $this->mine);
        $quiz = Quiz::factory()->create(['competition_id' => $competition->id, 'date' => $date ?? now()]);
        QuizQuestion::factory()->create(['quiz_id' => $quiz->id]);

        return $quiz;
    }

    private function asMember(): User
    {
        $user = User::factory()->create();
        $user->groups()->attach($this->mine);
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_a_member_reads_todays_and_past_questions_of_their_competitions(): void
    {
        $this->asMember();
        $finished = ['status' => CompetitionStatus::FINISHED];

        foreach ([$this->quiz(), $this->quiz(date: now()->subWeek()), $this->quiz($finished, date: now()->subWeek())] as $quiz) {
            $this->assertCount(1, $this->getJson('/api/questions?quiz_id='.$quiz->id)->assertOk()->json('data'));
        }
    }

    public function test_questions_a_member_may_not_see_yet_or_at_all_are_refused(): void
    {
        $this->asMember();

        $hidden = [
            'future date' => $this->quiz(date: now()->addDay()),
            'other group' => $this->quiz(group: $this->other),
            'pending' => $this->quiz(['status' => CompetitionStatus::PENDING, 'start_at' => now()->addDay()]),
            'cancelled' => $this->quiz(['status' => CompetitionStatus::CANCELLED]),
        ];

        foreach ($hidden as $why => $quiz) {
            $this->assertSame(422, $this->getJson('/api/questions?quiz_id='.$quiz->id)->status(), $why);
            $this->assertSame(422, $this->getJson('/api/v1/questions?quiz_id='.$quiz->id)->status(), "v1 {$why}");
        }
    }

    public function test_quiz_lists_hold_only_competitions_open_to_the_member(): void
    {
        $this->asMember();
        $future = $this->quiz(date: now()->addDay());
        $others = $this->quiz(group: $this->other);

        foreach (['/api/quizzes?competition_id=', '/api/quizzes/dropdown/'] as $url) {
            // Coming quizzes stay listed: the app shows them locked.
            $this->getJson($url.$future->competition_id)->assertOk()->assertSee($future->name);
            $this->getJson($url.$others->competition_id)->assertOk()->assertDontSee($others->name);
        }
    }

    // ---- sessions --------------------------------------------------------

    private function staff(): User
    {
        $user = User::factory()->create(['email' => 'staff@example.com']);
        $user->assignRole('admin');

        return $user;
    }

    /** A session as found on a later request: ids only, no user in memory. */
    private function sessionFor(User $user, string $guard): void
    {
        $this->withSession([Auth::guard($guard)->getName() => $user->id]);
    }

    private function resetPassword(User $user): void
    {
        $this->post('/admin/auth/reset-password', [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'A-new-long-passw0rd!',
            'password_confirmation' => 'A-new-long-passw0rd!',
        ])->assertSessionHasNoErrors();
        $this->app['auth']->forgetGuards();
    }

    public function test_a_password_reset_ends_tokens_and_sessions(): void
    {
        $user = $this->staff();
        $user->createToken('phone');
        $user->refreshTokens()->create(['token' => str_repeat('a', 64), 'expires_at' => now()->addDay()]);

        $this->resetPassword($user);

        $this->assertSame(0, $user->tokens()->count());
        $this->assertSame(0, $user->refreshTokens()->whereNull('revoked_at')->count());

        $this->sessionFor($user, 'web');
        $this->get('/admin/users')->assertRedirect();
        $this->assertGuest('web');
    }

    public function test_raising_the_version_ends_a_dashboard_session(): void
    {
        $user = $this->staff();
        $this->sessionFor($user, 'web');
        $this->get('/admin/users')->assertOk();

        User::whereKey($user->id)->increment('session_version');
        $this->app['auth']->forgetGuards();

        $this->get('/admin/users')->assertRedirect();
        $this->assertGuest('web');
    }

    public function test_the_api_does_not_accept_the_web_session_cookie(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')->getJson('/api/users/me')->assertUnauthorized();
    }

    public function test_card_page_logout_removes_the_account_from_the_web_app(): void
    {
        $user = User::factory()->create();
        $this->sessionFor($user, 'member');
        $this->postJson('/me/app/token')->assertOk();

        $this->post('/me/logout')->assertRedirect();

        $this->assertArrayNotHasKey($user->id, session('webapp.accounts', []));
        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_signing_out_another_account_does_not_trust_a_revoked_one_again(): void
    {
        [$first, $second] = User::factory()->count(2)->create();
        $this->withSession([
            Auth::guard('member')->getName() => $second->id,
            'webapp.accounts' => [
                $first->id => hash('sha256', (string) $first->remember_token),
                $second->id => hash('sha256', (string) $second->remember_token),
            ],
        ]);
        User::whereKey($second->id)->increment('session_version');

        $this->postJson('/me/app/logout', ['user_id' => $first->id]);
        $this->app['auth']->forgetGuards();
        $this->postJson('/me/app/token')->assertUnauthorized();
        $this->assertSame(0, $second->tokens()->count());
    }

    // ---- card and seeder -------------------------------------------------

    public function test_an_admin_can_replace_a_members_card(): void
    {
        $member = User::factory()->create();
        $old = $member->cardCode();
        AppleWalletRegistration::create([
            'user_id' => $member->id, 'device_library_identifier' => 'device', 'push_token' => 'push',
        ]);

        $this->actingAs($member, 'web')->delete("/admin/users/{$member->id}/card-code")->assertForbidden();
        $this->actingAs($this->staff(), 'web');
        foreach (['en', 'ar'] as $lang) {
            app()->setLocale($lang);
            $this->withSession(['lang' => $lang])->get("/admin/users/{$member->id}/show")
                ->assertOk()->assertSee(__('messages.reset_card_code'));
        }
        $this->delete("/admin/users/{$member->id}/card-code")->assertRedirect();

        $this->assertNull(User::whereKey($member->id)->value('card_code'));
        $this->assertSame(0, AppleWalletRegistration::where('user_id', $member->id)->count());
        $this->assertNotSame($old, $member->fresh()->cardCode());
    }

    public function test_the_default_admin_password_is_only_for_local_and_tests(): void
    {
        $this->app['env'] = 'staging';
        config(['app.seed_admin_password' => null]);

        (new UserDatabaseSeeder)->run();

        $this->assertSame(0, User::where('name', 'super_admin')->count());
    }
}
