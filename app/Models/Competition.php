<?php

namespace App\Models;

use App\Enums\CompetitionStatus;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Competition extends Model implements HasMedia
{
    use Auditable, HasFactory, InteractsWithMedia;

    protected $fillable = [
        'name',
        'start_at',
        'end_at',
        'status',
    ];

    protected $casts = [
        'start_at' => 'datetime',
        'end_at' => 'datetime',
    ];

    protected $mediaAttributes = [
    ];

    /** @return BelongsToMany<Group, $this> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class, 'competition_groups')->withTimestamps();
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'competition_services')->withTimestamps();
    }

    /**
     * Competitions meant for someone in these groups or services: matching any
     * one of them is enough.
     */
    public function scopeOpenTo(Builder $query, iterable $groupIds, iterable $serviceIds): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereHas('groups', fn ($g) => $g->whereIn('groups.id', $groupIds))
            ->orWhereHas('services', fn ($s) => $s->whereIn('services.id', $serviceIds)));
    }

    /**
     * What this member takes part in. Someone in no group or service is not limited to any.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOpenToMember(Builder $query, ?User $member): Builder
    {
        $groupIds = $member?->groups()->pluck('groups.id') ?? collect();
        $serviceIds = $member?->services()->pluck('services.id') ?? collect();

        return $query->when($groupIds->isNotEmpty() || $serviceIds->isNotEmpty(), fn (Builder $q) => $q->openTo($groupIds, $serviceIds));
    }

    /**
     * Whose quizzes the member may read: theirs, once started and unless cancelled.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeReadableBy(Builder $query, ?User $member): Builder
    {
        return $query->openToMember($member)
            ->whereNotIn('status', [CompetitionStatus::PENDING, CompetitionStatus::CANCELLED]);
    }

    /** Everyone in any of the competition's groups or services. */
    public function audience(): Builder
    {
        $groupIds = $this->groups()->pluck('groups.id');
        $serviceIds = $this->services()->pluck('services.id');

        return User::query()->where(fn (Builder $q) => $q
            ->whereHas('groups', fn ($g) => $g->whereIn('groups.id', $groupIds))
            ->orWhereHas('services', fn ($s) => $s->whereIn('services.id', $serviceIds)));
    }

    /** @return HasMany<Quiz, $this> */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class);
    }

    /**
     * Scope for eager loading common API relationships
     */
    public function scopeWithApiRelations(Builder $query): Builder
    {
        return $query->with(['media']);
    }

    /**
     * Scope for eager loading full competition data with quizzes
     */
    public function scopeWithFullData(Builder $query): Builder
    {
        return $query->with([
            'groups',
            'quizzes.questions.answers',
            'quizzes.questions.userAnswers.user',
            'quizzes.questions.userAnswers.answer',
            'media',
        ]);
    }
}
