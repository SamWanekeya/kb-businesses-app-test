<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Validates organization branding and contact settings.
 *
 * Responsibilities:
 * - Validate supported brand settings and uploaded asset formats.
 * - Prevent duplicate organization contact values.
 * - Provide user-friendly validation errors for the settings interface.
 *
 * Authorization:
 * - The route's existing authentication and authorization middleware
 *   must restrict access to users permitted to update brand settings.
 */
class UpdateBrandSettingsRequest extends FormRequest
{
    /**
     * Determine whether the request may be processed.
     *
     * Keep authorization aligned with the existing route middleware.
     * Replace this with a Gate or Policy check if the route does not
     * already enforce the application's settings permissions.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Define the accepted brand settings.
     *
     * @return array<string, array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = $this->user()?->getAuthIdentifier();

        $phoneSettingId = $this->settingId(
            'organization_phone_number',
            $userId,
        );

        $emailSettingId = $this->settingId(
            'organization_email',
            $userId,
        );

        return [
            'settings' => [
                'required',
                'array:organization_name,organization_phone_number,organization_email,organization_tax_id_pin_number,organization_physical_address,logo_dark,logo_light,favicon,theme_mode',
            ],

            'settings.organization_name' => [
                'required',
                'string',
                'max:255',
            ],

            'settings.organization_phone_number' => [
                'nullable',
                'string',
                'regex:/^[0-9\s\-+()]*$/',
                'min:4',
                'max:20',
                Rule::unique('settings', 'value')
                    ->where('key', 'organization_phone_number')
                    ->ignore($phoneSettingId),
            ],

            'settings.organization_email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('settings', 'value')
                    ->where('key', 'organization_email')
                    ->ignore($emailSettingId),
            ],

            'settings.organization_tax_id_pin_number' => [
                'nullable',
                'string',
                'max:20',
            ],

            'settings.organization_physical_address' => [
                'nullable',
                'string',
                'max:500',
            ],

            'settings.logo_dark' => [
                'nullable',
                'file',
                'mimes:jpg,png,jpeg',
                'max:2048',
            ],

            'settings.logo_light' => [
                'nullable',
                'file',
                'mimes:jpg,png,jpeg',
                'max:2048',
            ],

            'settings.favicon' => [
                'nullable',
                'file',
                'mimes:jpg,png,jpeg',
                'max:2048',
            ],

            'settings.theme_mode' => [
                'required',
                'string',
                Rule::in(['light', 'dark', 'system']),
            ],
        ];
    }

    /**
     * Retrieve the existing setting row for a specific key and owner.
     *
     * @param string $key The setting key.
     * @param int|string|null $userId The authenticated user's identifier.
     */
    private function settingId(
        string          $key,
        int|string|null $userId,
    ): int|string|null {
        if ($userId === null) {
            return null;
        }

        return DB::table('settings')
            ->where('user_id', $userId)
            ->where('key', $key)
            ->value('id');
    }

    /**
     * Provide custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'settings.required' => 'Please provide your brand settings.',
            'settings.array' => 'The brand settings must be submitted in a valid format.',

            'settings.organization_name.required' => 'Please enter your organization name.',
            'settings.organization_name.string' => 'The organization name must be valid text.',
            'settings.organization_name.max' => 'The organization name cannot exceed 255 characters.',

            'settings.organization_phone_number.regex' => 'The organization phone number contains unsupported characters.',
            'settings.organization_phone_number.min' => 'The organization phone number must contain at least 4 characters.',
            'settings.organization_phone_number.max' => 'The organization phone number cannot exceed 20 characters.',
            'settings.organization_phone_number.unique' => 'This organization phone number is already in use.',

            'settings.organization_email.email' => 'Please enter a valid organization email address.',
            'settings.organization_email.max' => 'The email address cannot exceed 255 characters.',
            'settings.organization_email.unique' => 'This organization email address you’ve provided is already in use.',

            'settings.organization_tax_id_pin_number.string' => 'The tax identification number must be valid text.',
            'settings.organization_tax_id_pin_number.max' => 'The tax identification number cannot exceed 20 characters.',

            'settings.organization_physical_address.string' => 'The physical address must be valid text.',
            'settings.organization_physical_address.max' => 'The physical address cannot exceed 500 characters.',

            'settings.logo_dark.file' => 'Please upload a valid dark logo file.',
            'settings.logo_dark.mimes' => 'The dark logo must be a JPG or PNG image.',
            'settings.logo_dark.max' => 'The dark logo cannot exceed 2 MB.',

            'settings.logo_light.file' => 'Please upload a valid light logo file.',
            'settings.logo_light.mimes' => 'The light logo must be a JPG or PNG image.',
            'settings.logo_light.max' => 'The light logo cannot exceed 2 MB.',

            'settings.favicon.file' => 'Please upload a valid favicon file.',
            'settings.favicon.mimes' => 'The favicon must be a JPG or PNG image.',
            'settings.favicon.max' => 'The favicon cannot exceed 2 MB.',

            'settings.theme_mode.required' => 'Please select a theme mode.',
            'settings.theme_mode.string' => 'The theme mode must be valid text.',
            'settings.theme_mode.in' => 'The selected theme mode is not supported.',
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
            'settings.organization_name' => 'organization name',
            'settings.organization_phone_number' => 'organization phone number',
            'settings.organization_email' => 'organization email',
            'settings.organization_tax_id_pin_number' => 'tax identification number',
            'settings.organization_physical_address' => 'physical address',
            'settings.logo_dark' => 'dark logo',
            'settings.logo_light' => 'light logo',
            'settings.favicon' => 'favicon',
            'settings.theme_mode' => 'theme mode',
        ];
    }
}
