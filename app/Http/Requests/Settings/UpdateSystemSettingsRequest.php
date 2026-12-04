<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates system settings submitted through the settings interface.
 *
 * Validation is limited to supported configuration values. Authorization
 * should follow the application's existing settings permission model.
 */
class UpdateSystemSettingsRequest extends FormRequest
{
    /**
     * Determine whether the current user may update system settings.
     *
     * The route's existing authentication and authorization middleware
     * remains responsible for access control.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Define the validation rules for system settings.
     *
     * The IP restriction setting is optional to preserve the original
     * `sometimes` behavior. When supplied, it accepts only 1 or 0.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'default_language' => [
                'required',
                'string',
                Rule::in(config('system-languages.supported_languages', [])),
            ],

            'date_format' => [
                'required',
                'string',
                Rule::in(array_keys((array) config('date-format', []))),
            ],

            'time_format' => [
                'required',
                'string',
                Rule::in(array_keys((array) config('time-format', []))),
            ],

            'calendar_start_day' => [
                'string',
                Rule::in(['sunday', 'monday']),
            ],

            'default_timezone' => [
                'required',
                'string',
                Rule::in(array_keys((array) config('time-zones', []))),
            ],
        ];
    }

    /**
     * Provide explicit, user-friendly validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'default_language.required' => 'Please select a default language.',
            'default_language.string' => 'The default language must be a valid text value.',
            'default_language.in' => 'The selected language is not supported.',

            'date_format.required' => 'Please select a date format.',
            'date_format.string' => 'The date format must be a valid text value.',
            'date_format.in' => 'The selected date format is not supported.',

            'time_format.required' => 'Please select a time format.',
            'time_format.string' => 'The time format must be a valid text value.',
            'time_format.in' => 'The selected time format is not supported.',

            'calendar_start_day.string' => 'The calendar start day must be a valid text value.',
            'calendar_start_day.in' => 'The calendar start day must be Sunday or Monday.',

            'default_timezone.required' => 'Please select a default timezone.',
            'default_timezone.string' => 'The default timezone must be a valid text value.',
            'default_timezone.in' => 'The selected timezone is not supported.',

        ];
    }

    /**
     * Define readable attribute names for framework-generated messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'default_language' => 'default language',
            'date_format' => 'date format',
            'time_format' => 'time format',
            'calendar_start_day' => 'calendar start day',
            'default_timezone' => 'default timezone',
        ];
    }
}
