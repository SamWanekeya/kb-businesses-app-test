<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateEmailNotificationsSettingsRequest;
use App\Services\Settings\EmailNotificationSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * EmailNotificationSettingsController
 *
 * Handles HTTP endpoints for email notification settings.
 *
 * Responsibilities:
 * - Retrieve available email notification templates.
 * - Retrieve user-specific notification preferences.
 * - Update user email notification preferences.
 *
 * Architectural Notes:
 * - Validation is delegated to UpdateEmailNotificationsSettingsRequest.
 * - Business logic is delegated to EmailNotificationSettingsService.
 * - Existing application user identification is preserved.
 * - Existing JSON response structures are maintained.
 *
 * Error Handling:
 * - Unexpected failures are logged with user context.
 * - Internal exception details are not exposed to users.
 *
 * Performance Considerations:
 * - Database query optimization is handled by the service.
 * - Notification preferences are retrieved in bulk.
 */
class EmailNotificationSettingsController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly EmailNotificationSettingsService $emailNotificationService,
    ) {
    }

    /**
     * Retrieve the authenticated user's email notification preferences.
     *
     * Missing preferences default to false.
     */
    public function getEmailNotifications(): JsonResponse
    {
        $notifications = $this->emailNotificationService
            ->getUserNotifications(createdBy());

        return response()->json($notifications);
    }

    /**
     * Retrieve available email notification templates.
     *
     * Returns notification names and their corresponding display labels.
     */
    public function getAvailableEmailNotifications(): JsonResponse
    {
        $notifications = $this->emailNotificationService
            ->getAvailableNotifications();

        return response()->json($notifications);
    }

    /**
     * Update the authenticated user's email notification preferences.
     *
     * Validation is handled by UpdateEmailNotificationsSettingsRequest.
     * Persistence is delegated to EmailNotificationSettingsService.
     */
    public function updateEmailNotifications(
        UpdateEmailNotificationsSettingsRequest $request,
    ): RedirectResponse {
        $userId = createdBy();

        try {
            $this->emailNotificationService->updatePreferences(
                $request->validated(),
                $userId,
            );

            return back()->with(
                'success',
                __('Email notification settings updated successfully.'),
            );
        } catch (Throwable $exception) {
            Log::error('Failed to update email notification settings.', [
                'user_id' => $userId,
                'exception' => $exception,
            ]);

            return back()->with(
                'error',
                __('Failed to update email notification settings. Please try again.'),
            );
        }
    }
}
