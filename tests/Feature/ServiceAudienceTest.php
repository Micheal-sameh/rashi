<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Group;
use App\Models\QuestionAnswer;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Reward;
use App\Models\Service;
use App\Models\User;
use App\Models\UserAnswer;
use App\Services\CompetitionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

/** Every screen that offers a group offers a service too. */
class ServiceAudienceTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    private Service $service;

    private User $inService;

    private User $outsider;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\SettingDatabaseSeeder::class);
        $this->service = Service::create(['sso_id' => 3, 'name' => 'Prep Service']);
        $this->inService = $this->makeUser(['name' => 'Served Member']);
        $this->inService->services()->attach($this->service, ['role' => 'student']);
        $this->outsider = $this->makeUser(['name' => 'Other Member']);
        $this->outsider->groups()->attach(Group::factory()->create());
        $this->admin = $this->makeAdmin();
    }

    public function test_a_reward_can_be_for_a_service_alone(): void
    {
        Storage::fake('public');

        $this->actingAs($this->admin, 'web')->post('/admin/rewards', [
            'name' => 'Prep gift', 'quantity' => 3, 'points' => 5, 'status' => \App\Enums\RewardStatus::ACTIVE, 'group_id' => '',
            'service_id' => $this->service->id, 'image' => UploadedFile::fake()->image('r.png'),
        ])->assertSessionHasNoErrors();

        $reward = Reward::where('name', 'Prep gift')->firstOrFail();
        $this->assertNull($reward->group_id);
        $this->assertSame($this->service->id, (int) $reward->service_id);

        $seenBy = fn (User $user) => Reward::forMember(
            $user->groups()->pluck('groups.id'), $user->services()->pluck('services.id')
        )->whereKey($reward->id)->exists();
        $this->assertTrue($seenBy($this->inService));
        $this->assertFalse($seenBy($this->outsider));

        // It has no group to print, on the admin page or in the app's list.
        $this->get('/admin/rewards')->assertOk()->assertSee('Prep gift')->assertSee('Prep Service');
        Sanctum::actingAs($this->inService);
        $this->getJson('/api/rewards')->assertOk()->assertSee('Prep gift');
        Sanctum::actingAs($this->outsider);
        $this->getJson('/api/rewards')->assertOk()->assertDontSee('Prep gift');
    }

    public function test_the_competition_export_holds_only_the_chosen_services_members(): void
    {
        $competition = Competition::factory()->create();
        $competition->services()->attach($this->service);
        $question = QuizQuestion::factory()->for(Quiz::factory()->for($competition))->create();
        foreach ([$this->inService, $this->outsider] as $member) {
            UserAnswer::create([
                'user_id' => $member->id, 'quiz_question_id' => $question->id,
                'question_answer_id' => QuestionAnswer::factory()->create(['quiz_question_id' => $question->id])->id,
                'points' => 2,
            ]);
        }
        $export = fn (?int $serviceId) => app(CompetitionService::class)
            ->getLeaderboardExportData($competition->id, [], null, $serviceId);

        $data = $export($this->service->id);
        $this->assertSame([$this->inService->id], array_keys($data['userStats']));
        $this->assertSame('Prep Service', $data['userStats'][$this->inService->id]['group_name']);

        // A service nobody answered from exports no one, not everyone.
        $empty = Service::create(['sso_id' => 9, 'name' => 'Empty']);
        $this->assertSame([], array_keys($export($empty->id)['userStats']));
    }

    public function test_a_notification_can_go_to_a_service(): void
    {
        $this->actingAs($this->admin, 'web')->post('/admin/notifications', [
            'target_type' => 'service', 'service_id' => $this->service->id, 'message' => 'Hello',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('user_notifications', ['user_id' => $this->inService->id]);
        $this->assertDatabaseMissing('user_notifications', ['user_id' => $this->outsider->id]);
    }

    public function test_the_user_list_and_leaderboard_filter_by_service(): void
    {
        foreach (['/admin/users', '/admin/users/leaderboard'] as $page) {
            $this->actingAs($this->admin, 'web')->get("{$page}?service_id={$this->service->id}")
                ->assertOk()
                ->assertSee('Served Member')
                ->assertDontSee('Other Member');
        }

        $this->get("/admin/users/leaderboard/export?service_id={$this->service->id}")->assertOk();
        $this->get("/admin/users/export?service_id={$this->service->id}")->assertOk();
        $this->get("/admin/users/{$this->inService->id}/show")->assertOk()->assertSee('Prep Service');
    }

    public function test_the_competition_pages_take_a_service(): void
    {
        Queue::fake();
        $competition = Competition::factory()->create(['name' => 'Service Cup']);
        $competition->services()->attach($this->service);

        $this->actingAs($this->admin, 'web')->get("/admin/groups/competitions?service_id={$this->service->id}")
            ->assertOk()->assertSee('Service Cup');
        $this->get("/admin/groups/competitions/export-pdf?service_id={$this->service->id}")->assertOk();
        $this->get("/admin/competitions/{$competition->id}/user-answers?service_id={$this->service->id}")->assertOk();
        $this->get("/admin/competitions/{$competition->id}/leaderboard/export?service_id={$this->service->id}")->assertOk();
        $this->get('/admin/rewards/create')->assertOk()->assertSee('Prep Service');
        $this->get('/admin/notifications/create')->assertOk()->assertSee('Prep Service');
    }
}
