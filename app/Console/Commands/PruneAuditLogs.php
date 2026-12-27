<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Command;

class PruneAuditLogs extends Command
{
    protected $signature = 'audit-logs:prune';

    protected $description = 'Delete audit log rows older than logging.audit_retention_days';

    private const BATCH = 1000;

    public function handle(): int
    {
        $days = (int) config('logging.audit_retention_days');

        if ($days <= 0) {
            $this->info('Audit log pruning is disabled.');

            return self::SUCCESS;
        }

        $cutoff = now()->subDays($days);
        $total = 0;

        // Batches keep each delete short on a large table.
        do {
            $ids = AuditLog::where('created_at', '<', $cutoff)->limit(self::BATCH)->pluck('id');
            $total += $ids->isEmpty() ? 0 : AuditLog::whereIn('id', $ids)->delete();
        } while ($ids->count() === self::BATCH);

        $this->info("Deleted {$total} audit log rows.");

        return self::SUCCESS;
    }
}
