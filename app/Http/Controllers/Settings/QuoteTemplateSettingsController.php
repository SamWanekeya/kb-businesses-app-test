<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateQuoteTemplateSettingsRequest;
use App\Services\Settings\QuoteTemplateSettingsService;
use Illuminate\Http\JsonResponse;

class QuoteTemplateSettingsController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly QuoteTemplateSettingsService $quoteTemplateService
    ) {
    }

    /**
     * Update the organization's quote template settings.
     */
    public function updateQuoteTemplate(
        UpdateQuoteTemplateSettingsRequest $request
    ): JsonResponse {
        $user = $request->user();

        $this->quoteTemplateService->updateSettings(
            $request->validated(),
            $user->creatorId()
        );

        return response()->json([
            'success' => __('Quote template updated successfully.'),
        ]);
    }
}
