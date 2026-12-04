<?php

namespace App\Services\Settings;

use App\Exceptions\TwilioIntegrationSettingsException;
use App\Models\NotificationTemplate;
use App\Models\UserNotificationTemplate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Twilio\Exceptions\TwilioException;
use Twilio\Rest\Client;

/**
 * TwilioNotificationSettingsService
 *
 * Manages Twilio notification templates, user preferences,
 * integration configuration and SMS delivery.
 *
 * Responsibilities:
 * - Retrieve available Twilio notification templates.
 * - Retrieve user-specific notification preferences.
 * - Update Twilio integration credentials.
 * - Update user notification preferences.
 * - Send test SMS messages through Twilio.
 *
 * Architectural Notes:
 * - Controllers delegate Twilio operations to this service.
 * - Notification preferences are scoped by user ID.
 * - Existing application settings helpers are retained.
 * - Twilio SDK communication is isolated from HTTP handling.
 *
 * Transaction Behavior:
 * - Configuration and notification preference updates are grouped
 *   in a database transaction, provided the settings helpers use
 *   the same database connection.
 *
 * Performance Considerations:
 * - Notification preferences are retrieved in bulk.
 * - Only required database columns are selected.
 * - Eloquent updateOrCreate preserves model lifecycle behavior.
 *
 * Security:
 * - Authentication tokens are never logged.
 * - Sensitive Twilio configuration is not included in exceptions.
 */
class TwilioNotificationSettingsService
{
    /**
     * Retrieve available Twilio notification templates.
     *
     * @return array<int, array{
     *     name: string,
     *     label: string
     * }>
     */
    public function getAvailableNotifications(): array
    {
        return NotificationTemplate::query()
            ->where('type', 'twilio')
            ->get(['id', 'name'])
            ->map(fn (NotificationTemplate $template): array => [
                'name' => $template->name,
                'label' => $template->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Retrieve Twilio notification preferences for a user.
     *
     * Missing preferences default to false.
     *
     * @return array<string, mixed>
     */
    public function getUserNotifications(int|string $userId): array
    {
        $templates = NotificationTemplate::query()
            ->where('type', 'twilio')
            ->get(['id', 'name']);

        if ($templates->isEmpty()) {
            return [];
        }

        // Retrieve all matching user preferences in one query.
        $userPreferences = UserNotificationTemplate::query()
            ->where('user_id', $userId)
            ->whereIn('template_id', $templates->pluck('id'))
            ->get(['template_id', 'is_active'])
            ->keyBy('template_id');

        return $templates
            ->mapWithKeys(function (NotificationTemplate $template) use (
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
     * Retrieve Twilio integration configuration.
     *
     * Preserves the existing global settings scope.
     *
     * @return array{
     *     twilio_sid: string,
     *     twilio_token: string,
     *     twilio_from: string
     * }
     */
    public function getConfiguration(): array
    {
        return [
            'twilio_sid' => getSetting('twilio_sid', ''),
            'twilio_token' => getSetting('twilio_token', ''),
            'twilio_from' => getSetting('twilio_from', ''),
        ];
    }

    /**
     * Update Twilio configuration and user notification preferences.
     *
     * Only submitted notification preferences are modified.
     *
     * For backward compatibility, omitted Twilio configuration
     * fields are reset to empty strings, matching the original
     * controller implementation.
     *
     * @param array<string, mixed> $validated
     */
    public function updateSettings(
        array $validated,
        int|string $userId,
    ): void {
        DB::transaction(function () use ($validated, $userId): void {
            // Preserve the original behavior of updating all
            // three configuration values, defaulting omitted
            // values to empty strings.
            updateSetting(
                'twilio_sid',
                $validated['twilio_sid'] ?? '',
            );

            updateSetting(
                'twilio_token',
                $validated['twilio_token'] ?? '',
            );

            updateSetting(
                'twilio_from',
                $validated['twilio_from'] ?? '',
            );

            // Exclude configuration fields when processing
            // notification preferences.
            $notificationPreferences = array_diff_key(
                $validated,
                [
                    'twilio_sid' => true,
                    'twilio_token' => true,
                    'twilio_from' => true,
                ],
            );

            if ($notificationPreferences === []) {
                return;
            }

            $templates = NotificationTemplate::query()
                ->where('type', 'twilio')
                ->get(['id', 'name'])
                ->keyBy('name');

            foreach ($notificationPreferences as $templateName => $isActive) {
                $template = $templates->get($templateName);

                if ($template === null) {
                    continue;
                }

                UserNotificationTemplate::updateOrCreate(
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

    /**
     * Send a test SMS through the configured Twilio account.
     *
     * @param string $recipient Recipient phone number.
     *
     * @throws TwilioIntegrationSettingsException
     */
    public function sendTestSms(string $recipient): void
    {
        $configuration = $this->getConfiguration();

        $sid = $configuration['twilio_sid'];
        $token = $configuration['twilio_token'];
        $from = $configuration['twilio_from'];

        if (
            trim($sid) === ''
            || trim($token) === ''
            || trim($from) === ''
        ) {
            throw new TwilioIntegrationSettingsException(
                __('Twilio credentials are not configured. Please configure Twilio settings first.')
            );
        }

        $message = __(
            'This is a test SMS from :app_name. Your Twilio configuration is working correctly!',
            [
                'app_name' => config('app.name'),
            ],
        );

        try {
            $client = new Client($sid, $token);

            $client->messages->create($recipient, [
                'from' => $from,
                'body' => $message,
            ]);
        } catch (TwilioException $exception) {
            Log::warning('Twilio SMS delivery failed.', [
                'recipient' => $this->maskPhoneNumber($recipient),
                'exception' => $exception,
            ]);

            throw new TwilioIntegrationSettingsException(
                __('Unable to send the test SMS. Please verify your Twilio configuration and try again.'),
                $exception,
            );
        } catch (Throwable $exception) {
            Log::error('Unexpected Twilio SMS delivery failure.', [
                'recipient' => $this->maskPhoneNumber($recipient),
                'exception' => $exception,
            ]);

            throw new TwilioIntegrationSettingsException(
                __('Unable to send the test SMS. Please try again later.'),
                $exception,
            );
        }
    }

    /**
     * Mask a phone number before including it in application logs.
     *
     * Retains only the last four digits for diagnostic purposes.
     */
    private function maskPhoneNumber(string $phoneNumber): string
    {
        $digits = preg_replace('/\D+/', '', $phoneNumber) ?? '';

        return '***' . substr($digits, -4);
    }
}
