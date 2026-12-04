<?php

use App\Http\Controllers\Settings\BrandSettingsController;
use App\Http\Controllers\Settings\CookieSettingsController;
use App\Http\Controllers\Settings\CurrencySettingController;
use App\Http\Controllers\Settings\EmailNotificationSettingsController;
use App\Http\Controllers\Settings\EmailSettingController;
use App\Http\Controllers\Settings\GoogleCalendarSettingsController;
use App\Http\Controllers\Settings\InvoiceTemplateSettingsController;
use App\Http\Controllers\Settings\KakbimaIntelligenceSettingsController;
use App\Http\Controllers\Settings\PaymentSettingController;
use App\Http\Controllers\Settings\PlatformCacheSettingsController;
use App\Http\Controllers\Settings\QuoteTemplateSettingsController;
use App\Http\Controllers\Settings\RecaptchaSettingsController;
use App\Http\Controllers\Settings\SalesOrderTemplateSettingsController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Settings\SlackNotificationSettingsController;
use App\Http\Controllers\Settings\StorageSettingsController;
use App\Http\Controllers\Settings\SystemSettingsController;
use App\Http\Controllers\Settings\TwilioNotificationSettingsController;
use App\Http\Controllers\Settings\WebhookSettingController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Settings Routes
|--------------------------------------------------------------------------
|
| Here are the routes for settings management.
|
*/

// Payment Routes
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/payment-methods', [PaymentSettingController::class, 'getPaymentMethods'])
        ->name('payment.methods');

    Route::get('/enabled-payment-methods', [PaymentSettingController::class, 'getEnabledMethods'])
        ->name('payment.enabled-methods');
});

// These routes require authentication, email verification, and an active subscription.
Route::middleware(['auth', 'verified', 'check.subscription'])->group(function () {
    Route::post('/payment-settings', [PaymentSettingController::class, 'store'])
        ->name('payment.settings');

    Route::get('settings', [SettingsController::class, 'index'])
        ->name('settings.index');

    // Routes for managing application email configuration and testing
    Route::prefix('settings/email')
        ->name('settings.email.')
        ->controller(EmailSettingController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/get', 'getEmailSettings')->name('get');
            Route::post('/update', 'updateEmailSettings')->name('update');
            Route::post('/test', 'sendTestEmail')->name('test');
        });

    Route::post('settings/system', [SystemSettingsController::class, 'update'])
        ->name('settings.system.update');

    Route::post('settings/brand', [BrandSettingsController::class, 'updateBrand'])
        ->name('settings.brand.update');

    Route::post('settings/recaptcha', [RecaptchaSettingsController::class, 'updateRecaptcha'])
        ->name('settings.recaptcha.update');

    Route::post('settings/kakbima-intelligence', [KakbimaIntelligenceSettingsController::class, 'updateKakbimaIntelligence'])
        ->name('settings.kakbima-intelligence.update');

    Route::post('settings/cookie', [CookieSettingsController::class, 'updateCookie'])
        ->name('settings.cookie.update');

    Route::post('settings/storage', [StorageSettingsController::class, 'updateStorage'])
        ->name('settings.storage.update');

    Route::post('settings/cache/clear', [PlatformCacheSettingsController::class, 'clearPlatformCache'])
        ->name('settings.cache.clear');

    Route::post('settings/currency', [CurrencySettingController::class, 'update'])
        ->name('settings.currency.update');

    Route::post('settings/invoice-template', [InvoiceTemplateSettingsController::class, 'updateInvoiceTemplate'])
        ->name('settings.invoice-template');

    Route::post('settings/quote-template', [QuoteTemplateSettingsController::class, 'updateQuoteTemplate'])
        ->name('settings.quote-template');

    Route::post('settings/sales-order-template', [SalesOrderTemplateSettingsController::class, 'updateSalesOrderTemplate'])
        ->name('settings.sales-order-template');

    Route::get('settings/email-notifications', [EmailNotificationSettingsController::class, 'getEmailNotifications'])
        ->name('settings.email-notifications.get');

    Route::get('settings/email-notifications/available', [EmailNotificationSettingsController::class, 'getAvailableEmailNotifications'])
        ->name('settings.email-notifications.available');

    Route::post('settings/email-notifications', [EmailNotificationSettingsController::class, 'updateEmailNotifications'])
        ->name('settings.email-notifications.update');

    Route::get('settings/twilio-notifications', [TwilioNotificationSettingsController::class, 'getTwilioNotifications'])
        ->name('settings.twilio-notifications.get');

    Route::get('settings/twilio-notifications/available', [TwilioNotificationSettingsController::class, 'getAvailableTwilioNotifications'])
        ->name('settings.twilio-notifications.available');

    Route::get('settings/twilio-config', [TwilioNotificationSettingsController::class, 'getTwilioConfig'])
        ->name('settings.twilio-config.get');

    Route::post('settings/twilio-notifications', [TwilioNotificationSettingsController::class, 'updateTwilioNotifications'])
        ->name('settings.twilio-notifications.update');

    Route::post('settings/sms/test', [TwilioNotificationSettingsController::class, 'sendTestSMS'])
        ->name('settings.sms.test');

    Route::get('settings/slack-notifications', [SlackNotificationSettingsController::class, 'getSlackNotifications'])
        ->name('settings.slack-notifications.get');

    Route::get('settings/slack-notifications/available', [SlackNotificationSettingsController::class, 'getAvailableSlackNotifications'])
        ->name('settings.slack-notifications.available');

    Route::get('settings/slack-config', [SlackNotificationSettingsController::class, 'getSlackConfig'])
        ->name('settings.slack-config.get');

    Route::post('settings/slack-notifications', [SlackNotificationSettingsController::class, 'updateSlackNotifications'])
        ->name('settings.slack-notifications.update');

    Route::post('settings/slack/test', [SlackNotificationSettingsController::class, 'sendTestSlack'])
        ->name('settings.slack.test');

    Route::get('settings/webhooks', [WebhookSettingController::class, 'index'])
        ->name('settings.webhooks.index');

    Route::post('settings/webhooks', [WebhookSettingController::class, 'store'])
        ->name('settings.webhooks.store');

    Route::put('settings/webhooks/{webhook}', [WebhookSettingController::class, 'update'])
        ->name('settings.webhooks.update');

    Route::delete('settings/webhooks/{webhook}', [WebhookSettingController::class, 'destroy'])
        ->name('settings.webhooks.destroy');

    Route::post('settings/google-calendar', [GoogleCalendarSettingsController::class, 'updateGoogleCalendar'])
        ->name('settings.google-calendar.update');

    Route::post('settings/google-calendar/sync', [GoogleCalendarSettingsController::class, 'syncGoogleCalendar'])
        ->name('settings.google-calendar.sync');
});
