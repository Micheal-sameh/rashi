<?php

namespace App\Jobs;

use App\Exports\CompetitionRankingPDF;
use App\Exports\CompetitionResultsExport;
use App\Mail\CompetitionFinishedMail;
use App\Models\Competition;
use App\Services\GoogleDriveService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class SendCompetitionFinishedReports implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    // Must stay below the queue connection's retry_after (600).
    public $timeout = 540;

    protected $competitionId;

    /**
     * Create a new job instance.
     */
    public function __construct($competitionId)
    {
        $this->competitionId = $competitionId;
        $this->onQueue(config('queue.exports'));
    }

    public function backoff(): array
    {
        return [60, 300, 600];
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $competition = Competition::with(['groups.users', 'quizzes'])->findOrFail($this->competitionId);

        // Emails already sent by a previous attempt of this job are not sent again.
        $cacheKey = 'competition_finished_reports_sent:'.($this->job?->uuid() ?? $this->competitionId);
        $sent = Cache::get($cacheKey, []);

        $failures = [];

        // Process each group separately
        foreach ($competition->groups as $group) {
            // Find admin users in this group
            $adminUsers = $group->users()->role('admin')->get();

            if ($adminUsers->isEmpty()) {
                Log::warning("Group {$group->id} has no admin users. Skipping email.");

                continue;
            }

            $excelFileName = 'competition-results-'.$competition->id.'-group-'.$group->id.'-'.Str::uuid().'.xlsx';
            $excelPath = storage_path('app/temp/'.$excelFileName);

            try {
                // Ensure temp directory exists
                if (! file_exists(storage_path('app/temp'))) {
                    mkdir(storage_path('app/temp'), 0755, true);
                }

                // Generate Excel file
                $excelExport = new CompetitionResultsExport($competition, $group);
                Excel::store($excelExport, 'temp/'.$excelFileName, 'local');

                // Generate PDF content in memory
                $pdfExport = new CompetitionRankingPDF($competition, $group);
                $mpdf = $pdfExport->generate();
                $pdfContent = $mpdf->Output('', \Mpdf\Output\Destination::STRING_RETURN);
                $pdfFileName = 'competition-rankings-'.$competition->name.'-'.$group->name.'.pdf';

                // Upload PDF to Google Drive. Both reports are attached to the email, so a
                // Drive failure must not stop it.
                $pdfDriveLink = null;
                try {
                    $pdfDriveLink = app(GoogleDriveService::class)
                        ->uploadFile($pdfContent, $pdfFileName, 'application/pdf')['link'] ?? null;
                } catch (\Throwable $e) {
                    Log::error("Drive upload failed for group {$group->id}, sending without link: ".$e->getMessage());
                }

                // Send email to all admin users in this group
                foreach ($adminUsers as $admin) {
                    $sentKey = $group->id.':'.$admin->email;
                    if (in_array($sentKey, $sent, true)) {
                        continue;
                    }

                    // Sent synchronously: the attachment is a temp file removed in `finally` below.
                    Mail::to($admin->email)->send(
                        new CompetitionFinishedMail($competition, $group, $excelPath, $pdfDriveLink, $pdfContent)
                    );

                    $sent[] = $sentKey;
                    Cache::put($cacheKey, $sent, now()->addHours(2));
                    Log::info("Competition finished email sent for group {$group->id}", ['admin_id' => $admin->id]);
                }
            } catch (\Throwable $e) {
                $failures[] = "group {$group->id}: ".$e->getMessage();
                Log::error("Failed to send competition finished email for group {$group->id}: ".$e->getMessage());
            } finally {
                if (file_exists($excelPath)) {
                    @unlink($excelPath);
                }
            }
        }

        if ($failures !== []) {
            // Fail the job so it is retried (sent emails are skipped) and recorded in failed_jobs.
            throw new \RuntimeException(
                "Competition {$this->competitionId} finished reports failed for: ".implode('; ', $failures)
            );
        }

        Cache::forget($cacheKey);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('SendCompetitionFinishedReports failed permanently', [
            'competition_id' => $this->competitionId,
            'error' => $e->getMessage(),
        ]);
    }
}
