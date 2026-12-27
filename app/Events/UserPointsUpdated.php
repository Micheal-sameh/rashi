<?php

namespace App\Events;

use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Tells a member's phone that their balance changed. Queued, so an unreachable
 * websocket server never fails the request that changed the points.
 */
class UserPointsUpdated implements ShouldBroadcast, ShouldDispatchAfterCommit
{
    use Dispatchable;

    public function __construct(public int $userId) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('App.Models.User.'.$this->userId);
    }

    /** The mobile app listens for this name. */
    public function broadcastAs(): string
    {
        return 'points.updated';
    }

    /**
     * Read when sent, so a late or retried job can't deliver an old balance.
     *
     * @return array{points: int, score: int}
     */
    public function broadcastWith(): array
    {
        $user = User::query()->find($this->userId, ['points', 'score']);

        return ['points' => (int) $user?->points, 'score' => (int) $user?->score];
    }
}
