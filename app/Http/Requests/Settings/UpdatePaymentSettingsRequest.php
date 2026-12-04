<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

final class UpdatePaymentSettingsRequest extends FormRequest
{
    /**
     * Authorize the payment settings update.
     *
     * Route middleware and application permissions must enforce the
     * existing administrator-only access policy.
     */
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->can('manage-payment-settings');
    }

    /**
     * Define validation rules for payment gateway configuration.
     *
     * Nullable credential fields permit gateways to remain unconfigured.
     * Environment fields are restricted to known values.
     */
    public function rules(): array
    {
        $rules = [];

        $enabledFields = [
            'is_manual_payment_mode_enabled',
            'is_bank_payment_mode_enabled',
//            'is_stripe_payment_mode_enabled',
//            'is_paypal_payment_mode_enabled',
//            'is_razorpay_payment_mode_enabled',
//            'is_mercadopago_payment_mode_enabled',
            'is_paystack_payment_mode_enabled',
//            'is_flutterwave_payment_mode_enabled',
//            'is_paytabs_payment_mode_enabled',
//            'is_skrill_payment_mode_enabled',
//            'is_coingate_payment_mode_enabled',
//            'is_payfast_payment_mode_enabled',
//            'is_tap_payment_mode_enabled',
//            'is_xendit_payment_mode_enabled',
//            'is_paytr_payment_mode_enabled',
//            'is_mollie_payment_mode_enabled',
//            'is_toyyibpay_payment_mode_enabled',
//            'is_benefit_payment_mode_enabled',
//            'is_iyzipay_payment_mode_enabled',
//            'is_aamarpay_payment_mode_enabled',
//            'is_midtrans_payment_mode_enabled',
//            'is_yookassa_payment_mode_enabled',
//            'is_nepalste_payment_mode_enabled',
//            'is_paiement_payment_mode_enabled',
//            'is_cinetpay_payment_mode_enabled',
//            'is_payhere_payment_mode_enabled',
//            'is_fedapay_payment_mode_enabled',
//            'is_authorizenet_payment_mode_enabled',
//            'is_khalti_payment_mode_enabled',
//            'is_easebuzz_payment_mode_enabled',
//            'is_ozow_payment_mode_enabled',
//            'is_cashfree_payment_mode_enabled',
        ];

        foreach ($enabledFields as $field) {
            $rules[$field] = ['sometimes', 'boolean'];
        }

        $credentialFields = [
//            'stripe_key',
//            'stripe_secret',
//            'paypal_client_id',
//            'paypal_secret_key',
            'bank_details',
//            'razorpay_key',
//            'razorpay_secret',
//            'mercadopago_access_token',
            'paystack_public_key',
            'paystack_secret_key',
//            'flutterwave_public_key',
//            'flutterwave_secret_key',
//            'paytabs_profile_id',
//            'paytabs_server_key',
//            'paytabs_region',
//            'skrill_merchant_id',
//            'skrill_secret_word',
//            'coingate_api_token',
//            'payfast_merchant_id',
//            'payfast_merchant_key',
//            'payfast_passphrase',
//            'tap_secret_key',
//            'xendit_api_key',
//            'paytr_merchant_id',
//            'paytr_merchant_key',
//            'paytr_merchant_salt',
//            'mollie_api_key',
//            'toyyibpay_category_code',
//            'toyyibpay_secret_key',
//            'benefit_secret_key',
//            'benefit_public_key',
//            'iyzipay_secret_key',
//            'iyzipay_public_key',
//            'aamarpay_store_id',
//            'aamarpay_signature',
//            'midtrans_secret_key',
//            'yookassa_shop_id',
//            'yookassa_secret_key',
//            'nepalste_secret_key',
//            'nepalste_public_key',
//            'paiement_merchant_id',
//            'cinetpay_site_id',
//            'cinetpay_api_key',
//            'cinetpay_secret_key',
//            'payhere_merchant_id',
//            'payhere_merchant_secret',
//            'payhere_app_id',
//            'payhere_app_secret',
//            'fedapay_secret_key',
//            'fedapay_public_key',
//            'authorizenet_merchant_id',
//            'authorizenet_transaction_key',
//            'khalti_secret_key',
//            'khalti_public_key',
//            'easebuzz_merchant_key',
//            'easebuzz_salt_key',
//            'easebuzz_environment',
//            'ozow_site_key',
//            'ozow_private_key',
//            'ozow_api_key',
//            'cashfree_secret_key',
//            'cashfree_public_key',
        ];

        foreach ($credentialFields as $field) {
            $rules[$field] = ['sometimes', 'nullable', 'string', 'max:10000'];
        }

        $modeFields = [
//            'paypal_mode',
//            'mercadopago_mode',
//            'paytabs_mode',
//            'coingate_mode',
//            'payfast_mode',
//            'benefit_mode',
//            'iyzipay_mode',
//            'midtrans_mode',
//            'nepalste_mode',
//            'payhere_mode',
//            'fedapay_mode',
//            'authorizenet_mode',
//            'ozow_mode',
//            'cashfree_mode',
        ];

        foreach ($modeFields as $field) {
            $rules[$field] = ['sometimes', 'required', 'in:sandbox,live'];
        }

        return $rules;
    }

    /**
     * Provide user-friendly validation messages.
     */
    public function messages(): array
    {
        return [
            '*.boolean' => 'The :attribute field must be true or false.',
            '*.string' => 'The :attribute field must be a valid string.',
            '*.max' => 'The :attribute field must not exceed :max characters.',
            '*.in' => 'The selected :attribute is invalid.',
            '*.required' => 'The :attribute field is required.',
        ];
    }

    /**
     * Normalize attribute names in validation errors.
     */
    public function attributes(): array
    {
        return [
            'bank_details' => 'bank details',
//            'stripe_secret' => 'Stripe secret key',
//            'paypal_secret_key' => 'PayPal secret key',
            'paystack_secret_key' => 'Paystack secret key',
        ];
    }
}
