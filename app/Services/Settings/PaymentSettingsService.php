<?php

declare(strict_types=1);

namespace App\Services\Settings;

use Illuminate\Validation\ValidationException;

final class PaymentSettingsService
{
    /**
     * Configuration keys that may be returned to the frontend.
     *
     * Secret keys must never be added to this allowlist.
     *
     * @var list<string>
     */
    private const array FRONTEND_KEYS = [
        'is_manual_payment_mode_enabled',
        'is_bank_payment_mode_enabled',
//        'is_stripe_payment_mode_enabled',
//        'is_paypal_payment_mode_enabled',
//        'is_razorpay_payment_mode_enabled',
//        'is_mercadopago_payment_mode_enabled',
        'is_paystack_payment_mode_enabled',
//        'is_flutterwave_payment_mode_enabled',
//        'is_paytabs_payment_mode_enabled',
//        'is_skrill_payment_mode_enabled',
//        'is_coingate_payment_mode_enabled',
//        'is_payfast_payment_mode_enabled',
//        'is_tap_payment_mode_enabled',
//        'is_xendit_payment_mode_enabled',
//        'is_paytr_payment_mode_enabled',
//        'is_mollie_payment_mode_enabled',
//        'is_toyyibpay_payment_mode_enabled',
//        'is_benefit_payment_mode_enabled',
//        'is_iyzipay_payment_mode_enabled',
//        'is_aamarpay_payment_mode_enabled',
//        'is_midtrans_payment_mode_enabled',
//        'is_yookassa_payment_mode_enabled',
//        'is_nepalste_payment_mode_enabled',
//        'is_paiement_payment_mode_enabled',
//        'is_cinetpay_payment_mode_enabled',
//        'is_payhere_payment_mode_enabled',
//        'is_fedapay_payment_mode_enabled',
//        'is_authorizenet_payment_mode_enabled',
//        'is_khalti_payment_mode_enabled',
//        'is_easebuzz_payment_mode_enabled',
//        'is_ozow_payment_mode_enabled',
//        'is_cashfree_payment_mode_enabled',

//        'paypal_mode',
//        'mercadopago_mode',
//        'paytabs_mode',
//        'coingate_mode',
//        'payfast_mode',
//        'benefit_mode',
//        'iyzipay_mode',
//        'midtrans_mode',
//        'nepalste_mode',
//        'payhere_mode',
//        'fedapay_mode',
//        'authorizenet_mode',
//        'ozow_mode',
//        'cashfree_mode',

//        'stripe_key',
//        'razorpay_key',
        'paystack_public_key',
//        'flutterwave_public_key',
//        'khalti_public_key',
//        'cashfree_public_key',
//        'iyzipay_public_key',
//        'benefit_public_key',
//        'fedapay_public_key',
//        'nepalste_public_key',
//        'paypal_client_id',
//        'toyyibpay_category_code',
//        'aamarpay_store_id',
//        'authorizenet_merchant_id',
//        'cinetpay_site_id',
//        'easebuzz_merchant_key',
//        'ozow_site_key',
//        'paiement_merchant_id',
//        'payfastMerchantId',
//        'payhere_merchant_id',
//        'paytr_merchant_id',
//        'skrill_merchant_id',
//        'yookassa_shop_id',
        'bank_details',
    ];

    /**
     * Boolean configuration flags accepted from the settings form.
     *
     * @var list<string>
     */
    private const array ENABLED_FIELDS = [
        'is_manual_payment_mode_enabled',
        'is_bank_payment_mode_enabled',
//        'is_stripe_payment_mode_enabled',
//        'is_paypal_payment_mode_enabled',
//        'is_razorpay_payment_mode_enabled',
//        'is_mercadopago_payment_mode_enabled',
        'is_paystack_payment_mode_enabled',
//        'is_flutterwave_payment_mode_enabled',
//        'is_paytabs_payment_mode_enabled',
//        'is_skrill_payment_mode_enabled',
//        'is_coingate_payment_mode_enabled',
//        'is_payfast_payment_mode_enabled',
//        'is_tap_payment_mode_enabled',
//        'is_xendit_payment_mode_enabled',
//        'is_paytr_payment_mode_enabled',
//        'is_mollie_payment_mode_enabled',
//        'is_toyyibpay_payment_mode_enabled',
//        'is_benefit_payment_mode_enabled',
//        'is_iyzipay_payment_mode_enabled',
//        'is_aamarpay_payment_mode_enabled',
//        'is_midtrans_payment_mode_enabled',
//        'is_yookassa_payment_mode_enabled',
//        'is_nepalste_payment_mode_enabled',
//        'is_paiement_payment_mode_enabled',
//        'is_cinetpay_payment_mode_enabled',
//        'is_payhere_payment_mode_enabled',
//        'is_fedapay_payment_mode_enabled',
//        'is_authorizenet_payment_mode_enabled',
//        'is_khalti_payment_mode_enabled',
//        'is_easebuzz_payment_mode_enabled',
//        'is_ozow_payment_mode_enabled',
//        'is_cashfree_payment_mode_enabled',
    ];

    /**
     * Fields whose absence should not cause undefined-key errors.
     *
     * @var list<string>
     */
    private const array CONFIG_FIELDS = [
//        'stripe_key', 'stripe_secret',
//        'paypal_client_id', 'paypal_secret_key',
        'bank_details',
//        'razorpay_key', 'razorpay_secret',
//        'mercadopago_access_token',
        'paystack_public_key', 'paystack_secret_key',
//        'flutterwave_public_key', 'flutterwave_secret_key',
//        'paytabs_profile_id', 'paytabs_server_key', 'paytabs_region',
//        'skrill_merchant_id', 'skrill_secret_word',
//        'coingate_api_token',
//        'payfast_merchant_id', 'payfast_merchant_key', 'payfast_passphrase',
//        'tap_secret_key', 'xendit_api_key',
//        'paytr_merchant_id', 'paytr_merchant_key', 'paytr_merchant_salt',
//        'mollie_api_key',
//        'toyyibpay_category_code', 'toyyibpay_secret_key',
//        'benefit_secret_key', 'benefit_public_key',
//        'iyzipay_secret_key', 'iyzipay_public_key',
//        'aamarpay_store_id', 'aamarpay_signature',
//        'midtrans_secret_key',
//        'yookassa_shop_id', 'yookassa_secret_key',
//        'nepalste_secret_key', 'nepalste_public_key',
//        'paiement_merchant_id',
//        'cinetpay_site_id', 'cinetpay_api_key', 'cinetpay_secret_key',
//        'payhere_merchant_id', 'payhere_merchant_secret',
//        'payhere_app_id', 'payhere_app_secret',
//        'fedapay_secret_key', 'fedapay_public_key',
//        'authorizenet_merchant_id', 'authorizenet_transaction_key',
//        'khalti_secret_key', 'khalti_public_key',
//        'easebuzz_merchant_key', 'easebuzz_salt_key', 'easebuzz_environment',
//        'ozow_site_key', 'ozow_private_key', 'ozow_api_key',
//        'cashfree_secret_key', 'cashfree_public_key',
    ];

    /**
     * Filter sensitive settings using an explicit frontend allowlist.
     *
     * @param array<string, mixed> $settings
     *
     * @return array<string, mixed>
     */
    public function filterSensitiveData(array $settings): array
    {
        return array_intersect_key(
            $settings,
            array_flip(self::FRONTEND_KEYS),
        );
    }

    /**
     * Validate and persist submitted payment configuration.
     *
     * Missing enablement flags are treated as false to preserve normal
     * HTML form checkbox behavior. All writes use existing setting helpers.
     *
     * @param array<string, mixed> $validated
     * @param array<string, mixed> $input
     */
    public function update(array $validated, array $input): void
    {
        $settings = [];

        foreach (self::ENABLED_FIELDS as $field) {
            $settings[$field] = filter_var(
                $input[$field] ?? false,
                FILTER_VALIDATE_BOOLEAN,
            );
        }

        foreach (self::CONFIG_FIELDS as $field) {
            $settings[$field] = $validated[$field] ?? null;
        }

        foreach (self::modeDefaults() as $field => $default) {
            $settings[$field] = $validated[$field] ?? $default;
        }

        $this->validateEnabledPaymentMethods($settings);

        foreach ($settings as $key => $value) {
            updatePaymentSetting($key, $value);
        }
    }

    /**
     * Default environment modes for gateways that support sandbox/live.
     *
     * @return array<string, string>
     */
    private static function modeDefaults(): array
    {
        return [
//            'paypal_mode' => 'sandbox',
//            'mercadopago_mode' => 'sandbox',
//            'paytabs_mode' => 'sandbox',
//            'coingate_mode' => 'sandbox',
//            'payfast_mode' => 'sandbox',
//            'benefit_mode' => 'sandbox',
//            'iyzipay_mode' => 'sandbox',
//            'midtrans_mode' => 'sandbox',
//            'nepalste_mode' => 'sandbox',
//            'payhere_mode' => 'sandbox',
//            'fedapay_mode' => 'sandbox',
//            'authorizenet_mode' => 'sandbox',
//            'ozow_mode' => 'sandbox',
//            'cashfree_mode' => 'sandbox',
        ];
    }

    /**
     * Validate the required configuration for enabled payment methods.
     *
     * @param array<string, mixed> $settings
     */
    private function validateEnabledPaymentMethods(array $settings): void
    {
        $gateways = [
//            'stripe' => [
//                'flag' => 'is_stripe_payment_mode_enabled',
//                'config' => [
//                    'key' => 'stripe_key',
//                    'secret' => 'stripe_secret',
//                ],
//            ],
//            'paypal' => [
//                'flag' => 'is_paypal_payment_mode_enabled',
//                'config' => [
//                    'client_id' => 'paypal_client_id',
//                    'secret' => 'paypal_secret_key',
//                ],
//            ],
//            'razorpay' => [
//                'flag' => 'is_razorpay_payment_mode_enabled',
//                'config' => [
//                    'key' => 'razorpay_key',
//                    'secret' => 'razorpay_secret',
//                ],
//            ],
//            'mercadopago' => [
//                'flag' => 'is_mercadopago_payment_mode_enabled',
//                'config' => ['access_token' => 'mercadopago_access_token'],
//            ],
            'paystack' => [
                'flag' => 'is_paystack_payment_mode_enabled',
                'config' => [
                    'public_key' => 'paystack_public_key',
                    'secret_key' => 'paystack_secret_key',
                ],
            ],
//            'flutterwave' => [
//                'flag' => 'is_flutterwave_payment_mode_enabled',
//                'config' => [
//                    'public_key' => 'flutterwave_public_key',
//                    'secret_key' => 'flutterwave_secret_key',
//                ],
//            ],
            'bank' => [
                'flag' => 'is_bank_payment_mode_enabled',
                'config' => ['bank_details' => 'bank_details'],
            ],
//            'paytabs' => [
//                'flag' => 'is_paytabs_payment_mode_enabled',
//                'config' => [
//                    'server_key' => 'paytabs_server_key',
//                    'profile_id' => 'paytabs_profile_id',
//                    'region' => 'paytabs_region',
//                ],
//            ],
//            'skrill' => [
//                'flag' => 'is_skrill_payment_mode_enabled',
//                'config' => [
//                    'merchant_id' => 'skrill_merchant_id',
//                    'secret_word' => 'skrill_secret_word',
//                ],
//            ],
//            'coingate' => [
//                'flag' => 'is_coingate_payment_mode_enabled',
//                'config' => ['api_token' => 'coingate_api_token'],
//            ],
//            'payfast' => [
//                'flag' => 'is_payfast_payment_mode_enabled',
//                'config' => [
//                    'merchant_id' => 'payfast_merchant_id',
//                    'merchant_key' => 'payfast_merchant_key',
//                ],
//            ],
//            'tap' => [
//                'flag' => 'is_tap_payment_mode_enabled',
//                'config' => ['secret_key' => 'tap_secret_key'],
//            ],
//            'xendit' => [
//                'flag' => 'is_xendit_payment_mode_enabled',
//                'config' => ['api_key' => 'xendit_api_key'],
//            ],
//            'paytr' => [
//                'flag' => 'is_paytr_payment_mode_enabled',
//                'config' => [
//                    'merchant_id' => 'paytr_merchant_id',
//                    'merchant_key' => 'paytr_merchant_key',
//                    'merchant_salt' => 'paytr_merchant_salt',
//                ],
//            ],
//            'mollie' => [
//                'flag' => 'is_mollie_payment_mode_enabled',
//                'config' => ['api_key' => 'mollie_api_key'],
//            ],
//            'toyyibpay' => [
//                'flag' => 'is_toyyibpay_payment_mode_enabled',
//                'config' => [
//                    'category_code' => 'toyyibpay_category_code',
//                    'secret_key' => 'toyyibpay_secret_key',
//                ],
//            ],
//            'cashfree' => [
//                'flag' => 'is_cashfree_payment_mode_enabled',
//                'config' => [
//                    'public_key' => 'cashfree_public_key',
//                    'secret_key' => 'cashfree_secret_key',
//                ],
//            ],
//            'ozow' => [
//                'flag' => 'is_ozow_payment_mode_enabled',
//                'config' => [
//                    'site_key' => 'ozow_site_key',
//                    'private_key' => 'ozow_private_key',
//                ],
//            ],
//            'easebuzz' => [
//                'flag' => 'is_easebuzz_payment_mode_enabled',
//                'config' => [
//                    'merchant_key' => 'easebuzz_merchant_key',
//                    'salt_key' => 'easebuzz_salt_key',
//                ],
//            ],
//            'khalti' => [
//                'flag' => 'is_khalti_payment_mode_enabled',
//                'config' => [
//                    'public_key' => 'khalti_public_key',
//                    'secret_key' => 'khalti_secret_key',
//                ],
//            ],
//            'authorizenet' => [
//                'flag' => 'is_authorizenet_payment_mode_enabled',
//                'config' => [
//                    'merchant_id' => 'authorizenet_merchant_id',
//                    'transaction_key' => 'authorizenet_transaction_key',
//                ],
//            ],
//            'fedapay' => [
//                'flag' => 'is_fedapay_payment_mode_enabled',
//                'config' => [
//                    'public_key' => 'fedapay_public_key',
//                    'secret_key' => 'fedapay_secret_key',
//                ],
//            ],
//            'payhere' => [
//                'flag' => 'is_payhere_payment_mode_enabled',
//                'config' => [
//                    'merchant_id' => 'payhere_merchant_id',
//                    'merchant_secret' => 'payhere_merchant_secret',
//                ],
//            ],
//            'cinetpay' => [
//                'flag' => 'is_cinetpay_payment_mode_enabled',
//                'config' => [
//                    'site_id' => 'cinetpay_site_id',
//                    'api_key' => 'cinetpay_api_key',
//                ],
//            ],
//            'paiement' => [
//                'flag' => 'is_paiement_payment_mode_enabled',
//                'config' => ['merchant_id' => 'paiement_merchant_id'],
//            ],
//            'nepalste' => [
//                'flag' => 'is_nepalste_payment_mode_enabled',
//                'config' => [
//                    'public_key' => 'nepalste_public_key',
//                    'secret_key' => 'nepalste_secret_key',
//                ],
//            ],
//            'yookassa' => [
//                'flag' => 'is_yookassa_payment_mode_enabled',
//                'config' => [
//                    'shop_id' => 'yookassa_shop_id',
//                    'secret_key' => 'yookassa_secret_key',
//                ],
//            ],
//            'midtrans' => [
//                'flag' => 'is_midtrans_payment_mode_enabled',
//                'config' => ['secret_key' => 'midtrans_secret_key'],
//            ],
//            'aamarpay' => [
//                'flag' => 'is_aamarpay_payment_mode_enabled',
//                'config' => [
//                    'store_id' => 'aamarpay_store_id',
//                    'signature' => 'aamarpay_signature',
//                ],
//            ],
//            'iyzipay' => [
//                'flag' => 'is_iyzipay_payment_mode_enabled',
//                'config' => [
//                    'public_key' => 'iyzipay_public_key',
//                    'secret_key' => 'iyzipay_secret_key',
//                ],
//            ],
//            'benefit' => [
//                'flag' => 'is_benefit_payment_mode_enabled',
//                'config' => [
//                    'public_key' => 'benefit_public_key',
//                    'secret_key' => 'benefit_secret_key',
//                ],
//            ],
        ];

        $errors = [];

        foreach ($gateways as $gateway => $definition) {
            if (!$settings[$definition['flag']]) {
                continue;
            }

            $config = [];

            foreach ($definition['config'] as $name => $field) {
                $config[$name] = $settings[$field] ?? null;
            }

            $result = validatePaymentMethodConfig($gateway, $config);

            if (!$result['valid']) {
                $errors = array_merge($errors, $result['errors']);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages([
                'payment_methods' => $errors,
            ]);
        }
    }
}
