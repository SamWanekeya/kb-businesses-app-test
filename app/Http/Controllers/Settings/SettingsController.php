<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\PaymentSetting;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Handles the main application settings page.
 *
 * Responsibilities:
 * - Retrieve settings data required by the Inertia page.
 * - Apply the existing user and organization ownership scopes.
 * - Provide configuration values and settings collections to the frontend.
 *
 * Architectural notes:
 * - Authentication is enforced by the route middleware.
 * - Inertia is responsible for rendering the page; this is not a JSON API.
 * - Existing query scopes and prop names are preserved for compatibility.
 * - Business operations and persistence remain in their existing handlers.
 *
 * Security considerations:
 * - Sensitive integration credentials should not be exposed unnecessarily.
 * - Organization-level queries must enforce the application's authorization
 *   rules independently of frontend visibility.
 *
 * Performance considerations:
 * - Queries retrieve only the records required by the page.
 * - Pagination or deferred props may be introduced if these collections
 *   become large and the frontend supports loading them incrementally.
 */
final class SettingsController extends Controller
{
    /**
     * Display the main settings page.
     *
     * The authenticated user is resolved once and reused for queries that
     * are explicitly scoped to that user. Organization-wide IP restrictions
     * retain their existing organization-and-user ownership scope.
     *
     * @throws \Symfony\Component\HttpKernel\Exception\HttpException
     */
    public function index(Request $request): Response
    {
        $user = $request->user();

        abort_unless($user !== null, 401);

        $systemSettings = settings();

        // Add invoice template settings
        $systemSettings['invoice_template'] = $systemSettings['invoice_template'] ?? 'template1';
        $systemSettings['invoice_color'] = $systemSettings['invoice_color'] ?? 'ffffff';
        $systemSettings['invoice_qr_enabled'] = $systemSettings['invoice_qr_enabled'] ?? 'off';
        if (!empty($systemSettings['invoice_logo_id'])) {
            $media = Media::find($systemSettings['invoice_logo_id']);
            $systemSettings['invoice_logo'] = $media ? $media->getUrl() : null;
        }

        // Add quote template settings from database
        $systemSettings['quote_template'] = $systemSettings['quote_template'] ?? 'template1';
        $systemSettings['quote_color'] = $systemSettings['quote_color'] ?? 'ffffff';
        $systemSettings['quote_qr_enabled'] = $systemSettings['quote_qr_enabled'] ?? 'off';
        if (!empty($systemSettings['quote_logo_id'])) {
            $media = Media::find($systemSettings['quote_logo_id']);
            $systemSettings['quote_logo'] = $media ? $media->getUrl() : null;
        }

        // Add sales order template settings
        $systemSettings['sales_order_template'] = $systemSettings['sales_order_template'] ?? 'template1';
        $systemSettings['sales_order_color'] = $systemSettings['sales_order_color'] ?? 'ffffff';
        $systemSettings['sales_order_qr_enabled'] = $systemSettings['sales_order_qr_enabled'] ?? 'off';
        if (!empty($systemSettings['sales_order_logo_id'])) {
            $media = Media::find($systemSettings['sales_order_logo_id']);
            $systemSettings['sales_order_logo'] = $media ? $media->getUrl() : null;
        }

        return Inertia::render('Settings/Index', [
            'systemSettings' => $systemSettings,
            // Retained for existing frontend helper functions.
            'settings' => $systemSettings,
            'cacheSize' => getCacheSize(),
            'currencies' => Currency::all(),
            'timeZones' => config('time-zones'),
            'dateFormats' => config('date-format'),
            'timeFormats' => config('time-format'),
            'paymentSettings' => PaymentSetting::getUserSettings(
                $user->id,
            ),
        ]);
    }
}
