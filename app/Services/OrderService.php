<?php

namespace App\Services;

use App\Events\OrderCancelled;
use App\Events\OrderCreated;
use App\Events\OrderReceived;
use App\Exceptions\BusinessRuleException;
use App\Models\PointHistory;
use App\Models\Returns;
use App\Models\Reward;
use App\Models\RewardHistory;
use App\Models\User;
use App\Repositories\OrderRepository;
use App\Repositories\PointHistoryRepository;
use App\Repositories\RewardRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OrderService
{
    public function __construct(
        protected OrderRepository $orderRepository,
        protected RewardRepository $rewardRepository,
        protected UserRepository $userRepository,
        protected PointHistoryRepository $pointHistoryRepository,
    ) {}

    public function index($user_id = null, $status = null, $membership_code = null)
    {
        $orders = $this->orderRepository->index($user_id, $status, $membership_code);

        return $orders;
    }

    public function store($reward_id, $quantity)
    {
        try {
            DB::beginTransaction();

            [$reward, $user] = $this->lockRewardAndUser($reward_id, Auth::id());

            // Re-check stock/points sufficiency against the locked, up-to-date
            // rows: the FormRequest's CanBuyRewardRule already checked this,
            // but that check ran before we held any lock, so it could be
            // stale by the time two concurrent purchases reach here.
            if ($reward->quantity < $quantity) {
                throw new BusinessRuleException(__('messages.quantity_not_enough'));
            }

            // Status and audience can have changed since validation too.
            if (! Reward::availableTo($user)->whereKey($reward->id)->exists()) {
                throw new BusinessRuleException(__('messages.redeem_not_available'));
            }

            if ($user->points < $reward->points * $quantity) {
                throw new BusinessRuleException(__('messages.points_not_enough'));
            }

            $order = $this->orderRepository->store($reward, $quantity);
            $this->rewardRepository->redeemPoints($reward, $quantity);
            $this->userRepository->redeemPoints($order->points);

            PointHistory::addRecord($order);

            DB::commit();
            Cache::forget('layout.pending_orders');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        $this->dispatchEvent(new OrderCreated($order));

        return $order;
    }

    /**
     * An agent hands one reward to a member at the counter: points and stock
     * come off and the order is recorded as already received.
     */
    public function redeemAtCounter(User $member, int $rewardId, User $agent)
    {
        $order = DB::transaction(function () use ($member, $rewardId, $agent) {
            [$reward, $user] = $this->lockRewardAndUser($rewardId, $member->id);

            if (! Reward::availableTo($user)->whereKey($reward->id)->exists()) {
                throw new BusinessRuleException(__('messages.redeem_not_available'));
            }

            if ($user->points < $reward->points) {
                throw new BusinessRuleException(__('messages.points_not_enough'));
            }

            $order = $this->orderRepository->store($reward, 1, $user->id, $agent->id);
            $this->rewardRepository->redeemPoints($reward, 1);
            $this->userRepository->redeemPoints($order->points, $user);

            PointHistory::addRecord($order);

            return $order;
        });

        $this->dispatchEvent(new OrderReceived($order->load('user', 'servant', 'reward')));

        return $order;
    }

    protected function dispatchEvent(object $event): void
    {
        try {
            event($event);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Lock the reward and user rows for update so a stock/points check
     * followed by a deduction can never race against a concurrent purchase.
     * Always locked in this order (reward, then user) to avoid deadlocking
     * against any other code path that might lock both.
     *
     * @return array{0: Reward, 1: User}
     *
     * @throws \Exception
     */
    protected function lockRewardAndUser(int $rewardId, int $userId): array
    {
        $reward = Reward::where('id', $rewardId)->lockForUpdate()->first();
        $user = User::where('id', $userId)->lockForUpdate()->first();

        if (! $reward || ! $user) {
            throw new BusinessRuleException('Reward or user not found.');
        }

        return [$reward, $user];
    }

    public function received($id)
    {
        try {
            DB::beginTransaction();

            $order = $this->orderRepository->received($id);
            $order->load('servant');

            DB::commit();
            Cache::forget('layout.pending_orders');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        $this->dispatchEvent(new OrderReceived($order));

        return $order;
    }

    public function myOrders()
    {
        $orders = $this->orderRepository->myOrders();
        $count = method_exists($orders, 'total') ? $orders->total() : $orders->count();
        $total_points = $this->orderRepository->totalPoints();

        return compact('orders', 'count', 'total_points');
    }

    public function cancel($id)
    {
        try {
            DB::beginTransaction();

            $order = $this->orderRepository->cancel($id);
            $order->load('servant');
            $return = Returns::addRecord($order);

            [$reward] = $this->lockRewardAndUser($order->reward_id, $order->user_id);

            $this->rewardRepository->returnRewards($reward, $order->quantity);
            $this->userRepository->returnReward($order->points, $order->user_id);
            RewardHistory::addRecord($return, $return->quantity);
            PointHistory::addRecord($return);

            DB::commit();
            Cache::forget('layout.pending_orders');
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }

        $this->dispatchEvent(new OrderCancelled($order));

        return $order;
    }

    public function getPendingOrdersCount()
    {
        return $this->orderRepository->getPendingOrdersCount();
    }
}
