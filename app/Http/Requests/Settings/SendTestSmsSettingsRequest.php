<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

/**
 * SendTestSmsSettingsRequest
 *
 * Validates recipient information for Twilio test SMS requests.
 *
 * Responsibilities:
 * - Require a recipient phone number.
 * - Validate permitted phone number characters.
 * - Enforce minimum and maximum phone number lengths.
 *
 * Authorization:
 * - Requires an authenticated user.
 */
class SendTestSmsSettingsRequest extends FormRequest
{
    /**
     * Determine whether the request is authorized.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get validation rules.
     */
    public function rules(): array
    {
        return [
            'phone' => [
                'required',
                'string',
                'regex:/^[0-9\s\-+()]*$/',
                'min:4',
                'max:20',
            ],
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        return [
            'phone.required' =>
                __('Please provide a recipient phone number.'),

            'phone.string' =>
                __('The recipient phone number must be a valid string.'),

            'phone.regex' =>
                __('The recipient phone number contains invalid characters.'),

            'phone.min' =>
                __('The recipient phone number must contain at least 4 characters.'),

            'phone.max' =>
                __('The recipient phone number cannot exceed 20 characters.'),
        ];
    }

    /**
     * Get custom validation attribute names.
     */
    public function attributes(): array
    {
        return [
            'phone' => __('recipient phone number'),
        ];
    }
}
