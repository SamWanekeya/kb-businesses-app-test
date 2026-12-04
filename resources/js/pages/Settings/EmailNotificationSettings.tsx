import { router } from '@inertiajs/react';
import { Bell, BellOff, CheckCircle2 } from 'lucide-react';
import React, { useCallback, useEffect, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@components/CustomToast';
import SettingsSection from '@components/SettingsSection';
import { Button } from '@components/UserInterface/Button';
import { Label } from '@components/UserInterface/Label';
import { Switch } from '@components/UserInterface/Switch';
import { route } from '@utils/Routes';

interface NotificationItem {
    name: string;
    label: string;
    description?: string;
}

type NotificationSettings = Record<string, boolean>;

type SaveSubmitEvent = Parameters<NonNullable<React.ComponentProps<'form'>['onSubmit']>>[0];

/**
 * EmailNotificationSettings
 *
 * Manages configurable email notification preferences for the organization.
 *
 * Responsibilities:
 * - Retrieve available email notification types.
 * - Load the organization's existing notification preferences.
 * - Allow users to enable or disable individual notifications.
 * - Persist notification preferences through Inertia.
 * - Provide feedback for loading, saving, and error states.
 *
 * Architecture:
 * - Keeps notification configuration state local to the component.
 * - Separates notification discovery from preference management.
 * - Uses native fetch for read operations and Inertia for updates.
 * - Preserves existing backend routes and request payload structure.
 *
 * Accessibility:
 * - Uses semantic form and section elements.
 * - Associates each notification switch with its label.
 * - Announces loading and saving states to assistive technologies.
 * - Supports keyboard interaction through the existing Switch component.
 *
 * Performance:
 * - Uses functional state updates to avoid stale closures.
 * - Memoizes event handlers where beneficial.
 * - Avoids unnecessary component abstractions and effects.
 *
 * Extension points:
 * - Supports additional notification types without modifying the component.
 * - Can accommodate notification categories and bulk preference controls.
 */
export default function EmailNotificationSettings() {
    const { t: translate } = useTranslation();

    const [notifications, setNotifications] = useState<NotificationSettings>({});
    const [availableNotifications, setAvailableNotifications] = useState<NotificationItem[]>([]);

    const [isLoading, setIsLoading] = useState(true);
    const [processing, setProcessing] = useState(false);
    const [loadError, setLoadError] = useState(false);

    useEffect(() => {
        const controller = new AbortController();

        /**
         * Loads available notification types and existing preferences.
         *
         * Both requests run concurrently to minimize initialization time.
         * The component ignores results after unmounting or cancellation.
         */
        const loadSettings = async () => {
            setIsLoading(true);
            setLoadError(false);

            try {
                const [availableResponse, settingsResponse] = await Promise.all([
                    fetch(route('settings.email-notifications.available'), {
                        headers: {
                            Accept: 'application/json',
                        },
                        signal: controller.signal,
                    }),
                    fetch(route('settings.email-notifications.get'), {
                        headers: {
                            Accept: 'application/json',
                        },
                        signal: controller.signal,
                    }),
                ]);

                if (!availableResponse.ok || !settingsResponse.ok) {
                    throw new Error('Unable to load email notification settings.');
                }

                const [availableData, settingsData] = await Promise.all([
                    availableResponse.json() as Promise<NotificationItem[]>,
                    settingsResponse.json() as Promise<NotificationSettings>,
                ]);

                if (!Array.isArray(availableData)) {
                    throw new Error('Invalid notification configuration.');
                }

                if (!settingsData || typeof settingsData !== 'object' || Array.isArray(settingsData)) {
                    throw new Error('Invalid notification preferences.');
                }

                setAvailableNotifications(availableData);
                setNotifications(settingsData);
            } catch (error) {
                if (error instanceof Error && error.name === 'AbortError') {
                    return;
                }

                setLoadError(true);

                toast.error(translate('Unable to load email notification settings. Please try again.'));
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
     * Updates an individual notification preference.
     */
    const handleToggle = useCallback((key: string, enabled: boolean) => {
        setNotifications((previous) => ({
            ...previous,
            [key]: enabled,
        }));
    }, []);

    /**
     * Persists the organization's email notification preferences.
     *
     * The existing backend request payload and endpoint are preserved.
     */
    const handleSave = useCallback(
        (event: SaveSubmitEvent) => {
            event.preventDefault();

            if (processing || isLoading || loadError) {
                return;
            }

            setProcessing(true);

            const toastId = toast.loading(translate('Saving email notification settings...'));

            router.post(route('settings.email-notifications.update'), notifications, {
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
        [isLoading, loadError, notifications, processing, translate],
    );

    const enabledCount = availableNotifications.filter((item) => notifications[item.name] === true).length;

    const totalCount = availableNotifications.length;

    return (
        <SettingsSection
            title={translate('Email notifications')}
            description={translate('Choose which email notifications your organization receives.')}
            action={
                <Button type="submit" form="email-notification-form" disabled={processing || isLoading || loadError} size="lg">
                    {processing ? translate('Saving...') : translate('Save changes')}
                </Button>
            }
        >
            <form autoComplete="off" id="email-notification-form" onSubmit={handleSave} aria-busy={isLoading || processing} className="space-y-6">
                {/* Notification summary */}

                {!isLoading && !loadError && totalCount > 0 && (
                    <div className="border-border bg-muted/20 flex flex-col gap-3 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div className="flex items-center gap-3">
                            <div className="bg-background flex size-10 shrink-0 items-center justify-center rounded-lg">
                                <Bell className="text-muted-foreground size-5" aria-hidden="true" />
                            </div>

                            <div className="space-y-0.5">
                                <p className="text-foreground text-sm font-medium">{translate('Notification preferences')}</p>

                                <p className="text-muted-foreground text-xs">
                                    {translate('{{enabled}} of {{total}} notifications enabled', {
                                        enabled: enabledCount,
                                        total: totalCount,
                                    })}
                                </p>
                            </div>
                        </div>

                        <div
                            className="bg-muted h-1.5 w-full overflow-hidden rounded-full sm:max-w-32"
                            role="progressbar"
                            aria-label={translate('Enabled email notifications')}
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
                    </div>
                )}

                {/* Loading state */}

                {isLoading && (
                    <div
                        role="status"
                        aria-live="polite"
                        className="border-border bg-card flex items-center justify-center gap-3 rounded-xl border px-4 py-12"
                    >
                        <span className="border-primary/30 border-t-primary size-5 animate-spin rounded-full border-2 motion-reduce:animate-none" />

                        <p className="text-muted-foreground text-sm">{translate('Loading notification preferences...')}</p>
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
                            <p className="text-foreground text-sm font-medium">{translate('Unable to load notifications')}</p>

                            <p className="text-muted-foreground text-sm">
                                {translate('Something went wrong while retrieving your notification preferences.')}
                            </p>
                        </div>

                        <Button type="button" variant="outline" onClick={() => window.location.reload()}>
                            {translate('Try again')}
                        </Button>
                    </div>
                )}

                {/* Notification preferences */}

                {!isLoading && !loadError && totalCount > 0 && (
                    <fieldset disabled={processing} className="space-y-4">
                        <legend className="text-foreground text-sm font-semibold">{translate('Available notifications')}</legend>

                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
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
                                                    <p className="text-muted-foreground text-xs leading-relaxed">{translate(item.description)}</p>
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
                )}

                {/* Empty state */}

                {!isLoading && !loadError && totalCount === 0 && (
                    <div className="border-border bg-card flex flex-col items-center justify-center gap-3 rounded-xl border px-4 py-12 text-center">
                        <div className="bg-muted flex size-11 items-center justify-center rounded-full">
                            <BellOff className="text-muted-foreground size-5" aria-hidden="true" />
                        </div>

                        <div className="space-y-1">
                            <p className="text-foreground text-sm font-medium">{translate('No notifications available')}</p>

                            <p className="text-muted-foreground max-w-sm text-sm">
                                {translate('There are currently no configurable email notifications available.')}
                            </p>
                        </div>
                    </div>
                )}
            </form>
        </SettingsSection>
    );
}
