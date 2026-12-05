<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class QuizQuestion extends Model implements HasMedia
{
    use Auditable, HasFactory, InteractsWithMedia;

    protected $fillable = [
        'quiz_id',
        'question',
        'points',
    ];

    protected $mediaAttributes = [
        'question_image',
    ];

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

    public function answers()
    {
        return $this->hasMany(QuestionAnswer::class);
    }

    public function userAnswer()
    {
        return $this->hasOne(UserAnswer::class)->where('user_id', Auth::id());
    }

    public function userAnswers()
    {
        return $this->hasMany(UserAnswer::class);
    }
}
