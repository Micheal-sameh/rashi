<?php

namespace Tests\Feature;

use App\Jobs\ProcessCompetitionLeaderboardExport;
use App\Jobs\SendCompetitionFinishedReports;
use App\Mail\CompetitionFinishedMail;
use App\Models\AuditLog;
use App\Models\Competition;
use App\Models\Group;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\GoogleDriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\CreatesRoleUsers;
use Tests\TestCase;

class ExportsAndJobsTest extends TestCase
{
    use CreatesRoleUsers, RefreshDatabase;

    public function test_finished_report_is_sent_with_both_files_when_drive_fails(): void
    {
        Mail::fake();
        $this->mock(GoogleDriveService::class)
            ->shouldReceive('uploadFile')->andThrow(new \RuntimeException('Drive is down'));

        $competition = Competition::factory()->create();
        $group = Group::factory()->create();
        $competition->groups()->attach($group);
        $this->makeAdmin()->groups()->attach($group);

        (new SendCompetitionFinishedReports($competition->id))->handle();

        Mail::assertSent(CompetitionFinishedMail::class, fn ($mail) => $mail->pdfDriveLink === null
            && count($mail->attachments()) === 2);
    }

    public function test_export_jobs_use_the_configured_queue(): void
    {
        config(['queue.exports' => null]);
        $this->assertNull((new SendCompetitionFinishedReports(1))->queue);

        config(['queue.exports' => 'exports']);
        $this->assertSame('exports', (new SendCompetitionFinishedReports(1))->queue);
        $this->assertSame('exports', (new ProcessCompetitionLeaderboardExport(1))->queue);
    }

    public function test_web_leaderboard_ranks_continue_across_pages_and_export_has_everyone(): void
    {
        $group = Group::factory()->create();
        User::factory()->count(25)->create()->each(fn ($user) => $user->groups()->attach($group));
        Paginator::currentPageResolver(fn () => 2);

        $page = app(UserRepository::class)->leaderboard($group->id);
        $all = app(UserRepository::class)->leaderboard($group->id, true);

        $this->assertSame(21, $page->first()->rank);
        $this->assertCount(25, $all);
        $this->assertSame(25, $all->last()->rank);
    }

    public function test_audit_log_pruning_keeps_recent_rows(): void
    {
        config(['logging.audit_retention_days' => 30]);
        $row = ['action' => 'created', 'model_type' => User::class, 'model_id' => 1];
        $old = AuditLog::create($row);
        $old->forceFill(['created_at' => now()->subDays(31)])->save();
        $recent = AuditLog::create($row);

        $this->artisan('audit-logs:prune')->assertSuccessful();

        $this->assertNull(AuditLog::find($old->id));
        $this->assertNotNull(AuditLog::find($recent->id));
    }
}
