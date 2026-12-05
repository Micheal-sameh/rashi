<?php

namespace Tests\Feature;

use App\Models\Competition;
use App\Models\Group;
use App\Models\Quiz;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class QuizQuestionApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_returns_empty_list_for_quiz_without_questions(): void
    {
        $quiz = Quiz::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $response = $this->getJson('/api/questions?quiz_id='.$quiz->id);

        $response->assertOk();
        $this->assertSame([], $response->json('data'));
    }

    public function test_group_has_competitions_relation(): void
    {
        $group = Group::factory()->create();
        $competition = Competition::factory()->create();
        $group->competitions()->attach($competition->id);

        $this->assertTrue($group->competitions->contains($competition));
        $this->assertTrue($competition->groups->contains($group));
    }
}
