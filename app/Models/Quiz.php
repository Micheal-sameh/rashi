<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Facades\Auth;

class Quiz extends Model
{
    use Auditable, HasFactory;

    protected $fillable = [
        'name',
        'date',
        'competition_id',
        'help',
    ];

    /** @return BelongsTo<Competition, $this> */
    public function competition(): BelongsTo
    {
        return $this->belongsTo(Competition::class);
    }

    /**
     * Quizzes whose questions the member may see: not before their day.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeReadableBy(Builder $query, ?User $member): Builder
    {
        return $query->whereDate('date', '<=', today())
            ->whereIn('competition_id', Competition::query()->readableBy($member)->select('id'));
    }

    /** @return MorphMany<PointHistory, $this> */
    public function pointHistories(): MorphMany
    {
        return $this->morphMany(PointHistory::class, 'subject');
    }

    /** @return MorphMany<PointHistory, $this> */
    public function isSolved(): MorphMany
    {
        return $this->pointHistories()->where('user_id', Auth::id());
    }

    /** @return HasMany<QuizQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class);
    }

    /**
     * Scope for eager loading full quiz data with all relationships
     */
    public function scopeWithFullData(Builder $query): Builder
    {
        return $query->with([
            'competition',
            'questions.answers',
            'questions.userAnswers.user',
            'questions.userAnswers.answer',
        ]);
    }
}
