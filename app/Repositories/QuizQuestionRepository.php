<?php

namespace App\Repositories;

use App\Models\QuizQuestion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class QuizQuestionRepository extends BaseRepository
{
    public function __construct(QuizQuestion $model)
    {
        $this->model = $model;
    }

    protected function model(): string
    {
        return QuizQuestion::class;
    }

    public bool $pagination = true;

    public int $perPage = 10;

    protected function execute(Builder $query): Collection|LengthAwarePaginator
    {
        return $this->pagination ? $query->paginate($this->perPage) : $query->get();
    }

    public function index($input)
    {
        // The mobile app shows a whole quiz at once (and shuffles it), so an API
        // page of 10 would hide the remaining questions and their points for good.
        if (request()->is('api/*')) {
            $this->pagination = false;
        }

        $query = $this->model
            ->with(['userAnswer', 'quiz', 'answers'])
            ->when(isset($input['quiz_id']), fn ($q) => $q->where('quiz_id', $input['quiz_id']))
            ->when(isset($input['competition_id']), function ($query) use ($input) {
                $query->whereHas('quiz', function ($query) use ($input) {
                    $query->whereHas('competition', fn ($q) => $q->where('id', $input['competition_id']));
                });
            })
            ->when(isset($input['archive']), fn ($q) => $q->whereHas('quiz', fn ($q) => $q->whereDate('date', '<', now())))
            ->when(! isset($input['archive']) && ! request()->is('api/*'), fn ($q) => $q->whereHas('quiz', fn ($q) => $q->whereDate('date', '>=', now())));

        return $this->execute($query);
    }

    public function show($id)
    {
        return $this->findById($id);
    }

    public function store($quiz, $input)
    {
        $question = $this->model->create([
            'question' => $input['question'],
            'points' => $input['points'],
            'quiz_id' => $quiz->id,
        ]);

        return $question->id;
    }

    public function update($id, $input)
    {
        $question = $this->findById($id);
        $question->update([
            'question' => $input->question,
            'points' => $input->points,
        ]);

        return $question;
    }

    public function create($input)
    {
        $question = $this->model->create([
            'question' => $input->question,
            'points' => $input->points,
            'quiz_id' => $input->quiz_id,
        ]);

        return $question;
    }

    public function delete($id)
    {
        DB::transaction(function () use ($id) {
            $question = $this->model->newQuery()->lockForUpdate()->findOrFail($id);

            // Checked before any delete: removed media files cannot be rolled back.
            if ($question->userAnswers()->exists()) {
                throw ValidationException::withMessages([
                    'id' => __('messages.answered_question_cannot_be_deleted'),
                ]);
            }

            $question->answers->each->delete();
            $question->delete();
        });
    }
}
