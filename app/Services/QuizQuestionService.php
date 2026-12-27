<?php

namespace App\Services;

use App\Models\QuizQuestion;
use App\Repositories\QuestionAnswerRepository;
use App\Repositories\QuizQuestionRepository;
use App\Repositories\QuizRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizQuestionService
{
    public function __construct(
        protected QuizRepository $quizRepository,
        protected QuizQuestionRepository $quizQuestionRepository,
        protected QuestionAnswerRepository $questionAnswerRepository,
    ) {}

    public function index($input)
    {
        $questions = $this->quizQuestionRepository->index($input);

        return $questions;
    }

    public function show($id)
    {
        $question = $this->quizQuestionRepository->show($id);
        $question->load(['answers' => fn ($query) => $query->orderBy('id'), 'quiz']);

        return $question;
    }

    public function update($id, $input)
    {
        return DB::transaction(function () use ($id, $input) {
            $question = $this->quizQuestionRepository->update($id, $input);

            $this->syncAnswers($question, $input);

            return $question;
        });
    }

    /**
     * Update answers in place, matched by position: user answers point at their ids.
     */
    protected function syncAnswers(QuizQuestion $question, $input): void
    {
        $existing = $question->answers()->orderBy('id')->get();

        // Removing one would shift the others onto ids users have already picked.
        if (count($input->answers) < $existing->count() && $question->userAnswers()->exists()) {
            throw ValidationException::withMessages([
                'answers' => __('messages.answered_question_cannot_remove_answers'),
            ]);
        }

        $position = 0;
        foreach ($input->answers as $index => $answer) {
            $isCorrect = $input->correct == $index ? 1 : 0;

            if ($current = $existing->get($position++)) {
                $current->update(['answer' => $answer, 'is_correct' => $isCorrect]);
            } else {
                $this->questionAnswerRepository->store($question->id, $answer, $isCorrect);
            }
        }

        $existing->slice($position)->each->delete();
    }

    public function create($input)
    {
        $question = $this->quizQuestionRepository->create($input);
        foreach ($input->answers as $index => $answer) {
            $this->questionAnswerRepository->store($question->id, $answer, $input->correct == $index ? 1 : 0);
        }

        return $question;
    }

    public function delete($id)
    {
        return $this->quizQuestionRepository->delete($id);
    }
}
