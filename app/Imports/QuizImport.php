<?php

namespace App\Imports;

use App\Models\QuestionAnswer;
use App\Models\Quiz;
use App\Models\QuizQuestion;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;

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

            foreach ($rows as $row) {
                $quizName = trim($row['quiz_name']);

                // Quiz name changed (or first row): fetch or create the quiz
                if ($quizName !== $currentQuizName && ! empty($quizName)) {
                    $currentQuiz = $this->findOrCreateQuiz($quizName, $row);
                    $currentQuizName = $quizName;
                }

                if ($currentQuiz) {
                    $this->importQuestion($currentQuiz, $row);
                }
            }
        });
    }

    protected function findOrCreateQuiz(string $quizName, $row): Quiz
    {
        $quiz = Quiz::where('name', $quizName)
            ->where('competition_id', $this->competitionId)
            ->first();

        if ($quiz) {
            return $quiz;
        }

        return Quiz::create([
            'name' => $quizName,
            'date' => $this->parseDate($row['date'] ?? null),
            'competition_id' => $this->competitionId,
            'help' => isset($row['help']) ? trim($row['help']) : null,
        ]);
    }

    protected function parseDate($quizDate)
    {
        if (! $quizDate) {
            return now();
        }

        try {
            if (is_numeric($quizDate)) {
                return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($quizDate);
            }

            return \Carbon\Carbon::parse($quizDate);
        } catch (\Exception $e) {
            return now();
        }
    }

    protected function importQuestion(Quiz $quiz, $row): void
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
