<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdatePaymentSettingsRequest;
use App\Models\User;
use App\Services\Settings\PaymentSettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Psr\Log\LoggerInterface;
use Throwable;

final class PaymentSettingController extends Controller
{
    public function __construct(
        private readonly PaymentSettingsService $paymentSettings,
        private readonly LoggerInterface        $logger,
    ) {
    }

    /**
     * Render the payment settings page.
     *
     * Existing Inertia props are preserved for frontend compatibility.
     */
    public function index(): InertiaResponse
    {
        return Inertia::render('Settings/Index', [
            'paymentSettings' => getPaymentSettings(),
        ]);
    }

    /**
     * Return payment configuration safe for frontend consumption.
     *
     * Secret credentials must never be included in this response.
     */
    public function getPaymentMethods(): JsonResponse
    {
        $superAdminId = User::query()
            ->where('type', 'super_admin')
            ->orderBy('id')
            ->value('id');

        if ($superAdminId === null) {
            return response()->json([]);
        }

        $settings = getPaymentSettings($superAdminId);

        $safeSettings = $this->paymentSettings
            ->filterSensitiveData($settings);

        $applicationSettings = settings($superAdminId);

        $safeSettings['default_currency'] =
            $applicationSettings['default_currency'] ?? 'USD';

        return response()->json($safeSettings);
    }

    /**
     * Save payment gateway configuration.
     *
     * The Form Request handles authorization and input validation.
     * The service validates enabled gateway configurations and persists
     * the resulting settings. Internal failures are logged without
     * exposing exception details to the user.
     */
    public function store(
        UpdatePaymentSettingsRequest $request,
    ): RedirectResponse {
        try {
            $this->paymentSettings->update(
                $request->validated(),
                $request->all(),
            );

            return back()->with(
                'success',
                __('Payment settings saved successfully.'),
            );
        } catch (Throwable $exception) {
            $this->logger->error(
                'Failed to save payment settings.',
                [
                    'exception' => $exception,
                    'user_id' => $request->user()?->getAuthIdentifier(),
                ],
            );

            return back()->withErrors([
                'error' => __(
                    'Failed to save payment settings. Please try again.',
                ),
            ]);
        }
    }

    /**
     * Return the currently enabled payment methods.
     */
    public function getEnabledMethods(): JsonResponse
    {
        return response()->json(getEnabledPaymentMethods());
    }
}
