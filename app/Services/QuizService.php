<?php

namespace App\Services;

use App\Repositories\QuestionAnswerRepository;
use App\Repositories\QuizQuestionRepository;
use App\Repositories\QuizRepository;
use Illuminate\Support\Facades\DB;

class QuizService
{
    public function __construct(
        protected QuizRepository $quizRepository,
        protected QuizQuestionRepository $quizQuestionRepository,
        protected QuestionAnswerRepository $questionAnswerRepository,
    ) {}

    public function index($competition_id = null, $search = null)
    {
        $quizzes = $this->quizRepository->index($competition_id, $search);
        // Load competition if not a paginated result or if items exist
        if (method_exists($quizzes, 'isEmpty') && ! $quizzes->isEmpty()) {
            $quizzes->load('competition');
        } elseif (method_exists($quizzes, 'getCollection')) {
            $quizzes->load('competition');
        }

        return $quizzes;
    }

    public function show($id)
    {
        $quiz = $this->quizRepository->show($id);
        $quiz->load('competition');

        return $quiz;
    }

    public function store($input)
    {
        return DB::transaction(function () use ($input) {
            $quiz = $this->quizRepository->store($input);
            foreach ($input['questions'] as $question) {
                $question_id = $this->quizQuestionRepository->store($quiz, $question);
                foreach ($question['answers'] as $key => $answer) {
                    $this->questionAnswerRepository->store($question_id, $answer, $question['correct'] == $key ? 1 : 0);
                }
            }

            return $quiz;
        });
    }

    public function update($id, $input)
    {
        return $this->quizRepository->update($id, $input);
    }

    public function dropdown($id = null)
    {
        return $this->quizRepository->dropdown($id);
    }

    public function delete($id)
    {
        return $this->quizRepository->delete($id);
    }
}
