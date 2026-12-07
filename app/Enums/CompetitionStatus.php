<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedValues;

class CompetitionStatus
{
    use HasTranslatedValues;

    public const PENDING = 1;

    public const ACTIVE = 2;

    public const FINISHED = 3;

    public const CANCELLED = 4;

    protected static function translations(): array
    {
        return [
            self::PENDING => [
                'en' => 'Pending',
                'ar' => 'قريبا',
            ],
            self::ACTIVE => [
                'en' => 'Active',
                'ar' => 'فعال',
            ],
            self::FINISHED => [
                'en' => 'Finished',
                'ar' => 'منتهي',
            ],
            self::CANCELLED => [
                'en' => 'Cancelled',
                'ar' => 'ملغى',
            ],
        ];
    }
}
