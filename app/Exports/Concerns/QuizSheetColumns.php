<?php

namespace App\Exports\Concerns;

trait QuizSheetColumns
{
    /**
     * Heading cells shared by every quiz sheet: "question, points, answer_1..4, correct".
     */
    protected function questionHeadings(): array
    {
        return ['question', 'points', 'answer_1', 'answer_2', 'answer_3', 'answer_4', 'correct'];
    }
}
