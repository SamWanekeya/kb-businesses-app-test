<?php

namespace App\Http\Requests\Settings;

use App\Models\NotificationTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

/**
 * UpdateTwilioNotificationsSettingsRequest
 *
 * Validates Twilio integration configuration and notification
 * preference updates.
 *
 * Responsibilities:
 * - Validate Twilio Account SID.
 * - Validate Twilio authentication token.
 * - Validate the Twilio sender identifier.
 * - Dynamically validate available notification preferences.
 *
 * Authorization:
 * - Requires an authenticated user.
 *
 * Architectural Notes:
 * - Notification rules are generated from existing database templates.
 * - Only explicitly submitted notification preferences are updated.
 * - Missing preferences are not required.
 */
class UpdateTwilioNotificationsSettingsRequest extends FormRequest
{
    /**
     * Cached Twilio notification templates.
     */
    private ?Collection $availableTemplates = null;

    /**
     * Determine whether the request is authorized.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Retrieve available Twilio notification templates.
     */
    private function availableTemplates(): Collection
    {
        return $this->availableTemplates ??= NotificationTemplate::query()
            ->where('type', 'twilio')
            ->get(['id', 'name']);
    }

    /**
     * Get validation rules.
     */
    public function rules(): array
    {
        $rules = [
            'twilio_sid' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'twilio_token' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'twilio_from' => [
                'sometimes',
                'nullable',
                'string',
            ],
        ];

        foreach ($this->availableTemplates() as $template) {
            $rules[$template->name] = [
                'sometimes',
                'boolean',
            ];
        }

        return $rules;
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        $messages = [
            'twilio_sid.string' =>
                __('Twilio Account SID must be a valid string.'),

            'twilio_token.string' =>
                __('Twilio authentication token must be a valid string.'),

            'twilio_from.string' =>
                __('Twilio sender identifier must be a valid string.'),
        ];

        foreach ($this->availableTemplates() as $template) {
            $messages["{$template->name}.boolean"] = __(
                'The :attribute notification preference must be true or false.'
            );
        }

        return $messages;
    }

    /**
     * Get custom validation attribute names.
     */
    public function attributes(): array
    {
        $attributes = [
            'twilio_sid' => __('Twilio Account SID'),
            'twilio_token' => __('Twilio authentication token'),
            'twilio_from' => __('Twilio sender'),
        ];

        foreach ($this->availableTemplates() as $template) {
            $attributes[$template->name] = __($template->name);
        }

        return $attributes;
    }
}
