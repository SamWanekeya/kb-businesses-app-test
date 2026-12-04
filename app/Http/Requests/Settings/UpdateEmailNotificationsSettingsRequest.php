<?php

namespace App\Http\Requests\Settings;

use App\Models\EmailTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;

/**
 * UpdateEmailNotificationsSettingsRequest
 *
 * Validates user email notification preference updates.
 *
 * Responsibilities:
 * - Retrieve available email notification templates.
 * - Generate validation rules dynamically.
 * - Validate submitted notification preferences.
 * - Provide custom validation messages.
 *
 * Architectural Notes:
 * - Only existing email template names are accepted as preference fields.
 * - Unsubmitted preferences are not required.
 * - Validation rules are generated from database records.
 *
 * Authorization:
 * - Requires an authenticated user.
 */
class UpdateEmailNotificationsSettingsRequest extends FormRequest
{
    /**
     * Cached available email templates.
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
     * Retrieve available email notification templates.
     */
    private function availableTemplates(): Collection
    {
        return $this->availableTemplates ??= EmailTemplate::query()
            ->get(['id', 'name']);
    }

    /**
     * Get dynamically generated validation rules.
     *
     * Each available email template name becomes an optional
     * boolean request field.
     */
    public function rules(): array
    {
        $rules = [];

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
        $messages = [];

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
        $attributes = [];

        foreach ($this->availableTemplates() as $template) {
            $attributes[$template->name] = __($template->name);
        }

        return $attributes;
    }
}
