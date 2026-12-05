<?php

namespace App\Console\Commands;

use App\Models\Quiz;
use App\Models\Setting;
use App\Support\HtmlSanitizer;
use Illuminate\Console\Command;

/**
 * One-off cleanup for data written before the HtmlSanitizer / url:http,https
 * validation fixes existed: re-sanitizes stored "about_us"/"terms" HTML and
 * strips any quiz "help" link that isn't a plain http(s) URL.
 */
class SanitizeStoredContent extends Command
{
    protected $signature = 'security:sanitize-stored-content {--dry-run : Report what would change without saving it}';

    protected $description = 'Re-sanitize stored about_us/terms content and strip unsafe quiz help URLs';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $this->sanitizeSettings($dryRun);
        $this->sanitizeQuizHelpUrls($dryRun);

        if ($dryRun) {
            $this->warn('Dry run only — no changes were saved.');
        }

        return self::SUCCESS;
    }

    private function sanitizeSettings(bool $dryRun): void
    {
        $settings = Setting::whereIn('name', ['about_us', 'terms'])->get();

        foreach ($settings as $setting) {
            if (! is_string($setting->value) || $setting->value === '') {
                continue;
            }

            $clean = HtmlSanitizer::clean($setting->value);

            if ($clean === $setting->value) {
                continue;
            }

            $this->line("[{$setting->name}] stored content contained disallowed markup (id={$setting->id}).");

            if (! $dryRun) {
                $setting->update(['value' => $clean]);
            }
        }
    }

    private function sanitizeQuizHelpUrls(bool $dryRun): void
    {
        Quiz::whereNotNull('help')->where('help', '!=', '')
            ->get(['id', 'help'])
            ->each(function (Quiz $quiz) use ($dryRun) {
                if (filter_var($quiz->help, FILTER_VALIDATE_URL) !== false
                    && in_array(parse_url($quiz->help, PHP_URL_SCHEME), ['http', 'https'], true)) {
                    return;
                }

                $this->line("[quiz help] quiz id={$quiz->id} has an unsafe or invalid help URL, clearing it: {$quiz->help}");

                if (! $dryRun) {
                    $quiz->update(['help' => null]);
                }
            });
    }
}
