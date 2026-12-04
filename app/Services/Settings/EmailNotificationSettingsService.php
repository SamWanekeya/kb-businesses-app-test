<?php

namespace App\Services\Settings;

use App\Models\EmailTemplate;
use App\Models\UserEmailTemplate;
use Illuminate\Support\Facades\DB;

/**
 * EmailNotificationSettingsService
 *
 * Manages email notification templates and user-specific
 * notification preferences.
 *
 * Responsibilities:
 * - Retrieve available email notification templates.
 * - Retrieve user-specific notification preferences.
 * - Update existing notification preferences.
 * - Create missing notification preferences.
 *
 * Architectural Notes:
 * - Validation is delegated to UpdateEmailNotificationsSettingsRequest.
 * - Persistence is handled through Eloquent.
 * - Existing preferences are identified by user_id and template_id.
 * - Only explicitly submitted preferences are modified.
 *
 * Transaction Behavior:
 * - Preference updates are executed within a database transaction.
 * - Failed updates roll back the entire operation.
 *
 * Performance Considerations:
 * - Only required database columns are retrieved.
 * - User preferences are loaded in bulk to eliminate N+1 queries.
 * - Eloquent updateOrCreate preserves model lifecycle events.
 */
class EmailNotificationSettingsService
{
    /**
     * Retrieve available email notification templates.
     *
     * @return array<int, array{
     *     name: string,
     *     label: string
     * }>
     */
    public function getAvailableNotifications(): array
    {
        return EmailTemplate::query()
            ->get(['id', 'name'])
            ->map(fn (EmailTemplate $template): array => [
                'name' => $template->name,
                'label' => $template->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Retrieve email notification preferences for a user.
     *
     * Preferences without existing database records default to false.
     *
     * @return array<string, mixed>
     */
    public function getUserNotifications(int|string $userId): array
    {
        $templates = EmailTemplate::query()
            ->get(['id', 'name']);

        if ($templates->isEmpty()) {
            return [];
        }

        // Retrieve all matching user preferences in one query.
        $userPreferences = UserEmailTemplate::query()
            ->where('user_id', $userId)
            ->whereIn('template_id', $templates->pluck('id'))
            ->get(['template_id', 'is_active'])
            ->keyBy('template_id');

        return $templates
            ->mapWithKeys(function (EmailTemplate $template) use (
                $userPreferences,
            ): array {
                $preference = $userPreferences->get($template->id);

                return [
                    $template->name => $preference
                        ? $preference->is_active
                        : false,
                ];
            })
            ->all();
    }

    /**
     * Update email notification preferences for a user.
     *
     * Only preferences explicitly included in the validated
     * request are modified.
     *
     * Missing preferences are created automatically.
     *
     * @param array<string, mixed> $validated
     */
    public function updatePreferences(
        array $validated,
        int|string $userId,
    ): void {
        if ($validated === []) {
            return;
        }

        // Retrieve only templates corresponding to submitted
        // notification preferences.
        $templates = EmailTemplate::query()
            ->whereIn('name', array_keys($validated))
            ->get(['id', 'name'])
            ->keyBy('name');

        if ($templates->isEmpty()) {
            return;
        }

        DB::transaction(function () use (
            $validated,
            $templates,
            $userId,
        ): void {
            foreach ($validated as $templateName => $isActive) {
                $template = $templates->get($templateName);

                if ($template === null) {
                    continue;
                }

                UserEmailTemplate::updateOrCreate(
                    [
                        'user_id' => $userId,
                        'template_id' => $template->id,
                    ],
                    [
                        'is_active' => $isActive,
                    ],
                );
            }
        });
    }
}
