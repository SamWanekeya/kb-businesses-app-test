<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateCurrencySettingsRequest;
use App\Services\Settings\CurrencySettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Handles currency display settings updates.
 *
 * Responsibilities:
 * - Receive validated currency settings.
 * - Delegate transactional persistence to CurrencySettingsService.
 * - Return the existing redirect and flash-message responses.
 *
 * Architectural notes:
 * - Validation is handled by UpdateCurrencySettingsRequest.
 * - Settings persistence is handled by CurrencySettingsService.
 * - Authorization remains governed by the existing settings middleware
 *   or application policy.
 *
 * Error handling:
 * - Laravel handles validation failures before the action executes.
 * - Unexpected persistence failures are logged and returned as a
 *   generic user-safe error message.
 */
class CurrencySettingController extends Controller
{
    /**
     * Create the controller instance.
     */
    public function __construct(
        private readonly CurrencySettingsService $currencySettingsService,
    ) {
    }

    /**
     * Update currency formatting and display preferences.
     *
     * @param UpdateCurrencySettingsRequest $request Validated settings.
     *
     * @return RedirectResponse
     */
    public function update(
        UpdateCurrencySettingsRequest $request,
    ): RedirectResponse {
        try {
            $this->currencySettingsService->update(
                $request->validated(),
            );

            return redirect()
                ->back()
                ->with(
                    'success',
                    __('Currency settings updated successfully.'),
                );
        } catch (Throwable $exception) {
            Log::error('Failed to update currency settings.', [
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
