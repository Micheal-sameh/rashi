<?php

namespace App\Exports;

use Illuminate\Support\Facades\DB;
use Mpdf\Mpdf;

class CompetitionRankingPDF
{
    protected $competition;

    protected $group;

    public function __construct($competition, $group)
    {
        $this->competition = $competition;
        $this->group = $group;
    }

    public function generate()
    {
        $rankings = $this->calculateRankings();

        // Render the view to HTML
        $html = view('exports.competition-ranking', [
            'competition' => $this->competition,
            'group' => $this->group,
            'rankings' => $rankings,
        ])->render();

        // Create mPDF instance with Arabic support (same config as working PDFs)
        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'arial',
        ]);

        $mpdf->WriteHTML($html);

        return $mpdf;
    }

    protected function calculateRankings()
    {
        $users = $this->group->users;
        $rankings = [];

        // One grouped query for the whole group instead of two queries per member.
        $totals = DB::table('user_answers')
            ->join('quiz_questions', 'user_answers.quiz_question_id', '=', 'quiz_questions.id')
            ->join('quizzes', 'quiz_questions.quiz_id', '=', 'quizzes.id')
            ->where('quizzes.competition_id', $this->competition->id)
            ->whereIn('user_answers.user_id', $users->pluck('id'))
            ->groupBy('user_answers.user_id')
            ->selectRaw('user_answers.user_id, SUM(user_answers.points) as total_points, COUNT(DISTINCT quizzes.id) as quizzes_solved')
            ->get()
            ->keyBy('user_id');

        foreach ($users as $user) {
            $rankings[] = [
                'user' => $user,
                'total_points' => (int) ($totals[$user->id]->total_points ?? 0),
                'quizzes_solved' => (int) ($totals[$user->id]->quizzes_solved ?? 0),
            ];
        }

        // Sort by total points descending
        usort($rankings, function ($a, $b) {
            return $b['total_points'] - $a['total_points'];
        });

        // Add rank
        foreach ($rankings as $index => &$ranking) {
            $ranking['rank'] = $index + 1;
        }

        return $rankings;
    }
}
