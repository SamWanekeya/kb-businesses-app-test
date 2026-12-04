<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates Google Calendar integration settings.
 *
 * Responsibilities:
 * - Validate the integration enabled state.
 * - Validate the Google Calendar identifier.
 * - Validate uploaded service account credentials.
 * - Provide consistent validation messages.
 *
 * Authorization:
 * - Requires an authenticated user.
 * - Integration-management permissions should additionally
 *   be enforced through the application's authorization policy.
 */
class UpdateGoogleCalendarSettingsRequest extends FormRequest
{
    /**
     * Determine whether the authenticated user can update
     * Google Calendar integration settings.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules.
     *
     * The calendar ID is mandatory whenever the integration
     * is enabled, including when the submitted value is true.
     */
    public function rules(): array
    {
        return [
            'is_google_calendar_enabled' => [
                'sometimes',
                'boolean',
            ],

            'google_calendar_id' => [
                Rule::requiredIf(
                    fn (): bool => $this->boolean('is_google_calendar_enabled')
                ),
                'nullable',
                'string',
                'max:255',
            ],

            'google_calendar_json' => [
                'nullable',
                'file',
                'mimes:json',
                'max:2048',
            ],
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'is_google_calendar_enabled.boolean' =>
                __('Google Calendar enabled must be true or false.'),

            'google_calendar_id.required' =>
                __('Google Calendar ID is required when the integration is enabled.'),

            'google_calendar_id.string' =>
                __('Google Calendar ID must be a valid string.'),

            'google_calendar_id.max' =>
                __('Google Calendar ID cannot exceed 255 characters.'),

            'google_calendar_json.file' =>
                __('The Google Calendar credentials must be a valid uploaded file.'),

            'google_calendar_json.mimes' =>
                __('The Google Calendar credentials must be a JSON file.'),

            'google_calendar_json.max' =>
                __('The Google Calendar credentials file cannot exceed 2 MB.'),
        ];
    }

    /**
     * Get custom attribute names.
     */
    public function attributes(): array
    {
        return [
            'is_google_calendar_enabled' => __('Google Calendar integration'),
            'google_calendar_id' => __('Google Calendar ID'),
            'google_calendar_json' => __('Service account credentials'),
        ];
    }
}
