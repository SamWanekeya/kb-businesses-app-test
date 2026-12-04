<?php

namespace App\Services\Settings;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Coordinates atomic updates to currency display settings.
 *
 * Responsibilities:
 * - Resolve the settings owner once per update operation.
 * - Persist validated currency settings through updateSetting().
 * - Roll back the complete update when persistence fails.
 *
 * Transaction behavior:
 * - All setting writes must use the same database connection as the
 *   transaction for rollback to be effective.
 *
 * Performance considerations:
 * - Owner resolution occurs once instead of once per setting.
 * - The existing updateSetting() helper remains responsible for
 *   creating or updating individual setting records.
 */
class CurrencySettingsService
{
    /**
     * Persist validated currency settings atomically.
     *
     * @param array<string, mixed> $settings Validated currency settings.
     *
     * @throws RuntimeException If no settings owner can be resolved or
     *                          a setting cannot be persisted.
     */
    public function update(array $settings): void
    {
        DB::transaction(function () use ($settings): void {
            $userId = resolveSettingUserId();

            if (!$userId) {
                throw new RuntimeException(
                    'Unable to resolve the owner of currency settings.',
                );
            }

            foreach ($settings as $key => $value) {
                $setting = updateSetting($key, $value, $userId);

                if ($setting === false) {
                    throw new RuntimeException(
                        "Failed to persist currency setting [{$key}].",
                    );
                }
            }
        }, 3);
    }
}
