<?php

namespace Tests\Feature;

use App\Enums\BonusPenaltyType;
use App\Enums\CompetitionStatus;
use App\Enums\RewardStatus;
use App\Events\BonusPenaltyCreated;
use App\Events\FirebaseNotificationSent;
use App\Listeners\SendBonusPenaltyNotification;
use App\Models\BonusPenalty;
use App\Models\Competition;
use App\Models\FcmToken;
use App\Models\Group;
use App\Models\Notification;
use App\Models\QuestionAnswer;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Reward;
use App\Models\Setting;
use App\Models\User;
use App\Repositories\FcmTokenRepository;
use App\Repositories\NotificationRepository;
use App\Repositories\RewardRepository;
use App\Services\BonusPenaltyService;
use App\Services\CompetitionService;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;
use PDOException;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/**
 * Regressions for bugs found while testing the whole app (Dec 2026).
 */
class BugHuntRegressionTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    // ---- auth ---------------------------------------------------------------

    public function test_password_reset_completes_instead_of_crashing_in_the_callback(): void
    {
        $user = User::factory()->create();
        $token = Password::createToken($user);

        $this->post('/admin/auth/reset-password', [
            'token' => $token,
            'email' => $user->email,
            'password' => 'N3w-Passw0rd!x',
            'password_confirmation' => 'N3w-Passw0rd!x',
        ])->assertRedirect(route('loginPage'));
    }

    public function test_api_logout_revokes_the_callers_token_not_the_one_in_the_user_cache(): void
    {
        $user = $this->makeUser();
        $phoneA = $user->createToken('a')->plainTextToken;
        $phoneB = $user->createToken('b')->plainTextToken;

        // Phone A fills the CacheAuthUser cache, then phone B logs out.
        $this->withToken($phoneA)->getJson('/api/users/me')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($phoneB)->postJson('/api/auth/logout')->assertOk();

        $this->assertNotNull(PersonalAccessToken::findToken($phoneA), 'the other device must stay logged in');
        $this->assertNull(PersonalAccessToken::findToken($phoneB), 'the caller must be logged out');
    }

    public function test_fcm_token_without_imei_is_stored_instead_of_failing_the_login(): void
    {
        $user = User::factory()->create();
        $repo = app(FcmTokenRepository::class);

        $repo->updateOrCreate(['user_id' => $user->id, 'token' => 'tok-1', 'device_type' => 'android', 'imei' => null]);
        $repo->updateOrCreate(['user_id' => $user->id, 'token' => 'tok-1', 'device_type' => 'android', 'imei' => null]);
        $repo->updateOrCreate(['user_id' => $user->id, 'token' => 'tok-2', 'device_type' => 'ios', 'imei' => null]);

        $this->assertSame(2, FcmToken::where('user_id', $user->id)->count());
    }

    public function test_refresh_and_sso_login_rate_limits_are_per_credential_not_per_ip(): void
    {
        $limiter = RateLimiter::limiter('login');
        $key = fn (string $uri, array $body) => $limiter(Request::create($uri, 'POST', $body))[0]->key;

        $this->assertNotSame($key('/api/auth/refresh', ['refresh_token' => 'aaa']), $key('/api/auth/refresh', ['refresh_token' => 'bbb']));
        $this->assertNotSame($key('/api/auth/sso/login', ['access_token' => 'aaa']), $key('/api/auth/sso/login', ['access_token' => 'bbb']));
    }

    public function test_unrelated_fields_cannot_reset_the_login_rate_limit(): void
    {
        $limiter = RateLimiter::limiter('login');
        $key = fn (string $uri, array $body) => $limiter(Request::create($uri, 'POST', $body))[0]->key;

        foreach (['/admin/auth/login' => 'membership_code', '/admin/auth/forgot-password' => 'email', '/admin/auth/reset-password' => 'email'] as $uri => $field) {
            $base = [$field => 'someone'];

            foreach (['refresh_token', 'access_token', $field === 'email' ? 'membership_code' : 'email'] as $noise) {
                $this->assertSame($key($uri, $base), $key($uri, $base + [$noise => 'random']), "{$uri} + {$noise}");
            }
        }
    }

    public function test_login_rate_limit_also_caps_each_ip(): void
    {
        foreach (range(1, 20) as $i) {
            $this->post('/admin/auth/forgot-password', ['email' => "user{$i}@example.com"])->assertStatus(302);
        }

        $this->post('/admin/auth/forgot-password', ['email' => 'another@example.com'])->assertStatus(429);
    }

    public function test_api_user_show_returns_404_for_a_missing_user(): void
    {
        Sanctum::actingAs($this->makeAdmin());

        $this->getJson('/api/users/999999/show')->assertNotFound();
    }

    // ---- errors -------------------------------------------------------------

    public function test_only_real_connection_failures_render_the_database_down_page(): void
    {
        $handler = app(ExceptionHandler::class);
        $request = Request::create('/admin/competitions');

        $constraint = new QueryException('mysql', 'insert into x', [], new PDOException('SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry'));
        $refused = new QueryException('mysql', 'select 1', [], new PDOException('SQLSTATE[HY000] [2002] Connection refused'));

        $isDatabasePage = fn ($response) => $response->original instanceof \Illuminate\View\View
            && $response->original->name() === 'errors.database';

        $this->assertFalse($isDatabasePage($handler->render($request, $constraint)));
        $this->assertTrue($isDatabasePage($handler->render($request, $refused)));
    }

    // ---- admin pages --------------------------------------------------------

    public function test_about_us_and_terms_pages_work_before_their_setting_is_seeded(): void
    {
        $this->withoutVite();
        $admin = $this->makeAdmin();
        Setting::whereIn('name', ['about_us', 'terms'])->delete();

        foreach (['about_us', 'terms'] as $page) {
            $this->actingAs($admin)->get("/admin/{$page}/show")->assertOk();
            $this->actingAs($admin)->get("/admin/{$page}/edit")->assertOk();
            $this->actingAs($admin)->put("/admin/{$page}/update", ['value' => '<p>Hi</p>'])->assertRedirect();
            $this->assertSame('<p>Hi</p>', Setting::where('name', $page)->value('value'));
        }
    }

    // ---- points -------------------------------------------------------------

    public function test_welcome_bonus_reason_is_translated_with_laravel_not_gettext(): void
    {
        User::factory()->create(['id' => 1]); // welcomeBonus() records user #1 as the creator
        $user = User::factory()->create();

        app(BonusPenaltyService::class)->welcomeBonus($user);

        $this->assertSame(__('messages.Welcome points'), BonusPenalty::where('user_id', $user->id)->value('reason'));
    }

    public function test_penalty_notification_is_titled_as_a_penalty(): void
    {
        $penalty = BonusPenalty::factory()->create(['type' => BonusPenaltyType::PENALTY]);
        $bonus = BonusPenalty::factory()->create(['type' => BonusPenaltyType::BONUS]);

        $listener = app(SendBonusPenaltyNotification::class);
        $listener->handle(new BonusPenaltyCreated($penalty));
        $listener->handle(new BonusPenaltyCreated($bonus));

        $this->assertSame(__('messages.penalty_applied'), Notification::where('subject_id', $penalty->id)->value('title'));
        $this->assertSame(__('messages.bonus_awarded'), Notification::where('subject_id', $bonus->id)->value('title'));
    }

    public function test_returning_stock_does_not_reactivate_a_cancelled_reward(): void
    {
        $repo = app(RewardRepository::class);
        $cancelled = Reward::factory()->create(['status' => RewardStatus::CANCELLED, 'quantity' => 0]);
        $soldOut = Reward::factory()->create(['status' => RewardStatus::FINISHED, 'quantity' => 0]);

        $repo->returnRewards($cancelled, 2);
        $repo->returnRewards($soldOut, 2);

        $this->assertSame(RewardStatus::CANCELLED, (int) $cancelled->fresh()->status);
        $this->assertSame(RewardStatus::ACTIVE, (int) $soldOut->fresh()->status);
    }

    public function test_users_cannot_buy_rewards_outside_their_groups(): void
    {
        $mine = Group::factory()->create();
        $user = $this->makeUser(['points' => 1000]);
        $user->groups()->attach($mine);
        $foreign = Reward::factory()->create(['points' => 10]);
        $own = Reward::factory()->create(['points' => 10, 'group_id' => $mine->id]);
        Sanctum::actingAs($user);

        $this->postJson('/api/orders', ['reward_id' => $foreign->id, 'quantity' => 1])->assertStatus(422);
        $this->postJson('/api/orders', ['reward_id' => $own->id, 'quantity' => 1])->assertOk();
    }

    public function test_family_members_lookup_does_not_include_families_sharing_a_prefix(): void
    {
        $user = $this->makeUser(['membership_code' => 'E1C1F1NR1']);
        $this->makeUser(['membership_code' => 'E1C1F1NR2']);
        $this->makeUser(['membership_code' => 'E1C1F12NR1']);
        Sanctum::actingAs($user);

        $codes = collect($this->getJson('/api/point-transfers/family-members')->assertOk()->json('data'))
            ->pluck('membership_code');

        $this->assertNotContains('E1C1F12NR1', $codes);
        $this->assertContains('E1C1F1NR2', $codes);
    }

    // ---- quizzes & notifications -------------------------------------------

    public function test_quiz_answers_are_refused_for_inactive_competitions_and_other_groups(): void
    {
        $mine = Group::factory()->create();
        $user = $this->makeUser();
        $user->groups()->attach($mine);
        Sanctum::actingAs($user);

        $submit = function (Competition $competition) {
            $quiz = Quiz::factory()->create(['competition_id' => $competition->id]);
            $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id]);
            $answer = QuestionAnswer::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => 1]);

            return $this->postJson('/api/user-answers', [
                'quiz_id' => $quiz->id,
                'questions' => [['question_id' => $question->id, 'answer_id' => $answer->id]],
            ]);
        };

        $cancelled = Competition::factory()->create(['status' => CompetitionStatus::CANCELLED]);
        $cancelled->groups()->attach($mine);
        $submit($cancelled)->assertStatus(422);

        $otherGroup = Competition::factory()->create();
        $otherGroup->groups()->attach(Group::factory()->create());
        $submit($otherGroup)->assertStatus(422);

        $this->assertSame(0, $user->fresh()->points);

        $ok = Competition::factory()->create();
        $ok->groups()->attach($mine);
        $submit($ok)->assertOk();
    }

    public function test_api_returns_every_question_of_a_quiz(): void
    {
        $quiz = Quiz::factory()->create();
        QuizQuestion::factory()->count(12)->create(['quiz_id' => $quiz->id]);
        Sanctum::actingAs($this->makeUser());

        $this->assertCount(12, $this->getJson('/api/questions?quiz_id='.$quiz->id)->assertOk()->json('data'));
        $this->getJson('/api/questions?quiz_id=999999')->assertStatus(422);
    }

    public function test_group_notification_is_pushed_once_per_user(): void
    {
        Event::fake([FirebaseNotificationSent::class]);
        $users = User::factory()->count(3)->create();

        app(NotificationRepository::class)->createNotificationForUsers($users->pluck('id')->all(), 'hello');

        Event::assertDispatchedTimes(FirebaseNotificationSent::class, 1);
    }

    public function test_group_leaderboard_export_without_answers_does_not_include_other_groups(): void
    {
        $competition = Competition::factory()->create();
        $empty = Group::factory()->create();
        $busy = Group::factory()->create();
        $competition->groups()->attach([$empty->id, $busy->id]);
        $player = User::factory()->create();
        $player->groups()->attach($busy);
        $quiz = Quiz::factory()->create(['competition_id' => $competition->id]);
        $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id]);
        $answer = QuestionAnswer::factory()->create(['quiz_question_id' => $question->id, 'is_correct' => 1]);
        \App\Models\UserAnswer::create(['user_id' => $player->id, 'quiz_question_id' => $question->id, 'question_answer_id' => $answer->id, 'points' => 5]);

        $data = app(CompetitionService::class)->getLeaderboardExportData($competition->id, [], $empty->id);

        $this->assertSame([], $data['userStats']);
    }

    protected function tearDown(): void
    {
        Cache::flush();
        parent::tearDown();
    }
}
