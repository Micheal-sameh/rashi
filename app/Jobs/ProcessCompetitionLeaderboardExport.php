<?php

namespace App\Jobs;

use App\Exports\CompetitionLeaderboardExport;
use App\Mail\CompetitionLeaderboardExportMail;
use App\Models\Setting;
use App\Models\User;
use App\Services\CompetitionService;
use App\Services\GoogleDriveService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Mpdf\Mpdf;

class ProcessCompetitionLeaderboardExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    // Must stay below the queue connection's retry_after (600).
    public $timeout = 540;

    public function __construct(
        protected int $competitionId,
        protected array $userIds = [],
        protected $groupId = null,
        protected $serviceId = null
    ) {
        $this->onQueue(config('queue.exports'));
    }

    public function backoff(): array
    {
        return [60, 300, 600];
    }

    public function failed(\Throwable $exception): void
    {
        Log::error('Queued leaderboard export failed permanently: '.$exception->getMessage(), [
            'competition_id' => $this->competitionId,
            'group_id' => $this->groupId,
        ]);
    }

    public function handle(CompetitionService $competitionService): void
    {

        $leaderboardData = $competitionService->getLeaderboardExportData(
            $this->competitionId,
            $this->userIds,
            $this->groupId,
            $this->serviceId
        );

        $competition = $leaderboardData['competition'];
        $userStats = $leaderboardData['userStats'];
        $groupRankings = $leaderboardData['groupRankings'];
        $selectedGroupName = $leaderboardData['selectedGroupName'];
        $baseFileName = $leaderboardData['baseFileName'];
        $groupId = $leaderboardData['groupId'];

        $pdfFileName = $baseFileName.' - leaderboard.pdf';
        $excelFileName = $baseFileName.' - leaderboard.xlsx';

        $logo = Setting::where('name', 'logo')->first();

        $mpdf = new Mpdf([
            'mode' => 'utf-8',
            'format' => 'A4',
            'default_font' => 'arial',
        ]);

        $html = view('competitions.leaderboard_pdf', compact('competition', 'userStats', 'groupRankings', 'logo'))->render();
        $mpdf->WriteHTML($html);

        $pdfContent = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
        $excelContent = Excel::raw(
            new CompetitionLeaderboardExport($competition, $userStats, $groupRankings),
            ExcelWriter::XLSX
        );

        $pdfDriveLink = $this->uploadToDrive($pdfContent, $pdfFileName, 'application/pdf');
        $excelDriveLink = $this->uploadToDrive(
            $excelContent,
            $excelFileName,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );

        $adminQuery = User::query()->role('admin');
        if ($groupId) {
            $adminQuery->whereHas('groups', function ($query) use ($groupId) {
                $query->where('groups.id', $groupId);
            });
        }

        if ($this->serviceId) {
            $adminQuery->whereHas('services', fn ($query) => $query->where('services.id', $this->serviceId));
        }

        $adminEmails = $adminQuery->pluck('email')->filter()->unique()->values();

        if ($adminEmails->isEmpty()) {
            // Never fall back to all admins: that could leak one group's leaderboard to unrelated admins.
            Log::warning('Leaderboard export has no admin recipients, skipping email.', [
                'competition_id' => $this->competitionId,
                'group_id' => $groupId,
            ]);

            return;
        }

        // Recipients already emailed by a previous attempt of this job are skipped.
        $cacheKey = 'leaderboard_export_sent:'.($this->job?->uuid() ?? hash('sha256', $this->competitionId.'|'.$groupId.'|'.$this->serviceId.'|'.implode(',', $this->userIds)));
        $sent = Cache::get($cacheKey, []);

        foreach ($adminEmails as $email) {
            if (in_array($email, $sent, true)) {
                continue;
            }

            // Sent synchronously: attachments are in-memory data, so queueing would bloat the payload.
            Mail::to($email)->send(new CompetitionLeaderboardExportMail(
                $competition,
                $selectedGroupName,
                ['pdf' => $pdfDriveLink, 'excel' => $excelDriveLink],
                ['content' => $pdfContent, 'name' => $pdfFileName],
                ['content' => $excelContent, 'name' => $excelFileName]
            ));

            $sent[] = $email;
            Cache::put($cacheKey, $sent, now()->addHours(2));
        }

        Cache::forget($cacheKey);

    }

    /**
     * Both files are attached to the email, so a Drive failure only costs the link.
     */
    private function uploadToDrive(string $content, string $fileName, string $mimeType): ?string
    {
        try {
            return app(GoogleDriveService::class)->uploadFile($content, $fileName, $mimeType)['link'] ?? null;
        } catch (\Throwable $e) {
            Log::error('Leaderboard export Drive upload failed: '.$e->getMessage(), [
                'competition_id' => $this->competitionId,
            ]);

            return null;
        }
    }
}
