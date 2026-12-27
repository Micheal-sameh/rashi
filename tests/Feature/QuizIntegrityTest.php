<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Models\Competition;
use App\Models\QuestionAnswer;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\UserAnswer;
use App\Repositories\CompetitionRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class QuizIntegrityTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    /** A question of a finished competition, with two answers and one user answer. */
    private function answeredQuestion(): QuizQuestion
    {
        $competition = Competition::factory()->create(['status' => CompetitionStatus::FINISHED]);
        $quiz = Quiz::factory()->create(['competition_id' => $competition->id]);
        $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id]);
        $answers = QuestionAnswer::factory()->count(2)->create(['quiz_question_id' => $question->id]);

        UserAnswer::create([
            'user_id' => $this->makeUser()->id,
            'quiz_question_id' => $question->id,
            'question_answer_id' => $answers[0]->id,
        ]);

        return $question;
    }

    public function test_editing_an_answered_question_keeps_its_answer_ids(): void
    {
        $question = $this->answeredQuestion();
        $ids = $question->answers()->orderBy('id')->pluck('id')->all();

        $this->actingAs($this->makeAdmin())->put('/admin/questions/'.$question->id, [
            'question' => 'Changed?',
            'quiz_id' => $question->quiz_id,
            'points' => 3,
            'answers' => [1 => 'First', 2 => 'Second', 3 => 'Third'],
            'correct' => 2,
        ])->assertSessionHasNoErrors();

        $answers = $question->answers()->orderBy('id')->get();
        $this->assertSame($ids, $answers->take(2)->pluck('id')->all());
        $this->assertSame(['First', 'Second', 'Third'], $answers->pluck('answer')->all());
    }

    public function test_answered_questions_and_quizzes_cannot_be_deleted(): void
    {
        $question = $this->answeredQuestion();
        $this->actingAs($this->makeAdmin());

        $this->delete('/admin/questions/'.$question->id)->assertSessionHasErrors('id');
        $this->delete('/admin/quizzes/'.$question->quiz_id)->assertSessionHasErrors('id');

        $this->assertSame(2, $question->answers()->count());
        $this->assertDatabaseHas('quizzes', ['id' => $question->quiz_id]);
    }

    public function test_an_answer_of_another_question_is_rejected(): void
    {
        $quiz = Quiz::factory()->create();
        $question = QuizQuestion::factory()->create(['quiz_id' => $quiz->id]);
        $foreign = QuestionAnswer::factory()->create();
        Sanctum::actingAs($this->makeUser());

        $this->postJson('/api/user-answers', [
            'quiz_id' => $quiz->id,
            'questions' => [['question_id' => $question->id, 'answer_id' => $foreign->id]],
        ])->assertStatus(422)->assertJsonValidationErrors('questions.0.answer_id');
    }

    public function test_an_expired_pending_competition_is_closed(): void
    {
        $competition = Competition::factory()->create([
            'status' => CompetitionStatus::PENDING,
            'start_at' => now()->subWeek(),
            'end_at' => now()->subDay(),
        ]);

        app(CompetitionRepository::class)->checkCompetition();

        $this->assertEquals(CompetitionStatus::FINISHED, $competition->fresh()->status);
    }

    public function test_quiz_store_rejects_zero_points_and_an_unknown_correct_answer(): void
    {
        $competition = Competition::factory()->create();

        $this->actingAs($this->makeAdmin())->post('/admin/quizzes', [
            'name' => 'Quiz',
            'date' => now()->toDateString(),
            'competition_id' => $competition->id,
            'questions' => [[
                'question' => 'Q?',
                'points' => 0,
                'answers' => [1 => 'a', 2 => 'b'],
                'correct' => 3,
            ]],
        ])->assertSessionHasErrors(['questions.0.points', 'questions.0.correct']);
    }
}
