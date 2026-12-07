<?php

namespace App\Enums\Concerns;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Shared helpers for the integer-constant "enum" classes that carry
 * an en/ar label per value.
 */
trait HasTranslatedValues
{
    /**
     * Labels per value: [value => ['en' => ..., 'ar' => ...]].
     *
     * @return array<int, array{en: string, ar: string}>
     */
    abstract protected static function translations(): array;

    /**
     * @return list<array{name: string, value: int}>
     */
    public static function options(): array
    {
        $locale = self::currentLocale();

        return array_map(
            fn ($value) => [
                'name' => static::translations()[$value][$locale],
                'value' => $value,
            ],
            array_keys(static::translations())
        );
    }

    public static function getStringValue(int $value): string
    {
        $translations = static::translations();

        if (! isset($translations[$value])) {
            $label = Str::snake(class_basename(static::class), ' ');

            throw new InvalidArgumentException("Invalid {$label} value: {$value}");
        }

        return $translations[$value][self::currentLocale()];
    }

    /**
     * @return list<int>
     */
    public static function getValues(): array
    {
        return array_keys(static::translations());
    }

    private static function currentLocale(): string
    {
        return App::isLocale('ar') ? 'ar' : 'en';
    }
}
