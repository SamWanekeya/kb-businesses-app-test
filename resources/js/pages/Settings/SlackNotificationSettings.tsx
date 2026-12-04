import { router } from '@inertiajs/react';
import { Bell, BellOff, CheckCircle2, KeyRound, MessagesSquare, Send } from 'lucide-react';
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

interface TestMessageResult {
    success: boolean;
    message: string;
}

type NotificationSettings = Record<string, boolean>;

type FormSubmitEvent = Parameters<NonNullable<React.ComponentProps<'form'>['onSubmit']>>[0];

/**
 * SlackNotificationSettings
 *
 * Manages Slack webhook configuration and notification preferences.
 *
 * Responsibilities:
 * - Configure the Slack incoming webhook URL.
 * - Retrieve available Slack notification types and preferences.
 * - Enable or disable individual Slack notifications.
 * - Persist integration settings through Inertia.
 * - Send test messages to verify webhook connectivity.
 *
 * Architecture:
 * - Keeps webhook configuration, notification preferences, and test state local.
 * - Loads independent configuration resources concurrently.
 * - Uses native fetch for read operations and Inertia for mutations.
 * - Preserves existing backend routes and request payload structures.
 * - Uses independent forms for configuration and connection testing to
 *   prevent invalid nested form markup.
 *
 * Accessibility:
 * - Uses semantic forms, sections, headings, and fieldsets.
 * - Associates switches with descriptive labels.
 * - Announces asynchronous operations and test results.
 * - Supports keyboard navigation and reduced-motion preferences.
 *
 * Performance:
 * - Uses functional state updates to avoid stale closures.
 * - Memoizes event handlers where beneficial.
 * - Cancels pending requests when the component unmounts.
 *
 * Security:
 * - Treats webhook URLs as sensitive integration credentials.
 * - Avoids exposing webhook values in unnecessary UI elements.
 *
 * Extension points:
 * - Supports additional Slack notification types.
 * - Can accommodate delivery status and integration health indicators.
 * - Can be extended with Slack workspace metadata.
 */
export default function SlackNotificationSettings() {
    const { t: translate } = useTranslation();

    // State
    const [notifications, setNotifications] = useState<NotificationSettings>({});
    const [availableNotifications, setAvailableNotifications] = useState<NotificationItem[]>([]);

    const [slackWebhookUrl, setSlackWebhookUrl] = useState('');
    const [isAvailableSlackWebhookUrl, setIsAvailableSlackWebhookUrl] = useState(false);

    const [isSendingMessage, setIsSendingMessage] = useState(false);
    const [testMessageResult, setTestMessageResult] = useState<TestMessageResult | null>(null);

    const [isLoading, setIsLoading] = useState(true);
    const [loadError, setLoadError] = useState(false);
    const [processing, setProcessing] = useState(false);

    useEffect(() => {
        const controller = new AbortController();

        /**
         * Retrieves available notification types, existing preferences,
         * and Slack webhook configuration concurrently.
         */
        const loadSettings = async () => {
            setIsLoading(true);
            setLoadError(false);

            try {
                const headers = {
                    Accept: 'application/json',
                };

                const [availableResponse, notificationsResponse, configResponse] = await Promise.all([
                    fetch(route('settings.slack-notifications.available'), {
                        headers,
                        signal: controller.signal,
                    }),
                    fetch(route('settings.slack-notifications.get'), {
                        headers,
                        signal: controller.signal,
                    }),
                    fetch(route('settings.slack-config.get'), {
                        headers,
                        signal: controller.signal,
                    }),
                ]);

                if (!availableResponse.ok || !notificationsResponse.ok || !configResponse.ok) {
                    throw new Error('Unable to load Slack settings.');
                }

                const [availableData, notificationsData, configData] = await Promise.all([
                    availableResponse.json() as Promise<NotificationItem[]>,
                    notificationsResponse.json() as Promise<NotificationSettings>,
                    configResponse.json() as Promise<{
                        slack_webhook_url?: string | null;
                    }>,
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
                    throw new Error('Invalid Slack configuration response.');
                }

                const webhookUrl = configData.slack_webhook_url ?? '';

                setAvailableNotifications(availableData);
                setNotifications(notificationsData);
                setSlackWebhookUrl(webhookUrl);
                setIsAvailableSlackWebhookUrl(Boolean(webhookUrl.trim()));
            } catch (error) {
                if (error instanceof Error && error.name === 'AbortError') {
                    return;
                }

                setLoadError(true);

                toast.error(translate('Unable to load Slack settings. Please try again.'));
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
     * Updates an individual Slack notification preference.
     */
    const handleToggle = useCallback((key: string, enabled: boolean) => {
        setNotifications((previous) => ({
            ...previous,
            [key]: enabled,
        }));
    }, []);

    /**
     * Updates the Slack webhook URL and its availability state.
     */
    const handleWebhookChange = useCallback((event: React.ChangeEvent<HTMLInputElement>) => {
        const value = event.currentTarget.value;

        setSlackWebhookUrl(value);
        setIsAvailableSlackWebhookUrl(Boolean(value.trim()));
        setTestMessageResult(null);
    }, []);

    /**
     * Persists Slack webhook configuration and notification preferences.
     *
     * The existing combined payload and backend endpoint are preserved.
     */
    const handleSave = useCallback(
        (event: FormSubmitEvent) => {
            event.preventDefault();

            if (processing || isLoading || loadError || isSendingMessage) {
                return;
            }

            setProcessing(true);

            const data = {
                ...notifications,
                slack_webhook_url: slackWebhookUrl,
            };

            const toastId = toast.loading(translate('Saving Slack settings...'));

            router.post(route('settings.slack-notifications.update'), data, {
                preserveScroll: true,

                onSuccess: () => {
                    toast.dismiss(toastId);
                    setIsAvailableSlackWebhookUrl(Boolean(slackWebhookUrl.trim()));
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
        [isLoading, isSendingMessage, loadError, notifications, processing, slackWebhookUrl, translate],
    );

    // Test Slack connection

    /**
     * Sends a test message through the configured Slack webhook.
     *
     * Preserves the existing backend contract, which does not require
     * additional request parameters.
     */
    const handleTestMessage = useCallback(
        (event: FormSubmitEvent) => {
            event.preventDefault();

            if (isSendingMessage || processing || isLoading || loadError || !isAvailableSlackWebhookUrl) {
                return;
            }

            setIsSendingMessage(true);
            setTestMessageResult(null);

            const toastId = toast.loading(translate('Sending test message...'));

            router.post(
                route('settings.slack.test'),
                {},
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
                        setIsSendingMessage(false);
                        toast.dismiss(toastId);
                    },
                },
            );
        },
        [isAvailableSlackWebhookUrl, isLoading, isSendingMessage, loadError, processing, translate],
    );

    // Derived state

    const enabledCount = availableNotifications.filter((item) => notifications[item.name] === true).length;

    const totalCount = availableNotifications.length;

    return (
        <SettingsSection
            title={translate('Slack')}
            description={translate('Connect Slack to deliver important notifications and updates to your workspace.')}
            action={
                <Button type="submit" form="slack-settings-form" disabled={processing || isLoading || loadError || isSendingMessage} size="lg">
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

                    <p className="text-muted-foreground text-sm">{translate('Loading Slack settings...')}</p>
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
                        <p className="text-foreground text-sm font-medium">{translate('Unable to load Slack settings')}</p>

                        <p className="text-muted-foreground text-sm">
                            {translate('Something went wrong while retrieving your Slack configuration.')}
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
                    {/* Slack configuration and notification preferences */}
                    <div className="min-w-0 space-y-7 2xl:col-span-2">
                        <form autoComplete="off" id="slack-settings-form" onSubmit={handleSave} aria-busy={processing} className="space-y-7">
                            {/* Webhook configuration */}
                            <section aria-labelledby="slack-credentials-heading" className="space-y-4">
                                <div className="flex items-start gap-3">
                                    <div className="bg-primary/10 text-primary flex size-9 shrink-0 items-center justify-center rounded-full">
                                        <KeyRound className="size-[18px]" aria-hidden="true" />
                                    </div>

                                    <div>
                                        <h3 id="slack-credentials-heading" className="text-foreground text-sm font-semibold">
                                            {translate('Connection credentials')}
                                        </h3>

                                        <p className="text-muted-foreground mt-1 text-sm">
                                            {translate('Connect your Slack workspace using an incoming webhook URL.')}
                                        </p>
                                    </div>
                                </div>

                                <Input
                                    inputIdentifier="slackWebhookUrl"
                                    inputType="url"
                                    inputMode="url"
                                    value={slackWebhookUrl}
                                    label={translate('Webhook URL')}
                                    placeholder="https://hooks.slack.com/services/..."
                                    required
                                    autoComplete="url"
                                    onChange={handleWebhookChange}
                                />
                            </section>

                            {/* Notification preferences */}
                            <section aria-labelledby="slack-notifications-heading" className="border-border space-y-5 border-t pt-6">
                                <div className="flex items-start gap-3">
                                    <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-full">
                                        <Bell className="size-5" aria-hidden="true" />
                                    </div>

                                    <div className="min-w-0 space-y-1">
                                        <h3 id="slack-notifications-heading" className="text-foreground text-sm font-semibold">
                                            {translate('Slack notification settings')}
                                        </h3>

                                        <p className="text-muted-foreground text-sm">
                                            {translate('Choose which notifications are delivered to your Slack workspace.')}
                                        </p>
                                    </div>
                                </div>

                                {totalCount > 0 ? (
                                    <fieldset className="space-y-4">
                                        <legend className="sr-only">{translate('Available Slack notifications')}</legend>

                                        <div className="flex items-center justify-between gap-3">
                                            <p className="text-muted-foreground text-xs">
                                                {translate('{{enabled}} of {{total}} notifications enabled', {
                                                    enabled: enabledCount,
                                                    total: totalCount,
                                                })}
                                            </p>

                                            <span className="text-muted-foreground text-xs tabular-nums">
                                                {Math.round((enabledCount / totalCount) * 100)}%
                                            </span>
                                        </div>

                                        <div
                                            className="bg-muted h-1.5 overflow-hidden rounded-full"
                                            role="progressbar"
                                            aria-label={translate('Enabled Slack notifications')}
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
                        <section aria-labelledby="slack-test-heading" className="border-border bg-card space-y-4 rounded-xl border p-4 sm:p-5">
                            <div className="flex items-start gap-3">
                                <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-full">
                                    <Send className="size-5" aria-hidden="true" />
                                </div>

                                <div className="min-w-0 space-y-1">
                                    <h3 id="slack-test-heading" className="text-foreground text-sm font-semibold">
                                        {translate('Test Slack connection')}
                                    </h3>

                                    <p className="text-muted-foreground text-xs leading-relaxed">
                                        {translate('Send a test message to verify that your Slack webhook is working correctly.')}
                                    </p>
                                </div>
                            </div>

                            {/* Independent test message form */}
                            <form
                                id="slack-test-message-form"
                                autoComplete="off"
                                onSubmit={handleTestMessage}
                                aria-busy={isSendingMessage}
                                className="space-y-4"
                            >
                                {testMessageResult && (
                                    <div
                                        role="status"
                                        aria-live="polite"
                                        className={`flex items-start gap-2 rounded-lg border p-3 text-sm ${
                                            testMessageResult.success
                                                ? 'border-primary/30 bg-primary/5 text-foreground'
                                                : 'border-destructive/30 bg-destructive/5 text-destructive'
                                        }`}
                                    >
                                        {testMessageResult.success && <CheckCircle2 className="mt-0.5 size-4 shrink-0" aria-hidden="true" />}

                                        <p>{testMessageResult.message}</p>
                                    </div>
                                )}

                                {!isAvailableSlackWebhookUrl && (
                                    <p className="text-muted-foreground text-xs leading-relaxed">
                                        {translate('Save your Slack webhook URL before testing the connection.')}
                                    </p>
                                )}

                                <Button
                                    type="submit"
                                    size="lg"
                                    disabled={isSendingMessage || processing || !isAvailableSlackWebhookUrl || isLoading || loadError}
                                >
                                    {isSendingMessage ? translate('Sending...') : translate('Send test message')}
                                </Button>
                            </form>
                        </section>

                        {/* Setup instructions */}
                        <section aria-labelledby="slack-setup-heading" className="border-border bg-muted/20 space-y-4 rounded-xl border p-4 sm:p-5">
                            <div className="flex items-start gap-3">
                                <div className="bg-primary/10 text-primary flex size-10 shrink-0 items-center justify-center rounded-full">
                                    <MessagesSquare className="size-5" aria-hidden="true" />
                                </div>

                                <div className="min-w-0 space-y-1">
                                    <h3 id="slack-setup-heading" className="text-foreground text-sm font-semibold">
                                        {translate('Slack setup instructions')}
                                    </h3>

                                    <p className="text-muted-foreground text-xs leading-relaxed">
                                        {translate('Follow these steps to connect your Slack workspace.')}
                                    </p>
                                </div>
                            </div>

                            <ol className="text-muted-foreground space-y-4 text-sm">
                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        1
                                    </span>

                                    <span className="min-w-0 leading-relaxed">{translate('Open your Slack workspace.')}</span>
                                </li>

                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        2
                                    </span>

                                    <span className="min-w-0 leading-relaxed">
                                        {translate('Create a new Slack app from the Slack API dashboard.')}
                                    </span>
                                </li>

                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        3
                                    </span>

                                    <span className="min-w-0 leading-relaxed">
                                        {translate('Enable incoming webhooks in your app configuration.')}
                                    </span>
                                </li>

                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        4
                                    </span>

                                    <span className="min-w-0 leading-relaxed">
                                        {translate('Add the webhook integration to your workspace and select a destination channel.')}
                                    </span>
                                </li>

                                <li className="flex items-start gap-3">
                                    <span className="bg-background text-foreground flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-medium">
                                        5
                                    </span>

                                    <span className="min-w-0 leading-relaxed">
                                        {translate('Copy the generated webhook URL and paste it into the configuration above.')}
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
