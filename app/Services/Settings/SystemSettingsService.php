<?php

namespace App\Services\Settings;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Coordinates atomic updates to application-wide system settings.
 *
 * Responsibilities:
 * - Resolve the settings owner once per update operation.
 * - Persist validated settings through the existing updateSetting() helper.
 * - Ensure all database changes succeed or roll back together.
 *
 * Transaction behavior:
 * - All setting updates run inside one database transaction.
 * - A missing settings owner or failed persistence operation aborts the
 *   transaction.
 *
 * Performance considerations:
 * - Owner resolution occurs once rather than once per setting.
 * - Settings are still persisted individually to preserve existing behavior.
 *
 * Extension points:
 * - Cache invalidation or other post-commit effects can be introduced
 *   after the underlying settings persistence behavior is verified.
 */
class SystemSettingsService
{
    /**
     * Persist the supplied settings atomically.
     *
     * @param array<string, mixed> $settings Validated settings.
     *
     * @throws RuntimeException When no owner can be resolved or persistence
     *                          fails to produce a setting model.
     */
    public function update(array $settings): void
    {
        DB::transaction(function () use ($settings): void {
            $userId = resolveSettingUserId();

            if (!$userId) {
                throw new RuntimeException(
                    'Unable to resolve the owner of system settings.',
                );
            }

            foreach ($settings as $key => $value) {
                $setting = updateSetting($key, $value, $userId);

                if ($setting === false) {
                    throw new RuntimeException(
                        "Failed to persist system setting [{$key}].",
                    );
                }
            }
        }, 3);
    }
}
