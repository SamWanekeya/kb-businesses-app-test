import { PaymentMethod } from '@/types/payment';
import { usePage } from '@inertiajs/react';
import { Loader2 } from 'lucide-react';
import type { ReactNode } from 'react';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@components/CustomToast';
import BankTransferForm from '@components/Payment/BankTransferForm';
import PaystackPaymentForm from '@components/Payment/PaystackPaymentForm';
import { Button } from '@components/UserInterface/Button';
import { Card, CardContent } from '@components/UserInterface/Card';
import { Input } from '@components/UserInterface/Input';
import { Label } from '@components/UserInterface/Label';
import { formatCurrencySimple } from '@utils/Helpers/NumberFormatters';
import { formatSentenceCase } from '@utils/Helpers/StringFormatters';
import { route } from '@utils/Routes';

interface PaymentSettings {
    [key: string]: string | null | undefined;
}

interface PlanDetails {
    id: number;
    name: string;
    price: string | number;
    duration: string;
    paymentMethods?: PaymentSettings;
}

interface Discount {
    code: string;
    type: 'percentage' | 'fixed';
    value: number;
}

interface DiscountValidationResponse {
    valid: boolean;
    message?: string;
    discount?: Discount;
}

interface PaymentProcessorProps {
    plan: PlanDetails;
    billingCycle: 'monthly' | 'yearly';
    paymentMethods: PaymentMethod[];
    onSuccess: () => void;
    onCancel: () => void;
}

interface CommonPaymentProps {
    planId: number;
    discountCode: string;
    billingCycle: 'monthly' | 'yearly';
    onSuccess: () => void;
    onCancel: () => void;
}

/**
 * Handles subscription payment selection, discount validation, pricing, and
 * rendering of the configured payment provider.
 *
 * Responsibilities:
 * - Display the selected subscription and calculated price.
 * - Validate and apply subscription discounts.
 * - Allow the customer to select an enabled payment method.
 * - Render the payment form associated with the selected provider.
 * - Coordinate payment cancellation and completion with the parent modal.
 */
export default function PaymentProcessor({ plan, billingCycle, paymentMethods, onSuccess, onCancel }: PaymentProcessorProps) {
    const { t: translate } = useTranslation();
    const { csrfToken } = usePage().props;

    const [selectedPaymentMethod, setSelectedPaymentMethod] = useState('');
    const [discountCode, setDiscountCode] = useState('');
    const [appliedDiscount, setAppliedDiscount] = useState<Discount | null>(null);
    const [discountLoading, setDiscountLoading] = useState(false);
    const [showPaymentForm, setShowPaymentForm] = useState(false);

    const originalPrice = Number(plan.price);

    const discountAmount = appliedDiscount
        ? appliedDiscount.type === 'percentage'
            ? (originalPrice * appliedDiscount.value) / 100
            : appliedDiscount.value
        : 0;

    const finalPrice = Math.max(0, originalPrice - discountAmount);

    const enabledPaymentMethods = paymentMethods.filter((method) => method.enabled);

    /**
     * Validates and applies the entered discount code.
     */
    const handleApplyDiscount = useCallback(async () => {
        const normalizedDiscountCode = discountCode.trim();

        if (!normalizedDiscountCode) {
            toast.error(translate('Please enter a discount code'));
            return;
        }

        setDiscountLoading(true);

        const toastId = toast.loading(translate('Validating provided discount...'));

        try {
            const response = await fetch(route('subscriptions.discounts.validate'), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    discount_code: normalizedDiscountCode,
                    plan_id: plan.id,
                    amount: originalPrice,
                }),
            });

            const data = (await response.json()) as DiscountValidationResponse;

            toast.dismiss(toastId);

            if (response.ok && data.valid && data.discount) {
                setAppliedDiscount(data.discount);
                toast.success(translate('Discount applied successfully.'));
                return;
            }

            setAppliedDiscount(null);
            toast.error(data.message || translate('Invalid discount code'));
        } catch {
            toast.dismiss(toastId);
            setAppliedDiscount(null);
            toast.error(translate('Failed to validate discount'));
        } finally {
            setDiscountLoading(false);
        }
    }, [discountCode, csrfToken, originalPrice, plan.id, translate]);

    /**
     * Removes the currently applied discount.
     */
    const handleRemoveDiscount = useCallback(() => {
        setAppliedDiscount(null);
        setDiscountCode('');
    }, []);

    /**
     * Selects a payment method.
     */
    const handlePaymentMethodSelect = useCallback((methodId: string) => {
        setSelectedPaymentMethod(methodId);
    }, []);

    /**
     * Opens the selected payment provider.
     */
    const handlePayNow = useCallback(() => {
        if (!selectedPaymentMethod) {
            toast.error(translate('Please select a payment method'));
            return;
        }

        setShowPaymentForm(true);
    }, [selectedPaymentMethod, translate]);

    /**
     * Returns the customer to payment-method selection.
     */
    const handlePaymentCancel = useCallback(() => {
        setShowPaymentForm(false);
        setSelectedPaymentMethod('');
    }, []);

    /**
     * Renders the payment form for the currently selected provider.
     */
    const renderPaymentForm = (): ReactNode => {
        const paymentSettings = plan.paymentMethods ?? {};

        const commonProps: CommonPaymentProps = {
            planId: plan.id,
            discountCode,
            billingCycle,
            onSuccess,
            onCancel: handlePaymentCancel,
        };

        switch (selectedPaymentMethod) {
            case 'bank':
                return <BankTransferForm {...commonProps} planPrice={finalPrice} bankDetails={paymentSettings.bank_details || ''} />;

            case 'paystack':
                return (
                    <PaystackPaymentForm
                        {...commonProps}
                        planPrice={finalPrice}
                        paystackKey={paymentSettings.paystack_public_key || ''}
                        currency={paymentSettings.currency || 'USD'}
                    />
                );

            default:
                return null;
        }
    };

    if (showPaymentForm) {
        return <div className="space-y-4">{renderPaymentForm()}</div>;
    }

    return (
        <div className="space-y-7">
            {/* Selected plan */}
            <section aria-labelledby="checkout-plan-heading">
                <div className="mb-3">
                    <h2 id="checkout-plan-heading" className="text-foreground text-sm font-semibold">
                        {translate('Selected plan')}
                    </h2>
                </div>

                <Card className="border-border bg-card rounded-xl shadow-none">
                    <CardContent className="flex items-center justify-between gap-4 p-4 sm:p-5">
                        <div className="min-w-0">
                            <h3 className="text-foreground truncate font-semibold">{plan.name}</h3>

                            <p className="text-muted-foreground mt-1 text-sm">
                                {translate('Pay')} {translate(formatSentenceCase(billingCycle))}
                            </p>
                        </div>

                        <div className="shrink-0 text-right">
                            <p className="text-foreground text-xl font-semibold tracking-tight tabular-nums">
                                {formatCurrencySimple(originalPrice, 'USD', 'en-US')}
                            </p>
                        </div>
                    </CardContent>
                </Card>
            </section>

            {/* Payment methods */}
            <section aria-labelledby="payment-method-label" className="space-y-3">
                <div className="flex items-center justify-between gap-3">
                    <Label id="payment-method-label" className="text-foreground text-sm font-semibold">
                        {translate('Payment method')}
                    </Label>
                </div>

                {enabledPaymentMethods.length === 0 ? (
                    <div className="border-border bg-muted/30 rounded-lg border px-4 py-3">
                        <p className="text-muted-foreground text-sm">{translate('No payment methods available')}</p>
                    </div>
                ) : (
                    <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2" role="group" aria-labelledby="payment-method-label">
                        {enabledPaymentMethods.map((method) => {
                            const isSelected = selectedPaymentMethod === method.id;

                            return (
                                <button
                                    key={method.id}
                                    type="button"
                                    aria-pressed={isSelected}
                                    onClick={() => handlePaymentMethodSelect(method.id)}
                                    className={[
                                        'flex min-h-16 w-full items-center gap-3 rounded-xl border px-4 py-3 text-left',
                                        'transition-colors duration-150',
                                        'focus-visible:ring-ring focus-visible:ring-offset-background focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none',
                                        isSelected
                                            ? 'border-primary bg-primary/5'
                                            : 'border-border bg-card hover:border-foreground/20 hover:bg-muted/30',
                                    ].join(' ')}
                                >
                                    <span
                                        className={[
                                            'flex h-9 w-9 shrink-0 items-center justify-center rounded-lg',
                                            isSelected ? 'bg-primary/10 text-primary' : 'bg-muted text-muted-foreground',
                                        ].join(' ')}
                                        aria-hidden="true"
                                    >
                                        {method.icon}
                                    </span>

                                    <span
                                        className={['min-w-0 flex-1 text-sm font-medium', isSelected ? 'text-foreground' : 'text-foreground/90'].join(
                                            ' ',
                                        )}
                                    >
                                        {method.name}
                                    </span>

                                    <span
                                        className={[
                                            'flex h-4 w-4 shrink-0 items-center justify-center rounded-full border',
                                            isSelected ? 'border-primary' : 'border-muted-foreground/40',
                                        ].join(' ')}
                                        aria-hidden="true"
                                    >
                                        {isSelected && <span className="bg-primary h-2 w-2 rounded-full" />}
                                    </span>
                                </button>
                            );
                        })}
                    </div>
                )}
            </section>

            {/* Discount code */}
            <section aria-labelledby="discount-code-heading" className="space-y-3">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-start">
                    <div className="min-w-0 flex-1">
                        <Input
                            id="discount"
                            label={translate('Discount code')}
                            value={discountCode}
                            onChange={(event) => setDiscountCode(event.target.value)}
                            disabled={Boolean(appliedDiscount)}
                        />
                    </div>

                    {!appliedDiscount ? (
                        <Button
                            type="button"
                            size="lg"
                            variant="outline"
                            onClick={handleApplyDiscount}
                            disabled={!discountCode.trim() || discountLoading}
                            className="h-14"
                        >
                            {discountLoading ? (
                                <>
                                    <Loader2 aria-hidden="true" className="mr-2 h-4 w-4 animate-spin" />
                                    {translate('Apply')}
                                </>
                            ) : (
                                translate('Apply')
                            )}
                        </Button>
                    ) : (
                        <Button type="button" size="lg" variant="outline" onClick={handleRemoveDiscount} className="h-14">
                            {translate('Remove')}
                        </Button>
                    )}
                </div>

                {appliedDiscount && (
                    <div
                        className="flex items-center justify-between gap-3 rounded-lg border border-emerald-500/20 bg-emerald-500/5 px-3.5 py-3"
                        role="status"
                    >
                        <div className="min-w-0">
                            <p className="text-sm font-medium text-emerald-700 dark:text-emerald-400">{translate('Discount applied')}</p>

                            <p className="text-muted-foreground mt-0.5 truncate text-xs">{appliedDiscount.code}</p>
                        </div>

                        <span className="shrink-0 text-sm font-semibold text-emerald-700 tabular-nums dark:text-emerald-400">
                            {appliedDiscount.type === 'percentage'
                                ? `${appliedDiscount.value}%`
                                : formatCurrencySimple(appliedDiscount.value, 'USD', 'en-US')}
                        </span>
                    </div>
                )}
            </section>

            {/* Order summary */}
            <section aria-labelledby="order-summary-heading">
                <Card className="border-border bg-card rounded-xl shadow-none">
                    <CardContent className="p-4 sm:p-5">
                        <h2 id="order-summary-heading" className="text-foreground text-sm font-semibold">
                            {translate('Order summary')}
                        </h2>

                        <dl className="mt-5 space-y-3">
                            <div className="flex items-center justify-between gap-4 text-sm">
                                <dt className="text-muted-foreground">{translate('Subtotal')}</dt>

                                <dd className="text-foreground font-medium tabular-nums">{formatCurrencySimple(originalPrice, 'USD', 'en-US')}</dd>
                            </div>

                            {appliedDiscount && (
                                <div className="flex items-center justify-between gap-4 text-sm">
                                    <dt className="text-muted-foreground">{translate('Discount')}</dt>

                                    <dd className="font-medium text-emerald-700 tabular-nums dark:text-emerald-400">
                                        −{formatCurrencySimple(discountAmount, 'USD', 'en-US')}
                                    </dd>
                                </div>
                            )}
                        </dl>

                        <div className="border-border mt-5 border-t pt-4">
                            <div className="flex items-end justify-between gap-4">
                                <div>
                                    <p className="text-foreground text-sm font-semibold">{translate('Total')}</p>
                                </div>

                                <p className="text-foreground text-2xl font-semibold tracking-tight tabular-nums">
                                    {formatCurrencySimple(finalPrice, 'USD', 'en-US')}
                                </p>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </section>

            {/* Checkout actions */}
            <footer className="flex flex-col-reverse gap-3 sm:flex-row">
                <Button type="button" size="lg" variant="outline" onClick={onCancel} className="w-full">
                    {translate('Cancel')}
                </Button>

                <Button type="button" size="lg" onClick={handlePayNow} disabled={enabledPaymentMethods.length === 0} className="w-full">
                    {translate('Pay now')}
                </Button>
            </footer>
        </div>
    );
}
