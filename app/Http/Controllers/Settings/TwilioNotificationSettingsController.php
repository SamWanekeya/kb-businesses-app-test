<?php

namespace App\Http\Controllers\Settings;

use App\Exceptions\TwilioIntegrationSettingsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\SendTestSmsSettingsRequest;
use App\Http\Requests\Settings\UpdateTwilioNotificationsSettingsRequest;
use App\Services\Settings\TwilioNotificationSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * TwilioNotificationSettingsController
 *
 * Handles HTTP endpoints for Twilio integration and notification settings.
 *
 * Responsibilities:
 * - Retrieve available Twilio notification templates.
 * - Retrieve user-specific notification preferences.
 * - Update Twilio integration configuration.
 * - Send test SMS messages.
 * - Retrieve Twilio configuration.
 *
 * Architectural Notes:
 * - Validation is delegated to dedicated Form Requests.
 * - Business logic is delegated to TwilioNotificationService.
 * - Existing application user identification is preserved.
 * - Existing JSON response structures are maintained.
 *
 * Error Handling:
 * - Expected Twilio integration failures return meaningful messages.
 * - Unexpected application failures are logged with contextual information.
 * - Sensitive credentials are never included in user-facing errors.
 *
 * Performance Considerations:
 * - Database optimization is handled by the service.
 * - Twilio API requests are only performed when explicitly requested.
 */
class TwilioNotificationSettingsController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly TwilioNotificationSettingsService $twilioNotificationService,
    ) {
    }

    /**
     * Retrieve the authenticated user's Twilio notification preferences.
     *
     * Missing preferences default to false.
     */
    public function getTwilioNotifications(): JsonResponse
    {
        $notifications = $this->twilioNotificationService
            ->getUserNotifications(createdBy());

        return response()->json($notifications);
    }

    /**
     * Retrieve available Twilio notification templates.
     *
     * Returns notification names and their display labels.
     */
    public function getAvailableTwilioNotifications(): JsonResponse
    {
        $notifications = $this->twilioNotificationService
            ->getAvailableNotifications();

        return response()->json($notifications);
    }

    /**
     * Update Twilio configuration and notification preferences.
     *
     * Validation is handled by UpdateTwilioNotificationsRequest.
     * Persistence is delegated to TwilioNotificationService.
     */
    public function updateTwilioNotifications(
        UpdateTwilioNotificationsSettingsRequest $request,
    ): RedirectResponse {
        $userId = createdBy();

        try {
            $this->twilioNotificationService->updateSettings(
                $request->validated(),
                $userId,
            );

            return back()->with(
                'success',
                __('Twilio settings updated successfully.'),
            );
        } catch (Throwable $exception) {
            Log::error('Failed to update Twilio notification settings.', [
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
     * Send a test SMS to the specified recipient.
     *
     * Validation is handled by SendTestSmsRequest.
     * SMS delivery is delegated to TwilioNotificationService.
     */
    public function sendTestSMS(
        SendTestSmsSettingsRequest $request,
    ): RedirectResponse {
        $recipient = $request->validated('phone');

        try {
            $this->twilioNotificationService->sendTestSms($recipient);

            return back()->with(
                'success',
                __('Test SMS sent successfully to :phone', [
                    'phone' => $recipient,
                ]),
            );
        } catch (TwilioIntegrationSettingsException $exception) {
            return back()->with(
                'error',
                $exception->getMessage(),
            );
        } catch (Throwable $exception) {
            Log::error('Unexpected Twilio test SMS failure.', [
                'exception' => $exception,
            ]);

            return back()->with(
                'error',
                __('Something went wrong. Please try again.'),
            );
        }
    }

    /**
     * Retrieve Twilio integration configuration.
     *
     * Returns the configured Account SID, authentication token
     * and sender identifier.
     */
    public function getTwilioConfig(): JsonResponse
    {
        $configuration = $this->twilioNotificationService
            ->getConfiguration();

        return response()->json($configuration);
    }
}
