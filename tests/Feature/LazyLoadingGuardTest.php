<?php

namespace Tests\Feature;

use App\Models\BonusPenalty;
use App\Models\Competition;
use App\Models\Group;
use App\Models\Order;
use App\Models\PointHistory;
use App\Models\PointTransfer;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Reward;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Loads list/detail pages and API endpoints with several records and fails if any
 * relation is lazy loaded inside a loop (N+1). Add new list endpoints to the arrays below.
 */
class LazyLoadingGuardTest extends TestCase
{
    use RefreshDatabase;

    private array $violations = [];

    protected function tearDown(): void
    {
        Model::preventLazyLoading(false);
        Model::handleLazyLoadingViolationUsing(null);
        parent::tearDown();
    }

    private function seedData(): User
    {
        Role::findOrCreate('admin', 'web');
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $users = User::factory()->count(6)->create();
        $groups = Group::factory()->count(3)->create();
        foreach ($users as $i => $user) {
            $user->groups()->syncWithoutDetaching([$groups[$i % 3]->id]);
        }

        foreach (Competition::factory()->count(3)->create() as $competition) {
            $competition->groups()->syncWithoutDetaching($groups->pluck('id')->all());
            foreach (Quiz::factory()->count(2)->create(['competition_id' => $competition->id]) as $quiz) {
                QuizQuestion::factory()->count(2)->create(['quiz_id' => $quiz->id]);
            }
        }

        foreach (Reward::factory()->count(3)->create() as $i => $reward) {
            Order::factory()->create(['user_id' => $users[$i]->id, 'reward_id' => $reward->id]);
            Order::factory()->create(['user_id' => $users[$i + 1]->id, 'reward_id' => $reward->id]);
        }

        foreach ($users as $user) {
            BonusPenalty::factory()->create(['user_id' => $user->id]);
            PointHistory::factory()->create(['user_id' => $user->id]);
        }
        PointTransfer::factory()->count(4)->create();

        return $admin;
    }

    public function test_pages_and_api_endpoints_do_not_lazy_load_relations(): void
    {
        $admin = $this->seedData();
        $competition = Competition::first();
        $quiz = Quiz::first();

        Model::preventLazyLoading();
        Model::handleLazyLoadingViolationUsing(function ($model, $relation) {
            $this->violations[] = request()->path().' -> '.class_basename($model).'::'.$relation;
        });

        $this->actingAs($admin);
        foreach ([
            'users', 'users/admins', 'users/leaderboard', 'competitions', 'quizzes', 'questions', 'rewards',
            'orders', 'bonus-penalties', 'bonus-penalties/pending', 'point-transfers', 'groups',
            'groups/competitions', 'services', 'notifications', 'info-videos', 'audit-logs', 'user-history?search='.$admin->name,
            'users/'.$admin->id.'/show', 'competitions/'.$competition->id.'/user-answers',
            'competitions/'.$competition->id.'/quizzes-flowchart', 'bonus-penalties/'.BonusPenalty::first()->id,
        ] as $path) {
            $this->get('/admin/'.$path)->assertSuccessful();
        }

        Sanctum::actingAs(User::first(), ['*']);
        foreach ([
            'api/competitions', 'api/questions?quiz_id='.$quiz->id, 'api/quizzes?competition_id='.$competition->id,
            'api/users/leaderboard?group_id='.Group::first()->id, 'api/rewards', 'api/orders', 'api/orders/my-orders',
            'api/bonus-penalties', 'api/notifications', 'api/users/me', 'api/point-transfers/my-transfers',
        ] as $path) {
            $this->getJson('/'.$path)->assertSuccessful();
        }

        $this->assertSame([], array_values(array_unique($this->violations)));
    }
}
