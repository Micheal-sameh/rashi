<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\RedeemRewardRequest;
use App\Models\Reward;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Where a scanned member card leads: an agent picks the reward to hand over.
 * The member is only ever identified by the code on their card.
 */
class RedeemController extends Controller
{
    public function __construct(protected OrderService $orderService) {}

    public function show(Request $request)
    {
        $card = (string) $request->string('card');
        $member = $this->memberByCard($card);
        $rewards = $member
            ? Reward::availableTo($member)->with('media')->orderBy('points')->get()
            : collect();

        return view('redeem.index', compact('card', 'member', 'rewards'));
    }

    public function store(RedeemRewardRequest $request)
    {
        $data = $request->validated();
        $member = $this->memberByCard($data['card']);
        $back = redirect()->route('redeem.show', ['card' => $data['card']]);

        if (! $member) {
            return $back;
        }

        // One form, one redemption: going back and sending it again must not charge twice.
        $key = 'redeem:'.$data['request_id'];
        if (! Cache::add($key, true, now()->addDay())) {
            return $back->with('error', __('messages.redeem_already_done'));
        }

        try {
            $order = $this->orderService->redeemAtCounter($member, (int) $data['reward_id'], $request->user());
        } catch (\Throwable $e) {
            // Nothing was taken, so the same form may be tried again.
            Cache::forget($key);

            if (! $e instanceof BusinessRuleException) {
                throw $e;
            }

            return $back->with('error', $e->getMessage());
        }

        return $back->with('success', __('messages.redeem_done', [
            'reward' => $order->reward->name,
            'name' => $member->name,
            'points' => number_format($order->points),
        ]));
    }

    private function memberByCard(string $card): ?User
    {
        return $card === '' ? null : User::where('card_code', $card)->first();
    }
}
