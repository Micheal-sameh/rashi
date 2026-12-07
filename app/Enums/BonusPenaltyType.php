<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedValues;

class BonusPenaltyType
{
    use HasTranslatedValues;

    public const BONUS = 1;

    public const PENALTY = 2;

    public const WELCOME_BONUS = 3;

    protected static function translations(): array
    {
        return [
            self::BONUS => [
                'en' => 'Bonus',
                'ar' => 'مكافأة',
            ],
            self::WELCOME_BONUS => [
                'en' => 'Welcome Bonus',
                'ar' => 'مكافأة ترحيبية',
            ],
            self::PENALTY => [
                'en' => 'Penalty',
                'ar' => 'عقوبة',
            ],
        ];
    }
}
