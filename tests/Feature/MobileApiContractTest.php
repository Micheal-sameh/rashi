<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Enums\RewardStatus;
use App\Models\Competition;
use App\Models\Group;
use App\Models\QuestionAnswer;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Reward;
use App\Services\RefreshTokenService;
use Avarewase\SsoClient\Client\AvarewaseClient;
use Avarewase\SsoClient\DataObjects\AvarewaseUserInfo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/**
 * The fields and types the mobile app reads, from its Dart models. Installed
 * apps cannot be patched, so a failure here means a release would crash them.
 *
 * Adding fields is safe. Do not rename, remove or retype one listed here: add a
 * new field beside it, and drop the old one only once no installed app reads it.
 * "?" marks a value the app accepts as null.
 */
class MobileApiContractTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    private const ACCOUNT = [
        'id' => 'int', 'name' => 'string', 'membership_code' => '?string', 'score' => '?int', 'points' => '?int',
        'email' => '?string', 'phone' => '?string', 'role' => '?string', 'profile_image' => '?string',
    ];

    private const GROUP = ['id' => 'int', 'name' => 'string'];

    protected string $prefix = '/api';

    private \App\Models\User $user;

    private Group $group;

    private Competition $competition;

    protected function setUp(): void
    {
        parent::setUp();

        $this->group = Group::create(['name' => 'Preparatory', 'abbreviation' => 'PRE']);
        $this->user = $this->makeUser(['membership_code' => 'E1C1F1NR1']);
        $this->user->forceFill(['points' => 50, 'score' => 50])->save();
        $this->user->groups()->sync([$this->group->id]);

        $this->competition = Competition::create([
            'name' => 'Christmas',
            'start_at' => now()->subDays(5),
            'end_at' => now()->addDays(5),
            'status' => CompetitionStatus::ACTIVE,
        ]);
        $this->competition->groups()->sync([$this->group->id]);
    }

    public function test_versions(): void
    {
        $this->assertShape(['android_version' => 'string', 'ios_version' => 'string'], $this->data($this->prefix.'/versions'));
    }

    public function test_session_tokens(): void
    {
        $plain = app(RefreshTokenService::class)->createForUser($this->user);

        $data = $this->postJson($this->prefix.'/auth/refresh', ['refresh_token' => $plain])->assertOk()->json('data');

        $this->assertShape(['token' => 'string', 'refresh_token' => 'string'], $data);
    }

    public function test_account(): void
    {
        Sanctum::actingAs($this->user);

        $me = $this->data($this->prefix.'/users/me');

        $this->assertShape(self::ACCOUNT, $me);
        $this->assertShape(self::GROUP, $me['groups'][0]);
    }

    public function test_leaderboard(): void
    {
        Sanctum::actingAs($this->user);

        $rows = $this->data($this->prefix."/users/leaderboard?group_id={$this->group->id}");

        $this->assertShape(['id' => 'int', 'name' => 'string', 'score' => '?int', 'profile_image' => '?string'], $rows[0]);
    }

    public function test_competitions(): void
    {
        Sanctum::actingAs($this->user);

        $competition = $this->data($this->prefix.'/competitions')[0];

        $this->assertShape(['id' => 'int', 'name' => 'string', 'image' => '?string', 'start_at' => 'date', 'end_at' => 'date'], $competition);
        $this->assertShape(['value' => 'int', 'name' => 'string'], $competition['status']);
    }

    public function test_quizzes_and_questions(): void
    {
        Sanctum::actingAs($this->user);
        // A past quiz also reveals the right answers, which adds fields.
        $today = $this->makeQuiz(now());
        $past = $this->makeQuiz(now()->subDay());

        $this->assertShape(
            ['id' => 'int', 'name' => 'string', 'date' => 'date', 'competition' => 'string', 'have_solved' => 'bool'],
            $this->data($this->prefix."/quizzes?competition_id={$this->competition->id}")[0],
        );

        foreach ([[$today, false], [$past, true]] as [$quiz, $isPast]) {
            $response = $this->getJson($this->prefix."/questions?quiz_id={$quiz->id}")->assertOk();

            $this->assertShape(['quiz_have_solved' => 'bool', 'show_results' => 'bool'], $response->json('additional_data'));
            $question = $response->json('data.0');
            $this->assertShape(['id' => 'int', 'question' => 'string', 'points' => 'int', 'is_correct' => 'bool'], $question);
            $this->assertShape(['id' => 'int', 'answer' => 'string', 'user_answer' => 'bool'], $question['answers'][0]);

            if ($isPast) {
                $this->assertShape(['is_correct' => '?int'], $question['answers'][0]);
            }
        }
    }

    public function test_rewards_and_wallet(): void
    {
        Sanctum::actingAs($this->user);
        Reward::create([
            'name' => 'Book', 'quantity' => 3, 'status' => RewardStatus::ACTIVE,
            'points' => 20, 'group_id' => $this->group->id,
        ]);

        $this->assertShape(['id' => 'int', 'name' => 'string', 'image' => '?string', 'price' => 'int'], $this->data($this->prefix.'/rewards')[0]);
        $this->assertShape(
            ['google_url' => '?string', 'apple_url' => '?string', 'google_added' => 'bool', 'apple_added' => 'bool'],
            $this->data($this->prefix.'/wallet/card'),
        );
        $this->assertShape(['has_pin' => 'bool'], $this->data($this->prefix.'/wallet/pin'));
        $qr = $this->postJson($this->prefix.'/wallet/qr', ['pin' => '1234'])->assertOk()->json('data');
        $this->assertShape(['qr_svg' => 'string'], $qr);
    }

    public function test_terms_and_about(): void
    {
        Sanctum::actingAs($this->user);

        // Text, even before an admin has written anything.
        foreach ([$this->prefix.'/terms', $this->prefix.'/about_us'] as $url) {
            $this->assertIsString($this->data($url), $url);
        }
    }

    public function test_sso_login(): void
    {
        config(['avarewase-sso.allowed_audiences' => ['mobile']]);
        $this->user->forceFill(['avarewase_sub' => 'sub-1'])->save();
        $encode = fn (array $part) => rtrim(strtr(base64_encode(json_encode($part)), '+/', '-_'), '=');
        $accessToken = $encode(['alg' => 'RS256']).'.'.$encode(['aud' => 'mobile']).'.signature';
        $this->mock(AvarewaseClient::class, fn ($mock) => $mock->shouldReceive('userInfo')->andReturn(
            AvarewaseUserInfo::fromResponse(['sub' => 'sub-1', 'name' => 'Member', 'membership_code' => 'E1C1F1NR1']),
        ));

        $data = $this->postJson($this->prefix.'/auth/sso/login', ['access_token' => $accessToken, 'device_type' => 'android'])
            ->assertOk()->json('data');

        $this->assertShape(['token' => 'string', 'refresh_token' => 'string'], $data);
        $this->assertShape(self::ACCOUNT, $data['user']);
        foreach ($data['user']['groups'] ?? [] as $group) {
            $this->assertShape(self::GROUP, $group);
        }
    }

    public function test_profile_picture(): void
    {
        Storage::fake('public');
        Sanctum::actingAs($this->user);

        $data = $this->post($this->prefix.'/users/profile-pic', ['image' => UploadedFile::fake()->image('me.jpg')], ['Accept' => 'application/json'])
            ->assertOk()->json('data');

        $this->assertShape(['profile_image' => 'string'], $data);
        // The app requests "https://<site>" followed by this value.
        $this->assertStringStartsWith('/storage/', $data['profile_image']);
        $this->assertSame($data['profile_image'], $this->data($this->prefix.'/users/me')['profile_image']);
    }

    public function test_every_app_route_is_served_with_and_without_the_version(): void
    {
        $routes = collect(Route::getRoutes()->getRoutes())
            ->map(fn ($route) => implode('|', $route->methods()).' '.$route->uri())
            ->filter(fn (string $route) => str_contains($route, ' api/'))
            ->reject(fn (string $route) => preg_match('#api/(wallet/apple|swagger|documentation|oauth2-callback)#', $route));

        [$versioned, $legacy] = $routes->partition(fn (string $route) => str_contains($route, ' api/v1/'));

        $this->assertEqualsCanonicalizing(
            $legacy->all(),
            $versioned->map(fn (string $route) => str_replace(' api/v1/', ' api/', $route))->all(),
        );
    }

    public function test_sso_login_is_throttled_by_token_not_only_by_address(): void
    {
        // Five tries per token; a different token from the same address still gets through.
        for ($i = 0; $i < 5; $i++) {
            $this->postJson($this->prefix.'/auth/sso/login', ['access_token' => 'first']);
        }

        $this->postJson($this->prefix.'/auth/sso/login', ['access_token' => 'first'])->assertTooManyRequests();
        $this->assertNotSame(429, $this->postJson($this->prefix.'/auth/sso/login', ['access_token' => 'second'])->status());
    }

    private function makeQuiz(\DateTimeInterface $date): Quiz
    {
        $quiz = Quiz::create(['name' => 'Quiz', 'date' => $date->format('Y-m-d'), 'competition_id' => $this->competition->id]);
        $question = QuizQuestion::create(['quiz_id' => $quiz->id, 'question' => 'Question', 'points' => 5]);
        QuestionAnswer::create(['quiz_question_id' => $question->id, 'answer' => 'Yes', 'is_correct' => true]);

        return $quiz;
    }

    private function data(string $url): mixed
    {
        return $this->getJson($url)->assertOk()->json('data');
    }

    /** @param array<string, string> $shape field => int|string|bool|date, "?" for nullable */
    private function assertShape(array $shape, array $actual): void
    {
        foreach ($shape as $field => $type) {
            $this->assertArrayHasKey($field, $actual, "The app reads \"{$field}\"");

            $value = $actual[$field];
            if ($value === null && str_starts_with($type, '?')) {
                continue;
            }

            match (ltrim($type, '?')) {
                'int' => $this->assertIsInt($value, $field),
                'string' => $this->assertIsString($value, $field),
                'bool' => $this->assertIsBool($value, $field),
                'date' => $this->assertMatchesRegularExpression('/^\d{2}-\d{2}-\d{4}$/', $value, $field),
            };
        }
    }
}
