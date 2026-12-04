<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateSalesOrderTemplateSettingsRequest extends FormRequest
{
    /**
     * Determine whether the user is authorized to update sales order settings.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasRole('organization')
            && $user->can('manage-sales-order-settings');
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
     * Get the validation rules for the sales order template settings.
     *
     * @return array<string, array<mixed>|string|ValidationRule>
     */
    public function rules(): array
    {
        return [
            'sales_order_template' => ['required', 'string'],
            'sales_order_color' => ['required', 'string', 'max:10'],
            'sales_order_qr_enabled' => ['sometimes', 'boolean'],
            'sales_order_logo_id' => ['nullable', 'exists:media,id'],
        ];
    }
}
