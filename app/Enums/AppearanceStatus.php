<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedValues;

class AppearanceStatus
{
    use HasTranslatedValues;

    public const HIDDEN = 0;

    public const APPEAR = 1;

    protected static function translations(): array
    {
        return [
            self::HIDDEN => [
                'en' => 'Hidden',
                'ar' => 'مخفي',
            ],
            self::APPEAR => [
                'en' => 'Appear',
                'ar' => 'ظاهر',
            ],
        ];
    }
}
