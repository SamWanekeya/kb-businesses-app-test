<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateBrandSettingsRequest;
use App\Services\Settings\BrandSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Handles organization brand settings updates.
 *
 * Responsibilities:
 * - Coordinate validated brand settings updates.
 * - Delegate persistence to BrandSettingsService.
 * - Preserve the existing redirect and flash-message contract.
 *
 * Architectural notes:
 * - Validation is delegated to UpdateBrandSettingsRequest.
 * - Database persistence and transaction management are delegated
 *   to BrandSettingsService.
 * - Authorization remains the responsibility of the application's
 *   existing route middleware or applicable policy.
 *
 * Error handling:
 * - Validation failures follow Laravel's standard behavior.
 * - Unexpected persistence failures are logged without exposing
 *   internal implementation details to the user.
 */
class BrandSettingsController extends Controller
{
    /**
     * Create the controller instance.
     */
    public function __construct(
        private readonly BrandSettingsService $brandSettingsService,
    ) {
    }

    /**
     * Update organization brand settings.
     *
     * The authenticated user's identifier is preserved as the settings
     * owner, matching the original implementation.
     *
     * @param UpdateBrandSettingsRequest $request Validated brand settings.
     *
     * @return RedirectResponse
     */
    public function updateBrand(
        UpdateBrandSettingsRequest $request,
    ): RedirectResponse {
        $userId = $request->user()?->getAuthIdentifier();

        if ($userId === null) {
            abort(401);
        }

        try {
            $this->brandSettingsService->update(
                $request->validated()['settings'],
                $userId,
            );

            return redirect()
                ->back()
                ->with(
                    'success',
                    __('Brand settings updated successfully.'),
                );
        } catch (Throwable $exception) {
            Log::error('Failed to update brand settings.', [
                'exception' => $exception,
                'user_id' => $userId,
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
