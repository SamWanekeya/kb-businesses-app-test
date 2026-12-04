<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RecaptchaSettingsController extends Controller
{
    /**
     * Update the Google reCAPTCHA settings.
     *
     * @param Request $request
     *
     * @return RedirectResponse
     */
    public function updateRecaptcha(Request $request)
    {
        $validated = $request->validate([
            'recaptchaEnabled' => 'boolean',
            'recaptchaVersion' => 'required|in:v2,v3',
            'recaptchaSiteKey' => 'required|string',
            'recaptchaSecretKey' => 'required|string',
        ]);

        try {
            foreach ($validated as $key => $value) {
                updateSetting($key, $value);
            }

            return redirect()->back()->with('success', __('Recaptcha settings updated successfully.'));
        } catch (Exception $e) {
            // Fail silently but log once for investigation
            Log::error($e);

            // Return an appropriate error response
            return redirect()->back()->with('error', __('Something went wrong. Please try again.'));
        }
    }
}
