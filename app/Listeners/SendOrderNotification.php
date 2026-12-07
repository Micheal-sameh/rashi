<?php

namespace App\Listeners;

use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Events\OrderReceived;
use App\Services\FirebaseService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class SendOrderNotification implements ShouldQueue
{
    use InteractsWithQueue;

    /**
     * Translation keys (title, body) per order event.
     */
    private const MESSAGES = [
        OrderCreated::class => ['messages.new_order_created', 'messages.order_created_body'],
        OrderReceived::class => ['messages.order_received', 'messages.order_received_body'],
        OrderCancelled::class => ['messages.order_cancelled', 'messages.order_cancelled_body'],
    ];

    public function __construct(
        protected FirebaseService $firebaseService
    ) {}

    public function handle($event)
    {
        $keys = self::MESSAGES[get_class($event)] ?? null;

        if ($keys === null) {
            return;
        }

        [$titleKey, $bodyKey] = $keys;
        $order = $event->order;

        $title = __($titleKey);
        $body = __($bodyKey, ['id' => $order->id, 'reward' => $order->reward->name]);

        // Notify both the ordering user and the servant handling the order.
        foreach ([$order->user, $order->servant] as $recipient) {
            if (! $recipient) {
                continue;
            }

            foreach ($recipient->fcmTokens as $token) {
                $this->firebaseService->sendToDevice($token->token, $title, $body);
            }
        }
    }
}
