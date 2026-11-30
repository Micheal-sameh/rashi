<?php

namespace App\Models;

use App\Enums\BonusPenaltyType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class PointHistory extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'amount',
        'points',
        'score',
        'subject_id',
        'subject_type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function subject()
    {
        return $this->morphTo();
    }

    /**
     * Record a ledger row. Must be called after the user's balance has been
     * changed so the snapshot reflects the true post-change balance.
     */
    public static function addRecord($data)
    {
        $userId = null;
        if ($data instanceof Collection && $data['subject'] instanceof Quiz) {
            $type = get_class($data['subject']);
            $subject_id = $data['subject']->id;
            $points = $data['score'];
            $score = $data['score'];
            $userId = Auth::id();
        } elseif ($data instanceof BonusPenalty) {
            $type = get_class($data);
            $subject_id = $data->id;
            $points = ($data->type == BonusPenaltyType::BONUS || $data->type == BonusPenaltyType::WELCOME_BONUS) ? $data->points : -1 * $data->points; // bonus positive, penalty negative
            $score = 0;
            $userId = $data->user_id;
        } else {
            $type = get_class($data);
            $subject_id = $data->id;
            $points = ($data instanceof Order) ? -1 * $data->points : $data->points;
            $score = 0;
            $userId = $data instanceof Returns
                ? Order::whereKey($data->order_id)->value('user_id')
                : $data->user_id;
        }

        $user = User::findOrFail($userId ?? Auth::id());
        PointHistory::create([
            'user_id' => $user->id,
            'amount' => abs($points),
            'points' => $user->points,
            'score' => $user->score,
            'subject_id' => $subject_id,
            'subject_type' => $type,
        ]);
    }

    public function getTypeAttribute()
    {
        return match ($this->subject_type) {
            BonusPenalty::class => in_array($this->subject->type, [BonusPenaltyType::BONUS, BonusPenaltyType::WELCOME_BONUS]) ? 'Bonus' : 'Penalty',
            Order::class => 'Redeem',
            Quiz::class => 'Quiz',
            Returns::class => 'Return',
            PointTransfer::class => $this->user_id == $this->subject->sender_id ? 'Transfer Out' : 'Transfer In',
            default => 'debit',
        };
    }
}
