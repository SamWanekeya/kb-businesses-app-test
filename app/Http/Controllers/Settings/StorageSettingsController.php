<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Services\StorageConfigService;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StorageSettingsController extends Controller
{
    /**
     * Update the storage settings.
     *
     * @param Request $request
     *
     * @return RedirectResponse
     */
    public function updateStorage(Request $request)
    {
        $validated = $request->validate([
            'storage_type' => 'required|in:local,aws_s3,wasabi',
            'allowed_file_types' => 'required|string',
            'maximum_upload_size' => 'required|numeric|min:1',
            'aws_access_key_id' => 'required_if:storage_type,aws_s3|string',
            'aws_secret_access_key' => 'required_if:storage_type,aws_s3|string',
            'aws_default_region' => 'required_if:storage_type,aws_s3|string',
            'aws_bucket' => 'required_if:storage_type,aws_s3|string',
            'aws_url' => 'required_if:storage_type,aws_s3|string',
            'aws_endpoint' => 'required_if:storage_type,aws_s3|string',
            'wasabi_access_key' => 'required_if:storage_type,wasabi|string',
            'wasabi_secret_key' => 'required_if:storage_type,wasabi|string',
            'wasabi_region' => 'required_if:storage_type,wasabi|string',
            'wasabi_bucket' => 'required_if:storage_type,wasabi|string',
            'wasabi_url' => 'required_if:storage_type,wasabi|string',
            'wasabi_root' => 'required_if:storage_type,wasabi|string',
        ]);

        try {

            $settings = [
                'storage_type' => $validated['storage_type'],
                'storage_file_types' => $validated['allowed_file_types'],
                'storage_maximum_upload_size' => $validated['maximum_upload_size'],
            ];

            if ($validated['storage_type'] === 'aws_s3') {
                $settings['aws_access_key_id'] = $validated['aws_access_key_id'];
                $settings['aws_secret_access_key'] = $validated['aws_secret_access_key'];
                $settings['aws_default_region'] = $validated['aws_default_region'];
                $settings['aws_bucket'] = $validated['aws_bucket'];
                $settings['aws_url'] = $validated['aws_url'];
                $settings['aws_endpoint'] = $validated['aws_endpoint'];
            }

            if ($validated['storage_type'] === 'wasabi') {
                $settings['wasabi_access_key'] = $validated['wasabi_access_key'];
                $settings['wasabi_secret_key'] = $validated['wasabi_secret_key'];
                $settings['wasabi_region'] = $validated['wasabi_region'];
                $settings['wasabi_bucket'] = $validated['wasabi_bucket'];
                $settings['wasabi_url'] = $validated['wasabi_url'];
                $settings['wasabi_root'] = $validated['wasabi_root'];
            }

            foreach ($settings as $key => $value) {
                updateSetting($key, $value);
            }

            StorageConfigService::clearPlatformCache();

            return redirect()->back()->with('success', __('Storage settings updated successfully.'));
        } catch (Exception $e) {
            // Fail silently but log once for investigation
            Log::error($e);

            // Return an appropriate error response
            return redirect()->back()->with('error', __('Something went wrong. Please try again.'));
        }
    }
}
