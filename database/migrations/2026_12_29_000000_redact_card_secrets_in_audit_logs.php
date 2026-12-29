<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Card PIN hashes and card codes that were logged before they were redacted. */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('audit_logs')
            ->where(fn ($query) => $query
                ->where('old_values', 'like', '%"card\_%')
                ->orWhere('new_values', 'like', '%"card\_%'))
            ->chunkById(500, function ($logs) {
                foreach ($logs as $log) {
                    $update = [];
                    foreach (['old_values', 'new_values'] as $column) {
                        $values = json_decode((string) $log->{$column}, true);
                        if (! is_array($values)) {
                            continue;
                        }
                        foreach (['card_pin', 'card_code'] as $key) {
                            if (isset($values[$key])) {
                                $values[$key] = '***REDACTED***';
                                $update[$column] = json_encode($values);
                            }
                        }
                    }
                    if ($update !== []) {
                        DB::table('audit_logs')->where('id', $log->id)->update($update);
                    }
                }
            });
    }

    public function down(): void
    {
        // The removed values are not kept anywhere.
    }
};
