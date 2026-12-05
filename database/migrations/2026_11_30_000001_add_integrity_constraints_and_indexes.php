<?php

use App\Enums\CompetitionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->dedupe('user_answers', ['user_id', 'quiz_question_id']);
        $this->dedupe('user_groups', ['user_id', 'group_id']);
        $this->dedupe('competition_groups', ['competition_id', 'group_id']);
        $this->dedupe('returns', ['order_id']);
        $this->dedupe('settings', ['name']);

        $this->addIndex('user_answers', 'user_answers_user_id_quiz_question_id_unique', ['user_id', 'quiz_question_id'], true);
        $this->addIndex('user_groups', 'user_groups_user_id_group_id_unique', ['user_id', 'group_id'], true);
        $this->addIndex('competition_groups', 'competition_groups_competition_id_group_id_unique', ['competition_id', 'group_id'], true);
        $this->addIndex('returns', 'returns_order_id_unique', ['order_id'], true);
        $this->addIndex('settings', 'settings_name_unique', ['name'], true);

        DB::statement('ALTER TABLE settings MODIFY value TEXT NULL');

        if (! Schema::hasColumn('point_histories', 'quiz_award_key')) {
            DB::statement(
                'ALTER TABLE point_histories ADD COLUMN quiz_award_key VARCHAR(64) GENERATED ALWAYS AS '
                ."(IF(subject_type = 'App\\\\Models\\\\Quiz', CONCAT(user_id, ':', subject_id), NULL)) VIRTUAL"
            );
        }
        $this->addIndex('point_histories', 'point_histories_quiz_award_key_unique', ['quiz_award_key'], true);

        $this->addIndex('competitions', 'competitions_status_index', ['status']);
        $this->addIndex('competitions', 'competitions_start_at_index', ['start_at']);
        $this->addIndex('competitions', 'competitions_end_at_index', ['end_at']);
        $this->addIndex('rewards', 'rewards_status_index', ['status']);
        $this->addIndex('orders', 'orders_status_index', ['status']);
        $this->addIndex('bonuses_penalties', 'bonuses_penalties_status_index', ['status']);
        $this->addIndex('quizzes', 'quizzes_date_index', ['date']);
        $this->addIndex('quizzes', 'quizzes_competition_id_date_index', ['competition_id', 'date']);
        $this->addIndex('audit_logs', 'audit_logs_model_type_created_at_index', ['model_type', 'created_at']);

        DB::statement('ALTER TABLE audit_logs MODIFY user_agent TEXT NULL');
        DB::statement('ALTER TABLE competitions ALTER COLUMN status SET DEFAULT '.CompetitionStatus::PENDING);
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE competitions ALTER COLUMN status SET DEFAULT 0');
        DB::statement('ALTER TABLE audit_logs MODIFY user_agent VARCHAR(255) NULL');

        $this->dropIndex('audit_logs', 'audit_logs_model_type_created_at_index');
        $this->dropIndex('quizzes', 'quizzes_competition_id_date_index', 'competition_id');
        $this->dropIndex('quizzes', 'quizzes_date_index');
        $this->dropIndex('bonuses_penalties', 'bonuses_penalties_status_index');
        $this->dropIndex('orders', 'orders_status_index');
        $this->dropIndex('rewards', 'rewards_status_index');
        $this->dropIndex('competitions', 'competitions_end_at_index');
        $this->dropIndex('competitions', 'competitions_start_at_index');
        $this->dropIndex('competitions', 'competitions_status_index');

        $this->dropIndex('point_histories', 'point_histories_quiz_award_key_unique');
        if (Schema::hasColumn('point_histories', 'quiz_award_key')) {
            DB::statement('ALTER TABLE point_histories DROP COLUMN quiz_award_key');
        }

        DB::statement('ALTER TABLE settings MODIFY value VARCHAR(255) NULL');

        $this->dropIndex('settings', 'settings_name_unique');
        $this->dropIndex('returns', 'returns_order_id_unique', 'order_id');
        $this->dropIndex('competition_groups', 'competition_groups_competition_id_group_id_unique', 'competition_id');
        $this->dropIndex('user_groups', 'user_groups_user_id_group_id_unique', 'user_id');
        $this->dropIndex('user_answers', 'user_answers_user_id_quiz_question_id_unique', 'user_id');
    }

    private function hasIndex(string $table, string $name): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::raw('DATABASE()'))
            ->where('table_name', $table)
            ->where('index_name', $name)
            ->exists();
    }

    private function addIndex(string $table, string $name, array $columns, bool $unique = false): void
    {
        if ($this->hasIndex($table, $name)) {
            return;
        }

        $cols = implode(', ', array_map(fn ($c) => "`{$c}`", $columns));
        DB::statement('ALTER TABLE `'.$table.'` ADD '.($unique ? 'UNIQUE ' : '').'INDEX `'.$name.'` ('.$cols.')');
    }

    private function dropIndex(string $table, string $name, ?string $fkColumn = null): void
    {
        if ($fkColumn !== null) {
            $this->addIndex($table, $table.'_'.$fkColumn.'_foreign', [$fkColumn]);
        }

        if ($this->hasIndex($table, $name)) {
            DB::statement('ALTER TABLE `'.$table.'` DROP INDEX `'.$name.'`');
        }
    }

    private function dedupe(string $table, array $columns): void
    {
        $on = implode(' AND ', array_map(fn ($c) => "a.`{$c}` <=> b.`{$c}`", $columns));
        DB::statement("DELETE a FROM `{$table}` a JOIN `{$table}` b ON {$on} AND a.id > b.id");
    }
};
