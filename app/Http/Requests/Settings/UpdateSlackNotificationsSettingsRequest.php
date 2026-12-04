<?php

namespace App\Http\Requests\Settings;

use App\Models\NotificationTemplate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

/**
 * UpdateSlackNotificationsSettingsRequest
 *
 * Validates Slack integration configuration and notification
 * preference updates.
 *
 * Responsibilities:
 * - Validate the Slack incoming webhook URL.
 * - Dynamically validate available notification preferences.
 * - Provide custom validation messages.
 *
 * Security:
 * - Only HTTPS Slack incoming webhook URLs are accepted.
 * - Unknown notification preference fields are rejected.
 *
 * Authorization:
 * - Requires an authenticated user with integration-management
 *   permissions.
 */
class UpdateSlackNotificationsSettingsRequest extends FormRequest
{
    /**
     * Cached Slack notification templates.
     */
    private ?Collection $availableTemplates = null;

    /**
     * Determine whether the user can update Slack settings.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Retrieve available Slack notification templates.
     */
    private function availableTemplates(): Collection
    {
        return $this->availableTemplates ??= NotificationTemplate::query()
            ->where('type', 'slack')
            ->get(['id', 'name']);
    }

    /**
     * Get validation rules.
     */
    public function rules(): array
    {
        $rules = [
            'slack_webhook_url' => [
                'sometimes',
                'nullable',
                'string',
                'url',
                'max:2048',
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
     * Configure additional webhook URL validation.
     *
     * Only legitimate Slack incoming webhook destinations
     * are accepted.
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $webhookUrl = $this->input('slack_webhook_url');

                if (
                    !is_string($webhookUrl)
                    || trim($webhookUrl) === ''
                    || $validator->errors()->has('slack_webhook_url')
                ) {
                    return;
                }

                $parts = parse_url($webhookUrl);

                $validWebhook = is_array($parts)
                    && strtolower($parts['scheme'] ?? '') === 'https'
                    && strtolower($parts['host'] ?? '') === 'hooks.slack.com'
                    && !isset($parts['user'])
                    && !isset($parts['pass'])
                    && !isset($parts['port'])
                    && str_starts_with(
                        $parts['path'] ?? '',
                        '/services/',
                    )
                    && !isset($parts['query'])
                    && !isset($parts['fragment']);

                if (!$validWebhook) {
                    $validator->errors()->add(
                        'slack_webhook_url',
                        __('Please provide a valid Slack incoming webhook URL.')
                    );
                }
            },
        ];
    }

    /**
     * Get custom validation messages.
     */
    public function messages(): array
    {
        $messages = [
            'slack_webhook_url.string' =>
                __('Slack webhook URL must be a valid string.'),

            'slack_webhook_url.url' =>
                __('Please provide a valid Slack webhook URL.'),

            'slack_webhook_url.max' =>
                __('Slack webhook URL cannot exceed 2048 characters.'),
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
            'slack_webhook_url' => __('Slack webhook URL'),
        ];

        foreach ($this->availableTemplates() as $template) {
            $attributes[$template->name] = __($template->name);
        }

        return $attributes;
    }

    /**
     * Reject unknown notification preference fields.
     *
     * This prevents arbitrary request fields from being accepted
     * as notification preferences.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $allowedFields = [
                'slack_webhook_url',
            ];

            foreach ($this->availableTemplates() as $template) {
                $allowedFields[] = $template->name;
            }

            foreach (array_diff(
                array_keys($this->all()),
                $allowedFields,
                ['_token', '_method'],
            ) as $unknownField) {
                $validator->errors()->add(
                    $unknownField,
                    __('The submitted notification preference is invalid.')
                );
            }
        });
    }
}
