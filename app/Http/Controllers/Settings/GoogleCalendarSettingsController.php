<?php

namespace App\Http\Controllers\Settings;

use App\Exceptions\GoogleCalendarIntegrationSettingsException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateGoogleCalendarSettingsRequest;
use App\Services\Settings\GoogleCalendarSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * GoogleCalendarSettingsController
 *
 * Handles HTTP endpoints for Google Calendar integration settings.
 *
 * Responsibilities:
 * - Receive and validate integration settings.
 * - Delegate integration operations to GoogleCalendarSettingsService.
 * - Return appropriate session flash messages.
 *
 * Architectural Notes:
 * - Validation is delegated to Form Requests.
 * - Business logic is delegated to GoogleCalendarSettingsService.
 * - Authorization is enforced through the Form Request.
 * - Google API implementation details are kept outside the controller.
 *
 * Performance Considerations:
 * - Calendar connectivity is checked only when explicitly requested.
 * - No unnecessary Google API requests are performed during settings updates.
 */
class GoogleCalendarSettingsController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly GoogleCalendarSettingsService $googleCalendarService,
    ) {
    }

    /**
     * Update Google Calendar integration settings.
     *
     * Validation is handled by UpdateGoogleCalendarSettingsRequest.
     * The service manages credential uploads, settings persistence
     * and synchronization status.
     *
     */
    public function updateGoogleCalendar(
        UpdateGoogleCalendarSettingsRequest $request,
    ): RedirectResponse {
        try {
            $this->googleCalendarService->updateSettings(
                $request->validated(),
                createdBy(),
            );

            return back()->with(
                'success',
                __('Google Calendar settings updated successfully.'),
            );
        } catch (GoogleCalendarIntegrationSettingsException $exception) {
            return back()->with(
                'error',
                $exception->getMessage(),
            );
        } catch (Throwable $exception) {
            Log::error('Unexpected Google Calendar settings update failure.', [
                'user_id' => createdBy(),
                'exception' => $exception,
            ]);

            return back()->with(
                'error',
                __('Something went wrong. Please try again.'),
            );
        }
    }

    /**
     * Verify the configured Google Calendar connection.
     *
     * Delegates authentication and calendar accessibility checks
     * to GoogleCalendarSettingsService.
     *
     * Synchronization status is updated by the service.
     */
    public function syncGoogleCalendar(): RedirectResponse
    {
        $userId = createdBy();

        try {
            $calendarName = $this->googleCalendarService
                ->verifyConnection($userId);

            return back()->with(
                'success',
                __('Google Calendar connected successfully. Calendar: :name', [
                    'name' => $calendarName,
                ]),
            );
        } catch (GoogleCalendarIntegrationSettingsException $exception) {
            $this->googleCalendarService->markSyncFailed($userId);

            return back()->withErrors([
                'error' => $exception->getMessage(),
            ]);
        } catch (Throwable $exception) {
            $this->googleCalendarService->markSyncFailed($userId);

            Log::error('Unexpected Google Calendar connection failure.', [
                'user_id' => $userId,
                'exception' => $exception,
            ]);

            return back()->withErrors([
                'error' => __('Unable to connect to Google Calendar. Please try again later.'),
            ]);
        }
    }
}
