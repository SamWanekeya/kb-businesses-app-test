<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateQuoteTemplateSettingsRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to update quote settings.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasRole('organization')
            && $user->can('manage-quotes-settings');
    }

    /**
     * Handle failed authorization using the existing JSON response format.
     *
     * @throws HttpResponseException
     */
    protected function failedAuthorization(): void
    {
        throw new HttpResponseException(
            response()->json([
                'error' => __('Permission denied.'),
            ], 403)
        );
    }

    /**
     * Get the validation rules for the quote template settings.
     *
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        return [
            'quote_template' => ['required', 'string'],
            'quote_color' => ['required', 'string', 'max:10'],
            'quote_qr_enabled' => ['sometimes', 'boolean'],
            'quote_logo_id' => ['nullable', 'exists:media,id'],
        ];
    }
}
