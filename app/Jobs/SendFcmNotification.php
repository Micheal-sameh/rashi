<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesFirebaseMessaging;
use App\Models\FcmToken;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Exception\Messaging\NotFound;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class SendFcmNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesFirebaseMessaging;

    public $tries = 3;

    public $timeout = 30;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $token,
        public string $title,
        public string $body,
        public array $data = []
    ) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            $message = CloudMessage::new()
                ->toToken($this->token)
                ->withNotification(Notification::create($this->title, $this->body))
                ->withData($this->data);

            $result = $this->messaging()->send($message);

            Log::info('Firebase notification sent successfully', [
                'message_id' => $result,
                'token' => $this->maskToken($this->token),
            ]);
        } catch (NotFound $e) {
            // UNREGISTERED: the token is no longer valid, drop it and do not retry.
            FcmToken::where('token', $this->token)->delete();

            Log::warning('Firebase token unregistered, removed', [
                'token' => $this->maskToken($this->token),
            ]);
        } catch (\Throwable $e) {
            Log::error('Firebase notification failed', [
                'error' => $e->getMessage(),
                'token' => $this->maskToken($this->token),
                'attempt' => $this->attempts(),
            ]);

            // Let the queue retry with backoff; after the last attempt it lands in failed_jobs.
            throw $e;
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Firebase notification job failed permanently', [
            'error' => $e->getMessage(),
            'token' => $this->maskToken($this->token),
        ]);
    }
}
