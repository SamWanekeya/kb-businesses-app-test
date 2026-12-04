import { router } from '@inertiajs/react';
import { CalendarDays, CheckCircle2, FileJson, KeyRound, RefreshCw } from 'lucide-react';
import React, { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';

import { toast } from '@components/CustomToast';
import SettingsSection from '@components/SettingsSection';
import { Button } from '@components/UserInterface/Button';
import { Input } from '@components/UserInterface/Input';
import { Label } from '@components/UserInterface/Label';
import { Switch } from '@components/UserInterface/Switch';
import { route } from '@utils/Routes';

interface GoogleCalendarSettingsProps {
    settings?: Record<string, string>;
}

interface GoogleCalendarFormData {
    is_google_calendar_enabled: boolean;
    google_calendar_id: string;
}

type FormSubmitEvent = Parameters<NonNullable<React.ComponentProps<'form'>['onSubmit']>>[0];

/**
 * GoogleCalendarSettings
 *
 * Manages Google Calendar integration settings, service account
 * credentials, and connection testing.
 *
 * Responsibilities:
 * - Configure Google Calendar integration status.
 * - Manage calendar identification and service account credentials.
 * - Submit configuration changes through Inertia.
 * - Initiate integration synchronization tests.
 * - Provide contextual feedback for asynchronous operations.
 *
 * Architecture:
 * - Keeps integration-specific state local to the component.
 * - Uses independent loading states for saving and synchronization.
 * - Preserves existing backend routes and request field names.
 * - Uses reusable application UI components.
 *
 * Accessibility:
 * - Uses semantic form and fieldset elements.
 * - Associates controls with descriptive labels.
 * - Provides accessible asynchronous status announcements.
 * - Preserves native keyboard interaction.
 *
 * Performance:
 * - Memoizes event handlers with useCallback.
 * - Uses functional state updates to avoid stale closures.
 * - Avoids unnecessary component abstractions.
 *
 * Extension points:
 * - Can accommodate additional Google Calendar configuration options.
 * - Can be extended with connection status and synchronization history.
 */
export default function GoogleCalendarSettings({ settings = {} }: GoogleCalendarSettingsProps) {
    const { t: translate } = useTranslation();

    const [isLoading, setIsLoading] = useState(false);
    const [isSyncing, setIsSyncing] = useState(false);

    const [formData, setFormData] = useState<GoogleCalendarFormData>(() => ({
        is_google_calendar_enabled: settings.is_google_calendar_enabled === '1' || settings.is_google_calendar_enabled === 'true',
        google_calendar_id: settings.google_calendar_id || '',
    }));

    const [jsonFile, setJsonFile] = useState<File | null>(null);
    const [fileInputKey, setFileInputKey] = useState(0);

    /**
     * Updates the Google Calendar integration status.
     */
    const handleEnabledChange = useCallback((checked: boolean) => {
        setFormData((previous) => ({
            ...previous,
            is_google_calendar_enabled: checked,
        }));
    }, []);

    /**
     * Updates the configured Google Calendar ID.
     */
    const handleCalendarIdChange = useCallback((event: React.ChangeEvent<HTMLInputElement>) => {
        const { value } = event.currentTarget;

        setFormData((previous) => ({
            ...previous,
            google_calendar_id: value,
        }));
    }, []);

    /**
     * Stores the selected Google service account credentials file.
     */
    const handleFileChange = useCallback((event: React.ChangeEvent<HTMLInputElement>) => {
        setJsonFile(event.currentTarget.files?.[0] ?? null);
    }, []);

    /**
     * Submits Google Calendar configuration to the backend.
     *
     * The existing multipart request structure is preserved to
     * support service account JSON file uploads.
     */
    const handleSubmit = useCallback(
        (event: FormSubmitEvent) => {
            event.preventDefault();

            if (isLoading) {
                return;
            }

            setIsLoading(true);

            const data = new FormData();

            data.append('is_google_calendar_enabled', formData.is_google_calendar_enabled ? '1' : '0');

            data.append('google_calendar_id', formData.google_calendar_id);

            if (jsonFile) {
                data.append('google_calendar_json', jsonFile);
            }

            const toastId = toast.loading(translate('Updating Google Calendar settings...'));

            router.post(route('settings.google-calendar.update'), data, {
                preserveScroll: true,

                onSuccess: () => {
                    toast.dismiss(toastId);
                    setJsonFile(null);
                    setFileInputKey((previous) => previous + 1);
                },

                onError: (errors) => {
                    toast.dismiss(toastId);
                    Object.values(errors).forEach((message) => toast.error(translate(message)));
                },

                onFinish: () => {
                    setIsLoading(false);
                    toast.dismiss(toastId);
                },
            });
        },
        [formData, isLoading, jsonFile, translate],
    );

    /**
     * Initiates a Google Calendar synchronization test.
     *
     * This action intentionally preserves the existing backend
     * contract and does not submit unsaved form values.
     */
    const handleSync = useCallback(() => {
        if (isSyncing || !formData.is_google_calendar_enabled) {
            return;
        }

        setIsSyncing(true);

        const toastId = toast.loading(translate('Testing Google Calendar connection...'));

        router.post(
            route('settings.google-calendar.sync'),
            {},
            {
                preserveScroll: true,

                onError: (errors) => {
                    toast.dismiss(toastId);
                    Object.values(errors).forEach((message) => toast.error(translate(message)));
                },

                onFinish: () => {
                    setIsSyncing(false);
                    toast.dismiss(toastId);
                },
            },
        );
    }, [formData.is_google_calendar_enabled, isSyncing, translate]);

    return (
        <SettingsSection
            title={translate('Google Calendar')}
            description={translate('Connect Google Calendar to synchronize appointments and meetings.')}
            action={
                <Button type="submit" form="google-calendar-form" disabled={isLoading} size="lg">
                    {isLoading ? translate('Saving...') : translate('Save changes')}
                </Button>
            }
        >
            <form autoComplete="off" id="google-calendar-form" onSubmit={handleSubmit} aria-busy={isLoading} className="space-y-6">
                <div aria-hidden="true" className="border-border border-t" />
                {/* Integration status */}

                <section
                    aria-labelledby="google-calendar-status-heading"
                    className="border-border bg-card flex flex-col gap-4 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5"
                >
                    <div className="flex min-w-0 items-start gap-3">
                        <div className="bg-muted flex size-10 shrink-0 items-center justify-center rounded-lg">
                            <CalendarDays className="text-muted-foreground size-5" aria-hidden="true" />
                        </div>

                        <div className="min-w-0 space-y-1">
                            <Label htmlFor="is_google_calendar_enabled" id="google-calendar-status-heading" className="font-medium">
                                {translate('Enable Google Calendar')}
                            </Label>

                            <p className="text-muted-foreground text-sm">
                                {translate('Allow your organization to synchronize appointments with Google Calendar.')}
                            </p>
                        </div>
                    </div>

                    <Switch
                        id="is_google_calendar_enabled"
                        checked={formData.is_google_calendar_enabled}
                        onCheckedChange={handleEnabledChange}
                        aria-label={translate('Enable Google Calendar')}
                    />
                </section>

                {/* Connection credentials */}

                <fieldset
                    disabled={!formData.is_google_calendar_enabled}
                    aria-describedby="google-calendar-credentials-description"
                    className="space-y-5 disabled:opacity-60"
                >
                    <div className="flex items-start gap-3">
                        <div className="bg-primary/10 text-primary flex size-9 shrink-0 items-center justify-center rounded-full">
                            <KeyRound className="size-[18px]" aria-hidden="true" />
                        </div>

                        <div>
                            <h3 className="text-foreground text-sm font-semibold">{translate('Connection credentials')}</h3>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {translate('Provide the credentials required to establish a secure connection with Google Calendar.')}
                            </p>
                        </div>
                    </div>

                    <div className="border-border bg-card space-y-5 rounded-xl border p-4 sm:p-5">
                        {/* Calendar ID */}

                        <div className="space-y-2">
                            <Input
                                inputIdentifier="google_calendar_id"
                                label={translate('Google Calendar ID')}
                                inputType="text"
                                inputMode="text"
                                required
                                value={formData.google_calendar_id}
                                onChange={handleCalendarIdChange}
                            />
                        </div>

                        {/* Service account credentials */}

                        <div className="space-y-3">
                            <Input
                                key={fileInputKey}
                                inputIdentifier="google_calendar_json"
                                label={translate('Service account JSON file')}
                                inputType="file"
                                accept=".json,application/json"
                                onChange={handleFileChange}
                            />

                            {jsonFile && (
                                <div
                                    role="status"
                                    aria-live="polite"
                                    className="border-border bg-muted/40 flex min-w-0 items-center gap-3 rounded-lg border p-3"
                                >
                                    <div className="bg-background flex size-9 shrink-0 items-center justify-center rounded-lg">
                                        <FileJson className="text-muted-foreground size-[18px]" aria-hidden="true" />
                                    </div>

                                    <div className="min-w-0 flex-1">
                                        <p className="text-muted-foreground text-xs">{translate('Selected file')}</p>

                                        <p className="text-foreground truncate text-sm font-medium">{jsonFile.name}</p>
                                    </div>

                                    <CheckCircle2 className="text-primary size-4 shrink-0" aria-hidden="true" />
                                </div>
                            )}

                            <p className="text-muted-foreground text-xs">{translate('Upload your Google service account JSON credentials file.')}</p>
                        </div>
                    </div>

                    {/* Connection test */}

                    <div className="border-border bg-muted/20 flex flex-col gap-4 rounded-xl border p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
                        <div className="flex min-w-0 items-start gap-3">
                            <div className="bg-background flex size-9 shrink-0 items-center justify-center rounded-lg">
                                <RefreshCw className="text-muted-foreground size-4" aria-hidden="true" />
                            </div>

                            <div className="min-w-0 space-y-1">
                                <p className="text-foreground text-sm font-medium">{translate('Connection test')}</p>

                                <p className="text-muted-foreground text-xs">
                                    {translate('Verify that your Google Calendar integration is configured correctly.')}
                                </p>

                                {isSyncing && (
                                    <p role="status" aria-live="polite" className="text-primary text-xs">
                                        {translate('Testing your Google Calendar connection...')}
                                    </p>
                                )}
                            </div>
                        </div>

                        <Button
                            type="button"
                            variant="outline"
                            onClick={handleSync}
                            disabled={!formData.is_google_calendar_enabled || isSyncing || isLoading}
                            className="w-full shrink-0 sm:w-auto"
                        >
                            <RefreshCw className={`mr-2 size-4 ${isSyncing ? 'animate-spin' : ''}`} aria-hidden="true" />

                            {isSyncing ? translate('Testing connection...') : translate('Test connection')}
                        </Button>
                    </div>
                </fieldset>
            </form>
        </SettingsSection>
    );
}
