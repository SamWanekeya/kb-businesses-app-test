<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateSystemSettingsRequest;
use App\Services\Settings\SystemSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Handles system settings update requests.
 *
 * Validation, settings ownership resolution, and transactional persistence
 * are delegated to dedicated application components.
 *
 * Existing redirect destinations and flash-message contracts are preserved.
 */
class SystemSettingsController extends Controller
{
    public function __construct(
        private readonly SystemSettingsService $systemSettingsService,
    ) {
    }

    /**
     * Update system settings and return the corresponding redirect response.
     *
     * Laravel handles validation failures before this method executes.
     * Persistence failures are logged after the service transaction rolls
     * back, and a generic error message is returned to the user.
     */
    public function update(
        UpdateSystemSettingsRequest $request,
    ): RedirectResponse {
        try {
            $this->systemSettingsService->update(
                $request->validated(),
            );

            return redirect()
                ->back()
                ->with(
                    'success',
                    __('System settings updated successfully.'),
                );
        } catch (Throwable $exception) {
            Log::error('Failed to update system settings.', [
                'exception' => $exception,
                'user_id' => $request->user()?->getAuthIdentifier(),
            ]);

            return redirect()
                ->back()
                ->with(
                    'error',
                    __('Something went wrong. Please try again.'),
                );
        }
    }
}
