<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedValues;

class RewardStatus
{
    use HasTranslatedValues;

    public const ACTIVE = 1;

    public const FINISHED = 2;

    public const INACTIVE = 3;

    public const CANCELLED = 4;

    protected static function translations(): array
    {
        return [
            self::ACTIVE => [
                'en' => 'Active',
                'ar' => 'فعال',
            ],
            self::FINISHED => [
                'en' => 'Finished',
                'ar' => 'منتهي',
            ],
            self::INACTIVE => [
                'en' => 'Inactive',
                'ar' => 'غير فعال',
            ],
            self::CANCELLED => [
                'en' => 'Cancelled',
                'ar' => 'ملغي',
            ],
        ];
    }
}
