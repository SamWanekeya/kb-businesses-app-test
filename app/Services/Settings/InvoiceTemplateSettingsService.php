<?php

namespace App\Services\Settings;

use Illuminate\Support\Facades\DB;

class InvoiceTemplateSettingsService
{
    /**
     * Update the invoice template settings for an organization.
     *
     * The QR setting is stored as 'on' or 'off' to preserve the
     * existing settings format.
     *
     * @param array{
     *     invoice_template: string,
     *     invoice_color: string,
     *     invoice_qr_enabled?: bool|int|string|null,
     *     invoice_logo_id?: int|string|null
     * } $validated
     * @param int|string|null $creatorId
     */
    public function updateSettings(array $validated, int|string|null $creatorId): void
    {
        $settings = [
            'invoice_template' => $validated['invoice_template'],
            'invoice_color' => $validated['invoice_color'],
            'invoice_qr_enabled' => filter_var(
                $validated['invoice_qr_enabled'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            ) ? 'on' : 'off',
            'invoice_logo_id' => $validated['invoice_logo_id'] ?? null,
        ];

        DB::transaction(function () use ($settings, $creatorId): void {
            foreach ($settings as $key => $value) {
                updateSetting($key, $value, $creatorId);
            }
        });
    }
}
