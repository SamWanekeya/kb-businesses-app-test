<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates currency display and formatting settings.
 *
 * Responsibilities:
 * - Validate supported currency codes and formatting options.
 * - Provide consistent, user-friendly validation messages.
 *
 * Authorization:
 * - Relies on the application's existing settings access-control
 *   middleware or policy.
 */
class UpdateCurrencySettingsRequest extends FormRequest
{
    /**
     * Determine whether the current user may update currency settings.
     *
     * Keep this aligned with the existing route authorization.
     * Replace with a policy or Gate check if the route does not
     * already enforce the required permission.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Define the accepted currency settings.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'decimal_format' => [
                'required',
                'integer',
                Rule::in([0, 1, 2, 3, 4, 5]),
            ],

            'default_currency' => [
                'required',
                'string',
                Rule::exists('currencies', 'code'),
            ],

            'decimal_separator' => [
                'required',
                'string',
                Rule::in(['.', ',']),
            ],

            'thousands_separator' => [
                'required',
                'string',
                Rule::in(['.', ',']),
            ],

            'float_number' => [
                'required',
                'boolean',
            ],

            'currency_symbol_space' => [
                'required',
                'boolean',
            ],

            'currency_symbol_position' => [
                'required',
                'string',
                Rule::in(['before', 'after']),
            ],
        ];
    }

    /**
     * Provide explicit validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'decimal_format.required' => 'Please select the number of decimal places.',
            'decimal_format.integer' => 'The decimal format must be a whole number.',
            'decimal_format.in' => 'The decimal format must be between 0 and 5.',

            'default_currency.required' => 'Please select a default currency.',
            'default_currency.string' => 'The currency code must be valid text.',
            'default_currency.exists' => 'The selected currency is not supported.',

            'decimal_separator.required' => 'Please select a decimal separator.',
            'decimal_separator.string' => 'The decimal separator must be valid text.',
            'decimal_separator.in' => 'The decimal separator must be a period or comma.',

            'thousands_separator.required' => 'Please select a thousands separator.',
            'thousands_separator.string' => 'The thousands separator must be valid text.',
            'thousands_separator.in' => 'The thousands separator must be a period or comma.',

            'float_number.required' => 'Please specify whether floating-point formatting is enabled.',
            'float_number.boolean' => 'The floating-point setting must be enabled or disabled.',

            'currency_symbol_space.required' => 'Please specify whether a space should follow the currency symbol.',
            'currency_symbol_space.boolean' => 'The currency symbol spacing setting must be enabled or disabled.',

            'currency_symbol_position.required' => 'Please select the currency symbol position.',
            'currency_symbol_position.string' => 'The currency symbol position must be valid text.',
            'currency_symbol_position.in' => 'The currency symbol must appear before or after the amount.',
        ];
    }

    /**
     * Provide readable attribute names for framework-generated messages.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'decimal_format' => 'decimal format',
            'default_currency' => 'default currency',
            'decimal_separator' => 'decimal separator',
            'thousands_separator' => 'thousands separator',
            'float_number' => 'floating-point formatting',
            'currency_symbol_space' => 'currency symbol spacing',
            'currency_symbol_position' => 'currency symbol position',
        ];
    }
}
