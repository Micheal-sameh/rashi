<?php

namespace App\Repositories;

use App\Models\UserAnswer;
use Illuminate\Support\Facades\Auth;

class UserAnswerRepository extends BaseRepository
{
    public function __construct(UserAnswer $model)
    {
        $this->model = $model;
    }

    public function store($input, $points = 0)
    {
        return $this->model->create([
            'user_id' => Auth::id(),
            'quiz_question_id' => $input['question_id'],
            'question_answer_id' => $input['answer_id'],
            'points' => $points,
        ]);
    }
}
