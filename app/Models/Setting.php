<?php

namespace App\Models;

use App\Jobs\SyncGoogleWalletCard;
use App\Services\GoogleWalletService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;

class Setting extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;

    protected $fillable = [
        'name',
        'type',
        'value',
    ];

    protected $mediaAttributes = [
        'image',
    ];

    /** Saved cards are held by Google, so switching the QR code has to be sent to each of them. */
    protected static function booted(): void
    {
        static::updated(function (Setting $setting) {
            if ($setting->name === 'card_qr' && $setting->wasChanged('value') && app(GoogleWalletService::class)->isConfigured()) {
                foreach (User::whereNotNull('card_code')->select('id')->lazyById() as $user) {
                    SyncGoogleWalletCard::dispatch($user->id)->afterCommit();
                }
            }
        });
    }

    /** Whether the cards show their QR code. Only an explicit "0" hides it. */
    public static function cardQrVisible(): bool
    {
        return static::where('name', 'card_qr')->value('value') !== '0';
    }

    /**
     * URL of the uploaded app logo ('' when none). Cached; SettingController clears the key on update.
     */
    public static function logoUrl(): string
    {
        return Cache::remember('app_logo_url', 3600, function () {
            return (string) static::where('name', 'logo')->first()?->getFirstMediaUrl('app_logo');
        });
    }
}
