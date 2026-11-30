<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\QuestionIndexRequest;
use App\Http\Resources\QuizQuestionResource;
use App\Models\Quiz;
use App\Services\QuizQuestionService;
use Carbon\Carbon;

class QuizQuestionController extends BaseController
{
    public function __construct(protected QuizQuestionService $quizQuestionService) {}

    public function index(QuestionIndexRequest $request)
    {
        $questions = $this->quizQuestionService->index($request);
        $quiz = Quiz::findOrFail($request->quiz_id);

        return $this->respondResource(QuizQuestionResource::collection($questions->shuffle()),
            additional_data: [
                'quiz_have_solved' => ! $quiz->isSolved->isEmpty(),
                'show_results' => (Carbon::parse($quiz->date)->lt(today())),
            ]
        );
    }
}
