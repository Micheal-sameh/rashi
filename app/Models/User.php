<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Events\UserPointsUpdated;
use App\Jobs\SyncGoogleWalletCard;
use App\Services\GoogleWalletService;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements HasMedia
{
    use Auditable, HasApiTokens, HasFactory, HasRoles, InteractsWithMedia, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'membership_code',
        'phone',
        'email_verified_at',
        'password',
    ];

    protected $mediaAttributes = [
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'card_code',
        'card_pin',
        'session_version',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    /** Signs the user out of every browser session, on its next request. */
    public function endSessions(): void
    {
        static::whereKey($this->id)->increment('session_version');
    }

    public function groups()
    {
        return $this->belongsToMany(Group::class, 'user_groups')->withTimestamps();
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'service_user')->withPivot('role')->withTimestamps();
    }

    public function stage()
    {
        return $this->belongsTo(Stage::class);
    }

    public function fcmTokens()
    {
        return $this->hasMany(FcmToken::class);
    }

    public function refreshTokens()
    {
        return $this->hasMany(RefreshToken::class);
    }

    public function notifications()
    {
        return $this->hasMany(UserNotification::class);
    }

    public function unreadNotifications()
    {
        return $this->notifications()->unread();
    }

    public function bonusPenaltiesCreated()
    {
        return $this->hasMany(BonusPenalty::class, 'created_by');
    }

    public function bonusPenaltiesApproved()
    {
        return $this->hasMany(BonusPenalty::class, 'approved_by');
    }

    public function userAnswers()
    {
        return $this->hasMany(UserAnswer::class);
    }

    /**
     * Users whose name or membership code starts with the term.
     */
    public function scopeNameOrCodeStartsWith(Builder $query, string $term): Builder
    {
        return $query->where(fn ($q) => $q->where('name', 'like', "{$term}%")
            ->orWhere('membership_code', 'like', "{$term}%"));
    }

    /** The dashboard's search box: any part of the name, membership code, phone or email. */
    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        return $query->where(fn ($q) => $q->where('name', 'like', $like)
            ->orWhere('membership_code', 'like', $like)
            ->orWhere('phone', 'like', $like)
            ->orWhere('email', 'like', $like));
    }

    /** Columns the users list and its export can be sorted by. */
    public const SORTABLE = ['name', 'score', 'points'];

    /**
     * The family code (e.g. E1C1F12) a membership code starts with, or null.
     *
     * Anchored at the start, unlike PointTransfer::extractFamilyCode(), which
     * matches the pattern anywhere in the code.
     */
    public static function familyCodeFrom(?string $membershipCode): ?string
    {
        if ($membershipCode !== null && preg_match('/^(E\d+C\d+F\d+)/', $membershipCode, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /** Roles that may sign in to the dashboard. A reward agent only reaches the redeem page. */
    public const PANEL_ROLES = ['admin', 'reward_agent'];

    /** Where this user lands in the dashboard, or null if they have no access to it. */
    public function panelHome(): ?string
    {
        return match (true) {
            $this->hasRole('admin') => route('competitions.index'),
            $this->hasRole('reward_agent') => route('redeem.show'),
            default => null,
        };
    }

    /**
     * Retires the card: a copy of the old code stops working, and the next use
     * of cardCode() issues a new one. The member has to save the card again.
     */
    public function revokeCard(): void
    {
        $old = $this->card_code;

        if (! $old) {
            return;
        }

        $this->forceFill(['card_code' => null])->save();
        AppleWalletRegistration::where('user_id', $this->id)->delete();

        $google = app(GoogleWalletService::class);
        if ($google->isConfigured()) {
            rescue(fn () => $google->deactivate($old));
        }
    }

    /**
     * Random code that identifies this member on their card. The card QR codes
     * hold it alone, so they show no database id and open no web page.
     */
    public function cardCode(): string
    {
        // Read from the raw attributes: the column is not loaded on a just-created model.
        if (empty($this->attributes['card_code'])) {
            // Only fills an empty column, so two requests at once end up with the same code.
            static::whereKey($this->id)->whereNull('card_code')->toBase()->update(['card_code' => Str::random(32)]);
            $this->attributes['card_code'] = static::whereKey($this->id)->value('card_code');
            $this->syncOriginalAttribute('card_code');
        }

        return $this->attributes['card_code'];
    }

    /**
     * The picture as the API sends it: a path on this site, or '' for none. The
     * mobile app puts the site's address in front of it, so a full URL breaks.
     */
    public function profileImagePath(): string
    {
        return (string) parse_url($this->getFirstMediaUrl('profile_images'), PHP_URL_PATH);
    }

    /** Every balance change goes through the model, so this covers them all. */
    protected static function booted(): void
    {
        static::updated(function (User $user) {
            if ($user->wasChanged(['points', 'score'])) {
                Cache::forget('auth_user_'.$user->id);
                UserPointsUpdated::dispatch($user->id);
            }

            // The saved wallet card shows طايو. After commit: a rolled back change must not reach it.
            if ($user->wasChanged('points') && app(GoogleWalletService::class)->isConfigured()) {
                SyncGoogleWalletCard::dispatch($user->id)->afterCommit();
            }
        });
    }
}
