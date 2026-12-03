<?php

namespace App\Models;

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
