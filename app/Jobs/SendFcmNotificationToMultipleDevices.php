<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesFirebaseMessaging;
use App\Models\FcmToken;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class SendFcmNotificationToMultipleDevices implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesFirebaseMessaging;

    public $tries = 3;

    // Tokens are sent one by one (up to 500 per job). Must stay below retry_after (600).
    public $timeout = 300;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public array $tokens,
        public string $title,
        public string $body,
        public array $data = []
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $messaging = $this->messaging();
        $notification = Notification::create($this->title, $this->body);

        // Tokens already delivered by a previous attempt of this same job must not be re-sent.
        $jobId = $this->job?->uuid() ?? hash('sha256', serialize($this->tokens).$this->title.$this->body);
        $cacheKey = 'fcm_multi_sent:'.$jobId;
        $alreadySent = Cache::get($cacheKey, []);

        $failed = [];
        $lastError = null;
        $successCount = 0;

        foreach ($this->tokens as $token) {
            if (in_array($token, $alreadySent, true)) {
                continue;
            }

            try {
                $message = CloudMessage::new()
                    ->toToken($token)
                    ->withNotification($notification)
                    ->withData($this->data);

                $result = $messaging->send($message);

                $alreadySent[] = $token;
                $successCount++;
                // Saved per send: a timeout or killed worker must not re-push the whole batch.
                Cache::put($cacheKey, $alreadySent, now()->addHours(2));

                Log::info('Firebase notification sent successfully', [
                    'message_id' => $result,
                    'token' => $this->maskToken($token),
                ]);
            } catch (NotFound $e) {
                // UNREGISTERED: remove the dead token, no retry needed.
                FcmToken::where('token', $token)->delete();

                Log::warning('Firebase token unregistered, removed', [
                    'token' => $this->maskToken($token),
                ]);
            } catch (\Throwable $e) {
                $failed[] = $token;
                $lastError = $e;

                Log::error('Firebase notification failed for token', [
                    'error' => $e->getMessage(),
                    'token' => $this->maskToken($token),
                ]);
            }
        }

        Log::info('Batch Firebase notification completed', [
            'total_tokens' => count($this->tokens),
            'successful' => $successCount,
            'failed' => count($failed),
        ]);

        if ($failed !== []) {
            // On retry, tokens already sent are skipped (remembered above), so only failed ones are retried.
            throw $lastError;
        }

        Cache::forget($cacheKey);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Firebase batch notification job failed permanently', [
            'error' => $e->getMessage(),
            'token_count' => count($this->tokens),
        ]);
    }
}
