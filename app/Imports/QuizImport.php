<?php

namespace App\Imports;

use App\Exceptions\BusinessRuleException;
use App\Models\Competition;
use App\Models\QuestionAnswer;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Rules\QuizDateWithinCompetitionRule;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class QuizImport implements ToCollection, WithHeadingRow, WithValidation
{
    protected $competitionId;

    public function __construct($competitionId)
    {
        $this->competitionId = $competitionId;
    }

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            $currentQuiz = null;
            $currentQuizName = null;

            foreach ($rows as $index => $row) {
                $rowNumber = $index + 2; // heading row, then 1-based
                $quizName = trim($row['quiz_name']);

                // Quiz name changed (or first row): fetch or create the quiz
                if ($quizName !== $currentQuizName && ! empty($quizName)) {
                    $currentQuiz = $this->findOrCreateQuiz($quizName, $row, $rowNumber);
                    $currentQuizName = $quizName;
                }

                if ($currentQuiz) {
                    $this->importQuestion($currentQuiz, $row, $rowNumber);
                }
            }
        });
    }

    protected function findOrCreateQuiz(string $quizName, $row, int $rowNumber): Quiz
    {
        $quiz = Quiz::where('name', $quizName)
            ->where('competition_id', $this->competitionId)
            ->first();

        if ($quiz) {
            return $quiz;
        }

        return Quiz::create([
            'name' => $quizName,
            'date' => $this->parseDate($row['date'] ?? null, $rowNumber),
            'competition_id' => $this->competitionId,
            'help' => isset($row['help']) ? trim($row['help']) : null,
        ]);
    }

    protected function parseDate($quizDate, int $rowNumber): Carbon
    {
        if (! $quizDate) {
            $this->failRow($rowNumber, __('validation.required', ['attribute' => 'date']));
        }

        try {
            $date = is_numeric($quizDate)
                ? Carbon::instance(Date::excelToDateTimeObject($quizDate))
                : Carbon::parse($quizDate);
        } catch (\Exception $e) {
            $this->failRow($rowNumber, __('validation.date', ['attribute' => 'date']));
        }

        $validator = Validator::make(
            ['date' => $date->toDateString()],
            ['date' => new QuizDateWithinCompetitionRule(Competition::find($this->competitionId))]
        );

        if ($validator->fails()) {
            $this->failRow($rowNumber, $validator->errors()->first());
        }

        return $date;
    }

    /**
     * Abort the whole import; the surrounding transaction rolls everything back.
     */
    protected function failRow(int $rowNumber, string $error): never
    {
        throw new BusinessRuleException(__('messages.excel_validation_errors', [
            'errors' => __('messages.excel_row_error', ['row' => $rowNumber, 'errors' => $error]),
        ]));
    }

    protected function importQuestion(Quiz $quiz, $row, int $rowNumber): void
    {
        if (empty(trim($row['question']))) {
            return;
        }

        $questionText = (string) trim($row['question']);

        $exists = QuizQuestion::where('quiz_id', $quiz->id)
            ->where('question', $questionText)
            ->exists();

        if ($exists) {
            return;
        }

        if (trim((string) ($row['answer_'.(int) trim($row['correct'])] ?? '')) === '') {
            $this->failRow($rowNumber, __('validation.in', ['attribute' => 'correct']));
        }

        $question = QuizQuestion::create([
            'quiz_id' => $quiz->id,
            'points' => (int) trim($row['points']),
            'question' => $questionText,
        ]);

        $answers = $this->buildAnswers($question, $row);

        if (! empty($answers)) {
            QuestionAnswer::insert($answers);
        }
    }

    protected function buildAnswers(QuizQuestion $question, $row): array
    {
        $answers = [];
        $correctAnswer = (int) trim($row['correct']);

        for ($i = 1; $i <= 4; $i++) {
            $text = $row['answer_'.$i] ?? null;

            if ($text === null || trim($text) === '') {
                continue;
            }

            $answers[] = [
                'quiz_question_id' => $question->id,
                'answer' => (string) trim($text),
                'is_correct' => ($i === $correctAnswer) ? 1 : 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        return $answers;
    }

    public function rules(): array
    {
        return [
            'quiz_name' => 'required',
            'date' => 'nullable',
            'question' => 'required',
            'points' => 'required|integer|min:1',
            'answer_1' => 'required',
            'answer_2' => 'required',
            'answer_3' => 'nullable',
            'answer_4' => 'nullable',
            'correct' => 'required|numeric|in:1,2,3,4',
            'help' => 'nullable|url:http,https',
        ];
    }

    public function customValidationMessages()
    {
        return [
            'quiz_name.required' => 'Quiz name is required',
            'date.date' => 'Date must be a valid date format',
            'question.required' => 'Question is required',
            'points.required' => 'Points are required',
            'points.integer' => 'Points must be a number',
            'points.min' => 'Points must be at least 1',
            'answer_1.required' => 'Answer 1 is required',
            'answer_2.required' => 'Answer 2 is required',
            'correct.required' => 'Correct answer is required',
            'correct.in' => 'Correct answer must be 1, 2, 3, or 4',
            'help.url' => 'Help link must be a valid URL',
        ];
    }
}
