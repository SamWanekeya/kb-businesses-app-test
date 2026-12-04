<?php

namespace App\Http\Controllers\Settings;

use App\Exceptions\SlackIntegrationSettingsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateSlackNotificationsSettingsRequest;
use App\Services\Settings\SlackNotificationSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * SlackNotificationSettingsController
 *
 * Handles HTTP endpoints for Slack integration and notification settings.
 *
 * Responsibilities:
 * - Retrieve available Slack notification templates.
 * - Retrieve user-specific notification preferences.
 * - Retrieve Slack integration configuration.
 * - Trigger Slack webhook connectivity tests.
 * - Update Slack webhook configuration and notification preferences.
 *
 * Architectural Notes:
 * - Validation is delegated to UpdateSlackNotificationsSettingsRequest.
 * - Business logic is delegated to SlackNotificationSettingsService.
 * - Authorization is enforced before accessing integration settings.
 * - Existing JSON response structures are preserved.
 *
 * Error Handling:
 * - Expected integration failures return meaningful messages.
 * - Unexpected failures are logged with user context.
 * - Internal exception details are never exposed to users.
 *
 * Performance Considerations:
 * - Database query optimization is delegated to the service.
 * - Slack connectivity checks are performed only when explicitly requested.
 */
class SlackNotificationSettingsController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly SlackNotificationSettingsService $slackNotificationService,
    ) {
    }

    /**
     * Retrieve available Slack notification templates.
     *
     * Returns notification names and their corresponding display labels.
     */
    public function getAvailableSlackNotifications(): JsonResponse
    {


        $notifications = $this->slackNotificationService
            ->getAvailableNotifications();

        return response()->json($notifications);
    }

    /**
     * Retrieve the authenticated user's Slack notification preferences.
     *
     * Missing notification preferences default to false.
     */
    public function getSlackNotifications(): JsonResponse
    {


        $notifications = $this->slackNotificationService
            ->getUserNotifications(createdBy());

        return response()->json($notifications);
    }

    /**
     * Retrieve the authenticated user's Slack configuration.
     *
     * Returns the configured Slack incoming webhook URL.
     */
    public function getSlackConfig(): JsonResponse
    {


        $configuration = $this->slackNotificationService
            ->getConfiguration(createdBy());

        return response()->json($configuration);
    }

    /**
     * Send a test message through the configured Slack webhook.
     *
     * Delegates webhook communication and response verification
     * to SlackNotificationSettingsService.
     */
    public function sendTestSlack(): RedirectResponse
    {


        $userId = createdBy();

        try {
            $this->slackNotificationService->sendTestMessage($userId);

            return back()->with(
                'success',
                __('Test message sent successfully.'),
            );
        } catch (SlackIntegrationSettingsException $exception) {
            return back()->with(
                'error',
                $exception->getMessage(),
            );
        } catch (Throwable $exception) {
            Log::error('Unexpected Slack test message failure.', [
                'user_id' => $userId,
                'exception' => $exception,
            ]);

            return back()->with(
                'error',
                __('Something went wrong. Please try again.'),
            );
        }
    }

    /**
     * Update Slack webhook configuration and notification preferences.
     *
     * Validation is handled by UpdateSlackNotificationsSettingsRequest.
     * Persistence is delegated to SlackNotificationSettingsService.
     */
    public function updateSlackNotifications(
        UpdateSlackNotificationsSettingsRequest $request,
    ): RedirectResponse {
        $userId = createdBy();

        try {
            $this->slackNotificationService->updateSettings(
                $request->validated(),
                $userId,
            );

            return back()->with(
                'success',
                __('Slack settings updated successfully.'),
            );
        } catch (Throwable $exception) {
            Log::error('Failed to update Slack notification settings.', [
                'user_id' => $userId,
                'exception' => $exception,
            ]);

            return back()->with(
                'error',
                __('Something went wrong. Please try again.'),
            );
        }
    }
}
