<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Imports\QuizImport;
use App\Jobs\ProcessCompetitionLeaderboardExport;
use App\Models\Setting;
use App\Repositories\CompetitionRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * Competition file I/O: leaderboard PDF export and quiz spreadsheet import.
 */
class CompetitionExportService
{
    public function __construct(
        protected CompetitionService $competitionService,
        protected CompetitionRepository $competitionRepository,
    ) {}

    /**
     * Render the leaderboard PDF and, if asked, queue the emailed Excel export.
     *
     * @return array{content: string, filename: string}
     */
    public function exportLeaderboardPdf($competitionId, array $userIds = [], $groupId = null, ?int $serviceId = null, bool $email = false): array
    {
        $data = $this->competitionService->getLeaderboardExportData($competitionId, $userIds, $groupId, $serviceId);
        $competition = $data['competition'];

        $html = view('competitions.leaderboard_pdf', [
            'competition' => $competition,
            'userStats' => $data['userStats'],
            'groupRankings' => $data['groupRankings'],
            'logo' => Setting::where('name', 'logo')->first(),
        ])->render();

        $mpdf = new Mpdf(['mode' => 'utf-8', 'format' => 'A4', 'default_font' => 'arial']);
        $mpdf->WriteHTML($html);

        if ($email) {
            ProcessCompetitionLeaderboardExport::dispatch($competition->id, $data['userIds'], $groupId, $serviceId);
        }

        return [
            'content' => $mpdf->Output('', Destination::STRING_RETURN),
            'filename' => (Str::slug($data['baseFileName']) ?: 'competition-'.$competition->id).'-leaderboard.pdf',
        ];
    }

    /**
     * Import quizzes from an uploaded spreadsheet.
     *
     * @throws BusinessRuleException when the file content is invalid (message is user-safe)
     */
    public function importQuizzes($competitionId, UploadedFile $file): void
    {
        $competition = $this->competitionRepository->show($competitionId);

        try {
            Excel::import(new QuizImport($competition->id), $file);
        } catch (ExcelValidationException $e) {
            $errors = collect($e->failures())->map(
                fn ($failure) => __('messages.excel_row_error', [
                    'row' => $failure->row(),
                    'errors' => implode(', ', $failure->errors()),
                ])
            );

            throw new BusinessRuleException(
                __('messages.excel_validation_errors', ['errors' => $errors->implode(' | ')]),
                0,
                $e
            );
        }
    }
}
