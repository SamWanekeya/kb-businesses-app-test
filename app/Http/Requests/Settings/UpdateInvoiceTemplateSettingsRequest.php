<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateInvoiceTemplateSettingsRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to update invoice settings.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasRole('organization')
            && $user->can('manage-invoice-settings');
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
                'error' => __('Permission denied'),
            ], 403)
        );
    }

    /**
     * Get the validation rules for the invoice template settings.
     *
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        return [
            'invoice_template' => ['required', 'string'],
            'invoice_color' => ['required', 'string', 'max:10'],
            'invoice_qr_enabled' => ['sometimes', 'boolean'],
            'invoice_logo_id' => ['nullable', 'exists:media,id'],
        ];
    }
}
