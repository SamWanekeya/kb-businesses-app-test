<?php

namespace App\Services\Settings;

use Illuminate\Support\Facades\DB;

class QuoteTemplateSettingsService
{
    /**
     * Update the quote template settings for an organization.
     *
     * The QR setting is stored as 'on' or 'off' to preserve the
     * existing settings format.
     *
     * @param array{
     *     quote_template: string,
     *     quote_color: string,
     *     quote_qr_enabled?: bool|int|string|null,
     *     quote_logo_id?: int|string|null
     * } $validated
     * @param int|string|null $creatorId
     */
    public function updateSettings(array $validated, int|string|null $creatorId): void
    {
        $settings = [
            'quote_template' => $validated['quote_template'],
            'quote_color' => $validated['quote_color'],
            'quote_qr_enabled' => filter_var(
                $validated['quote_qr_enabled'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            ) ? 'on' : 'off',
            'quote_logo_id' => $validated['quote_logo_id'] ?? null,
        ];

        DB::transaction(function () use ($settings, $creatorId): void {
            foreach ($settings as $key => $value) {
                updateSetting($key, $value, $creatorId);
            }
        });
    }
}
