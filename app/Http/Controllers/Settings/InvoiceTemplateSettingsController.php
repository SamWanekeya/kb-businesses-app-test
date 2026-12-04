<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateInvoiceTemplateSettingsRequest;
use App\Services\Settings\InvoiceTemplateSettingsService;
use Illuminate\Http\JsonResponse;

class InvoiceTemplateSettingsController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly InvoiceTemplateSettingsService $invoiceTemplateService
    ) {
    }

    /**
     * Update the organization's invoice template settings.
     */
    public function updateInvoiceTemplate(
        UpdateInvoiceTemplateSettingsRequest $request
    ): JsonResponse {
        $user = $request->user();

        $this->invoiceTemplateService->updateSettings(
            $request->validated(),
            $user->creatorId()
        );

        return response()->json([
            'success' => __('Invoice template updated successfully.'),
        ]);
    }
}
