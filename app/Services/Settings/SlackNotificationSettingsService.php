<?php

namespace App\Services\Settings;

use App\Exceptions\SlackIntegrationSettingsException;
use App\Models\NotificationTemplate;
use App\Models\UserNotificationTemplate;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SlackNotificationSettingsService
 *
 * Manages Slack notification templates, user preferences
 * and incoming webhook integration.
 *
 * Responsibilities:
 * - Retrieve available Slack notification templates.
 * - Retrieve user-specific notification preferences.
 * - Manage Slack webhook configuration.
 * - Send test messages through Slack incoming webhooks.
 * - Persist notification preference updates.
 *
 * Architectural Notes:
 * - Controllers delegate Slack operations to this service.
 * - Database operations use Eloquent and Laravel transactions.
 * - HTTP communication uses Laravel's HTTP client.
 * - User-specific settings retain the existing application helpers.
 *
 * Security:
 * - Webhook destinations are restricted to Slack incoming webhooks.
 * - Webhook URLs are never included in application logs.
 * - HTTP redirects are disabled.
 * - External requests have explicit connection and response timeouts.
 *
 * Transaction Behavior:
 * - Webhook configuration and notification preferences are updated
 *   within one database transaction, provided the settings helper
 *   uses the same database connection.
 */
class SlackNotificationSettingsService
{
    /**
     * Maximum time allowed to establish a connection to Slack.
     */
    private const int CONNECT_TIMEOUT = 5;

    /**
     * Maximum time allowed for a Slack webhook request.
     */
    private const int REQUEST_TIMEOUT = 10;

    /**
     * Retrieve available Slack notification templates.
     *
     * @return array<int, array{
     *     name: string,
     *     label: string
     * }>
     */
    public function getAvailableNotifications(): array
    {
        return NotificationTemplate::query()
            ->where('type', 'slack')
            ->get(['id', 'name'])
            ->map(fn (NotificationTemplate $template): array => [
                'name' => $template->name,
                'label' => $template->name,
            ])
            ->values()
            ->all();
    }

    /**
     * Retrieve Slack notification preferences for a user.
     *
     * Preferences without existing database records default to false.
     *
     * @return array<string, mixed>
     */
    public function getUserNotifications(int|string $userId): array
    {
        $templates = NotificationTemplate::query()
            ->where('type', 'slack')
            ->get(['id', 'name']);

        if ($templates->isEmpty()) {
            return [];
        }

        // Retrieve all user preferences in a single query.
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
     * Retrieve the user's Slack integration configuration.
     *
     * @return array{slack_webhook_url: string|null}
     */
    public function getConfiguration(int|string $userId): array
    {
        return [
            'slack_webhook_url' => getSetting(
                'slack_webhook_url',
                '',
                $userId,
            ),
        ];
    }

    /**
     * Update Slack webhook configuration and notification preferences.
     *
     * Only notification preferences explicitly included in the
     * validated request are modified.
     *
     * @param array<string, mixed> $validated
     */
    public function updateSettings(
        array      $validated,
        int|string $userId,
    ): void {
        DB::transaction(function () use ($validated, $userId): void {
            // Update the webhook URL only when explicitly submitted.
            if (array_key_exists('slack_webhook_url', $validated)) {
                updateSetting(
                    'slack_webhook_url',
                    $validated['slack_webhook_url'],
                    $userId,
                );
            }

            $notificationPreferences = array_diff_key(
                $validated,
                ['slack_webhook_url' => true],
            );

            if ($notificationPreferences === []) {
                return;
            }

            // Retrieve available Slack templates and map their names
            // to IDs without performing additional queries per template.
            $templates = NotificationTemplate::query()
                ->where('type', 'slack')
                ->get(['id', 'name']);

            $templateIds = $templates->keyBy('name');

            foreach ($notificationPreferences as $templateName => $isActive) {
                $template = $templateIds->get($templateName);

                // Defensive check against templates that may have
                // been removed after request validation.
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
     * Send a test message through the configured Slack webhook.
     *
     * @throws SlackIntegrationSettingsException
     */
    public function sendTestMessage(int|string $userId): void
    {
        $webhookUrl = getSetting(
            'slack_webhook_url',
            '',
            $userId,
        );

        if (!is_string($webhookUrl) || trim($webhookUrl) === '') {
            throw new SlackIntegrationSettingsException(
                __('Slack webhook URL is not configured. Please configure Slack settings first.')
            );
        }

        // Revalidate stored configuration because settings may have
        // been created before webhook URL restrictions were introduced.
        if (!$this->isValidWebhookUrl($webhookUrl)) {
            throw new SlackIntegrationSettingsException(
                __('The configured Slack webhook URL is invalid. Please update your Slack settings.')
            );
        }

        $message = __(
            'This is a test message from :app_name. Your Slack configuration is working correctly!',
            [
                'app_name' => config('app.name'),
            ],
        );

        try {
            $response = Http::connectTimeout(self::CONNECT_TIMEOUT)
                ->timeout(self::REQUEST_TIMEOUT)
                ->withOptions([
                    'allow_redirects' => false,
                ])
                ->post($webhookUrl, [
                    'text' => $message,
                ]);

            if (!$response->successful()) {
                Log::warning('Slack test message delivery failed.', [
                    'user_id' => $userId,
                    'http_status' => $response->status(),
                ]);

                throw new SlackIntegrationSettingsException(
                    __('Unable to deliver the test message to Slack. Please verify your webhook configuration.')
                );
            }

            // Slack incoming webhooks normally return HTTP 200
            // with the response body "ok".
            if (trim($response->body()) !== 'ok') {
                Log::warning('Slack returned an unexpected webhook response.', [
                    'user_id' => $userId,
                    'http_status' => $response->status(),
                ]);

                throw new SlackIntegrationSettingsException(
                    __('Slack did not confirm delivery of the test message.')
                );
            }
        } catch (SlackIntegrationSettingsException $exception) {
            throw $exception;
        } catch (ConnectionException $exception) {
            Log::warning('Unable to establish a connection to Slack.', [
                'user_id' => $userId,
                'exception' => $exception,
            ]);

            throw new SlackIntegrationSettingsException(
                __('Unable to connect to Slack. Please try again later.'),
                $exception,
            );
        } catch (Throwable $exception) {
            Log::error('Unexpected Slack webhook delivery failure.', [
                'user_id' => $userId,
                'exception' => $exception,
            ]);

            throw new SlackIntegrationSettingsException(
                __('Unable to send the test message. Please try again later.'),
                $exception,
            );
        }
    }

    /**
     * Validate a Slack incoming webhook URL.
     *
     * Restricts requests to HTTPS Slack webhook endpoints.
     */
    private function isValidWebhookUrl(string $url): bool
    {
        $parts = parse_url($url);

        if (!is_array($parts)) {
            return false;
        }

        return strtolower($parts['scheme'] ?? '') === 'https'
            && strtolower($parts['host'] ?? '') === 'hooks.slack.com'
            && !isset($parts['user'])
            && !isset($parts['pass'])
            && !isset($parts['port'])
            && str_starts_with($parts['path'] ?? '', '/services/')
            && !isset($parts['query'])
            && !isset($parts['fragment']);
    }
}
