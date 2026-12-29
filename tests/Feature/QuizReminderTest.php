<?php

namespace Tests\Feature;

use App\Enums\CompetitionStatus;
use App\Jobs\CheckTodaysQuizAnswersJob;
use App\Jobs\SendFcmNotificationToMultipleDevices;
use App\Models\Competition;
use App\Models\FcmToken;
use App\Models\Group;
use App\Models\Notification;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Models\UserAnswer;
use App\Models\UserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class QuizReminderTest extends TestCase
{
    use RefreshDatabase;

    private Group $group;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->group = Group::factory()->create();
    }

    public function test_only_members_who_have_not_answered_are_reminded_once(): void
    {
        [$quiz, $questions] = $this->quiz();
        $waiting = $this->member('token-waiting');
        $partial = $this->member('token-partial');
        $done = $this->member('token-done');
        $this->answer($partial, $questions[0]);
        $questions->each(fn ($question) => $this->answer($done, $question));

        $this->runReminder();
        $this->runReminder();

        $this->assertSame(1, Notification::where('subject_id', $quiz->id)->where('subject_type', Quiz::class)->count());
        $this->assertSame([$waiting->id], UserNotification::pluck('user_id')->all());
        Queue::assertPushed(SendFcmNotificationToMultipleDevices::class, 1);
        Queue::assertPushed(
            SendFcmNotificationToMultipleDevices::class,
            fn ($job) => $job->tokens === ['token-waiting'] && str_contains($job->body, $quiz->name)
        );
    }

    public function test_nothing_is_sent_for_quizzes_that_cannot_be_solved_today(): void
    {
        $this->member('token');
        $this->quiz(['date' => now()->subDay()]);
        $this->quiz(['date' => now()->addDay()]);
        $this->quiz(questions: 0);
        $this->quiz(status: CompetitionStatus::PENDING);

        $this->runReminder();

        $this->assertSame(0, Notification::count());
        Queue::assertNothingPushed();
    }

    private function runReminder(): void
    {
        app()->call([new CheckTodaysQuizAnswersJob, 'handle']);
    }

    private function member(string $token): User
    {
        $user = User::factory()->create();
        $user->groups()->attach($this->group);
        FcmToken::create(['user_id' => $user->id, 'token' => $token, 'imei' => $token]);

        return $user;
    }

    /** @return array{Quiz, \Illuminate\Support\Collection<int, QuizQuestion>} */
    private function quiz(array $attributes = [], int $questions = 2, int $status = CompetitionStatus::ACTIVE): array
    {
        $competition = Competition::factory()->create(['status' => $status]);
        $competition->groups()->attach($this->group);
        $quiz = Quiz::factory()->create($attributes + ['competition_id' => $competition->id]);

        return [$quiz, QuizQuestion::factory()->count($questions)->create(['quiz_id' => $quiz->id])];
    }

    private function answer(User $user, QuizQuestion $question): void
    {
        $answer = $question->answers()->create(['answer' => 'a', 'is_correct' => 1]);
        UserAnswer::create([
            'user_id' => $user->id,
            'quiz_question_id' => $question->id,
            'question_answer_id' => $answer->id,
            'points' => 0,
        ]);
    }
}
