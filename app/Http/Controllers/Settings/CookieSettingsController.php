<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class CookieSettingsController extends Controller
{
    /**
     * Update the cookie settings.
     *
     * @param Request $request
     *
     * @return RedirectResponse
     */
    public function updateCookie(Request $request)
    {
        $validated = $request->validate([
            'enable_logging' => 'required|boolean',
            'strictly_necessary_cookies' => 'required|boolean',
            'cookie_title' => 'required|string|max:255',
            'strictly_cookie_title' => 'required|string|max:255',
            'cookie_description' => 'required|string',
            'strictly_cookie_description' => 'required|string',
            'contact_us_description' => 'required|string',
            'contact_us_url' => 'required|url',
        ]);

        try {
            foreach ($validated as $key => $value) {
                updateSetting($key, is_bool($value) ? ($value ? '1' : '0') : $value);
            }

            return redirect()->back()->with('success', __('Cookie settings updated successfully.'));
        } catch (Exception $e) {
            // Fail silently but log once for investigation
            Log::error($e);

            // Return an appropriate error response
            return redirect()->back()->with('error', __('Something went wrong. Please try again.'));
        }
    }
}
