<?php

namespace App\Services\Settings;

use Illuminate\Support\Facades\DB;

class SalesOrderTemplateSettingsService
{
    /**
     * Update the sales order template settings for an organization.
     *
     * The QR setting is stored as 'on' or 'off' to preserve the
     * existing settings format.
     *
     * @param array{
     *     sales_order_template: string,
     *     sales_order_color: string,
     *     sales_order_qr_enabled?: bool|int|string|null,
     *     sales_order_logo_id?: int|string|null
     * } $validated
     * @param int|string|null $creatorId
     */
    public function updateSettings(array $validated, int|string|null $creatorId): void
    {
        $settings = [
            'sales_order_template' => $validated['sales_order_template'],
            'sales_order_color' => $validated['sales_order_color'],
            'sales_order_qr_enabled' => filter_var(
                $validated['sales_order_qr_enabled'] ?? false,
                FILTER_VALIDATE_BOOLEAN
            ) ? 'on' : 'off',
            'sales_order_logo_id' => $validated['sales_order_logo_id'] ?? null,
        ];

        DB::transaction(function () use ($settings, $creatorId): void {
            foreach ($settings as $key => $value) {
                updateSetting($key, $value, $creatorId);
            }
        });
    }
}
