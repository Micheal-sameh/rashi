<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedValues;

class BonusPenaltyStatus
{
    use HasTranslatedValues;

    public const PENDING_APPROVAL = 1;

    public const APPLIED = 2;

    public const REJECTED = 3;

    protected static function translations(): array
    {
        return [
            self::PENDING_APPROVAL => [
                'en' => 'Pending Approval',
                'ar' => 'في انتظار الموافقة',
            ],
            self::APPLIED => [
                'en' => 'Applied',
                'ar' => 'تم التطبيق',
            ],
            self::REJECTED => [
                'en' => 'Rejected',
                'ar' => 'مرفوض',
            ],
        ];
    }
}
