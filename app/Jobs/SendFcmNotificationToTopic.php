<?php

namespace App\Jobs;

use App\Jobs\Concerns\UsesFirebaseMessaging;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class SendFcmNotificationToTopic implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, UsesFirebaseMessaging;

    public $tries = 3;

    public $timeout = 30;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $topic,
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
                ->toTopic($this->topic)
                ->withNotification(Notification::create($this->title, $this->body))
                ->withData($this->data);

            $result = $this->messaging()->send($message);

            Log::info('Firebase topic notification sent successfully', [
                'message_id' => $result,
                'topic' => $this->topic,
            ]);
        } catch (\Throwable $e) {
            Log::error('Firebase topic notification failed', [
                'error' => $e->getMessage(),
                'topic' => $this->topic,
                'attempt' => $this->attempts(),
            ]);

            throw $e;
        }
    }

    public function failed(\Throwable $e): void
    {
        Log::error('Firebase topic notification job failed permanently', [
            'error' => $e->getMessage(),
            'topic' => $this->topic,
        ]);
    }
}
