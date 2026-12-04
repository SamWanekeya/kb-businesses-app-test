<?php

namespace App\Services\Settings;

use App\Exceptions\GoogleCalendarIntegrationSettingsException;
use Google\Client as GoogleClient;
use Google\Service\Calendar;
use Google\Service\Exception as GoogleServiceException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use JsonException;
use Throwable;

/**
 * GoogleCalendarSettingsService
 *
 * Manages Google Calendar integration configuration and
 * validates connectivity with the Google Calendar API.
 *
 * Responsibilities:
 * - Persist Google Calendar integration settings.
 * - Manage service account credential files.
 * - Authenticate with the Google API.
 * - Verify access to the configured calendar.
 * - Maintain the integration synchronization status.
 *
 * Architectural Notes:
 * - Existing application settings helpers are retained.
 * - Controllers delegate integration logic to this service.
 * - Google API communication is isolated from HTTP concerns.
 * - Credential files are stored on private application storage.
 *
 * Security:
 * - Service account credentials must never be publicly accessible.
 * - Credential contents and private keys are never logged.
 * - Google API errors are translated into safe application errors.
 *
 * Transaction Behavior:
 * - Database setting updates are grouped in a transaction.
 * - Filesystem operations are handled separately because
 *   database transactions cannot roll back filesystem changes.
 */
class GoogleCalendarSettingsService
{
    /**
     * Private storage disk used for service account credentials.
     *
     * The local disk should point to private application storage,
     * not storage/app/public.
     */
    private const string STORAGE_DISK = 'local';

    /**
     * Google Calendar read-only API scope.
     */
    private const string CALENDAR_SCOPE = Calendar::CALENDAR_READONLY;

    /**
     * Update Google Calendar integration settings.
     *
     * Existing behavior is preserved:
     * - Missing enabled values default to false.
     * - Missing calendar IDs default to an empty string.
     * - Changing the calendar ID resets synchronization.
     * - Uploading new credentials resets synchronization.
     * - Disabling the integration does not independently reset
     *   synchronization status, matching the original behavior.
     *
     * File replacement is performed safely:
     * - Store the new credentials first.
     * - Persist the new path and settings.
     * - Delete the previous file after successful persistence.
     *
     * @param array{
     *     is_google_calendar_enabled?: bool|int|string,
     *     google_calendar_id?: string|null,
     *     google_calendar_json?: UploadedFile|null
     * } $validated
     */
    public function updateSettings(
        array      $validated,
        int|string $userId,
    ): void {
        $enabled = (bool)($validated['is_google_calendar_enabled'] ?? false);

        $calendarId = $validated['google_calendar_id'] ?? '';

        $existingCalendarId = getSetting(
            'google_calendar_id',
            '',
            $userId,
        );

        $settings = [
            'is_google_calendar_enabled' => $enabled ? '1' : '0',
            'google_calendar_id' => $calendarId,
        ];

        $credentialsChanged = $calendarId !== $existingCalendarId;

        $uploadedFile = $validated['google_calendar_json'] ?? null;

        $newPath = null;
        $existingPath = null;

        if ($uploadedFile instanceof UploadedFile) {
            $existingPath = getSetting(
                'google_calendar_json_path',
                null,
                $userId,
            );

            try {
                // Validate JSON structure and service account credentials
                // before storing the uploaded file.
                $this->validateUploadedCredentials($uploadedFile);

                // Store credentials only after successful validation.
                $newPath = $uploadedFile->store(
                    'google-calendar',
                    self::STORAGE_DISK,
                );

                if ($newPath === false) {
                    throw new \RuntimeException(
                        'Unable to store Google Calendar credentials.'
                    );
                }

                $settings['google_calendar_json_path'] = $newPath;

                $credentialsChanged = true;
            } catch (GoogleCalendarIntegrationSettingsException $exception) {
                throw $exception;
            } catch (Throwable $exception) {
                Log::error('Failed to store Google Calendar credentials.', [
                    'user_id' => $userId,
                    'exception' => $exception,
                ]);

                throw new GoogleCalendarIntegrationSettingsException(
                    __('Unable to upload Google Calendar credentials. Please try again.'),
                    $exception,
                );
            }
        }

        if ($credentialsChanged) {
            $settings['is_google_calendar_synced'] = '0';
        }

        try {
            DB::transaction(function () use ($settings, $userId): void {
                foreach ($settings as $key => $value) {
                    updateSetting($key, $value, $userId);
                }
            });
        } catch (Throwable $exception) {
            // Remove the newly uploaded file if persistence fails.
            if ($newPath !== null) {
                Storage::disk(self::STORAGE_DISK)->delete($newPath);
            }

            Log::error('Failed to update Google Calendar settings.', [
                'user_id' => $userId,
                'exception' => $exception,
            ]);

            throw new GoogleCalendarIntegrationSettingsException(
                __('Unable to update Google Calendar settings. Please try again.'),
                $exception,
            );
        }

        // Delete the previous credentials only after the database
        // has successfully persisted the replacement.
        if ($newPath !== null && $existingPath !== null) {
            $this->deleteCredentialFile($existingPath);
        }
    }

    /**
     * Verify connectivity to the configured Google Calendar.
     *
     * The method validates integration configuration, loads the
     * service account credentials and requests the configured
     * calendar from Google's API.
     *
     * Synchronization status is updated only after a successful
     * calendar access check.
     *
     *
     * @throws GoogleCalendarIntegrationSettingsException
     *
     * @return string The accessible calendar's display name.
     */
    public function verifyConnection(int|string $userId): string
    {
        $settings = settings($userId);

        $this->validateConfiguration($settings);

        $calendarId = $settings['google_calendar_id'];

        $credentialPath = $settings['google_calendar_json_path'];

        $credentials = $this->loadCredentials($credentialPath);

        try {
            $client = new GoogleClient();

            $client->setAuthConfig($credentials);

            $client->addScope(self::CALENDAR_SCOPE);

            $calendarService = new Calendar($client);

            $calendar = $calendarService->calendars->get($calendarId);

            if ($calendar === null) {
                throw new GoogleCalendarIntegrationSettingsException(
                    __('Unable to access the specified Google Calendar.')
                );
            }

            updateSetting(
                'is_google_calendar_synced',
                '1',
                $userId,
            );

            return $calendar->getSummary() ?: $calendarId;
        } catch (GoogleCalendarIntegrationSettingsException $exception) {
            throw $exception;
        } catch (GoogleServiceException $exception) {
            $this->handleGoogleApiException($exception, $userId);
        } catch (Throwable $exception) {
            Log::error('Google Calendar connection failed.', [
                'user_id' => $userId,
                'calendar_id' => $calendarId,
                'exception' => $exception,
            ]);

            throw new GoogleCalendarIntegrationSettingsException(
                __('Unable to connect to Google Calendar. Please check your credentials and try again.'),
                $exception,
            );
        }

        // The exception handler always throws.
        throw new GoogleCalendarIntegrationSettingsException(
            __('Unable to connect to Google Calendar.')
        );
    }

    /**
     * Validate the integration configuration before API access.
     *
     * @param array<string, mixed> $settings
     *
     * @throws GoogleCalendarIntegrationSettingsException
     */
    private function validateConfiguration(array $settings): void
    {
        $enabled = $settings['is_google_calendar_enabled'] ?? false;

        if (!in_array($enabled, [true, 1, '1', 'true'], true)) {
            throw new GoogleCalendarIntegrationSettingsException(
                __('Google Calendar integration is not configured correctly.')
            );
        }

        if (empty(trim((string)($settings['google_calendar_id'] ?? '')))) {
            throw new GoogleCalendarIntegrationSettingsException(
                __('Google Calendar ID is not configured.')
            );
        }

        if (empty(trim((string)($settings['google_calendar_json_path'] ?? '')))) {
            throw new GoogleCalendarIntegrationSettingsException(
                __('Google Calendar service account JSON is not uploaded.')
            );
        }
    }

    /**
     * Load and validate service account credentials.
     *
     * New credentials are stored privately. The public disk is
     * checked only as a legacy fallback for existing installations
     * whose credentials were previously uploaded there.
     *
     *
     * @throws GoogleCalendarIntegrationSettingsException
     *
     * @return array<string, mixed>
     */
    private function loadCredentials(string $path): array
    {
        $disk = Storage::disk(self::STORAGE_DISK);

        // Prefer the private disk.
        if ($disk->exists($path)) {
            $contents = $disk->get($path);
        } else {
            // Temporary backward compatibility for previously
            // uploaded credentials on the public disk.
            $legacyDisk = Storage::disk('public');

            if (!$legacyDisk->exists($path)) {
                throw new GoogleCalendarIntegrationSettingsException(
                    __('Google Calendar service account credentials could not be found. Please upload them again.')
                );
            }

            $contents = $legacyDisk->get($path);
        }

        try {
            $credentials = json_decode(
                $contents,
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $exception) {
            throw new GoogleCalendarIntegrationSettingsException(
                __('The Google Calendar credentials file contains invalid JSON.'),
                $exception,
            );
        }

        if (
            !is_array($credentials)
            || ($credentials['type'] ?? null) !== 'service_account'
            || empty($credentials['client_email'])
            || empty($credentials['private_key'])
        ) {
            throw new GoogleCalendarIntegrationSettingsException(
                __('Invalid Google service account credentials. Please upload a valid service account JSON file.')
            );
        }

        return $credentials;
    }

    /**
     * Translate Google API errors into safe application messages.
     *
     * Detailed exception information is logged for investigation,
     * but is never exposed directly to the user.
     *
     * @throws GoogleCalendarIntegrationSettingsException
     */
    private function handleGoogleApiException(
        GoogleServiceException $exception,
        int|string             $userId,
    ): never {
        $statusCode = (int)$exception->getCode();

        Log::warning('Google Calendar API request failed.', [
            'user_id' => $userId,
            'status_code' => $statusCode,
            'exception' => $exception,
        ]);

        $message = match ($statusCode) {
            401 => __('Google authentication failed. Please check your service account credentials.'),

            403 => __('Google Calendar access denied. Please ensure the service account has been granted access to this calendar.'),

            404 => __('Google Calendar was not found. Please check your Google Calendar ID.'),

            default => __('Google Calendar is currently unavailable. Please try again later.'),
        };

        throw new GoogleCalendarIntegrationSettingsException(
            $message,
            $exception,
        );
    }

    /**
     * Delete an old credential file from either storage location.
     *
     * Supports legacy public storage paths during migration.
     */
    private function deleteCredentialFile(string $path): void
    {
        try {
            $privateDisk = Storage::disk(self::STORAGE_DISK);

            if ($privateDisk->exists($path)) {
                $privateDisk->delete($path);
            }

            $publicDisk = Storage::disk('public');

            if ($publicDisk->exists($path)) {
                $publicDisk->delete($path);
            }
        } catch (Throwable $exception) {
            // A failed cleanup must not invalidate an otherwise successful settings update.
            Log::warning('Unable to delete previous Google Calendar credentials.', [
                'path' => $path,
                'exception' => $exception,
            ]);
        }
    }

    /**
     * Mark Google Calendar synchronization as unsuccessful.
     *
     * This is called when connection verification fails.
     *
     * Failure to update the synchronization status is logged without
     * replacing the original integration error.
     */
    public function markSyncFailed(int|string $userId): void
    {
        try {
            updateSetting(
                'is_google_calendar_synced',
                '0',
                $userId,
            );
        } catch (Throwable $exception) {
            Log::error('Unable to reset Google Calendar synchronization status.', [
                'user_id' => $userId,
                'exception' => $exception,
            ]);
        }
    }

    /**
     * Validate an uploaded Google service account JSON file.
     *
     * Checks both JSON syntax and the minimum required service
     * account fields before credentials are persisted.
     *
     * @throws GoogleCalendarIntegrationSettingsException
     */
    private function validateUploadedCredentials(
        UploadedFile $file,
    ): void {
        try {
            $credentials = json_decode(
                $file->get(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $exception) {
            throw new GoogleCalendarIntegrationSettingsException(
                __('The uploaded credentials file contains invalid JSON.'),
                $exception,
            );
        }

        if (
            ! is_array($credentials)
            || ($credentials['type'] ?? null) !== 'service_account'
            || empty($credentials['client_email'])
            || empty($credentials['private_key'])
        ) {
            throw new GoogleCalendarIntegrationSettingsException(
                __('The uploaded file does not contain valid Google service account credentials.')
            );
        }
    }
}
