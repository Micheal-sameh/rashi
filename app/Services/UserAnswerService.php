<?php

namespace App\Services;

use App\Models\PointHistory;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\User;
use App\Models\UserAnswer;
use App\Repositories\QuestionAnswerRepository;
use App\Repositories\QuizQuestionRepository;
use App\Repositories\UserAnswerRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class UserAnswerService
{
    public function __construct(
        protected UserAnswerRepository $userAnswerRepository,
        protected QuestionAnswerRepository $questionAnswerRepository,
        protected QuizQuestionRepository $quizQuestionRepository,
    ) {}

    /**
     * Must run inside a transaction: the user row lock taken here is what
     * serialises concurrent submissions of the same quiz.
     */
    public function store($input)
    {
        $userId = Auth::id();
        User::whereKey($userId)->lockForUpdate()->first();

        $quiz = Quiz::find($input['quiz_id']);
        $questions = collect($input['questions'])->unique('question_id')->values();
        $questionIds = $questions->pluck('question_id');

        $alreadySolved = PointHistory::where('user_id', $userId)
            ->where('subject_type', Quiz::class)
            ->where('subject_id', $input['quiz_id'])
            ->exists()
            || UserAnswer::where('user_id', $userId)->whereIn('quiz_question_id', $questionIds)->exists();

        if ($alreadySolved) {
            throw ValidationException::withMessages([
                'quiz_id' => __('messages.you_have_already_solved_this_quiz'),
            ]);
        }

        $quizQuestions = QuizQuestion::whereIn('id', $questionIds)->with('answers')->get()->keyBy('id');

        $correctAnswers = $score = 0;
        foreach ($questions as $question) {
            $quizQuestion = $quizQuestions->get($question['question_id']);
            $correctId = $quizQuestion?->answers->firstWhere('is_correct', 1)?->id;
            $isCorrect = $correctId !== null && $correctId == $question['answer_id'];
            $points = $isCorrect ? $quizQuestion->points : 0;
            $correctAnswers += $isCorrect ? 1 : 0;
            $score += $points;
            $this->userAnswerRepository->store($question, $points);
        }
        $data['correct_answers'] = $correctAnswers;
        $data['score'] = $score;
        $data['total_questions'] = $questions->count();
        $data['subject'] = $quiz ?? null;

        return $data;
    }
}
