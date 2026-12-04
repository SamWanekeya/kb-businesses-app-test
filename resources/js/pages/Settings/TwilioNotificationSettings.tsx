import { router } from '@inertiajs/react';
import { Bell, BellOff, CheckCircle2, KeyRound, MessageSquare, Send } from 'lucide-react';
import React, { useCallback, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@components/CustomToast';
import SettingsSection from '@components/SettingsSection';
import { Button } from '@components/UserInterface/Button';
import { Input } from '@components/UserInterface/Input';
import { Label } from '@components/UserInterface/Label';
import { Switch } from '@components/UserInterface/Switch';
import { route } from '@utils/Routes';

interface NotificationItem {
    name: string;
    label: string;
    description?: string;
}

interface TwilioSettings {
    twilio_sid: string;
    twilio_token: string;
    twilio_from: string;
}

interface TestSMSResult {
    success: boolean;
    message: string;
}

type NotificationSettings = Record<string, boolean>;

type FormSubmitEvent = Parameters<NonNullable<React.ComponentProps<'form'>['onSubmit']>>[0];

/**
 * TwilioNotificationSettings
 *
 * Manages Twilio SMS integration credentials, notification preferences,
 * and connection testing.
 *
 * Responsibilities:
 * - Configure Twilio account credentials.
 * - Retrieve available SMS notification types and preferences.
 * - Enable or disable individual SMS notifications.
 * - Persist integration settings through Inertia.
 * - Send test SMS messages to verify the integration.
 *
 * Architecture:
 * - Keeps configuration, notification preferences, and test state local.
 * - Loads independent configuration resources concurrently.
 * - Uses native fetch for read operations and Inertia for mutations.
 * - Preserves existing backend routes and request payload structures.
 * - Uses independent forms for configuration and SMS testing to prevent
 *   invalid nested form markup.
 *
 * Accessibility:
 * - Uses semantic forms, sections, headings, and fieldsets.
 * - Associates form controls with descriptive labels.
 * - Provides accessible loading and error announcements.
 * - Maintains keyboard navigation and visible focus states.
 *
 * Performance:
 * - Uses functional state updates to avoid stale closures.
 * - Memoizes event handlers where beneficial.
 * - Avoids unnecessary component abstractions.
 * - Cancels pending requests when the component unmounts.
 *
 * Security:
 * - Treats the Twilio authentication token as sensitive configuration.
 * - Does not expose credentials in the interface beyond the password input.
 *
 * Extension points:
 * - Supports additional SMS notification types.
 * - Can accommodate delivery status and message history.
 * - Can be extended with richer integration health information.
 */
export default function TwilioNotificationSettings() {
    const { t: translate } = useTranslation();

    // State
    const [notifications, setNotifications] = useState<NotificationSettings>({});
    const [availableNotifications, setAvailableNotifications] = useState<NotificationItem[]>([]);

    const [twilioSettings, setTwilioSettings] = useState<TwilioSettings>({
        twilio_sid: '',
        twilio_token: '',
        twilio_from: '',
    });

    const [testPhone, setTestPhone] = useState('');
    const [testSMSResult, setTestSMSResult] = useState<TestSMSResult | null>(null);

    const [isLoading, setIsLoading] = useState(true);
    const [loadError, setLoadError] = useState(false);
    const [isSendingSMS, setIsSendingSMS] = useState(false);
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        const controller = new AbortController();

        /**
         * Loads Twilio credentials, notification preferences,
         * and available notification types concurrently.
         */
        const loadSettings = async () => {
            setIsLoading(true);
            setLoadError(false);

            try {
                const headers = {
                    Accept: 'application/json',
                };

                const [availableResponse, notificationsResponse, configResponse] = await Promise.all([
                    fetch(route('settings.twilio-notifications.available'), {
                        headers,
                        signal: controller.signal,
                    }),
                    fetch(route('settings.twilio-notifications.get'), {
                        headers,
                        signal: controller.signal,
                    }),
                    fetch(route('settings.twilio-config.get'), {
                        headers,
                        signal: controller.signal,
                    }),
                ]);

                if (!availableResponse.ok || !notificationsResponse.ok || !configResponse.ok) {
                    throw new Error('Unable to load Twilio settings.');
                }

                const [availableData, notificationsData, configData] = await Promise.all([
                    availableResponse.json() as Promise<NotificationItem[]>,
                    notificationsResponse.json() as Promise<NotificationSettings>,
                    configResponse.json() as Promise<TwilioSettings>,
                ]);

                if (
                    !Array.isArray(availableData) ||
                    !notificationsData ||
                    typeof notificationsData !== 'object' ||
                    Array.isArray(notificationsData) ||
                    !configData ||
                    typeof configData !== 'object' ||
                    Array.isArray(configData)
                ) {
                    throw new Error('Invalid Twilio configuration response.');
                }

                setAvailableNotifications(availableData);
                setNotifications(notificationsData);

                setTwilioSettings({
                    twilio_sid: configData.twilio_sid ?? '',
                    twilio_token: configData.twilio_token ?? '',
                    twilio_from: configData.twilio_from ?? '',
                });
            } catch (error) {
                if (error instanceof Error && error.name === 'AbortError') {
                    return;
                }

                setLoadError(true);

                toast.error(translate('Unable to load Twilio settings. Please try again.'));
            } finally {
                if (!controller.signal.aborted) {
                    setIsLoading(false);
                }
            }
        };

        void loadSettings();

        return () => {
            controller.abort();
        };
    }, [translate]);

    /**
     * Updates an individual SMS notification preference.
     */
    const handleToggle = useCallback((key: string, enabled: boolean) => {
        setNotifications((previous) => ({
            ...previous,
            [key]: enabled,
        }));
    }, []);

    /**
     * Updates an individual Twilio configuration field.
     */
    const handleConfigChange = useCallback((key: keyof TwilioSettings, value: string) => {
        setTwilioSettings((previous) => ({
            ...previous,
            [key]: value,
        }));
    }, []);

    /**
     * Persists Twilio credentials and notification preferences.
     *
     * Preserves the existing combined request payload and endpoint.
     */
    const handleSave = useCallback(
        (event: FormSubmitEvent) => {
            event.preventDefault();

            if (processing || isLoading || loadError || isSendingSMS) {
                return;
            }

            setProcessing(true);

            const data = {
                ...notifications,
                ...twilioSettings,
            };

            const toastId = toast.loading(translate('Saving Twilio settings...'));

            router.post(route('settings.twilio-notifications.update'), data, {
                preserveScroll: true,

                onSuccess: () => {
                    toast.dismiss(toastId);
                },

                onError: (errors) => {
                    toast.dismiss(toastId);

                    Object.values(errors).forEach((message) => {
                        toast.error(translate(message));
                    });
                },

                onFinish: () => {
                    setProcessing(false);
                    toast.dismiss(toastId);
                },
            });
        },
        [isLoading, isSendingSMS, loadError, notifications, processing, translate, twilioSettings],
    );

    // SMS testing

    /**
     * Sends a test SMS to the specified phone number.
     *
     * Uses the existing SMS testing endpoint and request payload.
     */
    const handleTestSMS = useCallback(
        (event: FormSubmitEvent) => {
            event.preventDefault();

            if (isSendingSMS || processing || !testPhone.trim() || isLoading || loadError) {
                return;
            }

            setIsSendingSMS(true);
            setTestSMSResult(null);

            const toastId = toast.loading(translate('Sending test SMS...'));

            router.post(
                route('settings.sms.test'),
                {
                    phone: testPhone.trim(),
                },
                {
                    preserveScroll: true,

                    onSuccess: () => {
                        toast.dismiss(toastId);
                    },

                    onError: (errors) => {
                        toast.dismiss(toastId);

                        Object.values(errors).forEach((message) => {
                            toast.error(translate(message));
                        });
                    },

                    onFinish: () => {
                        setIsSendingSMS(false);
                        toast.dismiss(toastId);
                    },
                },
            );
        },
        [isLoading, isSendingSMS, loadError, processing, testPhone, translate],
    );

    // Derived state

    const enabledCount = availableNotifications.filter((item) => notifications[item.name] === true).length;

    const totalCount = availableNotifications.length;

    return (
        <SettingsSection
            title={translate('Twilio')}
            description={translate('Configure Twilio to deliver SMS notifications and communications.')}
            action={
                <Button type="submit" form="twilio-settings-form" disabled={processing || isLoading || loadError || isSendingSMS} size="lg">
                    {processing ? translate('Saving...') : translate('Save changes')}
                </Button>
            }
        >
            <div aria-hidden="true" className="border-border border-t" />

            {/* Loading state */}
            {isLoading && (
                <div
                    role="status"
                    aria-live="polite"
                    className="border-border bg-card flex items-center justify-center gap-3 rounded-xl border px-4 py-12"
                >
                    <span className="border-primary/30 border-t-primary size-5 animate-spin rounded-full border-2 motion-reduce:animate-none" />

                    <p className="text-muted-foreground text-sm">{translate('Loading Twilio settings...')}</p>
                </div>
            )}

            {/* Error state */}
            {!isLoading && loadError && (
                <div
                    role="alert"
                    className="border-destructive/30 bg-destructive/5 flex flex-col items-center gap-3 rounded-xl border px-4 py-10 text-center"
                >
                    <div className="bg-background flex size-11 items-center justify-center rounded-full">
                        <BellOff className="text-destructive size-5" aria-hidden="true" />
                    </div>

                    <div className="space-y-1">
                        <p className="text-foreground text-sm font-medium">{translate('Unable to load Twilio settings')}</p>

                        <p className="text-muted-foreground text-sm">
                            {translate('Something went wrong while retrieving your Twilio configuration.')}
                        </p>
                    </div>

                    <Button type="button" variant="outline" onClick={() => window.location.reload()}>
                        {translate('Try again')}
                    </Button>
                </div>
            )}

            {/* Main configuration */}
            {!isLoading && !loadError && (
                <div className="grid grid-cols-1 gap-6 py-2 2xl:grid-cols-3">
                    {/* Configuration form */}
                    <div className="min-w-0 space-y-7 2xl:col-span-2">
                        <form autoComplete="off" id="twilio-settings-form" onSubmit={handleSave} aria-busy={processing} className="space-y-7">
                            {/* Account credentials */}
                            <section aria-labelledby="twilio-credentials-heading" className="space-y-4">
                                <div className="flex items-start gap-3">
                                    <div className="bg-primary/10 text-primary flex size-9 shrink-0 items-center justify-center rounded-full">
                                        <KeyRound className="size-[18px]" aria-hidden="true" />
                                    </div>

                                    <div>
                                        <h3 id="twilio-credentials-heading" className="text-foreground text-sm font-semibold">
                                            {translate('Account credentials')}
                                        </h3>

                                        <p className="text-muted-foreground mt-1 text-sm">
                                            {translate('Enter your Twilio account details to configure SMS communications.')}
                                        </p>
                                    </div>
                                </div>

                                <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                                    <div className="space-y-2">
                                        <Input
                                            inputIdentifier="twilio_sid"
                                            value={twilioSettings.twilio_sid}
                                            label={translate('Account SID')}
                                            autoComplete="off"
                                            onChange={(event) => handleConfigChange('twilio_sid', event.currentTarget.value)}
                                        />
                                    </div>

                                    <div className="space-y-2">
                                        <Input
                                            inputIdentifier="twilio_token"
                                            label={translate('Auth token')}
                                            inputType="password"
                                            value={twilioSettings.twilio_token}
                                            autoComplete="new-password"
                                            onChange={(event) => handleConfigChange('twilio_token', event.currentTarget.value)}
                                        />
                                    </div>

                                    <div className="space-y-2 md:col-span-2">
                                        <Input
                                            inputIdentifier="twilio_from"
                                            label={translate('From phone number')}
                                            value={twilioSettings.twilio_from}
                                            inputType="tel"
                                            inputMode="tel"
                                            autoComplete="tel"
                                            onChange={(event) => handleConfigChange('twilio_from', event.currentTarget.value)}
                                        />
                                    </div>
                                </div>
                            </section>

                            {/* SMS notification preferences */}
                            <section aria-labelledby="twilio-notifications-heading" className="border-border space-y-5 border-t pt-6">
                                <div className="flex items-start gap-3">
                                    <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-full">
                                        <Bell className="size-[18px]" aria-hidden="true" />
                                    </div>

                                    <div className="min-w-0 space-y-1">
                                        <h3 id="twilio-notifications-heading" className="text-foreground text-sm font-semibold">
                                            {translate('SMS notification settings')}
                                        </h3>

                                        <p className="text-muted-foreground text-sm">
                                            {translate('Choose which notifications are delivered through SMS.')}
                                        </p>
                                    </div>
                                </div>

                                {totalCount > 0 ? (
                                    <fieldset className="space-y-4">
                                        <legend className="sr-only">{translate('Available SMS notifications')}</legend>

                                        <div className="flex items-center justify-between gap-3">
                                            <p className="text-muted-foreground text-xs">
                                                {translate('{{enabled}} of {{total}} notifications enabled', {
                                                    enabled: enabledCount,
                                                    total: totalCount,
                                                })}
                                            </p>

                                            <span className="text-muted-foreground text-xs">{Math.round((enabledCount / totalCount) * 100)}%</span>
                                        </div>

                                        <div
                                            className="bg-muted h-1.5 overflow-hidden rounded-full"
                                            role="progressbar"
                                            aria-label={translate('Enabled SMS notifications')}
                                            aria-valuemin={0}
                                            aria-valuemax={totalCount}
                                            aria-valuenow={enabledCount}
                                        >
                                            <div
                                                className="bg-primary h-full rounded-full transition-[width] duration-300 motion-reduce:transition-none"
                                                style={{
                                                    width: `${(enabledCount / totalCount) * 100}%`,
                                                }}
                                            />
                                        </div>

                                        <div className="grid grid-cols-1 gap-3 xl:grid-cols-2">
                                            {availableNotifications.map((item) => {
                                                const isEnabled = notifications[item.name] === true;

                                                return (
                                                    <div
                                                        key={item.name}
                                                        className="border-border bg-card hover:bg-muted/30 flex min-h-24 items-center justify-between gap-4 rounded-xl border p-4 transition-colors motion-reduce:transition-none"
                                                    >
                                                        <div className="flex min-w-0 items-start gap-3">
                                                            <div
                                                                className={`mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg ${
                                                                    isEnabled ? 'bg-primary/10 text-primary' : 'bg-muted text-muted-foreground'
                                                                }`}
                                                            >
                                                                {isEnabled ? (
                                                                    <CheckCircle2 className="size-4" aria-hidden="true" />
                                                                ) : (
                                                                    <Bell className="size-4" aria-hidden="true" />
                                                                )}
                                                            </div>

                                                            <div className="min-w-0 space-y-1">
                                                                <Label
                                                                    htmlFor={item.name}
                                                                    className="text-foreground cursor-pointer text-sm leading-relaxed font-medium"
                                                                >
                                                                    {translate(item.label)}
                                                                </Label>

                                                                {item.description && (
                                                                    <p className="text-muted-foreground text-xs leading-relaxed">
                                                                        {translate(item.description)}
                                                                    </p>
                                                                )}
                                                            </div>
                                                        </div>

                                                        <Switch
                                                            id={item.name}
                                                            checked={isEnabled}
                                                            onCheckedChange={(checked) => handleToggle(item.name, checked)}
                                                            aria-label={translate(item.label)}
                                                        />
                                                    </div>
                                                );
                                            })}
                                        </div>
                                    </fieldset>
                                ) : (
                                    <div className="border-border flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed px-6 py-10 text-center">
                                        <div className="bg-muted flex size-10 items-center justify-center rounded-full">
                                            <BellOff className="text-muted-foreground size-5" aria-hidden="true" />
                                        </div>

                                        <p className="text-muted-foreground text-sm">{translate('No notification templates available.')}</p>
                                    </div>
                                )}
                            </section>
                        </form>
                    </div>

                    {/* Testing and setup sidebar */}
                    <aside className="min-w-0 space-y-5">
                        {/* Test configuration */}
                        <section aria-labelledby="twilio-test-heading" className="border-border bg-card space-y-4 rounded-xl border p-4 sm:p-5">
                            <div className="flex items-start gap-3">
                                <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-full">
                                    <Send className="size-[18px]" aria-hidden="true" />
                                </div>

                                <div className="min-w-0 space-y-1">
                                    <h3 id="twilio-test-heading" className="text-foreground text-sm font-semibold">
                                        {translate('Test Twilio connection')}
                                    </h3>

                                    <p className="text-muted-foreground text-xs leading-relaxed">
                                        {translate('Send a test SMS to verify that your Twilio configuration is working.')}
                                    </p>
                                </div>
                            </div>

                            {/* Independent SMS testing form */}
                            <form
                                id="twilio-test-sms-form"
                                autoComplete="off"
                                onSubmit={handleTestSMS}
                                aria-busy={isSendingSMS}
                                className="space-y-4"
                            >
                                <div className="space-y-2">
                                    <Input
                                        inputIdentifier="testPhone"
                                        inputType="tel"
                                        inputMode="tel"
                                        label={translate('Send test to')}
                                        value={testPhone}
                                        onChange={(event) => {
                                            setTestPhone(event.currentTarget.value);
                                            setTestSMSResult(null);
                                        }}
                                        placeholder="+1234567890"
                                        autoComplete="tel"
                                        required
                                        disabled={isSendingSMS || processing}
                                    />

                                    <p className="text-muted-foreground text-xs">
                                        {translate('Enter a phone number with country code, e.g. +2544567890.')}
                                    </p>
                                </div>

                                {testSMSResult && (
                                    <div
                                        role="status"
                                        aria-live="polite"
                                        className={`flex items-start gap-2 rounded-lg border p-3 text-sm ${
                                            testSMSResult.success
                                                ? 'border-primary/30 bg-primary/5 text-foreground'
                                                : 'border-destructive/30 bg-destructive/5 text-destructive'
                                        }`}
                                    >
                                        {testSMSResult.success && <CheckCircle2 className="mt-0.5 size-4 shrink-0" aria-hidden="true" />}

                                        <p>{testSMSResult.message}</p>
                                    </div>
                                )}

                                <Button type="submit" size="lg" disabled={isSendingSMS || processing || !testPhone.trim() || isLoading || loadError}>
                                    {isSendingSMS ? translate('Sending...') : translate('Send test SMS')}
                                </Button>
                            </form>
                        </section>

                        {/* Setup instructions */}
                        <section aria-labelledby="twilio-setup-heading" className="border-border bg-muted/20 space-y-4 rounded-xl border p-4 sm:p-5">
                            <div className="flex items-start gap-3">
                                <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-full">
                                    <MessageSquare className="size-[18px]" aria-hidden="true" />
                                </div>

                                <div className="min-w-0 space-y-1">
                                    <h3 id="twilio-setup-heading" className="text-foreground text-sm font-semibold">
                                        {translate('Twilio setup instructions')}
                                    </h3>

                                    <p className="text-muted-foreground text-xs leading-relaxed">
                                        {translate('Follow these steps to connect your Twilio account.')}
                                    </p>
                                </div>
                            </div>

                            <ol className="text-muted-foreground space-y-4 text-sm">
                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        1
                                    </span>

                                    <span className="min-w-0 leading-relaxed">
                                        {translate('Sign up for a Twilio account at')}{' '}
                                        <a
                                            href="https://www.twilio.com"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="text-primary focus-visible:outline-ring font-medium underline-offset-4 hover:underline focus-visible:rounded-sm focus-visible:outline-2 focus-visible:outline-offset-2"
                                        >
                                            twilio.com
                                            <span className="sr-only"> ({translate('Opens in a new tab')})</span>
                                        </a>
                                    </span>
                                </li>

                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        2
                                    </span>

                                    <span className="min-w-0 leading-relaxed">
                                        {translate('Get your account SID and auth token from the Twilio console.')}
                                    </span>
                                </li>

                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        3
                                    </span>

                                    <span className="min-w-0 leading-relaxed">{translate('Purchase a phone number or use a trial number.')}</span>
                                </li>

                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        4
                                    </span>

                                    <span className="min-w-0 leading-relaxed">
                                        {translate('Enter your credentials and Twilio phone number above.')}
                                    </span>
                                </li>
                            </ol>
                        </section>
                    </aside>
                </div>
            )}
        </SettingsSection>
    );
}
