<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateSalesOrderTemplateSettingsRequest;
use App\Services\Settings\SalesOrderTemplateSettingsService;
use Illuminate\Http\JsonResponse;

class SalesOrderTemplateSettingsController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly SalesOrderTemplateSettingsService $salesOrderTemplateService
    ) {
    }

    /**
     * Update the organization's sales order template settings.
     */
    public function updateSalesOrderTemplate(
        UpdateSalesOrderTemplateSettingsRequest $request
    ): JsonResponse {
        $user = $request->user();

        $this->salesOrderTemplateService->updateSettings(
            $request->validated(),
            $user->creatorId()
        );

        return response()->json([
            'success' => __('Sales order template updated successfully.'),
        ]);
    }
}
