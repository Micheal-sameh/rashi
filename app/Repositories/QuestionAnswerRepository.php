<?php

namespace App\Repositories;

use App\Models\QuestionAnswer;

class QuestionAnswerRepository extends BaseRepository
{
    public function __construct(QuestionAnswer $model)
    {
        $this->model = $model;
    }

    public function index()
    {
        $query = $this->model->latest('date');

        return $this->execute($query);
    }

    public function show($id)
    {
        return $this->findById($id);
    }

    public function store($question_id, $input, $is_correct)
    {
        return $this->model->create([
            'answer' => $input,
            'is_correct' => $is_correct,
            'quiz_question_id' => $question_id,
        ]);
    }

    public function update($id, $input, $is_correct)
    {
        $competition = $this->findById($id);
        $competition->update([
            'answer' => $input,
            'is_correct' => $is_correct,
        ]);

        return $competition;
    }
}
