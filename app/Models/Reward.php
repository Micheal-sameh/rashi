<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Reward extends Model implements HasMedia
{
    use Auditable, HasFactory, InteractsWithMedia;

    protected $fillable = [
        'name',
        'quantity',
        'status',
        'points',
        'group_id',
        'service_id',
    ];

    protected $mediaAttributes = [
    ];

    public function group()
    {
        return $this->belongsTo(Group::class);
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /** Rewards for someone in these groups or services: matching either is enough. */
    public function scopeForMember($query, iterable $groupIds, iterable $serviceIds)
    {
        return $query->where(fn ($q) => $q
            ->whereIn('group_id', $groupIds)
            ->orWhereIn('service_id', $serviceIds));
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function histories()
    {
        return $this->hasMany(RewardHistory::class);
    }
}
