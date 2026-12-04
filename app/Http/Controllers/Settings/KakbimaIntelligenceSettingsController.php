<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class KakbimaIntelligenceSettingsController extends Controller
{
    /**
     * Update the chatGPT settings.
     *
     * @param Request $request
     *
     * @return RedirectResponse
     */
    public function updateKakbimaIntelligence(Request $request)
    {
        $validated = $request->validate([
            'kakbima_intelligence_key' => 'required|string',
            'kakbima_intelligence_model' => 'required|string',
        ]);

        try {
            foreach ($validated as $key => $value) {
                updateSetting($key, $value);
            }

            return redirect()->back()->with('success', __('Kakbima Intelligence settings updated successfully.'));
        } catch (Exception $e) {
            // Fail silently but log once for investigation
            Log::error($e);

            // Return an appropriate error response
            return redirect()->back()->with('error', __('Something went wrong. Please try again.'));
        }
    }
}
