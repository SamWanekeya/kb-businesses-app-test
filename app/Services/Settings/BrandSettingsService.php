<?php

namespace App\Services\Settings;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Coordinates persistence of organization brand settings.
 *
 * Responsibilities:
 * - Persist validated brand settings for the supplied owner.
 * - Ensure database changes succeed or roll back together.
 * - Reject uploaded files until they have been processed by the
 *   application's established media-storage workflow.
 *
 * Transaction behavior:
 * - All settings writes participate in a single database transaction.
 * - A failed write aborts the transaction.
 *
 * Side effects:
 * - External storage and cache operations must be handled separately
 *   and must not be assumed to roll back with the database.
 */
class BrandSettingsService
{
    /**
     * Persist brand settings atomically.
     *
     * @param array<string, mixed> $settings Validated brand settings.
     * @param int|string $userId Settings owner identifier.
     *
     * @throws RuntimeException When persistence fails.
     */
    public function update(array $settings, int|string $userId): void
    {
        DB::transaction(function () use ($settings, $userId): void {
            foreach ($settings as $key => $value) {
                if ($value instanceof UploadedFile) {
                    throw new RuntimeException(
                        "Brand asset [{$key}] must be processed by the media upload workflow before persistence.",
                    );
                }

                $setting = updateSetting($key, $value, $userId);

                if ($setting === false) {
                    throw new RuntimeException(
                        "Failed to persist brand setting [{$key}].",
                    );
                }
            }
        }, 3);
    }
}
