import { toast } from '@components/CustomToast';
import SettingsSection from '@components/SettingsSection';
import { Button } from '@components/UserInterface/Button';
import { CardContent } from '@components/UserInterface/Card';
import { Input } from '@components/UserInterface/Input';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@components/UserInterface/Select';
import { router, usePage } from '@inertiajs/react';
import { route } from '@utils/Routes';
import { useCallback, useState } from 'react';
import { useTranslation } from 'react-i18next';

/**
 * Email configuration fields submitted to the backend.
 *
 * String values are maintained consistently because the reusable Input
 * and Select components operate on string values.
 */
interface EmailSettingsFormData {
    provider: string;
    driver: string;
    host: string;
    port: string;
    username: string;
    password: string;
    encryption: string;
    fromAddress: string;
    fromName: string;
}

/**
 * Supported email settings received from the Inertia page.
 */
interface EmailSettingsPageProps extends Record<string, unknown> {
    settings?: Partial<
        Record<
            | 'email_provider'
            | 'email_driver'
            | 'email_host'
            | 'email_port'
            | 'email_username'
            | 'email_password'
            | 'email_encryption'
            | 'email_from_address'
            | 'email_from_name',
            string | number | null
        >
    >;
}

/**
 * EmailSettings
 *
 * Manages outgoing email configuration and provides a facility for
 * testing the configured email transport.
 *
 * Responsibilities:
 * - Display and update email transport configuration
 * - Synchronize provider selection with the corresponding mail driver
 * - Submit configuration through Inertia
 * - Send test emails to verify the configured transport
 *
 * Architectural decisions:
 * - Keeps form state local because it belongs exclusively to this screen.
 * - Uses typed field identifiers to prevent invalid state updates.
 * - Retains the existing backend routes and payload structure.
 * - Uses named callbacks for state updates and form submissions.
 *
 * Accessibility:
 * - Uses semantic forms and explicitly associated form controls.
 * - Provides accessible descriptions for supporting instructions.
 * - Exposes submission states through disabled controls and live regions.
 *
 * Performance:
 * - Memoizes callbacks used by form controls.
 * - Avoids unnecessary derived state and component abstractions.
 *
 * Extension points:
 * - Provider-specific field visibility can be introduced if additional
 *   mail transports require different configuration options.
 */
export default function EmailSettings() {
    const { t: translate } = useTranslation();
    const { settings = {} } = usePage<EmailSettingsPageProps>().props;

    const [emailSettings, setEmailSettings] = useState<EmailSettingsFormData>({
        provider: settings.email_provider || '',
        driver: settings.email_driver || '',
        host: settings.email_host || '',
        port: String(settings.email_port ?? ''),
        username: settings.email_username || '',
        password: settings.email_password || '',
        encryption: settings.email_encryption || '',
        fromAddress: settings.email_from_address || '',
        fromName: settings.email_from_name || 'Kakbima',
    });

    const [testEmail, setTestEmail] = useState('');
    const [isSaving, setIsSaving] = useState(false);
    const [isSending, setIsSending] = useState(false);

    /**
     * Updates an individual email configuration field.
     */
    const handleEmailSettingsChange = useCallback((field: keyof EmailSettingsFormData, value: string) => {
        setEmailSettings((previous) => ({
            ...previous,
            [field]: value,
        }));
    }, []);

    /**
     * Updates the selected provider and synchronizes its mail driver
     * for transports that use the same provider and driver identifier.
     */
    const handleProviderChange = useCallback((value: string) => {
        setEmailSettings((previous) => ({
            ...previous,
            provider: value,
            driver: value === 'smtp' || value === 'mailgun' || value === 'ses' ? value : previous.driver,
        }));
    }, []);

    /**
     * Submits email configuration to the existing Laravel endpoint.
     */
    const submitEmailSettings = useCallback(
        (event: React.SyntheticEvent<HTMLFormElement>) => {
            event.preventDefault();

            if (isSaving) return;

            setIsSaving(true);

            const toastId = toast.loading(translate('Saving email settings...'));

            router.post(route('settings.email.update'), emailSettings, {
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
                    setIsSaving(false);
                },
            });
        },
        [emailSettings, isSaving, translate],
    );

    /**
     * Sends a test email using the currently configured mail transport.
     */
    const sendTestEmail = useCallback(
        (event: React.SyntheticEvent<HTMLFormElement>) => {
            event.preventDefault();

            if (!testEmail || isSending) return;

            setIsSending(true);

            const toastId = toast.loading(translate('Sending...'));

            router.post(
                route('settings.email.test'),
                { email: testEmail },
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
                        setIsSending(false);
                    },
                },
            );
        },
        [testEmail, isSending, translate],
    );

    /**
     * Updates the test recipient without introducing unnecessary
     * component-level state or derived values.
     */
    const handleTestEmailChange = useCallback((event: React.ChangeEvent<HTMLInputElement>) => {
        setTestEmail(event.target.value);
    }, []);

    return (
        <SettingsSection
            title={translate('Email settings')}
            description={translate('Configure your outgoing email server for notifications and communications.')}
            action={
                <Button type="submit" form="email-settings-form" size="lg" disabled={isSaving}>
                    {isSaving ? translate('Saving...') : translate('Save changes')}
                </Button>
            }
        >
            <div className="border-border border-t pb-6" />

            <div className="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
                {/* Email configuration */}
                <div className="min-w-0 lg:col-span-2">
                    <form
                        id="email-settings-form"
                        autoComplete="off"
                        onSubmit={submitEmailSettings}
                        className="grid grid-cols-1 gap-x-5 gap-y-5 sm:grid-cols-2"
                    >
                        {/* Provider */}
                        <div className="grid content-start gap-2">
                            <Select value={emailSettings.provider} onValueChange={handleProviderChange}>
                                <SelectTrigger label={translate('Email provider')}>
                                    <SelectValue placeholder={translate('Select a provider')} />
                                </SelectTrigger>

                                <SelectContent>
                                    <SelectItem value="smtp">SMTP</SelectItem>
                                    <SelectItem value="mailgun">Mailgun</SelectItem>
                                    <SelectItem value="ses">Amazon SES</SelectItem>
                                    <SelectItem value="sendmail">Sendmail</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        {/* Mail driver */}
                        <div className="grid content-start gap-2">
                            <Input
                                inputIdentifier="driver"
                                label={translate('Mail driver')}
                                value={emailSettings.driver}
                                onChange={(event) => handleEmailSettingsChange('driver', event.target.value)}
                            />
                        </div>

                        {/* SMTP host */}
                        <div className="grid content-start gap-2">
                            <Input
                                inputIdentifier="host"
                                label={translate('SMTP host')}
                                value={emailSettings.host}
                                onChange={(event) => handleEmailSettingsChange('host', event.target.value)}
                            />
                        </div>

                        {/* SMTP port */}
                        <div className="grid content-start gap-2">
                            <Input
                                inputIdentifier="port"
                                label={translate('SMTP port')}
                                inputType="number"
                                inputMode="numeric"
                                value={emailSettings.port}
                                onChange={(event) => handleEmailSettingsChange('port', event.target.value)}
                            />
                        </div>

                        {/* SMTP username */}
                        <div className="grid content-start gap-2">
                            <Input
                                inputIdentifier="username"
                                label={translate('SMTP username')}
                                value={emailSettings.username}
                                autoComplete="username"
                                onChange={(event) => handleEmailSettingsChange('username', event.target.value)}
                            />
                        </div>

                        {/* SMTP password */}
                        <div className="grid content-start gap-2">
                            <Input
                                inputIdentifier="password"
                                label={translate('SMTP password')}
                                inputType="password"
                                value={emailSettings.password}
                                autoComplete="new-password"
                                onChange={(event) => handleEmailSettingsChange('password', event.target.value)}
                            />
                        </div>

                        {/* Encryption */}
                        <div className="grid content-start gap-2">
                            <Select value={emailSettings.encryption} onValueChange={(value) => handleEmailSettingsChange('encryption', value)}>
                                <SelectTrigger label={translate('Mail encryption')}>
                                    <SelectValue placeholder={translate('Select encryption')} />
                                </SelectTrigger>

                                <SelectContent>
                                    <SelectItem value="tls">TLS</SelectItem>
                                    <SelectItem value="ssl">SSL</SelectItem>
                                    <SelectItem value="none">{translate('None')}</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        {/* Sender address */}
                        <div className="grid content-start gap-2">
                            <Input
                                inputIdentifier="fromAddress"
                                label={translate('From address')}
                                inputType="email"
                                inputMode="email"
                                value={emailSettings.fromAddress}
                                onChange={(event) => handleEmailSettingsChange('fromAddress', event.target.value)}
                            />
                        </div>

                        {/* Sender name */}
                        <div className="grid content-start gap-2 sm:col-span-2">
                            <Input
                                inputIdentifier="fromName"
                                label={translate('From name')}
                                value={emailSettings.fromName}
                                onChange={(event) => handleEmailSettingsChange('fromName', event.target.value)}
                            />
                        </div>
                    </form>
                </div>

                {/* Test email configuration */}
                <aside className="border-border bg-card min-w-0 rounded-lg border">
                    <CardContent className="space-y-5 p-4">
                        <div className="space-y-1.5">
                            <h3 className="text-foreground text-sm font-semibold">{translate('Test email configuration')}</h3>

                            <p className="text-muted-foreground text-sm leading-relaxed">
                                {translate('Send a test message to verify that your email configuration is working correctly.')}
                            </p>
                        </div>

                        <form autoComplete="off" onSubmit={sendTestEmail} className="space-y-4">
                            <div className="grid gap-2">
                                <Input
                                    inputIdentifier="testEmail"
                                    label={translate('Recipient email')}
                                    inputType="email"
                                    inputMode="email"
                                    value={testEmail}
                                    onChange={handleTestEmailChange}
                                    autoComplete="email"
                                    required
                                    aria-describedby="test-email-description"
                                />

                                <p id="test-email-description" className="text-muted-foreground text-xs leading-relaxed">
                                    {translate('Enter the email address where you would like to receive the test message.')}
                                </p>
                            </div>

                            <Button type="submit" size="lg" disabled={isSending || !testEmail.trim()}>
                                {isSending ? translate('Sending...') : translate('Send test email')}
                            </Button>
                        </form>
                    </CardContent>
                </aside>
            </div>
        </SettingsSection>
    );
}
