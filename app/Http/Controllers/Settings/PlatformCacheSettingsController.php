<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class PlatformCacheSettingsController extends Controller
{
    /**
     * Clear application cache.
     *
     * @return RedirectResponse
     */
    public function clearPlatformCache()
    {
        try {
            Artisan::call('optimize:clear');
            //            Cache::store('redis')->flush();

            return redirect()->back()->with('success', __('Cache cleared successfully.'));
        } catch (Exception $e) {
            // Fail silently but log once for investigation
            Log::error($e);

            // Return an appropriate error response
            return redirect()->back()->with('error', __('Something went wrong. Please try again.'));
        }
    }
}
