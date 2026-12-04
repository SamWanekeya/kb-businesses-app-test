import { toast } from '@components/CustomToast';
import { Button } from '@components/UserInterface/Button';
import { Card, CardContent, CardHeader, CardTitle } from '@components/UserInterface/Card';
import { Input } from '@components/UserInterface/Input';
import { Label } from '@components/UserInterface/Label';
import { router } from '@inertiajs/react';
import { route } from '@utils/Routes';
import { Loader2, Wallet } from 'lucide-react';
import { useState } from 'react';
import { useTranslation } from 'react-i18next';

interface SkrillPaymentFormProps {
    planId: number;
    discountCode: string;
    billingCycle: 'monthly' | 'yearly';
    planPrice: number;
    skrillMerchantId: string;
    currency: string;
    onSuccess: () => void;
    onCancel: () => void;
}

export function SkrillPaymentForm({
    planId,
    discountCode,
    billingCycle,
    planPrice,
    skrillMerchantId,
    currency,
    onSuccess,
    onCancel,
}: SkrillPaymentFormProps) {
    const { t: translate } = useTranslation();
    const [isProcessing, setIsProcessing] = useState(false);
    const [email, setEmail] = useState('');

    const handleSubmit = async (e: React.SyntheticEvent<HTMLFormElement>) => {
        e.preventDefault();

        if (!email) {
            toast.error(translate('Please enter your email address'));
            return;
        }

        setIsProcessing(true);

        try {
            // Simulate Skrill payment processing
            const paymentData = {
                plan_id: planId,
                billing_cycle: billingCycle,
                discount_code: discountCode || null,
                payment_id: `skrill_${Date.now()}`,
                transaction_id: `txn_${Date.now()}`,
                email: email,
            };

            router.post(route('subscriptions.skrill.payment'), paymentData, {
                onSuccess: () => {
                    toast.success(translate('Payment successful!'));
                    onSuccess();
                },
                onError: (errors) => {
                    toast.error(translate('Payment failed. Please try again.'));
                },
                onFinish: () => {
                    setIsProcessing(false);
                },
            });
        } catch (error) {
            toast.error(translate('Payment failed. Please try again.'));
            setIsProcessing(false);
        }
    };

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2">
                    <Wallet className="h-5 w-5" />
                    {translate('Skrill payment')}
                </CardTitle>
            </CardHeader>
            <CardContent>
                <form autoComplete="off" onSubmit={handleSubmit} className="space-y-4">
                    <div className="space-y-2">
                        <Label htmlFor="email">{translate('Email address')}</Label>
                        <Input
                            inputIdentifier="email"
                            inputType="email"
                            inputMode="email"
                            value={email}
                            onChange={(e) => {
                                setEmail(e.target.value);
                            }}
                            required
                        />
                        <p className="text-foreground/75 text-xs">{translate('You will be redirected to Skrill to complete the payment')}</p>
                    </div>

                    <div className="flex gap-3 pt-4">
                        <Button type="button" variant="outline" onClick={onCancel} className="flex-1">
                            {translate('Cancel')}
                        </Button>
                        <Button type="submit" disabled={isProcessing} className="flex-1">
                            {isProcessing ? (
                                <>
                                    <Loader2 className="mr-2 h-4 w-4 animate-spin" />
                                    {translate('Processing...')}
                                </>
                            ) : (
                                translate('Pay {{amount}}', { amount: `${currency} ${planPrice}` })
                            )}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    );
}
