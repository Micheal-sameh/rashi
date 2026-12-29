<?php

namespace App\Rules;

use App\Repositories\SettingRepository;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Validator;

class SettingValidatorRule implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  \Closure(string): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $settingRepository = app(SettingRepository::class);

        if (! is_array($value)) {
            $fail(__('messages.bad_request'));

            return;
        }

        foreach ($value as $key => $settingValue) {
            $setting = is_numeric($key) ? $settingRepository->findById((int) $key) : null;
            if (! $setting) {
                $fail(__('messages.bad_request'));

                continue;
            }

            $rules = match ($setting->name) {
                'logo' => ['required', 'file', 'mimes:png,jpeg,jpg', 'extensions:png,jpeg,jpg', 'max:2048'],

                'android_version' => ['required', 'string', 'regex:/^\d+\.\d+\.\d+$/',
                    function ($attribute, $versionInput, $fail) use ($setting) {
                        $currentVersion = $setting->value;
                        if (version_compare($versionInput, $currentVersion, '<')) {
                            return $fail("The version must be newer than: $currentVersion.");
                        }
                    },
                ],
                'ios_version' => ['required', 'string', 'regex:/^\d+\.\d+\.\d+$/',
                    function ($attribute, $versionInput, $fail) use ($setting) {
                        $currentVersion = $setting->value;
                        if (version_compare($versionInput, $currentVersion, '<')) {
                            return $fail(__('messages.the_version_must_be_newer_than', ['version' => $currentVersion]));
                        }
                    },
                ],

                'card_qr' => ['required', 'in:0,1'],

                default => [],
            };

            // Only validate if there are rules
            if (! empty($rules)) {
                $validator = Validator::make(
                    ['value' => is_array($settingValue) ? ($settingValue['value'] ?? null) : null],
                    ['value' => $rules]
                );

                if ($validator->fails()) {
                    foreach ($validator->errors()->all() as $error) {
                        $fail(__('messages.setting_error', ['name' => $setting->name, 'error' => $error]));
                    }
                }
            }
        }
    }
}
