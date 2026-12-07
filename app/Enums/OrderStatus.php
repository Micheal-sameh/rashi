<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedValues;

class OrderStatus
{
    use HasTranslatedValues;

    public const PENDING = 1;

    public const COMPLETED = 2;

    public const CANCELLED = 3;

    protected static function translations(): array
    {
        return [
            self::COMPLETED => [
                'en' => 'Completed',
                'ar' => 'مكتمل',
            ],
            self::PENDING => [
                'en' => ' Pending',
                'ar' => 'قيد الانتظار',
            ],
            self::CANCELLED => [
                'en' => 'Cancelled',
                'ar' => 'ملغى',
            ],
        ];
    }
}
